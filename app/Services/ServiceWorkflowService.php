<?php

namespace App\Services;

use App\Enums\ProgressStatus;
use App\Models\FileApplication;
use App\Models\FileProgressStep;
use App\Models\ServiceWorkflowStep;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ServiceWorkflowService
{
    public function getWorkflowForService(?string $serviceCode): Collection
    {
        if (! $serviceCode) {
            return collect();
        }

        return ServiceWorkflowStep::query()
            ->where('service_code', $serviceCode)
            ->where('is_active', true)
            ->orderBy('step_number')
            ->get();
    }

    public function initializeApplicationWorkflow(FileApplication $application, ?int $updatedBy = null): ?FileProgressStep
    {
        $firstStep = $this->getWorkflowForService($application->service_code)->first();

        return $application->progressSteps()->create([
            'position' => $firstStep?->step_number ?? 1,
            'title' => $firstStep?->step_name ?? 'Pengajuan Diterima',
            'status' => ProgressStatus::Completed->value,
            'public_note' => 'Pengajuan berhasil diterima oleh sistem.',
            'updated_by' => $updatedBy,
            'started_at' => now(),
            'finished_at' => now(),
        ]);
    }

    public function getNextStep(FileApplication $application): ?ServiceWorkflowStep
    {
        $current = (int) ($application->current_step ?: 1);

        return $this->getWorkflowForService($application->service_code)
            ->first(fn (ServiceWorkflowStep $step) => (int) $step->step_number > $current);
    }

    public function canCompleteStep(FileApplication $application, int $stepNumber): bool
    {
        $current = (int) ($application->current_step ?: 1);

        return $stepNumber <= $current + 1;
    }

    public function validateWorkflow(?string $serviceCode): array
    {
        $steps = $this->getWorkflowForService($serviceCode);
        $errors = [];

        if ($steps->isEmpty()) {
            $errors[] = 'Workflow belum memiliki step aktif.';
        }

        $duplicates = $steps->groupBy('step_number')->filter(fn ($group) => $group->count() > 1);
        if ($duplicates->isNotEmpty()) {
            $errors[] = 'Terdapat nomor step duplikat: '.$duplicates->keys()->implode(', ');
        }

        if ($steps->contains(fn ($step) => blank($step->step_name))) {
            $errors[] = 'Terdapat step tanpa nama.';
        }

        return $errors;
    }

    public function ensureStepCanBeUpdated(FileApplication $application, ServiceWorkflowStep $step): void
    {
        if ($step->service_code !== $application->service_code) {
            throw ValidationException::withMessages([
                'service_workflow_step_id' => 'Tahapan yang dipilih tidak sesuai dengan jenis layanan pengajuan ini.',
            ]);
        }

        if (! $this->canCompleteStep($application, (int) $step->step_number)) {
            throw ValidationException::withMessages([
                'service_workflow_step_id' => 'Tahapan berikutnya tidak dapat diselesaikan sebelum tahapan aktif selesai.',
            ]);
        }
    }
}
