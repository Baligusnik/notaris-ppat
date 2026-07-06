<?php

namespace App\Policies;

use App\Models\User;

class MaintenancePolicy
{
    public function access(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.access');
    }

    public function backup(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.backup');
    }

    public function restore(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.restore');
    }

    public function downloadBackup(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.backup.download');
    }

    public function deleteBackup(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.backup.delete');
    }

    public function clearCache(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.cache.clear');
    }

    public function restartQueue(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.queue.restart');
    }

    public function emergency(User $user): bool
    {
        return $this->superAdminCan($user, 'maintenance.emergency');
    }

    private function superAdminCan(User $user, string $permission): bool
    {
        return $user->isActive()
            && $user->hasRole(config('maintenance.super_admin_roles', ['notary', 'super_admin']))
            && $user->hasPermission($permission);
    }
}
