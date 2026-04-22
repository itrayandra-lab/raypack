<?php

namespace Database\Factories;

use App\Models\Formula;
use App\Models\PpicMaterialCheck;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PpicMaterialCheckFactory extends Factory
{
    protected $model = PpicMaterialCheck::class;

    public function definition(): array
    {
        $po = PurchaseOrder::factory()->create();
        $poItem = PurchaseOrderItem::factory()->create(['purchase_orders_id' => $po->id]);
        $formula = Formula::factory()->create(['status' => 'release']);
        $poItem->update(['formula_id' => $formula->id]);

        return [
            'po_id'          => $po->id,
            'po_item_id'     => $poItem->id,
            'formula_id'     => $formula->id,
            'qty_produksi'   => $this->faker->randomFloat(3, 1, 100),
            'netto_produk'   => $this->faker->randomFloat(3, 1, 1000),
            'overhead_type'  => $this->faker->randomElement(['None', 'Persentase', 'Nominal']),
            'overhead_value' => $this->faker->randomFloat(3, 0, 50),
            'total_produksi' => $this->faker->randomFloat(3, 1, 1000),
            'uom_id'         => null,
            'notes'          => $this->faker->sentence(),
            'created_by'     => User::factory(),
        ];
    }
}
