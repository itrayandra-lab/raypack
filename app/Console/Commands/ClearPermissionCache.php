<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\PermissionRegistrar;

class ClearPermissionCache extends Command
{
    protected $signature = 'permission:cache-clear';
    protected $description = 'Clear the permission cache';

    public function handle()
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        
        $this->info('Permission cache cleared successfully!');
        
        return 0;
    }
}