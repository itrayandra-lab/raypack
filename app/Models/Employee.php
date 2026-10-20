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
        'no_ktp',
        'npwp',
        'bpjs_tk',
        'bpjs_kes',
        'name',
        'gender',
        'religion',
        'birth_place',
        'birth_date',
        'address',
        'division_id',
        'company_id',
        'phone',
        'email',
        'avatar',
        'signature',
        'join_date',
        'end_date',
        'education',
        'status'
    ];

    protected $casts = [
        'join_date' => 'date',
        'birth_date' => 'date',
        'end_date' => 'date'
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

    public function inventories()
    {
        return $this->hasMany(EmployeeInventory::class, 'employee_id');
    }
}
