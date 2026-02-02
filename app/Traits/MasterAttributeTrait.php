<?php

namespace App\Traits;

use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;

trait MasterAttributeTrait
{
    /**
     * Get attributes by group code
     * 
     * @param string $groupCode
     * @param bool $onlyActive
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAttributesByGroup($groupCode, $onlyActive = true)
    {
        $group = AttributeGroup::where('code', $groupCode)->first();
        
        if (!$group) {
            return collect();
        }

        $query = Attribute::where('group_id', $group->id);
        
        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get();
    }
}
