<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();

        $applications = DB::table('file_applications')
            ->leftJoin('users', 'users.id', '=', 'file_applications.user_id')
            ->leftJoin('office_services', 'office_services.id', '=', 'file_applications.office_service_id')
            ->select('file_applications.*', 'users.name as client_name', 'office_services.name as service_name')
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

        $today = now()->toDateString();
        $attendance = DB::table('staff_attendances')
            ->where('user_id', $admin->id)
            ->whereDate('attendance_date', $today)
            ->first();

        $attendanceToday = DB::table('staff_attendances')
            ->whereDate('attendance_date', $today)
            ->get();

        $activeStaffCount = DB::table('users')
            ->whereIn('role', ['admin', 'staff'])
            ->where('status', 'active')
            ->count();

        $stats = [
            'totalTransactions' => $applications->count(),
            'inProcess' => $applications->where('status', 'in_process')->count(),
            'pendingSchedules' => $appointments->whereIn('status', ['pending', 'requested'])->count(),
            'waitingDocuments' => $documentRequests->whereIn('status', ['pending', 'rejected'])->count(),
            'late' => $applications
                ->filter(fn ($application) => in_array($application->status, ['submitted', 'in_process', 'waiting_client', 'waiting_document'], true)
                    && $application->updated_at
                    && Carbon::parse($application->updated_at)->lt(now()->subDays(7)))
                ->count(),
            'staffPresentToday' => $attendanceToday->where('status', 'present')->count(),
            'activeStaff' => $activeStaffCount,
        ];

        $lateApplications = $applications
            ->filter(fn ($application) => in_array($application->status, ['submitted', 'in_process', 'waiting_client', 'waiting_document'], true)
                && $application->updated_at
                && Carbon::parse($application->updated_at)->lt(now()->subDays(7)))
            ->values();

        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();
        $approvedThisWeek = $appointments->filter(fn ($appointment) => $appointment->status === 'approved'
            && Carbon::parse($appointment->appointment_date)->between($weekStart, $weekEnd));

        $deedNumberings = DB::table('deed_numberings')
            ->leftJoin('users', 'users.id', '=', 'deed_numberings.created_by')
            ->select('deed_numberings.*', 'users.name as staff_name')
            ->whereYear('deed_numberings.deed_date', now()->year)
            ->whereMonth('deed_numberings.deed_date', now()->month)
            ->latest('deed_numberings.deed_date')
            ->latest('deed_numberings.created_at')
            ->get();

        $deedStats = [
            'monthTotal' => $deedNumberings->count(),
            'notary' => $deedNumberings->where('category', 'notary')->count(),
            'protest' => $deedNumberings->where('category', 'protest')->count(),
            'legalization' => $deedNumberings->where('category', 'legalization')->count(),
            'waarmerking' => $deedNumberings->where('category', 'waarmerking')->count(),
            'ppat' => $deedNumberings->where('category', 'ppat')->count(),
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

        return view('admin.dashboard', compact(
            'admin',
            'applications',
            'documentRequests',
            'appointments',
            'attendance',
            'attendanceToday',
            'approvedThisWeek',
            'weekStart',
            'weekEnd',
            'deedNumberings',
            'deedStats',
            'stats',
            'lateApplications',
            'alerts'
        ));
    }
}
