<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['database_status', 'storage_status', 'queue_status', 'scheduler_status', 'app_env', 'app_debug', 'php_version', 'laravel_version', 'disk_usage', 'metadata', 'created_at'])]
class SystemHealthSnapshot extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'app_debug' => 'boolean',
            'disk_usage' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
