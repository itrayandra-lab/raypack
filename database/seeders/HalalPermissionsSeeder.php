<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class HalalPermissionsSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            'view halal',
            'view halal produk',
            'view halal bahan baku',
            'view formula bahan produk',
            'update halal produk',
            'update halal bahan baku',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        foreach (['Super Admin', 'IT Raycorp'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }

        $this->command->info('Halal permissions created and assigned successfully!');
    }
}