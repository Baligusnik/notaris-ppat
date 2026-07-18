<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case AlternativeProposed = 'alternative_proposed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public static function normalize(?string $status): ?string
    {
        return match ($status) {
            'requested' => self::Pending->value,
            'alternative', 'rescheduled' => self::AlternativeProposed->value,
            'confirmed' => self::Approved->value,
            default => $status,
        };
    }

    public static function label(?string $status): string
    {
        return match (self::normalize($status)) {
            self::Pending->value => 'Menunggu Konfirmasi',
            self::Approved->value => 'Disetujui',
            self::AlternativeProposed->value => 'Jadwal Alternatif Diajukan',
            self::Rejected->value => 'Ditolak',
            self::Cancelled->value => 'Dibatalkan',
            self::Completed->value => 'Selesai',
            default => 'Status Tidak Dikenal',
        };
    }
}
