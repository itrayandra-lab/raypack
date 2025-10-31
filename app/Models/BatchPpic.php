<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BatchPpic extends Model
{
    use HasFactory;

    protected $table = 'batch_ppics';

    protected $fillable = [
        'batch_code',
        'po_number',
        'product_name',
        'netto',
        'formulation',
        'po_qty',
        'production_qty',
        'addition',
        'total_production',
        'machine_id',
        'lot_count',
        'desc',
    ];

    public function machine()
    {
        return $this->belongsTo(Machine::class, 'machine_id', 'id');
    }
}
