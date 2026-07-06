<?php

namespace App\Services\Maintenance;

use App\Repositories\MaintenanceStorageScanRepository;
use Illuminate\Support\Facades\Storage;

class StorageManagerService
{
    public function __construct(private readonly MaintenanceStorageScanRepository $scans)
    {
    }

    public function scan(?int $userId): array
    {
        $disk = Storage::disk('local');
        $paths = config('maintenance.upload_paths', ['public', 'private']);
        $filesCount = 0;
        $totalSize = 0;
        $findings = [];

        foreach ($paths as $path) {
            foreach ($disk->allFiles($path) as $file) {
                $filesCount++;
                $totalSize += $disk->size($file);

                if (preg_match('/\\.(php|phar|phtml|exe|bat|cmd|sh)$/i', $file)) {
                    $findings[] = ['path' => $file, 'risk' => 'executable_extension'];
                }
            }
        }

        $scan = $this->scans->create([
            'scope' => implode(',', $paths),
            'files_count' => $filesCount,
            'total_size' => $totalSize,
            'suspicious_count' => count($findings),
            'findings' => array_slice($findings, 0, 100),
            'scanned_by' => $userId,
        ]);

        return ['scan' => $scan, 'findings' => $findings];
    }

    public function cleanPreview(): array
    {
        $disk = Storage::disk('local');
        $candidates = [];

        foreach (['framework/cache', 'framework/views'] as $path) {
            foreach ($disk->allFiles($path) as $file) {
                $candidates[] = ['path' => $file, 'size' => $disk->size($file)];
            }
        }

        return $candidates;
    }
}
