<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        
        $allPermissions = Permission::all();
        
        $adminRole->syncPermissions($allPermissions);
        
        $this->command->info('Admin role created and all permissions assigned!');
        
        $managerRole = Role::firstOrCreate(['name' => 'manager']);
        $managerPermissions = [
            'view dashboard',
            'view all sample requests',
            'monitor sample requests',
            'view delivery monitoring',
            'monitor all deliveries'
        ];
        $managerRole->syncPermissions($managerPermissions);
        
        $marketingRole = Role::firstOrCreate(['name' => 'marketing']);
        $marketingPermissions = [
            'view dashboard',
            'view customers',
            'create customers',
            'edit customers',
            'view brands',
            'create brands',
            'edit brands',
            'view marketing sample requests',
            'create marketing sample requests',
            'edit marketing sample requests',
            'submit marketing sample requests',
            'view sample feedback',
            'update feedback status',
            'view sample acc bpom',
            'create sample acc bpom'
        ];
        $marketingRole->syncPermissions($marketingPermissions);
        
        $rndRole = Role::firstOrCreate(['name' => 'rnd']);
        $rndPermissions = [
            'view dashboard',
            'view rnd sample requests',
            'review sample requests',
            'approve sample requests',
            'reject sample requests',
            'view product categories',
            'create product categories',
            'view formulas',
            'create formulas',
            'edit formulas',
            'create formula from request',
            'view procedures',
            'create procedures',
            'view ingredient master',
            'view ingredient functions',
            'view suppliers'
        ];
        $rndRole->syncPermissions($rndPermissions);
        
        $this->command->info('All roles created with appropriate permissions!');
    }
}