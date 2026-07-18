<?php

namespace App\Enums;

enum RepertoriumEntryStatus: string
{
    case Active = 'active';
    case Void = 'void';

    public static function label(?string $status): string
    {
        return match ($status) {
            self::Active->value => 'Aktif',
            self::Void->value => 'Dibatalkan',
            default => 'Tidak diketahui',
        };
    }
}
