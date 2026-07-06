<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\ConfirmMaintenanceActionRequest;
use App\Services\Maintenance\CacheManagerService;
use App\Services\Maintenance\MaintenanceAuditService;
use App\Support\MaintenanceResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class MaintenanceCacheController extends Controller
{
    public function __construct(
        private readonly CacheManagerService $cache,
        private readonly MaintenanceAuditService $audit,
    ) {
    }

    public function clear(ConfirmMaintenanceActionRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->cache->clearApplicationCache();
        $this->audit->record('cache-manager', 'cache.clear_application', 'success', $result);

        return MaintenanceResponder::success($request, 'Application cache berhasil dibersihkan.', $result);
    }

    public function optimize(ConfirmMaintenanceActionRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->cache->optimize();
        $this->audit->record('cache-manager', 'cache.optimize', 'success', ['commands' => $result]);

        return MaintenanceResponder::success($request, 'Cache Laravel berhasil dioptimalkan.', ['commands' => $result]);
    }
}
