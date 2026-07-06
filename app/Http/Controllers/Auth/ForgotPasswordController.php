<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwords,
    ) {
    }

    public function show(): View
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $result = $this->passwords->requestResetLink($request, $validated['login']);

        return back()
            ->withInput($request->only('login'))
            ->with($result['limited'] ? 'recovery_warning' : 'recovery_status', $result['message']);
    }
}
