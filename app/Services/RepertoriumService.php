<?php

namespace App\Services;

use App\Enums\RepertoriumPeriodStatus;
use App\Enums\RepertoriumType;
use App\Models\RepertoriumPeriod;
use Illuminate\Validation\ValidationException;

class RepertoriumService
{
    public function openPeriod(array $data, int $actorId): RepertoriumPeriod
    {
        $type = RepertoriumType::normalize($data['type'] ?? null);

        if (! $type) {
            throw ValidationException::withMessages(['type' => 'Jenis repertorium tidak valid.']);
        }

        return RepertoriumPeriod::query()->create([
            'type' => $type,
            'year' => (int) $data['year'],
            'month' => (int) $data['month'],
            'status' => RepertoriumPeriodStatus::Open->value,
            'opened_at' => now(),
            'opened_by' => $actorId,
        ]);
    }

    public function lock(RepertoriumPeriod $period, int $actorId, ?string $reason = null): void
    {
        if (! $period->isOpen()) {
            throw ValidationException::withMessages(['period' => 'Hanya periode open yang dapat dikunci.']);
        }

        $period->update([
            'status' => RepertoriumPeriodStatus::Locked->value,
            'locked_at' => now(),
            'locked_by' => $actorId,
            'lock_reason' => $reason,
        ]);
    }

    public function unlock(RepertoriumPeriod $period, string $reason): void
    {
        if (! $period->isLocked()) {
            throw ValidationException::withMessages(['period' => 'Hanya periode locked yang dapat dibuka kembali.']);
        }

        $period->update([
            'status' => RepertoriumPeriodStatus::Open->value,
            'locked_at' => null,
            'locked_by' => null,
            'lock_reason' => $reason,
        ]);
    }
}
