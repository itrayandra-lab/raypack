<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class FormulationVerificationPermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            'view formulation verification',
            'update formulation verification',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $superAdmin->givePermissionTo($permissions);
        }

        $rnd = Role::where('name', 'RND')->first();
        if ($rnd) {
            $rnd->givePermissionTo($permissions);
        }
    }
}
