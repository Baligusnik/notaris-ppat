<?php

namespace App\Services\Repertorium;

use RuntimeException;
use ZipArchive;

class ExcelRenderer
{
    /**
     * @param array<string, mixed> $document
     */
    public function render(array $document): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZipArchive tidak tersedia untuk membuat file Excel.');
        }

        $path = tempnam(sys_get_temp_dir(), 'noms-xlsx-');
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat workbook sementara.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRels());
        $zip->addFromString('docProps/app.xml', $this->appXml());
        $zip->addFromString('docProps/core.xml', $this->coreXml($document));
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($this->dataRows($document), true));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->sheetXml($this->metadataRows($document), false));
        $zip->close();

        $content = file_get_contents($path);
        @unlink($path);

        if ($content === false || $content === '') {
            throw new RuntimeException('Workbook Excel kosong.');
        }

        return $content;
    }

    /**
     * @param array<string, mixed> $document
     * @return array<int, array<int, string>>
     */
    private function dataRows(array $document): array
    {
        $rows = [
            [$document['title'] ?? 'Repertorium'],
            ['Jenis', $document['type_label'] ?? '-'],
            ['Periode', trim(($document['month_label'] ?? '-').' '.($document['year'] ?? '-'))],
            ['Status', strtoupper((string) ($document['period_status'] ?? '-'))],
            ['Template', $document['template_version'] ?? '-'],
            ['Mode', ($document['is_draft'] ?? false) ? 'DRAFT - PERIODE BELUM DIKUNCI' : 'FINAL'],
            [],
        ];

        if ($document['is_nihil'] ?? false) {
            $rows[] = ['NIHIL'];
            $rows[] = [$document['nihil_text'] ?? 'NIHIL'];

            return $rows;
        }

        $rows[] = collect($document['columns'] ?? [])->pluck('label')->values()->all();

        foreach ($document['rows'] ?? [] as $row) {
            $rows[] = collect($document['columns'] ?? [])
                ->map(fn ($column) => (string) ($row[$column['key']] ?? '-'))
                ->values()
                ->all();
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $document
     * @return array<int, array<int, string>>
     */
    private function metadataRows(array $document): array
    {
        $rows = [
            ['Nama Kantor', $document['office']['name'] ?? '-'],
            ['Nama Notaris/PPAT', $document['office']['notary_name'] ?? '-'],
            ['Alamat', $document['office']['address'] ?? '-'],
            ['Telepon', $document['office']['phone'] ?? '-'],
            ['Email', $document['office']['email'] ?? '-'],
            ['Wilayah Kerja', $document['office']['jurisdiction'] ?? '-'],
            ['Tanggal Export', $document['generated_at'] ?? '-'],
            ['Pembuat', $document['actor_name'] ?? '-'],
            ['Jumlah Entry', (string) ($document['entry_count'] ?? 0)],
            ['NIHIL', ($document['is_nihil'] ?? false) ? 'Ya' : 'Tidak'],
        ];

        foreach ($document['validation_report'] ?? [] as $check) {
            $rows[] = ['Validasi: '.$check['check'], strtoupper((string) $check['status']).' - '.$check['message']];
        }

        return $rows;
    }

    /**
     * @param array<int, array<int, mixed>> $rows
     */
    private function sheetXml(array $rows, bool $withFilter): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="8" topLeftCell="A9" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        $xml .= '<cols>';

        for ($i = 1; $i <= 14; $i++) {
            $xml .= '<col min="'.$i.'" max="'.$i.'" width="'.($i === 1 ? 18 : 24).'" customWidth="1"/>';
        }

        $xml .= '</cols><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $xml .= '<row r="'.$excelRow.'">';

            foreach (array_values($row) as $colIndex => $value) {
                $cell = $this->cellName($colIndex + 1, $excelRow);
                $style = $excelRow === 1 || $excelRow === 8 ? 2 : 1;
                $xml .= '<c r="'.$cell.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$this->escape($this->safeCell((string) $value)).'</t></is></c>';
            }

            $xml .= '</row>';
        }

        $xml .= '</sheetData>';

        if ($withFilter && count($rows) > 8) {
            $lastCol = $this->cellName(max(1, count($rows[7] ?? [])), count($rows));
            $xml .= '<autoFilter ref="A8:'.$lastCol.'"/>';
        }

        return $xml.'</worksheet>';
    }

    private function safeCell(string $value): string
    {
        $value = trim(str_replace(["\r", "\n"], ' ', strip_tags($value)));

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function cellName(int $column, int $row): string
    {
        $name = '';

        while ($column > 0) {
            $column--;
            $name = chr(65 + ($column % 26)).$name;
            $column = intdiv($column, 26);
        }

        return $name.$row;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/><Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/></Types>';
    }

    private function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/></Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/><sheet name="Info Periode" sheetId="2" r:id="rId2"/></sheets></workbook>';
    }

    private function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEAF1F8"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellXfs count="3"><xf fontId="0" fillId="0" borderId="0" xfId="0"/><xf fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf><xf fontId="1" fillId="1" borderId="0" xfId="0" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf></cellXfs></styleSheet>';
    }

    /**
     * @param array<string, mixed> $document
     */
    private function coreXml(array $document): string
    {
        $title = $this->escape((string) ($document['title'] ?? 'Repertorium'));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>'.$title.'</dc:title><dc:creator>NOMS</dc:creator></cp:coreProperties>';
    }

    private function appXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>NOMS</Application></Properties>';
    }
}
