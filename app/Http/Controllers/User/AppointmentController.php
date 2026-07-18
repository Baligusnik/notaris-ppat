<?php

namespace App\Http\Controllers\User;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\FileApplication;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function store(Request $request, AuditTrailService $auditTrail): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'mode' => ['required', 'in:office,online,phone'],
            'note' => ['nullable', 'string', 'max:1000'],
            'file_application_id' => ['nullable', 'integer', 'exists:file_applications,id'],
        ]);

        $user = $request->user();
        $application = null;

        if (! empty($validated['file_application_id'])) {
            $application = FileApplication::query()
                ->where('id', $validated['file_application_id'])
                ->where('user_id', $user->id)
                ->firstOrFail();

            abort_if($application->status === 'cancelled', 403);
        }

        $isBooked = Appointment::query()
            ->where('appointment_date', $validated['appointment_date'])
            ->where('appointment_time', $validated['appointment_time'])
            ->where('mode', $validated['mode'])
            ->whereNotIn('status', [AppointmentStatus::Rejected->value, AppointmentStatus::Cancelled->value])
            ->exists();

        if ($isBooked) {
            return back()
                ->withInput()
                ->withErrors(['appointment_time' => 'Jadwal pada tanggal, jam, dan mode tersebut sudah terisi. Silakan pilih waktu lain.']);
        }

        $appointment = DB::transaction(fn () => Appointment::create([
            'file_application_id' => $application?->id,
            'user_id' => $user->id,
            'title' => $validated['title'],
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $validated['appointment_time'],
            'mode' => $validated['mode'],
            'status' => AppointmentStatus::Pending->value,
            'feedback' => $validated['note'] ?? null,
        ]));

        $auditTrail->record(
            $request,
            'appointment.created',
            'success',
            'appointment',
            (string) $appointment->id,
            [
                'file_application_id' => $appointment->file_application_id,
                'old_status' => null,
                'new_status' => AppointmentStatus::Pending->value,
                'mode' => $appointment->mode,
            ],
        );

        return redirect()
            ->route('user.dashboard', ['open' => 'appointments'])
            ->with('appointment_saved', 'Permintaan jadwal berhasil dikirim dan menunggu konfirmasi admin.');
    }
}
