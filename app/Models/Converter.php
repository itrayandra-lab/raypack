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
        'rate',
        'type_id'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'rate' => 'decimal:6'
    ];

    public function fromCurrency()
    {
        return $this->belongsTo(Attribute::class , 'from_currency_id');
    }

    public function toCurrency()
    {
        return $this->belongsTo(Attribute::class , 'to_currency_id');
    }
}
