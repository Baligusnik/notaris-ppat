<?php

namespace App\Services;

use App\Enums\RepertoriumEntryStatus;
use App\Enums\RepertoriumPeriodStatus;
use App\Enums\RepertoriumType;
use App\Models\RepertoriumExport;
use App\Models\RepertoriumPeriod;
use App\Models\User;
use App\Services\Repertorium\ExcelRenderer;
use App\Services\Repertorium\PdfRenderer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RepertoriumExportService
{
    public function __construct(
        private readonly PdfRenderer $pdf,
        private readonly ExcelRenderer $excel,
        private readonly AuditTrailService $auditTrail,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function periodDocument(RepertoriumPeriod $period, User $actor, ?bool $draft = null): array
    {
        $period->loadMissing(['openedBy:id,name', 'lockedBy:id,name']);
        $entries = $period->entries()
            ->with(['createdBy:id,name'])
            ->orderBy('sequence_number')
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $type = RepertoriumType::normalize($period->type) ?? $period->type;
        $isDraft = $draft ?? $this->isDraft($period);
        $monthLabel = Carbon::create($period->year, $period->month, 1)->translatedFormat('F');
        $columns = $this->columns($type);
        $rows = $entries->map(fn ($entry) => $this->rowFor($entry, $type))->values()->all();
        $nihilText = strtr(config('repertorium.nihil_text'), [
            ':month' => $monthLabel,
            ':year' => (string) $period->year,
            ':type' => RepertoriumType::label($type),
        ]);

        return [
            'title' => 'Repertorium '.RepertoriumType::label($type),
            'office' => config('office'),
            'period_id' => $period->id,
            'type' => $type,
            'type_label' => RepertoriumType::label($type),
            'year' => $period->year,
            'month' => $period->month,
            'month_label' => $monthLabel,
            'period_status' => $period->status,
            'is_draft' => $isDraft,
            'is_nihil' => $entries->count() === 0,
            'nihil_text' => $nihilText,
            'entry_count' => $entries->count(),
            'active_count' => $entries->where('status', RepertoriumEntryStatus::Active->value)->count(),
            'void_count' => $entries->where('status', RepertoriumEntryStatus::Void->value)->count(),
            'columns' => $columns,
            'rows' => $rows,
            'orientation' => $this->orientation($type, $entries->isEmpty()),
            'template_version' => $this->templateVersion($type),
            'generated_at' => now()->translatedFormat('d F Y H:i'),
            'actor_name' => $actor->name,
            'validation_report' => $this->validationReport($period, $isDraft),
        ];
    }

    public function isDraft(RepertoriumPeriod $period): bool
    {
        if ($period->status === RepertoriumPeriodStatus::Open->value) {
            return true;
        }

        return RepertoriumType::normalize($period->type) === RepertoriumType::Ppat->value
            && ! (bool) config('repertorium.ppat_template_approved');
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function validationReport(RepertoriumPeriod $period, bool $isDraft): array
    {
        $entries = $period->entries()->orderBy('sequence_number')->get();
        $type = RepertoriumType::normalize($period->type);
        $checks = [];
        $activeEntries = $entries->where('status', RepertoriumEntryStatus::Active->value);

        $duplicateSequences = $entries->pluck('sequence_number')->filter()->duplicates()->values();
        $checks[] = [
            'check' => 'Nomor urut',
            'status' => $duplicateSequences->isEmpty() ? 'ready' : 'blocked',
            'message' => $duplicateSequences->isEmpty() ? 'Tidak ada duplikasi.' : 'Ada duplikasi nomor urut.',
        ];

        $duplicateMonthly = $entries->pluck('monthly_number')->filter()->duplicates()->values();
        $checks[] = [
            'check' => 'Nomor bulanan',
            'status' => $duplicateMonthly->isEmpty() ? 'ready' : 'blocked',
            'message' => $duplicateMonthly->isEmpty() ? 'Tidak ada duplikasi.' : 'Ada duplikasi nomor bulanan.',
        ];

        $missing = $activeEntries->filter(fn ($entry) => $this->missingRequiredFields($entry, $type) !== [])->count();
        $checks[] = [
            'check' => 'Field wajib',
            'status' => $missing === 0 ? 'ready' : ($isDraft ? 'warning' : 'blocked'),
            'message' => $missing === 0 ? 'Field wajib terpenuhi.' : "{$missing} entry perlu dilengkapi.",
        ];

        $checks[] = [
            'check' => 'Status periode',
            'status' => $period->status === RepertoriumPeriodStatus::Open->value && ! $isDraft ? 'blocked' : 'ready',
            'message' => $period->status === RepertoriumPeriodStatus::Open->value ? 'Periode open hanya dapat diekspor sebagai draft.' : 'Periode dapat diekspor final.',
        ];

        if ($type === RepertoriumType::Ppat->value && ! (bool) config('repertorium.ppat_template_approved')) {
            $checks[] = [
                'check' => 'Template PPAT',
                'status' => $isDraft ? 'warning' : 'blocked',
                'message' => 'FORMAT PPAT - PERLU VALIDASI AKHIR OLEH NOTARIS/PPAT.',
            ];
        }

        $checks[] = [
            'check' => 'NIHIL',
            'status' => 'ready',
            'message' => $activeEntries->isEmpty() ? 'Periode kosong dan akan dicetak NIHIL.' : 'Periode memiliki entry aktif.',
        ];

        return $checks;
    }

    public function generatePeriodExport(Request $request, RepertoriumPeriod $period, string $format, bool $draftRequested = false): RepertoriumExport
    {
        $format = $this->normalizeFormat($format);
        $isDraft = $draftRequested || $period->status === RepertoriumPeriodStatus::Open->value;
        $document = $this->periodDocument($period, $request->user(), $isDraft);
        $this->assertExportable($document, $isDraft);
        $export = $this->storeDocument($document, $format, 'period', $period, $request->user());

        $this->auditTrail->record($request, $format === 'pdf' ? 'repertorium.export_pdf_generated' : 'repertorium.export_excel_generated', 'success', 'repertorium_export', (string) $export->id, [
            'period_id' => $period->id,
            'type' => $period->type,
            'year' => $period->year,
            'month' => $period->month,
            'format' => $format,
            'is_draft' => $export->is_draft,
            'entry_count' => $export->entry_count,
            'template_version' => $export->template_version,
            'file_size' => $export->file_size,
            'sha256_short' => substr($export->sha256, 0, 12),
        ]);

        return $export;
    }

    /**
     * @param array<string, mixed> $document
     */
    public function generateReportExport(Request $request, array $document, string $format, string $reportType): RepertoriumExport
    {
        $format = $this->normalizeFormat($format);
        $document['office'] = config('office');
        $document['template_version'] = config('repertorium.template_version.summary');
        $document['generated_at'] = now()->translatedFormat('d F Y H:i');
        $document['actor_name'] = $request->user()->name;
        $export = $this->storeDocument($document, $format, $reportType, null, $request->user());

        $this->auditTrail->record($request, $reportType === 'annual-summary' ? 'repertorium.annual_report_generated' : 'repertorium.monthly_report_generated', 'success', 'repertorium_export', (string) $export->id, [
            'report_type' => $reportType,
            'format' => $format,
            'year' => $document['year'] ?? null,
            'month' => $document['month'] ?? null,
            'entry_count' => $export->entry_count,
            'template_version' => $export->template_version,
            'sha256_short' => substr($export->sha256, 0, 12),
        ]);

        return $export;
    }

    public function recordPreview(Request $request, RepertoriumPeriod $period): void
    {
        $this->auditTrail->record($request, 'repertorium.previewed', 'success', 'repertorium_period', (string) $period->id, [
            'period_id' => $period->id,
            'type' => $period->type,
            'year' => $period->year,
            'month' => $period->month,
            'is_draft' => $this->isDraft($period),
        ]);
    }

    public function recordDownload(Request $request, RepertoriumExport $export): void
    {
        $this->auditTrail->record($request, 'repertorium.export_downloaded', 'success', 'repertorium_export', (string) $export->id, [
            'export_id' => $export->id,
            'period_id' => $export->repertorium_period_id,
            'report_type' => $export->report_type,
            'format' => $export->format,
            'is_draft' => $export->is_draft,
            'file_size' => $export->file_size,
            'sha256_short' => substr($export->sha256, 0, 12),
        ]);
    }

    public function safeDownloadPath(RepertoriumExport $export): string
    {
        if (str_contains($export->file_path, '..') || ! str_starts_with($export->file_path, 'repertorium/exports/')) {
            abort(404, 'File export tidak valid.');
        }

        if (! Storage::disk(config('repertorium.storage_disk'))->exists($export->file_path)) {
            abort(404, 'File export tidak ditemukan.');
        }

        return $export->file_path;
    }

    /**
     * @param array<string, mixed> $document
     */
    private function storeDocument(array $document, string $format, string $reportType, ?RepertoriumPeriod $period, User $actor): RepertoriumExport
    {
        $content = $format === 'pdf' ? $this->pdf->render($document) : $this->excel->render($document);
        $extension = $format === 'pdf' ? 'pdf' : 'xlsx';
        $type = $document['type'] ?? 'summary';
        $year = (int) ($document['year'] ?? now()->year);
        $month = (int) ($document['month'] ?? now()->month);
        $status = ($document['is_draft'] ?? false) ? 'draft' : 'final';
        $timestamp = now()->format('Ymd-His');
        $prefix = $reportType === 'period' ? 'repertorium-period' : 'repertorium-'.$reportType;
        $fileName = Str::slug("{$prefix}-{$type}-{$year}-{$month}-{$status}-{$timestamp}").'.'.$extension;
        $path = "repertorium/exports/{$year}/{$month}/{$type}/{$fileName}";
        Storage::disk(config('repertorium.storage_disk'))->put($path, $content);
        $stored = Storage::disk(config('repertorium.storage_disk'))->get($path);

        return RepertoriumExport::query()->create([
            'repertorium_period_id' => $period?->id,
            'report_type' => $reportType,
            'type' => $type,
            'year' => $year,
            'month' => $month,
            'format' => $format,
            'export_status' => 'generated',
            'is_draft' => (bool) ($document['is_draft'] ?? false),
            'file_path' => $path,
            'file_name' => $fileName,
            'file_size' => strlen($stored),
            'sha256' => hash('sha256', $stored),
            'entry_count' => (int) ($document['entry_count'] ?? count($document['rows'] ?? [])),
            'generated_by' => $actor->id,
            'generated_at' => now(),
            'template_version' => (string) ($document['template_version'] ?? 'unknown-v1'),
            'metadata' => [
                'title' => $document['title'] ?? null,
                'validation' => collect($document['validation_report'] ?? [])->map(fn ($check) => [
                    'check' => $check['check'] ?? null,
                    'status' => $check['status'] ?? null,
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $document
     */
    private function assertExportable(array $document, bool $isDraft): void
    {
        if ($isDraft) {
            return;
        }

        $blocked = collect($document['validation_report'] ?? [])->firstWhere('status', 'blocked');

        if ($blocked) {
            throw ValidationException::withMessages([
                'export' => ($blocked['check'] ?? 'Validasi').' - '.($blocked['message'] ?? 'Export final belum dapat dibuat.'),
            ]);
        }
    }

    private function normalizeFormat(string $format): string
    {
        $format = strtolower($format);

        if (! in_array($format, ['pdf', 'excel'], true)) {
            throw ValidationException::withMessages(['format' => 'Format export tidak didukung.']);
        }

        return $format;
    }

    /**
     * @return array<int, array{key:string,label:string}>
     */
    private function columns(?string $type): array
    {
        return match (RepertoriumType::normalize($type)) {
            RepertoriumType::Legalization->value => [
                ['key' => 'sequence_number', 'label' => 'No. Urut'],
                ['key' => 'entry_date', 'label' => 'Tanggal'],
                ['key' => 'document_title', 'label' => 'Sifat Surat'],
                ['key' => 'party_primary', 'label' => 'Nama Penandatangan'],
                ['key' => 'party_secondary', 'label' => 'Diwakili/Kuasa'],
                ['key' => 'remarks', 'label' => 'Keterangan'],
            ],
            RepertoriumType::Waarmerking->value => [
                ['key' => 'sequence_number', 'label' => 'No. Urut'],
                ['key' => 'letter_date', 'label' => 'Tanggal Surat'],
                ['key' => 'registered_date', 'label' => 'Tanggal Didaftarkan'],
                ['key' => 'document_title', 'label' => 'Sifat Surat'],
                ['key' => 'party_primary', 'label' => 'Nama Penandatangan'],
                ['key' => 'party_secondary', 'label' => 'Diwakili/Kuasa'],
                ['key' => 'remarks', 'label' => 'Keterangan'],
            ],
            RepertoriumType::BillProtest->value => [
                ['key' => 'sequence_number', 'label' => 'No. Urut'],
                ['key' => 'deed_number', 'label' => 'No. Akta'],
                ['key' => 'entry_date', 'label' => 'Tanggal'],
                ['key' => 'protested_to', 'label' => 'Yang Ditagih'],
                ['key' => 'protester', 'label' => 'Yang Menagih'],
                ['key' => 'instrument_date', 'label' => 'Tanggal Wasel/Cek'],
                ['key' => 'due_date', 'label' => 'Jatuh Tempo'],
                ['key' => 'remarks', 'label' => 'Keterangan'],
            ],
            RepertoriumType::Ppat->value => [
                ['key' => 'sequence_number', 'label' => 'No. Urut'],
                ['key' => 'deed_number', 'label' => 'No. Akta'],
                ['key' => 'entry_date', 'label' => 'Tanggal'],
                ['key' => 'ppat_deed_type', 'label' => 'Perbuatan Hukum'],
                ['key' => 'party_primary', 'label' => 'Pihak Pertama'],
                ['key' => 'party_secondary', 'label' => 'Pihak Kedua'],
                ['key' => 'certificate', 'label' => 'Hak/Sertifikat'],
                ['key' => 'object_summary', 'label' => 'Objek'],
                ['key' => 'land_area', 'label' => 'Luas'],
                ['key' => 'transaction_value', 'label' => 'Nilai Transaksi'],
                ['key' => 'remarks', 'label' => 'Keterangan'],
            ],
            default => [
                ['key' => 'sequence_number', 'label' => 'No. Urut'],
                ['key' => 'monthly_number', 'label' => 'No. Bulanan'],
                ['key' => 'deed_number', 'label' => 'No. Akta'],
                ['key' => 'entry_date', 'label' => 'Tanggal Akta'],
                ['key' => 'document_title', 'label' => 'Sifat/Jenis Akta'],
                ['key' => 'party_names', 'label' => 'Nama Penghadap'],
                ['key' => 'remarks', 'label' => 'Keterangan'],
            ],
        };
    }

    private function rowFor($entry, ?string $type): array
    {
        $extra = $entry->extra_data ?? [];
        $partyNames = collect($entry->party_names ?: [$entry->party_primary, $entry->party_secondary])->filter()->implode(', ');
        $void = $entry->status === RepertoriumEntryStatus::Void->value ? 'DIBATALKAN' : null;

        return [
            'sequence_number' => (string) ($entry->sequence_number ?? $entry->serial_number ?? '-'),
            'monthly_number' => (string) ($entry->monthly_number ?? '-'),
            'deed_number' => (string) ($entry->deed_number ?? '-'),
            'entry_date' => $this->date($entry->entry_date ?? $entry->deed_date),
            'letter_date' => $this->date($entry->letter_date),
            'registered_date' => $this->date($entry->registered_date),
            'instrument_date' => $this->date($entry->instrument_date),
            'due_date' => $this->date($entry->due_date),
            'document_title' => (string) ($entry->document_title ?? $entry->deed_title ?? '-'),
            'party_names' => $partyNames,
            'party_primary' => (string) ($entry->party_primary ?? '-'),
            'party_secondary' => (string) ($entry->party_secondary ?? '-'),
            'protested_to' => (string) ($extra['protested_to'] ?? '-'),
            'protester' => (string) ($extra['protester'] ?? '-'),
            'ppat_deed_type' => (string) ($extra['ppat_deed_type'] ?? '-'),
            'certificate' => (string) ($extra['certificate'] ?? $entry->metadata['certificate_number'] ?? '-'),
            'object_summary' => (string) ($entry->object_summary ?? '-'),
            'land_area' => (string) ($extra['land_area'] ?? $entry->metadata['land_area'] ?? '-'),
            'transaction_value' => (string) ($extra['transaction_value'] ?? $entry->metadata['transaction_value'] ?? '-'),
            'remarks' => trim(($void ? $void.'. ' : '').(string) ($entry->remarks ?? $entry->note ?? '-')),
        ];
    }

    private function missingRequiredFields($entry, ?string $type): array
    {
        return collect(RepertoriumType::requiredFields($type))
            ->reject(fn ($field) => $field === 'deed_number')
            ->filter(function ($field) use ($entry): bool {
                $row = $this->rowFor($entry, $entry->type);
                $field = match ($field) {
                    'signer_name' => 'party_primary',
                    default => $field,
                };

                return blank($row[$field] ?? null) || ($row[$field] ?? '-') === '-';
            })
            ->values()
            ->all();
    }

    private function date($date): string
    {
        return $date ? Carbon::parse($date)->format('d/m/Y') : '-';
    }

    private function templateVersion(?string $type): string
    {
        $type = RepertoriumType::normalize($type) ?? 'notarial_deed';

        return config("repertorium.template_version.{$type}", "{$type}-v1");
    }

    private function orientation(?string $type, bool $nihil): string
    {
        return $nihil ? 'portrait' : 'landscape';
    }
}
