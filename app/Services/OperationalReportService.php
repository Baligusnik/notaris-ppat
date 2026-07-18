<?php

namespace App\Services;

use App\Models\OperationalReportExport;
use App\Models\User;
use App\Services\Repertorium\ExcelRenderer;
use App\Services\Repertorium\PdfRenderer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OperationalReportService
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
    public function monthlyDocument(int $year, int $month, User $actor): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return $this->baseDocument(
            'Laporan Operasional Bulanan',
            'monthly',
            $year,
            $month,
            $start->translatedFormat('F Y'),
            $actor,
            $this->summaryRows($start, $end),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function annualDocument(int $year, User $actor): array
    {
        $start = Carbon::create($year, 1, 1)->startOfYear();
        $end = $start->copy()->endOfYear();

        return $this->baseDocument(
            'Laporan Operasional Tahunan',
            'annual',
            $year,
            null,
            (string) $year,
            $actor,
            $this->summaryRows($start, $end),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function staffDocument(int $year, int $month, User $actor): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $rows = DB::table('users')
            ->leftJoin('file_progress_steps', function ($join) use ($start, $end): void {
                $join->on('users.id', '=', 'file_progress_steps.updated_by')
                    ->whereBetween('file_progress_steps.created_at', [$start, $end]);
            })
            ->leftJoin('application_documents', function ($join) use ($start, $end): void {
                $join->on('users.id', '=', 'application_documents.verified_by')
                    ->whereBetween('application_documents.verified_at', [$start, $end]);
            })
            ->leftJoin('appointments', function ($join) use ($start, $end): void {
                $join->on('users.id', '=', 'appointments.approved_by')
                    ->whereBetween('appointments.updated_at', [$start, $end]);
            })
            ->whereIn('users.role', ['admin', 'staff'])
            ->groupBy('users.id', 'users.name', 'users.role', 'users.status')
            ->orderBy('users.role')
            ->orderBy('users.name')
            ->selectRaw('users.name, users.role, users.status, COUNT(DISTINCT file_progress_steps.id) as progress_updates, COUNT(DISTINCT application_documents.id) as documents_verified, COUNT(DISTINCT appointments.id) as appointments_handled')
            ->get()
            ->map(fn ($row) => [
                'metric' => $row->name,
                'value' => ucfirst((string) $row->role),
                'status' => (string) $row->status,
                'note' => "Progress: {$row->progress_updates}, dokumen: {$row->documents_verified}, jadwal: {$row->appointments_handled}",
            ])
            ->all();

        $rows[] = [
            'metric' => 'Catatan',
            'value' => 'Indikator operasional',
            'status' => '-',
            'note' => 'Data bersifat indikator operasional dan harus ditafsirkan bersama konteks pekerjaan.',
        ];

        return $this->baseDocument(
            'Laporan Kinerja Operasional Staff',
            'staff-summary',
            $year,
            $month,
            $start->translatedFormat('F Y'),
            $actor,
            $rows,
        );
    }

    public function export(Request $request, array $document, string $format): OperationalReportExport
    {
        $format = $this->normalizeFormat($format);
        $content = $format === 'pdf' ? $this->pdf->render($document) : $this->excel->render($document);
        $extension = $format === 'pdf' ? 'pdf' : 'xlsx';
        $year = (int) $document['year'];
        $month = $document['month'] !== null ? (int) $document['month'] : null;
        $reportType = (string) $document['type'];
        $timestamp = now()->format('Ymd-His');
        $fileName = Str::slug("operational-report-{$reportType}-{$year}-".($month ?: 'annual')."-{$timestamp}").'.'.$extension;
        $path = "operational-reports/{$year}/".($month ?: 'annual')."/{$fileName}";

        Storage::disk('private')->put($path, $content);
        $stored = Storage::disk('private')->get($path);

        $export = OperationalReportExport::query()->create([
            'report_type' => $reportType,
            'year' => $year,
            'month' => $month,
            'format' => $format,
            'export_status' => 'generated',
            'file_path' => $path,
            'file_name' => $fileName,
            'file_size' => strlen($stored),
            'sha256' => hash('sha256', $stored),
            'row_count' => (int) $document['entry_count'],
            'generated_by' => $request->user()?->id,
            'generated_at' => now(),
            'metadata' => [
                'title' => $document['title'],
                'period' => $document['month_label'],
            ],
        ]);

        $this->auditTrail->record($request, 'operational_report.generated', 'success', 'operational_report_export', (string) $export->id, [
            'report_type' => $reportType,
            'format' => $format,
            'year' => $year,
            'month' => $month,
            'row_count' => $export->row_count,
            'sha256_short' => substr($export->sha256, 0, 12),
        ]);

        return $export;
    }

    public function recordDownload(Request $request, OperationalReportExport $export): void
    {
        $this->auditTrail->record($request, 'operational_report.downloaded', 'success', 'operational_report_export', (string) $export->id, [
            'report_type' => $export->report_type,
            'format' => $export->format,
            'year' => $export->year,
            'month' => $export->month,
            'file_size' => $export->file_size,
            'sha256_short' => substr($export->sha256, 0, 12),
        ]);
    }

    public function safeDownloadPath(OperationalReportExport $export): string
    {
        if (str_contains($export->file_path, '..') || ! str_starts_with($export->file_path, 'operational-reports/')) {
            abort(404, 'File laporan tidak valid.');
        }

        if (! Storage::disk('private')->exists($export->file_path)) {
            abort(404, 'File laporan tidak ditemukan.');
        }

        return $export->file_path;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function summaryRows(Carbon $start, Carbon $end): array
    {
        $applications = DB::table('file_applications')
            ->whereBetween('created_at', [$start, $end])
            ->get();
        $completedDurations = $applications
            ->filter(fn ($row) => filled($row->submitted_at) && filled($row->completed_at))
            ->map(fn ($row) => Carbon::parse($row->submitted_at)->diffInDays(Carbon::parse($row->completed_at)));
        $topService = DB::table('file_applications')
            ->leftJoin('office_services', 'office_services.id', '=', 'file_applications.office_service_id')
            ->whereBetween('file_applications.created_at', [$start, $end])
            ->groupBy('office_services.name')
            ->orderByDesc(DB::raw('COUNT(file_applications.id)'))
            ->selectRaw('COALESCE(office_services.name, "Layanan belum dipilih") as name, COUNT(file_applications.id) as total')
            ->first();

        return [
            ['metric' => 'Pengajuan masuk', 'value' => (string) $applications->count(), 'status' => '-', 'note' => 'Berdasarkan tanggal dibuat.'],
            ['metric' => 'Pengajuan selesai', 'value' => (string) $applications->where('status', 'completed')->count(), 'status' => 'completed', 'note' => '-'],
            ['metric' => 'Pengajuan dibatalkan', 'value' => (string) $applications->where('status', 'cancelled')->count(), 'status' => 'cancelled', 'note' => '-'],
            ['metric' => 'Pengajuan ditolak', 'value' => (string) $applications->where('status', 'rejected')->count(), 'status' => 'rejected', 'note' => '-'],
            ['metric' => 'Rata-rata waktu proses', 'value' => $completedDurations->isEmpty() ? '-' : round($completedDurations->avg(), 1).' hari', 'status' => '-', 'note' => 'Dihitung dari submitted_at sampai completed_at.'],
            ['metric' => 'Menunggu client', 'value' => (string) $applications->where('status', 'waiting_client')->count(), 'status' => 'waiting_client', 'note' => '-'],
            ['metric' => 'Dokumen diminta', 'value' => (string) DB::table('document_requests')->whereBetween('created_at', [$start, $end])->count(), 'status' => '-', 'note' => '-'],
            ['metric' => 'Dokumen ditolak', 'value' => (string) DB::table('application_documents')->where('status', 'rejected')->whereBetween('updated_at', [$start, $end])->count(), 'status' => 'rejected', 'note' => '-'],
            ['metric' => 'Appointment', 'value' => (string) DB::table('appointments')->whereBetween('created_at', [$start, $end])->count(), 'status' => '-', 'note' => '-'],
            ['metric' => 'Layanan paling banyak', 'value' => $topService ? "{$topService->name} ({$topService->total})" : '-', 'status' => '-', 'note' => '-'],
        ];
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @return array<string, mixed>
     */
    private function baseDocument(string $title, string $type, int $year, ?int $month, string $period, User $actor, array $rows): array
    {
        return [
            'title' => $title,
            'office' => config('office'),
            'type' => $type,
            'type_label' => 'Operasional',
            'year' => $year,
            'month' => $month,
            'month_label' => $period,
            'period_status' => 'internal',
            'is_draft' => false,
            'is_nihil' => $rows === [],
            'nihil_text' => 'Tidak ada data operasional pada periode ini.',
            'entry_count' => count($rows),
            'columns' => [
                ['key' => 'metric', 'label' => 'Indikator'],
                ['key' => 'value', 'label' => 'Nilai'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'note', 'label' => 'Catatan'],
            ],
            'rows' => $rows,
            'orientation' => 'portrait',
            'template_version' => 'operational-report-v1',
            'generated_at' => now()->translatedFormat('d F Y H:i'),
            'actor_name' => $actor->name,
            'validation_report' => [],
        ];
    }

    private function normalizeFormat(string $format): string
    {
        $format = strtolower($format);

        if (! in_array($format, ['pdf', 'excel'], true)) {
            throw ValidationException::withMessages(['format' => 'Format laporan tidak didukung.']);
        }

        return $format;
    }
}
