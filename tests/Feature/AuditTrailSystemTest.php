<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditEvent;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditTrailSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_metadata_sanitizer_redacts_sensitive_nested_values_and_limits_size(): void
    {
        $service = app(AuditTrailService::class);

        $metadata = $service->sanitizeMetadata([
            'password' => 'secret',
            'token' => 'reset-token',
            'otp_code' => '123456',
            'nested' => [
                'current_password' => 'old',
                'document_content' => 'file body',
                'safe' => 'visible',
            ],
            'upload_file' => 'private.pdf',
            'internal_note' => 'catatan internal lengkap',
            'public_note_changed' => true,
        ]);

        $this->assertSame('[REDACTED]', $metadata['password']);
        $this->assertSame('[REDACTED]', $metadata['token']);
        $this->assertSame('[REDACTED]', $metadata['otp_code']);
        $this->assertSame('[REDACTED]', $metadata['nested']['current_password']);
        $this->assertSame('[REDACTED]', $metadata['nested']['document_content']);
        $this->assertSame('visible', $metadata['nested']['safe']);
        $this->assertSame('[REDACTED]', $metadata['upload_file']);
        $this->assertSame('[REDACTED]', $metadata['internal_note']);
        $this->assertTrue($metadata['public_note_changed']);

        $oversized = $service->sanitizeMetadata([
            'items' => array_fill(0, 40, str_repeat('A', 400)),
        ]);

        $this->assertTrue($oversized['truncated']);
    }

    public function test_audit_page_is_notary_only_and_supports_filtering(): void
    {
        $notary = $this->makeUser('notary');
        $client = $this->makeUser('user');
        $staff = $this->makeUser('staff', ['approval_status' => 'approved']);
        $admin = $this->makeUser('admin');

        AuditEvent::create([
            'user_id' => $staff->id,
            'role' => 'staff',
            'actor_role' => 'staff',
            'action' => 'document_request.created',
            'category' => 'document-request',
            'object_type' => 'document_request',
            'object_id' => '10',
            'target_type' => 'document_request',
            'target_id' => 10,
            'status' => 'success',
            'metadata' => ['safe' => 'Dokumen KTP'],
            'created_at' => now(),
        ]);

        AuditEvent::create([
            'user_id' => $client->id,
            'role' => 'user',
            'actor_role' => 'user',
            'action' => 'application.created',
            'category' => 'application',
            'object_type' => 'file_application',
            'object_id' => '20',
            'target_type' => 'file_application',
            'target_id' => 20,
            'status' => 'success',
            'metadata' => ['safe' => 'Pengajuan baru'],
            'created_at' => now(),
        ]);

        $this->get(route('notaris.audit-trails.index'))
            ->assertRedirect(route('login'));

        foreach ([$client, $staff, $admin] as $blockedUser) {
            $this->actingAs($blockedUser)
                ->get(route('notaris.audit-trails.index'))
                ->assertForbidden();
        }

        $this->actingAs($notary)
            ->get(route('notaris.audit-trails.index', ['action' => 'document_request.created']))
            ->assertOk()
            ->assertSee('document_request.created')
            ->assertSee('Dokumen KTP')
            ->assertDontSee('application.created')
            ->assertDontSee('Pengajuan baru');
    }

    public function test_audit_trail_has_no_update_or_delete_routes(): void
    {
        $auditRoutes = collect(Route::getRoutes())
            ->filter(fn ($route) => str_contains($route->uri(), 'audit-trails'));

        $this->assertNotEmpty($auditRoutes);

        foreach ($auditRoutes as $route) {
            $this->assertSame(['GET', 'HEAD'], $route->methods());
        }
    }

    public function test_staff_approval_actions_are_audited(): void
    {
        $notary = $this->makeUser('notary');

        $pendingStaff = $this->makeUser('staff', [
            'status' => 'pending',
            'approval_status' => 'pending',
        ]);
        $rejectedStaff = $this->makeUser('staff', [
            'status' => 'pending',
            'approval_status' => 'pending',
        ]);
        $blockedStaff = $this->makeUser('staff', [
            'status' => 'active',
            'approval_status' => 'approved',
        ]);

        $this->actingAs($notary)
            ->post(route('notaris.staff.approve', $pendingStaff))
            ->assertRedirect(route('notaris.dashboard', ['open' => 'staff']));

        $this->actingAs($notary)
            ->post(route('notaris.staff.reject', $rejectedStaff), [
                'rejection_reason' => 'Data belum sesuai.',
            ])
            ->assertRedirect(route('notaris.dashboard', ['open' => 'staff']));

        $this->actingAs($notary)
            ->post(route('notaris.staff.block', $blockedStaff))
            ->assertRedirect(route('notaris.dashboard', ['open' => 'staff']));

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $notary->id,
            'action' => 'staff.approved',
            'object_type' => 'user',
            'object_id' => (string) $pendingStaff->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'user_id' => $notary->id,
            'action' => 'staff.rejected',
            'object_type' => 'user',
            'object_id' => (string) $rejectedStaff->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'user_id' => $notary->id,
            'action' => 'staff.blocked_resigned',
            'object_type' => 'user',
            'object_id' => (string) $blockedStaff->id,
        ]);
    }

    public function test_progress_update_audit_stores_change_flags_without_note_contents(): void
    {
        [, $application] = $this->makeApplication(attributes: [
            'service_code' => 'legalisasi',
        ]);
        $staff = $this->makeUser('staff', ['approval_status' => 'approved']);
        $workflowStep = ServiceWorkflowStep::create([
            'service_code' => 'legalisasi',
            'step_number' => 2,
            'step_name' => 'Validasi Identitas',
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->post(route('admin.applications.progress.store', $application), [
                'service_workflow_step_id' => $workflowStep->id,
                'step_status' => 'done',
                'public_note' => 'Catatan untuk klien rahasia sebagian.',
                'internal_note' => 'Instruksi internal notaris.',
            ])
            ->assertRedirect(route('admin.applications.show', $application));

        $audit = AuditEvent::where('action', 'application.progress.updated')->firstOrFail();

        $this->assertTrue($audit->metadata['public_note_changed']);
        $this->assertTrue($audit->metadata['internal_note_changed']);
        $this->assertStringNotContainsString('Instruksi internal notaris', json_encode($audit->metadata, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString('Catatan untuk klien rahasia sebagian', json_encode($audit->metadata, JSON_THROW_ON_ERROR));
    }

    public function test_appointment_actions_are_audited(): void
    {
        [$client, $application] = $this->makeApplication();
        $admin = $this->makeUser('admin');

        $this->actingAs($client)
            ->post(route('user.appointments.store'), [
                'file_application_id' => $application->id,
                'title' => 'Tanda tangan AJB',
                'appointment_date' => now()->addDays(4)->toDateString(),
                'appointment_time' => '13:00',
                'mode' => 'office',
                'note' => 'Mohon jadwal siang.',
            ])
            ->assertRedirect(route('user.dashboard', ['open' => 'appointments']));

        $appointment = Appointment::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.appointments.cancel', $appointment), [
                'note' => 'Bentrok jadwal.',
            ])
            ->assertRedirect(route('admin.dashboard', ['open' => 'schedule']));

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $client->id,
            'action' => 'appointment.created',
            'object_type' => 'appointment',
            'object_id' => (string) $appointment->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'user_id' => $admin->id,
            'action' => 'appointment.cancelled',
            'object_type' => 'appointment',
            'object_id' => (string) $appointment->id,
        ]);
    }

    /**
     * @return array{0:User,1:FileApplication}
     */
    private function makeApplication(?User $client = null, array $attributes = []): array
    {
        $client ??= $this->makeUser('user');
        $service = OfficeService::create([
            'name' => 'Legalisasi',
            'category' => 'notary',
            'is_active' => true,
        ]);

        $number = FileApplication::query()->count() + 1;

        $application = FileApplication::create(array_merge([
            'user_id' => $client->id,
            'office_service_id' => $service->id,
            'service_code' => 'legalisasi',
            'file_number' => 'BRK-2026-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
            'tracking_code' => 'TRK-2026-'.str_pad((string) $number, 8, '0', STR_PAD_LEFT),
            'applicant_name' => $client->name,
            'status' => 'submitted',
            'submitted_at' => now(),
        ], $attributes));

        return [$client, $application];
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
