<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\ConfirmMaintenanceActionRequest;
use App\Services\Maintenance\MaintenanceAuditService;
use App\Services\Maintenance\SchedulerService;
use App\Support\MaintenanceResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class MaintenanceSchedulerController extends Controller
{
    public function __construct(
        private readonly SchedulerService $scheduler,
        private readonly MaintenanceAuditService $audit,
    ) {
    }

    public function status(): JsonResponse
    {
        return response()->json($this->scheduler->getScheduleStatus());
    }

    public function run(ConfirmMaintenanceActionRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->scheduler->runSchedule();
        $this->audit->record('scheduler', 'schedule.run', 'success', $result);

        return MaintenanceResponder::success($request, 'Scheduler berhasil dijalankan.', $result);
    }
}
