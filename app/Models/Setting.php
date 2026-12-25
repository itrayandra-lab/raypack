<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    // Nilai default dipakai jika belum pernah diubah Owner.
    public const DEFAULTS = [
        'jis_lokal' => '300',
        'jis_import' => '500',
        'min_margin' => '0',
    ];

    public static function get(string $key): string
    {
        return static::query()->where('key', $key)->value('value') ?? self::DEFAULTS[$key];
    }

    public static function getNumber(string $key): float
    {
        return (float) static::get($key);
    }

    public static function put(string $key, string|int|float $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }
}
