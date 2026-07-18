<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Enums\ApplicationStatus;
use App\Models\ApplicationDocument;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Services\AuditTrailService;
use App\Services\DatabaseNotificationService;
use App\Services\ServiceWorkflowService;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FileApplicationController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('user.dashboard', ['open' => 'applications']);
    }

    public function create(Request $request): RedirectResponse
    {
        return redirect()->route('user.dashboard', array_filter([
            'open' => 'new-application',
            'service' => $request->query('service'),
            'category' => $request->query('category'),
        ]));
    }

    public function store(Request $request, AuditTrailService $auditTrail, ServiceWorkflowService $workflowService, DatabaseNotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate(array_merge([
            'service_code' => ['nullable', 'string', 'max:120'],
            'office_service_id' => ['nullable', 'integer', 'exists:office_services,id'],
            'client_service' => ['nullable', 'string', 'max:160'],
            'service_category' => ['nullable', 'in:notary,ppat'],
            'applicant_name' => ['nullable', 'string', 'max:160'],
            'applicant_phone' => ['nullable', 'string', 'max:40'],
            'applicant_email' => ['nullable', 'email', 'max:160'],
            'note_for_staff' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'agreement' => ['accepted'],
            'parties' => ['nullable', 'array'],
            'transaction_data' => ['nullable', 'array'],
            'object_data' => ['nullable', 'array'],
        ], $this->uploadedFileValidationRules($request)));

        $user = $request->user();
        $applicantName = trim((string) ($validated['applicant_name'] ?? $user->name));
        $serviceName = trim((string) ($validated['client_service'] ?? ''));
        $serviceCode = $this->resolveServiceCode($validated['service_code'] ?? null, $serviceName);

        if ($applicantName === '') {
            throw ValidationException::withMessages([
                'applicant_name' => 'Nama pemohon wajib diisi.',
            ]);
        }

        if ($serviceCode === '') {
            throw ValidationException::withMessages([
                'service_code' => 'Layanan wajib dipilih.',
            ]);
        }

        $service = $this->findSelectedService($validated);

        if (! $service && $serviceName !== '') {
            return back()
                ->withInput()
                ->withErrors(['client_service' => 'Layanan belum tersedia atau tidak aktif di database.']);
        }

        $storedPrivatePaths = [];

        try {
            $application = DB::transaction(function () use ($request, $user, $service, $validated, $applicantName, $serviceCode, $workflowService, &$storedPrivatePaths): FileApplication {
                $numbers = $this->generateRegistrationNumbers();

                $application = FileApplication::create([
                    'user_id' => $user->id,
                    'office_service_id' => $service?->id,
                    'service_code' => $serviceCode,
                    'file_number' => $numbers['file_number'],
                    'tracking_code' => $numbers['tracking_code'],
                    'applicant_name' => $applicantName,
                    'applicant_phone' => $validated['applicant_phone'] ?? $user->phone,
                    'applicant_email' => $validated['applicant_email'] ?? $user->email,
                    'status' => ApplicationStatus::Submitted->value,
                    'current_step' => 1,
                    'note_for_staff' => $validated['note_for_staff'] ?? $validated['note'] ?? null,
                    'transaction_data' => $this->buildTransactionData($request, $serviceCode),
                    'submitted_at' => now(),
                ]);

                $this->storeApplicationParties($application, $request, $applicantName, $serviceCode);
                $this->storeApplicationDocuments($application, $request, $storedPrivatePaths);

                $workflowService->initializeApplicationWorkflow($application, $user->id);

                return $application;
            });
        } catch (Throwable $exception) {
            foreach ($storedPrivatePaths as $path) {
                Storage::disk('private')->delete($path);
            }

            throw $exception;
        }

        $auditTrail->record($request, 'application.created', 'success', 'file_application', (string) $application->id, [
            'file_application_id' => $application->id,
            'service_code' => $application->service_code,
            'old_status' => null,
            'new_status' => $application->status,
            'has_documents' => $application->applicationDocuments()->exists(),
        ]);

        $notifications->notify(
            $user,
            'application.created',
            'Pengajuan berhasil dibuat',
            "Berkas {$application->file_number} berhasil diterima sistem.",
            route('user.dashboard', ['open' => 'applications'], false),
            ['file_application_id' => $application->id],
        );

        $notifications->notifyMany(
            $notifications->internalRecipients(),
            'application.created',
            'Pengajuan baru',
            "{$user->name} membuat pengajuan {$application->file_number}.",
            route('admin.applications.show', $application, false),
            ['file_application_id' => $application->id, 'service_code' => $application->service_code],
        );

        return redirect()
            ->route('user.dashboard')
            ->with('application_saved', "Pengajuan berhasil disimpan. Nomor berkas {$application->file_number}, kode tracking {$application->tracking_code}.");
    }

    public function show(Request $request, FileApplication $fileApplication): View
    {
        abort_unless($fileApplication->user_id === $request->user()->id, 403);

        $fileApplication->load([
            'officeService:id,name,category',
            'progressSteps' => fn ($query) => $query->orderBy('position')->orderBy('created_at'),
            'documentRequests' => fn ($query) => $query->latest(),
            'documentRequests.applicationDocument',
            'applicationDocuments' => fn ($query) => $query->latest(),
            'appointments' => fn ($query) => $query->orderByDesc('appointment_date')->orderByDesc('appointment_time'),
        ]);

        return view('user.applications.show', [
            'application' => $fileApplication,
            'statusLabels' => $this->statusLabels(),
            'progressLabels' => $this->progressLabels(),
            'appointmentLabels' => $this->appointmentLabels(),
            'documentStatusLabels' => $this->documentStatusLabels(),
            'transactionRows' => $this->flattenData($fileApplication->transaction_data ?? []),
            'latestPublicNote' => $fileApplication->progressSteps
                ->filter(fn ($step) => filled($step->public_note))
                ->sortByDesc(fn ($step) => $step->updated_at ?? $step->created_at)
                ->first()?->public_note,
            'relatedNotifications' => DB::table('notifications')
                ->where('notifiable_type', \App\Models\User::class)
                ->where('notifiable_id', $request->user()->id)
                ->where('data', 'like', '%"file_application_id":'.$fileApplication->id.'%')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(function ($notification) {
                    $data = json_decode((string) $notification->data, true) ?: [];
                    $notification->title = $data['title'] ?? 'Notifikasi';
                    $notification->message = $data['body'] ?? '';

                    return $notification;
                }),
        ]);
    }

    /**
     * @return array{file_number:string,tracking_code:string}
     */
    private function generateRegistrationNumbers(): array
    {
        $year = now()->format('Y');
        $nextNumber = FileApplication::query()
            ->whereYear('created_at', $year)
            ->lockForUpdate()
            ->count() + 1;

        do {
            $fileNumber = 'BRK-' . $year . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $trackingCode = 'TRK-' . $year . '-' . Str::upper(Str::random(8));
            $nextNumber++;
        } while (
            FileApplication::query()->where('file_number', $fileNumber)->exists()
            || FileApplication::query()->where('tracking_code', $trackingCode)->exists()
        );

        return [
            'file_number' => $fileNumber,
            'tracking_code' => $trackingCode,
        ];
    }

    /**
     * @param array<string, mixed> $validated
     */
    private function findSelectedService(array $validated): ?OfficeService
    {
        $query = OfficeService::query()->where('is_active', true);

        if (! empty($validated['office_service_id'])) {
            return (clone $query)->where('id', $validated['office_service_id'])->first();
        }

        if (! empty($validated['client_service'])) {
            $query->where('name', $validated['client_service']);

            if (! empty($validated['service_category'])) {
                $query->where('category', $validated['service_category']);
            }

            return $query->first();
        }

        return null;
    }

    private function resolveServiceCode(?string $serviceCode, string $serviceName): string
    {
        if (filled($serviceCode)) {
            return Str::of($serviceCode)->trim()->lower()->replace('-', '_')->toString();
        }

        $normalized = Str::of($serviceName)->lower()->ascii()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString();

        return [
            'jual_beli' => 'jual_beli_tanah',
            'jual_beli_tanah' => 'jual_beli_tanah',
            'hibah' => 'hibah',
            'balik_nama_sertifikat' => 'balik_nama_sertifikat',
            'skmht_apht' => 'skmht_apht',
            'sewa_menyewa' => 'sewa_menyewa',
            'pendirian_pt' => 'pendirian_pt',
            'perubahan_pt' => 'perubahan_pt',
            'legalisasi' => 'legalisasi',
            'waarmerking' => 'waarmerking',
            'perjanjian_kerjasama' => 'perjanjian_kerjasama',
            'perjanjian_kerja_sama' => 'perjanjian_kerjasama',
        ][$normalized] ?? $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTransactionData(Request $request, string $serviceCode): array
    {
        $data = $request->input('transaction_data', $request->input('object_data', []));

        if (! is_array($data)) {
            $data = [];
        }

        $legacyFields = collect($request->except([
            '_token',
            'agreement',
            'service_code',
            'office_service_id',
            'client_service',
            'service_category',
            'applicant_name',
            'applicant_phone',
            'applicant_email',
            'note',
            'note_for_staff',
            'parties',
            'transaction_data',
            'object_data',
        ]))
            ->filter(fn ($value, $key) => is_string($key) && str_starts_with($key, 'field_'))
            ->all();

        if ($legacyFields !== []) {
            $data['legacy_fields'] = $legacyFields;
        }

        $data['service_code'] = $serviceCode;

        return $data;
    }

    private function storeApplicationParties(FileApplication $application, Request $request, string $applicantName, string $serviceCode): void
    {
        $parties = $request->input('parties', []);

        if (! is_array($parties) || $parties === []) {
            $parties = $this->fallbackParties($applicantName, $serviceCode);
        }

        foreach ($parties as $party) {
            if (! is_array($party)) {
                continue;
            }

            $application->applicationParties()->create([
                'party_role' => $party['party_role'] ?? $party['role'] ?? 'pihak_pertama',
                'party_type' => $party['party_type'] ?? 'perorangan',
                'name' => $party['name'] ?? null,
                'nik' => $party['nik'] ?? null,
                'phone' => $party['phone'] ?? null,
                'address' => $party['address'] ?? null,
                'marital_status' => $party['marital_status'] ?? null,
                'spouse_name' => $party['spouse_name'] ?? null,
                'spouse_nik' => $party['spouse_nik'] ?? null,
                'company_name' => $party['company_name'] ?? null,
                'company_npwp' => $party['company_npwp'] ?? null,
                'position' => $party['position'] ?? null,
                'is_power_of_attorney' => filter_var($party['is_power_of_attorney'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'power_of_attorney_name' => $party['power_of_attorney_name'] ?? null,
                'power_of_attorney_nik' => $party['power_of_attorney_nik'] ?? null,
                'extra_data' => $party['extra_data'] ?? null,
            ]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fallbackParties(string $applicantName, string $serviceCode): array
    {
        $parties = [[
            'party_role' => 'pihak_pertama',
            'party_type' => 'perorangan',
            'name' => $applicantName,
        ]];

        if (in_array($serviceCode, [
            'jual_beli_tanah',
            'hibah',
            'skmht_apht',
            'sewa_menyewa',
            'perjanjian_kerjasama',
        ], true)) {
            $parties[] = [
                'party_role' => 'pihak_kedua',
                'party_type' => 'perorangan',
                'name' => null,
            ];
        }

        return $parties;
    }

    /**
     * @param array<int, string> $storedPrivatePaths
     */
    private function storeApplicationDocuments(FileApplication $application, Request $request, array &$storedPrivatePaths): void
    {
        foreach ($this->uploadedApplicationFiles($request) as $index => $file) {
            $extension = $file->extension() ?: $file->getClientOriginalExtension();
            $path = "applications/{$application->id}/documents/" . Str::uuid() . '.' . strtolower($extension);

            $storedPath = Storage::disk('private')->putFileAs(
                "applications/{$application->id}/documents",
                $file,
                basename($path)
            );

            if ($storedPath === false) {
                throw new RuntimeException('Dokumen gagal disimpan. Silakan coba lagi.');
            }

            $storedPrivatePaths[] = $path;

            ApplicationDocument::create([
                'file_application_id' => $application->id,
                'document_name' => $this->documentNameFor($request, $index),
                'document_type' => $this->documentTypeFor($request, $index),
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'uploaded',
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function uploadedFileValidationRules(Request $request): array
    {
        $rules = [];

        foreach (array_keys($request->allFiles()) as $key) {
            $rules[$key] = ['nullable'];

            if (is_array($request->file($key))) {
                $rules[$key . '.*'] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:2048'];
            } else {
                $rules[$key][] = 'file';
                $rules[$key][] = 'mimes:pdf,jpg,jpeg,png';
                $rules[$key][] = 'mimetypes:application/pdf,image/jpeg,image/png';
                $rules[$key][] = 'max:2048';
            }
        }

        return $rules;
    }

    /**
     * @return array<int, UploadedFile>
     */
    private function uploadedApplicationFiles(Request $request): array
    {
        $files = [];

        foreach ($request->allFiles() as $key => $file) {
            foreach ($this->flattenUploadedFiles($file) as $uploadedFile) {
                if ($uploadedFile instanceof UploadedFile && $uploadedFile->isValid()) {
                    $files[] = $uploadedFile;
                }
            }
        }

        return $files;
    }

    /**
     * @return array<int, UploadedFile>
     */
    private function flattenUploadedFiles(mixed $file): array
    {
        if ($file instanceof UploadedFile) {
            return [$file];
        }

        if (! is_array($file)) {
            return [];
        }

        return collect($file)
            ->flatMap(fn ($item) => $this->flattenUploadedFiles($item))
            ->values()
            ->all();
    }

    private function documentNameFor(Request $request, int $index): string
    {
        $names = $request->input('document_names', []);

        if (is_array($names) && filled($names[$index] ?? null)) {
            return (string) $names[$index];
        }

        return 'Dokumen ' . ($index + 1);
    }

    private function documentTypeFor(Request $request, int $index): ?string
    {
        $types = $request->input('document_types', []);

        if (is_array($types) && filled($types[$index] ?? null)) {
            return (string) $types[$index];
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            'submitted' => 'Diajukan',
            'in_process' => 'Dalam Proses',
            'waiting_document' => 'Menunggu Dokumen',
            'waiting_client' => 'Menunggu Tindakan Anda',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'rejected' => 'Ditolak',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function progressLabels(): array
    {
        return [
            'pending' => 'Belum Dimulai',
            'running' => 'Sedang Diproses',
            'in_progress' => 'Sedang Diproses',
            'waiting_client' => 'Menunggu Client',
            'need_document' => 'Perlu Dokumen',
            'done' => 'Selesai',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'rejected' => 'Ditolak',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function appointmentLabels(): array
    {
        return [
            'requested' => 'Menunggu ACC',
            'pending' => 'Menunggu ACC',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'alternative_proposed' => 'Jadwal Alternatif',
            'cancelled' => 'Dibatalkan',
            'completed' => 'Selesai',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function documentStatusLabels(): array
    {
        return [
            'pending' => 'Menunggu',
            'uploaded' => 'Diunggah',
            'approved' => 'Diterima',
            'verified' => 'Diterima',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
        ];
    }

    private function flattenData(array $data, string $prefix = ''): array
    {
        $rows = [];

        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $label = trim($prefix.' '.$this->humanizeKey((string) $key));

            if (is_array($value)) {
                if ($value === []) {
                    continue;
                }

                if (array_is_list($value) && collect($value)->every(fn ($item) => ! is_array($item))) {
                    $rows[] = ['label' => $label, 'value' => implode(', ', $value)];
                    continue;
                }

                $rows = array_merge($rows, $this->flattenData($value, $label));
                continue;
            }

            $rows[] = [
                'label' => $label,
                'value' => is_bool($value) ? ($value ? 'Ya' : 'Tidak') : (string) $value,
            ];
        }

        return $rows;
    }

    private function humanizeKey(string $key): string
    {
        return str($key)
            ->replace(['_', '-'], ' ')
            ->title()
            ->toString();
    }
}
