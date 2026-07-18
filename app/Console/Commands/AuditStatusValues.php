<?php

namespace App\Console\Commands;

use App\Enums\ApplicationDocumentStatus;
use App\Enums\ApplicationStatus;
use App\Enums\AppointmentStatus;
use App\Enums\DocumentRequestStatus;
use App\Enums\ProgressStatus;
use App\Enums\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditStatusValues extends Command
{
    protected $signature = 'noms:audit-status-values';

    protected $description = 'Membaca nilai role, status, dan service code unik tanpa mengubah database.';

    public function handle(): int
    {
        $targets = $this->targets();

        foreach ($targets as $label => $target) {
            [$table, $column, $normalizer] = $target;
            $this->newLine();
            $this->info($label);

            $rows = DB::table($table)
                ->selectRaw("{$column} as value, count(*) as total")
                ->groupBy($column)
                ->orderBy($column)
                ->get();

            if ($rows->isEmpty()) {
                $this->line('  - kosong');
                continue;
            }

            foreach ($rows as $row) {
                $value = $row->value ?? 'NULL';
                $normalized = $normalizer($row->value);
                $suffix = $normalized && $normalized !== $row->value ? " -> {$normalized}" : '';
                $this->line("  - {$value}: {$row->total}{$suffix}");
            }
        }

        $this->newLine();
        $this->info('Audit selesai. Tidak ada data yang diubah.');

        return self::SUCCESS;
    }

    private function targets(): array
    {
        return [
            'users.role' => ['users', 'role', fn ($value) => UserRole::normalize($value)],
            'users.status' => ['users', 'status', fn ($value) => $value],
            'users.approval_status' => ['users', 'approval_status', fn ($value) => $value],
            'file_applications.status' => ['file_applications', 'status', fn ($value) => ApplicationStatus::normalize($value)],
            'file_progress_steps.status' => ['file_progress_steps', 'status', fn ($value) => ProgressStatus::normalize($value)],
            'document_requests.status' => ['document_requests', 'status', fn ($value) => DocumentRequestStatus::normalize($value)],
            'application_documents.status' => ['application_documents', 'status', fn ($value) => ApplicationDocumentStatus::normalize($value)],
            'appointments.status' => ['appointments', 'status', fn ($value) => AppointmentStatus::normalize($value)],
            'file_applications.service_code' => ['file_applications', 'service_code', fn ($value) => $value],
            'service_workflow_steps.service_code' => ['service_workflow_steps', 'service_code', fn ($value) => $value],
        ];
    }
}
