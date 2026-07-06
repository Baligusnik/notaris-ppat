<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'disk', 'path', 'filename', 'size', 'checksum', 'status', 'created_by', 'verified_at', 'metadata'])]
class MaintenanceBackup extends Model
{
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'verified_at' => 'datetime',
        ];
    }
}
