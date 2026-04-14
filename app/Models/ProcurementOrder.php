<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProcurementOrder extends Model
{
    use HasFactory;

    protected $table = 't_procurement_order';

    protected $fillable = [
        'po_number', 'po_date', 'supplier_id', 'currency', 'exchange_rate',
        'subtotal', 'discount_amount', 'tax_amount', 'grand_total',
        'status', 'payment_terms', 'delivery_address', 'note', 'created_by',
    ];

    protected $casts = [
        'po_date'         => 'date',
        'exchange_rate'   => 'decimal:4',
        'subtotal'        => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'grand_total'     => 'decimal:2',
    ];

    public static $statusMap = [
        'Draft'     => ['label' => 'Draft',     'color' => 'default'],
        'Sent'      => ['label' => 'Terkirim',  'color' => 'info'],
        'Open'      => ['label' => 'Open',      'color' => 'primary'],
        'Closed'    => ['label' => 'Selesai',   'color' => 'success'],
        'Cancelled' => ['label' => 'Dibatalkan','color' => 'danger'],
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(ProcurementOrderItem::class, 'procurement_order_id');
    }

    public function recalculateTotals(): void
    {
        $subtotal = $this->items->sum('total_price');
        $this->update([
            'subtotal'    => $subtotal,
            'grand_total' => $subtotal - $this->discount_amount + $this->tax_amount,
        ]);
    }
}
