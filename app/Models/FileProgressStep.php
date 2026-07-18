<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileProgressStep extends Model
{
    protected $fillable = [
        'file_application_id',
        'position',
        'title',
        'status',
        'admin_note',
        'public_note',
        'internal_note',
        'updated_by',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function fileApplication(): BelongsTo
    {
        return $this->belongsTo(FileApplication::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
