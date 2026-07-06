<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotAccountRequest;
use App\Services\Auth\AccountRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ForgotAccountController extends Controller
{
    public function __construct(
        private readonly AccountRecoveryService $recovery,
    ) {
    }

    public function show(): View
    {
        return view('auth.forgot-account');
    }

    public function store(ForgotAccountRequest $request): RedirectResponse
    {
        $result = $this->recovery->requestForgotAccount($request, $request->validated());

        return back()
            ->withInput($request->only(['phone', 'email']))
            ->with($result['limited'] ? 'recovery_warning' : 'recovery_status', $result['message']);
    }
}
