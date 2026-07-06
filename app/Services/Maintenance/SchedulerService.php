<?php

namespace App\Services\Maintenance;

class SchedulerService
{
    public function __construct(private readonly CacheManagerService $commands)
    {
    }

    public function getScheduleStatus(): array
    {
        return [
            'timezone' => config('app.timezone'),
            'last_checked_at' => now()->toIso8601String(),
            'status' => 'available',
        ];
    }

    public function runSchedule(): array
    {
        return $this->commands->runCommandSafely('schedule:run');
    }
}
