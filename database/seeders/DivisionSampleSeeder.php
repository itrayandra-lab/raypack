<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Division;

class DivisionSampleSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            ['code_div' => 'CREATIVE', 'division_name' => 'Creative'],
            ['code_div' => 'DESIGN', 'division_name' => 'Design'],
            ['code_div' => 'PRODUCTION', 'division_name' => 'Production'],
            ['code_div' => 'ADMIN', 'division_name' => 'Administration'],
            ['code_div' => 'MYKLON-MKT', 'division_name' => 'Myklon - Marketing'],
            ['code_div' => 'PA-GA', 'division_name' => 'Personal Assistant GA'],
            ['code_div' => 'WAREHOUSE', 'division_name' => 'Warehouse'],
            ['code_div' => 'REGULATION', 'division_name' => 'Regulation'],
            ['code_div' => 'DIREKTUR', 'division_name' => 'Direktur'],
            ['code_div' => 'PDM', 'division_name' => 'Product Development Manager'],
            ['code_div' => 'PJT-QA', 'division_name' => 'PJT - QA Manager'],
            ['code_div' => 'BIZDEV', 'division_name' => 'Business Development'],
            ['code_div' => 'GA-SUPPORT', 'division_name' => 'GA - Support'],
            ['code_div' => 'QC', 'division_name' => 'Quality Control'],
            ['code_div' => 'BEAUTY-LAB', 'division_name' => 'Beauty Laboratory Staff'],
            ['code_div' => 'APOTEK', 'division_name' => 'Apotek'],
            ['code_div' => 'PURCHASING', 'division_name' => 'Purchasing'],
            ['code_div' => 'FINANCE', 'division_name' => 'Finance'],
            ['code_div' => 'HRM', 'division_name' => 'Human Resource Manager']
        ];

        foreach ($divisions as $division) {
            Division::updateOrCreate(
                ['code_div' => $division['code_div']],
                $division
            );
        }
    }
}