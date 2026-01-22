<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Formula;
use App\Models\FormulaProcedure;

class FormulaProcedureSeeder extends Seeder
{
    public function run(): void
    {
        // Get first formula for sample procedures
        $formula = Formula::first();
        
        if ($formula) {
            $procedures = [
                [
                    'step_no' => 1,
                    'description' => 'Persiapan Alat dan Bahan:
- Siapkan semua bahan sesuai dengan formula
- Pastikan semua alat sudah bersih dan steril
- Timbang semua bahan dengan teliti menggunakan timbangan analitik
- Catat suhu ruangan (optimal 20-25°C)',
                ],
                [
                    'step_no' => 2,
                    'description' => 'Fase Air (Water Phase):
- Panaskan air hingga suhu 70-75°C
- Tambahkan bahan-bahan larut air secara bertahap
- Aduk dengan kecepatan 200-300 rpm
- Pastikan semua bahan larut sempurna
- Pertahankan suhu selama 10 menit',
                ],
                [
                    'step_no' => 3,
                    'description' => 'Fase Minyak (Oil Phase):
- Lelehkan semua bahan fase minyak pada suhu 70-75°C
- Aduk hingga homogen dengan kecepatan rendah (100-150 rpm)
- Pastikan tidak ada gumpalan atau endapan
- Pertahankan suhu sama dengan fase air',
                ],
                [
                    'step_no' => 4,
                    'description' => 'Emulsifikasi:
- Tuangkan fase minyak ke dalam fase air secara perlahan
- Tingkatkan kecepatan pengadukan menjadi 500-800 rpm
- Aduk selama 15-20 menit hingga terbentuk emulsi stabil
- Pantau konsistensi dan homogenitas produk',
                ],
                [
                    'step_no' => 5,
                    'description' => 'Pendinginan dan Finishing:
- Turunkan suhu secara bertahap sambil terus diaduk
- Pada suhu 40-45°C, tambahkan bahan aktif dan pengawet
- Aduk dengan kecepatan rendah (200 rpm) selama 10 menit
- Lanjutkan pendinginan hingga suhu ruang (25-30°C)',
                ],
                [
                    'step_no' => 6,
                    'description' => 'Quality Control dan Packaging:
- Lakukan uji organoleptik (warna, bau, tekstur)
- Ukur pH produk (target: 5.5-6.5)
- Uji stabilitas emulsi
- Jika semua parameter sesuai, lakukan packaging
- Beri label dengan informasi batch dan tanggal produksi',
                ]
            ];

            foreach ($procedures as $procedure) {
                FormulaProcedure::create([
                    'formula_id' => $formula->id,
                    'step_no' => $procedure['step_no'],
                    'description' => $procedure['description'],
                    'logged_at' => now()->subMinutes(rand(1, 60))
                ]);
            }
        }
    }
}