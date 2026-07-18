<?php

namespace App\Enums;

enum RepertoriumType: string
{
    case NotarialDeed = 'notarial_deed';
    case Legalization = 'legalization';
    case Waarmerking = 'waarmerking';
    case BillProtest = 'bill_protest';
    case Ppat = 'ppat';

    public static function normalize(?string $value): ?string
    {
        return match ($value) {
            'notary', 'notarial_deed', 'akta_notaris' => self::NotarialDeed->value,
            'legalisasi', 'legalization', 'legalisir' => self::Legalization->value,
            'waarmerking', 'waarmarking', 'waarmerking_register' => self::Waarmerking->value,
            'protest', 'bill_protest', 'wasel', 'wesel', 'wasel_protes' => self::BillProtest->value,
            'ppat', 'repertorium_ppat' => self::Ppat->value,
            default => null,
        };
    }

    public static function legacyCategory(string $type): string
    {
        return match (self::normalize($type)) {
            self::NotarialDeed->value => 'notary',
            self::BillProtest->value => 'protest',
            self::Legalization->value => 'legalization',
            self::Waarmerking->value => 'waarmerking',
            self::Ppat->value => 'ppat',
            default => $type,
        };
    }

    public static function label(?string $type): string
    {
        return match (self::normalize($type)) {
            self::NotarialDeed->value => 'Akta Notaris',
            self::Legalization->value => 'Legalisasi',
            self::Waarmerking->value => 'Waarmerking',
            self::BillProtest->value => 'Wasel Protes',
            self::Ppat->value => 'Repertorium PPAT',
            default => 'Repertorium',
        };
    }

    public static function description(?string $type): string
    {
        return match (self::normalize($type)) {
            self::NotarialDeed->value => 'Buku repertorium akta notaris bulanan.',
            self::Legalization->value => 'Register legalisasi tanda tangan.',
            self::Waarmerking->value => 'Register waarmerking surat di bawah tangan.',
            self::BillProtest->value => 'Register wasel atau cheque yang diprotes.',
            self::Ppat->value => 'Buku daftar akta PPAT. Field final perlu validasi Notaris/PPAT.',
            default => 'Register repertorium.',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function requiredFields(?string $type): array
    {
        return match (self::normalize($type)) {
            self::NotarialDeed->value => ['deed_number', 'entry_date', 'document_title', 'party_names'],
            self::Legalization->value => ['entry_date', 'document_title', 'signer_name'],
            self::Waarmerking->value => ['letter_date', 'registered_date', 'document_title', 'signer_name'],
            self::BillProtest->value => ['deed_number', 'entry_date', 'protested_to', 'protester', 'instrument_date', 'due_date'],
            self::Ppat->value => ['deed_number', 'entry_date', 'ppat_deed_type', 'party_primary', 'party_secondary'],
            default => ['entry_date', 'document_title'],
        };
    }

    public static function usesMonthlyNumber(?string $type): bool
    {
        return in_array(self::normalize($type), [
            self::NotarialDeed->value,
            self::Legalization->value,
            self::Waarmerking->value,
            self::BillProtest->value,
            self::Ppat->value,
        ], true);
    }

    public static function usesDeedNumber(?string $type): bool
    {
        return in_array(self::normalize($type), [
            self::NotarialDeed->value,
            self::BillProtest->value,
            self::Ppat->value,
        ], true);
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => self::label($type->value)])
            ->all();
    }
}
