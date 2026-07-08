<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingTambahanBahanBaku extends Model
{
    protected $table = 't_mixing_tambahan_bahan_baku';

    protected $fillable = [
        'mixing_id',
        'stock_id',
        'ingredient_master_id',
        'batch_no',
        'percentage',
        'qty_added',
    ];

    public function mixing()
    {
        return $this->belongsTo(Mixing::class, 'mixing_id');
    }

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }
}
