<?php

namespace App\Http\Controllers\Notaris;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\FileApplication;
use App\Services\AuditTrailService;
use App\Services\DatabaseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AppointmentController extends Controller
{
    public function approve(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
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

        if ($appointment->user) {
            $notifications->notify(
                $appointment->user,
                'appointment.approved',
                'Jadwal disetujui notaris',
                "{$appointment->title} disetujui untuk {$appointment->appointment_date?->format('d/m/Y')} {$appointment->appointment_time}.",
                route('user.dashboard', ['open' => 'appointments'], false),
                ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
            );
        }

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Jadwal berhasil di-ACC.');
    }

    public function alternative(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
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

        if ($appointment->user) {
            $notifications->notify(
                $appointment->user,
                'appointment.alternative_proposed',
                'Jadwal alternatif diajukan',
                "Silakan konfirmasi jadwal alternatif untuk {$appointment->title}.",
                route('user.dashboard', ['open' => 'appointments'], false),
                ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
            );
        }

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Alternatif jadwal berhasil dikirim.');
    }

    public function store(Request $request, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'file_application_id' => ['nullable', 'integer', 'exists:file_applications,id'],
            'file' => ['nullable', 'string', 'max:120'],
            'client' => ['nullable', 'string', 'max:160'],
            'agenda' => ['required', 'string', 'max:180'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'mode' => ['required', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $mode = $this->normalizeMode($validated['mode']);
        $application = $this->resolveApplication($validated);
        $timeVariants = [
            $validated['time'],
            strlen($validated['time']) === 5 ? $validated['time'].':00' : substr($validated['time'], 0, 5),
        ];

        $isBooked = Appointment::query()
            ->whereDate('appointment_date', $validated['date'])
            ->whereIn('appointment_time', array_unique($timeVariants))
            ->where('mode', $mode)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->exists();

        if ($isBooked) {
            return back()
                ->withInput()
                ->withErrors(['time' => 'Jadwal pada tanggal, jam, dan mode tersebut sudah terisi.']);
        }

        $appointment = Appointment::create([
            'file_application_id' => $application?->id,
            'user_id' => $application?->user_id,
            'title' => $validated['agenda'],
            'appointment_date' => $validated['date'],
            'appointment_time' => $validated['time'],
            'mode' => $mode,
            'status' => AppointmentStatus::Approved->value,
            'feedback' => $this->buildFeedback($validated),
            'approved_by' => $request->user()->id,
        ]);

        $auditTrail->record($request, 'appointment.created', 'success', 'appointment', (string) $appointment->id, [
            'file_application_id' => $appointment->file_application_id,
            'old_status' => null,
            'new_status' => AppointmentStatus::Approved->value,
            'created_by_notary' => true,
        ]);

        if ($appointment->user) {
            $notifications->notify(
                $appointment->user,
                'appointment.created',
                'Jadwal dibuat notaris',
                "{$appointment->title} dijadwalkan oleh notaris.",
                route('user.dashboard', ['open' => 'appointments'], false),
                ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
            );
        }

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Jadwal manual berhasil disimpan.');
    }

    public function reject(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        abort_if(in_array(AppointmentStatus::normalize($appointment->status), [AppointmentStatus::Cancelled->value, AppointmentStatus::Completed->value], true), 403);

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'max:1000'],
        ]);

        $oldStatus = $appointment->status;

        $appointment->update([
            'status' => AppointmentStatus::Rejected->value,
            'approved_by' => $request->user()->id,
            'feedback' => $validated['feedback'],
        ]);

        $auditTrail->record($request, 'appointment.rejected', 'success', 'appointment', (string) $appointment->id, [
            'file_application_id' => $appointment->file_application_id,
            'old_status' => $oldStatus,
            'new_status' => AppointmentStatus::Rejected->value,
        ]);

        if ($appointment->user) {
            $notifications->notify(
                $appointment->user,
                'appointment.rejected',
                'Jadwal ditolak notaris',
                "{$appointment->title} ditolak. Silakan pilih jadwal lain.",
                route('user.dashboard', ['open' => 'appointments'], false),
                ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
            );
        }

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Jadwal berhasil ditolak.');
    }

    public function cancel(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldStatus = $appointment->status;

        $appointment->update([
            'status' => AppointmentStatus::Cancelled->value,
            'approved_by' => $request->user()->id,
            'feedback' => $validated['note'] ?: 'Jadwal dibatalkan oleh notaris.',
        ]);

        $auditTrail->record($request, 'appointment.cancelled', 'success', 'appointment', (string) $appointment->id, [
            'file_application_id' => $appointment->file_application_id,
            'old_status' => $oldStatus,
            'new_status' => AppointmentStatus::Cancelled->value,
        ]);

        if ($appointment->user) {
            $notifications->notify(
                $appointment->user,
                'appointment.cancelled',
                'Jadwal dibatalkan notaris',
                "{$appointment->title} dibatalkan oleh notaris.",
                route('user.dashboard', ['open' => 'appointments'], false),
                ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
            );
        }

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Jadwal berhasil dibatalkan.');
    }

    public function complete(Request $request, Appointment $appointment, AuditTrailService $auditTrail, DatabaseNotificationService $notifications): RedirectResponse
    {
        abort_unless(AppointmentStatus::normalize($appointment->status) === AppointmentStatus::Approved->value, 403);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $appointment->status;

        $appointment->update([
            'status' => AppointmentStatus::Completed->value,
            'approved_by' => $request->user()->id,
            'feedback' => ($validated['note'] ?? null) ?: ($appointment->feedback ?: 'Jadwal telah selesai.'),
        ]);

        $auditTrail->record($request, 'appointment.completed', 'success', 'appointment', (string) $appointment->id, [
            'file_application_id' => $appointment->file_application_id,
            'old_status' => $oldStatus,
            'new_status' => AppointmentStatus::Completed->value,
        ]);

        if ($appointment->user) {
            $notifications->notify(
                $appointment->user,
                'appointment.completed',
                'Jadwal selesai',
                "{$appointment->title} telah ditandai selesai.",
                route('user.dashboard', ['open' => 'appointments'], false),
                ['appointment_id' => $appointment->id, 'file_application_id' => $appointment->file_application_id],
            );
        }

        return redirect()
            ->route('notaris.dashboard', ['open' => 'schedule'])
            ->with('schedule_message', 'Jadwal berhasil ditandai selesai.');
    }

    private function resolveApplication(array $validated): ?FileApplication
    {
        if (! empty($validated['file_application_id'])) {
            return FileApplication::find($validated['file_application_id']);
        }

        if (empty($validated['file'])) {
            return null;
        }

        $reference = trim($validated['file']);

        return FileApplication::query()
            ->where('file_number', $reference)
            ->orWhere('tracking_code', $reference)
            ->when(Schema::hasColumn('file_applications', 'application_number'), function ($query) use ($reference) {
                $query->orWhere('application_number', $reference);
            })
            ->first();
    }

    private function normalizeMode(string $mode): string
    {
        return match (strtolower(trim($mode))) {
            'online', 'online meeting' => 'online',
            'phone', 'telepon', 'telepon/whatsapp', 'whatsapp' => 'phone',
            default => 'office',
        };
    }

    private function buildFeedback(array $validated): ?string
    {
        $parts = array_filter([
            ! empty($validated['client']) ? 'Klien: ' . $validated['client'] : null,
            $validated['note'] ?? null,
        ]);

        return $parts ? implode("\n", $parts) : 'Jadwal manual dibuat oleh notaris.';
    }
}
