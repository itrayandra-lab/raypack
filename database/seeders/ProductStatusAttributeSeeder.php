<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductStatusAttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $group = \Illuminate\Support\Facades\DB::table('m_attribute_group')->updateOrInsert(
        ['name' => 'STS_PPRODUCT'],
        [
            'code' => 'STS_PPRODUCT',
            'description' => 'Status Produk BPOM',
            'created_at' => now(),
            'updated_at' => now(),
        ]
        );

        $groupId = \Illuminate\Support\Facades\DB::table('m_attribute_group')->where('name', 'STS_PPRODUCT')->first()->id;

        $statuses = [
            ['name' => 'Draft', 'code' => 'DRAFT'],
            ['name' => 'Proses BPOM', 'code' => 'PROSES_BPOM'],
            ['name' => 'Selesai BPOM', 'code' => 'SELESAI_BPOM'],
        ];

        foreach ($statuses as $status) {
            \Illuminate\Support\Facades\DB::table('m_attribute')->updateOrInsert(
            ['group_id' => $groupId, 'name' => $status['name']],
            [
                'code' => $status['code'],
                'description' => $status['name'],
                'data_type' => 'text',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
            );
        }
    }
}
