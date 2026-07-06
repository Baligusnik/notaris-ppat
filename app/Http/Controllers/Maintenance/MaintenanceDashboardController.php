<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Repositories\AuditEventRepository;
use App\Repositories\MaintenanceAuditLogRepository;
use App\Repositories\MaintenanceEmergencyRepository;
use App\Repositories\MaintenanceStorageScanRepository;
use App\Repositories\SystemBackupRepository;
use App\Services\AuditTrailService;
use App\Services\Maintenance\EmergencyModeService;
use App\Services\Maintenance\MaintenanceDashboardService;
use App\Services\SystemHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceDashboardController extends Controller
{
    public function __construct(
        private readonly AuditTrailService $auditTrail,
        private readonly SystemHealthService $systemHealth,
        private readonly AuditEventRepository $auditEvents,
        private readonly MaintenanceAuditLogRepository $maintenanceAuditLogs,
        private readonly SystemBackupRepository $backups,
        private readonly MaintenanceStorageScanRepository $storageScans,
        private readonly MaintenanceEmergencyRepository $emergency,
        private readonly EmergencyModeService $emergencyMode,
        private readonly MaintenanceDashboardService $maintenanceDashboard,
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);

        return $this->render($request, 'overview');
    }

    public function module(Request $request, string $module): View
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);
        abort_unless(array_key_exists($module, $this->modules()), 404);

        $this->auditTrail->record($request, 'soc.module.view', 'success', 'soc_module', $module);

        return $this->render($request, $module);
    }

    public function action(Request $request, string $module): RedirectResponse
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);
        abort_unless(array_key_exists($module, $this->modules()), 404);

        $validated = $request->validate([
            'action' => ['required', 'string', 'max:80'],
            'confirmation' => ['required', 'accepted'],
        ]);

        $this->auditTrail->record($request, 'soc.action.requested', 'blocked', 'soc_module', $module, [
            'action' => $validated['action'],
            'reason' => 'Sensitive action placeholder. Real executor not enabled yet.',
        ]);

        return back()->with('soc_notice', 'Aksi sensitif sudah tercatat di audit trail. Executor nyata belum diaktifkan agar sistem tetap aman.');
    }

    private function render(Request $request, string $activeModule): View
    {
        $modules = $this->modules();
        $health = $this->systemHealth->summary();
        $systemHealth = $this->maintenanceDashboard->getDashboardSummary();
        $auditLogs = $this->maintenanceAuditLogs->latestPaginated($activeModule === 'audit-trail' ? 25 : 10);

        return view('maintenance.dashboard', [
            'title' => 'System Operations Center',
            'activeModule' => $activeModule,
            'activeModuleMeta' => $modules[$activeModule],
            'modules' => $modules,
            'health' => $health,
            'database_status' => $systemHealth['database_status'],
            'database_driver' => config('database.default'),
            'storage_status' => $systemHealth['storage_status'],
            'storage_driver' => config('filesystems.default'),
            'backup_size' => $systemHealth['disk_usage']['backup_size'] ?? null,
            'laravel_version' => $health['laravel_version'],
            'php_version' => $health['php_version'],
            'app_env' => $health['app_env'],
            'app_debug' => $health['app_debug'],
            'cache_driver' => $health['cache_driver'],
            'session_driver' => $health['session_driver'],
            'auditLogs' => $auditLogs,
            'next_secure_steps' => $this->nextSecureSteps(),
            'quick_actions' => $this->quickActions(),
            'system_health' => $systemHealth,
            'auditEvents' => $this->auditEvents->latestPaginated($activeModule === 'audit-trail' ? 25 : 10),
            'backups' => $this->backups->latestPaginated(10),
            'latestStorageScan' => $this->storageScans->latest(),
            'emergencyState' => $this->emergency->current(),
            'emergencyEnabled' => $this->emergencyMode->isEnabled(),
            'quickActions' => $this->quickActions(),
        ]);
    }

    private function modules(): array
    {
        return [
            'overview' => ['icon' => '#', 'label' => 'Command Overview', 'desc' => 'Status ringkas, quick actions, dan prioritas operasional NOMS.'],
            'backup-manager' => ['icon' => 'B', 'label' => 'Backup Manager', 'desc' => 'Backup database, upload privat, dan konfigurasi aplikasi.'],
            'recovery-center' => ['icon' => 'R', 'label' => 'Recovery Center', 'desc' => 'Area pemulihan dengan konfirmasi berlapis dan audit wajib.'],
            'storage-manager' => ['icon' => 'S', 'label' => 'Storage Manager', 'desc' => 'Pantau disk, folder privat, cache view, dan ruang backup.'],
            'audit-trail' => ['icon' => 'A', 'label' => 'Audit Trail', 'desc' => 'Riwayat aktivitas sensitif yang dilakukan user berotoritas.'],
            'log-viewer' => ['icon' => 'L', 'label' => 'Log Viewer', 'desc' => 'Ringkasan log aplikasi untuk investigasi error.'],
            'queue-monitor' => ['icon' => 'Q', 'label' => 'Queue Monitor', 'desc' => 'Pantau koneksi queue dan pekerjaan latar belakang.'],
            'scheduler' => ['icon' => 'T', 'label' => 'Scheduler', 'desc' => 'Rencana tugas berkala seperti backup, audit, dan reminder.'],
            'database-tools' => ['icon' => 'D', 'label' => 'Database Tools', 'desc' => 'Kesehatan tabel utama dan utilitas database yang aman.'],
            'cache-manager' => ['icon' => 'C', 'label' => 'Cache Manager', 'desc' => 'Kontrol cache config, route, view, dan aplikasi.'],
            'security-center' => ['icon' => 'P', 'label' => 'Security Center', 'desc' => 'Role, re-authentication, session timeout, dan hardening akses.'],
            'emergency-mode' => ['icon' => '!', 'label' => 'Emergency Mode', 'desc' => 'Mode darurat untuk mengunci tindakan berisiko.'],
            'about-server' => ['icon' => 'i', 'label' => 'About Server', 'desc' => 'Informasi runtime Laravel, PHP, environment, dan konfigurasi inti.'],
        ];
    }

    private function quickActions(): array
    {
        return [
            ['module' => 'backup-manager', 'action' => 'prepare_backup', 'label' => 'Prepare Backup Plan', 'desc' => 'Mencatat permintaan backup tanpa mengeksekusi dump database.'],
            ['module' => 'cache-manager', 'action' => 'request_cache_clear', 'label' => 'Request Cache Clear', 'desc' => 'Mencatat permintaan clear cache untuk dieksekusi manual.'],
            ['module' => 'security-center', 'action' => 'security_review', 'label' => 'Run Security Review', 'desc' => 'Mencatat audit review keamanan dan akses.'],
            ['module' => 'emergency-mode', 'action' => 'emergency_check', 'label' => 'Emergency Readiness Check', 'desc' => 'Mengecek kesiapan prosedur darurat tanpa mengunci sistem.'],
        ];
    }

    private function nextSecureSteps(): array
    {
        return [
            'Aktifkan AES file encryption sebelum restore otomatis.',
            'Jalankan backup database berkala dari queue worker.',
            'Review audit trail setelah setiap maintenance.',
            'Batasi MAINTENANCE_IP_WHITELIST untuk produksi.',
        ];
    }
}
