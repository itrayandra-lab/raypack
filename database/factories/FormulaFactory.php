<?php

namespace Database\Factories;

use App\Models\Formula;
use Illuminate\Database\Eloquent\Factories\Factory;

class FormulaFactory extends Factory
{
    protected $model = Formula::class;

    public function definition(): array
    {
        return [
            'formula_no'      => 'FORMULA-' . $this->faker->unique()->numerify('######'),
            'product_name'    => $this->faker->word(),
            'netto'           => $this->faker->randomFloat(3, 1, 1000),
            'unit'            => $this->faker->randomElement(['gr', 'ml']),
            'total_percentage' => 100,
            'status'          => 'release',
        ];
    }
}
