<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        abort_unless($user && method_exists($user, 'hasPermission') && $user->hasPermission($permission), 403, 'Permission tidak mencukupi.');

        return $next($request);
    }
}
