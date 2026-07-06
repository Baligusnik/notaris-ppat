<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\ConfirmMaintenanceActionRequest;
use App\Services\AuditTrailService;
use App\Services\Maintenance\StorageManagerService;
use Illuminate\Http\RedirectResponse;

class StorageController extends Controller
{
    public function __construct(
        private readonly StorageManagerService $storageManager,
        private readonly AuditTrailService $auditTrail,
    ) {
    }

    public function scan(ConfirmMaintenanceActionRequest $request): RedirectResponse
    {
        $result = $this->storageManager->scan($request->user()?->id);
        $this->auditTrail->record($request, 'storage.scan', 'success', 'maintenance_storage_scan', (string) $result['scan']->id);

        return back()->with('soc_notice', 'Storage scan selesai. Temuan mencurigakan: '.count($result['findings']).'.');
    }

    public function cleanPreview(ConfirmMaintenanceActionRequest $request): RedirectResponse
    {
        $candidates = $this->storageManager->cleanPreview();
        $this->auditTrail->record($request, 'storage.clean_preview', 'success', null, null, ['candidates' => count($candidates)]);

        return back()->with('soc_notice', 'Preview pembersihan dibuat. Kandidat file cache: '.count($candidates).'.');
    }
}
