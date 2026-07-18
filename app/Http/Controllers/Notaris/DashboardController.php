<?php

namespace App\Http\Controllers\Notaris;

use App\Http\Controllers\Controller;
use App\Services\ApplicationTimelineService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ApplicationTimelineService $timelineService): View
    {
        $applications = DB::table('file_applications')
            ->leftJoin('users', 'users.id', '=', 'file_applications.user_id')
            ->leftJoin('office_services', 'office_services.id', '=', 'file_applications.office_service_id')
            ->select(
                'file_applications.*',
                'users.name as client_name',
                'office_services.name as service_name'
            )
            ->latest('file_applications.created_at')
            ->get();

        $documentRequests = DB::table('document_requests')
            ->join('file_applications', 'file_applications.id', '=', 'document_requests.file_application_id')
            ->leftJoin('users', 'users.id', '=', 'file_applications.user_id')
            ->select('document_requests.*', 'file_applications.file_number', 'users.name as client_name')
            ->latest('document_requests.created_at')
            ->get();

        $appointments = DB::table('appointments')
            ->leftJoin('users', 'users.id', '=', 'appointments.user_id')
            ->leftJoin('file_applications', 'file_applications.id', '=', 'appointments.file_application_id')
            ->select('appointments.*', 'users.name as client_name', 'file_applications.file_number')
            ->orderBy('appointments.appointment_date')
            ->orderBy('appointments.appointment_time')
            ->get();

        $staff = DB::table('users')
            ->whereIn('role', ['admin', 'staff'])
            ->orderBy('status')
            ->orderBy('name')
            ->get();

        $today = now()->toDateString();
        $attendanceToday = DB::table('staff_attendances')
            ->leftJoin('users', 'users.id', '=', 'staff_attendances.user_id')
            ->whereDate('attendance_date', $today)
            ->select('staff_attendances.*', 'users.name as staff_name')
            ->get();

        $lateApplications = $timelineService->lateApplications($applications);

        $stats = [
            'totalTransactions' => $applications->count(),
            'inProcess' => $applications->where('status', 'in_process')->count(),
            'pendingSchedules' => $appointments->whereIn('status', ['pending', 'requested'])->count(),
            'waitingDocuments' => $documentRequests->whereIn('status', ['pending', 'rejected'])->count(),
            'staffPresentToday' => $attendanceToday->where('status', 'present')->count(),
            'pendingStaff' => $staff->where('approval_status', 'pending')->count(),
            'activeStaff' => $staff->where('status', 'active')->count(),
        ];

        $alerts = collect()
            ->merge($lateApplications->map(fn ($application) => [
                'type' => 'late',
                'title' => $application->file_number,
                'description' => ($application->client_name ?? '-') . ' · ' . ($application->service_name ?? 'Layanan belum dipilih'),
            ]))
            ->merge($appointments->whereIn('status', ['pending', 'requested'])->map(fn ($appointment) => [
                'type' => 'schedule',
                'title' => $appointment->title,
                'description' => ($appointment->client_name ?? '-') . ' · ' . Carbon::parse($appointment->appointment_date)->translatedFormat('d F Y'),
            ]))
            ->merge($documentRequests->whereIn('status', ['pending', 'rejected'])->map(fn ($document) => [
                'type' => 'documents',
                'title' => $document->file_number,
                'description' => $document->document_name . ' · ' . ($document->client_name ?? '-'),
            ]))
            ->take(10)
            ->values();

        return view('notaris.dashboard', compact(
            'applications',
            'documentRequests',
            'appointments',
            'staff',
            'attendanceToday',
            'stats',
            'lateApplications',
            'alerts'
        ));
    }
}
