<?php

namespace App\Policies;

use App\Models\RepertoriumPeriod;
use App\Models\User;

class RepertoriumPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isInternal($user);
    }

    public function view(User $user, RepertoriumPeriod $period): bool
    {
        return $this->isInternal($user);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->hasRole('notary');
    }

    public function lock(User $user, RepertoriumPeriod $period): bool
    {
        return $this->create($user) && $period->isOpen();
    }

    public function unlock(User $user, RepertoriumPeriod $period): bool
    {
        return $this->create($user) && $period->isLocked();
    }

    public function archive(User $user, RepertoriumPeriod $period): bool
    {
        return $this->create($user) && $period->isLocked();
    }

    private function isInternal(User $user): bool
    {
        return $user->isActive() && $user->hasRole(['staff', 'admin', 'notary']);
    }
}
