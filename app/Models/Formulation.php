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
        'phase',
        'raw_material_detail_id',
        'analyst_id',
        'formulator_id',
        'weighing_qty',
        'raw_material_percentage',
        'formulation_type',
        'netto',
        'unit',
    ];

    
    public function company(): BelongsTo
    {
        return $this->belongsTo(Companies::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(RequestSample::class, 'request_id');
    }

    public function rawMaterialDetail(): BelongsTo
    {
        return $this->belongsTo(RawMaterialDetail::class, 'raw_material_detail_id');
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


    public static function generateCode($companyId, $trial)
    {
        $company = Companies::find($companyId);

        if (!$company) {
            throw new \Exception("Company not found");
        }

        $companyCode = strtoupper($company->company_code ?? 'MYK');

        $lastFormulation = self::where('company_id', $companyId)
            ->orderBy('id', 'desc')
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
