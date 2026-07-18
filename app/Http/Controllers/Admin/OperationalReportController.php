<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OperationalReportExport;
use App\Services\OperationalReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OperationalReportController extends Controller
{
    public function index(Request $request, OperationalReportService $reports): View
    {
        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);

        $exports = OperationalReportExport::query()
            ->latest('generated_at')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.operational-reports.index', [
            'monthly' => $reports->monthlyDocument($year, $month, $request->user()),
            'annual' => $reports->annualDocument($year, $request->user()),
            'staffSummary' => $reports->staffDocument($year, $month, $request->user()),
            'exports' => $exports,
            'year' => $year,
            'month' => $month,
            'dashboardRoute' => $request->user()?->role === 'notary' ? 'notaris.dashboard' : 'admin.dashboard',
        ]);
    }

    public function exportMonthlyPdf(Request $request, OperationalReportService $reports): RedirectResponse
    {
        return $this->exportMonthly($request, $reports, 'pdf');
    }

    public function exportMonthlyExcel(Request $request, OperationalReportService $reports): RedirectResponse
    {
        return $this->exportMonthly($request, $reports, 'excel');
    }

    public function exportAnnualPdf(Request $request, OperationalReportService $reports): RedirectResponse
    {
        return $this->exportAnnual($request, $reports, 'pdf');
    }

    public function exportAnnualExcel(Request $request, OperationalReportService $reports): RedirectResponse
    {
        return $this->exportAnnual($request, $reports, 'excel');
    }

    public function exportStaffPdf(Request $request, OperationalReportService $reports): RedirectResponse
    {
        return $this->exportStaff($request, $reports, 'pdf');
    }

    public function exportStaffExcel(Request $request, OperationalReportService $reports): RedirectResponse
    {
        return $this->exportStaff($request, $reports, 'excel');
    }

    public function download(Request $request, OperationalReportExport $export, OperationalReportService $reports)
    {
        $reports->recordDownload($request, $export);
        $path = $reports->safeDownloadPath($export);

        return Storage::disk('private')->download($path, $export->file_name);
    }

    private function exportMonthly(Request $request, OperationalReportService $reports, string $format): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $export = $reports->export($request, $reports->monthlyDocument((int) $validated['year'], (int) $validated['month'], $request->user()), $format);

        return redirect()
            ->route('admin.operational-reports.index', ['year' => $validated['year'], 'month' => $validated['month']])
            ->with('admin_message', "Laporan operasional berhasil dibuat: {$export->file_name}");
    }

    private function exportAnnual(Request $request, OperationalReportService $reports, string $format): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        $export = $reports->export($request, $reports->annualDocument((int) $validated['year'], $request->user()), $format);

        return redirect()
            ->route('admin.operational-reports.index', ['year' => $validated['year']])
            ->with('admin_message', "Laporan tahunan berhasil dibuat: {$export->file_name}");
    }

    private function exportStaff(Request $request, OperationalReportService $reports, string $format): RedirectResponse
    {
        abort_unless($request->user()?->hasRole(['admin', 'notary']), 403);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $export = $reports->export($request, $reports->staffDocument((int) $validated['year'], (int) $validated['month'], $request->user()), $format);

        return redirect()
            ->route('admin.operational-reports.index', ['year' => $validated['year'], 'month' => $validated['month']])
            ->with('admin_message', "Laporan staff berhasil dibuat: {$export->file_name}");
    }
}
