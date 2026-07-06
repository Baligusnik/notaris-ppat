<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model append-only untuk menyimpan jejak audit sistem.
 */
class AuditEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'role',
        'action',
        'object_type',
        'object_id',
        'status',
        'ip_address',
        'user_agent',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];
}
