<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companies = [
            [
                'nama' => 'PT Mayklon Solusi',
                'code' => 'MKY',
                'address' => 'Jl. Industri No. 10, Jakarta Selatan, DKI Jakarta 12345',
                'npwp' => '01.234.567.8-001.000',
                'phone' => '021-555123',
                'email' => 'info@mayklon.com',
                'logo_path' => null
            ],
            [
                'nama' => 'PT Lunaray Cosmetics',
                'code' => 'LNR',
                'address' => 'Jl. Raya Industri No. 25, Bekasi, Jawa Barat 17530',
                'npwp' => '02.345.678.9-002.000',
                'phone' => '021-888999',
                'email' => 'contact@lunaray.co.id',
                'logo_path' => null
            ]
        ];

        foreach ($companies as $company) {
            Company::create($company);
        }
    }
}
