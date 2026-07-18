<?php

namespace App\Http\Controllers;

use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileSessionController extends Controller
{
    public function index(Request $request): View
    {
        return view('profile.sessions', [
            'user' => $request->user(),
            'sessions' => $this->activeSessions($request),
        ]);
    }

    public function revoke(Request $request, string $session, AuditTrailService $auditTrail): RedirectResponse
    {
        $target = $this->activeSessions($request)
            ->firstWhere('token', $session);

        abort_unless($target, 404);

        if ($target->is_current) {
            return back()->withErrors(['session' => 'Sesi yang sedang dipakai tidak dapat dicabut dari halaman ini. Gunakan tombol logout.']);
        }

        DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', $target->id)
            ->delete();

        $auditTrail->record($request, 'session.revoked', 'success', 'session', null, [
            'session_fingerprint' => $target->fingerprint,
            'current_session' => false,
        ]);

        return back()->with('profile_message', 'Sesi perangkat berhasil dicabut.');
    }

    public function revokeOthers(Request $request, AuditTrailService $auditTrail): RedirectResponse
    {
        $currentId = $request->session()->getId();
        $deleted = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $currentId)
            ->delete();

        $auditTrail->record($request, 'session.revoked_others', 'success', 'session', null, [
            'deleted' => $deleted,
            'current_session_preserved' => true,
        ]);

        return back()->with('profile_message', 'Semua sesi perangkat lain berhasil dicabut.');
    }

    private function activeSessions(Request $request)
    {
        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        $currentId = $request->session()->getId();

        return DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('last_activity', '>=', now()->subSeconds($lifetimeSeconds)->timestamp)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) use ($currentId) {
                $session->token = hash_hmac('sha256', (string) $session->id, (string) config('app.key'));
                $session->fingerprint = substr(hash('sha256', (string) $session->id), 0, 12);
                $session->is_current = hash_equals((string) $session->id, (string) $currentId);
                $session->masked_ip = $this->maskIp($session->ip_address);
                $session->device_name = $this->deviceName($session->user_agent);
                $session->platform = $this->platform($session->user_agent);
                $session->last_seen_at = now()->createFromTimestamp((int) $session->last_activity);
                unset($session->payload);

                return $session;
            });
    }

    private function maskIp(?string $ip): string
    {
        if (! $ip) {
            return '-';
        }

        if (str_contains($ip, ':')) {
            $parts = explode(':', $ip);

            return implode(':', array_slice($parts, 0, 2)) . ':****';
        }

        $parts = explode('.', $ip);

        return count($parts) === 4 ? "{$parts[0]}.{$parts[1]}.*.*" : '***';
    }

    private function deviceName(?string $agent): string
    {
        $agent = (string) $agent;

        return match (true) {
            str_contains($agent, 'Edg/') => 'Microsoft Edge',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Browser tidak dikenal',
        };
    }

    private function platform(?string $agent): string
    {
        $agent = (string) $agent;

        return match (true) {
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Platform tidak dikenal',
        };
    }
}
