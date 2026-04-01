<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class AccessAi extends Model
{
    protected $table = 't_access_ai';

    protected $fillable = [
        'custom_ai_id',
        'role_id',
    ];

    public function customAi()
    {
        return $this->belongsTo(CustomAi::class, 'custom_ai_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}
