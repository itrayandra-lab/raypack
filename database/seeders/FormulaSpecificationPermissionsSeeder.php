<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class FormulaSpecificationPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Formula specification permissions
        $permissions = [
            [
                'name' => 'view formula specifications',
                'guard_name' => 'web',
                'tabel' => 'formula_specifications'
            ],
            [
                'name' => 'create formula specifications',
                'guard_name' => 'web',
                'tabel' => 'formula_specifications'
            ],
            [
                'name' => 'edit formula specifications',
                'guard_name' => 'web',
                'tabel' => 'formula_specifications'
            ],
            [
                'name' => 'delete formula specifications',
                'guard_name' => 'web',
                'tabel' => 'formula_specifications'
            ]
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $permission['guard_name']],
                $permission
            );
        }

        $this->command->info('Formula specification permissions created successfully!');
    }
}