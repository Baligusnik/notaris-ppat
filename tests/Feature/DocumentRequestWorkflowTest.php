<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\DocumentRequest;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');
    }

    public function test_active_staff_can_create_document_request_with_client_and_internal_notes(): void
    {
        [$client, $application] = $this->makeApplication();
        $staff = $this->makeUser('staff', ['approval_status' => 'approved']);

        $this->actingAs($staff)
            ->post(route('admin.applications.document-requests.store', $application), [
                'document_name' => 'KTP pihak pertama',
                'client_instruction' => 'Upload scan KTP terbaru.',
                'internal_note' => 'Pastikan NIK cocok dengan draft.',
                'due_date' => now()->addDays(3)->toDateString(),
            ])
            ->assertRedirect(route('admin.dashboard', ['open' => 'documents']));

        $this->assertDatabaseHas('document_requests', [
            'file_application_id' => $application->id,
            'document_name' => 'KTP pihak pertama',
            'client_instruction' => 'Upload scan KTP terbaru.',
            'internal_note' => 'Pastikan NIK cocok dengan draft.',
            'status' => 'pending',
            'requested_by' => $staff->id,
        ]);

        $this->assertDatabaseHas('file_applications', [
            'id' => $application->id,
            'status' => 'waiting_client',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $staff->id,
            'action' => 'document_request.created',
            'object_type' => 'document_request',
        ]);

        $this->actingAs($client)
            ->get(route('user.dashboard', ['open' => 'documents']))
            ->assertOk()
            ->assertSee('KTP pihak pertama')
            ->assertSee('Upload scan KTP terbaru.')
            ->assertDontSee('Pastikan NIK cocok dengan draft.');
    }

    public function test_unapproved_or_blocked_staff_client_and_guest_cannot_create_request(): void
    {
        [, $application] = $this->makeApplication();

        $payload = [
            'document_name' => 'NPWP',
            'client_instruction' => 'Upload NPWP.',
        ];

        $this->post(route('admin.applications.document-requests.store', $application), $payload)
            ->assertRedirect(route('login'));

        $this->actingAs($this->makeUser('user'))
            ->post(route('admin.applications.document-requests.store', $application), $payload)
            ->assertForbidden();

        $this->actingAs($this->makeUser('staff', ['approval_status' => 'pending']))
            ->post(route('admin.applications.document-requests.store', $application), $payload)
            ->assertForbidden();

        $this->actingAs($this->makeUser('staff', ['status' => 'blocked', 'approval_status' => 'approved']))
            ->post(route('admin.applications.document-requests.store', $application), $payload)
            ->assertForbidden();
    }

    public function test_client_dashboard_shows_only_own_requests_status_and_rejection_reason(): void
    {
        [$client, $application] = $this->makeApplication();
        [, $otherApplication] = $this->makeApplication();

        $ownRequest = $this->makeDocumentRequest($application, [
            'document_name' => 'Sertifikat SHM',
            'status' => 'rejected',
            'client_instruction' => 'Upload ulang sertifikat.',
            'internal_note' => 'Catatan internal rahasia',
            'rejection_reason' => '<script>alert("x")</script> Foto tidak jelas.',
        ]);

        $this->makeDocumentRequest($otherApplication, [
            'document_name' => 'Dokumen user lain',
            'client_instruction' => 'Tidak boleh terlihat',
        ]);

        $this->actingAs($client)
            ->get(route('user.dashboard', ['open' => 'documents']))
            ->assertOk()
            ->assertSee('Sertifikat SHM')
            ->assertSee('Perlu Diperbaiki')
            ->assertSee('Upload ulang sertifikat.')
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; Foto tidak jelas.', false)
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertDontSee('Catatan internal rahasia')
            ->assertDontSee('Dokumen user lain')
            ->assertDontSee('Tidak boleh terlihat');

        $this->assertSame('rejected', $ownRequest->fresh()->status);
    }

    public function test_client_can_upload_requested_document_to_private_storage(): void
    {
        [$client, $application] = $this->makeApplication();
        $documentRequest = $this->makeDocumentRequest($application, ['status' => 'pending']);

        $this->actingAs($client)
            ->post(route('user.document-requests.upload', $documentRequest), [
                'document_file' => UploadedFile::fake()->create('ktp asli.pdf', 24, 'application/pdf'),
            ])
            ->assertRedirect(route('user.dashboard', ['open' => 'documents']));

        $document = ApplicationDocument::firstOrFail();

        $this->assertSame('uploaded', $documentRequest->fresh()->status);
        $this->assertSame($document->id, $documentRequest->fresh()->application_document_id);
        $this->assertSame('ktp asli.pdf', $document->original_name);
        $this->assertStringStartsWith("applications/{$application->id}/requested-documents/{$documentRequest->id}/", $document->file_path);
        $this->assertStringNotContainsString('ktp asli', $document->file_path);
        Storage::disk('private')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $client->id,
            'action' => 'document_request.uploaded',
            'object_type' => 'document_request',
        ]);
    }

    public function test_client_can_reupload_only_after_rejection(): void
    {
        [$client, $application] = $this->makeApplication();
        $documentRequest = $this->makeDocumentRequest($application, [
            'status' => 'rejected',
            'rejection_reason' => 'File buram.',
        ]);

        $this->actingAs($client)
            ->post(route('user.document-requests.upload', $documentRequest), [
                'document_file' => UploadedFile::fake()->image('ktp-baru.jpg'),
            ])
            ->assertRedirect(route('user.dashboard', ['open' => 'documents']));

        $documentRequest->refresh();

        $this->assertSame('uploaded', $documentRequest->status);
        $this->assertNull($documentRequest->rejection_reason);
        $this->assertDatabaseHas('audit_events', [
            'user_id' => $client->id,
            'action' => 'document_request.reuploaded',
        ]);
    }

    public function test_client_cannot_upload_for_other_client_or_for_locked_statuses(): void
    {
        [$client] = $this->makeApplication();
        [, $otherApplication] = $this->makeApplication();
        $otherRequest = $this->makeDocumentRequest($otherApplication, ['status' => 'pending']);

        $this->actingAs($client)
            ->post(route('user.document-requests.upload', $otherRequest), [
                'document_file' => UploadedFile::fake()->create('ktp.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();

        foreach (['uploaded', 'approved', 'cancelled'] as $status) {
            [, $application] = $this->makeApplication($client);
            $request = $this->makeDocumentRequest($application, ['status' => $status]);

            $this->actingAs($client)
                ->post(route('user.document-requests.upload', $request), [
                    'document_file' => UploadedFile::fake()->create("{$status}.pdf", 10, 'application/pdf'),
                ])
                ->assertForbidden();
        }
    }

    public function test_guest_cannot_upload_requested_document(): void
    {
        [, $application] = $this->makeApplication();
        $documentRequest = $this->makeDocumentRequest($application);

        $this->post(route('user.document-requests.upload', $documentRequest), [
            'document_file' => UploadedFile::fake()->create('ktp.pdf', 10, 'application/pdf'),
        ])->assertRedirect(route('login'));
    }

    public function test_invalid_oversized_and_spoofed_files_are_rejected(): void
    {
        [$client, $application] = $this->makeApplication();

        foreach ([
            'document_file' => UploadedFile::fake()->create('malware.exe', 1, 'application/x-msdownload'),
        ] as $field => $file) {
            $request = $this->makeDocumentRequest($application, ['status' => 'pending']);

            $this->actingAs($client)
                ->from(route('user.dashboard', ['open' => 'documents']))
                ->post(route('user.document-requests.upload', $request), [$field => $file])
                ->assertRedirect(route('user.dashboard', ['open' => 'documents']))
                ->assertSessionHasErrors($field);
        }

        $largeRequest = $this->makeDocumentRequest($application, ['status' => 'pending']);

        $this->actingAs($client)
            ->from(route('user.dashboard', ['open' => 'documents']))
            ->post(route('user.document-requests.upload', $largeRequest), [
                'document_file' => UploadedFile::fake()->create('besar.pdf', 3000, 'application/pdf'),
            ])
            ->assertRedirect(route('user.dashboard', ['open' => 'documents']))
            ->assertSessionHasErrors('document_file');

        $spoofedRequest = $this->makeDocumentRequest($application, ['status' => 'pending']);

        $this->actingAs($client)
            ->from(route('user.dashboard', ['open' => 'documents']))
            ->post(route('user.document-requests.upload', $spoofedRequest), [
                'document_file' => UploadedFile::fake()->create('palsu.pdf', 1, 'text/plain'),
            ])
            ->assertRedirect(route('user.dashboard', ['open' => 'documents']))
            ->assertSessionHasErrors('document_file');
    }

    public function test_staff_can_approve_uploaded_requested_document(): void
    {
        [$client, $application] = $this->makeApplication();
        $request = $this->makeDocumentRequest($application, ['status' => 'uploaded']);
        $document = $this->makeApplicationDocument($application, $client, ['document_request_id' => $request->id]);
        $request->update(['application_document_id' => $document->id]);
        $staff = $this->makeUser('staff', ['approval_status' => 'approved']);

        $this->actingAs($staff)
            ->post(route('admin.documents.approve', $document), [
                'note' => 'Dokumen sesuai.',
            ])
            ->assertRedirect(route('admin.applications.show', $application));

        $this->assertDatabaseHas('application_documents', [
            'id' => $document->id,
            'status' => 'approved',
            'verified_by' => $staff->id,
        ]);

        $this->assertDatabaseHas('document_requests', [
            'id' => $request->id,
            'status' => 'approved',
            'verified_by' => $staff->id,
            'rejection_reason' => null,
        ]);

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $staff->id,
            'action' => 'document_request.approved',
        ]);
    }

    public function test_staff_can_reject_uploaded_requested_document_with_reason(): void
    {
        [$client, $application] = $this->makeApplication();
        $request = $this->makeDocumentRequest($application, ['status' => 'uploaded']);
        $document = $this->makeApplicationDocument($application, $client, ['document_request_id' => $request->id]);
        $request->update(['application_document_id' => $document->id]);
        $staff = $this->makeUser('admin');

        $this->actingAs($staff)
            ->post(route('admin.documents.reject', $document), [
                'rejection_reason' => 'Foto KTP buram.',
                'internal_note' => 'Minta scan ulang.',
            ])
            ->assertRedirect(route('admin.applications.show', $application));

        $this->assertDatabaseHas('application_documents', [
            'id' => $document->id,
            'status' => 'rejected',
            'verified_by' => $staff->id,
            'note' => 'Foto KTP buram.',
        ]);

        $this->assertDatabaseHas('document_requests', [
            'id' => $request->id,
            'status' => 'rejected',
            'rejection_reason' => 'Foto KTP buram.',
            'internal_note' => 'Minta scan ulang.',
            'verified_by' => $staff->id,
        ]);
    }

    public function test_staff_can_cancel_open_document_request(): void
    {
        [, $application] = $this->makeApplication();
        $request = $this->makeDocumentRequest($application, ['status' => 'pending']);
        $staff = $this->makeUser('staff', ['approval_status' => 'approved']);

        $this->actingAs($staff)
            ->post(route('admin.document-requests.cancel', $request), [
                'internal_note' => 'Permintaan diganti dengan dokumen lain.',
            ])
            ->assertRedirect(route('admin.applications.show', $application));

        $this->assertDatabaseHas('document_requests', [
            'id' => $request->id,
            'status' => 'cancelled',
            'internal_note' => 'Permintaan diganti dengan dokumen lain.',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'user_id' => $staff->id,
            'action' => 'document_request.cancelled',
            'object_type' => 'document_request',
        ]);
    }

    public function test_reject_without_reason_and_client_verification_are_rejected(): void
    {
        [$client, $application] = $this->makeApplication();
        $request = $this->makeDocumentRequest($application, ['status' => 'uploaded']);
        $document = $this->makeApplicationDocument($application, $client, ['document_request_id' => $request->id]);
        $request->update(['application_document_id' => $document->id]);

        $this->actingAs($this->makeUser('admin'))
            ->from(route('admin.applications.show', $application))
            ->post(route('admin.documents.reject', $document), [])
            ->assertRedirect(route('admin.applications.show', $application))
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($client)
            ->post(route('admin.documents.approve', $document), [])
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('admin.documents.reject', $document), ['rejection_reason' => 'coba'])
            ->assertForbidden();
    }

    public function test_authorized_document_preview_for_uploaded_requested_document(): void
    {
        [$client, $application] = $this->makeApplication();
        $document = $this->makeApplicationDocument($application, $client);
        Storage::disk('private')->put($document->file_path, 'private requested document');

        $this->get(route('documents.preview', $document))
            ->assertRedirect(route('login'));

        $this->actingAs($client)
            ->get(route('documents.preview', $document))
            ->assertOk();

        $this->actingAs($this->makeUser('user'))
            ->get(route('documents.preview', $document))
            ->assertForbidden();

        $this->actingAs($this->makeUser('staff', ['approval_status' => 'approved']))
            ->get(route('documents.preview', $document))
            ->assertOk();

        $this->actingAs($this->makeUser('notary'))
            ->get(route('documents.preview', $document))
            ->assertOk();
    }

    public function test_public_tracking_only_shows_generic_document_action_message(): void
    {
        [, $application] = $this->makeApplication(attributes: [
            'tracking_code' => 'TRK-2026-ACTION',
            'status' => 'waiting_client',
        ]);

        $this->makeDocumentRequest($application, [
            'document_name' => 'KTP Rahasia',
            'status' => 'pending',
            'client_instruction' => 'Upload KTP sisi depan.',
            'internal_note' => 'Internal jangan tampil.',
            'rejection_reason' => 'Alasan tidak untuk publik.',
        ]);

        $this->get(route('public.tracking.show', $application->tracking_code))
            ->assertOk()
            ->assertSee('Terdapat dokumen yang perlu dilengkapi. Silakan login ke akun Anda.')
            ->assertDontSee('KTP Rahasia')
            ->assertDontSee('Upload KTP sisi depan.')
            ->assertDontSee('Internal jangan tampil.')
            ->assertDontSee('Alasan tidak untuk publik.');

        $response = $this->getJson(route('public.tracking.show', $application->tracking_code).'?json=1')
            ->assertOk()
            ->assertJsonPath('actionRequired', true);

        $payload = json_encode($response->json(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('KTP Rahasia', $payload);
        $this->assertStringNotContainsString('file_path', $payload);
        $this->assertStringNotContainsString('internal_note', $payload);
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

    private function makeDocumentRequest(FileApplication $application, array $attributes = []): DocumentRequest
    {
        return DocumentRequest::create(array_merge([
            'file_application_id' => $application->id,
            'document_name' => 'KTP Pemohon',
            'client_instruction' => 'Mohon upload KTP.',
            'internal_note' => null,
            'status' => 'pending',
            'requested_by' => $this->makeUser('admin')->id,
            'requested_at' => now(),
        ], $attributes));
    }

    private function makeApplicationDocument(FileApplication $application, User $owner, array $attributes = []): ApplicationDocument
    {
        return ApplicationDocument::create(array_merge([
            'file_application_id' => $application->id,
            'document_name' => 'KTP Pemohon',
            'document_type' => 'requested_document',
            'file_path' => 'applications/'.$application->id.'/requested-documents/'.uniqid('document_', true).'.pdf',
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 128,
            'status' => 'uploaded',
            'uploaded_by' => $owner->id,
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

