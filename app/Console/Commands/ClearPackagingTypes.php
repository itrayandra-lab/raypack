<?php

namespace App\Console\Commands;

use App\Models\PackagingType;
use Illuminate\Console\Command;

class ClearPackagingTypes extends Command
{
    protected $signature = 'packaging:clear';
    protected $description = 'Arsipkan semua data kemasan (soft delete)';

    public function handle()
    {
        $total = PackagingType::count();
        PackagingType::query()->delete();

        $this->info("✅ {$total} kemasan berhasil diarsipkan.");
        $this->line("Data tidak hilang, hanya disembunyikan dari UI.");
        $this->line("Jalankan php artisan packaging:restore untuk memulihkan semua.");
    }
}
