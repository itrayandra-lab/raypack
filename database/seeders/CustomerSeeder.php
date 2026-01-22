<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'nama_customer' => 'PT Kecantikan Nusantara',
                'code_cust' => 'CUST-001',
                'address' => 'Jl. Sudirman No. 123, Jakarta Pusat',
                'sales_pic_id' => 1
            ],
            [
                'nama_customer' => 'CV Kosmetik Sejahtera',
                'code_cust' => 'CUST-002',
                'address' => 'Jl. Gatot Subroto No. 456, Jakarta Selatan',
                'sales_pic_id' => 1
            ],
            [
                'nama_customer' => 'PT Beauty Indonesia',
                'code_cust' => 'CUST-003',
                'address' => 'Jl. Thamrin No. 789, Jakarta Pusat',
                'sales_pic_id' => 1
            ]
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}