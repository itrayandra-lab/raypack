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

    public function brands()
    {
        return $this->belongsToMany(Brand::class, 'm_brand_contact', 'contact_id', 'brand_id')
            ->withTimestamps();
    }

    public function getFullNameAttribute()
    {
        if ($this->salutation) {
            return $this->salutation . ' ' . $this->pic_name;
        }
        return $this->pic_name;
    }
}
