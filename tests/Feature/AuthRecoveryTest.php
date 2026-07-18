<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_account_returns_safe_message_for_existing_or_missing_phone(): void
    {
        User::factory()->create([
            'phone' => '+628123456789',
            'email' => 'client@example.test',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->post(route('forgot.account.submit'), [
            'phone' => '+628123456789',
        ])
            ->assertRedirect()
            ->assertSessionHas('recovery_status', 'Jika data cocok dengan akun yang terdaftar, informasi pemulihan akan dikirim melalui email atau WhatsApp.');

        $this->post(route('forgot.account.submit'), [
            'phone' => '+628000000000',
        ])
            ->assertRedirect()
            ->assertSessionHas('recovery_status', 'Jika data cocok dengan akun yang terdaftar, informasi pemulihan akan dikirim melalui email atau WhatsApp.');
    }

    public function test_forgot_password_creates_hashed_token_without_exposing_missing_account(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'reset@example.test',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->post(route('forgot.password.submit'), [
            'login' => 'reset@example.test',
        ])
            ->assertRedirect()
            ->assertSessionHas('recovery_status', 'Jika akun ditemukan, tautan reset password akan dikirim ke email terdaftar.');

        $record = DB::table('password_reset_tokens')->where('email', 'reset@example.test')->first();

        $this->assertNotNull($record);
        $this->assertSame(64, strlen($record->token));

        $this->post(route('forgot.password.submit'), [
            'login' => 'missing@example.test',
        ])
            ->assertRedirect()
            ->assertSessionHas('recovery_status', 'Jika akun ditemukan, tautan reset password akan dikirim ke email terdaftar.');
    }

    public function test_reset_password_updates_password_and_invalidates_token(): void
    {
        $user = User::factory()->create([
            'email' => 'change@example.test',
            'password' => Hash::make('old-password'),
            'role' => 'user',
            'status' => 'active',
        ]);
        $token = str_repeat('a', 80);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => hash('sha256', $token),
            'created_at' => now(),
        ]);

        $this->withSession(['auth_captcha_answer' => 9])
            ->post(route('password.update'), [
                'token' => $token,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
                'captcha_answer' => 9,
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('registered', 'Password berhasil diubah. Silakan masuk menggunakan password baru.');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $user->email,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'auth.password_reset',
            'object_type' => 'auth',
            'status' => 'success',
        ]);

        $metadata = DB::table('audit_events')->where('action', 'auth.password_reset')->value('metadata');
        $this->assertIsString($metadata);
        $this->assertStringNotContainsString($token, $metadata);
        $this->assertStringNotContainsString('new-password', $metadata);

        $this->withSession(['auth_captcha_answer' => 9])
            ->post(route('password.update'), [
                'token' => $token,
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
                'captcha_answer' => 9,
            ])
            ->assertRedirect()
            ->assertSessionHas('recovery_warning', 'Tautan reset password tidak valid atau sudah kedaluwarsa.');

        $this->assertDatabaseHas('audit_events', [
            'action' => 'auth.password_reset_failed',
            'object_type' => 'auth',
            'status' => 'failed',
        ]);
    }
}
