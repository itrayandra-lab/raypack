<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    // Role sesuai PRD bagian 3: owner, sales, purchasing, finance.
    public function run(): void
    {
        foreach (['owner', 'sales', 'purchasing', 'finance'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $password = env('SEED_PASSWORD', 'password');
        $accounts = [
            ['Owner', 'owner@raypack.local', 'owner'],
            ['Admin Sales', 'sales@raypack.local', 'sales'],
            ['Purchasing', 'purchasing@raypack.local', 'purchasing'],
            ['Finance', 'finance@raypack.local', 'finance'],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($password),
            ]);
            $user->syncRoles([$role]);
        }
    }
}
