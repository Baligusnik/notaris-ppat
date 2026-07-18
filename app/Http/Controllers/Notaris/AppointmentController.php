<?php

namespace App\Http\Controllers\Notaris;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function approve(Request $request, Appointment $appointment, AuditTrailService $auditTrail): RedirectResponse
    {
        abort_if(in_array(AppointmentStatus::normalize($appointment->status), [AppointmentStatus::Cancelled->value, AppointmentStatus::Completed->value], true), 403);

        $oldStatus = $appointment->status;

        $appointment->update([
            'status' => AppointmentStatus::Approved->value,
            'approved_by' => $request->user()->id,
            'feedback' => 'Jadwal disetujui oleh notaris.',
        ]);

        $auditTrail->record(
            $request,
            'appointment.approved',
            'success',
            'appointment',
            (string) $appointment->id,
            [
                'file_application_id' => $appointment->file_application_id,
                'old_status' => $oldStatus,
                'new_status' => AppointmentStatus::Approved->value,
                'approved_by' => $request->user()->id,
            ],
        );

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Jadwal berhasil di-ACC.');
    }

    public function alternative(Request $request, Appointment $appointment, AuditTrailService $auditTrail): RedirectResponse
    {
        abort_if(in_array(AppointmentStatus::normalize($appointment->status), [AppointmentStatus::Cancelled->value, AppointmentStatus::Completed->value], true), 403);

        $validated = $request->validate([
            'feedback' => ['nullable', 'string', 'max:1000'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'mode' => ['nullable', 'in:office,online,phone'],
        ]);

        $date = $validated['appointment_date'];
        $time = $validated['appointment_time'];
        $mode = $validated['mode'] ?? $appointment->mode;
        $timeVariants = [$time, strlen($time) === 5 ? $time.':00' : substr($time, 0, 5)];

        $isBooked = Appointment::query()
            ->whereKeyNot($appointment->id)
            ->whereDate('appointment_date', $date)
            ->whereIn('appointment_time', array_unique($timeVariants))
            ->where('mode', $mode)
            ->whereNotIn('status', [AppointmentStatus::Rejected->value, AppointmentStatus::Cancelled->value])
            ->exists();

        if ($isBooked) {
            return back()
                ->withInput()
                ->withErrors(['appointment_time' => 'Jadwal alternatif pada tanggal, jam, dan mode tersebut sudah terisi.']);
        }

        $oldStatus = $appointment->status;
        $oldSchedule = [
            'date' => $appointment->appointment_date?->toDateString(),
            'time' => $appointment->appointment_time,
            'mode' => $appointment->mode,
        ];

        $appointment->update([
            'appointment_date' => $date,
            'appointment_time' => $time,
            'mode' => $mode,
            'status' => AppointmentStatus::AlternativeProposed->value,
            'approved_by' => $request->user()->id,
            'feedback' => $validated['feedback'] ?? 'Slot jadwal penuh. Mohon pilih waktu alternatif.',
        ]);

        $auditTrail->record(
            $request,
            'appointment.alternative_proposed',
            'success',
            'appointment',
            (string) $appointment->id,
            [
                'file_application_id' => $appointment->file_application_id,
                'old_status' => $oldStatus,
                'new_status' => AppointmentStatus::AlternativeProposed->value,
                'old_schedule' => $oldSchedule,
                'new_schedule' => [
                    'date' => $date,
                    'time' => $time,
                    'mode' => $mode,
                ],
            ],
        );

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Alternatif jadwal berhasil dikirim.');
    }
}
