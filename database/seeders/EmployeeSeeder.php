<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Division;
use App\Models\Company;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();
        $divisions = Division::all();

        $employees = [
            [
                'salutation' => 'Bpk.',
                'employee_id' => 'EMP001',
                'name' => 'Ahmad Suryanto',
                'division_id' => $divisions->where('code_div', 'MKT')->first()->id,
                'company_id' => $company->id,
                'phone' => '081234567890',
                'email' => 'ahmad.suryanto@company.com',
                'join_date' => '2023-01-15',
                'status' => 'Active'
            ],
            [
                'salutation' => 'Ibu',
                'employee_id' => 'EMP002',
                'name' => 'Siti Nurhaliza',
                'division_id' => $divisions->where('code_div', 'RND')->first()->id,
                'company_id' => $company->id,
                'phone' => '081234567891',
                'email' => 'siti.nurhaliza@company.com',
                'join_date' => '2023-02-20',
                'status' => 'Active'
            ],
            [
                'salutation' => 'Mas',
                'employee_id' => 'EMP003',
                'name' => 'Budi Santoso',
                'division_id' => $divisions->where('code_div', 'PRODEV')->first()->id,
                'company_id' => $company->id,
                'phone' => '081234567892',
                'email' => 'budi.santoso@company.com',
                'join_date' => '2023-03-10',
                'status' => 'Active'
            ]
        ];

        foreach ($employees as $employee) {
            Employee::create($employee);
        }
    }
}
