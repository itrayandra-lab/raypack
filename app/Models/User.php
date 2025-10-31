<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    protected $guarded = [''];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function updateLoginInfo()
    {
        $this->increment('login_count');
        $this->last_login_at = now();
        $this->save();
    }

    public function employee()
    {
        return $this->hasOne(Employee::class, 'user_id');
    }
}