<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\MaintenanceReauthRequest;
use App\Services\AuditTrailService;
use App\Services\Maintenance\MaintenanceAuditService;
use App\Services\MaintenanceAccessService;
use App\Support\MaintenanceResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceAuthController extends Controller
{
    public function __construct(
        private readonly MaintenanceAccessService $maintenanceAccess,
        private readonly AuditTrailService $auditTrail,
        private readonly MaintenanceAuditService $maintenanceAudit,
    ) {
    }

    public function challenge(Request $request): View
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);
        $this->maintenanceAudit->record('auth', 'maintenance.enter', 'success');

        return view('maintenance.challenge', [
            'isConfigured' => $this->maintenanceAccess->isConfigured(),
        ]);
    }

    public function reauth(MaintenanceReauthRequest $request): JsonResponse|RedirectResponse
    {
        if (! $this->maintenanceAccess->isConfigured()) {
            $this->auditTrail->record($request, 'maintenance.password_missing', 'failed');
            $this->maintenanceAudit->record('auth', 'maintenance.password_missing', 'failed');

            return MaintenanceResponder::error($request, 'MAINTENANCE_PASSWORD_HASH belum dikonfigurasi di .env.', [
                'maintenance_password' => 'MAINTENANCE_PASSWORD_HASH belum dikonfigurasi di .env.',
            ]);
        }

        if (! $this->maintenanceAccess->verifyPassword($request->password())) {
            $this->auditTrail->record($request, 'maintenance.login', 'failed');
            $this->maintenanceAudit->record('auth', 'maintenance.password_failed', 'failed');

            return MaintenanceResponder::error($request, 'Password maintenance tidak sesuai.', [
                'maintenance_password' => 'Password maintenance tidak sesuai.',
            ], 422);
        }

        $this->maintenanceAccess->markVerified($request);
        $this->auditTrail->record($request, 'maintenance.login', 'success');
        $this->maintenanceAudit->record('auth', 'maintenance.password_success', 'success');

        if ($request->expectsJson() || $request->ajax()) {
            return MaintenanceResponder::success($request, 'Maintenance re-authentication berhasil.', [
                'redirect' => route('maintenance.dashboard'),
            ]);
        }

        return redirect()->route('maintenance.dashboard');
    }

    public function lock(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);

        $this->maintenanceAccess->forgetVerification($request);
        $this->auditTrail->record($request, 'maintenance.lock', 'success');
        $this->maintenanceAudit->record('auth', 'maintenance.lock', 'success');

        if ($request->expectsJson() || $request->ajax()) {
            return MaintenanceResponder::success($request, 'SOC dikunci kembali.', [
                'redirect' => route('maintenance.challenge'),
            ]);
        }

        return redirect()->route('maintenance.challenge');
    }
}
