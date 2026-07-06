<?php

namespace App\Services\Notifications;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class WhatsAppNotificationService
{
    /**
     * Placeholder integrasi WhatsApp Gateway resmi.
     */
    public function sendAccountRecoveryInfo(User $user, string $maskedEmail): void
    {
        Log::info('whatsapp.account_recovery.todo', [
            'user_id' => $user->id,
            'phone_masked' => $this->maskPhone((string) $user->phone),
            'masked_email' => $maskedEmail,
            'todo' => 'Integrasikan dengan WhatsApp Gateway pada versi berikutnya.',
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
