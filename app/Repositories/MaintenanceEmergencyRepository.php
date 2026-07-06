<?php

namespace App\Repositories;

use App\Models\MaintenanceEmergencyState;

class MaintenanceEmergencyRepository
{
    public function current(): ?MaintenanceEmergencyState
    {
        return MaintenanceEmergencyState::query()->latest()->first();
    }

    public function enable(?int $userId, ?string $reason): MaintenanceEmergencyState
    {
        return MaintenanceEmergencyState::create([
            'enabled' => true,
            'reason' => $reason,
            'changed_by' => $userId,
            'enabled_at' => now(),
        ]);
    }

    public function disable(?int $userId, ?string $reason): MaintenanceEmergencyState
    {
        return MaintenanceEmergencyState::create([
            'enabled' => false,
            'reason' => $reason,
            'changed_by' => $userId,
            'disabled_at' => now(),
        ]);
    }
}
