<?php

namespace App\Console\Commands;

use App\Models\SystemBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RestoreBackupDryRun extends Command
{
    protected $signature = 'noms:restore-backup {backup : ID atau UUID backup} {--dry-run : Wajib aktif; tidak mengubah database/file aktif}';

    protected $description = 'Validasi backup NOMS secara dry-run tanpa melakukan restore.';

    public function handle(): int
    {
        if (! $this->option('dry-run')) {
            $this->error('Restore apply dinonaktifkan. Jalankan dengan --dry-run.');

            return self::FAILURE;
        }

        $backup = SystemBackup::query()
            ->where('id', $this->argument('backup'))
            ->orWhere('uuid', $this->argument('backup'))
            ->first();

        if (! $backup) {
            $this->error('Backup tidak ditemukan.');

            return self::FAILURE;
        }

        if (! Storage::disk($backup->disk)->exists($backup->file_path)) {
            $this->error('File backup tidak ditemukan di storage.');

            return self::FAILURE;
        }

        $absolutePath = Storage::disk($backup->disk)->path($backup->file_path);
        $actualHash = hash_file('sha256', $absolutePath);

        if (! hash_equals((string) $backup->sha256_hash, (string) $actualHash)) {
            $this->error('Hash backup tidak sesuai.');

            return self::FAILURE;
        }

        $impact = [
            'uuid' => $backup->uuid,
            'type' => $backup->type,
            'size' => (string) $backup->size,
            'encrypted' => $backup->encrypted ? 'yes' : 'no',
            'status' => $backup->status,
            'database' => config('database.default'),
            'tables_current' => (string) $this->currentTableCount(),
            'format_valid' => $this->formatLooksValid($backup, $absolutePath) ? 'yes' : 'no',
            'mode' => 'dry-run',
            'writes_performed' => '0',
        ];

        $this->table(['Check', 'Result'], collect($impact)->map(fn ($value, $key) => [$key, $value])->all());
        $this->info('Restore dry-run selesai. Tidak ada database atau file aktif yang diubah.');

        return $impact['format_valid'] === 'yes' ? self::SUCCESS : self::FAILURE;
    }

    private function currentTableCount(): int
    {
        try {
            return count(DB::select('SHOW TABLES'));
        } catch (\Throwable) {
            return 0;
        }
    }

    private function formatLooksValid(SystemBackup $backup, string $absolutePath): bool
    {
        if ($backup->type === 'database') {
            $head = file_get_contents($absolutePath, false, null, 0, 2048) ?: '';

            return str_contains($head, '--') || str_contains($head, 'CREATE TABLE') || str_contains($head, 'INSERT INTO');
        }

        if (str_ends_with((string) $backup->file_name, '.json')) {
            return json_validate((string) file_get_contents($absolutePath));
        }

        if (class_exists(ZipArchive::class) && str_ends_with((string) $backup->file_name, '.zip')) {
            $zip = new ZipArchive();
            $opened = $zip->open($absolutePath) === true;
            if ($opened) {
                $zip->close();
            }

            return $opened;
        }

        return is_readable($absolutePath) && filesize($absolutePath) >= 0;
    }
}
