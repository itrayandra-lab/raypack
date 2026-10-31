<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PackagingMaster;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_packaging_masters')]
#[Description('Lists ERP packaging masters (read-only). Requires the view packaging types permission. Look up by id, exact name, or q prefix.')]
#[IsReadOnly]
class ListPackagingMasterTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'packaging_types';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->packagingTypes($user);
    }

    protected function baseQuery(): Builder
    {
        return PackagingMaster::query()
            ->select([
                'id',
                'name',
                'created_at',
                'updated_at',
            ])
            ->withCount('packagingTypes');
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return null;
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
            'name' => $row->name,
            'packaging_types_count' => (int) ($row->packaging_types_count ?? 0),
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
