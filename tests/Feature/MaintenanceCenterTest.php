<?php

namespace Tests\Feature;

use App\Models\EmergencyLock;
use App\Models\SystemBackup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('noms.maintenance_password_hash', Hash::make('maintenance-secret'));
        Config::set('maintenance.session_key', 'maintenance_verified_at');
        Config::set('maintenance.super_admin_roles', ['notary', 'super_admin']);
        Config::set('maintenance.ip_whitelist', []);
        Storage::fake('local');
    }

    public function test_super_admin_can_access_maintenance(): void
    {
        $user = $this->makeUser('notary');

        $this->actingAs($user)
            ->withSession(['maintenance_verified_at' => now()->toIso8601String()])
            ->get(route('maintenance.dashboard'))
            ->assertOk()
            ->assertSee('System Operations Center');
    }

    public function test_regular_user_cannot_access_maintenance(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)
            ->withSession(['maintenance_verified_at' => now()->toIso8601String()])
            ->get(route('maintenance.dashboard'))
            ->assertForbidden();
    }

    public function test_wrong_maintenance_password_is_rejected(): void
    {
        $user = $this->makeUser('notary');

        $this->actingAs($user)
            ->from(route('maintenance.challenge'))
            ->post(route('maintenance.verify'), [
                'maintenance_password' => 'wrong-password',
            ])
            ->assertRedirect(route('maintenance.challenge'))
            ->assertSessionHasErrors('maintenance_password');
    }

    public function test_correct_maintenance_password_is_accepted(): void
    {
        $user = $this->makeUser('notary');

        $this->actingAs($user)
            ->post(route('maintenance.verify'), [
                'maintenance_password' => 'maintenance-secret',
            ])
            ->assertRedirect(route('maintenance.dashboard'));

        $this->assertTrue(session()->has('maintenance_verified_at'));
    }

    public function test_database_backup_creates_record(): void
    {
        $user = $this->makeUser('notary');

        $this->actingAs($user)
            ->withSession(['maintenance_verified_at' => now()->toIso8601String()])
            ->post(route('maintenance.backup.database'), [
                'type' => 'database',
                'confirmation' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('soc_notice');

        $this->assertDatabaseHas('system_backups', [
            'type' => 'database',
            'created_by' => $user->id,
        ]);
    }

    public function test_backup_download_is_denied_without_permission(): void
    {
        $user = $this->makeUser('user');
        $backup = SystemBackup::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'database',
            'file_name' => 'backup.sql',
            'file_path' => 'private/backups/backup.sql',
            'disk' => 'local',
            'size' => 10,
            'sha256_hash' => hash('sha256', 'backup'),
            'encrypted' => false,
            'status' => 'success',
        ]);

        $this->actingAs($user)
            ->withSession(['maintenance_verified_at' => now()->toIso8601String()])
            ->get(route('maintenance.backup.download', $backup))
            ->assertForbidden();
    }

    public function test_emergency_mode_blocks_regular_user_login(): void
    {
        EmergencyLock::create([
            'enabled' => true,
            'enabled_by' => null,
            'reason' => 'Testing emergency lock.',
            'enabled_at' => now(),
        ]);

        $user = $this->makeUser('user', ['password' => Hash::make('client-password')]);

        $this->withSession(['auth_captcha_answer' => 9])->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'client-password',
            'captcha_answer' => 9,
        ])->assertRedirect(route('public.emergency-maintenance'));

        $this->assertGuest();
    }

    private function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'active',
        ], $attributes));
    }
}
