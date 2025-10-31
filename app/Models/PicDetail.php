<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PicDetail extends Model
{
    use SoftDeletes;

    protected $fillable = ['customer_id', 'supplier_id', 'pic_id'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function pic()
    {
        return $this->belongsTo(Pic::class);
    }
}
