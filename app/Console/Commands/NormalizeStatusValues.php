<?php

namespace App\Console\Commands;

use App\Enums\ApplicationDocumentStatus;
use App\Enums\ApplicationStatus;
use App\Enums\AppointmentStatus;
use App\Enums\ProgressStatus;
use App\Enums\UserRole;
use App\Services\AuditTrailService;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class NormalizeStatusValues extends Command
{
    protected $signature = 'noms:normalize-status-values
        {--dry-run : Jalankan simulasi tanpa mengubah data. Ini juga mode default.}
        {--apply : Terapkan perubahan. Jangan digunakan tanpa persetujuan.}';

    protected $description = 'Dry-run atau normalisasi nilai role/status legacy secara idempotent.';

    public function handle(AuditTrailService $auditTrail): int
    {
        $apply = (bool) $this->option('apply');
        $changes = $this->plannedChanges();
        $beforeSnapshot = $this->snapshot();
        $report = [
            'mode' => $apply ? 'apply' : 'dry-run',
            'generated_at' => now()->toIso8601String(),
            'before' => $beforeSnapshot,
            'changes' => [],
        ];

        try {
            DB::transaction(function () use ($apply, $changes, &$report): void {
                foreach ($changes as $change) {
                    $query = DB::table($change['table'])->where($change['column'], $change['from']);
                    $count = (clone $query)->count();
                    $report['changes'][] = [
                        'table' => $change['table'],
                        'column' => $change['column'],
                        'from' => $change['from'],
                        'to' => $change['to'],
                        'count' => $count,
                    ];

                    $this->line("{$change['table']}.{$change['column']}: {$change['from']} -> {$change['to']} ({$count})");

                    if ($apply && $count > 0) {
                        $ids = (clone $query)->orderBy('id')->pluck('id');

                        foreach ($ids->chunk(500) as $chunk) {
                            DB::table($change['table'])
                                ->whereIn('id', $chunk)
                                ->update([$change['column'] => $change['to']]);
                        }
                    }
                }
            });
        } catch (Throwable $exception) {
            $report['failed'] = true;
            $report['error'] = $exception->getMessage();
            $this->error('Normalisasi gagal dan transaction di-rollback: '.$exception->getMessage());
        }

        $path = 'reports/status-normalization-'.now()->format('Ymd-His').'.json';
        $report['after'] = $apply && empty($report['failed']) ? $this->snapshot() : $beforeSnapshot;
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if ($apply && empty($report['failed'])) {
            $request = Request::create('/console/noms-normalize-status-values', 'POST');
            $auditTrail->record($request, 'status_values.normalized', 'success', 'system', null, [
                'report_path' => $path,
                'changes' => $report['changes'],
            ]);
        }

        if (! empty($report['failed'])) {
            return self::FAILURE;
        }

        $this->info(($apply ? 'Apply' : 'Dry-run').' selesai. Laporan: storage/app/'.$path);

        return self::SUCCESS;
    }

    private function plannedChanges(): array
    {
        return [
            ['table' => 'users', 'column' => 'role', 'from' => 'user', 'to' => UserRole::Client->value],
            ['table' => 'users', 'column' => 'role', 'from' => 'notaris', 'to' => UserRole::Notary->value],
            ['table' => 'file_applications', 'column' => 'status', 'from' => 'waiting_document', 'to' => ApplicationStatus::WaitingClient->value],
            ['table' => 'file_progress_steps', 'column' => 'status', 'from' => 'running', 'to' => ProgressStatus::InProgress->value],
            ['table' => 'file_progress_steps', 'column' => 'status', 'from' => 'done', 'to' => ProgressStatus::Completed->value],
            ['table' => 'application_documents', 'column' => 'status', 'from' => 'verified', 'to' => ApplicationDocumentStatus::Approved->value],
            ['table' => 'appointments', 'column' => 'status', 'from' => 'requested', 'to' => AppointmentStatus::Pending->value],
            ['table' => 'appointments', 'column' => 'status', 'from' => 'rescheduled', 'to' => AppointmentStatus::AlternativeProposed->value],
        ];
    }

    private function snapshot(): array
    {
        return [
            'users.role' => $this->counts('users', 'role'),
            'file_applications.status' => $this->counts('file_applications', 'status'),
            'file_progress_steps.status' => $this->counts('file_progress_steps', 'status'),
            'application_documents.status' => $this->counts('application_documents', 'status'),
            'appointments.status' => $this->counts('appointments', 'status'),
            'file_applications.service_code_null' => DB::table('file_applications')->whereNull('service_code')->count(),
        ];
    }

    private function counts(string $table, string $column): array
    {
        return DB::table($table)
            ->selectRaw("{$column} as value, count(*) as total")
            ->groupBy($column)
            ->orderBy($column)
            ->get()
            ->mapWithKeys(fn ($row) => [($row->value ?? 'NULL') => (int) $row->total])
            ->all();
    }
}
