<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PasswordResetService
{
    public const SAFE_REQUEST_MESSAGE = 'Jika akun ditemukan, tautan reset password akan dikirim ke email terdaftar.';
    public const INVALID_TOKEN_MESSAGE = 'Tautan reset password tidak valid atau sudah kedaluwarsa.';

    public function __construct(
        private readonly AuditTrailService $audit,
    ) {
    }

    /**
     * @return array{limited:bool,message:string,seconds:int}
     */
    public function requestResetLink(Request $request, string $login): array
    {
        $key = $this->rateKey('forgot-password', $request, $login);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->audit->record($request, 'forgot_password.rate_limited', 'blocked', 'auth', null, [
                'login' => $this->maskLogin($login),
            ]);

            return [
                'limited' => true,
                'message' => $this->rateMessage($seconds),
                'seconds' => $seconds,
            ];
        }

        RateLimiter::hit($key, 1800);

        $user = $this->findUser($login);

        $this->audit->record($request, 'forgot_password.requested', 'success', 'auth', $user?->id ? (string) $user->id : null, [
            'login' => $this->maskLogin($login),
            'matched' => (bool) $user,
        ]);

        if ($user) {
            $token = $this->createResetToken($user, $request);
            $this->sendResetLink($user, $token);
        }

        return [
            'limited' => false,
            'message' => self::SAFE_REQUEST_MESSAGE,
            'seconds' => 0,
        ];
    }

    public function createResetToken(User $user, Request $request): string
    {
        $token = Str::random(80);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => hash('sha256', $token),
                'created_at' => now(),
            ],
        );

        $this->audit->record($request, 'reset_password.token_created', 'success', 'auth', (string) $user->id, [
            'email' => $this->maskLogin($user->email),
        ]);

        return $token;
    }

    public function validateToken(string $token): ?User
    {
        $record = $this->tokenRecord($token);

        if (! $record) {
            return null;
        }

        return User::query()->where('email', $record->email)->first();
    }

    /**
     * @return array{success:bool,message:string}
     */
    public function resetPassword(Request $request, string $token, string $password): array
    {
        $key = $this->rateKey('reset-password', $request, substr($token, 0, 16));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->audit->record($request, 'reset_password.rate_limited', 'blocked', 'auth', null);

            return [
                'success' => false,
                'message' => $this->rateMessage($seconds),
            ];
        }

        RateLimiter::hit($key, 1800);

        $record = $this->tokenRecord($token);

        if (! $record) {
            $this->audit->record($request, 'reset_password.invalid_token', 'failed', 'auth', null);

            return [
                'success' => false,
                'message' => self::INVALID_TOKEN_MESSAGE,
            ];
        }

        $user = User::query()->where('email', $record->email)->first();

        if (! $user) {
            $this->audit->record($request, 'reset_password.invalid_user', 'failed', 'auth', null);
            $this->deleteToken($record->email);

            return [
                'success' => false,
                'message' => self::INVALID_TOKEN_MESSAGE,
            ];
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        $this->deleteToken($user->email);

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->delete();

        RateLimiter::clear($key);

        $this->audit->record($request, 'reset_password.success', 'success', 'auth', (string) $user->id, [
            'email' => $this->maskLogin($user->email),
        ]);

        return [
            'success' => true,
            'message' => 'Password berhasil diubah. Silakan masuk menggunakan password baru.',
        ];
    }

    private function findUser(string $login): ?User
    {
        return User::query()
            ->where('email', $login)
            ->orWhere('name', $login)
            ->first();
    }

    private function tokenRecord(string $token): ?object
    {
        $record = DB::table('password_reset_tokens')
            ->where('token', hash('sha256', $token))
            ->first();

        if (! $record) {
            return null;
        }

        if (Carbon::parse($record->created_at)->lt(now()->subMinutes(30))) {
            $this->deleteToken($record->email);

            return null;
        }

        return $record;
    }

    private function deleteToken(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }

    private function sendResetLink(User $user, string $token): void
    {
        $url = route('password.reset', ['token' => $token]);

        try {
            Mail::raw(
                "Halo, {$user->name}\n\nKami menerima permintaan reset password untuk akun Anda.\n\nKlik link berikut untuk membuat password baru:\n{$url}\n\nLink ini berlaku selama 30 menit.\n\nJika Anda tidak meminta reset password, abaikan email ini.",
                function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Reset Password NOMS');
                }
            );
        } catch (\Throwable $exception) {
            Log::warning('reset_password.email_not_sent', [
                'user_id' => $user->id,
                'email' => $this->maskLogin($user->email),
                'error' => $exception->getMessage(),
                'todo' => 'Aktifkan SMTP agar link reset terkirim otomatis.',
            ]);
        }
    }

    private function rateKey(string $prefix, Request $request, string $identifier): string
    {
        return $prefix . '|' . Str::lower($identifier) . '|' . $request->ip();
    }

    private function rateMessage(int $seconds): string
    {
        return 'Terlalu banyak percobaan. Silakan coba kembali dalam ' . intdiv($seconds, 60) . ' menit ' . ($seconds % 60) . ' detik.';
    }

    private function maskLogin(string $login): string
    {
        if (str_contains($login, '@')) {
            [$name, $domain] = array_pad(explode('@', $login, 2), 2, '');

            return mb_substr($name, 0, 2) . str_repeat('*', max(mb_strlen($name) - 2, 2)) . '@' . $domain;
        }

        return mb_substr($login, 0, 2) . str_repeat('*', max(mb_strlen($login) - 2, 3));
    }
}
