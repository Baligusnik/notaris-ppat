<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\ConfirmMaintenanceActionRequest;
use App\Http\Requests\Maintenance\CreateBackupRequest;
use App\Repositories\SystemBackupRepository;
use App\Services\Maintenance\BackupService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
        private readonly SystemBackupRepository $backups,
    ) {
    }

    public function database(CreateBackupRequest $request): RedirectResponse
    {
        $backup = $this->backupService->createDatabaseBackup();

        return back()->with('soc_notice', "Backup database selesai dengan status {$backup->status}.");
    }

    public function uploads(CreateBackupRequest $request): RedirectResponse
    {
        $backup = $this->backupService->createUploadsBackup();

        return back()->with('soc_notice', "Backup uploads selesai dengan status {$backup->status}.");
    }

    public function full(CreateBackupRequest $request): RedirectResponse
    {
        $backup = $this->backupService->createFullBackup();

        return back()->with('soc_notice', "Backup full selesai dengan status {$backup->status}.");
    }

    public function download(int $backup): StreamedResponse
    {
        return $this->backupService->downloadBackup($this->backups->find($backup));
    }

    public function verify(ConfirmMaintenanceActionRequest $request, int $backup): RedirectResponse
    {
        $valid = $this->backupService->verifyBackup($this->backups->find($backup));

        return back()->with('soc_notice', $valid ? 'Backup valid dan hash sesuai.' : 'Backup tidak valid. Hash tidak sesuai.');
    }

    public function delete(ConfirmMaintenanceActionRequest $request, int $backup): RedirectResponse
    {
        $this->backupService->deleteBackup($this->backups->find($backup));

        return back()->with('soc_notice', 'Backup berhasil dihapus.');
    }
}
