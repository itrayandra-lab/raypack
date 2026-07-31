<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $typeMap = [];
        $types = DB::table('m_attribute')
            ->whereIn('code', ['SPLY_RAW_MATERIAL', 'SPLY_PACKAGING', 'SPLY_RAW_MAT_PKG'])
            ->pluck('id', 'code');

        $suppliers = [
            [
                'prefix' => 'PT',
                'supplier_name' => 'Kimia Farma Trading',
                'supplier_code' => 'SUP-001',
                'supplier_type_id' => $types['SPLY_RAW_MATERIAL'] ?? null,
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
                'supplier_type_id' => $types['SPLY_RAW_MAT_PKG'] ?? null,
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
                'supplier_type_id' => $types['SPLY_RAW_MATERIAL'] ?? null,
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
                'supplier_type_id' => $types['SPLY_PACKAGING'] ?? null,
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
