<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Company extends Model
{
    use \App\Traits\HasBankAccounts;
    protected $table = 'm_company';
    
    protected $fillable = [
        'nama',
        'code',
        'address',
        'color',
        'npwp',
        'phone',
        'email',
        'email_delivery_note',
        'email_purchase_order',
        'logo_path',
        'letterhead_portrait_header',
        'letterhead_portrait_footer'
    ];

    public function scopeForDataTable($query)
    {
        return $query->select(['id', 'nama', 'code', 'address', 'color', 'npwp', 'phone', 'email', 'email_delivery_note', 'email_purchase_order', 'logo_path', 'letterhead_portrait_header', 'letterhead_portrait_footer']);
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

    public function users()
    {
        return $this->belongsToMany(User::class, 't_access_company')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function activeUsers()
    {
        return $this->belongsToMany(User::class, 't_access_company')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
