<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomAi extends Model
{
    protected $table = 'custom_ai';

    protected $fillable = [
        'modul',
        'prompt',
        'brain',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
