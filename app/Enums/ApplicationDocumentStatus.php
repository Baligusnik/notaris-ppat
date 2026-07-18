<?php

namespace App\Enums;

enum ApplicationDocumentStatus: string
{
    case Pending = 'pending';
    case Uploaded = 'uploaded';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Replaced = 'replaced';

    public static function normalize(?string $status): ?string
    {
        return match ($status) {
            'verified', 'accepted' => self::Approved->value,
            'declined' => self::Rejected->value,
            default => $status,
        };
    }
}
