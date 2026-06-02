<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use \App\Traits\HasBankAccounts;
    protected $table = 'm_employee';
    
    protected $fillable = [
        'salutation',
        'employee_id',
        'name',
        'division_id',
        'company_id',
        'phone',
        'email',
        'avatar',
        'signature',
        'join_date',
        'status'
    ];

    protected $casts = [
        'join_date' => 'date'
    ];

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }
}
