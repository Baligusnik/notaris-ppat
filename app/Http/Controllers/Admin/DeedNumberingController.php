<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeedNumberingController extends Controller
{
    public function store(Request $request, AuditTrailService $auditTrail): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:notary,protest,legalization,waarmerking,ppat'],
            'serial_number' => ['nullable', 'integer', 'min:1'],
            'deed_number' => ['required', 'string', 'max:80'],
            'monthly_number' => ['nullable', 'string', 'max:80'],
            'deed_title' => ['required', 'string', 'max:180'],
            'deed_date' => ['required', 'date'],
            'time_start' => ['nullable', 'date_format:H:i'],
            'time_end' => ['nullable', 'date_format:H:i', 'after_or_equal:time_start'],
            'party_primary' => ['required', 'string', 'max:180'],
            'party_secondary' => ['nullable', 'string', 'max:180'],
            'letter_date' => ['nullable', 'date'],
            'registered_date' => ['nullable', 'date'],
            'instrument_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'extra' => ['nullable', 'array'],
            'extra.*' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $normalizedParties = $this->normalizePartyLines($validated['party_primary'])
            ->merge($this->normalizePartyLines($validated['party_secondary'] ?? ''))
            ->filter()
            ->sort()
            ->implode(' | ');

        $sameNumber = DB::table('deed_numberings')
            ->where('category', $validated['category'])
            ->where('deed_number', $validated['deed_number'])
            ->whereYear('deed_date', Carbon::parse($validated['deed_date'])->year)
            ->exists();

        if ($sameNumber) {
            return back()
                ->withInput()
                ->withErrors(['deed_number' => 'Nomor akta sudah pernah dipakai pada kategori dan tahun yang sama. Mohon cek ulang agar tidak terjadi penomoran ganda.']);
        }

        $similarParties = DB::table('deed_numberings')
            ->where('normalized_parties', $normalizedParties)
            ->whereYear('deed_date', Carbon::parse($validated['deed_date'])->year)
            ->latest('deed_date')
            ->first();

        $deedNumberingId = DB::table('deed_numberings')->insertGetId([
            'category' => $validated['category'],
            'serial_number' => $validated['serial_number'] ?? null,
            'deed_number' => $validated['deed_number'],
            'monthly_number' => $validated['monthly_number'] ?? null,
            'deed_title' => $validated['deed_title'],
            'deed_date' => $validated['deed_date'],
            'time_start' => $validated['time_start'] ?? null,
            'time_end' => $validated['time_end'] ?? null,
            'party_primary' => $validated['party_primary'],
            'party_secondary' => $validated['party_secondary'] ?? null,
            'letter_date' => $validated['letter_date'] ?? null,
            'registered_date' => $validated['registered_date'] ?? null,
            'instrument_date' => $validated['instrument_date'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'normalized_parties' => $normalizedParties,
            'note' => $validated['note'] ?? null,
            'extra_data' => json_encode(collect($validated['extra'] ?? [])->filter(fn ($value) => filled($value))->all(), JSON_UNESCAPED_UNICODE),
            'created_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $message = 'Penomoran akta berhasil disimpan.';
        if ($similarParties) {
            $message .= ' Perhatian: ditemukan nama pihak yang sama pada nomor ' . $similarParties->deed_number . ' tanggal ' . Carbon::parse($similarParties->deed_date)->translatedFormat('d F Y') . '.';
        }

        $auditTrail->record($request, 'deed_number.created', 'success', 'deed_numbering', (string) $deedNumberingId, [
            'category' => $validated['category'],
            'deed_year' => Carbon::parse($validated['deed_date'])->year,
            'has_duplicate_number' => $sameNumber,
            'has_similar_parties' => (bool) $similarParties,
        ]);

        return redirect()
            ->route('admin.dashboard', ['open' => 'deed-numbering'])
            ->with('admin_message', $message);
    }

    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'party_primary' => ['nullable', 'string', 'max:180'],
            'party_secondary' => ['nullable', 'string', 'max:180'],
            'deed_number' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'in:notary,protest,legalization,waarmerking,ppat'],
        ]);

        $parties = $this->normalizePartyLines($validated['party_primary'] ?? '')
            ->merge($this->normalizePartyLines($validated['party_secondary'] ?? ''))
            ->filter()
            ->sort()
            ->implode(' | ');

        $query = DB::table('deed_numberings')
            ->select('category', 'deed_number', 'deed_title', 'deed_date', 'party_primary', 'party_secondary')
            ->latest('deed_date')
            ->limit(6);

        if ($parties !== '') {
            $query->where('normalized_parties', $parties);
        } elseif (! empty($validated['deed_number'])) {
            $query->where('deed_number', $validated['deed_number']);
            if (! empty($validated['category'])) {
                $query->where('category', $validated['category']);
            }
        } else {
            return response()->json(['matches' => []]);
        }

        return response()->json(['matches' => $query->get()]);
    }

    private function normalizePartyLines($value)
    {
        return collect(preg_split('/\R+/', (string) $value))
            ->map(fn ($line) => preg_replace('/^\s*\d+[\.\)]\s*/', '', $line))
            ->map(fn ($line) => trim(preg_replace('/\s+/', ' ', mb_strtolower((string) $line))))
            ->filter();
    }
}
