<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoaProdukJadi extends Model
{
    protected $table = 't_coa_finished_goods';

    protected $fillable = [
        'production_item_id',
        'product_id',
        'brand_name',
        'product_name',
        'manufacturing_date',
        'batch_number',
        'lot_number',
        'batch_quantity',
        'uom',
        'exp_date',
        'filling_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'manufacturing_date' => 'date',
        'exp_date' => 'date',
        'filling_date' => 'date',
    ];

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function items()
    {
        return $this->hasMany(CoaProdukJadiItem::class, 'coa_finished_good_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
