<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class HppCostingPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = collect([
            'view hpp calculations',
            'create hpp calculations',
            'edit hpp calculations',
            'delete hpp calculations',
            'approve hpp calculations',
            'manage costing parameters',
            'override hpp prices',
        ])->map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
