<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionPoItem extends Model
{
    protected $table = 't_production_po_items';

    protected $fillable = [
        'production_id',
        'check_id',
        'po_id',
        'po_item_id',
        'qty',
    ];

    public function production()
    {
        return $this->belongsTo(Production::class, 'production_id');
    }

    public function check()
    {
        return $this->belongsTo(PpicMaterialCheck::class, 'check_id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function poItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'po_item_id');
    }
}
