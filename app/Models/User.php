<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    protected $guarded = [''];

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'employee_id'
    ];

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
        return $this->belongsTo(Employee::class);
    }

    public function getCompanyCodeAttribute()
    {
        if ($this->employee && $this->employee->company) {
            return $this->employee->company->code;
        }
        return 'LRY'; // Default code
    }

    public function getDivisionCodeAttribute()
    {
        if ($this->employee && $this->employee->division) {
            return $this->employee->division->code_div;
        }
        return null;
    }

    public function getDivisionNameAttribute()
    {
        if ($this->employee && $this->employee->division) {
            return $this->employee->division->division_name;
        }
        return 'Tidak Diketahui';
    }
}