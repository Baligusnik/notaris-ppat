<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DocumentRequest;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardIntegrationStage7ATest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    public function test_document_request_creates_database_notification_without_internal_note(): void
    {
        [$client, $application] = $this->application();
        $staff = $this->user('staff', ['approval_status' => 'approved']);

        $this->actingAs($staff)
            ->post(route('admin.applications.document-requests.store', $application), [
                'document_name' => 'KTP pihak pertama',
                'client_instruction' => 'Mohon unggah ulang KTP yang jelas.',
                'internal_note' => 'NIK harus cocok dengan draft internal.',
            ])
            ->assertRedirect(route('admin.dashboard', ['open' => 'documents']));

        $notification = DB::table('notifications')
            ->where('notifiable_id', $client->id)
            ->first();

        $this->assertNotNull($notification);
        $this->assertSame('document_request.created', $notification->type);
        $this->assertStringContainsString('KTP pihak pertama', $notification->data);
        $this->assertStringNotContainsString('draft internal', $notification->data);
        $this->assertStringNotContainsString('internal_note', $notification->data);
    }

    public function test_user_can_mark_only_own_notification_as_read(): void
    {
        $owner = $this->user('user');
        $other = $this->user('user');
        $notificationId = (string) \Illuminate\Support\Str::uuid();

        DB::table('notifications')->insert([
            'id' => $notificationId,
            'type' => 'application.progress.updated',
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
            'data' => json_encode(['title' => 'Status', 'body' => 'Update']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($other)
            ->post(route('notifications.read', $notificationId))
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('notifications.read', $notificationId))
            ->assertRedirect();

        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
        $this->assertDatabaseHas('audit_events', [
            'user_id' => $owner->id,
            'action' => 'notification.read',
        ]);
    }

    public function test_appointment_reject_complete_and_client_alternative_flow_are_guarded(): void
    {
        [$client, $application] = $this->application();
        $admin = $this->user('admin');
        $otherClient = $this->user('user');

        $pending = Appointment::create([
            'file_application_id' => $application->id,
            'user_id' => $client->id,
            'title' => 'Tanda tangan AJB',
            'appointment_date' => now()->addDays(3)->toDateString(),
            'appointment_time' => '10:00',
            'mode' => 'office',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.appointments.reject', $pending), [])
            ->assertSessionHasErrors('feedback');

        $this->actingAs($admin)
            ->post(route('admin.appointments.complete', $pending))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.appointments.reject', $pending), ['feedback' => 'Slot belum tersedia.'])
            ->assertRedirect(route('admin.dashboard', ['open' => 'schedule']));

        $this->assertSame('rejected', $pending->fresh()->status);

        $alternative = Appointment::create([
            'file_application_id' => $application->id,
            'user_id' => $client->id,
            'title' => 'Konsultasi draft',
            'appointment_date' => now()->addDays(4)->toDateString(),
            'appointment_time' => '13:00',
            'mode' => 'online',
            'status' => 'alternative_proposed',
        ]);

        $this->actingAs($otherClient)
            ->post(route('user.appointments.accept-alternative', $alternative))
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('user.appointments.accept-alternative', $alternative))
            ->assertRedirect(route('user.dashboard', ['open' => 'appointments']));

        $this->assertSame('approved', $alternative->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.appointments.complete', $alternative))
            ->assertRedirect(route('admin.dashboard', ['open' => 'schedule']));

        $this->assertSame('completed', $alternative->fresh()->status);
        $this->assertDatabaseHas('audit_events', ['action' => 'appointment.alternative_accepted']);
        $this->assertDatabaseHas('audit_events', ['action' => 'appointment.completed']);
    }

    public function test_operational_monthly_report_export_is_private_and_audited(): void
    {
        $admin = $this->user('admin');
        $this->application(['status' => 'completed', 'completed_at' => now()]);

        $this->actingAs($admin)
            ->post(route('admin.operational-reports.monthly.pdf'), [
                'year' => now()->year,
                'month' => now()->month,
            ])
            ->assertRedirect(route('admin.operational-reports.index', ['year' => now()->year, 'month' => now()->month]));

        $export = DB::table('operational_report_exports')->first();

        $this->assertNotNull($export);
        $this->assertSame('monthly', $export->report_type);
        $this->assertStringStartsWith('operational-reports/', $export->file_path);
        Storage::disk('private')->assertExists($export->file_path);
        $this->assertDatabaseHas('audit_events', [
            'user_id' => $admin->id,
            'action' => 'operational_report.generated',
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array{0: User, 1: FileApplication}
     */
    private function application(array $overrides = []): array
    {
        $client = $this->user('user');
        $service = OfficeService::create([
            'name' => 'Jual Beli Tanah',
            'category' => 'ppat',
            'is_active' => true,
        ]);

        $application = FileApplication::create(array_merge([
            'user_id' => $client->id,
            'office_service_id' => $service->id,
            'service_code' => 'jual_beli_tanah',
            'file_number' => 'BRK-'.now()->format('Y').'-'.random_int(100, 999),
            'tracking_code' => 'TRK-'.now()->format('Y').'-'.strtoupper(\Illuminate\Support\Str::random(8)),
            'applicant_name' => $client->name,
            'applicant_phone' => '08123456789',
            'applicant_email' => $client->email,
            'status' => 'submitted',
            'current_step' => 1,
            'submitted_at' => now(),
        ], $overrides));

        return [$client, $application];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function user(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'status' => 'active',
            'approval_status' => $role === 'staff' ? 'approved' : null,
        ], $overrides));
    }
}
