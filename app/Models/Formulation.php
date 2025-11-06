<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Formulation extends Model
{
    protected $fillable = [
        'code',
        'company_id',
        'order',
        'trial',
        'request_id',
        'sales_id',
        'analyst_id',
        'formulator_id',
        'formulation_type',
    ];

    
    public function company(): BelongsTo
    {
        return $this->belongsTo(Companies::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(RequestSample::class, 'request_id');
    }

    public function analyst(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'analyst_id');
    }

    public function formulator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'formulator_id');
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'sales_id');
    }

    public function details()
    {
        return $this->hasMany(FormulationDetail::class, 'formulations_id');
    }



    public static function generateCode($companyId, $trial)
    {
        $company = Companies::find($companyId);

        if (!$company) {
            throw new \Exception("Company not found");
        }

        $companyCode = strtoupper($company->company_code ?? 'MYK');

        $lastFormulation = self::where('company_id', $companyId)
            ->orderBy('updated_at', 'desc')
            ->first();

        if ($lastFormulation) {
            $lastOrder = (int) filter_var($lastFormulation->order, FILTER_SANITIZE_NUMBER_INT);
            $nextOrder = str_pad($lastOrder + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $nextOrder = '001';
        }

        $date = now()->format('dmy');
        $trial = str_pad((int) $trial, 2, '0', STR_PAD_LEFT);
        return "{$companyCode}/{$trial}/{$nextOrder}/{$date}";
    }

}
