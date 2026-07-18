<?php

namespace Tests\Feature;

use App\Enums\RepertoriumEntryStatus;
use App\Enums\RepertoriumPeriodStatus;
use App\Models\AuditEvent;
use App\Models\DeedNumbering;
use App\Models\RepertoriumExport;
use App\Models\RepertoriumPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RepertoriumExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_client_and_pending_staff_cannot_generate_pdf(): void
    {
        Storage::fake('private');
        $period = $this->makePeriod('notarial_deed', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $client = $this->makeUser('user');
        $pendingStaff = $this->makeUser('staff', ['approval_status' => 'pending']);

        $this->post(route('admin.repertorium.exports.pdf', $period))->assertRedirect(route('login'));
        $this->actingAs($client)->post(route('admin.repertorium.exports.pdf', $period))->assertForbidden();
        $this->actingAs($pendingStaff)->post(route('admin.repertorium.exports.pdf', $period))->assertForbidden();
    }

    public function test_open_period_exports_as_draft_pdf_with_nihil_marker(): void
    {
        Storage::fake('private');
        $staff = $this->makeUser('staff');
        $period = $this->makePeriod('legalization');

        $this->actingAs($staff)
            ->post(route('admin.repertorium.exports.pdf', $period))
            ->assertRedirect(route('admin.repertorium.show', $period));

        $export = RepertoriumExport::query()->firstOrFail();
        Storage::disk('private')->assertExists($export->file_path);
        $content = Storage::disk('private')->get($export->file_path);

        $this->assertTrue($export->is_draft);
        $this->assertSame('pdf', $export->format);
        $this->assertGreaterThan(0, $export->file_size);
        $this->assertSame(hash('sha256', $content), $export->sha256);
        $this->assertStringContainsString('DRAFT', $content);
        $this->assertStringContainsString('NIHIL', $content);
        $this->assertStringNotContainsString('storage/app/private', $content);
    }

    public function test_notary_can_export_final_locked_period_without_draft_marker(): void
    {
        Storage::fake('private');
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $entry = $this->makeEntry($period, ['party_primary' => 'Penghadap Aman']);

        $before = [$entry->deed_number, $entry->updated_at?->toDateTimeString(), $period->status];

        $this->actingAs($notary)
            ->post(route('admin.repertorium.exports.pdf', $period))
            ->assertRedirect(route('admin.repertorium.show', $period));

        $export = RepertoriumExport::query()->firstOrFail();
        $content = Storage::disk('private')->get($export->file_path);

        $this->assertFalse($export->is_draft);
        $this->assertStringNotContainsString('DRAFT - PERIODE BELUM DIKUNCI', $content);
        $this->assertSame($before, [$entry->fresh()->deed_number, $entry->fresh()->updated_at?->toDateTimeString(), $period->fresh()->status]);
    }

    public function test_excel_export_is_private_and_prevents_formula_injection(): void
    {
        Storage::fake('private');
        $admin = $this->makeUser('admin');
        $period = $this->makePeriod('notarial_deed', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $this->makeEntry($period, ['party_primary' => '=HYPERLINK("http://bad.test")', 'party_names' => ['=SUM(1,1)']]);

        $this->actingAs($admin)
            ->post(route('admin.repertorium.exports.excel', $period))
            ->assertRedirect(route('admin.repertorium.show', $period));

        $export = RepertoriumExport::query()->firstOrFail();
        Storage::disk('private')->assertExists($export->file_path);
        $this->assertSame('excel', $export->format);
        $this->assertStringStartsWith('repertorium/exports/', $export->file_path);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open(Storage::disk('private')->path($export->file_path)));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertStringContainsString('&apos;=SUM(1,1)', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertStringNotContainsString('internal_note', $sheet);
        $this->assertStringNotContainsString('file_path', $sheet);
    }

    public function test_ppat_final_export_is_rejected_until_template_is_approved(): void
    {
        Storage::fake('private');
        config(['repertorium.ppat_template_approved' => false]);
        $admin = $this->makeUser('admin');
        $period = $this->makePeriod('ppat', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $this->makeEntry($period, [
            'deed_number' => 'PPAT-001',
            'party_primary' => 'Pihak Pertama',
            'party_secondary' => 'Pihak Kedua',
            'extra_data' => ['ppat_deed_type' => 'AJB'],
        ]);

        $this->actingAs($admin)
            ->from(route('admin.repertorium.show', $period))
            ->post(route('admin.repertorium.exports.pdf', $period))
            ->assertSessionHasErrors('export');

        $this->actingAs($admin)
            ->post(route('admin.repertorium.exports.pdf', $period), ['draft' => 1])
            ->assertRedirect(route('admin.repertorium.show', $period));

        $this->assertTrue(RepertoriumExport::query()->first()->is_draft);
    }

    public function test_entry_void_is_preserved_in_export_context(): void
    {
        Storage::fake('private');
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $this->makeEntry($period, ['status' => RepertoriumEntryStatus::Void->value, 'void_reason' => 'Batal']);

        $this->actingAs($notary)
            ->post(route('admin.repertorium.exports.pdf', $period))
            ->assertRedirect(route('admin.repertorium.show', $period));

        $content = Storage::disk('private')->get(RepertoriumExport::query()->first()->file_path);

        $this->assertStringContainsString('DIBATALKAN', $content);
    }

    public function test_download_is_authorized_and_verifies_hash(): void
    {
        Storage::fake('private');
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $this->makeEntry($period);

        $this->actingAs($notary)->post(route('admin.repertorium.exports.pdf', $period));
        $export = RepertoriumExport::query()->firstOrFail();

        $this->app['auth']->guard()->logout();
        $this->get(route('admin.repertorium.exports.download', $export))->assertRedirect(route('login'));
        $this->actingAs($this->makeUser('user'))->get(route('admin.repertorium.exports.download', $export))->assertForbidden();
        $this->actingAs($notary)->get(route('admin.repertorium.exports.download', $export))->assertOk();

        Storage::disk('private')->put($export->file_path, 'changed');
        $this->actingAs($notary)->get(route('admin.repertorium.exports.download', $export))->assertNotFound();
    }

    public function test_monthly_and_annual_reports_can_be_exported_without_mutating_periods(): void
    {
        Storage::fake('private');
        $admin = $this->makeUser('admin');
        $period = $this->makePeriod('waarmerking', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $this->makeEntry($period, [
            'deed_number' => 'WM-001',
            'letter_date' => '2026-07-01',
            'registered_date' => '2026-07-02',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.repertorium.reports.index', ['year' => 2026, 'month' => 7]))
            ->assertOk()
            ->assertSee('Rekap Bulanan')
            ->assertSee('Waarmerking');

        $this->actingAs($admin)
            ->post(route('admin.repertorium.reports.monthly.excel'), ['year' => 2026, 'month' => 7])
            ->assertRedirect();
        $this->actingAs($admin)
            ->post(route('admin.repertorium.reports.annual.pdf'), ['year' => 2026, 'month' => 7])
            ->assertRedirect();

        $this->assertSame(2, RepertoriumExport::query()->count());
        $this->assertSame(RepertoriumPeriodStatus::Locked->value, $period->fresh()->status);
    }

    public function test_export_actions_are_audited(): void
    {
        Storage::fake('private');
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $this->makeEntry($period);

        $this->actingAs($notary)->get(route('admin.repertorium.periods.preview', $period))->assertOk();
        $this->actingAs($notary)->post(route('admin.repertorium.exports.pdf', $period))->assertRedirect();
        $this->actingAs($notary)->get(route('admin.repertorium.exports.download', RepertoriumExport::query()->first()))->assertOk();

        $actions = AuditEvent::query()->pluck('action')->all();
        $this->assertContains('repertorium.previewed', $actions);
        $this->assertContains('repertorium.export_pdf_generated', $actions);
        $this->assertContains('repertorium.export_downloaded', $actions);
    }

    public function test_legacy_records_and_null_service_codes_are_not_changed_by_exports(): void
    {
        Storage::fake('private');
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed', ['status' => RepertoriumPeriodStatus::Locked->value]);
        $this->makeEntry($period);
        DeedNumbering::query()->create([
            'category' => 'notary',
            'deed_number' => 'LEGACY-001',
            'deed_title' => 'Legacy',
            'deed_date' => '2026-01-01',
            'party_primary' => 'Legacy',
            'normalized_parties' => 'legacy',
        ]);

        $legacyBefore = DeedNumbering::query()->whereNull('repertorium_period_id')->count();

        $this->actingAs($notary)->post(route('admin.repertorium.exports.pdf', $period))->assertRedirect();

        $this->assertSame($legacyBefore, DeedNumbering::query()->whereNull('repertorium_period_id')->count());
    }

    private function makePeriod(string $type, array $overrides = []): RepertoriumPeriod
    {
        return RepertoriumPeriod::query()->create(array_replace([
            'type' => $type,
            'year' => 2026,
            'month' => 7,
            'status' => RepertoriumPeriodStatus::Open->value,
            'opened_at' => now(),
            'opened_by' => $this->makeUser('notary')->id,
        ], $overrides));
    }

    private function makeEntry(RepertoriumPeriod $period, array $overrides = []): DeedNumbering
    {
        return DeedNumbering::query()->create(array_replace([
            'repertorium_period_id' => $period->id,
            'type' => $period->type,
            'category' => $period->type === 'bill_protest' ? 'protest' : ($period->type === 'notarial_deed' ? 'notary' : $period->type),
            'sequence_number' => 1,
            'serial_number' => 1,
            'monthly_number' => '001',
            'deed_number' => '001/7/2026',
            'deed_title' => 'Akta Test',
            'document_title' => 'Akta Test',
            'deed_date' => '2026-07-10',
            'entry_date' => '2026-07-10',
            'party_primary' => 'Pihak Pertama',
            'party_secondary' => 'Pihak Kedua',
            'party_names' => ['Pihak Pertama', 'Pihak Kedua'],
            'normalized_parties' => 'pihak pertama | pihak kedua',
            'remarks' => 'Catatan aman',
            'status' => RepertoriumEntryStatus::Active->value,
            'extra_data' => [],
            'metadata' => [],
        ], $overrides));
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        return User::query()->create(array_replace([
            'name' => ucfirst($role).' Demo',
            'email' => uniqid($role, true).'@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
            'status' => 'active',
            'approval_status' => $role === 'staff' ? 'approved' : null,
            'approved_at' => $role === 'staff' ? now() : null,
        ], $overrides));
    }
}
