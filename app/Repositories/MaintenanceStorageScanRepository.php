<?php

namespace App\Repositories;

use App\Models\MaintenanceStorageScan;

class MaintenanceStorageScanRepository
{
    public function create(array $data): MaintenanceStorageScan
    {
        return MaintenanceStorageScan::create($data);
    }

    public function latest(): ?MaintenanceStorageScan
    {
        return MaintenanceStorageScan::query()->latest()->first();
    }
}
