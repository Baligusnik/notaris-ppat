<?php

namespace App\Services\Maintenance;

use App\Repositories\MaintenanceEmergencyRepository;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class SystemOperationsService
{
    public function __construct(private readonly MaintenanceEmergencyRepository $emergency)
    {
    }

    public function clearCache(): array
    {
        Artisan::call('optimize:clear');

        return ['command' => 'optimize:clear', 'output' => trim(Artisan::output())];
    }

    public function optimizeCache(): array
    {
        Artisan::call('config:cache');
        $configOutput = trim(Artisan::output());
        Artisan::call('route:cache');
        $routeOutput = trim(Artisan::output());
        Artisan::call('view:cache');
        $viewOutput = trim(Artisan::output());

        return ['command' => 'config:cache route:cache view:cache', 'output' => trim($configOutput."\n".$routeOutput."\n".$viewOutput)];
    }

    public function restartQueue(): array
    {
        Artisan::call('queue:restart');

        return ['command' => 'queue:restart', 'output' => trim(Artisan::output())];
    }

    public function enableEmergency(?int $userId, string $reason): void
    {
        Storage::disk('local')->put(config('maintenance.emergency_flag'), now()->toIso8601String().' '.$reason);
        $this->emergency->enable($userId, $reason);
    }

    public function disableEmergency(?int $userId, string $reason): void
    {
        Storage::disk('local')->delete(config('maintenance.emergency_flag'));
        $this->emergency->disable($userId, $reason);
    }

    public function emergencyEnabled(): bool
    {
        return Storage::disk('local')->exists(config('maintenance.emergency_flag'));
    }
}
