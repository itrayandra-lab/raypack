<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens;
    use HasFactory;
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

    public function companies()
    {
        return $this->belongsToMany(Company::class, 't_access_company')
            ->select('m_company.*')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function primaryCompany()
    {
        return $this->belongsToMany(Company::class, 't_access_company')
            ->select('m_company.*')
            ->wherePivot('is_primary', true)
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /** ID company utama user (t_access_company.is_primary); bila belum ada yang utama, company pertama user. */
    public function primaryCompanyId(): ?int
    {
        return $this->primaryCompany()->value('m_company.id')
            ?: $this->companies()->value('m_company.id');
    }

    public function activeCompanies()
    {
        return $this->belongsToMany(Company::class, 't_access_company')
            ->select('m_company.*')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function division()
    {
        return $this->hasOneThrough(
            Division::class,
            Employee::class,
            'id',
            'id',
            'employee_id',
            'division_id'
        );
    }

    public function getCompanyCodeAttribute()
    {
        if ($this->employee && $this->employee->company) {
            return $this->employee->company->code;
        }
        return 'LBF'; 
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

    public function getActiveCompanyId()
    {
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $isExcludedRole = $this->hasRole(['Super Admin', 'IT Raycorp']);
            
            if ($isExcludedRole) {
                $companies = \App\Models\Company::all();
            } else {
                $companies = $this->companies()->get();
            }
            
            if ($companies->isNotEmpty()) {
                if ($companies->count() > 1) {
                    $activeCompanyId = 'all';
                } else {
                    $activeCompanyId = $companies->first()->id;
                }
            }
            
            if ($activeCompanyId) {
                session(['active_company_id' => $activeCompanyId]);
            }
        }
        
        return $activeCompanyId;
    }

    public function getActiveCompany()
    {
        $activeCompanyId = $this->getActiveCompanyId();
        
        if ($activeCompanyId === 'all') {
            return null;
        }
        
        return $activeCompanyId ? Company::find($activeCompanyId) : null;
    }
}