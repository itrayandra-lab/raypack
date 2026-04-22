<?php

namespace Database\Factories;

use App\Models\FormulaDetail;
use App\Models\IngredientMaster;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

class PpicMaterialCheckDetailFactory extends Factory
{
    protected $model = PpicMaterialCheckDetail::class;

    public function definition(): array
    {
        $check = PpicMaterialCheck::factory()->create();
        $formulaDetail = FormulaDetail::factory()->create(['formula_id' => $check->formula_id]);
        $ingredientMaster = IngredientMaster::factory()->create();
        $formulaDetail->update(['ingredient_master_id' => $ingredientMaster->id]);

        return [
            'check_id'             => $check->id,
            'ingredient_master_id' => $ingredientMaster->id,
            'formula_detail_id'    => $formulaDetail->id,
            'percentage'           => $this->faker->randomFloat(3, 0, 100),
            'qty_kebutuhan'        => $this->faker->randomFloat(3, 1, 1000),
            'qty_tersedia'         => $this->faker->randomFloat(3, 0, 1000),
            'status_ketersediaan'  => $this->faker->randomElement(['CUKUP', 'KURANG']),
            'selisih_kekurangan'   => $this->faker->randomFloat(3, 0, 500),
            'stock_reserve_id'     => null,
        ];
    }
}
