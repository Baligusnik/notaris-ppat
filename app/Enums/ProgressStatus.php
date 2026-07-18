<?php

namespace App\Enums;

enum ProgressStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case WaitingClient = 'waiting_client';
    case Completed = 'completed';
    case Skipped = 'skipped';

    public static function normalize(?string $status): ?string
    {
        return match ($status) {
            'current', 'running', 'in_progress' => self::InProgress->value,
            'done', 'completed' => self::Completed->value,
            'need_document', 'waiting_document', 'waiting_client' => self::WaitingClient->value,
            'pending' => self::Pending->value,
            'skipped' => self::Skipped->value,
            default => $status,
        };
    }

    public static function label(?string $status): string
    {
        return match (self::normalize($status)) {
            self::Pending->value => 'Belum Dimulai',
            self::InProgress->value => 'Sedang Diproses',
            self::WaitingClient->value => 'Menunggu Client',
            self::Completed->value => 'Selesai',
            self::Skipped->value => 'Dilewati',
            default => 'Status Tidak Dikenal',
        };
    }
}
