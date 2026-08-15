<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;
    use \App\Traits\HasBankAccounts;
    protected $table = 'm_customer';
    
    protected $fillable = [
        'nama_customer',
        'greeting',
        'code_cust',
        'address',
        'phone',
        'sales_pic_id'
    ];

    public function salesPic()
    {
        return $this->belongsTo(User::class, 'sales_pic_id');
    }

    public function contacts()
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function addresses()
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function brands()
    {
        return $this->hasMany(Brand::class);
    }

    // Brand yang dipegang customer ini via pivot (many-to-many)
    public function brandAccess()
    {
        return $this->belongsToMany(Brand::class, 'm_brand_customer')->withTimestamps();
    }

    public function sampleRequests()
    {
        return $this->hasMany(SampleRequest::class);
    }

    public function getFullNameAttribute()
    {
        if ($this->greeting) {
            return $this->greeting . ' ' . $this->nama_customer;
        }
        return $this->nama_customer;
    }
}
