<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\MasterData\Attribute;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_attribute')]
#[Description('Returns one ERP attribute by ID (read-only). Requires the view attributes permission. Includes attribute group info.')]
#[IsReadOnly]
class GetAttributeTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'attribute';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->attributes($user);
    }

    protected function idParameter(): string
    {
        return 'attribute_id';
    }

    protected function requestQuery(): Builder
    {
        return Attribute::query()
            ->select([
                'id',
                'group_id',
                'code',
                'name',
                'description',
                'data_type',
                'is_active',
                'created_at',
                'updated_at',
            ])
            ->with(['group:id,id,code,name']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'group_id' => $row->group_id,
            'group_code' => $row->group?->code,
            'group_name' => $row->group?->name,
            'code' => $row->code,
            'name' => $row->name,
            'description' => $row->description,
            'data_type' => $row->data_type,
            'is_active' => (bool) $row->is_active,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
