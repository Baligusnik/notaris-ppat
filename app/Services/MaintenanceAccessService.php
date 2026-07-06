<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Menangani otorisasi dan re-authentication Maintenance Center.
 */
class MaintenanceAccessService
{
    /**
     * Mengecek apakah user memiliki role yang boleh mengakses maintenance.
     */
    public function userCanAccess(User $user): bool
    {
        return in_array($user->role, config('maintenance.allowed_roles', ['notary']), true);
    }

    /**
     * Mengecek apakah password maintenance sudah diset di ENV.
     */
    public function isConfigured(): bool
    {
        return filled(config('noms.maintenance_password_hash'));
    }

    /**
     * Memverifikasi password maintenance menggunakan Hash::check().
     */
    public function verifyPassword(string $password): bool
    {
        $hash = config('noms.maintenance_password_hash');

        return filled($hash) && Hash::check($password, $hash);
    }

    /**
     * Menandai session saat re-authentication berhasil.
     */
    public function markVerified(Request $request): void
    {
        $request->session()->put(config('maintenance.session_key'), now()->toIso8601String());
    }

    /**
     * Menghapus status verifikasi maintenance dari session.
     */
    public function forgetVerification(Request $request): void
    {
        $request->session()->forget(config('maintenance.session_key'));
    }

    /**
     * Mengecek apakah session maintenance masih valid.
     */
    public function sessionIsVerified(Request $request): bool
    {
        $verifiedAt = $request->session()->get(config('maintenance.session_key'));

        if (! $verifiedAt) {
            return false;
        }

        return Carbon::parse($verifiedAt)
            ->addMinutes((int) config('maintenance.session_timeout_minutes', 15))
            ->isFuture();
    }
}
