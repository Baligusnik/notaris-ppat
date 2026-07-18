<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Enums\UserRole;
use App\Services\AuditTrailService;
use App\Services\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authentication,
        private readonly AuditTrailService $audit,
    ) {
    }

    public function show(Request $request): View
    {
        return view('auth.register', [
            'notaryExists' => $this->authentication->notaryExists(),
        ]);
    }

    public function checkNotary(): JsonResponse
    {
        $registered = $this->authentication->notaryExists();

        return response()->json([
            'registered' => $registered,
            'message' => $registered
                ? 'Akun notaris sudah pernah terdaftar. Registrasi notaris baru dikunci untuk keamanan.'
                : 'Akun notaris belum terdaftar. Registrasi dapat dilanjutkan.',
        ]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'role' => ['nullable', 'string', 'in:user,client,staff,notary,notaris'],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi sebelum mengirim OTP.',
        ])->validate();

        $code = (string) random_int(100000, 999999);

        $request->session()->put('register_otp', [
            'code' => $code,
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'] ?? null,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        $this->logRegister('register.otp_requested', $request);
        $this->audit->record($request, 'register.otp_requested', 'success', 'auth', null, [
            'phone_masked' => $this->maskPhone($validated['phone']),
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'] ?? null,
            'otp_provider' => 'pending_third_party',
        ]);

        return response()->json([
            'success' => true,
            'message' => app()->environment('production')
                ? 'OTP sudah dikirim ke WhatsApp terdaftar.'
                : "OTP demo: {$code}. Nanti akan disambungkan ke provider WhatsApp resmi.",
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = $this->normalizeRole($validated['role']);

        if ($role !== 'staff' && ! $this->otpIsValid($request, (string) $validated['otp_code'], (string) $validated['phone'])) {
            $this->logRegister('register.otp_failed', $request);
            $this->audit->record($request, 'register.otp_failed', 'failed', 'auth', null, [
                'email' => $request->input('email'),
                'role' => $request->input('role'),
                'phone_masked' => $this->maskPhone((string) $request->input('phone')),
            ]);

            return back()
                ->withInput($request->safe()->except(['password', 'password_confirmation', 'otp_code']))
                ->withErrors(['otp_code' => 'Kode OTP salah atau sudah kedaluwarsa. Silakan kirim OTP ulang.']);
        }

        $user = $this->authentication->register([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'position' => $validated['position'] ?? null,
            'password' => $validated['password'],
            'role' => $role,
        ]);

        $normalizedRole = $user->normalizedRole();

        $this->logRegister(match ($normalizedRole) {
            'staff' => 'register.staff_pending',
            'notary' => 'register.notary_success',
            default => 'register.user_success',
        }, $request, $user->id);
        $this->audit->record($request, match ($normalizedRole) {
            'staff' => 'register.staff_pending',
            'notary' => 'register.notary_success',
            default => 'register.user_success',
        }, 'success', 'user', (string) $user->id, [
            'email' => $user->email,
            'role' => $normalizedRole,
            'approval_status' => $user->approval_status,
        ]);

        return redirect()
            ->route('login')
            ->with('registered', match ($normalizedRole) {
                'staff' => 'Akun staff berhasil dibuat dan sedang menunggu persetujuan Notaris.',
                'notary' => 'Akun Notaris utama berhasil dibuat. Silakan masuk.',
                default => 'Akun klien berhasil dibuat. Silakan masuk.',
            });
    }

    private function otpIsValid(Request $request, string $code, string $phone): bool
    {
        $otp = $request->session()->get('register_otp');

        if (! is_array($otp)) {
            return false;
        }

        if (($otp['expires_at'] ?? 0) < now()->timestamp) {
            $request->session()->forget('register_otp');

            return false;
        }

        $valid = hash_equals((string) ($otp['code'] ?? ''), $code)
            && hash_equals((string) ($otp['phone'] ?? ''), $phone);

        if ($valid) {
            $request->session()->forget('register_otp');
        }

        return $valid;
    }

    private function normalizeRole(string $role): string
    {
        return UserRole::storageValue($role) ?? $role;
    }

    private function logRegister(string $event, Request $request, ?int $userId = null): void
    {
        Log::info($event, [
            'user_id' => $userId,
            'email' => $request->input('email'),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'time' => now()->toIso8601String(),
        ]);
    }

    private function maskPhone(string $phone): string
    {
        $clean = preg_replace('/\D+/', '', $phone) ?: $phone;

        if (strlen($clean) <= 5) {
            return str_repeat('*', strlen($clean));
        }

        return substr($clean, 0, 4) . str_repeat('*', max(strlen($clean) - 7, 3)) . substr($clean, -3);
    }
}
