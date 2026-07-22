<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequestItem extends Model
{
    use HasFactory;

    protected $table = 't_purchase_request_item';

    protected $fillable = [
        'purchase_request_id',
        'item_type',
        'item_model',
        'item_status',
        'warehouse_status',
        'warehouse_note',
        'warehouse_checked_by',
        'warehouse_checked_at',
        'item_id',
        'item_name',
        'supplier_id',
        'quantity',
        'qty_approved',
        'approval_note',
        'approved_by',
        'approved_at',
        'uom_id',
        'required_date',
        'note',
    ];

    protected $casts = [
        'quantity'            => 'decimal:4',
        'qty_approved'        => 'decimal:4',
        'required_date'       => 'date',
        'approved_at'         => 'datetime',
        'warehouse_checked_at' => 'datetime',
    ];

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class, 'purchase_request_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function ingredientTechnical()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'item_id');
    }

    public function packagingType()
    {
        return $this->belongsTo(PackagingType::class, 'item_id');
    }

    // Resolve linked item based on item_model
    public function getLinkedItemAttribute()
    {
        if ($this->item_model === 'IngredientsTechnical') {
            return $this->ingredientTechnical;
        }
        if ($this->item_model === 'PackagingType') {
            return $this->packagingType;
        }
        return null;
    }

    public function approvedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    public function warehouseChecker()
    {
        return $this->belongsTo(\App\Models\User::class, 'warehouse_checked_by');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function procurementOrderItems()
    {
        return $this->hasMany(ProcurementOrderItem::class, 'purchase_request_item_id');
    }
}