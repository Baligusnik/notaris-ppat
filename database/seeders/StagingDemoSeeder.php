<?php

namespace Database\Seeders;

use App\Enums\RepertoriumPeriodStatus;
use App\Enums\RepertoriumType;
use App\Models\ApplicationDocument;
use App\Models\ApplicationParty;
use App\Models\Appointment;
use App\Models\DeedNumbering;
use App\Models\DocumentRequest;
use App\Models\FileApplication;
use App\Models\FileProgressStep;
use App\Models\OfficeService;
use App\Models\RepertoriumPeriod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class StagingDemoSeeder extends Seeder
{
    /**
     * Seed staging-only representative data with dummy identities.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('StagingDemoSeeder tidak berjalan pada production.');

            return;
        }

        $password = env('NOMS_STAGING_DEMO_PASSWORD');

        if (! $password && ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Set NOMS_STAGING_DEMO_PASSWORD sebelum menjalankan StagingDemoSeeder di staging.');
        }

        $password ??= 'local-staging-demo-password';

        DB::transaction(function () use ($password): void {
            $this->call(OfficeServiceSeeder::class);
            $this->seedWorkflowSteps();

            $notary = $this->user('Notary Staging', 'notary@example.test', 'notary', $password);
            $admin = $this->user('Admin Staging', 'admin@example.test', 'admin', $password);
            $staff1 = $this->user('Staff Approved 1', 'staff1@example.test', 'staff', $password, 'approved', $notary);
            $staff2 = $this->user('Staff Approved 2', 'staff2@example.test', 'staff', $password, 'approved', $notary);
            $pendingStaff = $this->user('Staff Pending', 'staff-pending@example.test', 'staff', $password, 'pending');
            $clients = collect([
                $this->user('Client Staging 1', 'client1@example.test', 'client', $password),
                $this->user('Client Staging 2', 'client2@example.test', 'client', $password),
                $this->user('Client Staging 3', 'client3@example.test', 'client', $password),
            ]);

            $applications = $this->seedApplications($clients, $staff1, $staff2);
            $this->seedDocuments($applications, $staff1, $clients);
            $this->seedAppointments($applications, $admin);
            $this->seedRepertorium($notary, $admin, $applications);
            $this->seedNotifications($clients->first(), $staff2, $notary);
            $this->seedAuditEvents($notary, $admin, $staff1, $pendingStaff, $applications->first());
        });
    }

    private function user(string $name, string $email, string $role, string $password, string $approval = 'approved', ?User $approver = null): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => '0800000000',
                'position' => $role === 'staff' ? 'Staff Staging' : null,
                'role' => $role,
                'status' => 'active',
                'approval_status' => $role === 'staff' ? $approval : 'approved',
                'approved_by' => $approval === 'approved' ? $approver?->id : null,
                'approved_at' => $approval === 'approved' ? now() : null,
                'password' => Hash::make($password),
            ],
        );
    }

    /**
     * @param \Illuminate\Support\Collection<int, User> $clients
     * @return \Illuminate\Support\Collection<int, FileApplication>
     */
    private function seedApplications($clients, User $staff1, User $staff2)
    {
        $statuses = [
            ['draft', 'jual_beli_tanah', 1],
            ['submitted', 'hibah', 1],
            ['submitted', 'balik_nama_sertifikat', 1],
            ['in_process', 'skmht_apht', 4],
            ['in_process', 'sewa_menyewa', 5],
            ['in_process', 'pendirian_pt', 6],
            ['waiting_client', 'perubahan_pt', 3],
            ['waiting_client', 'legalisasi', 2],
            ['completed', 'waarmerking', 7],
            ['completed', 'perjanjian_kerjasama', 10],
            ['cancelled', 'jual_beli_tanah', 2],
            ['rejected', 'hibah', 2],
        ];

        return collect($statuses)->map(function (array $row, int $index) use ($clients, $staff1, $staff2): FileApplication {
            [$status, $serviceCode, $step] = $row;
            $client = $clients[$index % $clients->count()];
            $service = $this->serviceFor($serviceCode);
            $number = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);

            $application = FileApplication::updateOrCreate(
                ['tracking_code' => 'STG-2026-'.$number],
                [
                    'user_id' => $client->id,
                    'office_service_id' => $service?->id,
                    'service_code' => $serviceCode,
                    'file_number' => 'STG-BRK-2026-'.$number,
                    'applicant_name' => $client->name,
                    'applicant_phone' => $client->phone,
                    'applicant_email' => $client->email,
                    'status' => $status,
                    'current_step' => $step,
                    'note_for_staff' => 'Data dummy staging untuk uji alur '.$serviceCode.'.',
                    'transaction_data' => [
                        'object_address' => 'Alamat objek dummy '.$number,
                        'transaction_value' => 100000000 + ($index * 2500000),
                        'document_purpose' => 'Simulasi staging tanpa data asli.',
                    ],
                    'submitted_at' => $status === 'draft' ? null : now()->subDays(12 - $index),
                    'completed_at' => $status === 'completed' ? now()->subDays(1) : null,
                ],
            );

            ApplicationParty::updateOrCreate(
                ['file_application_id' => $application->id, 'party_role' => 'pihak_pertama'],
                ['party_type' => 'perorangan', 'name' => 'Pihak Pertama Dummy '.$number, 'nik' => '330000000000'.str_pad($number, 4, '0', STR_PAD_LEFT), 'phone' => '08110000'.$number, 'address' => 'Alamat pihak pertama dummy'],
            );
            ApplicationParty::updateOrCreate(
                ['file_application_id' => $application->id, 'party_role' => 'pihak_kedua'],
                ['party_type' => 'perorangan', 'name' => 'Pihak Kedua Dummy '.$number, 'nik' => '330000000001'.str_pad($number, 4, '0', STR_PAD_LEFT), 'phone' => '08220000'.$number, 'address' => 'Alamat pihak kedua dummy'],
            );

            $this->seedProgress($application, $step, $index % 2 === 0 ? $staff1 : $staff2, $status);

            return $application;
        });
    }

    private function seedProgress(FileApplication $application, int $currentStep, User $staff, string $applicationStatus): void
    {
        $steps = DB::table('service_workflow_steps')
            ->where('service_code', $application->service_code)
            ->where('is_active', true)
            ->orderBy('step_number')
            ->limit(max($currentStep, 1))
            ->get();

        foreach ($steps as $step) {
            $status = $step->step_number < $currentStep ? 'completed' : 'in_progress';

            if (in_array($applicationStatus, ['completed', 'cancelled', 'rejected'], true)) {
                $status = $applicationStatus === 'completed' ? 'completed' : $applicationStatus;
            }

            FileProgressStep::updateOrCreate(
                ['file_application_id' => $application->id, 'position' => $step->step_number],
                [
                    'title' => $step->step_name,
                    'status' => $status,
                    'public_note' => $status === 'completed' ? 'Tahapan selesai pada data staging.' : 'Tahapan sedang diproses pada data staging.',
                    'internal_note' => 'Catatan internal dummy staging.',
                    'updated_by' => $staff->id,
                    'started_at' => now()->subDays(10 - $step->step_number),
                    'finished_at' => $status === 'completed' ? now()->subDays(9 - $step->step_number) : null,
                ],
            );
        }
    }

    /**
     * @param \Illuminate\Support\Collection<int, FileApplication> $applications
     * @param \Illuminate\Support\Collection<int, User> $clients
     */
    private function seedDocuments($applications, User $staff, $clients): void
    {
        $cases = [
            ['pending', null],
            ['uploaded', 'uploaded'],
            ['approved', 'approved'],
            ['rejected', 'rejected'],
        ];

        foreach ($cases as $index => [$requestStatus, $documentStatus]) {
            $application = $applications[$index + 1];
            $request = DocumentRequest::updateOrCreate(
                ['file_application_id' => $application->id, 'document_name' => 'Dokumen Dummy '.$requestStatus],
                [
                    'client_instruction' => 'Upload dokumen dummy untuk staging.',
                    'internal_note' => 'Permintaan dokumen dibuat oleh seeder staging.',
                    'rejection_reason' => $requestStatus === 'rejected' ? 'Dokumen dummy kurang jelas.' : null,
                    'due_date' => now()->addDays(7),
                    'status' => $requestStatus,
                    'requested_by' => $staff->id,
                    'requested_at' => now()->subDays(3),
                    'uploaded_at' => $documentStatus ? now()->subDays(2) : null,
                    'verified_by' => in_array($requestStatus, ['approved', 'rejected'], true) ? $staff->id : null,
                    'verified_at' => in_array($requestStatus, ['approved', 'rejected'], true) ? now()->subDay() : null,
                ],
            );

            if ($documentStatus) {
                $path = 'applications/'.$application->id.'/staging-dummy-'.$documentStatus.'.txt';
                Storage::disk('private')->put($path, 'Dokumen dummy staging, bukan dokumen asli.');

                $document = ApplicationDocument::updateOrCreate(
                    ['file_application_id' => $application->id, 'document_name' => 'Dokumen Dummy '.$documentStatus],
                    [
                        'document_request_id' => $request->id,
                        'document_type' => 'txt',
                        'file_path' => $path,
                        'original_name' => 'staging-dummy-'.$documentStatus.'.txt',
                        'mime_type' => 'text/plain',
                        'file_size' => strlen('Dokumen dummy staging, bukan dokumen asli.'),
                        'status' => $documentStatus,
                        'uploaded_by' => $clients[$index % $clients->count()]->id,
                        'verified_by' => in_array($documentStatus, ['approved', 'rejected'], true) ? $staff->id : null,
                        'verified_at' => in_array($documentStatus, ['approved', 'rejected'], true) ? now()->subDay() : null,
                        'note' => $documentStatus === 'rejected' ? 'Catatan penolakan dummy.' : null,
                    ],
                );

                $request->update(['application_document_id' => $document->id]);
            }
        }
    }

    /**
     * @param \Illuminate\Support\Collection<int, FileApplication> $applications
     */
    private function seedAppointments($applications, User $admin): void
    {
        foreach (['pending', 'approved', 'alternative_proposed', 'completed', 'cancelled'] as $index => $status) {
            $application = $applications[$index + 2];

            Appointment::updateOrCreate(
                ['file_application_id' => $application->id, 'title' => 'Jadwal Staging '.$status],
                [
                    'user_id' => $application->user_id,
                    'appointment_date' => now()->addDays($index + 1)->toDateString(),
                    'appointment_time' => sprintf('%02d:00', 9 + $index),
                    'mode' => 'offline',
                    'status' => $status,
                    'feedback' => 'Catatan jadwal dummy staging.',
                    'approved_by' => $status !== 'pending' ? $admin->id : null,
                ],
            );
        }
    }

    /**
     * @param \Illuminate\Support\Collection<int, FileApplication> $applications
     */
    private function seedRepertorium(User $notary, User $admin, $applications): void
    {
        $open = $this->period(RepertoriumType::NotarialDeed->value, 'open', $notary);
        $locked = $this->period(RepertoriumType::Legalization->value, 'locked', $notary);
        $this->period(RepertoriumType::Ppat->value, 'open', $notary);

        DeedNumbering::updateOrCreate(
            ['repertorium_period_id' => $open->id, 'sequence_number' => 1],
            [
                'category' => 'notary',
                'type' => RepertoriumType::NotarialDeed->value,
                'serial_number' => 1,
                'deed_number' => 'STG-001',
                'monthly_number' => '001/VII/2026',
                'deed_title' => 'Akta Dummy Staging',
                'deed_date' => now()->toDateString(),
                'entry_date' => now()->toDateString(),
                'application_id' => $applications->first()?->id,
                'party_primary' => 'Pihak Dummy A',
                'party_secondary' => 'Pihak Dummy B',
                'normalized_parties' => 'pihak dummy a pihak dummy b',
                'party_names' => ['Pihak Dummy A', 'Pihak Dummy B'],
                'document_title' => 'Akta Dummy Staging',
                'object_summary' => 'Objek dummy',
                'transaction_summary' => 'Transaksi dummy',
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
                'status' => 'active',
            ],
        );

        DeedNumbering::updateOrCreate(
            ['repertorium_period_id' => $locked->id, 'sequence_number' => 1],
            [
                'category' => 'legalization',
                'type' => RepertoriumType::Legalization->value,
                'serial_number' => 1,
                'deed_number' => 'STG-VOID-001',
                'monthly_number' => '001/VII/2026-LEG',
                'deed_title' => 'Legalisasi Void Dummy',
                'deed_date' => now()->toDateString(),
                'entry_date' => now()->toDateString(),
                'party_primary' => 'Penanda Tangan Dummy',
                'party_secondary' => null,
                'normalized_parties' => 'penanda tangan dummy',
                'party_names' => ['Penanda Tangan Dummy'],
                'document_title' => 'Legalisasi Void Dummy',
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
                'status' => 'void',
                'void_reason' => 'Void dummy untuk uji staging.',
                'voided_at' => now(),
                'voided_by' => $notary->id,
            ],
        );
    }

    private function period(string $type, string $status, User $notary): RepertoriumPeriod
    {
        return RepertoriumPeriod::updateOrCreate(
            ['type' => $type, 'year' => (int) now()->year, 'month' => (int) now()->month],
            [
                'status' => $status,
                'opened_at' => now()->subDays(5),
                'opened_by' => $notary->id,
                'locked_at' => $status === RepertoriumPeriodStatus::Locked->value ? now()->subDay() : null,
                'locked_by' => $status === RepertoriumPeriodStatus::Locked->value ? $notary->id : null,
                'lock_reason' => $status === RepertoriumPeriodStatus::Locked->value ? 'Locked dummy staging.' : null,
            ],
        );
    }

    private function seedNotifications(User $client, User $staff, User $notary): void
    {
        foreach ([[$client, 'client'], [$staff, 'staff'], [$notary, 'notary']] as [$user, $role]) {
            DB::table('notifications')->updateOrInsert(
                ['type' => 'staging.demo', 'notifiable_type' => User::class, 'notifiable_id' => $user->id],
                [
                    'id' => (string) Str::uuid(),
                    'type' => 'staging.demo',
                    'notifiable_type' => User::class,
                    'notifiable_id' => $user->id,
                    'data' => json_encode(['title' => 'Notifikasi staging', 'message' => 'Pesan dummy untuk role '.$role]),
                    'read_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }

    private function seedAuditEvents(User $notary, User $admin, User $staff, User $pendingStaff, ?FileApplication $application): void
    {
        foreach ([
            [$notary, 'notary', 'staff.approve', User::class, $pendingStaff->id],
            [$admin, 'admin', 'progress.update', FileApplication::class, $application?->id],
            [$staff, 'staff', 'document.request', FileApplication::class, $application?->id],
        ] as [$actor, $role, $action, $targetType, $targetId]) {
            DB::table('audit_events')->insert([
                'user_id' => $actor->id,
                'role' => $role,
                'actor_role' => $role,
                'action' => $action,
                'category' => 'staging_demo',
                'object_type' => $targetType,
                'object_id' => (string) $targetId,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'application_id' => $application?->id,
                'status' => 'success',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'NOMS StagingDemoSeeder',
                'metadata' => json_encode(['source' => 'staging_demo_seeder']),
                'created_at' => now(),
            ]);
        }
    }

    private function serviceFor(string $serviceCode): ?OfficeService
    {
        $name = match ($serviceCode) {
            'jual_beli_tanah' => 'Akta Jual Beli / AJB',
            'hibah' => 'Akta Hibah',
            'balik_nama_sertifikat' => 'Balik Nama Sertifikat',
            'skmht_apht' => 'SKMHT',
            'sewa_menyewa' => 'Perjanjian Sewa Menyewa',
            'pendirian_pt' => 'Pendirian PT',
            'perubahan_pt' => 'Perubahan PT',
            'legalisasi' => 'Legalisasi Tanda Tangan',
            'waarmerking' => 'Waarmerking',
            'perjanjian_kerjasama' => 'Akta Perjanjian Kerja Sama',
            default => 'Pendirian PT',
        };

        return OfficeService::where('name', $name)->first();
    }

    private function seedWorkflowSteps(): void
    {
        $workflows = [
            'jual_beli_tanah' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pengecekan Sertifikat', 'Validasi Pajak BPHTB & PPh', 'Pembuatan Draft PPJB / AJB', 'Penjadwalan Tanda Tangan', 'Penandatanganan AJB', 'Proses Balik Nama BPN', 'Pengambilan Sertifikat', 'Selesai'],
            'hibah' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pengecekan Sertifikat', 'Pemeriksaan Hubungan Para Pihak', 'Pembuatan Draft Akta Hibah', 'Penjadwalan Tanda Tangan', 'Penandatanganan Akta Hibah', 'Proses Balik Nama BPN', 'Pengambilan Sertifikat', 'Selesai'],
            'balik_nama_sertifikat' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pengecekan Sertifikat', 'Pemeriksaan Dasar Peralihan Hak', 'Validasi Pajak / Dokumen Pendukung', 'Pengajuan Balik Nama ke BPN', 'Proses Pemeriksaan BPN', 'Sertifikat Selesai', 'Pengambilan Sertifikat', 'Selesai'],
            'skmht_apht' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pemeriksaan Data Debitur & Kreditur', 'Pengecekan Sertifikat Jaminan', 'Pembuatan Draft SKMHT/APHT', 'Penjadwalan Tanda Tangan', 'Penandatanganan SKMHT/APHT', 'Pendaftaran Hak Tanggungan', 'Terbit Sertifikat Hak Tanggungan', 'Selesai'],
            'sewa_menyewa' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pemeriksaan Data Para Pihak', 'Pembuatan Draft Perjanjian Sewa', 'Review Draft', 'Penjadwalan Tanda Tangan', 'Penandatanganan Perjanjian', 'Finalisasi Dokumen', 'Penyerahan Dokumen', 'Selesai'],
            'pendirian_pt' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pengecekan Nama Perseroan', 'Pemeriksaan Data Pendiri & Pengurus', 'Pembuatan Draft Akta Pendirian', 'Review Draft', 'Penandatanganan Akta', 'Pengajuan ke Kemenkumham', 'Terbit SK Kemenkumham', 'Penyerahan Dokumen', 'Selesai'],
            'perubahan_pt' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pemeriksaan Data Perseroan', 'Pemeriksaan Keputusan RUPS', 'Pembuatan Draft Akta Perubahan', 'Review Draft', 'Penandatanganan Akta', 'Pengajuan Perubahan ke Kemenkumham', 'Terbit Persetujuan / Penerimaan', 'Penyerahan Dokumen', 'Selesai'],
            'legalisasi' => ['Pengajuan Diterima', 'Validasi Identitas', 'Pemeriksaan Dokumen', 'Penjadwalan Tanda Tangan', 'Penandatanganan di Hadapan Notaris', 'Proses Legalisasi', 'Penyerahan Dokumen', 'Selesai'],
            'waarmerking' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pemeriksaan Dokumen', 'Pendaftaran Surat di Bawah Tangan', 'Pencatatan Register', 'Penyerahan Dokumen', 'Selesai'],
            'perjanjian_kerjasama' => ['Pengajuan Diterima', 'Validasi Berkas', 'Pemeriksaan Data Para Pihak', 'Pembuatan Draft Perjanjian Kerjasama', 'Review Draft', 'Revisi Draft', 'Penjadwalan Tanda Tangan', 'Penandatanganan Perjanjian', 'Finalisasi Dokumen', 'Penyerahan Dokumen', 'Selesai'],
        ];

        foreach ($workflows as $serviceCode => $steps) {
            foreach ($steps as $index => $name) {
                DB::table('service_workflow_steps')->updateOrInsert(
                    ['service_code' => $serviceCode, 'step_number' => $index + 1],
                    ['step_name' => $name, 'description' => 'Workflow dummy staging.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                );
            }
        }
    }
}
