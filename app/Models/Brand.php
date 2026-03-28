<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $table = 'm_brand';
    
    protected $fillable = [
        'customer_id',
        'brand_name',
        'brand_code',
        'haki_number'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sampleRequests()
    {
        return $this->hasMany(SampleRequest::class);
    }

    public function contacts()
    {
        return $this->belongsToMany(CustomerContact::class, 'm_brand_contact', 'brand_id', 'contact_id')
            ->withTimestamps();
    }
}
