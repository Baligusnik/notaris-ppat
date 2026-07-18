<?php

namespace App\Console\Commands;

use App\Enums\RepertoriumType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AuditRepertoriumData extends Command
{
    protected $signature = 'noms:audit-repertorium-data';

    protected $description = 'Audit read-only data deed_numberings lama dan periode repertorium.';

    public function handle(): int
    {
        $byCategory = DB::table('deed_numberings')
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->orderBy('category')
            ->get();

        $withoutPeriod = DB::table('deed_numberings')->whereNull('repertorium_period_id')->count();
        $legacyCandidates = DB::table('deed_numberings')
            ->select('id', 'category', 'type', 'deed_number', 'deed_title', 'deed_date', 'entry_date', 'party_primary', 'party_secondary', 'monthly_number')
            ->whereNull('repertorium_period_id')
            ->orderBy('deed_date')
            ->get()
            ->map(function ($row) {
                $date = $row->entry_date ?: $row->deed_date;
                $type = RepertoriumType::normalize($row->type ?: $row->category);
                $missing = collect(RepertoriumType::requiredFields($type))
                    ->reject(fn ($field) => $field === 'deed_number')
                    ->filter(function ($field) use ($row): bool {
                        return match ($field) {
                            'entry_date' => blank($row->entry_date ?: $row->deed_date),
                            'document_title' => blank($row->deed_title),
                            'party_names', 'signer_name', 'party_primary' => blank($row->party_primary),
                            'party_secondary' => blank($row->party_secondary),
                            'letter_date', 'registered_date', 'protested_to', 'protester', 'instrument_date', 'due_date', 'ppat_deed_type' => true,
                            default => false,
                        };
                    })
                    ->values()
                    ->all();

                return [
                    'id' => $row->id,
                    'legacy_category' => $row->category,
                    'candidate_type' => $type,
                    'candidate_year' => $date ? substr((string) $date, 0, 4) : null,
                    'candidate_month' => $date ? (int) substr((string) $date, 5, 2) : null,
                    'missing_required_fields' => $missing,
                    'migration_readiness' => $type && $date && $missing === [] ? 'ready' : 'needs_review',
                ];
            });
        $duplicates = DB::table('deed_numberings')
            ->select('category', 'deed_number', 'deed_date')
            ->whereNotNull('deed_number')
            ->get()
            ->groupBy(fn ($row) => implode('|', [
                $row->category ?? '-',
                $row->deed_number ?? '-',
                $row->deed_date ? substr((string) $row->deed_date, 0, 4) : '-',
            ]))
            ->filter(fn ($rows) => $rows->count() > 1)
            ->map(fn ($rows) => [
                'category' => $rows->first()->category,
                'deed_number' => $rows->first()->deed_number,
                'deed_year' => $rows->first()->deed_date ? substr((string) $rows->first()->deed_date, 0, 4) : null,
                'total' => $rows->count(),
            ])
            ->values();

        $report = [
            'generated_at' => now()->toIso8601String(),
            'total' => DB::table('deed_numberings')->count(),
            'without_period' => $withoutPeriod,
            'by_category' => $byCategory,
            'legacy_candidates' => $legacyCandidates,
            'duplicates' => $duplicates,
            'periods' => DB::table('repertorium_periods')->selectRaw('type, status, count(*) as total')->groupBy('type', 'status')->get(),
        ];

        $path = 'private/system/status-reports/repertorium-audit-'.now()->format('Ymd-His').'.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->table(['Kategori', 'Jumlah'], $byCategory->map(fn ($row) => [$row->category ?? '-', $row->total])->all());
        $this->line("Belum terkait periode: {$withoutPeriod}");
        $this->line('Duplikasi nomor/tahun: '.$duplicates->count());
        $this->line('Kandidat legacy siap migrasi: '.$legacyCandidates->where('migration_readiness', 'ready')->count());
        $this->line('Kandidat legacy perlu review: '.$legacyCandidates->where('migration_readiness', 'needs_review')->count());
        $this->info('Laporan: storage/app/'.$path);

        return self::SUCCESS;
    }
}
