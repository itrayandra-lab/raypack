<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FillingPackaging extends Model
{
    protected $table = 't_filling_packaging';

    protected $fillable = [
        'filling_id',
        'stock_id',
        'kemasan_name',
        'batch_no',
        'tanggal_terima',
        'qty',
        'sisa_qty',
        'reject_qty',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_terima' => 'date',
    ];

    public function filling()
    {
        return $this->belongsTo(Filling::class, 'filling_id');
    }

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }
}
