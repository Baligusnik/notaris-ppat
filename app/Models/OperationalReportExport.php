<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalReportExport extends Model
{
    protected $fillable = [
        'report_type',
        'year',
        'month',
        'format',
        'export_status',
        'file_path',
        'file_name',
        'file_size',
        'sha256',
        'row_count',
        'generated_by',
        'generated_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'file_size' => 'integer',
            'row_count' => 'integer',
            'generated_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
