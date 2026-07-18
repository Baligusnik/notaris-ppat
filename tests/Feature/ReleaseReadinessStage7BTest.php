<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Models\SystemBackup;
use App\Models\User;
use Database\Seeders\DefaultUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReleaseReadinessStage7BTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('private');
    }

    public function test_client_application_detail_is_standalone_owned_and_hides_internal_notes(): void
    {
        [$client, $application] = $this->application();
        $otherClient = $this->user('user');

        $application->progressSteps()->create([
            'position' => 1,
            'title' => 'Pengajuan Diterima',
            'status' => 'done',
            'public_note' => 'Berkas diterima sistem.',
            'internal_note' => 'Catatan rahasia staff.',
            'updated_by' => null,
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        $this->actingAs($otherClient)
            ->get(route('user.applications.show', $application))
            ->assertForbidden();

        $this->actingAs($client)
            ->get(route('user.applications.show', $application))
            ->assertOk()
            ->assertSee($application->file_number)
            ->assertSee($application->tracking_code)
            ->assertSee('Berkas diterima sistem.')
            ->assertDontSee('Catatan rahasia staff')
            ->assertDontSee('internal_note')
            ->assertDontSee('file_path');
    }

    public function test_client_detail_download_links_use_authorized_document_routes_without_file_path(): void
    {
        [$client, $application] = $this->application();
        $document = ApplicationDocument::create([
            'file_application_id' => $application->id,
            'document_name' => 'KTP Pemohon',
            'file_path' => 'applications/'.$application->id.'/documents/'.Str::uuid().'.pdf',
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 120,
            'status' => 'uploaded',
            'uploaded_by' => $client->id,
        ]);

        Storage::disk('private')->put($document->file_path, 'document');

        $this->actingAs($client)
            ->get(route('user.applications.show', $application))
            ->assertOk()
            ->assertSee(route('documents.preview', $document), false)
            ->assertSee(route('documents.download', $document), false)
            ->assertDontSee($document->file_path, false);
    }

    public function test_profile_session_list_masks_ip_and_revokes_only_owned_sessions(): void
    {
        $user = $this->user('user');
        $other = $this->user('user');
        $ownedSession = 'owned-session-id';
        $otherSession = 'other-session-id';

        $this->insertSession($ownedSession, $user->id, '192.168.10.45', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120 Safari/537.36');
        $this->insertSession($otherSession, $other->id, '10.0.0.9', 'Mozilla/5.0 Firefox/120');

        $ownedToken = hash_hmac('sha256', $ownedSession, (string) config('app.key'));
        $otherToken = hash_hmac('sha256', $otherSession, (string) config('app.key'));

        $this->actingAs($user)
            ->get(route('profile.sessions.index'))
            ->assertOk()
            ->assertSee('192.168.*.*')
            ->assertDontSee('192.168.10.45')
            ->assertDontSee($ownedSession);

        $this->actingAs($user)
            ->post(route('profile.sessions.revoke', $otherToken))
            ->assertNotFound();

        $this->assertDatabaseHas('sessions', ['id' => $otherSession]);

        $this->actingAs($user)
            ->post(route('profile.sessions.revoke', $ownedToken))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => $ownedSession]);
        $this->assertDatabaseHas('sessions', ['id' => $otherSession]);
    }

    public function test_revoke_other_sessions_preserves_current_session_identifier(): void
    {
        Config::set('session.driver', 'database');
        $user = $this->user('user');
        Session::setId('current-session-id');

        $this->insertSession('current-session-id', $user->id, '127.0.0.1', 'Mozilla/5.0 Chrome/120');
        $this->insertSession('other-owned-session', $user->id, '172.16.1.99', 'Mozilla/5.0 Chrome/120');

        $this->actingAs($user)
            ->withSession(['marker' => 'current'])
            ->post(route('profile.sessions.revoke-others'))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-owned-session']);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());
    }

    public function test_blocked_account_old_session_is_invalidated_on_next_request(): void
    {
        $user = $this->user('user', ['status' => 'blocked']);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertForbidden();

        $this->assertGuest();
    }

    public function test_main_response_has_security_headers(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_public_tracking_is_rate_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post(route('public.tracking.search'), ['tracking_code' => 'TRK-NOT-FOUND-'.$i])
                ->assertRedirect();
        }

        $this->post(route('public.tracking.search'), ['tracking_code' => 'TRK-NOT-FOUND-LAST'])
            ->assertStatus(429);
    }

    public function test_error_page_does_not_render_stack_trace_or_paths(): void
    {
        $this->get('/route-yang-tidak-ada-sama-sekali')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertDontSee('Stack trace')
            ->assertDontSee(base_path());
    }

    public function test_production_debug_configuration_is_documented_as_disabled(): void
    {
        $this->assertStringContainsString('APP_DEBUG=false', file_get_contents(base_path('docs/CONFIGURATION.md')));
        $this->assertStringContainsString("env('APP_DEBUG', false)", file_get_contents(config_path('app.php')));
    }

    public function test_export_routes_have_rate_limit_middleware(): void
    {
        $route = Route::getRoutes()->getByName('admin.operational-reports.monthly.pdf');
        $this->assertNotNull($route);
        $this->assertContains('throttle:6,1', $route->middleware());

        $repertoriumRoute = Route::getRoutes()->getByName('admin.repertorium.exports.pdf');
        $this->assertNotNull($repertoriumRoute);
        $this->assertContains('throttle:6,1', $repertoriumRoute->middleware());
    }

    public function test_default_user_seeder_is_guarded_in_production(): void
    {
        App::shouldReceive('environment')
            ->with('production')
            ->andReturn(true);

        (new DefaultUserSeeder())->run();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_restore_dry_run_validates_backup_without_changing_database(): void
    {
        Storage::disk('local')->put('private/backups/test.sql', "-- NOMS backup\n");

        $backup = SystemBackup::create([
            'uuid' => (string) Str::uuid(),
            'type' => 'database',
            'file_name' => 'test.sql',
            'file_path' => 'private/backups/test.sql',
            'disk' => 'local',
            'size' => strlen("-- NOMS backup\n"),
            'sha256_hash' => hash('sha256', "-- NOMS backup\n"),
            'encrypted' => false,
            'status' => 'success',
        ]);

        $before = DB::table('users')->count();

        $this->artisan('noms:restore-backup '.$backup->uuid.' --dry-run')
            ->expectsOutputToContain('Restore dry-run selesai')
            ->assertSuccessful();

        $this->assertSame($before, DB::table('users')->count());
    }

    /**
     * @return array{0:User,1:FileApplication}
     */
    private function application(): array
    {
        $client = $this->user('user');
        $service = OfficeService::create([
            'name' => 'Jual Beli Tanah',
            'category' => 'ppat',
            'is_active' => true,
        ]);

        $application = FileApplication::create([
            'user_id' => $client->id,
            'office_service_id' => $service->id,
            'service_code' => 'jual_beli_tanah',
            'file_number' => 'BRK-2026-'.Str::upper(Str::random(6)),
            'tracking_code' => 'TRK-2026-'.Str::upper(Str::random(8)),
            'applicant_name' => $client->name,
            'applicant_phone' => '08123456789',
            'applicant_email' => $client->email,
            'status' => 'submitted',
            'current_step' => 1,
            'transaction_data' => ['certificate_number' => 'SHM 123'],
            'submitted_at' => now(),
        ]);

        return [$client, $application];
    }

    private function insertSession(string $id, int $userId, string $ip, string $agent): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => $ip,
            'user_agent' => $agent,
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'active',
            'approval_status' => $role === 'staff' ? 'approved' : null,
            'password' => Hash::make('password'),
        ], $attributes));
    }
}
