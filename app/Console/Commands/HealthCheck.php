<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HealthCheck extends Command
{
    protected $signature = 'noms:health-check';

    protected $description = 'Run safe internal NOMS health checks without exposing secrets.';

    /**
     * @var array<int, array{Check: string, Status: string, Detail: string}>
     */
    private array $rows = [];

    public function handle(): int
    {
        $this->record('Version', 'PASS', 'NOMS '.config('noms.version'));
        $this->record('App key', config('app.key') ? 'PASS' : 'BLOCKED', config('app.key') ? 'Configured.' : 'Missing.');

        $this->database();
        $this->cache();
        $this->storage();
        $this->tables();
        $this->frontend();
        $this->readiness();

        $blocked = collect($this->rows)->where('Status', 'BLOCKED')->count();
        $warnings = collect($this->rows)->where('Status', 'WARNING')->count();

        $this->table(['Check', 'Status', 'Detail'], $this->rows);
        $this->line("Summary: {$blocked} blocked, {$warnings} warnings.");

        return $blocked > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function database(): void
    {
        try {
            DB::connection()->getPdo();
            $this->record('Database', 'PASS', 'Connection available.');

            $ran = Schema::hasTable('migrations') ? DB::table('migrations')->count() : 0;
            $this->record('Migrations', $ran >= 18 ? 'PASS' : 'WARNING', $ran.' migration records found.');
        } catch (Throwable) {
            $this->record('Database', 'BLOCKED', 'Connection unavailable.');
        }
    }

    private function cache(): void
    {
        try {
            $key = 'noms_health_'.bin2hex(random_bytes(4));
            Cache::put($key, 'ok', 5);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);
            $this->record('Cache', $ok ? 'PASS' : 'WARNING', $ok ? 'Read/write ok.' : 'Cache value was not readable.');
        } catch (Throwable) {
            $this->record('Cache', 'WARNING', 'Cache check failed.');
        }
    }

    private function storage(): void
    {
        $this->record('Private storage', is_dir(storage_path('app/private')) && is_writable(storage_path('app/private')) ? 'PASS' : 'BLOCKED', 'Private disk root checked.');

        try {
            $backupDisk = (string) config('maintenance.backup_disk', 'local');
            $backupPath = (string) config('maintenance.backup_path', 'private/backups');
            $fullPath = Storage::disk($backupDisk)->path($backupPath);
            $this->record('Backup directory', is_dir($fullPath) || is_writable(dirname($fullPath)) ? 'PASS' : 'WARNING', 'Backup path can be prepared on configured disk.');
        } catch (Throwable) {
            $this->record('Backup directory', 'WARNING', 'Backup path cannot be resolved.');
        }

        $freeBytes = @disk_free_space(storage_path());
        $this->record('Disk space', $freeBytes === false ? 'WARNING' : 'PASS', $freeBytes === false ? 'Unable to read free space.' : 'Free space available.');
    }

    private function tables(): void
    {
        foreach (['audit_events', 'notifications', 'repertorium_periods', 'deed_numberings', 'system_backups'] as $table) {
            $this->record('Table: '.$table, Schema::hasTable($table) ? 'PASS' : 'BLOCKED', Schema::hasTable($table) ? 'Exists.' : 'Missing.');
        }
    }

    private function frontend(): void
    {
        $this->record('Frontend manifest', File::exists(public_path('build/manifest.json')) ? 'PASS' : 'WARNING', File::exists(public_path('build/manifest.json')) ? 'Build manifest exists.' : 'Run npm run build.');
    }

    private function readiness(): void
    {
        $exit = Artisan::call('noms:check-production-readiness', [], $this->output);
        $this->record('Production readiness command', $exit === self::SUCCESS ? 'PASS' : 'BLOCKED', $exit === self::SUCCESS ? 'No blocked readiness check.' : 'Readiness has blocked check.');
    }

    private function record(string $check, string $status, string $detail): void
    {
        $this->rows[] = ['Check' => $check, 'Status' => $status, 'Detail' => $detail];
    }
}
