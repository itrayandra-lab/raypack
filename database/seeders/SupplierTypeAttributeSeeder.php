<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SupplierTypeAttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groupCode = 'TYP_SUPPLIER';

        // Ensure group exists
        $groupId = DB::table('m_attribute_group')->updateOrInsert(
        ['code' => $groupCode],
        [
            'name' => $groupCode,
            'description' => 'Tipe Supplier',
            'created_at' => now(),
            'updated_at' => now(),
        ]
        );

        $groupId = DB::table('m_attribute_group')->where('code', $groupCode)->value('id');

        if (!$groupId) {
            throw new \Exception("Attribute group $groupCode not found after insert.");
        }

        $attributes = [
            ['name' => 'Bahan Baku', 'code' => 'SPLY_RAW_MATERIAL'],
            ['name' => 'Kemasan', 'code' => 'SPLY_PACKAGING'],
            ['name' => 'Produksi', 'code' => 'SPLY_PRODUCTION'],
            ['name' => 'Kemasan & Bahan baku', 'code' => 'SPLY_RAW_MAT_PKG'],
        ];

        foreach ($attributes as $attr) {
            DB::table('m_attribute')->updateOrInsert(
            ['group_id' => $groupId, 'code' => $attr['code']],
            [
                'name' => $attr['name'],
                'description' => $attr['name'],
                'data_type' => 'text',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
            );
        }
    }
}
