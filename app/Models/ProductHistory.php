<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductHistory extends Model
{
    protected $table = 't_product_histories';

    protected $fillable = [
        'product_id',
        'formulation_id',
        'no_bpom',
        'no_halal',
        'no_kemenkes',
        'status',
        'pendaftar_bpom',
        'name',
        'changed_by',
        'notes',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
