<?php

namespace Tests\Feature;

use App\Models\ApplicationDocument;
use App\Models\FileApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentMigrationCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('private');
    }

    public function test_default_command_is_dry_run_and_does_not_copy_or_delete_documents(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'legacy content');

        $this->artisan('noms:migrate-documents-to-private')
            ->expectsOutputToContain('Mode: dry-run')
            ->assertExitCode(0);

        Storage::disk('public')->assertExists($document->file_path);
        Storage::disk('private')->assertMissing($document->file_path);
        $this->assertDatabaseHas('application_documents', [
            'id' => $document->id,
            'file_path' => $document->file_path,
        ]);
        $this->assertLatestReportHas('dry-run', 'public_only', 1);
    }

    public function test_copy_mode_copies_public_file_to_private_without_deleting_public_file(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'legacy content');

        $this->artisan('noms:migrate-documents-to-private --copy')
            ->expectsOutputToContain('Mode: copy')
            ->assertExitCode(0);

        Storage::disk('public')->assertExists($document->file_path);
        Storage::disk('private')->assertExists($document->file_path);
        $this->assertSame('legacy content', Storage::disk('private')->get($document->file_path));
        $this->assertLatestReportHas('copy', 'copied', 1);
    }

    public function test_copy_mode_is_idempotent_for_identical_private_file(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'legacy content');
        Storage::disk('private')->put($document->file_path, 'legacy content');

        $this->artisan('noms:migrate-documents-to-private --copy')
            ->assertExitCode(0);

        $this->assertSame('legacy content', Storage::disk('private')->get($document->file_path));
        $this->assertLatestReportHas('copy', 'available_both_identical', 1);
        $this->assertLatestReportHas('copy', 'copied', 0);
    }

    public function test_private_file_with_different_content_is_not_overwritten(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'public content');
        Storage::disk('private')->put($document->file_path, 'private different content');

        $this->artisan('noms:migrate-documents-to-private --copy')
            ->assertExitCode(0);

        $this->assertSame('private different content', Storage::disk('private')->get($document->file_path));
        $this->assertLatestReportHas('copy', 'available_both_different', 1);
    }

    public function test_verify_mode_verifies_identical_files_and_does_not_delete_public_file(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'same content');
        Storage::disk('private')->put($document->file_path, 'same content');

        $this->artisan('noms:migrate-documents-to-private --verify')
            ->assertExitCode(0);

        Storage::disk('public')->assertExists($document->file_path);
        Storage::disk('private')->assertExists($document->file_path);
        $this->assertLatestReportHas('verify', 'verified', 1);
        $this->assertLatestReportHas('verify', 'ready_for_cleanup', 1);
    }

    public function test_missing_file_on_both_disks_is_reported(): void
    {
        $this->makeDocument();

        $this->artisan('noms:migrate-documents-to-private')
            ->assertExitCode(0);

        $this->assertLatestReportHas('dry-run', 'missing_both', 1);
    }

    public function test_path_traversal_is_rejected(): void
    {
        $this->makeDocument(['file_path' => '../secret.pdf']);

        $this->artisan('noms:migrate-documents-to-private')
            ->assertExitCode(0);

        $this->assertLatestReportHas('dry-run', 'unsafe_path', 1);
    }

    public function test_cleanup_without_force_is_rejected(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'same content');
        Storage::disk('private')->put($document->file_path, 'same content');

        $this->artisan('noms:migrate-documents-to-private --cleanup-public')
            ->expectsOutputToContain('Cleanup public ditolak')
            ->assertExitCode(1);

        Storage::disk('public')->assertExists($document->file_path);
        Storage::disk('private')->assertExists($document->file_path);
    }

    public function test_cleanup_with_force_deletes_only_verified_public_copy(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'same content');
        Storage::disk('private')->put($document->file_path, 'same content');

        $this->artisan('noms:migrate-documents-to-private --cleanup-public --force')
            ->assertExitCode(0);

        Storage::disk('public')->assertMissing($document->file_path);
        Storage::disk('private')->assertExists($document->file_path);
        $this->assertLatestReportHas('cleanup', 'cleanup_deleted', 1);
    }

    public function test_invalid_chunk_is_rejected(): void
    {
        $this->artisan('noms:migrate-documents-to-private --chunk=1')
            ->expectsOutputToContain('Nilai --chunk harus berupa angka 10 sampai 1000.')
            ->assertExitCode(1);
    }

    public function test_multiple_operational_modes_are_rejected(): void
    {
        $this->artisan('noms:migrate-documents-to-private --copy --verify')
            ->expectsOutputToContain('Pilih satu mode saja')
            ->assertExitCode(1);
    }

    public function test_one_bad_document_does_not_stop_other_documents_from_copying(): void
    {
        $badDocument = $this->makeDocument(['file_path' => '../bad.pdf']);
        $goodDocument = $this->makeDocument();
        Storage::disk('public')->put($goodDocument->file_path, 'good content');

        $this->artisan('noms:migrate-documents-to-private --copy')
            ->assertExitCode(0);

        Storage::disk('private')->assertExists($goodDocument->file_path);
        $this->assertLatestReportHas('copy', 'unsafe_path', 1);
        $this->assertLatestReportHas('copy', 'copied', 1);
    }

    public function test_command_does_not_create_new_web_document_access_for_guest(): void
    {
        $document = $this->makeDocument();
        Storage::disk('public')->put($document->file_path, 'legacy content');

        $this->artisan('noms:migrate-documents-to-private --copy')
            ->assertExitCode(0);

        $this->get(route('documents.preview', $document))
            ->assertRedirect(route('login'));
    }

    private function makeDocument(array $attributes = []): ApplicationDocument
    {
        $user = User::factory()->create([
            'role' => 'user',
            'status' => 'active',
        ]);

        $application = FileApplication::create([
            'user_id' => $user->id,
            'file_number' => 'BRK-2026-'.str_pad((string) FileApplication::query()->count() + 1, 3, '0', STR_PAD_LEFT),
            'tracking_code' => 'TRK-2026-'.str_pad((string) FileApplication::query()->count() + 1, 8, '0', STR_PAD_LEFT),
            'applicant_name' => $user->name,
            'status' => 'submitted',
        ]);

        return ApplicationDocument::create(array_merge([
            'file_application_id' => $application->id,
            'document_name' => 'Dokumen Legacy',
            'document_type' => 'legacy',
            'file_path' => 'applications/'.$application->id.'/documents/legacy.pdf',
            'original_name' => 'legacy.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 12,
            'status' => 'uploaded',
            'uploaded_by' => $user->id,
        ], $attributes));
    }

    private function latestReport(string $mode): array
    {
        $reports = collect(Storage::disk('private')->allFiles('system/migration-reports'))
            ->filter(fn (string $path) => str_contains($path, 'document-migration-'.$mode.'-'))
            ->sort()
            ->values();

        $this->assertNotEmpty($reports, 'Laporan migrasi tidak ditemukan.');

        return json_decode(Storage::disk('private')->get($reports->last()), true, flags: JSON_THROW_ON_ERROR);
    }

    private function assertLatestReportHas(string $mode, string $key, int $value): void
    {
        $report = $this->latestReport($mode);

        $this->assertSame($value, $report['summary'][$key] ?? null);
    }
}
