<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;
    protected $table = 'm_product_variants';
    
    protected $fillable = [
        'product_id',
        'netto',
        'uom_id'
    ];

    protected $casts = [
        'netto' => 'decimal:3'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class);
    }

    public function getDisplayNameAttribute()
    {
        return trim($this->formatted_netto . ' ' . ($this->uom->symbol ?? ''));
    }

    public function getFormattedNettoAttribute()
    {
        if ($this->netto === null) {
            return '';
        }
        return rtrim(rtrim(number_format($this->netto, 3, '.', ''), '0'), '.');
    }
}