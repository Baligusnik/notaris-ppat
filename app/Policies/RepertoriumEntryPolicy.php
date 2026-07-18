<?php

namespace App\Policies;

use App\Models\DeedNumbering;
use App\Models\RepertoriumPeriod;
use App\Models\User;

class RepertoriumEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isInternal($user);
    }

    public function view(User $user, DeedNumbering $entry): bool
    {
        return $this->isInternal($user);
    }

    public function create(User $user, RepertoriumPeriod $period): bool
    {
        return $this->isInternal($user) && $period->isOpen();
    }

    public function update(User $user, DeedNumbering $entry): bool
    {
        return $this->isInternal($user)
            && $entry->period?->isOpen()
            && $entry->status === 'active';
    }

    public function delete(User $user, DeedNumbering $entry): bool
    {
        return $user->isActive()
            && $user->hasRole('notary')
            && $entry->period?->isOpen()
            && $entry->status === 'active';
    }

    private function isInternal(User $user): bool
    {
        return $user->isActive() && $user->hasRole(['staff', 'admin', 'notary']);
    }
}
