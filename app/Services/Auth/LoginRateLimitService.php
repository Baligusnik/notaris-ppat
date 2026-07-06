<?php

namespace App\Services\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginRateLimitService
{
    public function key(Request $request): string
    {
        return Str::lower((string) $request->input('email')).'|'.$request->ip();
    }

    public function tooManyAttempts(Request $request, int $maxAttempts = 5): bool
    {
        return RateLimiter::tooManyAttempts($this->key($request), $maxAttempts);
    }

    public function hit(Request $request, int $decaySeconds = 60): void
    {
        RateLimiter::hit($this->key($request), $decaySeconds);
    }

    public function clear(Request $request): void
    {
        RateLimiter::clear($this->key($request));
    }

    public function availableIn(Request $request): int
    {
        return RateLimiter::availableIn($this->key($request));
    }

    public function message(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $remainingSeconds = $seconds % 60;

        return "Terlalu banyak percobaan login. Silakan coba kembali dalam {$minutes} menit {$remainingSeconds} detik.";
    }
}
