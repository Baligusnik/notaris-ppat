<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\ConfirmMaintenanceActionRequest;
use App\Http\Requests\Maintenance\EmergencyModeRequest;
use App\Services\Maintenance\CacheManagerService;
use App\Services\Maintenance\EmergencyModeService;
use App\Services\Maintenance\MaintenanceAuditService;
use App\Services\Maintenance\QueueMonitorService;
use Illuminate\Http\RedirectResponse;

class SystemOperationController extends Controller
{
    public function __construct(
        private readonly CacheManagerService $cache,
        private readonly QueueMonitorService $queue,
        private readonly EmergencyModeService $emergency,
        private readonly MaintenanceAuditService $audit,
    ) {
    }

    public function clearCache(ConfirmMaintenanceActionRequest $request): RedirectResponse
    {
        $result = $this->cache->clearApplicationCache();
        $this->audit->record('cache-manager', 'cache.clear_application', 'success', $result);

        return back()->with('soc_notice', 'Application cache berhasil dibersihkan.');
    }

    public function optimizeCache(ConfirmMaintenanceActionRequest $request): RedirectResponse
    {
        $result = $this->cache->optimize();
        $this->audit->record('cache-manager', 'cache.optimize', 'success', ['commands' => $result]);

        return back()->with('soc_notice', 'Cache Laravel berhasil dioptimalkan.');
    }

    public function restartQueue(ConfirmMaintenanceActionRequest $request): RedirectResponse
    {
        $result = $this->queue->restartQueue();
        $this->audit->record('queue-monitor', 'queue.restart', 'success', $result);

        return back()->with('soc_notice', 'Queue restart signal berhasil dikirim.');
    }

    public function enableEmergency(EmergencyModeRequest $request): RedirectResponse
    {
        $this->emergency->enable($request->validated('reason'));

        return back()->with('soc_notice', 'Emergency Mode diaktifkan. User biasa tidak boleh login.');
    }

    public function disableEmergency(EmergencyModeRequest $request): RedirectResponse
    {
        $this->emergency->disable();

        return back()->with('soc_notice', 'Emergency Mode dinonaktifkan.');
    }
}
