<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\VerifyMaintenancePasswordRequest;
use App\Repositories\AuditEventRepository;
use App\Repositories\MaintenanceEmergencyRepository;
use App\Repositories\MaintenanceStorageScanRepository;
use App\Repositories\SystemBackupRepository;
use App\Services\AuditTrailService;
use App\Services\MaintenanceAccessService;
use App\Services\Maintenance\EmergencyModeService;
use App\Services\SystemHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengatur request dan response Maintenance Center.
 */
class MaintenanceController extends Controller
{
    public function __construct(
        private readonly MaintenanceAccessService $maintenanceAccess,
        private readonly AuditTrailService $auditTrail,
        private readonly SystemHealthService $systemHealth,
        private readonly AuditEventRepository $auditEvents,
        private readonly SystemBackupRepository $backups,
        private readonly MaintenanceStorageScanRepository $storageScans,
        private readonly MaintenanceEmergencyRepository $emergency,
        private readonly EmergencyModeService $emergencyMode,
    ) {
    }

    /**
     * Menampilkan halaman re-authentication Maintenance Center.
     */
    public function challenge(Request $request): View
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);

        return view('maintenance.challenge', [
            'isConfigured' => $this->maintenanceAccess->isConfigured(),
        ]);
    }

    /**
     * Memverifikasi password maintenance dari ENV.
     */
    public function verify(VerifyMaintenancePasswordRequest $request): RedirectResponse
    {
        if (! $this->maintenanceAccess->isConfigured()) {
            $this->auditTrail->record($request, 'maintenance.password_missing', 'failed');

            return back()->withErrors([
                'maintenance_password' => 'MAINTENANCE_PASSWORD_HASH belum dikonfigurasi di .env.',
            ]);
        }

        if (! $this->maintenanceAccess->verifyPassword($request->validated('maintenance_password'))) {
            $this->auditTrail->record($request, 'maintenance.login', 'failed');

            return back()->withErrors([
                'maintenance_password' => 'Password maintenance tidak sesuai.',
            ]);
        }

        $this->maintenanceAccess->markVerified($request);
        $this->auditTrail->record($request, 'maintenance.login', 'success');

        return redirect()->route('maintenance.dashboard');
    }

    /**
     * Menampilkan dashboard health dan audit Maintenance Center.
     */
    public function dashboard(Request $request): View
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);

        return $this->renderSoc($request, 'overview');
    }

    /**
     * Menampilkan modul System Operations Center.
     */
    public function module(Request $request, string $module): View
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);
        abort_unless(array_key_exists($module, $this->socModules()), 404);

        $this->auditTrail->record($request, 'soc.module.view', 'success', 'soc_module', $module);

        return $this->renderSoc($request, $module);
    }

    /**
     * Menangani aksi sensitif SOC dengan guard konfirmasi.
     */
    public function action(Request $request, string $module): RedirectResponse
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);
        abort_unless(array_key_exists($module, $this->socModules()), 404);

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

    /**
     * Menghapus status re-authentication maintenance dari session.
     */
    public function lock(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('maintenance.access'), 403);

        $this->maintenanceAccess->forgetVerification($request);
        $this->auditTrail->record($request, 'maintenance.lock', 'success');

        return redirect()->route('maintenance.challenge');
    }

    /**
     * Render tunggal untuk semua modul SOC.
     */
    private function renderSoc(Request $request, string $activeModule): View
    {
        $modules = $this->socModules();

        return view('maintenance.dashboard', [
            'title' => 'System Operations Center',
            'activeModule' => $activeModule,
            'activeModuleMeta' => $modules[$activeModule],
            'modules' => $modules,
            'health' => $this->systemHealth->summary(),
            'auditEvents' => $this->auditEvents->latestPaginated($activeModule === 'audit-trail' ? 25 : 10),
            'backups' => $this->backups->latestPaginated(10),
            'latestStorageScan' => $this->storageScans->latest(),
            'emergencyState' => $this->emergency->current(),
            'emergencyEnabled' => $this->emergencyMode->isEnabled(),
            'quickActions' => $this->quickActions(),
        ]);
    }

    /**
     * Daftar modul SOC yang boleh diakses.
     *
     * @return array<string, array<string, string>>
     */
    private function socModules(): array
    {
        return [
            'overview' => ['icon' => '⌘', 'label' => 'Command Overview', 'desc' => 'Status ringkas, quick actions, dan prioritas operasional NOMS.'],
            'backup-manager' => ['icon' => '⬇', 'label' => 'Backup Manager', 'desc' => 'Rencana backup database, file privat, dan konfigurasi aplikasi.'],
            'recovery-center' => ['icon' => '↺', 'label' => 'Recovery Center', 'desc' => 'Area pemulihan dengan konfirmasi berlapis dan audit wajib.'],
            'storage-manager' => ['icon' => '▣', 'label' => 'Storage Manager', 'desc' => 'Pantau disk, folder privat, cache view, dan ruang backup.'],
            'audit-trail' => ['icon' => '◷', 'label' => 'Audit Trail', 'desc' => 'Riwayat aktivitas sensitif yang dilakukan user berotoritas.'],
            'log-viewer' => ['icon' => '≡', 'label' => 'Log Viewer', 'desc' => 'Ringkasan log aplikasi untuk investigasi error.'],
            'queue-monitor' => ['icon' => '⇄', 'label' => 'Queue Monitor', 'desc' => 'Pantau koneksi queue dan pekerjaan latar belakang.'],
            'scheduler' => ['icon' => '◴', 'label' => 'Scheduler', 'desc' => 'Rencana tugas berkala seperti backup, audit, dan reminder.'],
            'database-tools' => ['icon' => '◎', 'label' => 'Database Tools', 'desc' => 'Kesehatan tabel utama dan utilitas database yang aman.'],
            'cache-manager' => ['icon' => '♻', 'label' => 'Cache Manager', 'desc' => 'Kontrol cache config, route, view, dan aplikasi.'],
            'security-center' => ['icon' => '◇', 'label' => 'Security Center', 'desc' => 'Role, re-authentication, session timeout, dan hardening akses.'],
            'emergency-mode' => ['icon' => '!', 'label' => 'Emergency Mode', 'desc' => 'Mode darurat untuk mengunci tindakan berisiko.'],
            'about-server' => ['icon' => 'i', 'label' => 'About Server', 'desc' => 'Informasi runtime Laravel, PHP, environment, dan konfigurasi inti.'],
        ];
    }

    /**
     * Aksi cepat yang sengaja aman terlebih dahulu.
     *
     * @return array<int, array<string, string>>
     */
    private function quickActions(): array
    {
        return [
            ['module' => 'backup-manager', 'action' => 'prepare_backup', 'label' => 'Prepare Backup Plan', 'desc' => 'Mencatat permintaan backup tanpa mengeksekusi dump database.'],
            ['module' => 'cache-manager', 'action' => 'request_cache_clear', 'label' => 'Request Cache Clear', 'desc' => 'Mencatat permintaan clear cache untuk dieksekusi manual.'],
            ['module' => 'security-center', 'action' => 'security_review', 'label' => 'Run Security Review', 'desc' => 'Mencatat audit review keamanan dan akses.'],
            ['module' => 'emergency-mode', 'action' => 'emergency_check', 'label' => 'Emergency Readiness Check', 'desc' => 'Mengecek kesiapan prosedur darurat tanpa mengunci sistem.'],
        ];
    }
}
