<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class HalalPermissionsSeeder extends Seeder
{
    public function run()
    {
        $permission = 'view halal';

        Permission::firstOrCreate(['name' => $permission]);

        foreach (['Super Admin', 'IT Raycorp'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permission);
            }
        }

        $this->command->info('Halal permissions created and assigned successfully!');
    }
}