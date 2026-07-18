<?php

use App\Http\Controllers\Admin\FileApplicationController as AdminFileApplicationController;
use App\Http\Controllers\Admin\FileProgressController;
use App\Http\Controllers\Admin\DocumentRequestController;
use App\Http\Controllers\Admin\ApplicationDocumentController;
use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeedNumberingController;
use App\Http\Controllers\Admin\RepertoriumController;
use App\Http\Controllers\Admin\RepertoriumExportController;
use App\Http\Controllers\Admin\OperationalReportController;
use App\Http\Controllers\Admin\RepertoriumReportController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Notaris\AppointmentController as NotarisAppointmentController;
use App\Http\Controllers\Notaris\AuditTrailController as NotarisAuditTrailController;
use App\Http\Controllers\Notaris\DashboardController as NotarisDashboardController;
use App\Http\Controllers\Notaris\RepertoriumPeriodController;
use App\Http\Controllers\Notaris\StaffApprovalController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileSessionController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\User\AppointmentController as UserAppointmentController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\FileApplicationController;
use App\Http\Controllers\User\DocumentRequestUploadController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/public.php';
require __DIR__.'/auth.php';
require __DIR__.'/maintenance.php';

Route::get('/dashboard/user', [UserDashboardController::class, 'index'])
    ->middleware(['auth', 'role:user'])
    ->name('user.dashboard');

Route::get('/dashboard/user/pendaftaran', [FileApplicationController::class, 'create'])
    ->middleware(['auth', 'role:user'])
    ->name('user.dashboard.registration');

Route::get('/dashboard/user/applications', [FileApplicationController::class, 'index'])
    ->middleware(['auth', 'role:user'])
    ->name('user.applications.index');

Route::post('/dashboard/user/applications', [FileApplicationController::class, 'store'])
    ->middleware(['auth', 'role:user'])
    ->name('user.applications.store');

Route::get('/dashboard/user/applications/{fileApplication}', [FileApplicationController::class, 'show'])
    ->middleware(['auth', 'role:user'])
    ->name('user.applications.show');

Route::post('/dashboard/user/document-requests/{documentRequest}/upload', [DocumentRequestUploadController::class, 'store'])
    ->middleware(['auth', 'role:user'])
    ->name('user.document-requests.upload');

Route::get('/documents/{applicationDocument}/preview', [DocumentController::class, 'preview'])
    ->middleware(['auth', 'throttle:120,1'])
    ->name('documents.preview');

Route::get('/documents/{applicationDocument}/download', [DocumentController::class, 'download'])
    ->middleware(['auth', 'throttle:80,1'])
    ->name('documents.download');

Route::post('/dashboard/user/appointments', [UserAppointmentController::class, 'store'])
    ->middleware(['auth', 'role:user'])
    ->name('user.appointments.store');

Route::post('/dashboard/user/appointments/{appointment}/accept-alternative', [UserAppointmentController::class, 'acceptAlternative'])
    ->middleware(['auth', 'role:user'])
    ->name('user.appointments.accept-alternative');

Route::post('/dashboard/user/appointments/{appointment}/decline-alternative', [UserAppointmentController::class, 'declineAlternative'])
    ->middleware(['auth', 'role:user'])
    ->name('user.appointments.decline-alternative');

Route::post('/dashboard/user/appointments/{appointment}/cancel', [UserAppointmentController::class, 'cancel'])
    ->middleware(['auth', 'role:user'])
    ->name('user.appointments.cancel');

Route::get('/profile', [ProfileController::class, 'show'])
    ->middleware(['auth'])
    ->name('profile.show');

Route::get('/profile/sessions', [ProfileSessionController::class, 'index'])
    ->middleware(['auth'])
    ->name('profile.sessions.index');

Route::post('/profile/sessions/{session}/revoke', [ProfileSessionController::class, 'revoke'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('profile.sessions.revoke');

Route::post('/profile/sessions/revoke-others', [ProfileSessionController::class, 'revokeOthers'])
    ->middleware(['auth', 'throttle:5,1'])
    ->name('profile.sessions.revoke-others');

Route::patch('/profile', [ProfileController::class, 'update'])
    ->middleware(['auth'])
    ->name('profile.update');

Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
    ->middleware(['auth'])
    ->name('profile.password.update');

Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])
    ->middleware(['auth'])
    ->name('notifications.read');

Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])
    ->middleware(['auth'])
    ->name('notifications.read-all');

Route::get('/dashboard/admin', [DashboardController::class, 'index'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.dashboard');

Route::get('/dashboard/admin/applications/{fileApplication}', [AdminFileApplicationController::class, 'show'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.applications.show');

Route::post('/dashboard/admin/applications/{fileApplication}/progress', [FileProgressController::class, 'store'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.applications.progress.store');

Route::post('/dashboard/admin/applications/{fileApplication}/document-requests', [DocumentRequestController::class, 'store'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.applications.document-requests.store');

Route::post('/dashboard/admin/document-requests/{documentRequest}/cancel', [DocumentRequestController::class, 'cancel'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.document-requests.cancel');

Route::post('/dashboard/admin/documents/{applicationDocument}/approve', [ApplicationDocumentController::class, 'approve'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.documents.approve');

Route::post('/dashboard/admin/documents/{applicationDocument}/reject', [ApplicationDocumentController::class, 'reject'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.documents.reject');

Route::post('/dashboard/admin/deed-numberings', [DeedNumberingController::class, 'store'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.deed-numberings.store');

Route::post('/dashboard/admin/deed-numberings/check', [DeedNumberingController::class, 'check'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.deed-numberings.check');

Route::get('/dashboard/admin/repertorium', [RepertoriumController::class, 'index'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.index');

Route::get('/dashboard/admin/repertorium/reports', [RepertoriumReportController::class, 'index'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.reports.index');

Route::post('/dashboard/admin/repertorium/reports/monthly/exports/pdf', [RepertoriumReportController::class, 'exportMonthlyPdf'])
    ->middleware(['auth', 'role:admin,staff,notary', 'throttle:6,1'])
    ->name('admin.repertorium.reports.monthly.pdf');

Route::post('/dashboard/admin/repertorium/reports/monthly/exports/excel', [RepertoriumReportController::class, 'exportMonthlyExcel'])
    ->middleware(['auth', 'role:admin,staff,notary', 'throttle:6,1'])
    ->name('admin.repertorium.reports.monthly.excel');

Route::post('/dashboard/admin/repertorium/reports/annual/exports/pdf', [RepertoriumReportController::class, 'exportAnnualPdf'])
    ->middleware(['auth', 'role:admin,staff,notary', 'throttle:6,1'])
    ->name('admin.repertorium.reports.annual.pdf');

Route::post('/dashboard/admin/repertorium/reports/annual/exports/excel', [RepertoriumReportController::class, 'exportAnnualExcel'])
    ->middleware(['auth', 'role:admin,staff,notary', 'throttle:6,1'])
    ->name('admin.repertorium.reports.annual.excel');

Route::get('/dashboard/admin/repertorium/archive', [RepertoriumController::class, 'archive'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.archive');

Route::get('/dashboard/admin/repertorium/periods/{period}/preview', [RepertoriumExportController::class, 'preview'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.periods.preview');

Route::post('/dashboard/admin/repertorium/periods/{period}/exports/pdf', [RepertoriumExportController::class, 'exportPdf'])
    ->middleware(['auth', 'role:admin,staff,notary', 'throttle:6,1'])
    ->name('admin.repertorium.exports.pdf');

Route::post('/dashboard/admin/repertorium/periods/{period}/exports/excel', [RepertoriumExportController::class, 'exportExcel'])
    ->middleware(['auth', 'role:admin,staff,notary', 'throttle:6,1'])
    ->name('admin.repertorium.exports.excel');

Route::get('/dashboard/admin/repertorium/exports/{export}/download', [RepertoriumExportController::class, 'download'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.exports.download');

Route::get('/dashboard/admin/repertorium/exports', [RepertoriumExportController::class, 'index'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.exports.index');

Route::get('/dashboard/admin/repertorium/{period}', [RepertoriumController::class, 'show'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.show');

Route::post('/dashboard/admin/repertorium/periods/{period}/entries', [RepertoriumController::class, 'storeEntry'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.entries.store');

Route::patch('/dashboard/admin/repertorium/entries/{entry}', [RepertoriumController::class, 'update'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.entries.update');

Route::delete('/dashboard/admin/repertorium/entries/{entry}', [RepertoriumController::class, 'destroy'])
    ->middleware(['auth', 'role:admin,staff,notary'])
    ->name('admin.repertorium.entries.destroy');

Route::post('/dashboard/admin/attendance', [AttendanceController::class, 'store'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.attendance.store');

Route::post('/dashboard/admin/appointments/{appointment}/approve', [AppointmentController::class, 'approve'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.appointments.approve');

Route::post('/dashboard/admin/appointments/{appointment}/reject', [AppointmentController::class, 'reject'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.appointments.reject');

Route::post('/dashboard/admin/appointments/{appointment}/alternative', [AppointmentController::class, 'alternative'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.appointments.alternative');

Route::post('/dashboard/admin/appointments', [AppointmentController::class, 'store'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.appointments.store');

Route::post('/dashboard/admin/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.appointments.cancel');

Route::post('/dashboard/admin/appointments/{appointment}/complete', [AppointmentController::class, 'complete'])
    ->middleware(['auth', 'role:admin,staff'])
    ->name('admin.appointments.complete');

Route::get('/dashboard/admin/operational-reports', [OperationalReportController::class, 'index'])
    ->middleware(['auth', 'role:admin,notary'])
    ->name('admin.operational-reports.index');

Route::post('/dashboard/admin/operational-reports/monthly/pdf', [OperationalReportController::class, 'exportMonthlyPdf'])
    ->middleware(['auth', 'role:admin,notary', 'throttle:6,1'])
    ->name('admin.operational-reports.monthly.pdf');

Route::post('/dashboard/admin/operational-reports/monthly/excel', [OperationalReportController::class, 'exportMonthlyExcel'])
    ->middleware(['auth', 'role:admin,notary', 'throttle:6,1'])
    ->name('admin.operational-reports.monthly.excel');

Route::post('/dashboard/admin/operational-reports/annual/pdf', [OperationalReportController::class, 'exportAnnualPdf'])
    ->middleware(['auth', 'role:admin,notary', 'throttle:6,1'])
    ->name('admin.operational-reports.annual.pdf');

Route::post('/dashboard/admin/operational-reports/annual/excel', [OperationalReportController::class, 'exportAnnualExcel'])
    ->middleware(['auth', 'role:admin,notary', 'throttle:6,1'])
    ->name('admin.operational-reports.annual.excel');

Route::post('/dashboard/admin/operational-reports/staff/pdf', [OperationalReportController::class, 'exportStaffPdf'])
    ->middleware(['auth', 'role:admin,notary', 'throttle:6,1'])
    ->name('admin.operational-reports.staff.pdf');

Route::post('/dashboard/admin/operational-reports/staff/excel', [OperationalReportController::class, 'exportStaffExcel'])
    ->middleware(['auth', 'role:admin,notary', 'throttle:6,1'])
    ->name('admin.operational-reports.staff.excel');

Route::get('/dashboard/admin/operational-reports/exports/{export}/download', [OperationalReportController::class, 'download'])
    ->middleware(['auth', 'role:admin,notary'])
    ->name('admin.operational-reports.download');

Route::get('/dashboard/notaris', [NotarisDashboardController::class, 'index'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.dashboard');

Route::get('/dashboard/notaris/audit-trails', [NotarisAuditTrailController::class, 'index'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.audit-trails.index');

Route::get('/dashboard/notaris/repertorium', [RepertoriumController::class, 'index'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.repertorium.index');

Route::get('/dashboard/notaris/repertorium/exports', [RepertoriumExportController::class, 'index'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.repertorium.exports.index');

Route::post('/dashboard/notaris/repertorium/periods', [RepertoriumPeriodController::class, 'store'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.repertorium.periods.store');

Route::post('/dashboard/notaris/repertorium/periods/{period}/lock', [RepertoriumPeriodController::class, 'lock'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.repertorium.periods.lock');

Route::post('/dashboard/notaris/repertorium/periods/{period}/unlock', [RepertoriumPeriodController::class, 'unlock'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.repertorium.periods.unlock');

Route::post('/dashboard/notaris/appointments/{appointment}/approve', [NotarisAppointmentController::class, 'approve'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.appointments.approve');

Route::post('/dashboard/notaris/appointments/{appointment}/reject', [NotarisAppointmentController::class, 'reject'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.appointments.reject');

Route::post('/dashboard/notaris/appointments/{appointment}/alternative', [NotarisAppointmentController::class, 'alternative'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.appointments.alternative');

Route::post('/dashboard/notaris/appointments', [NotarisAppointmentController::class, 'store'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.appointments.store');

Route::post('/dashboard/notaris/appointments/{appointment}/cancel', [NotarisAppointmentController::class, 'cancel'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.appointments.cancel');

Route::post('/dashboard/notaris/appointments/{appointment}/complete', [NotarisAppointmentController::class, 'complete'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.appointments.complete');

Route::post('/dashboard/notaris/applications/{fileApplication}/document-requests', [DocumentRequestController::class, 'store'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.applications.document-requests.store');

Route::post('/dashboard/notaris/staff/{staff}/approve', [StaffApprovalController::class, 'approve'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.staff.approve');

Route::post('/dashboard/notaris/staff/{staff}/reject', [StaffApprovalController::class, 'reject'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.staff.reject');

Route::post('/dashboard/notaris/staff/{staff}/block', [StaffApprovalController::class, 'block'])
    ->middleware(['auth', 'role:notary'])
    ->name('notaris.staff.block');

Route::post('/contact-email', [ContactController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('contact.email');

Route::get('/auth/{provider}/redirect', [SocialLoginController::class, 'redirect'])
    ->name('auth.social.redirect');
Route::post('/register/check-notary', [RegisterController::class, 'checkNotary'])
    ->middleware('throttle:20,1')
    ->name('register.check-notary');

