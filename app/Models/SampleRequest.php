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
        'company_id',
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
        'color_reference_file',
        'status',
        'created_by',
        'updated_by',
        'app_mech_id',
        'request_source',
        'is_innovation'
    ];

    protected $casts = [
        'target_price' => 'decimal:2',
        'launching_schedule' => 'date',
        'netto_value' => 'decimal:2',
        'is_innovation' => 'boolean'
    ];

    /** Awalan nomor yang bukan kode company, dipetakan ke company induknya (LCA = PT Lunaray Cahaya Abadi). */
    private const PREFIX_COMPANY_CODE = ['RND' => 'LCA', 'CRP' => 'LCA'];

    protected static function booted(): void
    {
        // company_id otomatis terisi/mengikuti no_request, jadi tidak perlu diatur di tiap tempat pembuatan request.
        static::saving(function (self $request) {
            if ($request->no_request && ($request->company_id === null || ($request->exists && $request->isDirty('no_request')))) {
                $companyId = self::companyIdForPrefix(substr($request->no_request, 0, 3));
                if ($companyId) {
                    $request->company_id = $companyId;
                }
            }
        });
    }

    public static function companyIdForPrefix(?string $prefix): ?int
    {
        if (! $prefix) {
            return null;
        }

        $code = self::PREFIX_COMPANY_CODE[strtoupper($prefix)] ?? $prefix;

        return Company::where('code', $code)->value('id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public static function generateInternalRequestNumber()
    {
        $year = date('y');
        $prefix = "RND{$year}-S";
        
        $lastRequest = self::where('no_request', 'like', "{$prefix}%")
            ->orderBy('no_request', 'desc')
            ->first();
        
        if ($lastRequest) {
            $lastNumber = (int) substr($lastRequest->no_request, -3);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return sprintf('%s%03d', $prefix, $newNumber);
    }

    /** Customer Request Price: CRPyy-nnn, urutan reset tiap tahun. */
    public static function generateCustomerRequestPriceNumber(): string
    {
        $prefix = 'CRP' . date('y') . '-';

        $last = self::where('no_request', 'like', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING(no_request, ?) AS UNSIGNED) DESC', [strlen($prefix) + 1])
            ->first();

        $next = $last ? ((int) substr($last->no_request, strlen($prefix))) + 1 : 1;

        return sprintf('%s%03d', $prefix, $next);
    }

    /**
     * Nomor request versi marketing untuk sebuah company: {KODE}{yy}-S{nnn}, melanjutkan urutan terakhir
     * request marketing company tersebut (sama dengan penomoran Sample Request Marketing).
     */
    public static function generateMarketingRequestNumber(string $companyCode): string
    {
        $year = date('y');
        $prefix = "{$companyCode}{$year}-S";

        $last = self::where('no_request', 'like', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING(no_request, ?) AS UNSIGNED) DESC', [strlen($prefix) + 1])
            ->first();

        $next = $last ? ((int) substr($last->no_request, strlen($prefix))) + 1 : 1;

        return sprintf('%s%03d', $prefix, $next);
    }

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

    public function getPrimaryPackagingAttribute()
    {
        $ids = $this->primary_packaging_array;
        if (empty($ids)) {
            return collect();
        }
        return PackagingType::whereIn('id', $ids)->get();
    }

    public function getSecondaryPackagingAttribute()
    {
        $ids = $this->secondary_packaging_array;
        if (empty($ids)) {
            return collect();
        }
        return PackagingType::whereIn('id', $ids)->get();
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

    public function appMech()
    {
        return $this->belongsTo(MasterData\Attribute::class, 'app_mech_id');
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

    public function getPrimaryPackagingArrayAttribute()
    {
        if (!$this->primary_pkg_id) {
            return [];
        }
        return array_filter(array_map('trim', explode(',', $this->primary_pkg_id)));
    }

    public function getSecondaryPackagingArrayAttribute()
    {
        if (!$this->secondary_pkg_id) {
            return [];
        }
        return array_filter(array_map('trim', explode(',', $this->secondary_pkg_id)));
    }

    public function getPrimaryPackagingNamesAttribute()
    {
        $ids = $this->primary_packaging_array;
        if (empty($ids)) {
            return [];
        }
        return PackagingType::whereIn('id', $ids)->pluck('package_name')->toArray();
    }

    public function getSecondaryPackagingNamesAttribute()
    {
        $ids = $this->secondary_packaging_array;
        if (empty($ids)) {
            return [];
        }
        return PackagingType::whereIn('id', $ids)->pluck('package_name')->toArray();
    }

    public static function generateRequestNumber($companyCode = null)
    {
        $user = auth()->user();
        
        if ($companyCode === null) {
            $companyCode = $user->company_code ?? 'LRY';
        } else {
            if (!$user->company_code || $user->company_code !== $companyCode) {
                $hasAccess = $user->companies()->where('m_company.code', $companyCode)->exists();
                
                if (!$hasAccess) {
                    $companyCode = $user->company_code ?? 'LRY';
                }
            }
        }
        
        $year = date('y');
        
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
            'cancel' => 'badge-secondary',
            'hold' => 'badge-info'
        ];
        
        return $badges[$this->status] ?? 'badge-secondary';
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'new' => 'Baru',
            'pending' => 'Menunggu Review',
            'release' => 'Disetujui',
            'reject' => 'Ditolak',
            'cancel' => 'Dibatalkan',
            'hold' => 'Ditahan'
        ];
        
        return $labels[$this->status] ?? $this->status;
    }
}