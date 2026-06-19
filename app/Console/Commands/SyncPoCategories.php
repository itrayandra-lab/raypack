<?php

namespace App\Console\Commands;

use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use Illuminate\Console\Command;

class SyncPoCategories extends Command
{
    protected $signature = 'po:sync-categories';
    protected $description = 'Sync PO category attributes: add missing categories, deactivate old ones';

    public function handle()
    {
        $group = AttributeGroup::where('code', 'SLS_CATEGORY')->first();
        if (!$group) {
            $this->error('Group SLS_CATEGORY not found!');
            return 1;
        }

        $groupId = $group->id;

        // Deactivate LEGAL, BULK, PACK
        $deactivate = ['LEGAL', 'BULK', 'PACK'];
        foreach ($deactivate as $code) {
            $attr = Attribute::where('group_id', $groupId)->where('code', $code)->first();
            if ($attr && $attr->is_active) {
                $attr->update(['is_active' => 0]);
                $this->info("Deactivated: {$code} - {$attr->name}");
            } elseif ($attr) {
                $this->line("Already inactive: {$code} - {$attr->name}");
            } else {
                $this->warn("Not found: {$code}");
            }
        }

        // Add missing categories
        $newCategories = [
            ['code' => 'ADMIN', 'name' => 'Administration'],
            ['code' => 'HKI',   'name' => 'HKI'],
            ['code' => 'UJI',   'name' => 'Pengujian'],
            ['code' => 'HALAL', 'name' => 'Halal'],
            ['code' => 'REG',   'name' => 'Registrasi'],
        ];

        foreach ($newCategories as $cat) {
            $exists = Attribute::where('group_id', $groupId)->where('code', $cat['code'])->first();
            if ($exists) {
                if (!$exists->is_active) {
                    $exists->update(['is_active' => 1]);
                    $this->info("Reactivated: {$cat['code']} - {$cat['name']}");
                } else {
                    $this->line("Already exists: {$cat['code']} - {$cat['name']}");
                }
            } else {
                Attribute::create([
                    'group_id'  => $groupId,
                    'code'      => $cat['code'],
                    'name'      => $cat['name'],
                    'data_type' => 'text',
                    'is_active' => 1,
                ]);
                $this->info("Created: {$cat['code']} - {$cat['name']}");
            }
        }

        $this->info('Done!');
        return 0;
    }
}
