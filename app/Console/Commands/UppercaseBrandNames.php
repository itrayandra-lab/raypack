<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Brand;

class UppercaseBrandNames extends Command
{
    protected $signature = 'brands:uppercase-names {--force : Jalankan tanpa konfirmasi}';
    protected $description = 'Ubah semua brand_name di tabel m_brand menjadi UPPERCASE';

    public function handle()
    {
        if (!$this->option('force') && !$this->confirm('Yakin ingin mengubah semua brand_name menjadi UPPERCASE?')) {
            $this->info('Dibatalkan.');
            return;
        }

        $updated = 0;
        Brand::chunkById(500, function ($brands) use (&$updated) {
            foreach ($brands as $brand) {
                $upper = strtoupper($brand->brand_name);
                if ($brand->brand_name !== $upper) {
                    $brand->brand_name = $upper;
                    $brand->saveQuietly();
                    $updated++;
                }
            }
        });

        $this->info("Selesai. {$updated} brand diupdate.");
    }
}
