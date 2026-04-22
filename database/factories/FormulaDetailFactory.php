<?php

namespace Database\Factories;

use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\IngredientMaster;
use Illuminate\Database\Eloquent\Factories\Factory;

class FormulaDetailFactory extends Factory
{
    protected $model = FormulaDetail::class;

    public function definition(): array
    {
        return [
            'formula_id'           => Formula::factory(),
            'ingredient_master_id' => IngredientMaster::factory(),
            'percentage'           => $this->faker->randomFloat(3, 0.1, 100),
            'quantity_weighted'    => $this->faker->randomFloat(3, 0.1, 1000),
        ];
    }
}
