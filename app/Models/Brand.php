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

    // Pemilik utama brand
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // Semua customer yang bisa menggunakan brand ini (many-to-many)
    public function customers()
    {
        return $this->belongsToMany(Customer::class, 'm_brand_customer')->withTimestamps();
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
