<?php

namespace Database\Seeders;

use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use Illuminate\Database\Seeder;

class PurchaseOrderStatusSeeder extends Seeder
{
    public function run()
    {
        // 1. Status Order (STS_ORDER) - Main 5 Statuses
        $groupOrder = AttributeGroup::firstOrCreate(
        ['code' => 'STS_ORDER'],
        ['name' => 'Status Order']
        );

        $statusesOrder = [
            ['code' => 'DRAFT_SO', 'name' => 'Draft'],
            ['code' => 'CONFIRM_SO', 'name' => 'Konfirmasi'],
            ['code' => 'PROCESS_SO', 'name' => 'Proses'],
            ['code' => 'DONE_SO', 'name' => 'Selesai'],
            ['code' => 'CANCELLED_SO', 'name' => 'Cancel'],
        ];

        foreach ($statusesOrder as $status) {
            Attribute::updateOrCreate(
            ['code' => $status['code'], 'group_id' => $groupOrder->id],
            ['name' => $status['name'], 'is_active' => true]
            );
        }

        // 2. Status Request (STS_REQUEST)
        $groupRequest = AttributeGroup::firstOrCreate(
        ['code' => 'STS_REQUEST'],
        ['name' => 'Status Request']
        );

        $statusesRequest = [
            ['code' => 'REQ_PENDING', 'name' => 'Pending'],
            ['code' => 'REQ_APPROVED', 'name' => 'Disetujui'],
            ['code' => 'REQ_REJECTED', 'name' => 'Ditolak'],
            ['code' => 'REQ_COMPLETED', 'name' => 'Selesai'],
        ];

        foreach ($statusesRequest as $status) {
            Attribute::updateOrCreate(
            ['code' => $status['code'], 'group_id' => $groupRequest->id],
            ['name' => $status['name'], 'is_active' => true]
            );
        }

        // 3. Type Request (TYP_REQUEST)
        $groupTypeRequest = AttributeGroup::firstOrCreate(
        ['code' => 'TYP_REQUEST'],
        ['name' => 'Tipe Request']
        );

        $typesRequest = [
            ['code' => 'REQ_TYPE_EDIT', 'name' => 'Edit'],
            ['code' => 'REQ_TYPE_CANCEL', 'name' => 'Cancel'],
        ];

        foreach ($typesRequest as $type) {
            Attribute::updateOrCreate(
            ['code' => $type['code'], 'group_id' => $groupTypeRequest->id],
            ['name' => $type['name'], 'is_active' => true]
            );
        }
    }
}
