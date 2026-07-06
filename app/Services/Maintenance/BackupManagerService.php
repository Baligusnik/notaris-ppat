<?php

namespace App\Services\Maintenance;

use App\Models\MaintenanceBackup;
use App\Repositories\MaintenanceBackupRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BackupManagerService
{
    public function __construct(private readonly MaintenanceBackupRepository $backups)
    {
    }

    public function createManifest(string $type, ?int $userId, array $metadata = []): MaintenanceBackup
    {
        $disk = config('maintenance.backup_disk', 'local');
        $basePath = trim(config('maintenance.backup_path', 'private/backups'), '/');
        $timestamp = now()->format('Ymd-His');
        $filename = "noms-{$type}-{$timestamp}-".Str::random(8).'.json';
        $path = "{$basePath}/{$filename}";

        $payload = [
            'type' => $type,
            'created_at' => now()->toIso8601String(),
            'app' => config('app.name'),
            'database' => config('database.default'),
            'note' => 'Manifest-only backup placeholder. Real encrypted archive executor is not enabled yet.',
            'metadata' => $metadata,
        ];

        Storage::disk($disk)->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $this->backups->create([
            'type' => $type,
            'disk' => $disk,
            'path' => $path,
            'filename' => $filename,
            'size' => Storage::disk($disk)->size($path),
            'checksum' => hash('sha256', Storage::disk($disk)->get($path)),
            'status' => 'created',
            'created_by' => $userId,
            'metadata' => $metadata,
        ]);
    }

    public function verify(MaintenanceBackup $backup): MaintenanceBackup
    {
        $exists = Storage::disk($backup->disk)->exists($backup->path);
        abort_unless($exists, 404, 'File backup tidak ditemukan.');

        return $this->backups->markVerified($backup, hash('sha256', Storage::disk($backup->disk)->get($backup->path)));
    }

    public function delete(MaintenanceBackup $backup): void
    {
        if (Storage::disk($backup->disk)->exists($backup->path)) {
            Storage::disk($backup->disk)->delete($backup->path);
        }

        $this->backups->markDeleted($backup);
    }
}
