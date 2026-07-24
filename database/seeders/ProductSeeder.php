<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Brand;
use App\Models\ProductCategory;
use App\Models\Formula;
use App\Models\Uom;

class ProductSeeder extends Seeder
{
    public function run()
    {
        // Get sample data
        $brands = Brand::take(5)->get();
        $categories = ProductCategory::take(3)->get();
        $formulas = Formula::whereIn('status', ['release', 'completed', 'approved'])->take(3)->get();
        $uoms = Uom::all();

        if ($brands->count() > 0 && $categories->count() > 0 && $formulas->count() > 0 && $uoms->count() > 0) {
            $products = [
                [
                    'brand_id' => $brands->first()->id,
                    'category_id' => $categories->first()->id,
                    'formulation_id' => $formulas->first()->id,
                    'sku_code' => 'PRD-001',
                    'name' => 'Serum Vitamin C Premium',
                    'description' => 'Serum wajah dengan kandungan Vitamin C tinggi untuk mencerahkan kulit',
                    'status' => 'active',
                    'variants' => [
                        ['netto' => 30, 'uom_name' => 'ml'],
                        ['netto' => 50, 'uom_name' => 'ml'],
                    ]
                ],
                [
                    'brand_id' => $brands->count() > 1 ? $brands->skip(1)->first()->id : $brands->first()->id,
                    'category_id' => $categories->count() > 1 ? $categories->skip(1)->first()->id : $categories->first()->id,
                    'formulation_id' => $formulas->count() > 1 ? $formulas->skip(1)->first()->id : $formulas->first()->id,
                    'sku_code' => 'PRD-002',
                    'name' => 'Shampoo Anti Ketombe',
                    'description' => 'Shampoo khusus untuk mengatasi masalah ketombe dan kulit kepala berminyak',
                    'status' => 'active',
                    'variants' => [
                        ['netto' => 200, 'uom_name' => 'ml'],
                        ['netto' => 400, 'uom_name' => 'ml'],
                        ['netto' => 1, 'uom_name' => 'liter'],
                    ]
                ],
                [
                    'brand_id' => $brands->count() > 2 ? $brands->skip(2)->first()->id : $brands->first()->id,
                    'category_id' => $categories->count() > 2 ? $categories->skip(2)->first()->id : $categories->first()->id,
                    'formulation_id' => $formulas->count() > 2 ? $formulas->skip(2)->first()->id : $formulas->first()->id,
                    'sku_code' => 'PRD-003',
                    'name' => 'Body Lotion Moisturizing',
                    'description' => 'Lotion tubuh dengan formula melembabkan untuk kulit kering',
                    'status' => 'inactive',
                    'variants' => [
                        ['netto' => 100, 'uom_name' => 'ml'],
                        ['netto' => 250, 'uom_name' => 'ml'],
                    ]
                ]
            ];

            // B Erl - Very Berry Acne Spot Treatment
            $bErlBrand = $brands->where('brand_code', 'BERL')->first();
            if ($bErlBrand) {
                $products[] = [
                    'brand_id' => $bErlBrand->id,
                    'category_id' => $categories->first()->id,
                    'formulation_id' => $formulas->first()->id,
                    'sku_code' => 'PRD-004',
                    'name' => 'Very Berry Acne Spot Treatment',
                    'description' => 'Acne spot treatment dengan formula Very Berry',
                    'status' => 'active',
                    'variants' => [
                        ['netto' => 15, 'uom_name' => 'ml'],
                    ]
                ];
            }

            foreach ($products as $productData) {
                $variants = $productData['variants'];
                unset($productData['variants']);

                $product = Product::create($productData);

                // Create variants
                foreach ($variants as $variantData) {
                    $uom = $uoms->where('symbol', $variantData['uom_name'])->first() 
                        ?? $uoms->where('name', 'like', '%' . $variantData['uom_name'] . '%')->first()
                        ?? $uoms->first();

                    if ($uom) {
                        ProductVariant::create([
                            'product_id' => $product->id,
                            'netto' => $variantData['netto'],
                            'uom_id' => $uom->id
                        ]);
                    }
                }
            }
        }
    }
}