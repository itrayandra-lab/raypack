<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Uom;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseOrderItemFactory extends Factory
{
    protected $model = PurchaseOrderItem::class;

    public function definition(): array
    {
        return [
            'purchase_orders_id' => PurchaseOrder::factory(),
            'product_id'         => Product::factory(),
            'qty'                => $this->faker->numberBetween(1, 100),
            'netto'              => $this->faker->randomFloat(3, 1, 1000),
            'uom_id'             => Uom::factory(),
            'formula_id'         => null,
            'price_per_qty'      => $this->faker->randomFloat(2, 1, 10000),
        ];
    }
}
