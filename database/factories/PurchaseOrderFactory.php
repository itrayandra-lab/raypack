<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseOrderFactory extends Factory
{
    protected $model = PurchaseOrder::class;

    public function definition(): array
    {
        return [
            'po_number'      => 'PO-' . $this->faker->unique()->numerify('######'),
            'po_date'        => $this->faker->dateTime(),
            'customer_id'    => Customer::factory(),
            'po_category'    => 'Finish Good',
            'type'           => 'out',
            'status_order_id' => null,
            'created_by'     => null,
        ];
    }
}
