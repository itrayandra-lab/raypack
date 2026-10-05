<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IngredientMaster extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'm_ingredient_master';

    protected $fillable = [
        'name',
        'cas_number',
        'usage_percentage',
        'security_statement',
        'cir_file_path',
        'dosage_form'
    ];

    public function functions()
    {
        return $this->belongsToMany(
            IngredientFunction::class, 
            'm_ingredient_function_map', 
            'ingredient_master_id', 
            'function_id'
        );
    }

    public function inciMaps()
    {
        return $this->hasMany(IngredientInciMap::class, 'ingredient_master_id');
    }

    public function technicalIngredients()
    {
        return $this->hasMany(IngredientsTechnical::class, 'ingredient_master_id');
    }

    public function usageList(): array
    {
        $usages = [];

        $technicalCount = IngredientsTechnical::where('ingredient_master_id', $this->id)->count();
        if ($technicalCount > 0) {
            $usages[] = "Bahan Teknis ({$technicalCount} data)";
        }

        $formulaCount = FormulaDetail::where('ingredient_master_id', $this->id)->count();
        if ($formulaCount > 0) {
            $usages[] = "Formula/Resep ({$formulaCount} komposisi)";
        }

        $ppicCount = PpicMaterialCheckDetail::where('ingredient_master_id', $this->id)
            ->orWhere('original_ingredient_master_id', $this->id)
            ->count();
        if ($ppicCount > 0) {
            $usages[] = "PPIC Material Check ({$ppicCount} detail)";
        }

        $historyCount = PpicMaterialCheckDetailHistory::where('ingredient_master_id', $this->id)->count();
        if ($historyCount > 0) {
            $usages[] = "Riwayat PPIC Material Check ({$historyCount} data)";
        }

        $revisionCount = PpicFormulaRevisionItem::where('old_ingredient_master_id', $this->id)
            ->orWhere('new_ingredient_master_id', $this->id)
            ->count();
        if ($revisionCount > 0) {
            $usages[] = "Revisi Formula PPIC ({$revisionCount} item)";
        }

        $mixingCount = MixingBahanBaku::where('ingredient_master_id', $this->id)->count();
        if ($mixingCount > 0) {
            $usages[] = "Proses Mixing ({$mixingCount} data)";
        }

        $mixingTambahanCount = MixingTambahanBahanBaku::where('ingredient_master_id', $this->id)->count();
        if ($mixingTambahanCount > 0) {
            $usages[] = "Mixing Tambahan ({$mixingTambahanCount} data)";
        }

        return $usages;
    }
}