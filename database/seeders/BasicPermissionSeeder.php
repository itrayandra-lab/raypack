<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;

class BasicPermissionSeeder extends Seeder
{
    public function run()
    {
        $basicPermissions = [
            [
                'name' => 'view dashboard',
                'tabel' => 'dashboard'
            ],
            [
                'name' => 'view users',
                'tabel' => 'users'
            ],
            [
                'name' => 'create users',
                'tabel' => 'users'
            ],
            [
                'name' => 'edit users',
                'tabel' => 'users'
            ],
            [
                'name' => 'delete users',
                'tabel' => 'users'
            ],
            [
                'name' => 'manage roles',
                'tabel' => 'roles'
            ],
            [
                'name' => 'manage permissions',
                'tabel' => 'permissions'
            ]
        ];

        $this->command->info('Creating basic permissions...');

        $createdPermissions = [];
        foreach ($basicPermissions as $permissionData) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionData['name'],
                'guard_name' => 'web'
            ], [
                'tabel' => $permissionData['tabel']
            ]);

            $createdPermissions[] = $permission;

            if ($permission->wasRecentlyCreated) {
                $this->command->info("Created permission: {$permissionData['name']}");
            } else {
                $this->command->line("Permission already exists: {$permissionData['name']}");
            }
        }

        $adminRole = Role::find(1);
        $itRole = Role::find(2);

        if ($adminRole) {
            $adminRole->syncPermissions($createdPermissions);
            $this->command->info("Assigned all basic permissions to role ID 1: {$adminRole->name}");
        } else {
            $this->command->error("Role with ID 1 not found!");
        }

        if ($itRole) {
            $itRole->syncPermissions($createdPermissions);
            $this->command->info("Assigned all basic permissions to role ID 2: {$itRole->name}");
        } else {
            $this->command->error("Role with ID 2 not found!");
        }

        $usersWithAdminRole = User::whereHas('roles', function($query) {
            $query->whereIn('id', [1, 2]);
        })->get();
        
        foreach ($usersWithAdminRole as $user) {
            $user->syncPermissions($createdPermissions);
            $roleName = $user->getRoleNames()->first() ?? 'No Role';
            $this->command->info("Assigned basic permissions to user: {$user->name} (Role: {$roleName})");
        }

        $this->command->info('Basic permissions seeding completed!');
        $this->command->info('Total permissions created: ' . count($createdPermissions));
        $this->command->info('Permissions assigned to roles with ID 1 and 2');
        $this->command->info('Permissions assigned to users with those roles');
    }
}