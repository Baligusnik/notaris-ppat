<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rate limit khusus aksi sensitif SOC.
 */
class MaintenanceRateLimiter
{
    public function __construct(private readonly RateLimiter $limiter)
    {
    }

    public function handle(Request $request, Closure $next, int $maxAttempts = 6, int $decaySeconds = 60): Response
    {
        $key = Str::lower('maintenance:'.$request->ip().':'.($request->user()?->id ?? 'guest').':'.$request->route()?->getName());

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            abort(429, 'Terlalu banyak percobaan aksi maintenance. Coba lagi beberapa saat.');
        }

        $this->limiter->hit($key, $decaySeconds);

        return $next($request);
    }
}
