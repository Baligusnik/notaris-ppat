<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\AuditEventRepository;
use App\Repositories\MaintenanceAuditLogRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mencatat aktivitas penting sistem ke audit trail.
 */
class AuditTrailService
{
    public function __construct(
        private readonly AuditEventRepository $events,
        private readonly MaintenanceAuditLogRepository $maintenanceLogs,
    ) {
    }

    /**
     * Mencatat event audit dari request aktif.
     *
     * @param array<string, mixed> $metadata
     */
    public function record(
        Request $request,
        string $action,
        string $status = 'success',
        ?string $objectType = null,
        ?string $objectId = null,
        array $metadata = [],
    ): void {
        /** @var User|null $user */
        $user = $request->user();

        try {
            $this->events->create([
                'user_id' => $user?->id,
                'role' => $user?->role,
                'action' => $action,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'status' => $status,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => $metadata,
            ]);

            $this->maintenanceLogs->create([
                'user_id' => $user?->id,
                'role' => $user?->role,
                'action' => $action,
                'module' => $objectType ?: 'system',
                'status' => $status,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => array_filter([
                    'object_id' => $objectId,
                    'legacy_object_type' => $objectType,
                    ...$metadata,
                ], fn ($value) => $value !== null),
            ]);
        } catch (Throwable $exception) {
            Log::error('Audit trail write failed.', [
                'action' => $action,
                'status' => $status,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
