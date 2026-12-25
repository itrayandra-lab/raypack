<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryOrderExtra extends Model
{
    public const KINDS = ['KOMPONEN' => 'Komponen', 'REJECT' => 'Pengganti reject'];

    protected $fillable = ['delivery_order_id', 'kind', 'description', 'qty', 'qty_per_carton'];
}
