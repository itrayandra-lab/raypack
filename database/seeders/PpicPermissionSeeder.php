<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PpicPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Define permissions and the roles they should be assigned to
        $permissionRoles = [
            'ppic.material-check.view'            => ['PPIC', 'Admin'],
            'ppic.material-check.create'           => ['PPIC'],
            'ppic.material-check.booking'          => ['PPIC'],
            'ppic.material-check.cancel-booking'    => ['PPIC', 'Admin'],
            'ppic.material-check.view-all'         => ['Admin'],
            'ppic.material-check.update-status-po' => ['PPIC', 'Admin'],
            'ppic.packaging-check.view'            => ['PPIC', 'Admin'],
            'ppic.packaging-check.create'           => ['PPIC'],
            'ppic.packaging-check.manage'           => ['PPIC'],
            'ppic.packaging-check.cancel-booking'   => ['PPIC', 'Admin'],
            'ppic.packaging-check.view-all'         => ['Admin'],
        ];

        // Create permissions
        foreach (array_keys($permissionRoles) as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        // Clear cached permissions so role assignments take effect
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Assign permissions to roles
        foreach ($permissionRoles as $permissionName => $roleNames) {
            foreach ($roleNames as $roleName) {
                $role = Role::where('name', $roleName)->first();
                if ($role) {
                    $role->givePermissionTo($permissionName);
                } else {
                    $this->command->warn("Role '{$roleName}' not found — skipping permission '{$permissionName}'.");
                }
            }
        }

        $this->command->info('PPIC Material Requirement Check permissions created and assigned successfully!');
    }
}
