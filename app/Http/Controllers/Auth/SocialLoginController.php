<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class SocialLoginController extends Controller
{
    public function redirect(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'apple', 'microsoft'], true), 404);

        return back()->with('auth_provider_notice', "Login {$provider} belum aktif. OAuth credential belum disambungkan.");
    }
}
