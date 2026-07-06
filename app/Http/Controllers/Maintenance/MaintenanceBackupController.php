<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\CreateBackupRequest;
use App\Http\Requests\Maintenance\DeleteBackupRequest;
use App\Http\Requests\Maintenance\VerifyBackupRequest;
use App\Repositories\SystemBackupRepository;
use App\Services\Maintenance\BackupService;
use App\Support\MaintenanceResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceBackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
        private readonly SystemBackupRepository $backups,
    ) {
    }

    public function database(CreateBackupRequest $request): JsonResponse|RedirectResponse
    {
        $backup = $this->backupService->createDatabaseBackup();

        return MaintenanceResponder::success($request, "Backup database selesai dengan status {$backup->status}.", [
            'backup_uuid' => $backup->uuid,
            'status' => $backup->status,
        ]);
    }

    public function uploads(CreateBackupRequest $request): JsonResponse|RedirectResponse
    {
        $backup = $this->backupService->createUploadsBackup();

        return MaintenanceResponder::success($request, "Backup uploads selesai dengan status {$backup->status}.", [
            'backup_uuid' => $backup->uuid,
            'status' => $backup->status,
        ]);
    }

    public function full(CreateBackupRequest $request): JsonResponse|RedirectResponse
    {
        $backup = $this->backupService->createFullBackup();

        return MaintenanceResponder::success($request, "Backup full selesai dengan status {$backup->status}.", [
            'backup_uuid' => $backup->uuid,
            'status' => $backup->status,
        ]);
    }

    public function download(int $backup): StreamedResponse
    {
        return $this->backupService->downloadBackup($this->backups->find($backup));
    }

    public function verify(VerifyBackupRequest $request, int $backup): JsonResponse|RedirectResponse
    {
        $valid = $this->backupService->verifyBackup($this->backups->find($backup));

        if (! $valid) {
            return MaintenanceResponder::error($request, 'Backup tidak valid. Hash tidak sesuai.', ['backup' => 'hash_mismatch'], 409);
        }

        return MaintenanceResponder::success($request, 'Backup valid dan hash sesuai.');
    }

    public function delete(DeleteBackupRequest $request, int $backup): JsonResponse|RedirectResponse
    {
        $this->backupService->deleteBackup($this->backups->find($backup));

        return MaintenanceResponder::success($request, 'Backup berhasil dihapus.');
    }
}
