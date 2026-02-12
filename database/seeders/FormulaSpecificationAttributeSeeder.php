<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FormulaSpecificationAttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groupName = 'STS_SPECK';

        DB::table('m_attribute_group')->updateOrInsert(
        ['code' => $groupName],
        [
            'name' => $groupName,
            'description' => 'Status Spesifikasi Formulasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]
        );

        $groupId = DB::table('m_attribute_group')->where('code', $groupName)->first()->id;

        $statuses = [
            ['name' => 'Pending', 'code' => 'PENDING', 'description' => 'Menunggu pengerjaan'],
            ['name' => 'Revision', 'code' => 'REVISION', 'description' => 'Perlu revisi'],
            ['name' => 'Finish', 'code' => 'FINISH', 'description' => 'Selesai dikerjakan'],
            ['name' => 'Canceled', 'code' => 'CANCELED', 'description' => 'Dibatalkan'],
        ];

        foreach ($statuses as $status) {
            DB::table('m_attribute')->updateOrInsert(
            ['group_id' => $groupId, 'code' => $status['code']],
            [
                'name' => $status['name'],
                'description' => $status['description'],
                'data_type' => 'text',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
            );
        }
    }
}
