<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\MasterData\AttributeGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_attribute_group')]
#[Description('Returns one ERP attribute group by ID (read-only). Requires the view attributes permission. Includes attributes count.')]
#[IsReadOnly]
class GetAttributeGroupTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'attribute_group';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->attributes($user);
    }

    protected function idParameter(): string
    {
        return 'attribute_group_id';
    }

    protected function requestQuery(): Builder
    {
        return AttributeGroup::query()
            ->select([
                'id',
                'code',
                'name',
                'description',
                'created_at',
                'updated_at',
            ])
            ->withCount('attributes');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'code' => $row->code,
            'name' => $row->name,
            'description' => $row->description,
            'attributes_count' => (int) ($row->attributes_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
