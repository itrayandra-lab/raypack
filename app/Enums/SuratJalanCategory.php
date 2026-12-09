<?php

namespace App\Enums;

enum SuratJalanCategory: string
{
    case BB = 'BB';
    case FG = 'FG';
    case KMS = 'KMS';
    case BRG = 'BRG';
    case REG = 'REG';

    public function label(): string
    {
        return match ($this) {
            self::BB => 'Bahan Baku',
            self::FG => 'Finish Good',
            self::KMS => 'Kemasan',
            self::BRG => 'Barang',
            self::REG => 'Registrasi',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn($case) => [$case->value => $case->label()])
            ->all();
    }
}
