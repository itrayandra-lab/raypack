<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ResourceMachine;

class ResourceMachineSeeder extends Seeder
{
    public function run(): void
    {
        $machines = [
            [
                'machine_name' => 'Mixer High Shear 500L',
                'code_mc' => 'M-HS-01',
                'process_type' => 'Mixing',
                'max_cap_kg' => 500,
                'status' => 'Active',
                'description' => 'Mesin pencampur high shear untuk emulsi',
                'last_maintenance' => '2024-12-01',
                'next_maintenance' => '2025-03-01'
            ],
            [
                'machine_name' => 'Filling Machine Auto',
                'code_mc' => 'F-AU-01',
                'process_type' => 'Filling',
                'max_cap_kg' => 2000,
                'status' => 'Active',
                'description' => 'Mesin pengisian otomatis untuk produk cair',
                'last_maintenance' => '2024-11-15',
                'next_maintenance' => '2025-02-15'
            ],
            [
                'machine_name' => 'Homogenizer 1000L',
                'code_mc' => 'H-HM-01',
                'process_type' => 'Homogenizing',
                'max_cap_kg' => 1000,
                'status' => 'Active',
                'description' => 'Mesin homogenizer untuk tekstur halus',
                'last_maintenance' => '2024-10-20',
                'next_maintenance' => '2025-01-20'
            ],
            [
                'machine_name' => 'Heating Tank 300L',
                'code_mc' => 'H-HT-01',
                'process_type' => 'Heating',
                'max_cap_kg' => 300,
                'status' => 'Active',
                'description' => 'Tangki pemanas dengan kontrol suhu',
                'last_maintenance' => '2024-12-10',
                'next_maintenance' => '2025-03-10'
            ],
            [
                'machine_name' => 'Packaging Line Semi Auto',
                'code_mc' => 'P-SA-01',
                'process_type' => 'Packaging',
                'max_cap_kg' => 1500,
                'status' => 'Maintenance',
                'description' => 'Lini packaging semi otomatis',
                'last_maintenance' => '2024-12-15',
                'next_maintenance' => '2025-01-15'
            ]
        ];

        foreach ($machines as $machine) {
            ResourceMachine::create($machine);
        }
    }
}
