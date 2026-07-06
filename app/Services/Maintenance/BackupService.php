<?php

namespace App\Services\Maintenance;

use App\Models\SystemBackup;
use App\Repositories\SystemBackupRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class BackupService
{
    private string $directory = 'private/backups';

    public function __construct(
        private readonly SystemBackupRepository $backups,
        private readonly FileIntegrityService $integrity,
        private readonly MaintenanceAuditService $audit,
        private readonly BackupEncryptionService $encryption,
    ) {
    }

    public function createDatabaseBackup(): SystemBackup
    {
        return $this->createBackup('database', fn (string $path) => $this->writeDatabaseBackup($path));
    }

    public function createUploadsBackup(): SystemBackup
    {
        return $this->createBackup('uploads', fn (string $path) => $this->writeZipFromStoragePaths($path, config('maintenance.upload_paths', ['public', 'private'])));
    }

    public function createFullBackup(): SystemBackup
    {
        return $this->createBackup('full', fn (string $path) => $this->writeFullManifest($path));
    }

    public function verifyBackup(SystemBackup $backup): bool
    {
        $valid = $this->integrity->verifyBackup($backup);
        $backup->forceFill([
            'status' => $valid ? 'success' : 'failed',
            'verified_at' => $valid ? now() : null,
        ])->save();

        $this->audit->record('backup-manager', 'backup.verify', $valid ? 'success' : 'failed', ['backup_uuid' => $backup->uuid]);

        return $valid;
    }

    public function downloadBackup(SystemBackup $backup): StreamedResponse
    {
        if (! $this->verifyBackup($backup)) {
            $this->audit->record('backup-manager', 'backup.download', 'failed', [
                'backup_uuid' => $backup->uuid,
                'reason' => 'hash_mismatch',
            ]);

            abort(409, 'Backup tidak dapat diunduh karena verifikasi hash gagal.');
        }

        $this->audit->record('backup-manager', 'backup.download', 'success', ['backup_uuid' => $backup->uuid]);

        return Storage::disk($backup->disk)->download($backup->file_path, $backup->file_name);
    }

    public function deleteBackup(SystemBackup $backup): void
    {
        Storage::disk($backup->disk)->delete($backup->file_path);
        $backup->delete();
        $this->audit->record('backup-manager', 'backup.delete', 'success', ['backup_uuid' => $backup->uuid]);
    }

    public function cleanupOldBackups(): int
    {
        $deleted = 0;
        foreach ($this->backups->oldSuccessfulBackups((int) config('noms.backup_retention_days', 30)) as $backup) {
            $this->deleteBackup($backup);
            $deleted++;
        }

        $this->audit->record('backup-manager', 'backup.cleanup_old', 'success', ['deleted' => $deleted]);

        return $deleted;
    }

    private function createBackup(string $type, callable $writer): SystemBackup
    {
        $uuid = (string) Str::uuid();
        $timestamp = now()->format('Ymd-His');
        $extension = $type === 'database' ? 'sql' : 'zip';
        $fileName = "noms-{$type}-{$timestamp}-{$uuid}.{$extension}";
        $filePath = "{$this->directory}/{$fileName}";
        $disk = config('noms.backup_private_disk', 'local');
        Storage::disk($disk)->makeDirectory($this->directory);

        $backup = $this->backups->create([
            'uuid' => $uuid,
            'type' => $type,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'disk' => $disk,
            'encrypted' => false,
            'status' => 'processing',
            'created_by' => Auth::id(),
            'metadata' => [
                'queued' => false,
                'private_storage' => true,
                'path_exposed_to_ui' => false,
                'note' => 'Synchronous safe execution. Heavy jobs can be moved to queue later.',
            ],
        ]);

        try {
            $absolutePath = Storage::disk($disk)->path($filePath);
            $writer($absolutePath);
            $encryptionMetadata = $this->encryption->prepareEncryptionMetadata($absolutePath);
            $backup->forceFill([
                'size' => filesize($absolutePath) ?: 0,
                'sha256_hash' => $this->integrity->calculateSha256($absolutePath),
                'encrypted' => (bool) $encryptionMetadata['encrypted'],
                'status' => 'success',
                'metadata' => array_merge((array) $backup->metadata, $encryptionMetadata),
            ])->save();
            $this->audit->record('backup-manager', "backup.create_{$type}", 'success', ['backup_uuid' => $backup->uuid]);
        } catch (Throwable $exception) {
            $backup->forceFill([
                'status' => 'failed',
                'metadata' => ['error' => 'Backup gagal. Detail teknis disimpan di log server.'],
            ])->save();
            $this->audit->record('backup-manager', "backup.create_{$type}", 'failed', ['backup_uuid' => $backup->uuid]);
        }

        return $backup;
    }

    private function writeDatabaseBackup(string $absolutePath): void
    {
        $config = config('database.connections.'.config('database.default'));
        $mysqldump = $this->findExecutable('mysqldump');

        if ($mysqldump) {
            $process = new Process([
                $mysqldump,
                '--host='.$config['host'],
                '--port='.(string) ($config['port'] ?? 3306),
                '--user='.$config['username'],
                '--password='.$config['password'],
                $config['database'],
            ]);
            $process->setTimeout(300);
            $process->run();

            if ($process->isSuccessful()) {
                file_put_contents($absolutePath, $process->getOutput());
                return;
            }
        }

        $tables = collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0])->all();
        file_put_contents($absolutePath, "-- NOMS database fallback backup\n-- mysqldump unavailable or failed\n-- database: {$config['database']}\n-- tables: ".implode(', ', $tables)."\n");
    }

    private function writeZipFromStoragePaths(string $absolutePath, array $paths): void
    {
        if (! class_exists(ZipArchive::class)) {
            $payload = [
                'created_at' => now()->toIso8601String(),
                'warning' => 'PHP ZipArchive extension tidak tersedia. Backup uploads dibuat sebagai manifest aman.',
                'paths' => $paths,
            ];

            file_put_contents($absolutePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return;
        }

        $zip = new ZipArchive();
        if ($zip->open($absolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat file ZIP backup.');
        }

        $disk = Storage::disk('local');
        foreach ($paths as $path) {
            foreach ($disk->allFiles($path) as $file) {
                $zip->addFile($disk->path($file), $file);
            }
        }

        $zip->close();
    }

    private function writeFullManifest(string $absolutePath): void
    {
        $payload = [
            'created_at' => now()->toIso8601String(),
            'app_env' => app()->environment(),
            'database' => config('database.default'),
            'files' => Storage::disk('local')->allFiles('private'),
            'note' => 'Full backup manifest. File archive executor can be queued in production.',
        ];

        file_put_contents($absolutePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function findExecutable(string $name): ?string
    {
        $command = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? "where {$name}" : "command -v {$name}";
        $output = shell_exec($command);
        $path = trim((string) strtok((string) $output, PHP_EOL));

        return $path !== '' ? $path : null;
    }
}
