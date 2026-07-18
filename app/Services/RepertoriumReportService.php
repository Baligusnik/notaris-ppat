<?php

namespace App\Services;

use App\Enums\RepertoriumEntryStatus;
use App\Enums\RepertoriumType;
use App\Models\RepertoriumPeriod;
use Carbon\Carbon;

class RepertoriumReportService
{
    /**
     * @return array<string, mixed>
     */
    public function monthly(int $year, int $month, ?string $type = null): array
    {
        $types = $type ? [RepertoriumType::normalize($type) => RepertoriumType::label($type)] : RepertoriumType::options();
        $periods = RepertoriumPeriod::query()
            ->withCount([
                'entries',
                'entries as active_entries_count' => fn ($query) => $query->where('status', RepertoriumEntryStatus::Active->value),
                'entries as void_entries_count' => fn ($query) => $query->where('status', RepertoriumEntryStatus::Void->value),
            ])
            ->with(['lockedBy:id,name'])
            ->where('year', $year)
            ->where('month', $month)
            ->when($type, fn ($query) => $query->where('type', RepertoriumType::normalize($type)))
            ->get()
            ->keyBy('type');

        $rows = collect($types)->filter(fn ($label, $code) => filled($code))->map(function ($label, $code) use ($periods) {
            $period = $periods->get($code);
            $lastNumber = $period?->entries()->max('sequence_number');

            return [
                'type' => $code,
                'type_label' => $label,
                'entry_count' => (int) ($period->entries_count ?? 0),
                'active_count' => (int) ($period->active_entries_count ?? 0),
                'void_count' => (int) ($period->void_entries_count ?? 0),
                'nihil' => (! $period || (int) ($period->active_entries_count ?? 0) === 0) ? 'Ya' : 'Tidak',
                'period_status' => $period->status ?? 'not_created',
                'last_number' => $lastNumber ?: '-',
                'locked_at' => $period?->locked_at?->format('d/m/Y H:i') ?? '-',
                'locked_by' => $period?->lockedBy?->name ?? '-',
            ];
        })->values()->all();

        return [
            'title' => 'Rekap Bulanan Repertorium',
            'report_kind' => 'monthly',
            'year' => $year,
            'month' => $month,
            'month_label' => Carbon::create($year, $month, 1)->translatedFormat('F'),
            'type' => $type ? RepertoriumType::normalize($type) : 'all',
            'type_label' => $type ? RepertoriumType::label($type) : 'Semua Jenis',
            'period_status' => 'summary',
            'is_draft' => false,
            'is_nihil' => false,
            'entry_count' => collect($rows)->sum('entry_count'),
            'columns' => $this->monthlyColumns(),
            'rows' => $rows,
            'validation_report' => [],
            'orientation' => 'landscape',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function annual(int $year, ?string $type = null): array
    {
        $periods = RepertoriumPeriod::query()
            ->withCount([
                'entries',
                'entries as active_entries_count' => fn ($query) => $query->where('status', RepertoriumEntryStatus::Active->value),
                'entries as void_entries_count' => fn ($query) => $query->where('status', RepertoriumEntryStatus::Void->value),
            ])
            ->where('year', $year)
            ->when($type, fn ($query) => $query->where('type', RepertoriumType::normalize($type)))
            ->get();

        $rows = collect(range(1, 12))->map(function (int $month) use ($periods, $year, $type) {
            $monthPeriods = $periods->where('month', $month);

            return [
                'month' => Carbon::create($year, $month, 1)->translatedFormat('F'),
                'period_count' => $monthPeriods->count(),
                'entry_count' => $monthPeriods->sum('entries_count'),
                'active_count' => $monthPeriods->sum('active_entries_count'),
                'void_count' => $monthPeriods->sum('void_entries_count'),
                'nihil_count' => $monthPeriods->filter(fn ($period) => (int) $period->active_entries_count === 0)->count(),
                'open_count' => $monthPeriods->where('status', 'open')->count(),
                'locked_count' => $monthPeriods->where('status', 'locked')->count(),
            ];
        })->values()->all();

        return [
            'title' => 'Rekap Tahunan Repertorium',
            'report_kind' => 'annual',
            'year' => $year,
            'month' => null,
            'month_label' => 'Tahunan',
            'type' => $type ? RepertoriumType::normalize($type) : 'all',
            'type_label' => $type ? RepertoriumType::label($type) : 'Semua Jenis',
            'period_status' => 'summary',
            'is_draft' => false,
            'is_nihil' => false,
            'entry_count' => collect($rows)->sum('entry_count'),
            'columns' => $this->annualColumns(),
            'rows' => $rows,
            'validation_report' => [],
            'orientation' => 'landscape',
        ];
    }

    private function monthlyColumns(): array
    {
        return [
            ['key' => 'type_label', 'label' => 'Jenis Repertorium'],
            ['key' => 'entry_count', 'label' => 'Jumlah Entry'],
            ['key' => 'active_count', 'label' => 'Aktif'],
            ['key' => 'void_count', 'label' => 'Void'],
            ['key' => 'nihil', 'label' => 'NIHIL'],
            ['key' => 'period_status', 'label' => 'Status Periode'],
            ['key' => 'last_number', 'label' => 'Nomor Terakhir'],
            ['key' => 'locked_at', 'label' => 'Tanggal Lock'],
            ['key' => 'locked_by', 'label' => 'Actor Lock'],
        ];
    }

    private function annualColumns(): array
    {
        return [
            ['key' => 'month', 'label' => 'Bulan'],
            ['key' => 'period_count', 'label' => 'Jumlah Periode'],
            ['key' => 'entry_count', 'label' => 'Total Entry'],
            ['key' => 'active_count', 'label' => 'Aktif'],
            ['key' => 'void_count', 'label' => 'Void'],
            ['key' => 'nihil_count', 'label' => 'Periode NIHIL'],
            ['key' => 'open_count', 'label' => 'Belum Dikunci'],
            ['key' => 'locked_count', 'label' => 'Locked'],
        ];
    }
}
