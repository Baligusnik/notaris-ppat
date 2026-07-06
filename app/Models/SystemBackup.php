<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uuid', 'type', 'file_name', 'file_path', 'disk', 'size', 'sha256_hash', 'encrypted', 'status', 'created_by', 'verified_at', 'metadata'])]
class SystemBackup extends Model
{
    protected function casts(): array
    {
        return [
            'encrypted' => 'boolean',
            'verified_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
