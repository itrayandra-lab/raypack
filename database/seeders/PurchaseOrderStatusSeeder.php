<?php

namespace Database\Seeders;

use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use Illuminate\Database\Seeder;

class PurchaseOrderStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // STS_ORDER group for PO Lifecycle
        $poGroup = AttributeGroup::updateOrCreate(
        ['code' => 'STS_ORDER'],
        ['name' => 'Status Order', 'description' => 'Status lifecycle Purchase Order']
        );

        $poStatuses = [
            ['code' => 'DRAFT_SO', 'name' => 'Draft'],
            ['code' => 'KONFIRMASI_SO', 'name' => 'Konfirmasi'],
            ['code' => 'PROSES_SO', 'name' => 'Proses'],
            ['code' => 'SELESAI_SO', 'name' => 'Selesai'],
            ['code' => 'BATAL_SO', 'name' => 'Dibatalkan'],
        ];

        foreach ($poStatuses as $status) {
            Attribute::updateOrCreate(
            ['group_id' => $poGroup->id, 'code' => $status['code']],
            ['name' => $status['name'], 'is_active' => true]
            );
        }

        // STS_REQUEST group for Approval Flow
        $reqGroup = AttributeGroup::updateOrCreate(
        ['code' => 'STS_REQUEST'],
        ['name' => 'Status Request', 'description' => 'Status approval for Edit/Cancel requests']
        );

        $reqStatuses = [
            ['code' => 'REQ_PENDING', 'name' => 'Pending'],
            ['code' => 'APPROVED_SR', 'name' => 'Diterima'],
            ['code' => 'REJECTED_SR', 'name' => 'Ditolak'],
        ];

        foreach ($reqStatuses as $status) {
            Attribute::updateOrCreate(
            ['group_id' => $reqGroup->id, 'code' => $status['code']],
            ['name' => $status['name'], 'is_active' => true]
            );
        }
    }
}
