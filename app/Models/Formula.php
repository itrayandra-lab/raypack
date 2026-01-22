<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Formula extends Model
{
    protected $table = 't_formula';
    
    protected $fillable = [
        'formula_no',
        'trial_no',
        'sequence_no',
        'trial_date',
        'sample_request_id',
        'customer_id',
        'product_name',
        'sales_id',
        'formulator_id',
        'operator_id',
        'netto',
        'unit',
        'total_percentage',
        'status',
        'notes',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'trial_date' => 'date',
        'netto' => 'decimal:3',
        'total_percentage' => 'decimal:3'
    ];

    public function sampleRequest()
    {
        return $this->belongsTo(SampleRequest::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sales()
    {
        return $this->belongsTo(Employee::class, 'sales_id');
    }

    public function formulator()
    {
        return $this->belongsTo(Employee::class, 'formulator_id');
    }

    public function operator()
    {
        return $this->belongsTo(Employee::class, 'operator_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function details()
    {
        return $this->hasMany(FormulaDetail::class);
    }

    public function procedures()
    {
        return $this->hasMany(FormulaProcedure::class)->orderBy('step_no');
    }

    public static function generateFormulaNumber($companyCode = 'LRY')
    {
        $currentDate = now();
        $year = $currentDate->format('y');
        $month = $currentDate->format('m');
        $day = $currentDate->format('d');
        
        $monthlyCount = self::whereYear('created_at', $currentDate->year)
                           ->whereMonth('created_at', $currentDate->month)
                           ->count() + 1;
        
        $sequenceNo = str_pad($monthlyCount, 4, '0', STR_PAD_LEFT);
        
        return [
            'formula_no' => "{$companyCode}/{$sequenceNo}/001/{$day}{$month}{$year}",
            'sequence_no' => $monthlyCount,
            'trial_no' => 1
        ];
    }

    public function generateNextTrial()
    {
        $lastTrial = self::where('sample_request_id', $this->sample_request_id)
                        ->where('sequence_no', $this->sequence_no)
                        ->max('trial_no');
        
        $nextTrialNo = $lastTrial + 1;
        $trialPadded = str_pad($nextTrialNo, 3, '0', STR_PAD_LEFT);
        
        $formulaNoBase = explode('/', $this->formula_no);
        $formulaNoBase[2] = $trialPadded;
        
        return [
            'formula_no' => implode('/', $formulaNoBase),
            'trial_no' => $nextTrialNo
        ];
    }

    public function updateTotalPercentage()
    {
        $total = $this->details()->sum('percentage');
        $this->update(['total_percentage' => $total]);
        return $total;
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'draft' => 'Draft',
            'in_progress' => 'Sedang Dikerjakan',
            'completed' => 'Selesai',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak'
        ];
        
        return $labels[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'draft' => 'badge-secondary',
            'in_progress' => 'badge-warning',
            'completed' => 'badge-info',
            'approved' => 'badge-success',
            'rejected' => 'badge-danger'
        ];
        
        return $colors[$this->status] ?? 'badge-secondary';
    }
}