<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mengatur request dan response autentikasi.
 */
class AuthController extends Controller
{
    /**
     * Logout user aktif dan mereset session.
     */
    public function logout(Request $request, AuditTrailService $auditTrail): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $auditTrail->record($request, 'auth.logout', 'success', 'auth', (string) $user->id, [
                'role' => $user->role,
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home');
    }
}
