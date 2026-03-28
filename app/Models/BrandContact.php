<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrandContact extends Model
{
    protected $table = 'm_brand_contact';

    protected $fillable = ['brand_id', 'contact_id'];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function contact()
    {
        return $this->belongsTo(CustomerContact::class, 'contact_id');
    }
}
