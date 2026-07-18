<?php

namespace App\Http\Controllers\User;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\FileApplication;
use App\Services\AuditTrailService;
use App\Services\DatabaseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function store(Request $request, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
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

        $notifications->notifyMany(
            $notifications->internalRecipients(),
            'appointment.created',
            'Permintaan jadwal baru',
            "{$user->name} meminta jadwal {$appointment->title}.",
            route('admin.dashboard', ['open' => 'schedule'], false),
            ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
        );

        return redirect()
            ->route('user.dashboard', ['open' => 'appointments'])
            ->with('appointment_saved', 'Permintaan jadwal berhasil dikirim dan menunggu konfirmasi admin.');
    }

    public function acceptAlternative(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $this->ensureOwner($request, $appointment);
        abort_unless(AppointmentStatus::normalize($appointment->status) === AppointmentStatus::AlternativeProposed->value, 403);
        abort_if($appointment->appointment_date?->lt(now()->startOfDay()), 403);

        $oldStatus = $appointment->status;

        $appointment->update([
            'status' => AppointmentStatus::Approved->value,
            'feedback' => trim(($appointment->feedback ?: '')."\nClient menerima jadwal alternatif."),
        ]);

        $auditTrail->record($request, 'appointment.alternative_accepted', 'success', 'appointment', (string) $appointment->id, [
            'file_application_id' => $appointment->file_application_id,
            'old_status' => $oldStatus,
            'new_status' => AppointmentStatus::Approved->value,
        ]);

        $notifications->notifyMany(
            $notifications->internalRecipients(),
            'appointment.alternative_accepted',
            'Client menerima jadwal alternatif',
            "{$request->user()->name} menerima jadwal alternatif.",
            route('admin.dashboard', ['open' => 'schedule'], false),
            ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
        );

        return redirect()
            ->route('user.dashboard', ['open' => 'appointments'])
            ->with('appointment_saved', 'Jadwal alternatif berhasil diterima.');
    }

    public function declineAlternative(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $this->ensureOwner($request, $appointment);
        abort_unless(AppointmentStatus::normalize($appointment->status) === AppointmentStatus::AlternativeProposed->value, 403);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $appointment->status;

        $appointment->update([
            'status' => AppointmentStatus::Pending->value,
            'feedback' => trim(($appointment->feedback ?: '')."\nClient menolak jadwal alternatif. ".($validated['note'] ?? '')),
        ]);

        $auditTrail->record($request, 'appointment.alternative_declined', 'success', 'appointment', (string) $appointment->id, [
            'file_application_id' => $appointment->file_application_id,
            'old_status' => $oldStatus,
            'new_status' => AppointmentStatus::Pending->value,
        ]);

        $notifications->notifyMany(
            $notifications->internalRecipients(),
            'appointment.alternative_declined',
            'Client menolak jadwal alternatif',
            "{$request->user()->name} menolak jadwal alternatif.",
            route('admin.dashboard', ['open' => 'schedule'], false),
            ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
        );

        return redirect()
            ->route('user.dashboard', ['open' => 'appointments'])
            ->with('appointment_saved', 'Jadwal alternatif ditolak dan kembali menunggu konfirmasi.');
    }

    public function cancel(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $this->ensureOwner($request, $appointment);
        abort_unless(in_array(AppointmentStatus::normalize($appointment->status), [
            AppointmentStatus::Pending->value,
            AppointmentStatus::Approved->value,
            AppointmentStatus::AlternativeProposed->value,
        ], true), 403);
        abort_if($appointment->appointment_date?->lt(now()->startOfDay()), 403);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $appointment->status;

        $appointment->update([
            'status' => AppointmentStatus::Cancelled->value,
            'feedback' => $validated['note'] ?: 'Jadwal dibatalkan oleh client.',
        ]);

        $auditTrail->record($request, 'appointment.cancelled', 'success', 'appointment', (string) $appointment->id, [
            'file_application_id' => $appointment->file_application_id,
            'old_status' => $oldStatus,
            'new_status' => AppointmentStatus::Cancelled->value,
        ]);

        $notifications->notifyMany(
            $notifications->internalRecipients(),
            'appointment.cancelled',
            'Client membatalkan jadwal',
            "{$request->user()->name} membatalkan jadwal {$appointment->title}.",
            route('admin.dashboard', ['open' => 'schedule'], false),
            ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
        );

        return redirect()
            ->route('user.dashboard', ['open' => 'appointments'])
            ->with('appointment_saved', 'Jadwal berhasil dibatalkan.');
    }

    private function ensureOwner(Request $request, Appointment $appointment): void
    {
        abort_unless((int) $appointment->user_id === (int) $request->user()->id, 403);
    }
}
