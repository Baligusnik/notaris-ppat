<?php

namespace Tests\Feature;

use App\Enums\RepertoriumEntryStatus;
use App\Enums\RepertoriumPeriodStatus;
use App\Models\ApplicationParty;
use App\Models\AuditEvent;
use App\Models\DeedNumbering;
use App\Models\FileApplication;
use App\Models\OfficeService;
use App\Models\RepertoriumPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RepertoriumFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notary_can_create_unique_monthly_periods_per_type(): void
    {
        $notary = $this->makeUser('notary');

        $this->actingAs($notary)
            ->post(route('notaris.repertorium.periods.store'), [
                'type' => 'notarial_deed',
                'year' => 2026,
                'month' => 7,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('repertorium_periods', [
            'type' => 'notarial_deed',
            'year' => 2026,
            'month' => 7,
            'status' => RepertoriumPeriodStatus::Open->value,
        ]);

        $this->actingAs($notary)
            ->from(route('admin.repertorium.index'))
            ->post(route('notaris.repertorium.periods.store'), [
                'type' => 'notarial_deed',
                'year' => 2026,
                'month' => 7,
            ])
            ->assertSessionHasErrors('period');

        $this->actingAs($notary)
            ->post(route('notaris.repertorium.periods.store'), [
                'type' => 'legalization',
                'year' => 2026,
                'month' => 7,
            ])
            ->assertRedirect();

        $this->assertSame(2, RepertoriumPeriod::count());
    }

    public function test_access_matrix_for_repertorium_routes(): void
    {
        $period = $this->makePeriod('notarial_deed');

        $this->get(route('admin.repertorium.index'))->assertRedirect(route('login'));

        $client = $this->makeUser('user');
        $pendingStaff = $this->makeUser('staff', ['approval_status' => 'pending']);
        $staff = $this->makeUser('staff');
        $admin = $this->makeUser('admin');
        $notary = $this->makeUser('notary');

        $this->actingAs($client)->get(route('admin.repertorium.index'))->assertForbidden();
        $this->actingAs($pendingStaff)->get(route('admin.repertorium.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.repertorium.show', $period))->assertOk();
        $this->actingAs($admin)->get(route('admin.repertorium.show', $period))->assertOk();
        $this->actingAs($notary)->get(route('notaris.repertorium.index'))->assertOk();

        $this->actingAs($staff)
            ->post(route('notaris.repertorium.periods.lock', $period))
            ->assertForbidden();
    }

    public function test_entry_numbering_is_per_period_and_type_without_count_plus_one_reuse(): void
    {
        $staff = $this->makeUser('staff');
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed');

        $first = $this->createEntry($period, $staff);
        $second = $this->createEntry($period, $staff, ['deed_number' => '002/7/2026']);

        $otherPeriod = $this->makePeriod('notarial_deed', ['month' => 8]);
        $otherType = $this->makePeriod('legalization');
        $third = $this->createEntry($otherPeriod, $staff);
        $fourth = $this->createEntry($otherType, $staff, ['deed_number' => 'LEG-001']);

        $this->assertSame(1, $first->sequence_number);
        $this->assertSame(2, $second->sequence_number);
        $this->assertSame(1, $third->sequence_number);
        $this->assertSame(1, $fourth->sequence_number);

        $this->actingAs($notary)
            ->delete(route('admin.repertorium.entries.destroy', $first), ['reason' => 'Salah input'])
            ->assertRedirect(route('admin.repertorium.show', $period));

        $afterVoid = $this->createEntry($period, $staff, ['deed_number' => '003/7/2026']);
        $this->assertSame(3, $afterVoid->sequence_number);
        $this->assertSame(RepertoriumEntryStatus::Void->value, $first->fresh()->status);
    }

    public function test_duplicate_manual_numbers_are_rejected(): void
    {
        $staff = $this->makeUser('staff');
        $period = $this->makePeriod('notarial_deed');
        $this->createEntry($period, $staff, [
            'sequence_number' => 9,
            'monthly_number' => '9',
            'deed_number' => '009/7/2026',
        ]);

        $this->actingAs($staff)
            ->from(route('admin.repertorium.show', $period))
            ->post(route('admin.repertorium.entries.store', $period), $this->entryPayload([
                'sequence_number' => 9,
                'monthly_number' => '10',
                'deed_number' => '010/7/2026',
            ]))
            ->assertSessionHasErrors('sequence_number');

        $this->actingAs($staff)
            ->from(route('admin.repertorium.show', $period))
            ->post(route('admin.repertorium.entries.store', $period), $this->entryPayload([
                'sequence_number' => 10,
                'monthly_number' => '9',
                'deed_number' => '011/7/2026',
            ]))
            ->assertSessionHasErrors('monthly_number');
    }

    public function test_locked_period_rejects_new_entries_and_updates_until_notary_unlocks(): void
    {
        $staff = $this->makeUser('staff');
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed');
        $entry = $this->createEntry($period, $staff);

        $this->actingAs($notary)
            ->post(route('notaris.repertorium.periods.lock', $period), ['reason' => 'Tutup bulan'])
            ->assertRedirect(route('admin.repertorium.show', $period));

        $this->actingAs($staff)
            ->post(route('admin.repertorium.entries.store', $period), $this->entryPayload(['deed_number' => '004/7/2026']))
            ->assertForbidden();

        $this->actingAs($staff)
            ->patch(route('admin.repertorium.entries.update', $entry), $this->entryPayload(['deed_number' => '099/7/2026']))
            ->assertForbidden();

        $this->actingAs($notary)
            ->post(route('notaris.repertorium.periods.unlock', $period), ['reason' => 'Ada koreksi'])
            ->assertRedirect(route('admin.repertorium.show', $period));

        $this->actingAs($staff)
            ->patch(route('admin.repertorium.entries.update', $entry), $this->entryPayload(['deed_number' => '099/7/2026']))
            ->assertRedirect(route('admin.repertorium.show', $period));

        $this->assertSame('099/7/2026', $entry->fresh()->deed_number);
    }

    public function test_empty_period_is_nihil_until_an_entry_exists(): void
    {
        $period = $this->makePeriod('waarmerking');

        $this->assertTrue($period->isNihil());

        $this->createEntry($period, $this->makeUser('staff'), [
            'deed_number' => 'WM-001',
            'document_title' => 'Waarmerking Perjanjian',
            'party_primary' => 'Penandatangan Demo',
            'letter_date' => '2026-07-01',
            'registered_date' => '2026-07-02',
        ]);

        $this->assertFalse($period->fresh()->isNihil());
    }

    public function test_entry_snapshots_application_data_without_following_later_changes(): void
    {
        $staff = $this->makeUser('staff');
        $period = $this->makePeriod('ppat');
        $application = $this->makeApplication();
        ApplicationParty::query()->create([
            'file_application_id' => $application->id,
            'party_role' => 'pihak_pertama',
            'party_type' => 'perorangan',
            'name' => 'Nama Pihak Awal',
        ]);

        $entry = $this->createEntry($period, $staff, [
            'application_id' => $application->id,
            'deed_number' => 'PPAT-001',
            'document_title' => 'AJB Snapshot',
            'party_names' => [],
            'object_summary' => 'SHM 123 di Kota Demo',
            'ppat_deed_type' => 'AJB',
        ]);

        $application->applicationParties()->first()->update(['name' => 'Nama Pihak Berubah']);

        $this->assertSame(['Nama Pihak Awal'], $entry->fresh()->party_names);
        $this->assertSame('TRK-SNAP-001', $entry->fresh()->metadata['tracking_code']);
    }

    public function test_repertorium_actions_are_recorded_in_audit_trail_without_sensitive_metadata(): void
    {
        $notary = $this->makeUser('notary');
        $period = $this->makePeriod('notarial_deed');

        $this->actingAs($notary)
            ->post(route('admin.repertorium.entries.store', $period), $this->entryPayload([
                'deed_number' => 'AUD-001',
                'metadata' => ['password' => 'secret', 'file_path' => 'private/doc.pdf'],
            ]))
            ->assertRedirect(route('admin.repertorium.show', $period));

        $this->actingAs($notary)
            ->post(route('notaris.repertorium.periods.lock', $period), ['reason' => 'Audit lock'])
            ->assertRedirect(route('admin.repertorium.show', $period));

        $actions = AuditEvent::query()->pluck('action')->all();
        $this->assertContains('repertorium.entry_created', $actions);
        $this->assertContains('repertorium.number_assigned', $actions);
        $this->assertContains('repertorium.period_locked', $actions);

        $metadata = AuditEvent::query()->where('action', 'repertorium.entry_created')->first()->metadata;
        $this->assertArrayNotHasKey('password', $metadata);
        $this->assertArrayNotHasKey('file_path', $metadata);
    }

    public function test_read_only_audit_command_reports_legacy_repertorium_data(): void
    {
        Storage::fake('local');
        DeedNumbering::query()->create([
            'category' => 'notary',
            'type' => 'notarial_deed',
            'deed_number' => 'LEG-001',
            'deed_title' => 'Legacy Akta',
            'deed_date' => '2026-07-01',
            'entry_date' => '2026-07-01',
            'party_primary' => 'Pihak Legacy',
            'normalized_parties' => 'pihak legacy',
        ]);

        $this->artisan('noms:audit-repertorium-data')->assertSuccessful();

        $this->assertSame(1, DeedNumbering::count());
    }

    private function createEntry(RepertoriumPeriod $period, User $user, array $overrides = []): DeedNumbering
    {
        $before = DeedNumbering::query()->count();

        $this->actingAs($user)
            ->post(route('admin.repertorium.entries.store', $period), $this->entryPayload($overrides))
            ->assertRedirect();

        $this->assertSame($before + 1, DeedNumbering::query()->count());

        return DeedNumbering::query()->latest('id')->first();
    }

    private function entryPayload(array $overrides = []): array
    {
        return array_replace([
            'entry_date' => '2026-07-10',
            'document_title' => 'Akta Demo',
            'party_names' => ['Pihak Pertama', 'Pihak Kedua'],
            'party_primary' => 'Pihak Pertama',
            'party_secondary' => 'Pihak Kedua',
            'remarks' => 'Catatan aman',
        ], $overrides);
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

    private function makeApplication(): FileApplication
    {
        $client = $this->makeUser('user');
        $service = OfficeService::query()->create([
            'name' => 'Jual Beli Tanah',
            'category' => 'ppat',
            'is_active' => true,
        ]);

        return FileApplication::query()->create([
            'user_id' => $client->id,
            'office_service_id' => $service->id,
            'service_code' => 'jual_beli_tanah',
            'file_number' => 'BRK-SNAP-001',
            'tracking_code' => 'TRK-SNAP-001',
            'applicant_name' => 'Klien Snapshot',
            'applicant_phone' => '081234567890',
            'status' => 'completed',
            'current_step' => 10,
            'transaction_data' => ['land_address' => 'Jalan Demo'],
            'submitted_at' => now(),
        ]);
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        $attributes = array_replace([
            'name' => ucfirst($role).' Demo',
            'email' => uniqid($role, true).'@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
            'status' => 'active',
            'approval_status' => $role === 'staff' ? 'approved' : null,
            'approved_at' => $role === 'staff' ? now() : null,
        ], $overrides);

        return User::query()->create($attributes);
    }
}
