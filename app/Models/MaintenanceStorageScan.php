<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['scope', 'files_count', 'total_size', 'suspicious_count', 'findings', 'scanned_by'])]
class MaintenanceStorageScan extends Model
{
    protected function casts(): array
    {
        return [
            'findings' => 'array',
        ];
    }
}
