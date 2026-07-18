<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceWorkflowStep extends Model
{
    protected $fillable = [
        'service_code',
        'step_number',
        'step_name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'step_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeByServiceCode(Builder $query, string $serviceCode): Builder
    {
        return $query->where('service_code', $serviceCode);
    }
}
