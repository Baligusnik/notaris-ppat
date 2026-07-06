<?php

namespace App\Services\Maintenance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QueueMonitorService
{
    public function __construct(private readonly CacheManagerService $commands)
    {
    }

    public function getStatus(): array
    {
        return [
            'connection' => config('queue.default'),
            'jobs' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : null,
            'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null,
        ];
    }

    public function restartQueue(): array
    {
        return array_merge(['status' => 'restarted'], $this->commands->runCommandSafely('queue:restart'));
    }

    public function getFailedJobs(): array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return [];
        }

        return DB::table('failed_jobs')->latest('failed_at')->limit(20)->get()->toArray();
    }

    public function retryFailedJob($id): array
    {
        return ['id' => $id, 'output' => 'Retry failed job belum diaktifkan dari SOC sampai whitelist parameter final disetujui.'];
    }
}
