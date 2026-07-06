<?php

namespace App\Repositories;

use App\Models\MaintenanceAuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MaintenanceAuditLogRepository
{
    public function create(array $data): MaintenanceAuditLog
    {
        return MaintenanceAuditLog::create($data);
    }

    public function latestPaginated(int $perPage = 25): LengthAwarePaginator
    {
        return MaintenanceAuditLog::query()->latest()->paginate($perPage);
    }
}
