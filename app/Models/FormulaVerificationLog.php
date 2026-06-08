<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormulaVerificationLog extends Model
{
    protected $table = 't_formula_verification_log';

    protected $fillable = [
        'purchase_order_item_id',
        'old_formula_id',
        'new_formula_id',
        'product_id',
        'old_product_formulation_id',
        'new_product_formulation_id',
        'action',
        'status_verif',
        'notes',
        'changed_by',
    ];

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function oldFormula()
    {
        return $this->belongsTo(Formula::class, 'old_formula_id');
    }

    public function newFormula()
    {
        return $this->belongsTo(Formula::class, 'new_formula_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
