<?php

namespace App\Services;

use App\Enums\RepertoriumEntryStatus;
use App\Enums\RepertoriumPeriodStatus;
use App\Enums\RepertoriumType;
use App\Models\DeedNumbering;
use App\Models\RepertoriumPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RepertoriumNumberingService
{
    public function createEntry(RepertoriumPeriod $period, array $data, int $actorId): DeedNumbering
    {
        return DB::transaction(function () use ($period, $data, $actorId): DeedNumbering {
            /** @var RepertoriumPeriod $lockedPeriod */
            $lockedPeriod = RepertoriumPeriod::query()
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPeriod->status !== RepertoriumPeriodStatus::Open->value) {
                throw ValidationException::withMessages([
                    'period' => 'Periode repertorium sudah terkunci dan tidak dapat ditambah.',
                ]);
            }

            $sequence = $data['sequence_number'] ?? $this->nextSequenceNumber($lockedPeriod);
            $monthlyNumber = $data['monthly_number'] ?? $this->nextMonthlyNumber($lockedPeriod);
            $deedNumber = $data['deed_number'] ?? $this->formatDeedNumber($lockedPeriod, $sequence);

            $this->assertUniqueNumbers($lockedPeriod, $sequence, $monthlyNumber, $deedNumber, $data['entry_date'] ?? null);

            $partyNames = collect($data['party_names'] ?? [])
                ->filter()
                ->map(fn ($value) => trim((string) $value))
                ->values()
                ->all();

            $entry = DeedNumbering::query()->create([
                'repertorium_period_id' => $lockedPeriod->id,
                'type' => $lockedPeriod->type,
                'category' => RepertoriumType::legacyCategory($lockedPeriod->type),
                'sequence_number' => $sequence,
                'serial_number' => $sequence,
                'monthly_number' => (string) $monthlyNumber,
                'deed_number' => (string) $deedNumber,
                'deed_title' => $data['document_title'] ?? $data['deed_title'] ?? RepertoriumType::label($lockedPeriod->type),
                'document_title' => $data['document_title'] ?? $data['deed_title'] ?? null,
                'deed_date' => $data['entry_date'],
                'entry_date' => $data['entry_date'],
                'application_id' => $data['application_id'] ?? null,
                'party_primary' => $partyNames[0] ?? ($data['party_primary'] ?? '-'),
                'party_secondary' => $partyNames[1] ?? ($data['party_secondary'] ?? null),
                'party_names' => $partyNames,
                'normalized_parties' => $this->normalizeParties($partyNames),
                'letter_date' => $data['letter_date'] ?? null,
                'registered_date' => $data['registered_date'] ?? null,
                'instrument_date' => $data['instrument_date'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'object_summary' => $data['object_summary'] ?? null,
                'transaction_summary' => $data['transaction_summary'] ?? null,
                'note' => $data['remarks'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'extra_data' => $data['extra_data'] ?? [],
                'metadata' => $data['metadata'] ?? [],
                'created_by' => $actorId,
                'status' => RepertoriumEntryStatus::Active->value,
            ]);

            return $entry;
        });
    }

    public function nextSequenceNumber(RepertoriumPeriod $period): int
    {
        $max = DeedNumbering::query()
            ->where('repertorium_period_id', $period->id)
            ->max('sequence_number');

        return ((int) $max) + 1;
    }

    public function nextMonthlyNumber(RepertoriumPeriod $period): int
    {
        $max = DeedNumbering::query()
            ->where('repertorium_period_id', $period->id)
            ->whereNotNull('monthly_number')
            ->pluck('monthly_number')
            ->filter(fn ($value) => ctype_digit((string) $value))
            ->map(fn ($value) => (int) $value)
            ->max();

        return ((int) $max) + 1;
    }

    public function assertUniqueNumbers(RepertoriumPeriod $period, int $sequence, ?string $monthlyNumber, ?string $deedNumber, ?string $entryDate, ?int $ignoreId = null): void
    {
        $base = DeedNumbering::query()
            ->where('repertorium_period_id', $period->id)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId));

        if ((clone $base)->where('sequence_number', $sequence)->exists()) {
            throw ValidationException::withMessages(['sequence_number' => 'Nomor urut sudah dipakai pada periode ini.']);
        }

        if (filled($monthlyNumber) && (clone $base)->where('monthly_number', $monthlyNumber)->exists()) {
            throw ValidationException::withMessages(['monthly_number' => 'Nomor bulanan sudah dipakai pada periode ini.']);
        }

        if (filled($deedNumber)) {
            $date = $entryDate ? \Carbon\Carbon::parse($entryDate) : null;
            $duplicate = DeedNumbering::query()
                ->where('type', $period->type)
                ->where('deed_number', $deedNumber)
                ->when($date, fn ($query) => $query->whereYear('entry_date', $date->year))
                ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['deed_number' => 'Nomor akta/register sudah dipakai pada jenis dan tahun yang sama.']);
            }
        }
    }

    private function formatDeedNumber(RepertoriumPeriod $period, int $sequence): string
    {
        return str_pad((string) $sequence, 3, '0', STR_PAD_LEFT).'/'.$period->month.'/'.$period->year;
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
