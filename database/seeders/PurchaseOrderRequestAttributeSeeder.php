<?php

namespace Database\Seeders;

use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use Illuminate\Database\Seeder;

class PurchaseOrderRequestAttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $group = AttributeGroup::updateOrCreate(
        ['code' => 'STS_REQUEST'],
        ['name' => 'Status Request']
        );

        $attributes = [
            ['code' => 'REQ_PENDING', 'name' => 'Pending'],
            ['code' => 'REQ_APPROVED', 'name' => 'Approved'],
            ['code' => 'REQ_REJECTED', 'name' => 'Rejected'],
        ];

        foreach ($attributes as $attr) {
            Attribute::updateOrCreate(
            [
                'group_id' => $group->id,
                'code' => $attr['code'],
            ],
            ['name' => $attr['name']]
            );
        }
    }
}
