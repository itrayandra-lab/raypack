<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Company;

class Formula extends Model
{
    use HasFactory;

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
        'updated_by',
        'is_innovation',
        'is_customer_request_price',
        'for_marketing'
    ];

    protected $casts = [
        'trial_date' => 'date',
        'netto' => 'decimal:3',
        'total_percentage' => 'decimal:4',
        'is_innovation' => 'boolean',
        'is_customer_request_price' => 'boolean',
        'for_marketing' => 'boolean'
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
        return $this->belongsTo(Company::class , 'sales_id');
    }

    public function formulator()
    {
        return $this->belongsTo(Employee::class , 'formulator_id');
    }

    public function operator()
    {
        return $this->belongsTo(Employee::class , 'operator_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class , 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class , 'updated_by');
    }

    public function details()
    {
        return $this->hasMany(FormulaDetail::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'formulation_id');
    }

    public function product()
    {
        return $this->hasOne(Product::class, 'formulation_id');
    }

    public function procedures()
    {
        return $this->hasMany(FormulaProcedure::class)->orderBy('step_no');
    }

    public function specification()
    {
        return $this->hasOne(FormulaSpecification::class);
    }

    public function productApproval()
    {
        return $this->hasOne(ProductApproval::class, 'formula_id');
    }

    public function deliveryItems()
    {
        return $this->hasMany(SampleDeliveryItem::class, 'formula_id');
    }

    public function bpomProducts()
    {
        return $this->hasMany(BpomProduct::class, 'formula_id');
    }

    public function purchaseOrderItems()
    {
        return $this->hasMany(PurchaseOrderItem::class, 'formula_id');
    }

    public static function nextMonthlySequence()
    {
        $currentDate = now();

        return (int) self::whereYear('created_at', $currentDate->year)
            ->whereMonth('created_at', $currentDate->month)
            ->whereRaw("SUBSTRING(formula_no, -6) = DATE_FORMAT(created_at, '%d%m%y')")
            ->selectRaw('COALESCE(MAX(CAST(sequence_no AS UNSIGNED)), 0) as max_seq')
            ->value('max_seq') + 1;
    }

    public static function formatTrialSegment($trialNo): string
    {
        $trialNo = trim((string)$trialNo);
        return str_pad($trialNo, 3, '0', STR_PAD_LEFT);
    }

    public static function generateFormulaNumber($companyCode = 'LBF', $trialNo = null)
    {
        $currentDate = now();
        $year = $currentDate->format('y');
        $month = $currentDate->format('m');
        $day = $currentDate->format('d');

        $monthlyCount = self::nextMonthlySequence();

        $sequenceNo = str_pad($monthlyCount, 4, '0', STR_PAD_LEFT);
        $trialRaw = ($trialNo === null || trim((string)$trialNo) === '') ? '1' : trim((string)$trialNo);
        $trialFormatted = self::formatTrialSegment($trialRaw);
        $isNumericTrial = preg_match('/^\d+$/', $trialRaw);

        $formulaNo = "{$companyCode}/{$sequenceNo}/{$trialFormatted}/{$day}{$month}{$year}";

        if (self::where('formula_no', $formulaNo)->exists()) {
            if ($isNumericTrial) {
                $trialCounter = (int)$trialRaw;
                do {
                    $trialCounter++;
                    $trialFormatted = str_pad($trialCounter, 3, '0', STR_PAD_LEFT);
                    $formulaNo = "{$companyCode}/{$sequenceNo}/{$trialFormatted}/{$day}{$month}{$year}";
                } while (self::where('formula_no', $formulaNo)->exists());
                $trialRaw = (string)$trialCounter;
            } else {
                do {
                    $monthlyCount++;
                    $sequenceNo = str_pad($monthlyCount, 4, '0', STR_PAD_LEFT);
                    $formulaNo = "{$companyCode}/{$sequenceNo}/{$trialFormatted}/{$day}{$month}{$year}";
                } while (self::where('formula_no', $formulaNo)->exists());
            }
        }

        return [
            'formula_no' => $formulaNo,
            'sequence_no' => $monthlyCount,
            'trial_no' => $trialRaw
        ];
    }

    public function generateNextTrial()
    {
        $lastTrial = self::where('sample_request_id', $this->sample_request_id)
            ->where('sequence_no', $this->sequence_no)
            ->whereRaw('trial_no REGEXP "^[0-9]+$"')
            ->selectRaw('COALESCE(MAX(CAST(trial_no AS UNSIGNED)), 0) as max_trial')
            ->value('max_trial');

        $nextTrialNo = (int)$lastTrial + 1;

        $formulaNoBase = explode('/', $this->formula_no);

        do {
            $trialSegment = self::formatTrialSegment($nextTrialNo);
            $formulaNoBase[2] = $trialSegment;
            $candidate = implode('/', $formulaNoBase);
            $nextTrialNo++;
        } while (self::where('formula_no', $candidate)->exists());

        return [
            'formula_no' => $candidate,
            'trial_no' => (string)($nextTrialNo - 1)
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
            'checking' => 'Checking',
            'release' => 'Release',
            'update' => 'Update'
        ];

        return $labels[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'draft' => 'badge-secondary',
            'checking' => 'badge-warning',
            'release' => 'badge-success',
            'update' => 'badge-info'
        ];

        return $colors[$this->status] ?? 'badge-secondary';
    }
}