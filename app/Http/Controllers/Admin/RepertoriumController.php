<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RepertoriumEntryStatus;
use App\Enums\RepertoriumType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Repertorium\StoreRepertoriumEntryRequest;
use App\Http\Requests\Repertorium\UpdateRepertoriumEntryRequest;
use App\Http\Requests\Repertorium\VoidRepertoriumEntryRequest;
use App\Models\DeedNumbering;
use App\Models\FileApplication;
use App\Models\RepertoriumPeriod;
use App\Services\AuditTrailService;
use App\Services\RepertoriumNumberingService;
use App\Services\RepertoriumExportService;
use App\Services\RepertoriumSnapshotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RepertoriumController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RepertoriumPeriod::class);

        $periods = RepertoriumPeriod::query()
            ->withCount('entries')
            ->with(['openedBy:id,name', 'lockedBy:id,name'])
            ->when($request->filled('type'), fn ($query) => $query->where('type', RepertoriumType::normalize($request->string('type')->toString())))
            ->when($request->filled('year'), fn ($query) => $query->where('year', (int) $request->input('year')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderBy('type')
            ->paginate(15)
            ->withQueryString();

        return view('admin.repertorium.index', [
            'periods' => $periods,
            'types' => RepertoriumType::options(),
            'selectedType' => $request->input('type'),
            'selectedYear' => $request->input('year'),
            'selectedStatus' => $request->input('status'),
        ]);
    }

    public function archive(Request $request): View
    {
        $request->merge(['status' => $request->input('status', 'locked')]);

        return $this->index($request);
    }

    public function show(RepertoriumPeriod $period, RepertoriumExportService $exports): View
    {
        Gate::authorize('view', $period);

        $period->load(['openedBy:id,name', 'lockedBy:id,name']);

        $entries = $period->entries()
            ->with(['createdBy:id,name', 'updatedBy:id,name', 'application:id,file_number,tracking_code,service_code'])
            ->orderBy('sequence_number')
            ->paginate(20);

        $applications = FileApplication::query()
            ->select('id', 'file_number', 'tracking_code', 'service_code', 'applicant_name')
            ->latest()
            ->limit(50)
            ->get();

        return view('admin.repertorium.show', [
            'period' => $period,
            'entries' => $entries,
            'exports' => $period->exports()->with('generatedBy:id,name')->latest('generated_at')->limit(10)->get(),
            'applications' => $applications,
            'type' => RepertoriumType::normalize($period->type),
            'typeLabel' => RepertoriumType::label($period->type),
            'requiredFields' => RepertoriumType::requiredFields($period->type),
            'exportPreview' => $exports->periodDocument($period, request()->user()),
        ]);
    }

    public function storeEntry(
        StoreRepertoriumEntryRequest $request,
        RepertoriumPeriod $period,
        RepertoriumNumberingService $numbering,
        RepertoriumSnapshotService $snapshot,
        AuditTrailService $auditTrail,
    ): RedirectResponse {
        Gate::authorize('create', [DeedNumbering::class, $period]);

        $data = $this->entryPayload($request->validated(), $snapshot);
        $entry = $numbering->createEntry($period, $data, $request->user()->id);

        $auditTrail->record($request, 'repertorium.entry_created', 'success', 'deed_numbering', (string) $entry->id, [
            'period_id' => $period->id,
            'type' => $period->type,
            'year' => $period->year,
            'month' => $period->month,
            'sequence_number' => $entry->sequence_number,
            'deed_number' => $entry->deed_number,
            'application_id' => $entry->application_id,
        ]);
        $auditTrail->record($request, 'repertorium.number_assigned', 'success', 'deed_numbering', (string) $entry->id, [
            'period_id' => $period->id,
            'type' => $period->type,
            'sequence_number' => $entry->sequence_number,
            'monthly_number' => $entry->monthly_number,
            'deed_number' => $entry->deed_number,
        ]);

        return redirect()
            ->route('admin.repertorium.show', $period)
            ->with('admin_message', 'Entry repertorium berhasil disimpan.');
    }

    public function update(
        UpdateRepertoriumEntryRequest $request,
        DeedNumbering $entry,
        RepertoriumNumberingService $numbering,
        RepertoriumSnapshotService $snapshot,
        AuditTrailService $auditTrail,
    ): RedirectResponse {
        $entry->loadMissing('period');
        Gate::authorize('update', $entry);

        $period = $entry->period;
        $data = $this->entryPayload($request->validated(), $snapshot);
        $sequence = (int) ($data['sequence_number'] ?? $entry->sequence_number);
        $monthlyNumber = (string) ($data['monthly_number'] ?? $entry->monthly_number);
        $deedNumber = (string) ($data['deed_number'] ?? $entry->deed_number);
        $entryDate = (string) ($data['entry_date'] ?? $entry->entry_date?->toDateString() ?? $entry->deed_date?->toDateString());

        $numbering->assertUniqueNumbers($period, $sequence, $monthlyNumber, $deedNumber, $entryDate, $entry->id);

        $old = Arr::only($entry->toArray(), ['sequence_number', 'monthly_number', 'deed_number']);
        $partyNames = collect($data['party_names'] ?? [])
            ->filter()
            ->map(fn ($value) => trim((string) $value))
            ->values()
            ->all();

        $entry->update([
            'sequence_number' => $sequence,
            'serial_number' => $sequence,
            'monthly_number' => $monthlyNumber,
            'deed_number' => $deedNumber,
            'deed_title' => $data['document_title'] ?? $entry->deed_title,
            'document_title' => $data['document_title'] ?? $entry->document_title,
            'deed_date' => $entryDate,
            'entry_date' => $entryDate,
            'application_id' => $data['application_id'] ?? $entry->application_id,
            'party_primary' => $partyNames[0] ?? ($data['party_primary'] ?? $entry->party_primary),
            'party_secondary' => $partyNames[1] ?? ($data['party_secondary'] ?? $entry->party_secondary),
            'party_names' => $partyNames ?: $entry->party_names,
            'normalized_parties' => $this->normalizeParties($partyNames ?: ($entry->party_names ?? [])),
            'letter_date' => $data['letter_date'] ?? $entry->letter_date,
            'registered_date' => $data['registered_date'] ?? $entry->registered_date,
            'instrument_date' => $data['instrument_date'] ?? $entry->instrument_date,
            'due_date' => $data['due_date'] ?? $entry->due_date,
            'object_summary' => $data['object_summary'] ?? $entry->object_summary,
            'transaction_summary' => $data['transaction_summary'] ?? $entry->transaction_summary,
            'note' => $data['remarks'] ?? $entry->note,
            'remarks' => $data['remarks'] ?? $entry->remarks,
            'extra_data' => $data['extra_data'] ?? $entry->extra_data,
            'metadata' => array_replace($entry->metadata ?? [], $data['metadata'] ?? []),
            'updated_by' => $request->user()->id,
        ]);

        $auditTrail->record($request, 'repertorium.entry_updated', 'success', 'deed_numbering', (string) $entry->id, [
            'period_id' => $period->id,
            'type' => $period->type,
            'old' => $old,
            'new' => Arr::only($entry->fresh()->toArray(), ['sequence_number', 'monthly_number', 'deed_number']),
        ]);

        if ($old['sequence_number'] !== $sequence || $old['monthly_number'] !== $monthlyNumber || $old['deed_number'] !== $deedNumber) {
            $auditTrail->record($request, 'repertorium.number_changed', 'success', 'deed_numbering', (string) $entry->id, [
                'period_id' => $period->id,
                'old' => $old,
                'new' => ['sequence_number' => $sequence, 'monthly_number' => $monthlyNumber, 'deed_number' => $deedNumber],
            ]);
        }

        return redirect()
            ->route('admin.repertorium.show', $period)
            ->with('admin_message', 'Entry repertorium berhasil diperbarui.');
    }

    public function destroy(
        VoidRepertoriumEntryRequest $request,
        DeedNumbering $entry,
        AuditTrailService $auditTrail,
    ): RedirectResponse {
        $entry->loadMissing('period');
        Gate::authorize('delete', $entry);

        $entry->update([
            'status' => RepertoriumEntryStatus::Void->value,
            'void_reason' => $request->validated('reason'),
            'voided_at' => now(),
            'voided_by' => $request->user()->id,
        ]);

        $auditTrail->record($request, 'repertorium.entry_deleted', 'success', 'deed_numbering', (string) $entry->id, [
            'period_id' => $entry->repertorium_period_id,
            'type' => $entry->type,
            'sequence_number' => $entry->sequence_number,
            'deed_number' => $entry->deed_number,
            'void_reason' => $request->validated('reason'),
        ]);

        return redirect()
            ->route('admin.repertorium.show', $entry->period)
            ->with('admin_message', 'Entry repertorium dibatalkan tanpa menghapus nomor.');
    }

    private function entryPayload(array $validated, RepertoriumSnapshotService $snapshot): array
    {
        $application = null;

        if (! empty($validated['application_id'])) {
            $application = FileApplication::query()->find($validated['application_id']);
        }

        $snapshotData = $snapshot->fromApplication($application);
        $partyNames = collect($validated['party_names'] ?? [])
            ->filter()
            ->map(fn ($value) => trim((string) $value))
            ->values()
            ->all();

        if ($partyNames === [] && ! empty($snapshotData['party_names'])) {
            $partyNames = $snapshotData['party_names'];
        }

        return array_replace($validated, [
            'party_names' => $partyNames,
            'transaction_summary' => $validated['transaction_summary'] ?? $snapshotData['transaction_summary'] ?? null,
            'metadata' => $snapshot->compactMetadata(array_replace($snapshotData, $validated['metadata'] ?? [])),
        ]);
    }

    private function normalizeParties(array $partyNames): string
    {
        return collect($partyNames)
            ->map(fn ($line) => trim(preg_replace('/\s+/', ' ', mb_strtolower((string) $line))))
            ->filter()
            ->sort()
            ->implode(' | ');
    }
}
