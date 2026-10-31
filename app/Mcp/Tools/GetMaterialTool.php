<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Material;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_material')]
#[Description('Returns one ERP material by ID (read-only). Requires the view materials permission.')]
#[IsReadOnly]
class GetMaterialTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'material';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->materials($user);
    }

    protected function idParameter(): string
    {
        return 'material_id';
    }

    protected function requestQuery(): Builder
    {
        return Material::query()
            ->select([
                'id',
                'name',
                'description',
                'created_at',
                'updated_at',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name,
            'description' => $row->description,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
