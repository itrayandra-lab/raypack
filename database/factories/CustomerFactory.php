<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'nama_customer' => $this->faker->company(),
            'code_cust'     => 'CUST-' . $this->faker->unique()->numerify('######'),
            'address'       => $this->faker->address(),
            'sales_pic_id'  => User::factory(),
        ];
    }
}
