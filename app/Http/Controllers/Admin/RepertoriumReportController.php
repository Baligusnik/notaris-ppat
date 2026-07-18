<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RepertoriumType;
use App\Http\Controllers\Controller;
use App\Models\RepertoriumExport;
use App\Services\RepertoriumExportService;
use App\Services\RepertoriumReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RepertoriumReportController extends Controller
{
    public function index(Request $request, RepertoriumReportService $reports): View
    {
        Gate::authorize('viewAny', RepertoriumExport::class);

        $filters = $this->filters($request);

        return view('admin.repertorium.reports', [
            'types' => RepertoriumType::options(),
            'filters' => $filters,
            'monthly' => $reports->monthly($filters['year'], $filters['month'], $filters['type']),
            'annual' => $reports->annual($filters['year'], $filters['type']),
        ]);
    }

    public function exportMonthlyPdf(Request $request, RepertoriumReportService $reports, RepertoriumExportService $exports): RedirectResponse
    {
        return $this->exportMonthly($request, $reports, $exports, 'pdf');
    }

    public function exportMonthlyExcel(Request $request, RepertoriumReportService $reports, RepertoriumExportService $exports): RedirectResponse
    {
        return $this->exportMonthly($request, $reports, $exports, 'excel');
    }

    public function exportAnnualPdf(Request $request, RepertoriumReportService $reports, RepertoriumExportService $exports): RedirectResponse
    {
        return $this->exportAnnual($request, $reports, $exports, 'pdf');
    }

    public function exportAnnualExcel(Request $request, RepertoriumReportService $reports, RepertoriumExportService $exports): RedirectResponse
    {
        return $this->exportAnnual($request, $reports, $exports, 'excel');
    }

    private function exportMonthly(Request $request, RepertoriumReportService $reports, RepertoriumExportService $exports, string $format): RedirectResponse
    {
        Gate::authorize('viewAny', RepertoriumExport::class);
        $filters = $this->filters($request);
        $export = $exports->generateReportExport($request, $reports->monthly($filters['year'], $filters['month'], $filters['type']), $format, 'monthly-summary');

        return redirect()
            ->route('admin.repertorium.reports.index', $filters)
            ->with('admin_message', 'Export rekap bulanan berhasil dibuat: '.$export->file_name);
    }

    private function exportAnnual(Request $request, RepertoriumReportService $reports, RepertoriumExportService $exports, string $format): RedirectResponse
    {
        Gate::authorize('viewAny', RepertoriumExport::class);
        $filters = $this->filters($request);
        $export = $exports->generateReportExport($request, $reports->annual($filters['year'], $filters['type']), $format, 'annual-summary');

        return redirect()
            ->route('admin.repertorium.reports.index', $filters)
            ->with('admin_message', 'Export rekap tahunan berhasil dibuat: '.$export->file_name);
    }

    /**
     * @return array{year:int,month:int,type:?string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'type' => ['nullable', Rule::in(array_keys(RepertoriumType::options()))],
        ]);

        return [
            'year' => (int) ($validated['year'] ?? now()->year),
            'month' => (int) ($validated['month'] ?? now()->month),
            'type' => $validated['type'] ?? null,
        ];
    }
}
