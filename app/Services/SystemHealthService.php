<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * Mengumpulkan status kesehatan sistem untuk Maintenance Center.
 */
class SystemHealthService
{
    /**
     * Mengambil ringkasan kesehatan sistem.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'app_env' => app()->environment(),
            'app_debug' => config('app.debug') ? 'true' : 'false',
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'database' => $this->databaseStatus(),
            'storage_private' => $this->storageStatus(),
            'cache_driver' => config('cache.default'),
            'queue_connection' => config('queue.default'),
            'session_driver' => config('session.driver'),
        ];
    }

    /**
     * Mengecek koneksi database dan tabel utama.
     *
     * @return array<string, mixed>
     */
    private function databaseStatus(): array
    {
        try {
            DB::select('select 1');

            return [
                'status' => 'ok',
                'connection' => config('database.default'),
                'users_table' => Schema::hasTable('users'),
                'audit_events_table' => Schema::hasTable('audit_events'),
            ];
        } catch (\Throwable $exception) {
            return [
                'status' => 'error',
                'connection' => config('database.default'),
                'message' => 'Database connection failed.',
            ];
        }
    }

    /**
     * Mengecek storage private untuk backup dan upload aman.
     *
     * @return array<string, mixed>
     */
    private function storageStatus(): array
    {
        $disk = Storage::disk(config('maintenance.backup_disk', 'local'));
        $path = config('maintenance.backup_path', 'private/backups');

        if (! $disk->exists($path)) {
            $disk->makeDirectory($path);
        }

        return [
            'disk' => config('maintenance.backup_disk', 'local'),
            'backup_path' => $path,
            'exists' => $disk->exists($path),
            'free_space' => Number::fileSize((int) @disk_free_space(storage_path('app'))),
        ];
    }
}
