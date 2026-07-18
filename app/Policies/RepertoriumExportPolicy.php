<?php

namespace App\Policies;

use App\Enums\RepertoriumPeriodStatus;
use App\Models\RepertoriumExport;
use App\Models\RepertoriumPeriod;
use App\Models\User;

class RepertoriumExportPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isInternal($user);
    }

    public function preview(User $user, RepertoriumPeriod $period): bool
    {
        return $this->isInternal($user);
    }

    public function generate(User $user, RepertoriumPeriod $period, bool $isDraft): bool
    {
        if (! $this->isInternal($user)) {
            return false;
        }

        if ($isDraft) {
            return true;
        }

        return $period->status !== RepertoriumPeriodStatus::Open->value
            && $user->hasRole(['admin', 'notary']);
    }

    public function download(User $user, RepertoriumExport $export): bool
    {
        return $this->isInternal($user)
            && ($export->period === null || $this->preview($user, $export->period));
    }

    private function isInternal(User $user): bool
    {
        return $user->isActive() && $user->hasRole(['staff', 'admin', 'notary']);
    }
}
