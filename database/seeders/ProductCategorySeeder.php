<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProductCategory;

class ProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'id' => 1,
                'category_name' => 'Skincare',
                'parent_id' => null,
                'code_cat' => 'SC',
                'bpom_category' => 'Kosmetik Perawatan Kulit',
                'description' => 'Produk perawatan kulit wajah dan tubuh'
            ],
            [
                'id' => 2,
                'category_name' => 'Serum',
                'parent_id' => 1,
                'code_cat' => 'SC-SRM',
                'bpom_category' => 'Serum Wajah',
                'description' => 'Produk perawatan intensif dengan konsentrasi bahan aktif tinggi'
            ],
            [
                'id' => 3,
                'category_name' => 'Face Wash',
                'parent_id' => 1,
                'code_cat' => 'SC-FCW',
                'bpom_category' => 'Pembersih Wajah',
                'description' => 'Produk pembersih wajah dalam berbagai bentuk'
            ],
            [
                'id' => 4,
                'category_name' => 'Moisturizer',
                'parent_id' => 1,
                'code_cat' => 'SC-MST',
                'bpom_category' => 'Pelembab Wajah',
                'description' => 'Produk pelembab untuk menjaga kelembaban kulit'
            ],
            [
                'id' => 5,
                'category_name' => 'Sunscreen',
                'parent_id' => 1,
                'code_cat' => 'SC-SUN',
                'bpom_category' => 'Tabir Surya',
                'description' => 'Produk pelindung kulit dari sinar UV'
            ],
            [
                'id' => 6,
                'category_name' => 'Haircare',
                'parent_id' => null,
                'code_cat' => 'HC',
                'bpom_category' => 'Kosmetik Perawatan Rambut',
                'description' => 'Produk perawatan rambut dan kulit kepala'
            ],
            [
                'id' => 7,
                'category_name' => 'Shampoo',
                'parent_id' => 6,
                'code_cat' => 'HC-SHP',
                'bpom_category' => 'Sampo',
                'description' => 'Produk pembersih rambut dan kulit kepala'
            ],
            [
                'id' => 8,
                'category_name' => 'Conditioner',
                'parent_id' => 6,
                'code_cat' => 'HC-CND',
                'bpom_category' => 'Kondisioner',
                'description' => 'Produk perawatan untuk melembutkan dan menutrisi rambut'
            ],
            [
                'id' => 9,
                'category_name' => 'Hair Mask',
                'parent_id' => 6,
                'code_cat' => 'HC-MSK',
                'bpom_category' => 'Masker Rambut',
                'description' => 'Produk perawatan intensif untuk rambut rusak'
            ],
            [
                'id' => 10,
                'category_name' => 'Bodycare',
                'parent_id' => null,
                'code_cat' => 'BC',
                'bpom_category' => 'Kosmetik Perawatan Tubuh',
                'description' => 'Produk perawatan kulit tubuh'
            ],
            [
                'id' => 11,
                'category_name' => 'Body Lotion',
                'parent_id' => 10,
                'code_cat' => 'BC-LOT',
                'bpom_category' => 'Losion Tubuh',
                'description' => 'Produk pelembab untuk kulit tubuh'
            ],
            [
                'id' => 12,
                'category_name' => 'Body Scrub',
                'parent_id' => 10,
                'code_cat' => 'BC-SCR',
                'bpom_category' => 'Scrub Tubuh',
                'description' => 'Produk eksfoliasi untuk mengangkat sel kulit mati'
            ]
        ];

        foreach ($categories as $category) {
            ProductCategory::create($category);
        }
    }
}
