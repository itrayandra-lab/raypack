<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            ['id' => 1,  'name' => 'AIRIN BEAUTY CARE',       'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2,  'name' => 'AFIQAHYOUBEAUTY',         'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3,  'name' => 'ASHIMA',                   'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4,  'name' => 'ADELIA BEAUTY',           'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5,  'name' => 'ASTY BEAUTY AESTHETIC',   'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6,  'name' => 'B ERL',                   'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7,  'name' => 'CELLOVA',                 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8,  'name' => 'CM GLOWING',              'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9,  'name' => 'CREYA',                   'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'name' => 'DEADERM',                 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            
            ['id' => 11, 'name' => 'DR LINTANG', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 12, 'name' => 'DR YU SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 13, 'name' => 'ELLSIS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 14, 'name' => 'ENVYGREEN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 15, 'name' => 'FLAWLESS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 16, 'name' => 'FIRA BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 17, 'name' => 'FALUISMIA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 18, 'name' => 'GUMILANG', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 19, 'name' => 'KHAUSKIN CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'name' => 'KEFFANIA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 21, 'name' => 'LENIS SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 22, 'name' => 'LUMIER SKIN PROFESIONAL', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 23, 'name' => 'MERONAH', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 24, 'name' => 'MM AILSA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 25, 'name' => 'NURSINAH SKINCARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 26, 'name' => 'NAY BEAUTYCARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 27, 'name' => 'NR SKIN GLOW', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 28, 'name' => 'OTKA GLOW', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 29, 'name' => 'OFIYA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 30, 'name' => 'RAYENDRA PROFESSIONAL', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 31, 'name' => 'SHELUNA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 32, 'name' => 'TRISEKA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 33, 'name' => 'VANELA BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 34, 'name' => 'VITADERM', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 35, 'name' => 'ZENOBIA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 36, 'name' => 'INDLEA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 37, 'name' => 'FROLICHE SKIN BY YC AESTHETIC', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 38, 'name' => 'DOC H', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 39, 'name' => 'DERMALUZ', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 40, 'name' => 'ARLACOSMED', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 41, 'name' => 'HANITY BEAUTE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 42, 'name' => 'DR AS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 43, 'name' => 'YOQUEEN DERMA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 44, 'name' => 'GBEE GLOW BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 45, 'name' => 'BIRDIE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 46, 'name' => 'FF FENNY FRANS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 47, 'name' => 'QAULY COSMETIK', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 48, 'name' => 'RANTSKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 49, 'name' => 'DENALLIE SKIN BY BIA AESTHETIC', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 50, 'name' => 'BA SKINCARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 51, 'name' => 'BIDHARA CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 52, 'name' => 'ZAINA COSMETICS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 53, 'name' => 'ELBYCI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 54, 'name' => 'LAFFILEA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 55, 'name' => 'BEAUTY HADA’RIS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 56, 'name' => 'NUNALUNA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 57, 'name' => 'SKINVESTMENT', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 58, 'name' => 'CLORISKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 59, 'name' => 'KAMA BYUTI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 60, 'name' => 'BEAUTY CARE & SPA KITA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 61, 'name' => 'BEAUTYLATORY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 62, 'name' => 'PERMATA BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 63, 'name' => 'IBAK', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 64, 'name' => 'TRIVERM BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 65, 'name' => 'ALMADINA BEAUTY AND HEALTH', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 66, 'name' => 'VIANE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 67, 'name' => 'AEND', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 68, 'name' => 'BELLENICE BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 69, 'name' => 'ANDARA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 70, 'name' => 'VBD', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 71, 'name' => 'LYNL', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 72, 'name' => 'HANA VICTORY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 73, 'name' => 'TATU SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 74, 'name' => 'IMA SKINCARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 75, 'name' => 'ERENHA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 76, 'name' => 'FOUR.EVER', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 77, 'name' => 'SUYO', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 78, 'name' => 'SHAZFA BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 79, 'name' => 'LSR LANNY SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 80, 'name' => 'RA PREMIUM GOLD', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 81, 'name' => 'DR. YESSI OCTAVIANTI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 82, 'name' => 'ESHAL', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 83, 'name' => 'BIERLIAN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 84, 'name' => 'AYMA GLOW BY S & E', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 85, 'name' => 'CGS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 86, 'name' => 'CUTLY.RE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 87, 'name' => 'AS AESTHETIC GLOW DE BEAUTE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 88, 'name' => 'NOEWANGI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 89, 'name' => 'EPROVE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 90, 'name' => 'FARIO BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 91, 'name' => 'RV BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 92, 'name' => 'V GLOW', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 93, 'name' => 'LUNADREAM', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 94, 'name' => 'CMN GLOW', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 95, 'name' => 'RISERA BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 96, 'name' => 'MOMALAYA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 97, 'name' => 'ERNOMS MEN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 98, 'name' => 'LAGITA BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 99, 'name' => 'NUSAWANGI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 100, 'name' => 'GWE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 101, 'name' => 'AFIRRA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 102, 'name' => 'TUAI NATURAL SKINCARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 103, 'name' => 'GANS FOR MEN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 104, 'name' => 'SHE SHINE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 105, 'name' => 'SORASKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 106, 'name' => 'LUWI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 107, 'name' => 'PB PEARLBEAUTYS BRILLIANT', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 108, 'name' => 'PAME', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 109, 'name' => 'THE NOSE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 110, 'name' => 'BEAUTYSTORY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 111, 'name' => 'HIZKIA BEAUTY SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 112, 'name' => 'AIORA BEAUTE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 113, 'name' => 'LW SKINCARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 114, 'name' => 'THE SOAP STORY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 115, 'name' => 'ZAM2JK', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 116, 'name' => 'LNB', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 117, 'name' => 'NURMA YN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 118, 'name' => 'GWIYOMI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 119, 'name' => 'AZLIN BEAUTY BY AZKIA SKINCARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 120, 'name' => 'ZR EUNA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 121, 'name' => 'KM', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 122, 'name' => 'ELKAREEM', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 123, 'name' => 'SNOW BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 124, 'name' => 'RAJENDRA SKIN CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 125, 'name' => 'AMRAAZZ BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 126, 'name' => 'ELKISS COSMETIC', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 127, 'name' => 'D’MOOZ', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 128, 'name' => 'AUDIA SKIN CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 129, 'name' => 'MELLS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 130, 'name' => 'HSTHETIC BY HAS KLINIK', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 131, 'name' => 'FARIS BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 132, 'name' => 'SUMMERSCENT', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 133, 'name' => 'ARRA SOUL AESTHETIC', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 135, 'name' => 'MERA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 136, 'name' => 'OMORFRA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 137, 'name' => 'FAVORYTHING', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 138, 'name' => 'LA MARDIAN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 139, 'name' => 'HASAFA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 140, 'name' => 'CYARA BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 142, 'name' => 'IBEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 143, 'name' => 'NEUFSKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 144, 'name' => 'LARIS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 145, 'name' => 'CHER!BEAUTE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 146, 'name' => 'SEPLY ARIANTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 147, 'name' => 'POLKA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 148, 'name' => "N'KE GLOW", 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 149, 'name' => 'LANAIS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 150, 'name' => 'WASILA COSMETIC', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 151, 'name' => 'ZAMLUKS "PURE BEAUTY"', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 152, 'name' => 'JARKEN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 153, 'name' => 'THE HUMPHREY LIFE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 154, 'name' => 'BYEBYEBYE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 155, 'name' => 'BADRIYAH BEAUTY SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 156, 'name' => 'THE DAMEEOLOGY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 157, 'name' => 'KARAFA BEAUTY SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 158, 'name' => 'LAVIOR', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 159, 'name' => 'AYREE BY AYRIANTI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 160, 'name' => 'MOMMYLATORY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 161, 'name' => 'BABYLATORY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 162, 'name' => 'RIDHA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 163, 'name' => 'ELFAR', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 164, 'name' => 'HEKKA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 165, 'name' => 'QAMRA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 166, 'name' => 'INCHSEE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 167, 'name' => 'ELVSUN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 168, 'name' => 'JMYBTS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 169, 'name' => 'DELVINA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 170, 'name' => 'ELLOVA BEAUTY CLINIC', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 171, 'name' => 'DR. AUL BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 172, 'name' => 'UJABEL SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 173, 'name' => 'VRSKN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 174, 'name' => 'DTSKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 175, 'name' => 'RANDRA SKIN CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 176, 'name' => 'SADARI SEDARI DINI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 177, 'name' => 'RAYKLIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 178, 'name' => 'FELICIA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 179, 'name' => 'TURKEN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 180, 'name' => 'AESTHICARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 181, 'name' => 'SIGNUM CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 182, 'name' => 'BENOITE SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 183, 'name' => 'GLOUINX', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 184, 'name' => 'ADORE BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 185, 'name' => 'OMAYA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 186, 'name' => 'BUNKOS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 187, 'name' => 'IMAMOOI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 188, 'name' => 'HK BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 189, 'name' => 'DANS BEAUTY CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 190, 'name' => 'DERMAROUTINE BY. DR. FITTA PUTRI, DIPL. AAAM', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 191, 'name' => 'LIMIT WHITENING BY SARAH', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 192, 'name' => 'SKINEXIS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 193, 'name' => 'CYBERBORG', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 194, 'name' => 'D ANDS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 195, 'name' => 'GOWY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 198, 'name' => 'YPA.CO BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 199, 'name' => 'NB', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 200, 'name' => 'BAHAN BAKU', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 201, 'name' => 'ADHWA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 205, 'name' => 'SPLISHSPLASH', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 206, 'name' => 'FAONA GLOW', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 207, 'name' => 'DR. RAHMI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 230, 'name' => 'AMR GLOW WHITENING BEAUTY SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 234, 'name' => 'GLOWLLY FULL', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 239, 'name' => 'KLINIK RCD', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 251, 'name' => 'MAGIC YOUNG', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 253, 'name' => 'MAYLES GLOW SKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 254, 'name' => 'LENGGO', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 255, 'name' => 'arabellamustika', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 256, 'name' => 'THREEPY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 257, 'name' => 'Luxious', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 258, 'name' => 'MUTIARA28', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 259, 'name' => 'FARMA PREMIUM', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 260, 'name' => 'DENTIX', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 267, 'name' => 'PROGLOW AESTHETIC CENTRE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 269, 'name' => 'FASTABIQ', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 285, 'name' => 'HARPER CARE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 300, 'name' => 'AS BEAUTE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 301, 'name' => 'RAYAGLOW', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 302, 'name' => 'MALEBBI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 303, 'name' => 'AULIYAFADLILAH', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 305, 'name' => 'VH BEAUTY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 307, 'name' => 'MIRANI', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 308, 'name' => 'YHG', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 309, 'name' => 'BLUSHSKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 310, 'name' => 'Halaly', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 311, 'name' => 'AURORA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 315, 'name' => 'RAQUELL', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 320, 'name' => 'MINE SKIN AESTHETIC', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 321, 'name' => 'EXSOTIK', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 324, 'name' => 'BEMODIES', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 335, 'name' => 'BIALWBI.ID', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 340, 'name' => 'GISAEM', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 346, 'name' => 'AYDIA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 348, 'name' => 'BRICHSKIN', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 350, 'name' => 'KELANA BE NATURAL, BE YOU', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 356, 'name' => 'H5 SIMPLY & GLOWING UP', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 359, 'name' => 'AESTICA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 360, 'name' => 'SKINLIGHTDYS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 362, 'name' => 'COSMETORY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 365, 'name' => 'GLOSSIFY', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 367, 'name' => 'GALORE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 370, 'name' => 'FUTURENATURALS', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 376, 'name' => 'NENEKMOYANG69', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 377, 'name' => 'HEAVEN GLOW', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 379, 'name' => 'LAVASHA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 389, 'name' => 'BYUTIZA', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],

            ['id' => 400, 'name' => 'BLLEZSHINE', 'last_user_id' => 'admin', 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('brands')->insertOrIgnore($rows);
    }
}
