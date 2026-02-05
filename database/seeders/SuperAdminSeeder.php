<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create or get the role 'super admin'
        $role = Role::firstOrCreate(['name' => 'super admin', 'guard_name' => 'web']);

        // 2. Assign all existing permissions to this role
        // Note: Assumes permissions have been seeded by other seeders (e.g., AdminAccessSeeder)
        $role->syncPermissions(Permission::all());

        // 3. Create or update the Super Admin user
        $user = User::updateOrCreate(
            ['email' => 'it@beautylatory.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('R4y4ndr4'),
                'is_active' => true,
            ]
        );

        // 4. Assign the role to the user
        $user->assignRole($role);

        $this->command->info('Super Admin user created successfully: it@beautylatory.com');
    }
}
