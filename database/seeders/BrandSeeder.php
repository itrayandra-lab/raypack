<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Brand;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            [
                'customer_id' => 1,
                'brand_name' => 'GlowSkin',
                'brand_code' => 'GLOW-001',
                'haki_number' => 'HAKI-2024-001'
            ],
            [
                'customer_id' => 1,
                'brand_name' => 'NaturalBeauty',
                'brand_code' => 'NAT-001',
                'haki_number' => null
            ],
            [
                'customer_id' => 2,
                'brand_name' => 'FreshLook',
                'brand_code' => 'FRESH-001',
                'haki_number' => 'HAKI-2024-002'
            ],
            [
                'customer_id' => 3,
                'brand_name' => 'BeautyIndo',
                'brand_code' => 'BIND-001',
                'haki_number' => null
            ],
        ];

        foreach ($brands as $brand) {
            Brand::create($brand);
        }
    }
}