<?php

namespace App\Models;

use App\Enums\ProductionCategory;
use Illuminate\Database\Eloquent\Model;

class Production extends Model
{
    protected $table = 't_production';

    protected $fillable = [
        'production_no',
        'check_id',
        'po_id',
        'po_item_id',
        'product_id',
        'formula_id',
        'category',
        'netto',
        'uom_id',
        'qty_po',
        'qty_production',
        'total_production',
        'total_lot',
        'machine_id',
        'warehouse_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'category' => ProductionCategory::class,
    ];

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

    public function poItems()
    {
        return $this->hasMany(ProductionPoItem::class, 'production_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function machine()
    {
        return $this->belongsTo(ResourceMachine::class, 'machine_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(ProductionItem::class, 'production_id');
    }
}
