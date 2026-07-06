<?php

namespace App\Repositories;

use App\Models\SystemBackup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SystemBackupRepository
{
    public function create(array $data): SystemBackup
    {
        return SystemBackup::create($data);
    }

    public function find(int|string $id): SystemBackup
    {
        return SystemBackup::query()
            ->where('id', $id)
            ->orWhere('uuid', $id)
            ->firstOrFail();
    }

    public function latestPaginated(int $perPage = 10): LengthAwarePaginator
    {
        return SystemBackup::query()->latest()->paginate($perPage);
    }

    public function oldSuccessfulBackups(int $retentionDays)
    {
        return SystemBackup::query()
            ->where('status', 'success')
            ->where('created_at', '<', now()->subDays($retentionDays))
            ->get();
    }
}
