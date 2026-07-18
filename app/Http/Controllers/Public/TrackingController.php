<?php

namespace App\Http\Controllers\Public;

use App\Enums\ApplicationStatus;
use App\Enums\ProgressStatus;
use App\Http\Controllers\Controller;
use App\Models\FileApplication;
use App\Models\ServiceWorkflowStep;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function form(): View
    {
        return view('public.tracking.index');
    }

    public function search(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tracking_code' => ['required', 'string', 'max:80'],
        ], [
            'tracking_code.required' => 'Masukkan kode tracking atau nomor registrasi terlebih dahulu.',
        ]);

        $code = $this->normalizeCode($validated['tracking_code']);
        $application = $this->findApplication($code);

        if (! $application) {
            return back()
                ->withInput()
                ->withErrors(['tracking_code' => 'Kode tracking atau nomor registrasi tidak ditemukan. Periksa kembali kode yang Anda masukkan.']);
        }

        return redirect()->route('public.tracking.show', $application->tracking_code);
    }

    public function show(Request $request, string $trackingCode): View|JsonResponse|RedirectResponse
    {
        $application = $this->findApplication($trackingCode);

        if (! $application) {
            if ($this->expectsPublicJson($request)) {
                return response()->json([
                    'message' => 'Kode tracking atau nomor registrasi tidak ditemukan.',
                ], 404);
            }

            return redirect()
                ->route('public.tracking.form')
                ->withErrors(['tracking_code' => 'Kode tracking atau nomor registrasi tidak ditemukan.']);
        }

        $progressSteps = $application->progressSteps;
        $latestNote = $progressSteps
            ->filter(fn ($step) => filled($step->public_note))
            ->sortByDesc(fn ($step) => $step->updated_at ?? $step->created_at)
            ->first()?->public_note;

        if ($this->expectsPublicJson($request)) {
            return response()->json($this->publicTrackingPayload($application));
        }

        return view('public.tracking.show', [
            'application' => $application,
            'trackingStages' => $this->trackingStages($application),
            'trackingPercent' => $this->trackingPercent($application),
            'latestNote' => $latestNote,
            'actionRequired' => $this->hasActiveDocumentRequest($application),
            'statusLabels' => $this->statusLabels(),
            'progressStatusLabels' => $this->progressStatusLabels(),
        ]);
    }

    private function findApplication(string $code): ?FileApplication
    {
        $normalized = $this->normalizeCode($code);

        return FileApplication::query()
            ->with([
                'officeService',
                'progressSteps' => fn ($query) => $query
                    ->orderBy('position')
                    ->orderBy('created_at'),
                'documentRequests' => fn ($query) => $query
                    ->whereIn('status', ['pending', 'rejected'])
                    ->select('id', 'file_application_id', 'status'),
            ])
            ->where('tracking_code', $normalized)
            ->orWhere('file_number', $normalized)
            ->first();
    }

    private function expectsPublicJson(Request $request): bool
    {
        return $request->expectsJson() || $request->boolean('json');
    }

    /**
     * @return array<string, mixed>
     */
    private function publicTrackingPayload(FileApplication $application): array
    {
        $stages = $this->trackingStages($application);
        $activeStage = $stages->first(fn ($step) => in_array($step['state'], ['running', 'waiting', 'cancelled'], true));
        $currentPosition = (int) ($application->current_step ?: ($activeStage['position'] ?? 1));
        $currentStageName = $activeStage['title']
            ?? $stages->firstWhere('position', $currentPosition)['title']
            ?? $this->statusLabels()[$application->status]
            ?? 'Status diperbarui';

        return [
            'fileNo' => $application->file_number,
            'trackingCode' => $application->tracking_code,
            'serviceName' => $application->officeService?->name ?? 'Layanan belum dipilih',
            'statusLabel' => $currentStageName,
            'applicationStatusLabel' => $this->statusLabels()[$application->status] ?? 'Status diperbarui',
            'statusState' => $this->publicStatusState($application->status),
            'registered' => $this->formatPublicDate($application->submitted_at ?? $application->created_at),
            'completed' => $application->completed_at ? $this->formatPublicDate($application->completed_at) : null,
            'current' => $currentPosition,
            'percent' => $this->trackingPercent($application),
            'actionRequired' => $this->hasActiveDocumentRequest($application),
            'actionMessage' => $this->hasActiveDocumentRequest($application)
                ? 'Terdapat dokumen yang perlu dilengkapi. Silakan login ke akun Anda.'
                : null,
            'steps' => $stages->values()->all(),
        ];
    }

    private function hasActiveDocumentRequest(FileApplication $application): bool
    {
        if ($application->relationLoaded('documentRequests')) {
            return $application->documentRequests->isNotEmpty();
        }

        return $application->documentRequests()
            ->whereIn('status', ['pending', 'rejected'])
            ->exists();
    }

    private function trackingStages(FileApplication $application): Collection
    {
        $workflowSteps = $this->workflowSteps($application);
        $progressByPosition = $application->progressSteps
            ->sortBy(fn ($step) => $step->updated_at ?? $step->created_at)
            ->groupBy('position')
            ->map(fn ($steps) => $steps->last());

        if ($workflowSteps->isEmpty()) {
            return $application->progressSteps
                ->sortBy('position')
                ->values()
                ->map(fn ($step) => $this->stageFromProgress($step));
        }

        $currentStep = (int) ($application->current_step ?: 1);

        return $workflowSteps->map(function (ServiceWorkflowStep $workflowStep) use ($progressByPosition, $application, $currentStep) {
            $progress = $progressByPosition->get($workflowStep->step_number);
            $state = $this->stageState($workflowStep, $progress, $application, $currentStep);

            return [
                'position' => (int) $workflowStep->step_number,
                'title' => $workflowStep->step_name,
                'statusLabel' => $this->stageLabel($state),
                'state' => $state,
                'date' => $progress ? $this->formatPublicDateTime($progress->finished_at ?? $progress->started_at ?? $progress->created_at) : null,
                'note' => $progress?->public_note,
            ];
        })->values();
    }

    private function workflowSteps(FileApplication $application): Collection
    {
        $serviceCode = $this->workflowServiceCode($application);

        if (! $serviceCode) {
            return collect();
        }

        return ServiceWorkflowStep::query()
            ->where('service_code', $serviceCode)
            ->where('is_active', true)
            ->orderBy('step_number')
            ->get();
    }

    private function workflowServiceCode(FileApplication $application): ?string
    {
        $candidates = collect([
            $application->service_code,
            $application->officeService?->name ? str($application->officeService->name)
                ->lower()
                ->replace(['/', '&'], ' ')
                ->squish()
                ->snake('_')
                ->toString() : null,
        ])->filter()->unique()->values();

        foreach ($candidates as $candidate) {
            if (ServiceWorkflowStep::query()->where('service_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $candidates->first();
    }

    private function stageFromProgress($step): array
    {
        $state = $this->publicProgressState($step->status);

        return [
            'position' => (int) $step->position,
            'title' => $step->title,
            'statusLabel' => $this->stageLabel($state),
            'state' => $state,
            'date' => $this->formatPublicDateTime($step->finished_at ?? $step->started_at ?? $step->created_at),
            'note' => $step->public_note,
        ];
    }

    private function stageState(ServiceWorkflowStep $workflowStep, $progress, FileApplication $application, int $currentStep): string
    {
        $applicationStatus = ApplicationStatus::normalize($application->status);

        if ($applicationStatus === ApplicationStatus::Cancelled->value || $applicationStatus === ApplicationStatus::Rejected->value) {
            return (int) $workflowStep->step_number === $currentStep ? 'cancelled' : ((int) $workflowStep->step_number < $currentStep ? 'done' : 'pending');
        }

        if ($applicationStatus === ApplicationStatus::Completed->value) {
            return 'done';
        }

        if ($progress) {
            $progressState = $this->publicProgressState($progress->status);

            if ($progressState === 'running' && $applicationStatus === ApplicationStatus::WaitingClient->value && (int) $workflowStep->step_number === $currentStep) {
                return 'waiting';
            }

            return $progressState;
        }

        if ($applicationStatus === ApplicationStatus::Completed->value || (int) $workflowStep->step_number < $currentStep) {
            return 'done';
        }

        if ((int) $workflowStep->step_number === $currentStep) {
            return $applicationStatus === ApplicationStatus::WaitingClient->value ? 'waiting' : 'running';
        }

        return 'pending';
    }

    private function stageLabel(string $state): string
    {
        return match ($state) {
            'done' => 'Selesai',
            'running' => 'Sedang Diproses',
            'waiting' => 'Menunggu Kelengkapan',
            'cancelled' => 'Dibatalkan',
            default => 'Belum Dimulai',
        };
    }

    private function trackingPercent(FileApplication $application): int
    {
        $total = $this->workflowSteps($application)->count() ?: $application->progressSteps->count();

        if ($total < 1) {
            return 0;
        }

        if (ApplicationStatus::normalize($application->status) === ApplicationStatus::Completed->value) {
            return 100;
        }

        $latestProgressPosition = (int) $application->progressSteps
            ->filter(fn ($step) => ProgressStatus::normalize($step->status) !== ProgressStatus::Pending->value)
            ->max('position');
        $currentStep = max(1, (int) ($application->current_step ?: 1), $latestProgressPosition);

        return min(100, (int) floor(($currentStep / $total) * 100));
    }

    private function publicStatusState(string $status): string
    {
        return match (ApplicationStatus::normalize($status)) {
            ApplicationStatus::WaitingClient->value => 'waiting',
            ApplicationStatus::Completed->value => 'done',
            ApplicationStatus::Cancelled->value, ApplicationStatus::Rejected->value => 'cancelled',
            default => 'running',
        };
    }

    private function publicProgressState(string $status): string
    {
        return match (ProgressStatus::normalize($status)) {
            ProgressStatus::Completed->value => 'done',
            'cancelled' => 'cancelled',
            ProgressStatus::InProgress->value, ProgressStatus::WaitingClient->value => 'running',
            default => 'pending',
        };
    }

    private function formatPublicDate($date): string
    {
        return $date?->translatedFormat('d M Y') ?? '-';
    }

    private function formatPublicDateTime($date): string
    {
        return $date?->translatedFormat('d M Y, H:i') ?? '-';
    }

    private function normalizeCode(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            'submitted' => 'Diajukan',
            'in_process' => 'Sedang Diproses',
            'waiting_document' => 'Menunggu Tindakan Anda',
            'waiting_client' => 'Menunggu Tindakan Anda',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function progressStatusLabels(): array
    {
        return [
            'pending' => 'Menunggu',
            'running' => 'Berjalan',
            'in_progress' => 'Berjalan',
            'waiting_client' => 'Menunggu Client',
            'done' => 'Selesai',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }
}
