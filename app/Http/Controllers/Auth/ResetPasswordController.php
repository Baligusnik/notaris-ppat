<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\CaptchaService;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwords,
        private readonly CaptchaService $captcha,
    ) {
    }

    public function show(Request $request, string $token): View|RedirectResponse
    {
        if (! $this->passwords->validateToken($token)) {
            return redirect()
                ->route('forgot.password')
                ->with('recovery_warning', PasswordResetService::INVALID_TOKEN_MESSAGE);
        }

        return view('auth.reset-password', [
            'token' => $token,
            'captcha' => $this->captcha->generate($request),
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! $this->captcha->verify($request, $validated['captcha_answer'])) {
            $this->captcha->refresh($request);

            return back()
                ->withInput($request->only('token'))
                ->withErrors(['captcha_answer' => 'Captcha yang Anda masukkan salah.']);
        }

        $result = $this->passwords->resetPassword($request, $validated['token'], $validated['password']);

        if (! $result['success']) {
            return back()
                ->withInput($request->only('token'))
                ->with('recovery_warning', $result['message']);
        }

        return redirect()
            ->route('login')
            ->with('registered', $result['message']);
    }
}
