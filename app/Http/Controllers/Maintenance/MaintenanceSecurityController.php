<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Services\Maintenance\SecurityMonitorService;
use Illuminate\Http\JsonResponse;

class MaintenanceSecurityController extends Controller
{
    public function __construct(private readonly SecurityMonitorService $security)
    {
    }

    public function summary(): JsonResponse
    {
        return response()->json([
            'failed_login_count' => $this->security->getFailedLoginCount(),
            'blocked_ip_count' => $this->security->getBlockedIpCount(),
            'permission_denied_count' => $this->security->getPermissionDeniedCount(),
            'suspicious_activities' => $this->security->getSuspiciousActivities(),
        ]);
    }
}
