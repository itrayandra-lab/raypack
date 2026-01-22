<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
