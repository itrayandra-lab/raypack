<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $table = 'employees';
    protected $fillable = [
        'employee_id',
        'name',
        'divisi',
        'company_code',
        'phone',
        'email',
        'user_id',
    ];

    public function company()
    {
        return $this->belongsTo(Companies::class, 'company_code', 'company_code');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}