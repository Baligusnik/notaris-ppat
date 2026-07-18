<?php

namespace App\Http\Controllers\Notaris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Repertorium\LockRepertoriumPeriodRequest;
use App\Http\Requests\Repertorium\StoreRepertoriumPeriodRequest;
use App\Http\Requests\Repertorium\UnlockRepertoriumPeriodRequest;
use App\Models\RepertoriumPeriod;
use App\Services\AuditTrailService;
use App\Services\RepertoriumService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RepertoriumPeriodController extends Controller
{
    public function store(
        StoreRepertoriumPeriodRequest $request,
        RepertoriumService $repertorium,
        AuditTrailService $auditTrail,
    ): RedirectResponse {
        Gate::authorize('create', RepertoriumPeriod::class);

        try {
            $period = $repertorium->openPeriod($request->validated(), $request->user()->id);
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'period' => 'Periode untuk jenis, bulan, dan tahun tersebut sudah tersedia.',
            ]);
        }

        $auditTrail->record($request, 'repertorium.period_created', 'success', 'repertorium_period', (string) $period->id, [
            'type' => $period->type,
            'year' => $period->year,
            'month' => $period->month,
        ]);

        return redirect()
            ->route('admin.repertorium.show', $period)
            ->with('admin_message', 'Periode repertorium berhasil dibuka.');
    }

    public function lock(
        LockRepertoriumPeriodRequest $request,
        RepertoriumPeriod $period,
        RepertoriumService $repertorium,
        AuditTrailService $auditTrail,
    ): RedirectResponse {
        Gate::authorize('lock', $period);

        $repertorium->lock($period, $request->user()->id, $request->validated('reason'));

        $auditTrail->record($request, 'repertorium.period_locked', 'success', 'repertorium_period', (string) $period->id, [
            'type' => $period->type,
            'year' => $period->year,
            'month' => $period->month,
            'is_nihil' => $period->isNihil(),
        ]);

        return redirect()
            ->route('admin.repertorium.show', $period)
            ->with('admin_message', 'Periode repertorium berhasil dikunci.');
    }

    public function unlock(
        UnlockRepertoriumPeriodRequest $request,
        RepertoriumPeriod $period,
        RepertoriumService $repertorium,
        AuditTrailService $auditTrail,
    ): RedirectResponse {
        Gate::authorize('unlock', $period);

        $repertorium->unlock($period, $request->validated('reason'));

        $auditTrail->record($request, 'repertorium.period_unlocked', 'success', 'repertorium_period', (string) $period->id, [
            'type' => $period->type,
            'year' => $period->year,
            'month' => $period->month,
            'reason' => $request->validated('reason'),
        ]);

        return redirect()
            ->route('admin.repertorium.show', $period)
            ->with('admin_message', 'Periode repertorium berhasil dibuka kembali.');
    }
}
