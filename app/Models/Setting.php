<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use LogsActivity;

    protected $fillable = ['key', 'value'];

    // Nilai default dipakai jika belum pernah diubah Owner.
    public const DEFAULTS = [
        'jis_lokal' => '300',
        'jis_import' => '500',
        'min_margin' => '0',
        'company_name' => 'PT. RAYANDRA ATAULLAH ARYAGUNA',
        'company_tagline' => 'Raypack — Packaging Lokal & Impor',
        'company_address' => 'Ruko Emerald Blok AA1 No.15, Jl. Jombang Raya, Parigi, Pondok Aren, Tangerang Selatan, Banten 15227',
        'company_phone' => '',
        'company_email' => '',
        'bank_account' => '',
        'signer_name' => '',
        'quote_terms' => "Harga belum termasuk pajak\nHarga sample akan mengurangi harga saat PO\nWaktu produksi 40 hari, sample dikirim lewat video\nWaktu pengiriman 30 hari",
    ];

    public static function get(string $key): string
    {
        return static::allValues()[$key] ?? self::DEFAULTS[$key];
    }

    public static function getNumber(string $key): float
    {
        return (float) static::get($key);
    }

    public static function put(string $key, string|int|float|null $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        app()->forgetInstance('settings.values');
    }

    // Dibaca sekali per request, supaya daftar panjang tidak memicu query berulang.
    private static function allValues(): array
    {
        if (! app()->bound('settings.values')) {
            app()->instance('settings.values', static::query()->pluck('value', 'key')->all());
        }

        return app('settings.values');
    }
}
