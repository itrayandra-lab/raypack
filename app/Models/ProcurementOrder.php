<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProcurementOrder extends Model
{
    use HasFactory;

    protected $table = 't_procurement_order';

    protected $fillable = [
        'po_number', 'po_date', 'supplier_id',
        'subtotal', 'discount_mode', 'discount_percentage', 'discount_amount',
        'tax_amount', 'grand_total',
        'is_ppn', 'tax_rate',
        'status', 'payment_terms', 'delivery_address', 'note', 'created_by',
        'received_date', 'delivery_note', 'sender_name', 'delivery_attachment', 'delivery_notes',
        'sent_date',
        'original_po_id', 'source_return_id',
    ];

    protected $casts = [
        'po_date'              => 'date',
        'sent_date'            => 'date',
        'is_ppn'               => 'boolean',
        'tax_rate'             => 'decimal:2',
        'subtotal'             => 'decimal:2',
        'discount_percentage'  => 'decimal:2',
        'discount_amount'      => 'decimal:2',
        'tax_amount'           => 'decimal:2',
        'grand_total'          => 'decimal:2',
    ];

    public static $statusMap = [
        'Draft'     => ['label' => 'Draft',                 'color' => 'default'],
        'Sent'      => ['label' => 'Dikirim ke Supplier',   'color' => 'info'],
        'InDelivery'=> ['label' => 'Sedang Dikirim',        'color' => 'warning'],
        'Partial'   => ['label' => 'Diterima Sebagian',     'color' => 'primary'],
        'Received'  => ['label' => 'Diterima',              'color' => 'success'],
        'Return'    => ['label' => 'Retur',                 'color' => 'warning'],
        'Cancelled' => ['label' => 'Dibatalkan',            'color' => 'danger'],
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

    public function additionalCosts()
    {
        return $this->hasMany(ProcurementOrderAdditionalCost::class, 'procurement_order_id');
    }

    public function returBarang()
    {
        return $this->hasMany(\App\Models\ReturBarang::class, 'procurement_order_id');
    }

    // ─── Rantai Penggantian (replacement chain) ───

    /** PO asal, jika PO ini adalah barang pengganti hasil retur. */
    public function originalPo()
    {
        return $this->belongsTo(self::class, 'original_po_id');
    }

    /** Return penyebab dibuatnya PO pengganti ini. */
    public function sourceReturn()
    {
        return $this->belongsTo(\App\Models\ReturBarang::class, 'source_return_id');
    }

    /** PO-PO pengganti yang lahir dari PO ini. */
    public function replacements()
    {
        return $this->hasMany(self::class, 'original_po_id');
    }

    public function recalculateTotals(): void
    {
        $this->loadMissing('additionalCosts');

        $subtotal   = $this->items->sum('total_price');
        $discAmount = $this->discount_mode === 'percentage'
            ? round($subtotal * $this->discount_percentage / 100, 2)
            : (float) $this->discount_amount;
        $afterDisc  = $subtotal - $discAmount;
        $taxAmount  = $this->is_ppn ? round($afterDisc * $this->tax_rate / 100, 2) : 0;
        $additionalCostTotal = $this->additionalCosts->where('type', 'charge_ex')->sum('amount');
        $this->update([
            'subtotal'         => $subtotal,
            'discount_amount'  => $discAmount,
            'tax_amount'       => $taxAmount,
            'grand_total'      => $afterDisc + $taxAmount + $additionalCostTotal,
        ]);
    }
}
