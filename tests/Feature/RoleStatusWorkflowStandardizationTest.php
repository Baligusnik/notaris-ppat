<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AppointmentStatus;
use App\Enums\ProgressStatus;
use App\Models\Appointment;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use App\Services\ApplicationStatusService;
use App\Services\ServiceWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleStatusWorkflowStandardizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_and_legacy_client_roles_can_access_client_dashboard(): void
    {
        foreach (['client', 'user'] as $role) {
            $client = $this->makeUser($role);

            $this->actingAs($client)
                ->get(route('user.dashboard'))
                ->assertOk();
        }
    }

    public function test_official_and_legacy_notary_roles_can_access_notary_audit_only(): void
    {
        foreach (['notary', 'notaris'] as $role) {
            $notary = $this->makeUser($role);

            $this->actingAs($notary)
                ->get(route('notaris.audit-trails.index'))
                ->assertOk();
        }

        $this->actingAs($this->makeUser('admin'))
            ->get(route('notaris.audit-trails.index'))
            ->assertForbidden();
    }

    public function test_staff_dashboard_requires_active_and_approved_staff(): void
    {
        $approved = $this->makeUser('staff', [
            'status' => 'active',
            'approval_status' => 'approved',
        ]);
        $pending = $this->makeUser('staff', [
            'status' => 'active',
            'approval_status' => 'pending',
        ]);
        $rejected = $this->makeUser('staff', [
            'status' => 'inactive',
            'approval_status' => 'rejected',
        ]);
        $blocked = $this->makeUser('staff', [
            'status' => 'blocked',
            'approval_status' => 'approved',
        ]);

        $this->actingAs($approved)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($pending)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($rejected)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($blocked)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_public_registration_stores_client_role_and_rejects_high_role(): void
    {
        $this->from('/register')
            ->withSession(['register_otp' => [
                'code' => '123456',
                'phone' => '+628123456700',
                'email' => 'new-client@example.test',
                'role' => 'user',
                'expires_at' => now()->addMinutes(10)->timestamp,
            ]])
            ->post(route('register.store'), [
                'name' => 'Klien Baru',
                'email' => 'new-client@example.test',
                'phone' => '+628123456700',
                'role' => 'user',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'otp_code' => '123456',
            ])
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'new-client@example.test',
            'role' => 'client',
        ]);

        $this->from('/register')
            ->post(route('register.store'), [
                'name' => 'Admin Publik',
                'email' => 'admin-public@example.test',
                'phone' => '+628123456701',
                'role' => 'admin',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'otp_code' => '123456',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('role');
    }

    public function test_notary_registration_remains_single_primary_account(): void
    {
        $this->makeUser('notary');

        $this->from('/register')
            ->withSession(['register_otp' => [
                'code' => '123456',
                'phone' => '+628123456702',
                'email' => 'second-notary@example.test',
                'role' => 'notary',
                'expires_at' => now()->addMinutes(10)->timestamp,
            ]])
            ->post(route('register.store'), [
                'name' => 'Notaris Kedua',
                'email' => 'second-notary@example.test',
                'phone' => '+628123456702',
                'role' => 'notary',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'otp_code' => '123456',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('role');
    }

    public function test_application_status_transitions_are_centralized(): void
    {
        $service = app(ApplicationStatusService::class);
        $staff = $this->makeUser('staff');
        $notary = $this->makeUser('notary');

        $this->assertTrue($service->canTransition('draft', 'submitted', $staff));
        $this->assertTrue($service->canTransition('submitted', 'in_process', $staff));
        $this->assertTrue($service->canTransition('in_process', 'waiting_client', $staff));
        $this->assertTrue($service->canTransition('waiting_client', 'in_process', $staff));
        $this->assertTrue($service->canTransition('in_process', 'completed', $staff));
        $this->assertFalse($service->canTransition('completed', 'in_process', $staff));
        $this->assertTrue($service->canTransition('completed', 'in_process', $notary, override: true));
        $this->assertFalse($service->canTransition('cancelled', 'in_process', $staff));
        $this->assertFalse($service->canTransition('submitted', 'unknown_status', $staff));
    }

    public function test_workflow_initialization_and_order_validation(): void
    {
        $staff = $this->makeUser('staff');
        $application = $this->makeApplication('legalisasi', ['current_step' => 1]);
        $this->makeWorkflow('legalisasi', ['Pengajuan Diterima', 'Validasi Identitas', 'Selesai']);

        $initialProgress = app(ServiceWorkflowService::class)->initializeApplicationWorkflow($application, $staff->id);

        $this->assertSame(1, $initialProgress->position);
        $this->assertSame('Pengajuan Diterima', $initialProgress->title);
        $this->assertSame(ProgressStatus::Completed->value, $initialProgress->status);

        $thirdStep = ServiceWorkflowStep::query()
            ->where('service_code', 'legalisasi')
            ->where('step_number', 3)
            ->firstOrFail();

        $this->actingAs($staff)
            ->from(route('admin.applications.show', $application))
            ->post(route('admin.applications.progress.store', $application), [
                'service_workflow_step_id' => $thirdStep->id,
                'step_status' => 'done',
                'public_note' => 'Langsung selesai',
            ])
            ->assertRedirect(route('admin.applications.show', $application))
            ->assertSessionHasErrors('service_workflow_step_id');
    }

    public function test_only_one_progress_step_can_be_in_progress(): void
    {
        $staff = $this->makeUser('staff');
        $application = $this->makeApplication('legalisasi', ['current_step' => 1]);
        $this->makeWorkflow('legalisasi', ['Pengajuan Diterima', 'Validasi Identitas', 'Selesai']);

        $oldRunning = $application->progressSteps()->create([
            'position' => 1,
            'title' => 'Pengajuan Diterima',
            'status' => ProgressStatus::InProgress->value,
            'updated_by' => $staff->id,
        ]);

        $secondStep = ServiceWorkflowStep::query()
            ->where('service_code', 'legalisasi')
            ->where('step_number', 2)
            ->firstOrFail();

        $this->actingAs($staff)
            ->post(route('admin.applications.progress.store', $application), [
                'service_workflow_step_id' => $secondStep->id,
                'step_status' => 'current',
                'public_note' => 'Sedang validasi',
            ])
            ->assertRedirect(route('admin.applications.show', $application));

        $this->assertSame(ProgressStatus::Pending->value, $oldRunning->fresh()->status);
        $this->assertSame(1, $application->progressSteps()->where('status', ProgressStatus::InProgress->value)->count());
        $this->assertSame(ApplicationStatus::InProcess->value, $application->fresh()->status);
    }

    public function test_notary_appointment_alternative_requires_date_time_and_available_slot(): void
    {
        $notary = $this->makeUser('notary');
        $client = $this->makeUser('client');
        $application = $this->makeApplication('legalisasi', ['user_id' => $client->id]);
        $appointment = $this->makeAppointment($application, $client, [
            'appointment_date' => now()->addDays(2)->toDateString(),
            'appointment_time' => '09:00',
            'status' => AppointmentStatus::Pending->value,
        ]);

        $this->actingAs($notary)
            ->from(route('notaris.dashboard'))
            ->post(route('notaris.appointments.alternative', $appointment), [
                'feedback' => 'Mohon geser jadwal.',
            ])
            ->assertRedirect(route('notaris.dashboard'))
            ->assertSessionHasErrors(['appointment_date', 'appointment_time']);

        $this->actingAs($notary)
            ->from(route('notaris.dashboard'))
            ->post(route('notaris.appointments.alternative', $appointment), [
                'appointment_date' => now()->subDay()->toDateString(),
                'appointment_time' => '10:00',
                'mode' => 'office',
            ])
            ->assertRedirect(route('notaris.dashboard'))
            ->assertSessionHasErrors('appointment_date');

        $this->makeAppointment($application, $client, [
            'appointment_date' => now()->addDays(3)->toDateString(),
            'appointment_time' => '11:00',
            'mode' => 'office',
            'status' => AppointmentStatus::Approved->value,
        ]);

        $this->actingAs($notary)
            ->from(route('notaris.dashboard'))
            ->post(route('notaris.appointments.alternative', $appointment), [
                'appointment_date' => now()->addDays(3)->toDateString(),
                'appointment_time' => '11:00',
                'mode' => 'office',
            ])
            ->assertRedirect(route('notaris.dashboard'))
            ->assertSessionHasErrors('appointment_time');

        $this->actingAs($notary)
            ->post(route('notaris.appointments.alternative', $appointment), [
                'appointment_date' => now()->addDays(4)->toDateString(),
                'appointment_time' => '13:00',
                'mode' => 'office',
                'feedback' => 'Alternatif tersedia.',
            ])
            ->assertRedirect(route('notaris.dashboard', ['open' => 'schedule']));

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => AppointmentStatus::AlternativeProposed->value,
            'appointment_time' => '13:00',
            'approved_by' => $notary->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'appointment.alternative_proposed',
            'object_type' => 'appointment',
            'object_id' => (string) $appointment->id,
        ]);
    }

    public function test_status_audit_and_normalization_commands_are_safe_by_default(): void
    {
        Storage::fake('local');

        $this->makeUser('user');
        $application = $this->makeApplication('legalisasi', [
            'status' => 'waiting_document',
        ]);

        $this->artisan('noms:audit-status-values')
            ->assertSuccessful();

        $this->artisan('noms:normalize-status-values --dry-run')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['role' => 'user']);
        $this->assertDatabaseHas('file_applications', [
            'id' => $application->id,
            'status' => 'waiting_document',
        ]);
        Storage::disk('local')->assertExists(
            collect(Storage::disk('local')->files('reports'))->first()
        );
    }

    public function test_normalization_apply_only_changes_whitelist_and_is_idempotent(): void
    {
        Storage::fake('local');

        $this->makeUser('user');
        $this->makeUser('notaris');
        $this->makeUser('legacy_weird_role');
        $application = $this->makeApplication('legalisasi', [
            'status' => 'waiting_document',
            'service_code' => null,
        ]);
        $this->makeApplication('legalisasi', [
            'status' => 'mystery_status',
            'service_code' => 'legalisasi',
        ]);
        $application->progressSteps()->create([
            'position' => 1,
            'title' => 'Validasi Lama',
            'status' => 'running',
        ]);
        $application->progressSteps()->create([
            'position' => 2,
            'title' => 'Selesai Lama',
            'status' => 'done',
        ]);
        $application->applicationDocuments()->create([
            'document_name' => 'KTP Lama',
            'status' => 'verified',
        ]);
        $this->makeAppointment($application, $application->user, [
            'appointment_date' => now()->addDays(5)->toDateString(),
            'appointment_time' => '15:00',
            'status' => 'requested',
        ]);
        $this->makeAppointment($application, $application->user, [
            'appointment_date' => now()->addDays(6)->toDateString(),
            'appointment_time' => '16:00',
            'status' => 'rescheduled',
        ]);

        $countsBefore = $this->recordCounts();

        $this->artisan('noms:normalize-status-values --apply')
            ->assertSuccessful();

        $this->assertSame($countsBefore, $this->recordCounts());
        $this->assertDatabaseHas('users', ['role' => 'client']);
        $this->assertDatabaseHas('users', ['role' => 'notary']);
        $this->assertDatabaseHas('users', ['role' => 'legacy_weird_role']);
        $this->assertDatabaseHas('file_applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::WaitingClient->value,
            'service_code' => null,
        ]);
        $this->assertDatabaseHas('file_applications', ['status' => 'mystery_status']);
        $this->assertDatabaseMissing('file_progress_steps', ['status' => 'running']);
        $this->assertDatabaseMissing('file_progress_steps', ['status' => 'done']);
        $this->assertDatabaseHas('file_progress_steps', ['status' => ProgressStatus::InProgress->value]);
        $this->assertDatabaseHas('file_progress_steps', ['status' => ProgressStatus::Completed->value]);
        $this->assertDatabaseMissing('application_documents', ['status' => 'verified']);
        $this->assertDatabaseHas('application_documents', ['status' => 'approved']);
        $this->assertDatabaseMissing('appointments', ['status' => 'requested']);
        $this->assertDatabaseMissing('appointments', ['status' => 'rescheduled']);
        $this->assertDatabaseHas('appointments', ['status' => AppointmentStatus::Pending->value]);
        $this->assertDatabaseHas('appointments', ['status' => AppointmentStatus::AlternativeProposed->value]);
        $this->assertDatabaseHas('audit_events', ['action' => 'status_values.normalized']);

        $this->artisan('noms:normalize-status-values --dry-run')
            ->assertSuccessful()
            ->expectsOutputToContain('user -> client (0)')
            ->expectsOutputToContain('waiting_document -> waiting_client (0)')
            ->expectsOutputToContain('running -> in_progress (0)')
            ->expectsOutputToContain('done -> completed (0)')
            ->expectsOutputToContain('verified -> approved (0)')
            ->expectsOutputToContain('requested -> pending (0)')
            ->expectsOutputToContain('rescheduled -> alternative_proposed (0)');

        Storage::disk('local')->assertExists(
            collect(Storage::disk('local')->files('reports'))->first()
        );
    }

    public function test_all_known_active_service_codes_have_valid_workflow(): void
    {
        $serviceCodes = [
            'jual_beli_tanah',
            'hibah',
            'balik_nama_sertifikat',
            'skmht_apht',
            'sewa_menyewa',
            'pendirian_pt',
            'perubahan_pt',
            'legalisasi',
            'waarmerking',
            'perjanjian_kerjasama',
        ];

        foreach ($serviceCodes as $serviceCode) {
            $this->makeWorkflow($serviceCode, ['Pengajuan Diterima', 'Validasi Berkas', 'Selesai']);
        }

        $workflowService = app(ServiceWorkflowService::class);

        foreach ($serviceCodes as $serviceCode) {
            $this->assertSame([], $workflowService->validateWorkflow($serviceCode));
            $this->assertCount(3, $workflowService->getWorkflowForService($serviceCode));
        }
    }

    private function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => ucfirst($role).' Test',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password123'),
            'role' => $role,
            'status' => 'active',
            'approval_status' => $role === 'staff' ? 'approved' : 'approved',
        ], $attributes));
    }

    private function makeApplication(string $serviceCode, array $attributes = []): FileApplication
    {
        $client = $attributes['user_id'] ?? $this->makeUser('client')->id;
        $service = OfficeService::query()->create([
            'name' => str($serviceCode)->replace('_', ' ')->title()->toString(),
            'category' => 'notary',
            'description' => 'Layanan test',
            'is_active' => true,
        ]);

        return FileApplication::query()->create(array_merge([
            'user_id' => $client,
            'office_service_id' => $service->id,
            'service_code' => $serviceCode,
            'file_number' => 'BRK-'.fake()->unique()->numerify('####'),
            'tracking_code' => 'TRK-'.fake()->unique()->numerify('####'),
            'applicant_name' => 'Klien Test',
            'applicant_phone' => '+628123456789',
            'status' => ApplicationStatus::Submitted->value,
            'current_step' => 1,
            'submitted_at' => now(),
        ], $attributes));
    }

    private function makeWorkflow(string $serviceCode, array $steps): void
    {
        foreach ($steps as $index => $stepName) {
            ServiceWorkflowStep::query()->create([
                'service_code' => $serviceCode,
                'step_number' => $index + 1,
                'step_name' => $stepName,
                'is_active' => true,
            ]);
        }
    }

    private function makeAppointment(FileApplication $application, User $client, array $attributes = []): Appointment
    {
        return Appointment::query()->create(array_merge([
            'file_application_id' => $application->id,
            'user_id' => $client->id,
            'title' => 'Jadwal Tanda Tangan',
            'appointment_date' => now()->addDays(2)->toDateString(),
            'appointment_time' => '09:00',
            'mode' => 'office',
            'status' => AppointmentStatus::Pending->value,
        ], $attributes));
    }

    private function recordCounts(): array
    {
        return [
            'users' => User::query()->count(),
            'file_applications' => FileApplication::query()->count(),
            'file_progress_steps' => \App\Models\FileProgressStep::query()->count(),
            'application_documents' => \App\Models\ApplicationDocument::query()->count(),
            'appointments' => Appointment::query()->count(),
            'service_code_null' => FileApplication::query()->whereNull('service_code')->count(),
        ];
    }
}
