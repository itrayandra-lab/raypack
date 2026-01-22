<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\File;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        $permissionsFile = base_path('permissions_reference.json');
        
        if (!File::exists($permissionsFile)) {
            $this->command->error('permissions_reference.json file not found!');
            return;
        }

        $permissionsData = json_decode(File::get($permissionsFile), true);
        
        if (!isset($permissionsData['permissions'])) {
            $this->command->error('Invalid permissions structure in JSON file!');
            return;
        }

        $this->command->info('Creating permissions from permissions_reference.json...');

        foreach ($permissionsData['permissions'] as $group) {
            if (isset($group['permissions'])) {
                foreach ($group['permissions'] as $permissionData) {
                    $permission = Permission::firstOrCreate([
                        'name' => $permissionData['name'],
                        'guard_name' => 'web'
                    ], [
                        'tabel' => $permissionData['tabel'] ?? null
                    ]);

                    if ($permission->wasRecentlyCreated) {
                        $this->command->info("Created permission: {$permissionData['name']}");
                    } else {
                        $this->command->line("Permission already exists: {$permissionData['name']}");
                    }
                }
            }
        }

        $this->command->info('Permissions seeding completed!');
    }
}