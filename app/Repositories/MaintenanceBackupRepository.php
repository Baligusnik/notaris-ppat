<?php

namespace App\Repositories;

use App\Models\MaintenanceBackup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MaintenanceBackupRepository
{
    public function create(array $data): MaintenanceBackup
    {
        return MaintenanceBackup::create($data);
    }

    public function find(int $id): MaintenanceBackup
    {
        return MaintenanceBackup::query()->findOrFail($id);
    }

    public function latestPaginated(int $perPage = 10): LengthAwarePaginator
    {
        return MaintenanceBackup::query()->latest()->paginate($perPage);
    }

    public function markVerified(MaintenanceBackup $backup, ?string $checksum): MaintenanceBackup
    {
        $backup->forceFill([
            'checksum' => $checksum,
            'status' => 'verified',
            'verified_at' => now(),
        ])->save();

        return $backup;
    }

    public function markDeleted(MaintenanceBackup $backup): void
    {
        $backup->forceFill(['status' => 'deleted'])->save();
    }
}
