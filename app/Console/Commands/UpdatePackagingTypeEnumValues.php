<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdatePackagingTypeEnumValues extends Command
{
    protected $signature = 'packaging:update-enum';
    protected $description = 'Update Primary → Primary Master, Secondary → Secondary Master';

    public function handle(): int
    {
        $updated = 0;

        $count = DB::table('m_packaging_type')->where('type', 'Primary')->update(['type' => 'Primary Master']);
        $updated += $count;
        $this->info("Primary → Primary Master: {$count} rows");

        $count = DB::table('m_packaging_type')->where('type', 'Secondary')->update(['type' => 'Secondary Master']);
        $updated += $count;
        $this->info("Secondary → Secondary Master: {$count} rows");

        $this->info("Total: {$updated} rows updated.");

        return Command::SUCCESS;
    }
}
