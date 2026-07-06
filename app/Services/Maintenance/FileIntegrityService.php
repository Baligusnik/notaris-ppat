<?php

namespace App\Services\Maintenance;

use App\Models\SystemBackup;
use Illuminate\Support\Facades\Storage;

class FileIntegrityService
{
    public function verifyAll(): array
    {
        return SystemBackup::query()
            ->latest()
            ->get()
            ->map(fn (SystemBackup $backup) => [
                'uuid' => $backup->uuid,
                'valid' => $this->verifyBackup($backup),
            ])
            ->all();
    }

    public function verifyBackup(SystemBackup $backup): bool
    {
        $absolutePath = Storage::disk($backup->disk)->path($backup->file_path);

        return is_file($absolutePath)
            && hash_equals((string) $backup->sha256_hash, $this->calculateSha256($absolutePath));
    }

    public function calculateSha256(string $path): string
    {
        if (! is_file($path)) {
            throw new \RuntimeException('File tidak ditemukan untuk verifikasi integritas.');
        }

        return hash_file('sha256', $path);
    }
}
