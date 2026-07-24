<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AssignExpiredProductPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('name', 'RND')->first();
        if ($role) {
            $permissions = Permission::whereIn('name', [
                'view rnd expired products',
                'edit rnd expired products',
            ])->get();
            $role->givePermissionTo($permissions);
            $this->command->info('Expired Product permissions assigned to RND role.');
        } else {
            $this->command->warn('RND role not found. Permissions exist but not assigned to any role.');
        }
    }
}
