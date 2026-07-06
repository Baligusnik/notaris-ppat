<?php

namespace App\Http\Middleware;

use App\Services\MaintenanceAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan session Maintenance Center sudah melewati re-authentication.
 */
class EnsureMaintenanceVerified
{
    public function __construct(
        private readonly MaintenanceAccessService $maintenanceAccess,
    ) {
    }

    /**
     * Mengarahkan user ke challenge password maintenance jika session belum valid.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->maintenanceAccess->sessionIsVerified($request)) {
            return redirect()->route('maintenance.challenge');
        }

        return $next($request);
    }
}
