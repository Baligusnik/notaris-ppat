<?php

namespace App\Services\Maintenance;

use App\Models\MaintenanceAuditLog;

class SecurityMonitorService
{
    public function getFailedLoginCount(): int
    {
        return MaintenanceAuditLog::query()->where('action', 'like', '%login%')->where('status', 'failed')->count();
    }

    public function getBlockedIpCount(): int
    {
        return MaintenanceAuditLog::query()
            ->where('status', 'blocked')
            ->distinct('ip_address')
            ->count('ip_address');
    }

    public function getSuspiciousActivities(): array
    {
        return MaintenanceAuditLog::query()
            ->whereIn('status', ['failed', 'blocked'])
            ->latest()
            ->limit(20)
            ->get()
            ->toArray();
    }

    public function getPermissionDeniedCount(): int
    {
        return MaintenanceAuditLog::query()
            ->where('action', 'like', '%permission%')
            ->whereIn('status', ['failed', 'blocked'])
            ->count();
    }
}
