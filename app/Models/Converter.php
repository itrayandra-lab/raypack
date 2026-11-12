<?php

namespace App\Models;

use App\Models\MasterData\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Converter extends Model
{
    use HasFactory;

    protected $table = 'm_converters';

    protected $fillable = [
        'start_date',
        'end_date',
        'from_currency_id',
        'to_currency_id',
        'rate_buy',
        'rate_sell',
        'type_id'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'rate_buy' => 'decimal:6',
        'rate_sell' => 'decimal:6',
    ];

    public function fromCurrency()
    {
        return $this->belongsTo(Attribute::class , 'from_currency_id');
    }

    public function toCurrency()
    {
        return $this->belongsTo(Attribute::class , 'to_currency_id');
    }

    /**
     * Format nominal rupiah untuk tampilan: 18000 => "18.000", 18000.5 => "18.000,5".
     * Tanpa nol di belakang koma.
     */
    public static function formatRate($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $formatted = number_format((float) $value, 6, ',', '.');

        if (str_contains($formatted, ',')) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted;
    }

    /**
     * Ubah input format Indonesia ("18.000" / "18.000,5") menjadi float ("18000" / "18000.5").
     * Mengembalikan null jika input kosong.
     */
    public static function parseRate($input): ?float
    {
        if ($input === null) {
            return null;
        }

        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }

        $normalized = str_replace('.', '', $input);
        $normalized = str_replace(',', '.', $normalized);

        return is_numeric($normalized) ? (float) $normalized : null;
    }
}
