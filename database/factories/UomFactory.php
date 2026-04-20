<?php

namespace Database\Factories;

use App\Models\Uom;
use Illuminate\Database\Eloquent\Factories\Factory;

class UomFactory extends Factory
{
    protected $model = Uom::class;

    public function definition(): array
    {
        return [
            'uom_name' => $this->faker->randomElement(['gr', 'ml', 'kg', 'l', 'pcs']),
            'status'   => 'active',
        ];
    }
}
