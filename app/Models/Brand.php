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
        'haki_number',
        'hki_attachment',
        'hki_start_date',
        'hki_expired_date',
    ];

    protected $casts = [
        'hki_start_date' => 'date',
        'hki_expired_date' => 'date',
    ];

    protected static function booted()
    {
        static::saving(function ($brand) {
            if (!empty($brand->brand_name)) {
                $brand->brand_name = mb_strtoupper(trim($brand->brand_name), 'UTF-8');
            }
            if (!empty($brand->brand_code)) {
                $brand->brand_code = mb_strtoupper(trim($brand->brand_code), 'UTF-8');
            }
        });
    }

    public function setBrandNameAttribute($value)
    {
        $this->attributes['brand_name'] = $value !== null
            ? mb_strtoupper(trim($value), 'UTF-8')
            : null;
    }

    public function setBrandCodeAttribute($value)
    {
        $this->attributes['brand_code'] = $value !== null
            ? mb_strtoupper(trim($value), 'UTF-8')
            : null;
    }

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
