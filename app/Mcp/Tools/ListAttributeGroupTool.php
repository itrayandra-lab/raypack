<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\MasterData\AttributeGroup;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_attribute_groups')]
#[Description('Lists ERP attribute groups (read-only). Requires the view attributes permission. Look up by id, exact name/code, or q prefix.')]
#[IsReadOnly]
class ListAttributeGroupTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'attributes';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->attributes($user);
    }

    protected function baseQuery(): Builder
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

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'code';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        //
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

    protected function aggregateGroups(): array
    {
        return [];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [];
    }
}
