<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $table = 't_invoice_items';

    protected $fillable = [
        'invoice_id',
        'description',
        'netto',
        'qty',
        'price',
        'subtotal',
    ];

    protected $casts = [
        'netto' => 'decimal:2',
        'qty' => 'decimal:2',
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
