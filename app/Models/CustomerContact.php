<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerContact extends Model
{
    protected $table = 'm_customer_contact';
    
    protected $fillable = [
        'customer_id',
        'salutation',
        'pic_name',
        'position',
        'phone'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
