<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $applications = DB::table('file_applications')
            ->leftJoin('office_services', 'office_services.id', '=', 'file_applications.office_service_id')
            ->where('file_applications.user_id', $user->id)
            ->select('file_applications.*', 'office_services.name as service_name')
            ->latest('file_applications.created_at')
            ->get();

        $applicationIds = $applications->pluck('id');

        $latestPublicNotes = DB::table('file_progress_steps')
            ->whereIn('file_application_id', $applicationIds)
            ->whereNotNull('public_note')
            ->select('file_application_id', 'public_note', 'created_at', 'updated_at')
            ->orderBy('file_application_id')
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('file_application_id')
            ->map(fn ($steps) => $steps->first()?->public_note);

        $applications->transform(function ($application) use ($latestPublicNotes) {
            $application->latest_public_note = $latestPublicNotes->get($application->id);

            return $application;
        });

        $documentRequests = DB::table('document_requests')
            ->join('file_applications', 'file_applications.id', '=', 'document_requests.file_application_id')
            ->leftJoin('office_services', 'office_services.id', '=', 'file_applications.office_service_id')
            ->leftJoin('application_documents', 'application_documents.id', '=', 'document_requests.application_document_id')
            ->where('file_applications.user_id', $user->id)
            ->select(
                'document_requests.*',
                'file_applications.file_number',
                'office_services.name as service_name',
                'application_documents.original_name',
                'application_documents.status as document_status'
            )
            ->latest('document_requests.created_at')
            ->get();

        $appointments = DB::table('appointments')
            ->where('user_id', $user->id)
            ->latest('appointment_date')
            ->orderBy('appointment_time')
            ->get();

        $officeServices = DB::table('office_services')
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['name', 'category'])
            ->groupBy('category')
            ->map(fn ($items) => $items->pluck('name')->values())
            ->toArray();

        $upcomingAppointment = $appointments
            ->whereIn('status', ['pending', 'requested', 'approved', 'alternative_proposed', 'rescheduled'])
            ->where('appointment_date', '>=', now()->toDateString())
            ->sortBy([['appointment_date', 'asc'], ['appointment_time', 'asc']])
            ->first();

        $stats = [
            'total' => $applications->count(),
            'inProcess' => $applications->where('status', 'in_process')->count(),
            'completed' => $applications->where('status', 'completed')->count(),
            'waitingDocuments' => $documentRequests->whereIn('status', ['pending', 'rejected'])->count(),
            'upcomingAppointments' => $appointments
                ->whereIn('status', ['pending', 'requested', 'approved', 'alternative_proposed', 'rescheduled'])
                ->where('appointment_date', '>=', now()->toDateString())
                ->count(),
        ];

        $notifications = $user->notifications()
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($notification) {
                $data = $notification->data ?? [];

                return [
                    'id' => $notification->id,
                    'section' => str_contains((string) $notification->type, 'document') ? 'documents' : (str_contains((string) $notification->type, 'appointment') ? 'appointments' : 'applications'),
                    'color' => $notification->read_at ? 'blue' : 'amber',
                    'title' => $data['title'] ?? 'Notifikasi',
                    'description' => $data['body'] ?? '-',
                    'time' => optional($notification->created_at)?->diffForHumans() ?? '-',
                    'read_at' => $notification->read_at,
                    'url' => $data['url'] ?? null,
                ];
            })
            ->values();

        $unreadNotificationsCount = $user->unreadNotifications()->count();

        return view('user.dashboard', compact(
            'applications',
            'documentRequests',
            'appointments',
            'upcomingAppointment',
            'officeServices',
            'stats',
            'notifications',
            'unreadNotificationsCount'
        ));
    }
}
