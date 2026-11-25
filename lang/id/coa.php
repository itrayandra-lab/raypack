<?php

/**
 * Kamus nilai Specification / Results pada COA produk jadi (Indonesia).
 * Kunci slug sama dengan lang/en/coa.php. Satu slug boleh punya beberapa penulisan Indonesia
 * (alias); yang pertama dipakai saat menerjemahkan balik dari Inggris ke Indonesia.
 * Dipakai App\Support\CoaTranslation.
 */
return [
    // Label parameter COA
    'parameter' => [
        'Appearance' => 'Bentuk',
        'Color' => 'Warna',
        'Odor' => 'Bau',
    ],

    // Warna
    'color' => [
        'white' => ['Putih'],
        'off_white' => ['Putih tulang'],
        'clear_slight_yellow' => ['Clear agak kuning'],
        'yellowish_clear' => ['Bening kekuningan'],
        'greenish_yellow' => ['Kuning kehijauan'],
        'black' => ['Hitam'],
        'yellow' => ['Kuning'],
        'clear' => ['Bening', 'Clear/Bening', 'Clear'],
        'green' => ['Hijau'],
        'red' => ['Merah'],
        'mauve_red' => ['Merah Mauve'],
        'gold' => ['Gold'],
        'pink_pearlize_silver' => ['Pink pearlize silver'],
        'hazzy' => ['Hazzy'],
        'opact' => ['Opact'],
        'pink' => ['Pink'],
        'orange_nude' => ['Orange nude'],
        'orange_brown' => ['Orange Coklat'],
        'nude' => ['Nude'],
        'natural' => ['Natural'],
        'blue' => ['Biru'],
        'light_green_light_blue' => ['Hijau muda/Biru muda'],
    ],

    // Bau
    'odor' => [
        'characteristic' => ['Khas', 'Khas bb', 'Khas base'],
        'characteristic_eo' => ['Khas EO'],
        'characteristic_fragrance' => ['Khas frag'],
        'characteristic_flavour' => ['Khas flv'],
    ],

    // Bentuk
    'appearance' => [
        'liquid' => ['Cair'],
        'viscous_liquid' => ['Cairan kental'],
        'cream' => ['Krim'],
        'solid' => ['Padat'],
        'gel' => ['Gel'],
        'jelly' => ['Jelly'],
    ],
];
