<?php

namespace App\Services\Maintenance;

class BackupEncryptionService
{
    public function isEnabled(): bool
    {
        return (bool) config('noms.backup_encryption_enabled', true);
    }

    public function prepareEncryptionMetadata(string $absolutePath): array
    {
        if (! $this->isEnabled()) {
            return [
                'encrypted' => false,
                'encryption_requested' => false,
                'encryption_status' => 'disabled',
            ];
        }

        return [
            'encrypted' => false,
            'encryption_requested' => true,
            'encryption_status' => 'pending_implementation',
            'encryption_note' => 'AES file encryption belum diaktifkan. Backup tetap disimpan private, checksum SHA256, dan download wajib verifikasi hash.',
            'source_size' => is_file($absolutePath) ? filesize($absolutePath) : 0,
        ];
    }
}
