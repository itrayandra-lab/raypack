<?php

namespace Database\Seeders;

use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SuratJalanSeeder extends Seeder
{
    public function run(): void
    {
        // Kategori Surat Jalan mengikuti Sales Category (SLS_CATEGORY):
        // FG (Finish Good), BB (Bahan Baku), KMS (Kemasan) sudah ada.
        // Tambahkan BRG (Barang) bila belum ada.
        $group = AttributeGroup::where('code', 'SLS_CATEGORY')->first();

        if ($group) {
            Attribute::firstOrCreate(
                ['code' => 'BRG', 'group_id' => $group->id],
                ['name' => 'Barang', 'is_active' => true]
            );
        }

        $permissions = [
            'view surat jalan',
            'create surat jalan',
            'edit surat jalan',
            'delete surat jalan',
            'print surat jalan',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        foreach (['Super Admin', 'IT Raycorp'] as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->givePermissionTo($permissions);
        }

        $this->command->info('Surat Jalan category (BRG) & permissions created successfully!');
    }
}
