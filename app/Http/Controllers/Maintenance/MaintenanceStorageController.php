<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\CleanStorageRequest;
use App\Services\AuditTrailService;
use App\Services\Maintenance\StorageManagerService;
use App\Services\Maintenance\StorageService;
use App\Support\MaintenanceResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class MaintenanceStorageController extends Controller
{
    public function __construct(
        private readonly StorageManagerService $storageManager,
        private readonly StorageService $storage,
        private readonly AuditTrailService $auditTrail,
    ) {
    }

    public function scan(CleanStorageRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->storageManager->scan($request->user()?->id);
        $this->auditTrail->record($request, 'storage.scan', 'success', 'maintenance_storage_scan', (string) $result['scan']->id);

        return MaintenanceResponder::success($request, 'Storage scan selesai. Temuan mencurigakan: '.count($result['findings']).'.', [
            'findings' => count($result['findings']),
            'scan_id' => $result['scan']->id,
        ]);
    }

    public function cleanPreview(CleanStorageRequest $request): JsonResponse|RedirectResponse
    {
        $preview = $this->storage->cleanPreview();
        $total = count($preview['temporary_files']) + count($preview['old_logs']);
        $this->auditTrail->record($request, 'storage.clean_preview', 'success', null, null, ['candidates' => $total]);

        return MaintenanceResponder::success($request, 'Preview pembersihan dibuat. Kandidat file: '.$total.'.', [
            'candidates' => $total,
        ]);
    }
}
