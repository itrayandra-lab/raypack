<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnResolution extends Model
{
    protected $table = 't_return_resolutions';

    protected $fillable = [
        'retur_barang_id',
        'retur_barang_item_id',
        'resolution_type',
        'qty',
        'refund_amount',
        'replacement_po_id',
        'notes',
        'decided_by',
        'decided_at',
    ];

    protected $casts = [
        'qty'           => 'decimal:4',
        'refund_amount' => 'decimal:2',
        'decided_at'    => 'datetime',
    ];

    public const TYPE_REPLACEMENT = 'Replacement';
    public const TYPE_REFUND      = 'Refund';
    public const TYPE_NO_ACTION   = 'NoAction';

    public function returBarang()
    {
        return $this->belongsTo(ReturBarang::class, 'retur_barang_id');
    }

    public function returBarItem()
    {
        return $this->belongsTo(ReturBarangItem::class, 'retur_barang_item_id');
    }

    public function replacementPo()
    {
        return $this->belongsTo(ProcurementOrder::class, 'replacement_po_id');
    }

    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
