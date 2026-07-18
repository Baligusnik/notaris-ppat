<?php

namespace App\Services\Repertorium;

class PdfRenderer
{
    /**
     * @param array<string, mixed> $document
     */
    public function render(array $document): string
    {
        $orientation = $document['orientation'] ?? 'landscape';
        [$width, $height] = $orientation === 'portrait' ? [595, 842] : [842, 595];
        $pages = $this->paginate($document, $orientation === 'portrait' ? 86 : 126, $orientation === 'portrait' ? 54 : 34);
        $objects = [];
        $pageIds = [];
        $fontId = 0;

        foreach ($pages as $pageNumber => $lines) {
            $content = $this->contentStream($lines, $width, $height, $pageNumber + 1, count($pages), (bool) ($document['is_draft'] ?? false));
            $contentId = count($objects) + 1;
            $objects[$contentId] = "<< /Length ".strlen($content)." >>\nstream\n{$content}\nendstream";

            $pageId = count($objects) + 1;
            $pageIds[] = $pageId;
            $objects[$pageId] = "<< /Type /Page /Parent 0 0 R /MediaBox [0 0 {$width} {$height}] /Resources << /Font << /F1 0 0 R >> >> /Contents {$contentId} 0 R >>";
        }

        $fontId = count($objects) + 1;
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $pagesId = count($objects) + 1;
        $kids = collect($pageIds)->map(fn ($id) => "{$id} 0 R")->implode(' ');
        $objects[$pagesId] = "<< /Type /Pages /Kids [{$kids}] /Count ".count($pageIds).' >>';
        $catalogId = count($objects) + 1;
        $objects[$catalogId] = "<< /Type /Catalog /Pages {$pagesId} 0 R >>";

        foreach ($pageIds as $pageId) {
            $objects[$pageId] = str_replace(['/Parent 0 0 R', '/F1 0 0 R'], ["/Parent {$pagesId} 0 R", "/F1 {$fontId} 0 R"], $objects[$pageId]);
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root {$catalogId} 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    /**
     * @param array<string, mixed> $document
     * @return array<int, array<int, string>>
     */
    private function paginate(array $document, int $lineWidth, int $linesPerPage): array
    {
        $lines = [];
        $lines[] = $document['office']['name'] ?? 'Kantor Notaris/PPAT';
        $lines[] = 'Notaris/PPAT: '.($document['office']['notary_name'] ?? '-');
        $lines[] = trim(($document['office']['address'] ?? '-').' | '.($document['office']['phone'] ?? '-').' | '.($document['office']['email'] ?? '-'));
        $lines[] = str_repeat('=', min($lineWidth, 120));
        $lines[] = (string) ($document['title'] ?? 'Repertorium');
        $lines[] = 'Jenis: '.($document['type_label'] ?? '-').' | Periode: '.($document['month_label'] ?? '-').' '.($document['year'] ?? '-').' | Status: '.strtoupper((string) ($document['period_status'] ?? '-'));
        $lines[] = 'Export: '.($document['generated_at'] ?? '-').' | Pembuat: '.($document['actor_name'] ?? '-').' | Template: '.($document['template_version'] ?? '-');

        if ($document['is_draft'] ?? false) {
            $lines[] = 'DRAFT - PERIODE BELUM DIKUNCI / TEMPLATE BELUM FINAL';
        }

        foreach ($document['validation_report'] ?? [] as $check) {
            if (($check['status'] ?? '') !== 'ready') {
                $lines[] = strtoupper((string) $check['status']).': '.$check['check'].' - '.$check['message'];
            }
        }

        $lines[] = str_repeat('-', min($lineWidth, 120));

        if ($document['is_nihil'] ?? false) {
            $lines[] = (string) ($document['nihil_text'] ?? 'NIHIL');
        } else {
            $headers = collect($document['columns'] ?? [])->pluck('label')->implode(' | ');
            $lines[] = $this->wrap($headers, $lineWidth)[0] ?? '';
            $lines[] = str_repeat('-', min($lineWidth, 120));

            foreach ($document['rows'] ?? [] as $row) {
                $line = collect($document['columns'] ?? [])
                    ->map(fn ($column) => $this->clean((string) ($row[$column['key']] ?? '-')))
                    ->implode(' | ');

                array_push($lines, ...$this->wrap($line, $lineWidth));
            }
        }

        $lines[] = str_repeat('-', min($lineWidth, 120));
        $lines[] = 'Jumlah entry: '.($document['entry_count'] ?? 0);

        return array_chunk($lines, $linesPerPage);
    }

    /**
     * @param array<int, string> $lines
     */
    private function contentStream(array $lines, int $width, int $height, int $page, int $total, bool $draft): string
    {
        $stream = '';

        if ($draft) {
            $stream .= "q 0.88 g BT /F1 44 Tf 145 300 Td (DRAFT) Tj ET Q\n";
        }

        $stream .= "BT /F1 9 Tf 32 ".($height - 38)." Td 0 -13 TD\n";

        foreach ($lines as $line) {
            $stream .= '('.$this->escape($line).") Tj T*\n";
        }

        $stream .= "ET\nBT /F1 8 Tf ".($width - 110).' 22 Td (Halaman '.$page.' / '.$total.") Tj ET\n";

        return $stream;
    }

    /**
     * @return array<int, string>
     */
    private function wrap(string $text, int $width): array
    {
        return explode("\n", wordwrap($this->clean($text), $width, "\n", true));
    }

    private function clean(string $value): string
    {
        $value = preg_replace('/\s+/', ' ', strip_tags($value)) ?? '';

        return trim(str_replace(['../', '..\\'], '', $value));
    }

    private function escape(string $value): string
    {
        $value = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $this->clean($value)) ?: $value;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }
}
