<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepertoriumExport extends Model
{
    protected $fillable = [
        'repertorium_period_id',
        'report_type',
        'type',
        'year',
        'month',
        'format',
        'export_status',
        'is_draft',
        'file_path',
        'file_name',
        'file_size',
        'sha256',
        'entry_count',
        'generated_by',
        'generated_at',
        'template_version',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'is_draft' => 'boolean',
            'file_size' => 'integer',
            'entry_count' => 'integer',
            'generated_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(RepertoriumPeriod::class, 'repertorium_period_id');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
