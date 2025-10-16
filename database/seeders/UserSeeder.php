<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        $tables = [
            'users',
        ];

        $actions = ['view', 'create', 'edit', 'delete'];

        foreach ($tables as $table) {
            foreach ($actions as $action) {
                $permissionName = "{$action} {$table}";
                Permission::firstOrCreate(
                    ['name' => $permissionName],
                    ['tabel' => $table, 'guard_name' => 'web']
                );
            }
        }

        $extraPermissions = [
            ['name' => 'manage roles', 'tabel' => 'roles'],
            ['name' => 'manage permissions', 'tabel' => 'permissions'],
        ];

        foreach ($extraPermissions as $perm) {
            Permission::firstOrCreate(
                ['name' => $perm['name']],
                ['tabel' => $perm['tabel'], 'guard_name' => 'web']
            );
        }

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $adminRole->syncPermissions(Permission::all());

        $admin = User::firstOrCreate(
            ['email' => 'erp@lunaray.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('123'),
                'is_active' => true,
            ]
        );

        $admin->assignRole('admin');
    }
}
