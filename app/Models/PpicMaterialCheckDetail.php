<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpicMaterialCheckDetail extends Model
{
    protected $table = 't_ppic_material_check_detail';

    protected $fillable = [
        'check_id',
        'ingredient_master_id',
        'formula_detail_id',
        'percentage',
        'qty_kebutuhan',
        'qty_tersedia',
        'status_ketersediaan',
        'selisih_kekurangan',
        'stock_reserve_id',
        'pr_item_id',
    ];

    protected $casts = [
        'percentage'         => 'decimal:3',
        'qty_kebutuhan'      => 'decimal:3',
        'qty_tersedia'       => 'decimal:3',
        'selisih_kekurangan' => 'decimal:3',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function check()
    {
        return $this->belongsTo(PpicMaterialCheck::class, 'check_id');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function formulaDetail()
    {
        return $this->belongsTo(FormulaDetail::class, 'formula_detail_id');
    }

    public function stockReserve()
    {
        return $this->belongsTo(StockReserve::class, 'stock_reserve_id');
    }

    public function prItem()
    {
        return $this->belongsTo(\App\Models\PurchaseRequestItem::class, 'pr_item_id');
    }
}
