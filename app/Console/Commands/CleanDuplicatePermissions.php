<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class CleanDuplicatePermissions extends Command
{
    protected $signature = 'permission:clean-duplicates';
    protected $description = 'Clean duplicate permissions and keep only the first one';

    public function handle()
    {
        $this->info('🧹 Cleaning duplicate permissions...');
        
        // Find duplicates
        $duplicates = DB::table('permissions')
            ->select('name', 'guard_name', DB::raw('COUNT(*) as count'), DB::raw('MIN(id) as keep_id'))
            ->groupBy('name', 'guard_name')
            ->having('count', '>', 1)
            ->get();

        if ($duplicates->isEmpty()) {
            $this->info('✅ No duplicate permissions found!');
            return 0;
        }

        $this->info("Found {$duplicates->count()} duplicate permission groups:");

        $totalDeleted = 0;
        
        foreach ($duplicates as $duplicate) {
            $this->line("- {$duplicate->name} ({$duplicate->guard_name}): {$duplicate->count} copies");
            
            // Delete all except the first one (with minimum ID)
            $deleted = DB::table('permissions')
                ->where('name', $duplicate->name)
                ->where('guard_name', $duplicate->guard_name)
                ->where('id', '>', $duplicate->keep_id)
                ->delete();
                
            $totalDeleted += $deleted;
        }

        $this->info("🗑️  Deleted {$totalDeleted} duplicate permissions");
        
        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->info('🔄 Permission cache cleared');
        
        $this->info('✅ Cleanup completed!');
        
        return 0;
    }
}