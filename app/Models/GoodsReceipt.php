<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoodsReceipt extends Model
{
    use HasFactory;

    protected $table = 't_goods_receipts';

    const DESTINATIONS = [
        'Gudang Bahan Baku',
        'Gudang Kemasan',
        'Gudang Produk Jadi',
        'Office',
        'Myklon',
    ];

    protected $fillable = [
        'procurement_order_id',
        'receipt_number',
        'destination',
        'received_date',
        'delivery_note',
        'supplier_id',
        'warehouse_id',
        'customer_id',
        'attachment_file',
        'sender_name',
        'notes',
        'status',
        'created_by_id',
        'updated_by_id',
    ];

    protected $casts = [
        'received_date' => 'date',
    ];

    public static function generateReceiptNumber(): string
    {
        $year   = date('y');
        $month  = date('m');
        $prefix = "GR{$year}{$month}-";

        $last = self::where('receipt_number', 'like', "{$prefix}%")
            ->orderBy('receipt_number', 'desc')
            ->first();

        $newNumber = $last ? ((int) substr($last->receipt_number, -4)) + 1 : 1;

        return sprintf('%s%04d', $prefix, $newNumber);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function procurementOrder()
    {
        return $this->belongsTo(ProcurementOrder::class, 'procurement_order_id');
    }

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class, 'goods_receipt_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
}
