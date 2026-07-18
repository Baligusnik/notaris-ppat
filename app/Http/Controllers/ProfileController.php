<?php

namespace App\Http\Controllers;

use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request, AuditTrailService $auditTrail): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $request->user()->update($validated);

        $auditTrail->record($request, 'profile.updated', 'success', 'user', (string) $request->user()->id, [
            'updated_fields' => array_keys($validated),
        ]);

        return back()->with('profile_message', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request, AuditTrailService $auditTrail): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $revoked = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $auditTrail->record($request, 'password.changed', 'success', 'user', (string) $request->user()->id, [
            'other_sessions_revoked' => $revoked,
        ]);

        return back()->with('profile_message', 'Password berhasil diperbarui.');
    }
}
