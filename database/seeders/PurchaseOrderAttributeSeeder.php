<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PurchaseOrderAttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // TYP_ORDER
        $groupOrder = \Illuminate\Support\Facades\DB::table('m_attribute_group')->updateOrInsert(
        ['code' => 'TYP_ORDER'],
        [
            'name' => 'Tipe Order',
            'description' => 'Tipe Order Purchase Order',
            'created_at' => now(),
            'updated_at' => now(),
        ]
        );

        $groupOrderId = \Illuminate\Support\Facades\DB::table('m_attribute_group')->where('code', 'TYP_ORDER')->first()->id;

        $orderTypes = [
            ['name' => 'Internal', 'code' => 'INTERNAL'],
            ['name' => 'Eksternal', 'code' => 'EKSTERNAL'],
        ];

        foreach ($orderTypes as $type) {
            \Illuminate\Support\Facades\DB::table('m_attribute')->updateOrInsert(
            ['group_id' => $groupOrderId, 'code' => $type['code']],
            [
                'name' => $type['name'],
                'description' => $type['name'],
                'data_type' => 'text',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
            );
        }

        // CURRENCY
        $groupCurrency = \Illuminate\Support\Facades\DB::table('m_attribute_group')->updateOrInsert(
        ['code' => 'CURRENCY'],
        [
            'name' => 'Mata Uang',
            'description' => 'Daftar Mata Uang',
            'created_at' => now(),
            'updated_at' => now(),
        ]
        );

        $groupCurrencyId = \Illuminate\Support\Facades\DB::table('m_attribute_group')->where('code', 'CURRENCY')->first()->id;

        $currencies = [
            ['name' => 'IDR', 'code' => 'IDR'],
            ['name' => 'USD', 'code' => 'USD'],
            ['name' => 'EUR', 'code' => 'EUR'],
        ];

        foreach ($currencies as $currency) {
            \Illuminate\Support\Facades\DB::table('m_attribute')->updateOrInsert(
            ['group_id' => $groupCurrencyId, 'code' => $currency['code']],
            [
                'name' => $currency['name'],
                'description' => $currency['name'],
                'data_type' => 'text',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
            );
        }
    }
}
