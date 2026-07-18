<?php

namespace Tests\Feature;

use App\Services\Repertorium\ExcelRenderer;
use App\Services\Repertorium\PdfRenderer;
use Tests\TestCase;
use ZipArchive;

class InternalRendererSecurityTest extends TestCase
{
    public function test_pdf_renderer_handles_extreme_text_without_corruption(): void
    {
        $pdf = app(PdfRenderer::class)->render($this->document([
            ['metric' => 'Unicode Indonesia', 'value' => 'Akta Hibah atas tanah di Kelurahan Paal Dua', 'status' => 'ready', 'note' => 'Tanda kutip "aman", backslash \\, kurung (aman), baris baru'."\n".'dirapikan.'],
            ['metric' => str_repeat('Nama pihak sangat panjang ', 20), 'value' => str_repeat('Objek transaksi panjang ', 30), 'status' => 'ready', 'note' => 'Entry void dan NIHIL tetap aman.'],
        ]));

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertStringNotContainsString('..\\', $pdf);
        $this->assertStringNotContainsString('../', $pdf);
    }

    public function test_xlsx_renderer_escapes_xml_and_formula_like_values(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive tidak tersedia.');
        }

        $xlsx = app(ExcelRenderer::class)->render($this->document(collect(range(1, 150))
            ->map(fn ($index) => [
                'metric' => $index === 1 ? '=HYPERLINK("http://bad")' : "Indikator {$index}",
                'value' => $index === 2 ? '+SUM(1,2)' : "Nilai & <{$index}>",
                'status' => $index === 3 ? '@cmd' : 'ready',
                'note' => $index === 4 ? '-10 + formula' : 'Catatan "aman" unicode akta.',
            ])
            ->all()));

        $path = tempnam(sys_get_temp_dir(), 'noms-renderer-');
        file_put_contents($path, $xlsx);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($path);

        $this->assertIsString($sheet);
        $this->assertStringContainsString('&amp;', $sheet);
        $this->assertStringNotContainsString('<2>', $sheet);
        $this->assertStringContainsString('&apos;=HYPERLINK', $sheet);
        $this->assertStringContainsString('&apos;+SUM', $sheet);
        $this->assertStringContainsString('&apos;@cmd', $sheet);
        $this->assertStringContainsString('&apos;-10', $sheet);
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @return array<string, mixed>
     */
    private function document(array $rows): array
    {
        return [
            'title' => 'Laporan Uji Renderer',
            'office' => config('office'),
            'type' => 'renderer-test',
            'type_label' => 'Renderer',
            'year' => 2026,
            'month' => 7,
            'month_label' => 'Juli 2026',
            'period_status' => 'test',
            'is_draft' => false,
            'is_nihil' => false,
            'entry_count' => count($rows),
            'columns' => [
                ['key' => 'metric', 'label' => 'Indikator'],
                ['key' => 'value', 'label' => 'Nilai'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'note', 'label' => 'Catatan'],
            ],
            'rows' => $rows,
            'orientation' => 'portrait',
            'template_version' => 'renderer-test-v1',
            'generated_at' => '18 Juli 2026 10:00',
            'actor_name' => 'Tester',
            'validation_report' => [],
        ];
    }
}
