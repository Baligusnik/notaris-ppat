<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Staff = 'staff';
    case Admin = 'admin';
    case Notary = 'notary';

    public static function normalize(?string $role): ?string
    {
        return match ($role) {
            'user', 'client' => self::Client->value,
            'notaris', 'notary' => self::Notary->value,
            'staff' => self::Staff->value,
            'admin' => self::Admin->value,
            default => $role,
        };
    }

    public static function storageValue(?string $role): ?string
    {
        return match (self::normalize($role)) {
            self::Client->value => self::Client->value,
            self::Notary->value => self::Notary->value,
            self::Staff->value => self::Staff->value,
            self::Admin->value => self::Admin->value,
            default => $role,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function internalRoles(): array
    {
        return [self::Staff->value, self::Admin->value, self::Notary->value];
    }

    public static function label(?string $role): string
    {
        return match (self::normalize($role)) {
            self::Client->value => 'Client',
            self::Staff->value => 'Staff',
            self::Admin->value => 'Admin',
            self::Notary->value => 'Notaris',
            default => 'Role Tidak Dikenal',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function legacyMap(): array
    {
        return [
            'user' => self::Client->value,
            'notaris' => self::Notary->value,
        ];
    }
}
