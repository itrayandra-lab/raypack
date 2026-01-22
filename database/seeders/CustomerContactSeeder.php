<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CustomerContact;

class CustomerContactSeeder extends Seeder
{
    public function run(): void
    {
        $contacts = [
            [
                'customer_id' => 1,
                'salutation' => 'Bpk',
                'pic_name' => 'Ahmad Wijaya',
                'position' => 'Marketing Manager',
                'phone' => '081234567890'
            ],
            [
                'customer_id' => 1,
                'salutation' => 'Ibu',
                'pic_name' => 'Sari Dewi',
                'position' => 'Purchasing',
                'phone' => '081234567891'
            ],
            [
                'customer_id' => 2,
                'salutation' => 'Bpk',
                'pic_name' => 'Budi Santoso',
                'position' => 'Owner',
                'phone' => '081234567892'
            ],
            [
                'customer_id' => 3,
                'salutation' => 'Ibu',
                'pic_name' => 'Maya Sari',
                'position' => 'Brand Manager',
                'phone' => '081234567893'
            ]
        ];

        foreach ($contacts as $contact) {
            CustomerContact::create($contact);
        }
    }
}