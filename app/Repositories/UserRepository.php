<?php

namespace App\Repositories;

use App\Models\User;

/**
 * Mengelola seluruh query database terkait user.
 */
class UserRepository
{
    /**
     * Mencari user berdasarkan email.
     */
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    /**
     * Mencari akun staf berdasarkan email.
     */
    public function findStaffByEmail(string $email): ?User
    {
        return User::query()
            ->where('email', $email)
            ->where('role', 'staff')
            ->first();
    }

    /**
     * Mengecek apakah akun notaris sudah pernah dibuat.
     */
    public function notaryExists(): bool
    {
        return User::query()->whereIn('role', ['notary', 'notaris'])->exists();
    }

    /**
     * Mengambil akun staf yang menunggu persetujuan notaris.
     */
    public function pendingStaff()
    {
        return User::query()
            ->where('role', 'staff')
            ->where(function ($query) {
                $query->where('status', 'pending')
                    ->orWhere('approval_status', 'pending');
            })
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Membuat user baru.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * Menyimpan waktu login terakhir.
     */
    public function updateLastLogin(User $user): void
    {
        $user->forceFill(['last_login_at' => now()])->save();
    }
}
