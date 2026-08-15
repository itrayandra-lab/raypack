<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryNote extends Model
{
    use HasFactory;

    protected $table = 't_delivery_note';

    protected $fillable = [
        'sj_no',
        'order_number',
        'po_id',
        'po_date',
        'category_id',
        'delivery_date',
        'customer_id',
        'customer_address_id',
        'address_name',
        'delivery_address',
        'phone_number',
        'receiver_name',
        'sender_id',
        'status',
        'note',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'delivery_date' => 'date:Y-m-d',
        'po_date'       => 'date:Y-m-d',
    ];

    public function po()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function category()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'category_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function customerAddress()
    {
        return $this->belongsTo(CustomerAddress::class, 'customer_address_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items()
    {
        return $this->hasMany(DeliveryNoteItem::class, 'delivery_note_id')->orderBy('row_number');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'surat_jalan_id');
    }
}
