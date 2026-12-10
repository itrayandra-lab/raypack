<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PoChangeRequestDetail extends Model
{
    protected $table = 't_po_change_request_details';

    protected $fillable = [
        'change_request_id', 'scope', 'item_id', 'group_key',
        'field_name', 'model_class', 'old_value', 'new_value',
    ];

    public function changeRequest()
    {
        return $this->belongsTo(PoChangeRequest::class, 'change_request_id');
    }

    public function item()
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'item_id');
    }
}
