<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\EmergencyModeRequest;
use App\Services\Maintenance\EmergencyModeService;
use App\Support\MaintenanceResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class MaintenanceEmergencyController extends Controller
{
    public function __construct(private readonly EmergencyModeService $emergency)
    {
    }

    public function status(): JsonResponse
    {
        return response()->json(['enabled' => $this->emergency->isEnabled()]);
    }

    public function enable(EmergencyModeRequest $request): JsonResponse|RedirectResponse
    {
        $this->emergency->enable($request->validated('reason') ?: 'Diaktifkan dari SOC.');

        return MaintenanceResponder::success($request, 'Emergency Mode diaktifkan. User biasa tidak boleh login.', [
            'enabled' => true,
        ]);
    }

    public function disable(EmergencyModeRequest $request): JsonResponse|RedirectResponse
    {
        $this->emergency->disable();

        return MaintenanceResponder::success($request, 'Emergency Mode dinonaktifkan.', [
            'enabled' => false,
        ]);
    }
}
