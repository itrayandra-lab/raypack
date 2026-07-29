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
        $newItemGroups = []; // [ 'group_key' => [ field => value ] ]
        $deletedItemIds = []; // Item IDs yang harus dihapus

        // Fields yang boleh di-update di header PO
        $allowedHeaderFields = [
            'po_number', 'po_date', 'customer_id', 'brand_id', 'supplier_id',
            'po_category', 'currency_id', 'subtotal', 'tax_status', 'tax', 'grand_total',
            'note',
        ];

        foreach ($this->details as $detail) {
            if ($detail->scope === 'header') {
                if (in_array($detail->field_name, $allowedHeaderFields)) {
                    $headerChanges[$detail->field_name] = $detail->new_value;
                }
            } elseif ($detail->scope === 'item' && $detail->item_id) {
                // Cek apakah ini penghapusan item
                if ($detail->field_name === '_deleted' && $detail->new_value == true) {
                    $deletedItemIds[] = $detail->item_id;
                } else {
                    $itemChanges[$detail->item_id][$detail->field_name] = $detail->new_value;
                }
            } elseif ($detail->scope === 'item' && is_null($detail->item_id)) {
                // Item baru — group by created_at timestamp (semua field 1 item baru punya timestamp sama)
                $key = $detail->created_at->format('Y-m-d H:i:s');
                $newItemGroups[$key][$detail->field_name] = $detail->new_value;
            }
        }

        // Apply header changes
        if (!empty($headerChanges)) {
            $po->update($headerChanges);
        }

        // Delete removed items
        if (!empty($deletedItemIds)) {
            PurchaseOrderItem::whereIn('id', $deletedItemIds)
                ->where('purchase_orders_id', $po->id)
                ->delete();
        }

        // Apply existing item changes
        foreach ($itemChanges as $itemId => $fields) {
            PurchaseOrderItem::where('id', $itemId)
                ->where('purchase_orders_id', $po->id)
                ->update($fields);
        }

        // Create new items
        foreach ($newItemGroups as $fields) {
            PurchaseOrderItem::create(array_merge([
                'purchase_orders_id' => $po->id,
                'currency_rate'      => 1,
            ], $fields));
        }
    }

    /** Batalkan — tidak ada yang perlu di-revert karena PO tidak di-lock */
    public function revert(): void
    {
        // PO tidak di-lock, tidak ada yang perlu dikembalikan
    }
}
