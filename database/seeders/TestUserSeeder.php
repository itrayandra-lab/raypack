<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Company;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    public function run()
    {
        $company = Company::first();
        $divisions = Division::all();
        
        if (!$company || $divisions->isEmpty()) {
            $this->command->warn('Pastikan data Company dan Division sudah ada.');
            return;
        }

        // User Marketing
        $marketingDiv = $divisions->where('code', 'MKT')->first();
        if ($marketingDiv) {
            $marketingEmployee = Employee::create([
                'salutation' => 'Mr.',
                'employee_id' => 'EMP-MKT-001',
                'name' => 'John Marketing',
                'division_id' => $marketingDiv->id,
                'company_id' => $company->id,
                'phone' => '081234567890',
                'email' => 'marketing@test.com',
                'join_date' => '2026-01-01',
                'status' => 'active'
            ]);

            $marketingUser = User::create([
                'name' => 'John Marketing',
                'email' => 'marketing@test.com',
                'password' => Hash::make('password'),
                'is_active' => true,
                'employee_id' => $marketingEmployee->id
            ]);
            $marketingUser->assignRole('user');
        }

        // User RND
        $rndDiv = $divisions->where('code', 'RND')->first();
        if ($rndDiv) {
            $rndEmployee = Employee::create([
                'salutation' => 'Ms.',
                'employee_id' => 'EMP-RND-001',
                'name' => 'Jane Research',
                'division_id' => $rndDiv->id,
                'company_id' => $company->id,
                'phone' => '081234567891',
                'email' => 'rnd@test.com',
                'join_date' => '2026-01-01',
                'status' => 'active'
            ]);

            $rndUser = User::create([
                'name' => 'Jane Research',
                'email' => 'rnd@test.com',
                'password' => Hash::make('password'),
                'is_active' => true,
                'employee_id' => $rndEmployee->id
            ]);
            $rndUser->assignRole('user');
        }

        // User PRODEV (tidak boleh akses)
        $prodevDiv = $divisions->where('code', 'PRODEV')->first();
        if ($prodevDiv) {
            $prodevEmployee = Employee::create([
                'salutation' => 'Mr.',
                'employee_id' => 'EMP-PRODEV-001',
                'name' => 'Bob Product Dev',
                'division_id' => $prodevDiv->id,
                'company_id' => $company->id,
                'phone' => '081234567892',
                'email' => 'prodev@test.com',
                'join_date' => '2026-01-01',
                'status' => 'active'
            ]);

            $prodevUser = User::create([
                'name' => 'Bob Product Dev',
                'email' => 'prodev@test.com',
                'password' => Hash::make('password'),
                'is_active' => true,
                'employee_id' => $prodevEmployee->id
            ]);
            $prodevUser->assignRole('user');
        }

        $this->command->info('Test users berhasil dibuat:');
        $this->command->info('- marketing@test.com (password: password) - Divisi Marketing');
        $this->command->info('- rnd@test.com (password: password) - Divisi RND');
        $this->command->info('- prodev@test.com (password: password) - Divisi PRODEV (tidak bisa akses)');
    }
}