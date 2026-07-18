<?php

namespace App\Console\Commands;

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
            'duplicates' => $duplicates,
            'periods' => DB::table('repertorium_periods')->selectRaw('type, status, count(*) as total')->groupBy('type', 'status')->get(),
        ];

        $path = 'private/system/status-reports/repertorium-audit-'.now()->format('Ymd-His').'.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->table(['Kategori', 'Jumlah'], $byCategory->map(fn ($row) => [$row->category ?? '-', $row->total])->all());
        $this->line("Belum terkait periode: {$withoutPeriod}");
        $this->line('Duplikasi nomor/tahun: '.$duplicates->count());
        $this->info('Laporan: storage/app/'.$path);

        return self::SUCCESS;
    }
}
