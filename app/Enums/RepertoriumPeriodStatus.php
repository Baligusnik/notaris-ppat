<?php

namespace App\Enums;

enum RepertoriumPeriodStatus: string
{
    case Open = 'open';
    case Locked = 'locked';
    case Archived = 'archived';

    public static function label(?string $status): string
    {
        return match ($status) {
            self::Open->value => 'Terbuka',
            self::Locked->value => 'Terkunci',
            self::Archived->value => 'Arsip',
            default => 'Tidak diketahui',
        };
    }
}
