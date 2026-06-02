<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoodsReceiptItem extends Model
{
    use HasFactory;

    protected $table = 't_goods_receipt_items';

    protected $fillable = [
        'goods_receipt_id',
        'procurement_order_item_id',
        'batch_number',
        'expired_date',
        'description',
        'netto',
        'qty',
        'unit_id',
        'notes',
        'attachment',
        'coa_file',
    ];

    protected $casts = [
        'qty'          => 'decimal:3',
        'netto'        => 'decimal:3',
        'expired_date' => 'date',
    ];

    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function unit()
    {
        return $this->belongsTo(Uom::class, 'unit_id');
    }

    public function procurementOrderItem()
    {
        return $this->belongsTo(ProcurementOrderItem::class, 'procurement_order_item_id');
    }
}
