<?php

namespace App\Enums;

enum DocumentRequestStatus: string
{
    case Pending = 'pending';
    case Uploaded = 'uploaded';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public static function normalize(?string $status): ?string
    {
        return match ($status) {
            'requested' => self::Pending->value,
            'verified', 'accepted' => self::Approved->value,
            'declined' => self::Rejected->value,
            default => $status,
        };
    }
}
