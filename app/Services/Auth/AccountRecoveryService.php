<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\AuditTrailService;
use App\Services\Notifications\WhatsAppNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AccountRecoveryService
{
    public const SAFE_MESSAGE = 'Jika data cocok dengan akun yang terdaftar, informasi pemulihan akan dikirim melalui email atau WhatsApp.';

    public function __construct(
        private readonly AuditTrailService $audit,
        private readonly WhatsAppNotificationService $whatsApp,
    ) {
    }

    /**
     * @param array{phone?:?string,email?:?string} $data
     * @return array{limited:bool,message:string,seconds:int}
     */
    public function requestForgotAccount(Request $request, array $data): array
    {
        $key = $this->rateKey($request, (string) ($data['phone'] ?? $data['email'] ?? 'empty'));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->audit->record($request, 'forgot_account.rate_limited', 'blocked', 'auth', null, [
                'attempt' => $this->safeIdentifier($data),
            ]);

            return [
                'limited' => true,
                'message' => $this->rateMessage($seconds),
                'seconds' => $seconds,
            ];
        }

        RateLimiter::hit($key, 1800);

        $user = $this->findUser($data);

        $this->audit->record($request, 'forgot_account.requested', 'success', 'auth', $user?->id ? (string) $user->id : null, [
            'attempt' => $this->safeIdentifier($data),
            'matched' => (bool) $user,
        ]);

        if ($user) {
            $this->sendAccountRecoveryInfo($user);
        }

        return [
            'limited' => false,
            'message' => self::SAFE_MESSAGE,
            'seconds' => 0,
        ];
    }

    public function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($name, 0, min(2, mb_strlen($name)));

        return $visible . str_repeat('*', max(mb_strlen($name) - 2, 2)) . ($domain ? '@' . $domain : '');
    }

    public function maskUsername(string $username): string
    {
        return mb_substr($username, 0, 2) . str_repeat('*', max(mb_strlen($username) - 2, 3));
    }

    public function sendAccountRecoveryInfo(User $user): void
    {
        $maskedEmail = $this->maskEmail($user->email);

        $this->whatsApp->sendAccountRecoveryInfo($user, $maskedEmail);

        Log::info('account_recovery.email.todo', [
            'user_id' => $user->id,
            'email_masked' => $maskedEmail,
            'username_masked' => $this->maskUsername($user->name),
            'todo' => 'Kirim informasi akun via email/WhatsApp setelah provider aktif.',
        ]);
    }

    /**
     * @param array{phone?:?string,email?:?string} $data
     */
    private function findUser(array $data): ?User
    {
        return User::query()
            ->when(! empty($data['phone']), fn ($query) => $query->where('phone', $data['phone']))
            ->when(empty($data['phone']) && ! empty($data['email']), fn ($query) => $query->where('email', $data['email']))
            ->first();
    }

    private function rateKey(Request $request, string $identifier): string
    {
        return 'forgot-account|' . Str::lower($identifier) . '|' . $request->ip();
    }

    private function rateMessage(int $seconds): string
    {
        return 'Terlalu banyak percobaan. Silakan coba kembali dalam ' . intdiv($seconds, 60) . ' menit ' . ($seconds % 60) . ' detik.';
    }

    /**
     * @param array{phone?:?string,email?:?string} $data
     */
    private function safeIdentifier(array $data): string
    {
        if (! empty($data['email'])) {
            return $this->maskEmail($data['email']);
        }

        $phone = preg_replace('/\D+/', '', (string) ($data['phone'] ?? ''));

        return $phone ? substr($phone, 0, 4) . '***' . substr($phone, -3) : 'empty';
    }
}
