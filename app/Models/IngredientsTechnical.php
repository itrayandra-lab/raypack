<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IngredientsTechnical extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'm_ingredients_technical';

    protected $fillable = [
        'ingredient_code',
        'noi',
        'ingredient_master_id',
        'ingredient_name',
        'supplier_id',
        'appearance',
        'odor',
        'ph_range',
        'shelf_life_months',
        'halal_status',
        'halal_certification_body',
        'halal_certificate_number',
        'halal_certificate_file_path',
        'halal_certificate_start_date',
        'halal_certificate_expired_date',
        'msds_file_path',
        'coa_sample_path',
        'specification_file_path',
        'producer_country',
        'manufacturer',
        'technical_note',
        'type_stock',
        'status',
        'is_unlimited'
    ];

    protected $casts = [
        'shelf_life_months' => 'integer',
        'is_unlimited' => 'boolean',
        'halal_certificate_start_date' => 'date:Y-m-d',
        'halal_certificate_expired_date' => 'date:Y-m-d'
    ];

    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'ingredient_master_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function breakdowns()
    {
        return $this->hasMany(IngredientBreakdown::class, 'parent_ingredient_id');
    }

    public function halalHistories()
    {
        return $this->hasMany(IngredientHalalHistory::class, 'ingredient_technical_id');
    }

    public function getHasBreakdownAttribute(): bool
    {
        return $this->breakdowns()->exists();
    }

    public function usageList(): array
    {
        $usages = [];

        $asParent = IngredientBreakdown::where('parent_ingredient_id', $this->id)->count();
        if ($asParent > 0) {
            $usages[] = "Bahan antara (memiliki {$asParent} komponen breakdown)";
        }

        $asChild = IngredientBreakdown::where('child_ingredient_id', $this->id)->count();
        if ($asChild > 0) {
            $usages[] = "Komponen bahan antara lain ({$asChild} data)";
        }

        $stockCount = Stock::where('item_type', 'IngredientsTechnical')->where('item_id', $this->id)->count();
        if ($stockCount > 0) {
            $usages[] = "Stok di gudang ({$stockCount} batch)";
        }

        $prCount = PurchaseRequestItem::where('item_model', 'IngredientsTechnical')->where('item_id', $this->id)->count();
        if ($prCount > 0) {
            $usages[] = "Purchase Request ({$prCount} item)";
        }

        $poCount = PurchaseOrderItem::where('item_type', 'INGREDIENT')->where('item_id', $this->id)->count();
        if ($poCount > 0) {
            $usages[] = "Purchase Order ({$poCount} item)";
        }

        $procCount = ProcurementOrderItem::where('item_type', 'INGREDIENT')->where('item_id', $this->id)->count();
        if ($procCount > 0) {
            $usages[] = "Procurement Order ({$procCount} item)";
        }

        return $usages;
    }

    public function getHalalStatusLabelAttribute()
    {
        return $this->halal_status === 'Halal' ? 'Halal' : 'Belum Halal';
    }

    public function getHalalStatusBadgeAttribute()
    {
        return $this->halal_status === 'Halal' ? 'badge-success' : 'badge-warning';
    }

    public static function getAsianCountries(): array
    {
        return [
            'ID' => 'Indonesia',
            'CN' => 'China',
            'JP' => 'Japan',
            'KR' => 'South Korea',
            'IN' => 'India',
            'TH' => 'Thailand',
            'MY' => 'Malaysia',
            'SG' => 'Singapore',
            'PH' => 'Philippines',
            'VN' => 'Vietnam',
            'TW' => 'Taiwan',
            'HK' => 'Hong Kong',
            'PK' => 'Pakistan',
            'BD' => 'Bangladesh',
            'MM' => 'Myanmar',
            'KH' => 'Cambodia',
            'LA' => 'Laos',
            'BN' => 'Brunei',
            'MN' => 'Mongolia',
            'NP' => 'Nepal',
            'LK' => 'Sri Lanka',
            'US' => 'United States',
            'DE' => 'Germany',
            'FR' => 'France',
            'GB' => 'United Kingdom',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'NL' => 'Netherlands',
            'CH' => 'Switzerland',
            'AU' => 'Australia',
        ];
    }
}