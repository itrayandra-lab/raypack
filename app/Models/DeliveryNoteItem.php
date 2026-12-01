<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryNoteItem extends Model
{
    use HasFactory;

    protected $table = 't_delivery_note_item';

    protected $fillable = [
        'delivery_note_id',
        'row_number',
        'item_type',
        'item_id',
        'po_item_id',
        'product_id',
        'nama_produk',
        'na_number',
        'qty_po',
        'qty',
        'uom_id',
        'qty_dispatched',
        'batch_no',
        'keterangan',
    ];

    protected $casts = [
        'qty'            => 'decimal:3',
        'qty_po'         => 'decimal:3',
        'qty_dispatched' => 'decimal:3',
    ];

    public function deliveryNote()
    {
        return $this->belongsTo(DeliveryNote::class, 'delivery_note_id');
    }

    public function poItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'po_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }
}
