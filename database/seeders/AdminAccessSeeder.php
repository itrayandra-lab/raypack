<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;

class AdminAccessSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            'view dashboard',
            'view users',
            'create users', 
            'edit users',
            'delete users',
            'manage roles',
            'manage permissions'
        ];

        $this->command->info('Creating admin access permissions...');

        $createdPermissions = [];
        foreach ($permissions as $permissionName) {
            try {
                $permission = Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web'
                ]);

                $createdPermissions[] = $permission;
                
                if ($permission->wasRecentlyCreated) {
                    $this->command->info("✓ Created: {$permissionName}");
                } else {
                    $this->command->line("- Exists: {$permissionName}");
                }
            } catch (\Exception $e) {
                $this->command->error("✗ Failed to create {$permissionName}: " . $e->getMessage());
            }
        }

        $this->command->info('Assigning permissions to roles...');

        try {
            $adminRole = Role::where('name', 'admin')->first();
            if ($adminRole) {
                $adminRole->syncPermissions($createdPermissions);
                $this->command->info("✓ Admin role: All permissions assigned");
            } else {
                $this->command->warn("! Admin role not found");
            }

            $itRole = Role::where('name', 'IT Raycorp')->first(); 
            if ($itRole) {
                $itRole->syncPermissions($createdPermissions);
                $this->command->info("✓ IT Raycorp role: All permissions assigned");
            } else {
                $this->command->warn("! IT Raycorp role not found");
            }
        } catch (\Exception $e) {
            $this->command->error("✗ Error assigning permissions to roles: " . $e->getMessage());
        }

        $this->command->info('Assigning permissions to users with admin or IT roles...');

        try {
            $users = User::whereHas('roles', function($query) {
                $query->whereIn('name', ['admin', 'IT Raycorp']);
            })->get();

            foreach ($users as $user) {
                try {
                    $user->syncPermissions($createdPermissions);
                    $roleName = $user->getRoleNames()->first() ?? 'No Role';
                    $this->command->info("✓ User: {$user->name} ({$roleName})");
                } catch (\Exception $e) {
                    $this->command->error("✗ Failed to assign permissions to user {$user->name}: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            $this->command->error("✗ Error processing users: " . $e->getMessage());
        }

        $this->command->info('');
        $this->command->info('=== SUMMARY ===');
        $this->command->info("Permissions processed: " . count($createdPermissions));
        $this->command->info('Admin access seeding completed!');
        
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->command->info('Permission cache cleared.');
    }
}