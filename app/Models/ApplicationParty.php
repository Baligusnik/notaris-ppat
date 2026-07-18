<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationParty extends Model
{
    protected $fillable = [
        'file_application_id',
        'party_role',
        'party_type',
        'name',
        'nik',
        'phone',
        'address',
        'marital_status',
        'spouse_name',
        'spouse_nik',
        'company_name',
        'company_npwp',
        'position',
        'is_power_of_attorney',
        'power_of_attorney_name',
        'power_of_attorney_nik',
        'extra_data',
    ];

    protected function casts(): array
    {
        return [
            'is_power_of_attorney' => 'boolean',
            'extra_data' => 'array',
        ];
    }

    public function fileApplication(): BelongsTo
    {
        return $this->belongsTo(FileApplication::class);
    }
}
