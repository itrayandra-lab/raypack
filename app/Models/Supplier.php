<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use \App\Traits\HasBankAccounts;
    protected $table = 'm_supplier';

    protected $fillable = [
        'prefix',
        'supplier_name',
        'supplier_code',
        'supplier_type_id',
        'address',
        'phone',
        'email',
        'contact_person',
        'status'
    ];

    public function type()
    {
        return $this->belongsTo(MasterData\Attribute::class , 'supplier_type_id');
    }

    public function rawMaterials()
    {
        return $this->hasMany(IngredientsTechnical::class, 'supplier_id');
    }

    public function getFullNameAttribute()
    {
        return $this->prefix ? $this->prefix . ' ' . $this->supplier_name : $this->supplier_name;
    }
}
