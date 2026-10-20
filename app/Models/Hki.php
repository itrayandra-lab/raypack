<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hki extends Model
{
    protected $table = 't_hki';

    protected $fillable = [
        'customer_id',
        'brand_id',
        'ktp_file',
        'email',
        'phone',
        'mailing_address',
        'logo_file',
        'signature_file',
        'created_by',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function classes()
    {
        return $this->hasMany(HkiClass::class, 'hki_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
