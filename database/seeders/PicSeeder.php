<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Pic;

class PicSeeder extends Seeder
{
    
    public function run(): void
    {
        $data = [
            ['greeting' => 'PAK', 'name' => 'RYAN'],
            ['greeting' => 'BU', 'name' => 'FAMELA'],
            ['greeting' => 'BU', 'name' => 'MIRANI'],
            ['greeting' => 'PAK', 'name' => 'ANDRI'],
            ['greeting' => 'BU', 'name' => 'AINUN'],
            ['greeting' => 'PAK', 'name' => 'ALLEN'],
            ['greeting' => 'BU', 'name' => 'RISKA'],
            ['greeting' => 'BU', 'name' => 'NANA'],
            ['greeting' => 'PAK', 'name' => 'GERY'],
            ['greeting' => 'BU', 'name' => 'LISTIA'],
            ['greeting' => 'BU', 'name' => 'ANGGI'],
            ['greeting' => 'DR', 'name' => 'SITI SARAH'],
            ['greeting' => 'PAK', 'name' => 'IZAL'],
            ['greeting' => 'BU', 'name' => 'SINTA KUMALA'],
            ['greeting' => 'BU', 'name' => 'RIDHA'],
            ['greeting' => 'BU', 'name' => 'SINTIA'],
            ['greeting' => 'BU', 'name' => 'LELA'],
            ['greeting' => 'BU', 'name' => 'UCY'],
            ['greeting' => 'PAK', 'name' => 'ALEKS'],
            ['greeting' => 'BU', 'name' => 'MIA'],
            ['greeting' => 'PAK', 'name' => 'HANAN'],
            ['greeting' => 'BU', 'name' => 'RUTH'],
            ['greeting' => 'BU', 'name' => 'KATARINA'],
            ['greeting' => 'PAK', 'name' => 'DAVID'],
            ['greeting' => 'DR', 'name' => 'WILLY'],
            ['greeting' => 'BU', 'name' => 'CAHYA'],
            ['greeting' => 'BU', 'name' => 'MITA'],
            ['greeting' => 'BU', 'name' => 'LUSI'],
            ['greeting' => 'BU', 'name' => 'EVELYNN'],
            ['greeting' => 'PAK', 'name' => 'APRIZAL'],
            ['greeting' => 'BU', 'name' => 'BU LENI'],
            ['greeting' => 'BU', 'name' => 'JESSICA'],
            ['greeting' => 'BU', 'name' => 'SARAH'],
            ['greeting' => 'DR', 'name' => 'THERESIA'],
            ['greeting' => 'DR', 'name' => 'SYELLA'],
            ['greeting' => 'PAK', 'name' => 'DENI'],
            ['greeting' => 'BU', 'name' => 'PUTTY'],
            ['greeting' => 'BU', 'name' => 'AYU'],
            ['greeting' => 'PAK', 'name' => 'RIZAL'],
            ['greeting' => 'BU', 'name' => 'MIRYAM'],
            ['greeting' => 'BU', 'name' => 'KRISNA'],
            ['greeting' => 'BU', 'name' => 'WIEKE'],
            ['greeting' => 'PAK', 'name' => 'THAMRIN'],
            ['greeting' => 'PAK', 'name' => 'INDRA'],
            ['greeting' => 'PAK', 'name' => 'DIMAS'],
            ['greeting' => 'BU', 'name' => 'SINTA'],
            ['greeting' => 'BU', 'name' => 'IVANA'],
            ['greeting' => 'BU', 'name' => 'ULFI'],
            ['greeting' => 'BU', 'name' => 'NURUL (LABCOS)'],
            ['greeting' => 'BU', 'name' => 'DEWI'],
        ];

        foreach ($data as $item) {
            Pic::create([
                'greeting' => $item['greeting'],
                'name' => $item['name'],
                'email' => null,
            ]);
        }
    }
}
