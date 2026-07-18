<?php

namespace App\Enums;

enum StaffApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public static function normalize(?string $status): ?string
    {
        return match ($status) {
            null => null,
            'pending' => self::Pending->value,
            'approved', 'active' => self::Approved->value,
            'rejected', 'blocked', 'inactive', 'resigned' => self::Rejected->value,
            default => $status,
        };
    }

    public static function isApproved(?string $status): bool
    {
        return self::normalize($status) === self::Approved->value;
    }

    public static function label(?string $status): string
    {
        return match (self::normalize($status)) {
            self::Pending->value => 'Menunggu ACC',
            self::Approved->value => 'Disetujui',
            self::Rejected->value => 'Ditolak',
            default => 'Tidak Berlaku',
        };
    }
}
