<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthLoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('staff@example.test|127.0.0.1');
    }

    public function test_wrong_login_returns_to_login_with_generic_message(): void
    {
        User::factory()->create([
            'name' => 'Staff Test',
            'email' => 'staff@example.test',
            'password' => Hash::make('correct-password'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        $this->from('/login')
            ->withSession(['auth_captcha_answer' => 9])
            ->post(route('login.store'), [
                'email' => 'staff@example.test',
                'password' => 'wrong-password',
                'captcha_answer' => 9,
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email/username atau password salah.'])
            ->assertSessionHasInput('email', 'staff@example.test');
    }

    public function test_login_cooldown_returns_to_login_without_429(): void
    {
        User::factory()->create([
            'name' => 'Staff Test',
            'email' => 'staff@example.test',
            'password' => Hash::make('correct-password'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/login')->withSession(['auth_captcha_answer' => 9])->post(route('login.store'), [
                'email' => 'staff@example.test',
                'password' => 'wrong-password',
                'captcha_answer' => 9,
            ]);
        }

        $this->from('/login')
            ->withSession(['auth_captcha_answer' => 9])
            ->post(route('login.store'), [
                'email' => 'staff@example.test',
                'password' => 'wrong-password',
                'captcha_answer' => 9,
            ])
            ->assertRedirect('/login')
            ->assertSessionHas('cooldown_remaining')
            ->assertStatus(302);
    }

    public function test_register_creates_client_user(): void
    {
        $this->from('/register')
            ->withSession(['register_otp' => [
                'code' => '123456',
                'phone' => '+628123456789',
                'email' => 'client@example.test',
                'role' => 'user',
                'expires_at' => now()->addMinutes(10)->timestamp,
            ]])
            ->post(route('register.store'), [
                'name' => 'Client Baru',
                'email' => 'client@example.test',
                'phone' => '+628123456789',
                'role' => 'user',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'otp_code' => '123456',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('registered');

        $this->assertDatabaseHas('users', [
            'email' => 'client@example.test',
            'role' => 'client',
            'status' => 'active',
        ]);
    }

    public function test_guest_registration_link_redirects_to_login_then_returns_after_login(): void
    {
        $user = User::factory()->create([
            'name' => 'Client Test',
            'email' => 'client-login@example.test',
            'password' => Hash::make('correct-password'),
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->get(route('user.dashboard.registration'))
            ->assertRedirect(route('login'));

        $this->withSession([
            'auth_captcha_answer' => 10,
            'url.intended' => route('user.dashboard.registration'),
        ])->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-password',
            'captcha_answer' => 10,
        ])->assertRedirect(route('user.dashboard.registration'));
    }
}
