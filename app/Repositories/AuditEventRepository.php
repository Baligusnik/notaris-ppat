<?php

namespace App\Repositories;

use App\Models\AuditEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Mengelola query database untuk audit trail.
 */
class AuditEventRepository
{
    /**
     * Menyimpan event audit baru.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): AuditEvent
    {
        return AuditEvent::create($data);
    }

    /**
     * Mengambil daftar audit terbaru.
     */
    public function latestPaginated(int $perPage = 20): LengthAwarePaginator
    {
        return AuditEvent::query()
            ->latest('created_at')
            ->paginate($perPage);
    }
}
