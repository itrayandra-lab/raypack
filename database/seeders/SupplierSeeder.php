<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Supplier;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'prefix' => 'PT',
                'supplier_name' => 'Kimia Farma Trading',
                'supplier_code' => 'SUP-001',
                'supplier_type' => 'Bahan baku',
                'address' => 'Jl. Veteran No. 9, Jakarta Pusat',
                'phone' => '021-3847823',
                'email' => 'trading@kimiafarma.co.id',
                'contact_person' => 'Budi Santoso',
                'status' => 'Active'
            ],
            [
                'prefix' => 'CV',
                'supplier_name' => 'Bahan Kimia Sejahtera',
                'supplier_code' => 'SUP-002',
                'supplier_type' => 'Kemasan & Bahan baku',
                'address' => 'Jl. Industri Raya No. 45, Bekasi',
                'phone' => '021-8834567',
                'email' => 'info@bahankimia.co.id',
                'contact_person' => 'Sari Dewi',
                'status' => 'Active'
            ],
            [
                'prefix' => 'PT',
                'supplier_name' => 'Global Chemical Indonesia',
                'supplier_code' => 'SUP-003',
                'supplier_type' => 'Bahan baku',
                'address' => 'Jl. Raya Serpong No. 123, Tangerang',
                'phone' => '021-5372891',
                'email' => 'sales@globalchem.co.id',
                'contact_person' => 'Ahmad Rahman',
                'status' => 'Active'
            ],
            [
                'prefix' => 'UD',
                'supplier_name' => 'Makmur Chemical',
                'supplier_code' => 'SUP-004',
                'supplier_type' => 'Kemasan',
                'address' => 'Jl. Gatot Subroto No. 67, Surabaya',
                'phone' => '031-5647382',
                'email' => 'order@makmurchem.com',
                'contact_person' => 'Maya Sari',
                'status' => 'Active'
            ]
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
