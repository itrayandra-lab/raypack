<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SampleRequest extends Model
{
    use HasFactory;

    protected $table = 't_sample_request';

    protected $fillable = [
        'no_request',
        'customer_id',
        'brand_id',
        'product_name',
        'type_request',
        'product_purpose',
        'category_id',
        'benchmark',
        'target_price',
        'distribution_channel',
        'launching_schedule',
        'skin_type',
        'product_application',
        'claim',
        'how_to_use',
        'color',
        'fragrance',
        'formulation',
        'netto_value',
        'netto_uom_id',
        'active_ingredients',
        'primary_pkg_id',
        'secondary_pkg_id',
        'note_marketing',
        'note_rnd',
        'status',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'target_price' => 'decimal:2',
        'launching_schedule' => 'date',
        'netto_value' => 'decimal:2'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function primaryPackaging()
    {
        return $this->belongsTo(PackagingType::class, 'primary_pkg_id');
    }

    public function secondaryPackaging()
    {
        return $this->belongsTo(PackagingType::class, 'secondary_pkg_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function nettoUom()
    {
        return $this->belongsTo(Uom::class, 'netto_uom_id');
    }

    public function formulas()
    {
        return $this->hasMany(Formula::class);
    }

    public function getActiveIngredientsArrayAttribute()
    {
        if (!$this->active_ingredients) {
            return [];
        }
        return array_filter(array_map('trim', explode(',', $this->active_ingredients)));
    }

    public function setActiveIngredientsArrayAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['active_ingredients'] = implode(', ', array_filter($value));
        }
    }

    public static function generateRequestNumber()
    {
        $user = auth()->user();
        $companyCode = $user->company_code ?? 'LRY';
        $year = date('y'); // 2 digit year
        
        $lastRequest = self::where('no_request', 'like', "{$companyCode}{$year}-S%")
            ->orderBy('no_request', 'desc')
            ->first();
        
        if ($lastRequest) {
            $lastNumber = (int) substr($lastRequest->no_request, -3);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return sprintf('%s%s-S%03d', $companyCode, $year, $newNumber);
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            'new' => 'badge-primary',
            'pending' => 'badge-warning',
            'release' => 'badge-success',
            'reject' => 'badge-danger',
            'cancel' => 'badge-secondary'
        ];
        
        return $badges[$this->status] ?? 'badge-secondary';
    }
}