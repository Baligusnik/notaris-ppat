<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CalculateUatResults extends Command
{
    protected $signature = 'noms:calculate-uat-results {path : CSV result file path}';

    protected $description = 'Calculate UAT percentage from the NOMS CSV result template.';

    public function handle(): int
    {
        $path = base_path((string) $this->argument('path'));

        if (! File::exists($path)) {
            $path = (string) $this->argument('path');
        }

        if (! File::exists($path)) {
            $this->error('File CSV UAT tidak ditemukan.');

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error('File CSV UAT tidak bisa dibaca.');

            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        $records = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (! $header || count(array_filter($row, fn ($value) => $value !== null && $value !== '')) === 0) {
                continue;
            }

            $records[] = array_combine($header, array_pad($row, count($header), '')) ?: [];
        }

        fclose($handle);

        $scored = collect($records)
            ->map(function (array $record) {
                $score = (int) ($record['score_1_5'] ?? 0);
                $record['score_1_5'] = $score >= 1 && $score <= 5 ? $score : null;

                return $record;
            })
            ->filter(fn (array $record) => $record['score_1_5'] !== null);

        if ($scored->isEmpty()) {
            $this->warn('Belum ada nilai UAT yang bisa dihitung.');

            return self::SUCCESS;
        }

        $total = (int) $scored->sum('score_1_5');
        $max = $scored->count() * 5;
        $percent = round(($total / $max) * 100, 2);
        $failures = $scored->filter(fn (array $record) => strtolower((string) ($record['result'] ?? '')) === 'fail')->count();
        $comments = $scored->filter(fn (array $record) => trim((string) ($record['comment'] ?? '')) !== '')->count();

        $this->table(['Metric', 'Value'], [
            ['Responses', $scored->count()],
            ['Unique testers', $scored->pluck('tester_name')->filter()->unique()->count()],
            ['Score', "{$total} / {$max}"],
            ['Percentage', $percent.'%'],
            ['Fail results', $failures],
            ['Rows with comments', $comments],
        ]);

        $this->line('Interpretasi: >= 80% layak RC dengan catatan, >= 90% layak kandidat production setelah blokir ditutup.');

        return self::SUCCESS;
    }
}
