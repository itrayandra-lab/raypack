<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Company extends Model
{
    protected $table = 'm_company';
    
    protected $fillable = [
        'nama',
        'code',
        'address',
        'npwp',
        'phone',
        'email',
        'logo_path'
    ];

    public function scopeForDataTable($query)
    {
        return $query->select(['id', 'nama', 'code', 'address', 'npwp', 'phone', 'email', 'logo_path']);
    }

    public function getShortAddressAttribute()
    {
        return Str::limit($this->address, 50);
    }

    public function getFormattedNpwpAttribute()
    {
        return $this->npwp ?? '-';
    }

    public function getFormattedPhoneAttribute()
    {
        return $this->phone ?? '-';
    }

    public function getFormattedEmailAttribute()
    {
        return $this->email ?? '-';
    }
}
