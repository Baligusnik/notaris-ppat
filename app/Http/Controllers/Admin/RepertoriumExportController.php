<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Repertorium\GenerateRepertoriumExportRequest;
use App\Models\RepertoriumExport;
use App\Models\RepertoriumPeriod;
use App\Services\RepertoriumExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RepertoriumExportController extends Controller
{
    public function preview(Request $request, RepertoriumPeriod $period, RepertoriumExportService $exports): View
    {
        Gate::authorize('preview', [RepertoriumExport::class, $period]);

        $document = $exports->periodDocument($period, $request->user());
        $exports->recordPreview($request, $period);

        return view('admin.repertorium.preview', [
            'document' => $document,
            'period' => $period,
        ]);
    }

    public function exportPdf(
        GenerateRepertoriumExportRequest $request,
        RepertoriumPeriod $period,
        RepertoriumExportService $exports,
    ): RedirectResponse {
        $export = $exports->generatePeriodExport($request, $period, 'pdf', $request->boolean('draft'));

        return redirect()
            ->route('admin.repertorium.show', $period)
            ->with('admin_message', 'Export PDF berhasil dibuat: '.$export->file_name);
    }

    public function exportExcel(
        GenerateRepertoriumExportRequest $request,
        RepertoriumPeriod $period,
        RepertoriumExportService $exports,
    ): RedirectResponse {
        $export = $exports->generatePeriodExport($request, $period, 'excel', $request->boolean('draft'));

        return redirect()
            ->route('admin.repertorium.show', $period)
            ->with('admin_message', 'Export Excel berhasil dibuat: '.$export->file_name);
    }

    public function download(Request $request, RepertoriumExport $export, RepertoriumExportService $exports): StreamedResponse
    {
        Gate::authorize('download', $export);

        $path = $exports->safeDownloadPath($export);
        $content = Storage::disk(config('repertorium.storage_disk'))->get($path);

        if (hash('sha256', $content) !== $export->sha256) {
            abort(404, 'File export gagal diverifikasi.');
        }

        $exports->recordDownload($request, $export);

        return Storage::disk(config('repertorium.storage_disk'))->download($path, $export->file_name, [
            'Content-Type' => $export->format === 'pdf'
                ? 'application/pdf'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RepertoriumExport::class);

        $exports = RepertoriumExport::query()
            ->with(['period:id,type,year,month,status', 'generatedBy:id,name'])
            ->latest('generated_at')
            ->paginate(20);

        return view('admin.repertorium.exports', [
            'exports' => $exports,
        ]);
    }
}
