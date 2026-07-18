<?php

namespace Tests\Feature;

use App\Models\FileApplication;
use App\Models\FileProgressStep;
use App\Models\OfficeService;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressNoteVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_tracking_html_shows_public_note_but_not_internal_or_legacy_admin_note(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: 'Catatan aman untuk client',
            internalNote: 'RAHASIA INTERNAL STAFF',
            adminNote: 'LEGACY ADMIN NOTE RAHASIA',
        );

        $this->get(route('public.tracking.show', $application->tracking_code))
            ->assertOk()
            ->assertSee('Catatan aman untuk client')
            ->assertDontSee('RAHASIA INTERNAL STAFF')
            ->assertDontSee('LEGACY ADMIN NOTE RAHASIA')
            ->assertDontSee('internal_note')
            ->assertDontSee('admin_note');
    }

    public function test_public_tracking_json_has_no_internal_note_or_admin_note_keys(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: 'Catatan JSON publik',
            internalNote: 'JSON INTERNAL RAHASIA',
            adminNote: 'JSON ADMIN NOTE RAHASIA',
        );

        $response = $this->getJson(route('public.tracking.show', $application->tracking_code).'?json=1')
            ->assertOk()
            ->assertJsonFragment(['note' => 'Catatan JSON publik']);

        $payload = json_encode($response->json(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('internal_note', $payload);
        $this->assertStringNotContainsString('admin_note', $payload);
        $this->assertStringNotContainsString('JSON INTERNAL RAHASIA', $payload);
        $this->assertStringNotContainsString('JSON ADMIN NOTE RAHASIA', $payload);
    }

    public function test_public_tracking_does_not_fallback_to_legacy_admin_note(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: null,
            internalNote: null,
            adminNote: 'LEGACY SHOULD STAY INTERNAL',
        );

        $this->get(route('public.tracking.show', $application->tracking_code))
            ->assertOk()
            ->assertDontSee('LEGACY SHOULD STAY INTERNAL');
    }

    public function test_client_dashboard_shows_public_note_only_for_own_application(): void
    {
        [$client, $application] = $this->makeApplicationWithProgress(
            publicNote: 'Catatan dashboard client',
            internalNote: 'CATATAN INTERNAL DASHBOARD',
            adminNote: 'ADMIN NOTE DASHBOARD',
        );

        $this->actingAs($client)
            ->get(route('user.dashboard', ['open' => 'applications']))
            ->assertOk()
            ->assertSee('Catatan dashboard client')
            ->assertDontSee('CATATAN INTERNAL DASHBOARD')
            ->assertDontSee('ADMIN NOTE DASHBOARD');

        $otherClient = $this->makeUser('user');

        $this->actingAs($otherClient)
            ->get(route('user.applications.show', $application))
            ->assertForbidden();
    }

    public function test_internal_users_can_see_public_and_internal_notes_with_legacy_fallback(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: 'Catatan publik internal view',
            internalNote: 'Catatan internal staff',
            adminNote: 'Legacy tidak dipakai karena internal ada',
        );

        $this->actingAs($this->makeUser('staff', ['approval_status' => 'approved']))
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee('Catatan publik internal view')
            ->assertSee('Catatan internal staff');

        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee('Catatan publik internal view')
            ->assertSee('Catatan internal staff');

        $this->actingAs($this->makeUser('notary'))
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee('Catatan publik internal view')
            ->assertSee('Catatan internal staff');
    }

    public function test_internal_view_shows_legacy_admin_note_only_as_internal_fallback(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: null,
            internalNote: null,
            adminNote: 'Legacy internal fallback',
        );

        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee('Belum ada catatan publik.')
            ->assertSee('Legacy internal fallback');
    }

    public function test_staff_pending_or_blocked_and_guest_cannot_open_internal_detail(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: 'Public',
            internalNote: 'Internal',
        );

        $this->get(route('admin.applications.show', $application))
            ->assertRedirect(route('login'));

        $this->actingAs($this->makeUser('staff', ['status' => 'pending', 'approval_status' => 'pending']))
            ->get(route('admin.applications.show', $application))
            ->assertForbidden();

        $this->actingAs($this->makeUser('staff', ['status' => 'blocked', 'approval_status' => 'approved']))
            ->get(route('admin.applications.show', $application))
            ->assertForbidden();
    }

    public function test_client_cannot_submit_internal_note_to_progress_route(): void
    {
        [, $application] = $this->makeApplicationWithProgress(publicNote: 'Public');
        $workflowStep = $this->makeWorkflowStep($application->service_code);

        $this->actingAs($this->makeUser('user'))
            ->post(route('admin.applications.progress.store', $application), [
                'service_workflow_step_id' => $workflowStep->id,
                'step_status' => 'done',
                'public_note' => 'Client mencoba public',
                'internal_note' => 'Client mencoba internal',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('file_progress_steps', [
            'file_application_id' => $application->id,
            'internal_note' => 'Client mencoba internal',
        ]);
    }

    public function test_update_progress_stores_public_and_internal_notes_without_overwriting_legacy_admin_note(): void
    {
        [, $application] = $this->makeApplicationWithProgress(adminNote: 'Legacy lama tetap ada');
        $workflowStep = $this->makeWorkflowStep($application->service_code, 2, 'Validasi Berkas');
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post(route('admin.applications.progress.store', $application), [
                'service_workflow_step_id' => $workflowStep->id,
                'step_status' => 'done',
                'public_note' => 'Catatan public tersimpan',
                'internal_note' => 'Catatan internal tersimpan',
            ])
            ->assertRedirect(route('admin.applications.show', $application));

        $this->assertDatabaseHas('file_progress_steps', [
            'file_application_id' => $application->id,
            'position' => 2,
            'public_note' => 'Catatan public tersimpan',
            'internal_note' => 'Catatan internal tersimpan',
            'admin_note' => null,
            'updated_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('file_progress_steps', [
            'file_application_id' => $application->id,
            'admin_note' => 'Legacy lama tetap ada',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'action' => 'application.progress.updated',
            'object_type' => 'file_progress_step',
            'status' => 'success',
        ]);
    }

    public function test_public_note_script_is_escaped_on_public_tracking(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: '<script>alert("public")</script>',
        );

        $this->get(route('public.tracking.show', $application->tracking_code))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;public&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("public")</script>', false);
    }

    public function test_internal_note_script_is_escaped_on_internal_detail(): void
    {
        [, $application] = $this->makeApplicationWithProgress(
            publicNote: 'Public',
            internalNote: '<script>alert("internal")</script>',
        );

        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;internal&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("internal")</script>', false);
    }

    /**
     * @return array{0:User,1:FileApplication}
     */
    private function makeApplicationWithProgress(?string $publicNote = null, ?string $internalNote = null, ?string $adminNote = null): array
    {
        $client = $this->makeUser('user');
        $service = OfficeService::create([
            'name' => 'Legalisasi',
            'category' => 'notary',
            'is_active' => true,
        ]);

        $application = FileApplication::create([
            'user_id' => $client->id,
            'office_service_id' => $service->id,
            'service_code' => 'legalisasi',
            'file_number' => 'BRK-2026-'.str_pad((string) FileApplication::query()->count() + 1, 3, '0', STR_PAD_LEFT),
            'tracking_code' => 'TRK-2026-'.str_pad((string) FileApplication::query()->count() + 1, 8, '0', STR_PAD_LEFT),
            'applicant_name' => $client->name,
            'status' => 'in_process',
            'current_step' => 1,
            'submitted_at' => now(),
        ]);

        FileProgressStep::create([
            'file_application_id' => $application->id,
            'position' => 1,
            'title' => 'Pengajuan Diterima',
            'status' => 'running',
            'public_note' => $publicNote,
            'internal_note' => $internalNote,
            'admin_note' => $adminNote,
            'started_at' => now(),
        ]);

        return [$client, $application];
    }

    private function makeWorkflowStep(string $serviceCode, int $stepNumber = 1, string $stepName = 'Pengajuan Diterima'): ServiceWorkflowStep
    {
        return ServiceWorkflowStep::create([
            'service_code' => $serviceCode,
            'step_number' => $stepNumber,
            'step_name' => $stepName,
            'is_active' => true,
        ]);
    }

    private function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'active',
            'approval_status' => $role === 'staff' ? 'approved' : null,
        ], $attributes));
    }
}
