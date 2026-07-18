<?php

namespace App\Models;

use App\Enums\RepertoriumPeriodStatus;
use App\Enums\RepertoriumType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepertoriumPeriod extends Model
{
    protected $fillable = [
        'type',
        'year',
        'month',
        'status',
        'opened_at',
        'opened_by',
        'locked_at',
        'locked_by',
        'lock_reason',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'opened_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(DeedNumbering::class, 'repertorium_period_id');
    }

    public function exports(): HasMany
    {
        return $this->hasMany(RepertoriumExport::class, 'repertorium_period_id');
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function scopeCurrentMonth(Builder $query): Builder
    {
        return $query->where('year', now()->year)->where('month', now()->month);
    }

    public function isOpen(): bool
    {
        return $this->status === RepertoriumPeriodStatus::Open->value;
    }

    public function isLocked(): bool
    {
        return $this->status === RepertoriumPeriodStatus::Locked->value;
    }

    public function isArchived(): bool
    {
        return $this->status === RepertoriumPeriodStatus::Archived->value;
    }

    public function isNihil(): bool
    {
        return $this->entries()->where('status', 'active')->count() === 0;
    }

    public function typeLabel(): string
    {
        return RepertoriumType::label($this->type);
    }
}
