<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\FileApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentAccessSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');
    }

    public function test_guest_cannot_preview_document(): void
    {
        $document = $this->makeDocument();

        $this->get(route('documents.preview', $document))
            ->assertRedirect(route('login'));
    }

    public function test_client_can_preview_own_document(): void
    {
        [$owner, $document] = $this->makeDocumentWithOwner();
        Storage::disk('private')->put($document->file_path, 'private document');

        $this->actingAs($owner)
            ->get(route('documents.preview', $document))
            ->assertOk()
            ->assertHeader('x-content-type-options', 'nosniff');
    }

    public function test_client_cannot_preview_another_clients_document(): void
    {
        [, $document] = $this->makeDocumentWithOwner();
        $otherClient = $this->makeUser('user');
        Storage::disk('private')->put($document->file_path, 'private document');

        $this->actingAs($otherClient)
            ->get(route('documents.preview', $document))
            ->assertForbidden();
    }

    public function test_active_staff_can_preview_document(): void
    {
        $document = $this->makeDocument();
        $staff = $this->makeUser('staff', ['approval_status' => 'approved']);
        Storage::disk('private')->put($document->file_path, 'private document');

        $this->actingAs($staff)
            ->get(route('documents.preview', $document))
            ->assertOk();
    }

    public function test_unapproved_staff_cannot_preview_document(): void
    {
        $document = $this->makeDocument();
        $staff = $this->makeUser('staff', ['approval_status' => 'pending']);
        Storage::disk('private')->put($document->file_path, 'private document');

        $this->actingAs($staff)
            ->get(route('documents.preview', $document))
            ->assertForbidden();
    }

    public function test_notary_can_preview_document(): void
    {
        $document = $this->makeDocument();
        $notary = $this->makeUser('notary');
        Storage::disk('private')->put($document->file_path, 'private document');

        $this->actingAs($notary)
            ->get(route('documents.preview', $document))
            ->assertOk();
    }

    public function test_missing_document_record_returns_404_for_authenticated_user(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->get(route('documents.preview', 999999))
            ->assertNotFound();
    }

    public function test_missing_physical_file_returns_404(): void
    {
        $document = $this->makeDocument();

        $this->actingAs($this->makeUser('admin'))
            ->get(route('documents.preview', $document))
            ->assertNotFound();
    }

    public function test_path_traversal_document_path_is_not_served(): void
    {
        $document = $this->makeDocument(['file_path' => '../secret.pdf']);

        $this->actingAs($this->makeUser('admin'))
            ->get(route('documents.preview', $document))
            ->assertNotFound();
    }

    public function test_legacy_public_document_is_served_only_through_authorized_route(): void
    {
        $document = $this->makeDocument(['file_path' => 'applications/legacy/ktp.pdf']);
        Storage::disk('public')->put($document->file_path, 'legacy public document');

        $this->actingAs($this->makeUser('admin'))
            ->get(route('documents.download', $document))
            ->assertOk();
    }

    public function test_new_application_upload_stores_document_on_private_disk(): void
    {
        $client = $this->makeUser('user');

        $this->actingAs($client)
            ->post(route('user.applications.store'), [
                'service_code' => 'legalisasi',
                'applicant_name' => 'Klien Test',
                'agreement' => '1',
                'documents' => [
                    UploadedFile::fake()->create('ktp.pdf', 24, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('user.dashboard'));

        $document = ApplicationDocument::firstOrFail();

        $this->assertStringStartsWith('applications/'.$document->file_application_id.'/documents/', $document->file_path);
        Storage::disk('private')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);
    }

    public function test_disallowed_upload_extension_is_rejected(): void
    {
        $client = $this->makeUser('user');

        $this->actingAs($client)
            ->from(route('user.dashboard'))
            ->post(route('user.applications.store'), [
                'service_code' => 'legalisasi',
                'applicant_name' => 'Klien Test',
                'agreement' => '1',
                'documents' => [
                    UploadedFile::fake()->create('malware.exe', 1, 'application/x-msdownload'),
                ],
            ])
            ->assertRedirect(route('user.dashboard'))
            ->assertSessionHasErrors('documents.0');
    }

    public function test_oversized_upload_is_rejected(): void
    {
        $client = $this->makeUser('user');

        $this->actingAs($client)
            ->from(route('user.dashboard'))
            ->post(route('user.applications.store'), [
                'service_code' => 'legalisasi',
                'applicant_name' => 'Klien Test',
                'agreement' => '1',
                'documents' => [
                    UploadedFile::fake()->create('besar.pdf', 3000, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('user.dashboard'))
            ->assertSessionHasErrors('documents.0');
    }

    public function test_application_detail_view_uses_authorized_document_route(): void
    {
        $document = $this->makeDocument();
        Storage::disk('private')->put($document->file_path, 'private document');

        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.applications.show', $document->file_application_id))
            ->assertOk()
            ->assertSee(route('documents.preview', $document), false)
            ->assertDontSee('/storage/'.$document->file_path, false);
    }

    /**
     * @return array{0:User,1:ApplicationDocument}
     */
    private function makeDocumentWithOwner(array $documentAttributes = []): array
    {
        $owner = $this->makeUser('user');

        return [$owner, $this->makeDocument($documentAttributes, $owner)];
    }

    private function makeDocument(array $documentAttributes = [], ?User $owner = null): ApplicationDocument
    {
        $owner ??= $this->makeUser('user');

        $application = FileApplication::create([
            'user_id' => $owner->id,
            'file_number' => 'BRK-2026-'.str_pad((string) FileApplication::query()->count() + 1, 3, '0', STR_PAD_LEFT),
            'tracking_code' => 'TRK-2026-'.str_pad((string) FileApplication::query()->count() + 1, 8, '0', STR_PAD_LEFT),
            'applicant_name' => $owner->name,
            'status' => 'submitted',
        ]);

        return ApplicationDocument::create(array_merge([
            'file_application_id' => $application->id,
            'document_name' => 'KTP Pemohon',
            'document_type' => 'identity',
            'file_path' => 'applications/'.$application->id.'/documents/'.uniqid('document_', true).'.pdf',
            'original_name' => 'ktp.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 128,
            'status' => 'uploaded',
            'uploaded_by' => $owner->id,
        ], $documentAttributes));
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
