<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeedNumbering extends Model
{
    protected $fillable = [
        'category',
        'serial_number',
        'deed_number',
        'monthly_number',
        'deed_title',
        'deed_date',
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
        'extra_data',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'serial_number' => 'integer',
            'deed_date' => 'date',
            'letter_date' => 'date',
            'registered_date' => 'date',
            'instrument_date' => 'date',
            'due_date' => 'date',
            'extra_data' => 'array',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
