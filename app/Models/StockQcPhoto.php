<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Foto bukti pengecekan QC pada stok (bahan baku / kemasan). */
class StockQcPhoto extends Model
{
    protected $table = 't_stock_qc_photo';

    protected $fillable = ['stock_id', 'file_path', 'created_by'];

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }
}
