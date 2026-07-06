<?php

namespace App\Services\Maintenance;

use App\Models\EmergencyLock;
use Illuminate\Support\Facades\Auth;

class EmergencyModeService
{
    public function __construct(private readonly MaintenanceAuditService $audit)
    {
    }

    public function enable(string $reason): EmergencyLock
    {
        $lock = EmergencyLock::create([
            'enabled' => true,
            'enabled_by' => Auth::id(),
            'reason' => $reason,
            'enabled_at' => now(),
        ]);

        $this->audit->record('emergency-mode', 'emergency.enable', 'success', ['reason' => $reason]);

        return $lock;
    }

    public function disable(): EmergencyLock
    {
        $lock = EmergencyLock::create([
            'enabled' => false,
            'disabled_by' => Auth::id(),
            'disabled_at' => now(),
        ]);

        $this->audit->record('emergency-mode', 'emergency.disable', 'success');

        return $lock;
    }

    public function isEnabled(): bool
    {
        return (bool) config('noms.emergency_mode', false)
            || EmergencyLock::query()->latest()->value('enabled') === true;
    }
}
