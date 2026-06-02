<?php

namespace Database\Factories;

use App\Models\IngredientMaster;
use Illuminate\Database\Eloquent\Factories\Factory;

class IngredientMasterFactory extends Factory
{
    protected $model = IngredientMaster::class;

    public function definition(): array
    {
        return [
            'ingredient_name' => $this->faker->word(),
            'status'          => 'active',
        ];
    }
}
