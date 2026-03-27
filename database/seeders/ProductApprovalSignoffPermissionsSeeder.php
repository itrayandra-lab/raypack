<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ProductApprovalSignoffPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Create permissions for product approval signoff
        $permissions = [
            'view product approvals',
            'create product approvals', 
            'edit product approvals',
            'delete product approvals',
            'sign rnd approval',
            'sign marketing approval',
            'sign customer approval',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Assign permissions to roles
        $rndRole = Role::where('name', 'RnD')->first();
        if ($rndRole) {
            $rndRole->givePermissionTo([
                'view product approvals',
                'create product approvals',
                'edit product approvals',
                'sign rnd approval'
            ]);
        }

        $marketingRole = Role::where('name', 'MARKETING')->first();
        if ($marketingRole) {
            $marketingRole->givePermissionTo([
                'view product approvals',
                'create product approvals', 
                'edit product approvals',
                'sign marketing approval'
            ]);
        }

        // Create customer role if not exists
        $customerRole = Role::firstOrCreate(['name' => 'Customer']);
        $customerRole->givePermissionTo([
            'view product approvals',
            'sign customer approval'
        ]);

        $this->command->info('Product Approval Signoff permissions created and assigned successfully!');
    }
}