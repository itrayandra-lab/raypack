<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class InvoicePermissionsSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            'view invoices',
            'create invoices',
            'edit invoices',
            'delete invoices',
            'generate final invoice',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Finance role dapat semua
        $finance = Role::where('name', 'Finance')->first();
        if ($finance) {
            $finance->givePermissionTo($permissions);
        }

        // Super Admin & IT Raycorp dapat semua
        foreach (['Super Admin', 'IT Raycorp'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }

        $this->command->info('Invoice permissions created and assigned successfully!');
    }
}
