<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PackagingType;

class PackagingTypeSeeder extends Seeder
{
    public function run(): void
    {
        $packagingTypes = [
            [
                'package_name' => 'Bottle Amber',
                'material' => 'Glass',
                'capacity' => '20ml',
                'type' => 'Primary'
            ],
            [
                'package_name' => 'Ivory Box Glossy',
                'material' => 'Paper',
                'capacity' => null,
                'type' => 'Secondary'
            ],
            [
                'package_name' => 'Pump Airless White',
                'material' => 'Plastic',
                'capacity' => '30ml',
                'type' => 'Primary'
            ],
            [
                'package_name' => 'Jar Acrylic Clear',
                'material' => 'Acrylic',
                'capacity' => '50g',
                'type' => 'Primary'
            ],
            [
                'package_name' => 'Tube Aluminum',
                'material' => 'Aluminum',
                'capacity' => '15ml',
                'type' => 'Primary'
            ],
            [
                'package_name' => 'Dropper Bottle Clear',
                'material' => 'Glass',
                'capacity' => '10ml',
                'type' => 'Primary'
            ],
            [
                'package_name' => 'Pouch Stand Up',
                'material' => 'Plastic',
                'capacity' => '100ml',
                'type' => 'Primary'
            ],
            [
                'package_name' => 'Label Waterproof',
                'material' => 'Paper',
                'capacity' => null,
                'type' => 'Secondary'
            ],
            [
                'package_name' => 'Bottle PET Clear',
                'material' => 'PET',
                'capacity' => '250ml',
                'type' => 'Primary'
            ],
            [
                'package_name' => 'Cap Pump Black',
                'material' => 'PP',
                'capacity' => null,
                'type' => 'Primary'
            ]
        ];

        foreach ($packagingTypes as $packagingType) {
            PackagingType::create($packagingType);
        }
    }
}