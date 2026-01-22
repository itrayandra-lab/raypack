<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Warehouse;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = [
            [
                'wh_name' => 'Gudang Bahan Baku',
                'code_wh' => 'GBB',
                'type' => 'Raw Material',
                'location' => 'Lt. 1 Sayap Barat',
                'description' => 'Gudang penyimpanan bahan baku kimia dan bahan aktif'
            ],
            [
                'wh_name' => 'Gudang Jadi',
                'code_wh' => 'GBJ',
                'type' => 'Finished Goods',
                'location' => 'Lt. 1 Sayap Timur',
                'description' => 'Gudang penyimpanan produk jadi siap kirim'
            ],
            [
                'wh_name' => 'Gudang Kemasan',
                'code_wh' => 'GKM',
                'type' => 'Packaging',
                'location' => 'Lt. 2 Sayap Utara',
                'description' => 'Gudang penyimpanan kemasan primer dan sekunder'
            ],
            [
                'wh_name' => 'Area WIP',
                'code_wh' => 'WIP',
                'type' => 'Work In Process',
                'location' => 'Lt. 1 Area Produksi',
                'description' => 'Area penyimpanan sementara produk dalam proses'
            ]
        ];

        foreach ($warehouses as $warehouse) {
            Warehouse::create($warehouse);
        }
    }
}
