<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\CaptchaService;
use App\Services\Auth\LoginRateLimitService;
use App\Services\AuditTrailService;
use App\Services\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authentication,
        private readonly CaptchaService $captcha,
        private readonly LoginRateLimitService $limiter,
        private readonly AuditTrailService $audit,
    ) {
    }

    public function show(Request $request): View
    {
        return view('auth.login', [
            'captcha' => $this->captcha->generate($request),
            'cooldown' => (int) session('cooldown_remaining', 0),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if ($this->limiter->tooManyAttempts($request)) {
            $seconds = $this->limiter->availableIn($request);
            $this->logLogin('login.rate_limited', $request);

            return back()
                ->withInput($request->only('email'))
                ->with('cooldown_remaining', $seconds)
                ->with('login_warning', $this->limiter->message($seconds));
        }

        if (! $this->captcha->verify($request, $request->validated('captcha_answer'))) {
            $this->captcha->refresh($request);
            $this->limiter->hit($request);
            $this->logLogin('login.captcha_failed', $request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['captcha_answer' => 'Captcha yang Anda masukkan salah.']);
        }

        try {
            $user = $this->authentication->login($request->validated());
        } catch (ValidationException $exception) {
            $message = $exception->errors()['email'][0] ?? '';

            if (str_contains($message, 'Emergency Mode')) {
                $this->logLogin('login.blocked_emergency', $request);
                $this->audit->record($request, 'login.blocked_emergency', 'blocked', 'auth', null, [
                    'email' => $request->input('email'),
                ]);

                return redirect()->route('public.emergency-maintenance');
            }

            if (str_contains($message, 'menunggu persetujuan') || str_contains($message, 'tidak disetujui') || str_contains($message, 'tidak aktif')) {
                $this->captcha->refresh($request);
                $this->logLogin('login.blocked_status', $request);
                $this->audit->record($request, 'login.blocked_status', 'blocked', 'auth', null, [
                    'email' => $request->input('email'),
                    'reason' => $message,
                ]);

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => $message]);
            }

            $this->captcha->refresh($request);
            $this->limiter->hit($request);
            $this->logLogin('login.failed', $request);
            $this->audit->record($request, 'login.failed', 'failed', 'auth', null, [
                'email' => $request->input('email'),
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email/username atau password salah.']);
        } catch (Throwable $exception) {
            report($exception);
            $this->captcha->refresh($request);
            $this->logLogin('login.error', $request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Terjadi kendala pada proses login. Silakan coba kembali.']);
        }

        $this->limiter->clear($request);
        $this->logLogin('login.success', $request, $user->id);
        $this->audit->record($request, 'login.success', 'success', 'auth', (string) $user->id, [
            'email' => $user->email,
            'role' => $user->role,
        ]);
        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended');

        if ($intended && ($user->role === 'user' || ! str_contains($intended, '/dashboard/user'))) {
            return redirect()->to($intended);
        }

        return redirect()->to($this->authentication->dashboardRouteFor($user));
    }

    private function logLogin(string $event, Request $request, ?int $userId = null): void
    {
        Log::info($event, [
            'user_id' => $userId,
            'email' => $request->input('email'),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'time' => now()->toIso8601String(),
        ]);
    }
}
