<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class FormulaStatusPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Formula status-based permissions
        $permissions = [
            // View permissions by status
            [
                'name' => 'view formulas all status',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            [
                'name' => 'view formulas draft',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            [
                'name' => 'view formulas checking',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            [
                'name' => 'view formulas release',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            
            // Edit permissions by status
            [
                'name' => 'edit formulas draft',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            [
                'name' => 'edit formulas checking',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            
            // Status change permissions
            [
                'name' => 'change status draft to checking',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            [
                'name' => 'change status checking to release',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ],
            
            // Delete permissions by status
            [
                'name' => 'delete formulas draft',
                'guard_name' => 'web',
                'tabel' => 'formulas'
            ]
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $permission['guard_name']],
                $permission
            );
        }

        $this->command->info('Formula status-based permissions created successfully!');
    }
}