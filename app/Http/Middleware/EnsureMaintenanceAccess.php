<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\MaintenanceAccessService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard utama untuk NOMS System Operations Center.
 */
class EnsureMaintenanceAccess
{
    public function __construct(private readonly MaintenanceAccessService $maintenanceAccess)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && method_exists($user, 'isActive') && $user->isActive(), 403, 'Akun belum aktif.');

        $allowedRoles = config('maintenance.super_admin_roles', ['notary', 'super_admin']);
        abort_unless($user->hasRole($allowedRoles), 403, 'Hanya super admin/notaris yang dapat mengakses SOC.');

        $permission = config('maintenance.required_permission', 'maintenance.access');
        abort_unless($this->userHasPermission($user, $permission), 403, 'Permission maintenance.access diperlukan.');

        $whitelist = config('maintenance.ip_whitelist', []);
        if (! empty($whitelist)) {
            abort_unless(in_array($request->ip(), $whitelist, true), 403, 'IP tidak masuk whitelist Maintenance Center.');
        }

        abort_unless($this->maintenanceAccess->sessionIsVerified($request), 403, 'Maintenance re-authentication diperlukan.');

        return $next($request);
    }

    private function userHasPermission(object $user, string $permission): bool
    {
        if (method_exists($user, 'hasPermission')) {
            return $user->hasPermission($permission);
        }

        return $permission === 'maintenance.access' && $user->hasRole(config('maintenance.super_admin_roles', ['notary', 'super_admin']));
    }
}
