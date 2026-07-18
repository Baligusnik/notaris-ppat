<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\ProgressStatus;
use App\Http\Controllers\Controller;
use App\Models\FileApplication;
use App\Models\FileProgressStep;
use App\Models\ServiceWorkflowStep;
use App\Services\ApplicationStatusService;
use App\Services\AuditTrailService;
use App\Services\DatabaseNotificationService;
use App\Services\ServiceWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FileProgressController extends Controller
{
    public function store(
        Request $request,
        FileApplication $fileApplication,
        AuditTrailService $auditTrail,
        ApplicationStatusService $applicationStatusService,
        ServiceWorkflowService $workflowService,
        DatabaseNotificationService $notifications,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'service_workflow_step_id' => ['required', 'integer', 'exists:service_workflow_steps,id'],
            'step_status' => ['required', Rule::in(['pending', 'current', 'done', 'need_document', 'rejected', 'completed'])],
            'public_note' => ['nullable', 'string', 'max:5000'],
            'internal_note' => ['nullable', 'string', 'max:5000'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        if (! $fileApplication->service_code) {
            throw ValidationException::withMessages([
                'service_workflow_step_id' => 'Pengajuan ini belum memiliki service_code, sehingga tahapan layanan belum bisa dipilih.',
            ]);
        }

        $workflowStep = ServiceWorkflowStep::query()
            ->where('id', $validated['service_workflow_step_id'])
            ->where('service_code', $fileApplication->service_code)
            ->where('is_active', true)
            ->first();

        if (! $workflowStep) {
            throw ValidationException::withMessages([
                'service_workflow_step_id' => 'Tahapan yang dipilih tidak sesuai dengan jenis layanan pengajuan ini.',
            ]);
        }

        $workflowService->ensureStepCanBeUpdated($fileApplication, $workflowStep);

        $lastStepNumber = ServiceWorkflowStep::query()
            ->where('service_code', $fileApplication->service_code)
            ->where('is_active', true)
            ->max('step_number');

        $progressStatus = $this->progressStatus($validated['step_status']);
        $applicationStatus = $this->applicationStatus(
            $validated['step_status'],
            (int) $workflowStep->step_number,
            (int) $lastStepNumber,
            $workflowStep->step_name
        );

        $oldApplicationStatus = $fileApplication->status;
        $legacyPublicNote = $validated['note'] ?? null;

        if (! $applicationStatusService->canTransition($fileApplication->status, $applicationStatus, $request->user())) {
            throw ValidationException::withMessages([
                'step_status' => 'Perubahan status pengajuan tidak sesuai alur yang diizinkan.',
            ]);
        }

        $progressStep = DB::transaction(function () use ($request, $fileApplication, $workflowStep, $validated, $progressStatus, $applicationStatus, $legacyPublicNote): FileProgressStep {
            if ($progressStatus === ProgressStatus::InProgress->value) {
                FileProgressStep::query()
                    ->where('file_application_id', $fileApplication->id)
                    ->where('status', ProgressStatus::InProgress->value)
                    ->update(['status' => ProgressStatus::Pending->value]);
            }

            $progressStep = FileProgressStep::create([
                'file_application_id' => $fileApplication->id,
                'position' => $workflowStep->step_number,
                'title' => $workflowStep->step_name,
                'status' => $progressStatus,
                'public_note' => $validated['public_note'] ?? $legacyPublicNote,
                'internal_note' => $validated['internal_note'] ?? null,
                'updated_by' => $request->user()->id,
                'started_at' => $progressStatus === ProgressStatus::Pending->value ? null : now(),
                'finished_at' => $progressStatus === ProgressStatus::Completed->value ? now() : null,
            ]);

            $fileApplication->update([
                'current_step' => $workflowStep->step_number,
                'status' => $applicationStatus,
                'completed_at' => $applicationStatus === ApplicationStatus::Completed->value ? now() : null,
            ]);

            return $progressStep;
        });

        $auditTrail->record($request, 'application.progress.updated', 'success', 'file_progress_step', (string) $progressStep->id, [
            'file_application_id' => $fileApplication->id,
            'old_application_status' => $oldApplicationStatus,
            'new_application_status' => $applicationStatus,
            'progress_status' => $progressStatus,
            'public_note_changed' => filled($progressStep->public_note),
            'internal_note_changed' => filled($progressStep->internal_note),
        ]);

        if ($fileApplication->user) {
            $notifications->notify(
                $fileApplication->user,
                'application.progress.updated',
                'Progress berkas diperbarui',
                "{$fileApplication->file_number}: {$progressStep->title}.",
                route('user.dashboard', ['open' => 'applications'], false),
                ['file_application_id' => $fileApplication->id, 'progress_step_id' => $progressStep->id, 'status' => $applicationStatus],
            );
        }

        return redirect()
            ->route('admin.applications.show', $fileApplication)
            ->with('admin_message', 'Progress pengajuan berhasil diperbarui.');
    }

    private function progressStatus(string $status): string
    {
        return ProgressStatus::normalize($status) ?? ProgressStatus::InProgress->value;
    }

    private function applicationStatus(string $status, int $stepNumber, int $lastStepNumber, string $stepName): string
    {
        if ($status === 'need_document') {
            return ApplicationStatus::WaitingClient->value;
        }

        if ($status === 'rejected') {
            return ApplicationStatus::Rejected->value;
        }

        if ($status === 'completed' || ($status === 'done' && ($stepNumber >= $lastStepNumber || str($stepName)->lower()->contains('selesai')))) {
            return ApplicationStatus::Completed->value;
        }

        return match ($status) {
            'pending' => ApplicationStatus::Submitted->value,
            default => ApplicationStatus::InProcess->value,
        };
    }
}
