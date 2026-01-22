<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            [
                'division_name' => 'Marketing & Sales',
                'code_div' => 'MKT'
            ],
            [
                'division_name' => 'Product Development',
                'code_div' => 'PRODEV'
            ],
            [
                'division_name' => 'Research & Development',
                'code_div' => 'RND'
            ]
        ];

        foreach ($divisions as $division) {
            Division::create($division);
        }
    }
}
