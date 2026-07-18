<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeedNumbering extends Model
{
    protected $fillable = [
        'category',
        'repertorium_period_id',
        'type',
        'serial_number',
        'sequence_number',
        'deed_number',
        'monthly_number',
        'deed_title',
        'deed_date',
        'entry_date',
        'application_id',
        'time_start',
        'time_end',
        'party_primary',
        'party_secondary',
        'letter_date',
        'registered_date',
        'instrument_date',
        'due_date',
        'normalized_parties',
        'note',
        'remarks',
        'party_names',
        'document_title',
        'object_summary',
        'transaction_summary',
        'extra_data',
        'metadata',
        'created_by',
        'updated_by',
        'status',
        'void_reason',
        'voided_at',
        'voided_by',
    ];

    protected function casts(): array
    {
        return [
            'serial_number' => 'integer',
            'sequence_number' => 'integer',
            'deed_date' => 'date',
            'entry_date' => 'date',
            'letter_date' => 'date',
            'registered_date' => 'date',
            'instrument_date' => 'date',
            'due_date' => 'date',
            'party_names' => 'array',
            'extra_data' => 'array',
            'metadata' => 'array',
            'voided_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(RepertoriumPeriod::class, 'repertorium_period_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(FileApplication::class, 'application_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
