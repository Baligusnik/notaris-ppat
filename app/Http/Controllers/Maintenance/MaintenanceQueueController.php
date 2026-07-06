<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\ConfirmMaintenanceActionRequest;
use App\Services\Maintenance\MaintenanceAuditService;
use App\Services\Maintenance\QueueMonitorService;
use App\Support\MaintenanceResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class MaintenanceQueueController extends Controller
{
    public function __construct(
        private readonly QueueMonitorService $queue,
        private readonly MaintenanceAuditService $audit,
    ) {
    }

    public function status(): JsonResponse
    {
        return response()->json($this->queue->getStatus());
    }

    public function restart(ConfirmMaintenanceActionRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->queue->restartQueue();
        $this->audit->record('queue-monitor', 'queue.restart', 'success', $result);

        return MaintenanceResponder::success($request, 'Queue restart signal berhasil dikirim.', $result);
    }
}
