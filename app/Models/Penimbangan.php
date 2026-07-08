<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penimbangan extends Model
{
    protected $table = 't_penimbangan';

    protected $fillable = [
        'production_item_id',
        'check_detail_id',
        'ingredient_master_id',
        'stock_id',
        'nama_bahan',
        'supplier_name',
        'batch_no',
        'qty_required',
        'qty_actual',
        'operator_id',
        'status',
        'qc_id',
        'qc_notes',
        'qc_at',
    ];

    protected $casts = [
        'qty_required' => 'decimal:3',
        'qty_actual'   => 'decimal:3',
        'qc_at'        => 'datetime',
    ];

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    public function checkDetail()
    {
        return $this->belongsTo(PpicMaterialCheckDetail::class, 'check_detail_id');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function qc()
    {
        return $this->belongsTo(User::class, 'qc_id');
    }
}
