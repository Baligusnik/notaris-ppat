<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ApplicationDocument;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteControllerStandardizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_priority_routes_keep_names_and_use_controllers(): void
    {
        $expected = [
            'user.dashboard' => 'App\Http\Controllers\User\DashboardController@index',
            'user.appointments.store' => 'App\Http\Controllers\User\AppointmentController@store',
            'notaris.appointments.approve' => 'App\Http\Controllers\Notaris\AppointmentController@approve',
            'notaris.appointments.alternative' => 'App\Http\Controllers\Notaris\AppointmentController@alternative',
            'contact.email' => 'App\Http\Controllers\Public\ContactController@store',
            'auth.social.redirect' => 'App\Http\Controllers\Auth\SocialLoginController@redirect',
            'register.check-notary' => 'App\Http\Controllers\Auth\RegisterController@checkNotary',
        ];

        foreach ($expected as $name => $action) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Route {$name} tidak terdaftar.");
            $this->assertSame($action, $route->getActionName());
        }
    }

    public function test_route_names_are_not_duplicated(): void
    {
        $names = collect(Route::getRoutes())
            ->map(fn ($route) => $route->getName())
            ->filter()
            ->values();

        $duplicates = $names->duplicates()->values()->all();

        $this->assertSame([], $duplicates);
    }

    public function test_user_dashboard_is_scoped_to_authenticated_client_and_hides_private_paths(): void
    {
        [$client, $ownApplication] = $this->makeApplication(attributes: [
            'file_number' => 'BRK-OWN-001',
            'tracking_code' => 'TRK-OWN-001',
        ]);

        [, $otherApplication] = $this->makeApplication(attributes: [
            'file_number' => 'BRK-OTHER-001',
            'tracking_code' => 'TRK-OTHER-001',
        ]);

        ApplicationDocument::create([
            'file_application_id' => $ownApplication->id,
            'document_name' => 'KTP Pemohon',
            'document_type' => 'identity',
            'file_path' => 'applications/'.$ownApplication->id.'/documents/private-document.pdf',
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 128,
            'status' => 'uploaded',
            'uploaded_by' => $client->id,
        ]);

        ApplicationDocument::create([
            'file_application_id' => $otherApplication->id,
            'document_name' => 'Dokumen User Lain',
            'document_type' => 'identity',
            'file_path' => 'applications/'.$otherApplication->id.'/documents/other-private.pdf',
            'original_name' => 'other.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 128,
            'status' => 'uploaded',
            'uploaded_by' => $otherApplication->user_id,
        ]);

        $this->actingAs($client)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('BRK-OWN-001')
            ->assertDontSee('BRK-OTHER-001')
            ->assertDontSee('Dokumen User Lain')
            ->assertDontSee('private-document.pdf')
            ->assertDontSee('applications/'.$ownApplication->id.'/documents');
    }

    public function test_user_appointment_rejects_other_application_and_past_date(): void
    {
        [$client] = $this->makeApplication();
        [, $otherApplication] = $this->makeApplication();

        $this->actingAs($client)
            ->post(route('user.appointments.store'), [
                'file_application_id' => $otherApplication->id,
                'title' => 'Tanda tangan',
                'appointment_date' => now()->addDays(2)->toDateString(),
                'appointment_time' => '10:00',
                'mode' => 'office',
            ])
            ->assertNotFound();

        $this->actingAs($client)
            ->from(route('user.dashboard'))
            ->post(route('user.appointments.store'), [
                'title' => 'Tanda tangan',
                'appointment_date' => now()->subDay()->toDateString(),
                'appointment_time' => '10:00',
                'mode' => 'office',
            ])
            ->assertRedirect(route('user.dashboard'))
            ->assertSessionHasErrors('appointment_date');
    }

    public function test_client_cannot_approve_notary_appointment_but_notary_can(): void
    {
        [$client, $application] = $this->makeApplication();
        $notary = $this->makeUser('notary');
        $appointment = $this->makeAppointment($client, $application);

        $this->actingAs($client)
            ->post(route('notaris.appointments.approve', $appointment))
            ->assertForbidden();

        $this->actingAs($this->makeUser('staff', ['approval_status' => 'approved']))
            ->post(route('notaris.appointments.approve', $appointment))
            ->assertForbidden();

        $this->actingAs($this->makeUser('admin'))
            ->post(route('notaris.appointments.approve', $appointment))
            ->assertForbidden();

        $this->actingAs($notary)
            ->post(route('notaris.appointments.approve', $appointment))
            ->assertRedirect(route('notaris.dashboard', ['open' => 'schedule']));

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'approved',
            'approved_by' => $notary->id,
        ]);
    }

    public function test_notary_alternative_schedule_validates_past_date_when_submitted(): void
    {
        [$client, $application] = $this->makeApplication();
        $appointment = $this->makeAppointment($client, $application, ['appointment_time' => '11:00']);
        $notary = $this->makeUser('notary');

        $this->actingAs($notary)
            ->from(route('notaris.dashboard', ['open' => 'schedule']))
            ->post(route('notaris.appointments.alternative', $appointment), [
                'appointment_date' => now()->subDay()->toDateString(),
                'appointment_time' => '11:00',
                'mode' => 'office',
                'feedback' => 'Usul ulang.',
            ])
            ->assertRedirect(route('notaris.dashboard', ['open' => 'schedule']))
            ->assertSessionHasErrors('appointment_date');
    }

    public function test_contact_form_validates_required_fields(): void
    {
        $this->postJson(route('contact.email'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);
    }

    public function test_social_login_placeholder_does_not_authenticate(): void
    {
        $this->get(route('auth.social.redirect', 'google'))
            ->assertRedirect();

        $this->assertGuest();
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

    private function makeAppointment(User $client, FileApplication $application, array $attributes = []): Appointment
    {
        return Appointment::create(array_merge([
            'file_application_id' => $application->id,
            'user_id' => $client->id,
            'title' => 'Tanda tangan',
            'appointment_date' => now()->addDays(3)->toDateString(),
            'appointment_time' => '09:00',
            'mode' => 'office',
            'status' => 'requested',
        ], $attributes));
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
