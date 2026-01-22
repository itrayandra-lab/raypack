<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IngredientFunction;

class IngredientFunctionSeeder extends Seeder
{
    public function run(): void
    {
        $functions = [
            ['function_name' => 'Emulsifier', 'function_code' => 'EMU', 'description' => 'Bahan pengemulsi untuk mencampur air dan minyak'],
            ['function_name' => 'Moisturizer', 'function_code' => 'MOI', 'description' => 'Bahan pelembab untuk menjaga kelembaban kulit'],
            ['function_name' => 'Preservative', 'function_code' => 'PRE', 'description' => 'Bahan pengawet untuk mencegah pertumbuhan mikroba'],
            ['function_name' => 'Active Ingredient', 'function_code' => 'ACT', 'description' => 'Bahan aktif utama yang memberikan manfaat spesifik'],
            ['function_name' => 'Thickener', 'function_code' => 'THI', 'description' => 'Bahan pengental untuk mengatur konsistensi produk'],
            ['function_name' => 'Fragrance', 'function_code' => 'FRA', 'description' => 'Bahan pewangi untuk memberikan aroma'],
            ['function_name' => 'Colorant', 'function_code' => 'COL', 'description' => 'Bahan pewarna untuk memberikan warna'],
            ['function_name' => 'Solvent', 'function_code' => 'SOL', 'description' => 'Bahan pelarut untuk melarutkan bahan lain'],
            ['function_name' => 'Antioxidant', 'function_code' => 'ANT', 'description' => 'Bahan antioksidan untuk mencegah oksidasi'],
            ['function_name' => 'pH Adjuster', 'function_code' => 'PHA', 'description' => 'Bahan pengatur pH produk']
        ];

        foreach ($functions as $function) {
            IngredientFunction::create($function);
        }
    }
}
