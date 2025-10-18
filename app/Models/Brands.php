<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brands extends Model
{
    protected $fillable = [
        'name',
        'last_user_id'
    ];

    protected $casts = [
        'name' => 'string'
    ];
}