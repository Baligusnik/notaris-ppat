<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\AuditTrailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function store(Request $request, AuditTrailService $auditTrail): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $recipient = env('OFFICE_EMAIL_TO', env('MAIL_FROM_ADDRESS', 'info@notarissuryamira.co.id'));

        try {
            Mail::raw(
                "Nama: {$validated['name']}\n" .
                "Email: {$validated['email']}\n" .
                "Telepon/WhatsApp: " . ($validated['phone'] ?? '-') . "\n" .
                "Subjek: {$validated['subject']}\n\n" .
                "Pesan:\n{$validated['message']}",
                function ($message) use ($validated, $recipient): void {
                    $message->to($recipient)
                        ->replyTo($validated['email'], $validated['name'])
                        ->subject('[Kontak Website] ' . $validated['subject']);
                }
            );
        } catch (Throwable $exception) {
            report($exception);

            $auditTrail->record($request, 'contact.email_failed', 'failed', 'contact', null, [
                'subject' => $validated['subject'],
                'email_domain' => str($validated['email'])->after('@')->toString(),
            ]);

            return response()->json([
                'message' => 'Pesan belum bisa dikirim. Periksa konfigurasi email kantor atau coba lagi nanti.',
            ], 500);
        }

        $auditTrail->record($request, 'contact.email_sent', 'success', 'contact', null, [
            'subject' => $validated['subject'],
            'email_domain' => str($validated['email'])->after('@')->toString(),
            'has_phone' => filled($validated['phone'] ?? null),
        ]);

        return response()->json([
            'message' => 'Pesan berhasil dikirim. Kami akan menghubungi Anda kembali.',
        ]);
    }
}
