<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Material;

class MaterialSeeder extends Seeder
{
    public function run(): void
    {
        $materials = [
            ['name' => 'Glass', 'description' => 'Kaca berkualitas tinggi untuk kemasan premium'],
            ['name' => 'Plastic', 'description' => 'Plastik food grade untuk kemasan aman'],
            ['name' => 'Paper', 'description' => 'Kertas berkualitas untuk kemasan sekunder'],
            ['name' => 'Metal', 'description' => 'Logam tahan karat untuk kemasan tahan lama'],
            ['name' => 'Aluminum', 'description' => 'Aluminium ringan dan tahan korosi'],
            ['name' => 'Acrylic', 'description' => 'Akrilik transparan seperti kaca'],
            ['name' => 'PP', 'description' => 'Polypropylene - plastik tahan panas'],
            ['name' => 'PE', 'description' => 'Polyethylene - plastik fleksibel'],
            ['name' => 'PET', 'description' => 'Polyethylene Terephthalate - plastik jernih'],
            ['name' => 'HDPE', 'description' => 'High Density Polyethylene - plastik kuat'],
        ];

        foreach ($materials as $material) {
            Material::create($material);
        }
    }
}