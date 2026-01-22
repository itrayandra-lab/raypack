<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IngredientMaster;
use App\Models\IngredientFunction;

class IngredientMasterSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            [
                'name' => 'Glycerin',
                'inci_name' => 'Glycerin',
                'cas_number' => '56-81-5',
                'usage_percentage' => '1-10%',
                'security_statement' => 'Generally recognized as safe for cosmetic use. Non-irritating humectant.',
                'dosage_form' => 'Cair',
                'functions' => [1, 2] // Humectant, Solvent
            ],
            [
                'name' => 'Complex Moisturizer',
                'inci_name' => 'Glycerin, Sodium Hyaluronate, Aqua',
                'cas_number' => 'Multiple CAS',
                'usage_percentage' => '2-15%',
                'security_statement' => 'Multi-component moisturizing complex with excellent hydration properties.',
                'dosage_form' => 'Cair',
                'functions' => [1, 2] // Humectant, Solvent
            ],
            [
                'name' => 'Hyaluronic Acid',
                'inci_name' => 'Sodium Hyaluronate',
                'cas_number' => '9067-32-7',
                'usage_percentage' => '0.1-2%',
                'security_statement' => 'Excellent skin hydrating agent. Safe for all skin types.',
                'dosage_form' => 'Serbuk',
                'functions' => [1] // Humectant
            ],
            [
                'name' => 'Vitamin E',
                'inci_name' => 'Tocopheryl Acetate',
                'cas_number' => '7695-91-2',
                'usage_percentage' => '0.1-1%',
                'security_statement' => 'Antioxidant properties. Protects against free radical damage.',
                'dosage_form' => 'Oil',
                'functions' => [3] // Antioxidant
            ],
            [
                'name' => 'Niacinamide',
                'inci_name' => 'Niacinamide',
                'cas_number' => '98-92-0',
                'usage_percentage' => '2-10%',
                'security_statement' => 'Vitamin B3 derivative. Helps improve skin texture and appearance.',
                'dosage_form' => 'Serbuk',
                'functions' => [4] // Active Ingredient
            ],
            [
                'name' => 'Cetyl Alcohol',
                'inci_name' => 'Cetyl Alcohol',
                'cas_number' => '36653-82-4',
                'usage_percentage' => '1-5%',
                'security_statement' => 'Fatty alcohol used as emulsifier and thickener.',
                'dosage_form' => 'Padat',
                'functions' => [5] // Emulsifier
            ]
        ];

        foreach ($ingredients as $ingredientData) {
            $functions = $ingredientData['functions'];
            unset($ingredientData['functions']);
            
            $ingredient = IngredientMaster::create($ingredientData);
            $ingredient->functions()->sync($functions);
        }
    }
}