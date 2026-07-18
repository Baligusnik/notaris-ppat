<?php

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Blocked = 'blocked';

    public static function normalize(?string $status): ?string
    {
        return match ($status) {
            'active', 'approved' => self::Active->value,
            'inactive', 'disabled', 'suspended', 'resigned', 'rejected', 'pending' => self::Inactive->value,
            'blocked' => self::Blocked->value,
            default => $status,
        };
    }

    public static function canLogin(?string $status): bool
    {
        return self::normalize($status) === self::Active->value;
    }

    public static function label(?string $status): string
    {
        return match (self::normalize($status)) {
            self::Active->value => 'Aktif',
            self::Inactive->value => 'Tidak Aktif',
            self::Blocked->value => 'Diblokir',
            default => 'Status Tidak Dikenal',
        };
    }
}
