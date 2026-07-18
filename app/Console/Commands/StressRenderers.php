<?php

namespace App\Console\Commands;

use App\Services\Repertorium\ExcelRenderer;
use App\Services\Repertorium\PdfRenderer;
use Illuminate\Console\Command;
use ZipArchive;

class StressRenderers extends Command
{
    protected $signature = 'noms:stress-renderers {--pdf=0,1,100,500 : Comma separated PDF row counts} {--xlsx=0,1,100,1000 : Comma separated XLSX row counts}';

    protected $description = 'Render repertorium PDF/XLSX fixtures and report size/time limits.';

    public function handle(PdfRenderer $pdfRenderer, ExcelRenderer $excelRenderer): int
    {
        $rows = [];

        foreach ($this->counts((string) $this->option('pdf')) as $count) {
            $rows[] = $this->measure('PDF', $count, fn () => $pdfRenderer->render($this->document($count)));
        }

        foreach ($this->counts((string) $this->option('xlsx')) as $count) {
            $rows[] = $this->measure('XLSX', $count, fn () => $excelRenderer->render($this->document($count)));
        }

        $this->table(['Format', 'Rows', 'Status', 'Bytes', 'Duration ms', 'Memory MB'], $rows);
        $this->line('Recommended RC limits: PDF <= '.config('noms.pdf_export_max_entries').' rows, XLSX <= '.config('noms.xlsx_export_max_entries').' rows.');

        return collect($rows)->contains(fn ($row) => $row['Status'] !== 'PASS') ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array<int, int>
     */
    private function counts(string $value): array
    {
        return collect(explode(',', $value))
            ->map(fn ($count) => max(0, (int) trim($count)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array{Format: string, Rows: int, Status: string, Bytes: int, Duration ms: int, Memory MB: float}
     */
    private function measure(string $format, int $count, callable $callback): array
    {
        $start = microtime(true);
        $before = memory_get_usage(true);
        $status = 'PASS';
        $bytes = 0;

        try {
            $content = (string) $callback();
            $bytes = strlen($content);

            if ($format === 'PDF' && ! str_starts_with($content, '%PDF-')) {
                $status = 'FAIL';
            }

            if ($format === 'XLSX' && ! $this->looksLikeZip($content)) {
                $status = 'FAIL';
            }
        } catch (\Throwable $exception) {
            $status = 'FAIL: '.$exception->getMessage();
        }

        $duration = (int) round((microtime(true) - $start) * 1000);
        $memory = round(max(0, memory_get_peak_usage(true) - $before) / 1024 / 1024, 2);

        return [
            'Format' => $format,
            'Rows' => $count,
            'Status' => $status,
            'Bytes' => $bytes,
            'Duration ms' => $duration,
            'Memory MB' => $memory,
        ];
    }

    private function looksLikeZip(string $content): bool
    {
        if (! str_starts_with($content, "PK\x03\x04")) {
            return false;
        }

        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $path = tempnam(sys_get_temp_dir(), 'noms-xlsx-check-');
        file_put_contents($path, $content);
        $zip = new ZipArchive();
        $ok = $zip->open($path) === true && $zip->locateName('xl/workbook.xml') !== false;
        $zip->close();
        @unlink($path);

        return $ok;
    }

    /**
     * @return array<string, mixed>
     */
    private function document(int $rows): array
    {
        $columns = [
            ['key' => 'number', 'label' => 'No. Urut'],
            ['key' => 'date', 'label' => 'Tanggal'],
            ['key' => 'deed_number', 'label' => 'Nomor Akta'],
            ['key' => 'deed_title', 'label' => 'Jenis Akta'],
            ['key' => 'parties', 'label' => 'Para Pihak'],
            ['key' => 'object', 'label' => 'Objek'],
            ['key' => 'note', 'label' => 'Keterangan'],
        ];

        return [
            'office' => [
                'name' => 'Kantor Notaris/PPAT Demo',
                'notary_name' => 'Notaris Surya Demo',
                'address' => 'Jl. Demo No. 1',
                'phone' => '08123456789',
                'email' => 'notaris.demo@example.com',
                'jurisdiction' => 'Kota Demo',
            ],
            'title' => 'Fixture Repertorium',
            'type_label' => 'Umum',
            'month_label' => 'Juli',
            'year' => '2026',
            'period_status' => 'draft',
            'generated_at' => now()->toDateTimeString(),
            'actor_name' => 'RC Stress Test',
            'template_version' => 'fixture-rc1',
            'is_draft' => true,
            'is_nihil' => $rows === 0,
            'nihil_text' => 'NIHIL - tidak ada entry pada periode fixture.',
            'validation_report' => [],
            'columns' => $columns,
            'rows' => collect(range(1, max(1, $rows)))
                ->take($rows)
                ->map(fn ($number) => [
                    'number' => (string) $number,
                    'date' => '2026-07-'.str_pad((string) (($number % 28) + 1), 2, '0', STR_PAD_LEFT),
                    'deed_number' => 'AKTA-'.$number,
                    'deed_title' => 'Akta Fixture '.$number,
                    'parties' => 'Pihak Pertama Demo dan Pihak Kedua Demo '.$number,
                    'object' => 'Objek transaksi fixture dengan deskripsi cukup panjang '.$number,
                    'note' => 'Catatan administratif fixture '.$number,
                ])
                ->values()
                ->all(),
            'entry_count' => $rows,
        ];
    }
}
