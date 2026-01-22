<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'm_supplier';
    
    protected $fillable = [
        'prefix',
        'supplier_name',
        'supplier_code',
        'supplier_type',
        'address',
        'phone',
        'email',
        'contact_person',
        'status'
    ];

    public function rawMaterials()
    {
        return $this->hasMany(RawMaterial::class, 'supplier_id');
    }

    public function getFullNameAttribute()
    {
        return $this->prefix ? $this->prefix . ' ' . $this->supplier_name : $this->supplier_name;
    }
}
