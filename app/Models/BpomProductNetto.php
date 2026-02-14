<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BpomProductNetto extends Model
{
    use HasFactory;

    protected $table = 't_bpom_product_netto';

    protected $fillable = [
        'product_id',
        'netto_value',
        'uom_id'
    ];

    protected $casts = [
        'netto_value' => 'decimal:2'
    ];

    public function product()
    {
        return $this->belongsTo(BpomProduct::class, 'product_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function getFormattedNettoAttribute()
    {
        if ($this->netto_value && $this->uom) {
            return number_format($this->netto_value, 0) . ' ' . $this->uom->symbol;
        }
        return '-';
    }
}
