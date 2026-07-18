<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case InProcess = 'in_process';
    case WaitingClient = 'waiting_client';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    public static function normalize(?string $status): ?string
    {
        return match ($status) {
            'pending' => self::Submitted->value,
            'processing', 'validated' => self::InProcess->value,
            'waiting_document', 'need_document', 'waiting_client' => self::WaitingClient->value,
            'done' => self::Completed->value,
            default => $status,
        };
    }

    public static function label(?string $status): string
    {
        return match (self::normalize($status)) {
            self::Draft->value => 'Draft',
            self::Submitted->value => 'Diajukan',
            self::InProcess->value => 'Sedang Diproses',
            self::WaitingClient->value => 'Menunggu Tindakan Anda',
            self::Completed->value => 'Selesai',
            self::Cancelled->value => 'Dibatalkan',
            self::Rejected->value => 'Ditolak',
            default => 'Status Tidak Dikenal',
        };
    }

    public static function badgeClass(?string $status): string
    {
        return match (self::normalize($status)) {
            self::Completed->value => 'done',
            self::WaitingClient->value => 'waiting',
            self::Cancelled->value, self::Rejected->value => 'danger',
            self::InProcess->value => 'processing',
            default => 'neutral',
        };
    }

    public static function isFinal(?string $status): bool
    {
        return in_array(self::normalize($status), [
            self::Completed->value,
            self::Cancelled->value,
            self::Rejected->value,
        ], true);
    }
}
