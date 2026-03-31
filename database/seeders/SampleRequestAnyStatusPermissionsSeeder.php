<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SampleRequestAnyStatusPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'edit marketing sample requests any status',
            'delete marketing sample requests any status',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        foreach (['Super Admin', 'IT Raycorp'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }

        $this->command->info('Sample Request any-status permissions created.');
    }
}
