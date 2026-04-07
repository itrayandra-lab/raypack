<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoChangeRequest extends Model
{
    protected $table = 't_po_change_requests';

    protected $fillable = [
        'purchase_order_id', 'scope', 'status',
        'status_before_lock', 'requested_by',
        'reviewed_by', 'reviewed_at', 'reviewer_notes',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function details()
    {
        return $this->hasMany(PoChangeRequestDetail::class, 'change_request_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** Terapkan semua perubahan ke PO & items */
    public function apply(): void
    {
        $po = $this->purchaseOrder;

        $headerChanges = [];
        $itemChanges   = [];

        foreach ($this->details as $detail) {
            if ($detail->scope === 'header') {
                $headerChanges[$detail->field_name] = $detail->new_value;
            } elseif ($detail->item_id) {
                $itemChanges[$detail->item_id][$detail->field_name] = $detail->new_value;
            }
            // item_id null = item baru, skip untuk sekarang (belum support tambah item via CR)
        }

        if (!empty($headerChanges)) {
            $po->update($headerChanges);
        }

        foreach ($itemChanges as $itemId => $fields) {
            if (!$itemId) continue;
            PurchaseOrderItem::where('id', $itemId)->update($fields);
        }
    }

    /** Batalkan — tidak ada yang perlu di-revert karena PO tidak di-lock */
    public function revert(): void
    {
        // PO tidak di-lock, tidak ada yang perlu dikembalikan
    }
}
