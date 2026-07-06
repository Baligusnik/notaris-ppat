<?php

namespace App\Services\Maintenance;

use App\Repositories\MaintenanceAuditLogRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MaintenanceAuditService
{
    public function __construct(
        private readonly MaintenanceAuditLogRepository $logs,
        private readonly Request $request,
    ) {
    }

    public function record(string $module, string $action, string $status, array $metadata = []): void
    {
        $user = Auth::user();

        $this->logs->create([
            'user_id' => $user?->id,
            'role' => $user?->role,
            'action' => $action,
            'module' => $module,
            'status' => $status,
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
            'metadata' => $metadata,
        ]);
    }
}
