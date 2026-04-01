<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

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

    public function roles()
    {
        return $this->belongsToMany(Role::class, 't_access_ai', 'custom_ai_id', 'role_id')->withTimestamps();
    }

    public function accessAi()
    {
        return $this->hasMany(AccessAi::class, 'custom_ai_id');
    }
}
