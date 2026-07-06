<?php

namespace App\Services\Maintenance;

use App\Models\MaintenanceAuditLog;
use App\Models\SystemBackup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MaintenanceDashboardService
{
    public function __construct(
        private readonly StorageService $storage,
        private readonly QueueMonitorService $queue,
        private readonly SchedulerService $scheduler,
        private readonly EmergencyModeService $emergency,
    ) {
    }

    public function getDashboardSummary(): array
    {
        return [
            'database_status' => $this->databaseStatus(),
            'storage_status' => Storage::disk(config('noms.backup_private_disk', 'local'))->exists('private/backups') ? 'ready' : 'not_initialized',
            'runtime_info' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ],
            'app_env' => app()->environment(),
            'app_debug' => config('app.debug'),
            'backup_count' => SystemBackup::query()->count(),
            'latest_backup' => SystemBackup::query()->latest()->first(),
            'latest_audits' => MaintenanceAuditLog::query()->latest()->limit(10)->get(),
            'emergency_status' => $this->emergency->isEnabled(),
            'disk_usage' => $this->storage->getDiskUsage(),
            'queue_status' => $this->queue->getStatus(),
            'scheduler_status' => $this->scheduler->getScheduleStatus(),
        ];
    }

    private function databaseStatus(): string
    {
        try {
            DB::select('select 1');
            return 'online';
        } catch (\Throwable) {
            return 'offline';
        }
    }
}
