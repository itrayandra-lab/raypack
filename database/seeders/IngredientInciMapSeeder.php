<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\IngredientInciMap;
use App\Models\IngredientMaster;
use App\Models\Supplier;
use App\Models\IngredientFunction;

class IngredientInciMapSeeder extends Seeder
{
    public function run(): void
    {
        $maps = [
            [
                'ingredient_master_name' => 'Glycerin',
                'supplier_name' => 'PT Kimia Farma',
                'inci_name' => 'Glycerin',
                'percentage_breakdown' => 99.50,
                'function_name' => 'Humectant'
            ],
            [
                'ingredient_master_name' => 'Glycerin',
                'supplier_name' => 'CV Bahan Kimia',
                'inci_name' => 'Glycerin',
                'percentage_breakdown' => 98.00,
                'function_name' => 'Solvent'
            ],
            [
                'ingredient_master_name' => 'Niacinamide',
                'supplier_name' => 'PT Kimia Farma',
                'inci_name' => 'Niacinamide',
                'percentage_breakdown' => 99.00,
                'function_name' => 'Active Ingredient'
            ],
            [
                'ingredient_master_name' => 'Hyaluronic Acid',
                'supplier_name' => 'UD Supplier Kosmetik',
                'inci_name' => 'Sodium Hyaluronate',
                'percentage_breakdown' => 95.00,
                'function_name' => 'Humectant'
            ],
            [
                'ingredient_master_name' => 'Vitamin E',
                'supplier_name' => 'PT Kimia Farma',
                'inci_name' => 'Tocopheryl Acetate',
                'percentage_breakdown' => 96.50,
                'function_name' => 'Antioxidant'
            ],
            [
                'ingredient_master_name' => 'Aqua',
                'supplier_name' => 'CV Bahan Kimia',
                'inci_name' => 'Aqua',
                'percentage_breakdown' => 100.00,
                'function_name' => 'Solvent'
            ]
        ];

        foreach ($maps as $mapData) {
            $ingredientMaster = IngredientMaster::where('name', $mapData['ingredient_master_name'])->first();
            $supplier = Supplier::where('supplier_name', $mapData['supplier_name'])->first();
            $function = IngredientFunction::where('function_name', $mapData['function_name'])->first();

            if ($ingredientMaster && $supplier && $function) {
                IngredientInciMap::create([
                    'ingredient_master_id' => $ingredientMaster->id,
                    'supplier_id' => $supplier->id,
                    'inci_name' => $mapData['inci_name'],
                    'percentage_breakdown' => $mapData['percentage_breakdown'],
                    'function_id' => $function->id
                ]);
            }
        }
    }
}