<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, LogsActivity;

    // Nilai bawaan di model juga, supaya akun baru tidak terbaca nonaktif sebelum dimuat ulang.
    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'email', 'password', 'is_active', 'sales_code', 'phone'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }
}
