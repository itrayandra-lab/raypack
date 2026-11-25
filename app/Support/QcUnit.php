<?php

namespace App\Support;

/**
 * Satuan default parameter QC (spesifikasi, pengecekan, COA).
 * Viscosity memakai satuan mPa.s: pengguna cukup mengisi angka, satuan ditambahkan saat ditampilkan
 * (form, detail, PDF). Di database nilai disimpan tanpa satuan.
 */
class QcUnit
{
    public const VISCOSITY_UNIT = 'mPa.s';

    public static function isViscosity(string $parameter): bool
    {
        return in_array(strtolower(trim($parameter)), ['viscosity', 'viscositas', 'viskositas'], true);
    }

    /** Buang satuan mPa.s di belakang nilai (bila ada). */
    public static function strip(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim(preg_replace('/\s*mPa\.?\s*s\b\.?\s*$/i', '', $value));
    }

    /** Nilai untuk disimpan / diisikan ke form: Viscosity tanpa satuan, parameter lain apa adanya. */
    public static function normalize(string $parameter, ?string $value): ?string
    {
        return self::isViscosity($parameter) ? self::strip($value) : $value;
    }

    /** Nilai untuk ditampilkan (detail / PDF): Viscosity diberi satuan mPa.s bila berisi nilai. */
    public static function display(string $parameter, ?string $value): ?string
    {
        if (! self::isViscosity($parameter)) {
            return $value;
        }

        $bare = self::strip($value);
        if ($bare === null || $bare === '' || $bare === '-') {
            return $value;
        }

        return $bare . ' ' . self::VISCOSITY_UNIT;
    }
}
