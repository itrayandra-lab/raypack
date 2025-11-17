<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductNetWeight extends Model
{
    use HasFactory;

    protected $table = 'product_net_weights'; 

    protected $fillable = [
        'product_id',
        'net_weight',
        'unit',
    ];

    protected $casts = [
        'net_weight' => 'decimal:2',
    ];

    
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}