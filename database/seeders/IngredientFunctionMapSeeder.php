<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IngredientsTechnical;
use App\Models\IngredientFunction;
use Illuminate\Support\Facades\DB;

class IngredientFunctionMapSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = IngredientsTechnical::all();
        $functions = IngredientFunction::all();
        
        if ($ingredients->count() > 0 && $functions->count() > 0) {
            foreach ($ingredients as $ingredient) {
                $randomFunctions = $functions->random(rand(1, 3));
                
                foreach ($randomFunctions as $function) {
                    DB::table('m_ingredient_function_map')->insertOrIgnore([
                        'ingredient_id' => $ingredient->id,
                        'function_id' => $function->id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
        }
    }
}