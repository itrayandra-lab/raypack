<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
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

    public function brands()
    {
        return $this->hasMany(Brand::class);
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
