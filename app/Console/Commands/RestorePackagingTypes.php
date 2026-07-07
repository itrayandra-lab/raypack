<?php

namespace App\Console\Commands;

use App\Models\PackagingType;
use Illuminate\Console\Command;

class RestorePackagingTypes extends Command
{
    protected $signature = 'packaging:restore';
    protected $description = 'Pulihkan semua data kemasan yang diarsipkan';

    public function handle()
    {
        $total = PackagingType::onlyTrashed()->count();
        PackagingType::onlyTrashed()->restore();

        $this->info("✅ {$total} kemasan berhasil dipulihkan.");
    }
}
