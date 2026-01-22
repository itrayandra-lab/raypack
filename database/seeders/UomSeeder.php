<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Uom;

class UomSeeder extends Seeder
{
    public function run(): void
    {
        $uoms = [
            ['name' => 'Milliliter', 'symbol' => 'ml', 'description' => 'Satuan volume untuk cairan'],
            ['name' => 'Liter', 'symbol' => 'L', 'description' => 'Satuan volume besar untuk cairan'],
            ['name' => 'Gram', 'symbol' => 'g', 'description' => 'Satuan berat kecil'],
            ['name' => 'Kilogram', 'symbol' => 'kg', 'description' => 'Satuan berat besar'],
            ['name' => 'Ounce', 'symbol' => 'oz', 'description' => 'Satuan berat internasional'],
            ['name' => 'Fluid Ounce', 'symbol' => 'fl oz', 'description' => 'Satuan volume internasional'],
            ['name' => 'Pieces', 'symbol' => 'pcs', 'description' => 'Satuan jumlah unit'],
            ['name' => 'Centimeter', 'symbol' => 'cm', 'description' => 'Satuan panjang'],
            ['name' => 'Inch', 'symbol' => 'in', 'description' => 'Satuan panjang internasional'],
            ['name' => 'Meter', 'symbol' => 'm', 'description' => 'Satuan panjang standar'],
        ];

        foreach ($uoms as $uom) {
            Uom::create($uom);
        }
    }
}