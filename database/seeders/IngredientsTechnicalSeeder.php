<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IngredientsTechnical;
use Illuminate\Support\Facades\DB;

class IngredientsTechnicalSeeder extends Seeder
{
    public function run(): void
    {
        $masterIds = DB::table('m_ingredient_master')->pluck('id', 'name');

        $ingredients = [
            [
                'ingredient_code' => 'NIA-001',
                'ingredient_master_id' => $masterIds['Niacinamide'] ?? null,
                'ingredient_name' => 'Niacinamide PC',
                'supplier_id' => 1,
                'appearance' => 'White Crystalline Powder',
                'odor' => 'Odorless',
                'ph_range' => '6.0-7.0',
                'shelf_life_months' => 36,
                'halal_status' => 'Halal',
                'halal_certification_body' => 'MUI',
                'producer_country' => 'CN',
                'msds_file_path' => '/documents/msds/niacinamide_msds.pdf',
                'coa_sample_path' => '/documents/coa/niacinamide_coa_sample.pdf',
                'specification_file_path' => '/documents/specs/niacinamide_spec.pdf',
                'technical_note' => 'Store in cool, dry place. Avoid direct sunlight. Water soluble up to 15%.'
            ],
            [
                'ingredient_code' => 'HYA-001',
                'ingredient_master_id' => $masterIds['Hyaluronic Acid'] ?? null,
                'ingredient_name' => 'Hyaluronic Acid LMW',
                'supplier_id' => 2,
                'appearance' => 'White to Off-White Powder',
                'odor' => 'Characteristic slight odor',
                'ph_range' => '6.5-7.5',
                'shelf_life_months' => 24,
                'halal_status' => 'Halal',
                'halal_certification_body' => 'JAKIM',
                'producer_country' => 'JP',
                'msds_file_path' => '/documents/msds/hyaluronic_acid_msds.pdf',
                'coa_sample_path' => '/documents/coa/hyaluronic_acid_coa_sample.pdf',
                'specification_file_path' => '/documents/specs/hyaluronic_acid_spec.pdf',
                'technical_note' => 'Hygroscopic material. Store in sealed container. Use concentration 0.1-2%.'
            ],
            [
                'ingredient_code' => 'RET-001',
                'ingredient_master_id' => null,
                'ingredient_name' => 'Retinol Palmitate',
                'supplier_id' => 1,
                'appearance' => 'Yellow to Orange Viscous Liquid',
                'odor' => 'Mild characteristic odor',
                'ph_range' => 'N/A',
                'shelf_life_months' => 18,
                'halal_status' => 'Belum',
                'halal_certification_body' => null,
                'producer_country' => 'KR',
                'msds_file_path' => '/documents/msds/retinol_palmitate_msds.pdf',
                'coa_sample_path' => '/documents/coa/retinol_palmitate_coa_sample.pdf',
                'specification_file_path' => '/documents/specs/retinol_palmitate_spec.pdf',
                'technical_note' => 'Light sensitive. Store in amber container. Nitrogen blanketing recommended. Use 0.1-1%.'
            ],
            [
                'ingredient_code' => 'GLY-001',
                'ingredient_master_id' => $masterIds['Glycerin'] ?? null,
                'ingredient_name' => 'Glycerin USP',
                'supplier_id' => 3,
                'appearance' => 'Clear Colorless Viscous Liquid',
                'odor' => 'Odorless',
                'ph_range' => '5.5-7.0',
                'shelf_life_months' => 60,
                'halal_status' => 'Halal',
                'halal_certification_body' => 'MUI',
                'producer_country' => 'MY',
                'msds_file_path' => '/documents/msds/glycerin_msds.pdf',
                'coa_sample_path' => '/documents/coa/glycerin_coa_sample.pdf',
                'specification_file_path' => '/documents/specs/glycerin_spec.pdf',
                'technical_note' => 'Hygroscopic. Compatible with most ingredients. Use 2-10% for humectant effect.'
            ],
            [
                'ingredient_code' => 'CET-001',
                'ingredient_master_id' => $masterIds['Cetyl Alcohol'] ?? null,
                'ingredient_name' => 'Cetyl Alcohol NF',
                'supplier_id' => 2,
                'appearance' => 'White Waxy Flakes',
                'odor' => 'Mild fatty odor',
                'ph_range' => 'N/A',
                'shelf_life_months' => 48,
                'halal_status' => 'Halal',
                'halal_certification_body' => 'LPPOM MUI',
                'producer_country' => 'ID',
                'msds_file_path' => '/documents/msds/cetyl_alcohol_msds.pdf',
                'coa_sample_path' => '/documents/coa/cetyl_alcohol_coa_sample.pdf',
                'specification_file_path' => '/documents/specs/cetyl_alcohol_spec.pdf',
                'technical_note' => 'Melt at 70-80°C for incorporation. Good co-emulsifier. Use 1-5%.'
            ]
        ];

        foreach ($ingredients as $ingredient) {
            IngredientsTechnical::create($ingredient);
        }
    }
}
