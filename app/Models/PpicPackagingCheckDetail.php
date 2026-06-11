<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicPackagingCheckDetail extends Model
{
    protected $table = 't_ppic_packaging_check_detail';

    protected $fillable = [
        'check_id',
        'packaging_type_id',
        'supplier_id',
        'qty_kebutuhan',
        'status_ketersediaan',
        'selisih_kekurangan',
        'stock_reserve_id',
        'pr_item_id',
    ];

    protected $casts = [
        'qty_kebutuhan'      => 'decimal:3',
        'selisih_kekurangan' => 'decimal:3',
    ];

    public function check()
    {
        return $this->belongsTo(PpicPackagingCheck::class, 'check_id');
    }

    public function packagingType()
    {
        return $this->belongsTo(PackagingType::class, 'packaging_type_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function stockReserve()
    {
        return $this->belongsTo(StockReserve::class, 'stock_reserve_id');
    }

    public function prItem()
    {
        return $this->belongsTo(PurchaseRequestItem::class, 'pr_item_id');
    }
}
