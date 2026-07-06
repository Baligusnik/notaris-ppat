<?php

namespace App\Services\Maintenance;

use Illuminate\Support\Facades\Storage;

class StorageService
{
    public function analyze(): array
    {
        return [
            'disk_usage' => $this->getDiskUsage(),
            'orphan_files' => count($this->scanOrphanFiles()),
            'temporary_files' => count($this->scanTemporaryFiles()),
            'old_logs' => count($this->scanOldLogs()),
        ];
    }

    public function scanOrphanFiles(): array
    {
        return collect(Storage::disk('local')->allFiles('private'))
            ->filter(fn (string $file) => str_contains($file, 'orphan') || str_contains($file, 'tmp'))
            ->values()
            ->all();
    }

    public function scanTemporaryFiles(): array
    {
        return collect(Storage::disk('local')->allFiles('framework/cache'))
            ->map(fn (string $file) => ['path' => $file, 'size' => Storage::disk('local')->size($file)])
            ->all();
    }

    public function scanOldLogs(): array
    {
        $logPath = storage_path('logs');

        return collect(glob($logPath.DIRECTORY_SEPARATOR.'*.log') ?: [])
            ->filter(fn (string $file) => filemtime($file) < now()->subDays(14)->timestamp)
            ->map(fn (string $file) => ['path' => $file, 'size' => filesize($file) ?: 0])
            ->values()
            ->all();
    }

    public function getDiskUsage(): array
    {
        $path = storage_path();

        return [
            'path' => $path,
            'free' => @disk_free_space($path) ?: 0,
            'total' => @disk_total_space($path) ?: 0,
        ];
    }

    public function cleanPreview(): array
    {
        return [
            'temporary_files' => $this->scanTemporaryFiles(),
            'old_logs' => $this->scanOldLogs(),
        ];
    }

    public function cleanSelected(array $items): int
    {
        return 0;
    }
}
