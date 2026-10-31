<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Warehouse;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_warehouses')]
#[Description('Lists ERP warehouses (read-only). Requires the view warehouses permission. Look up by id, exact wh_name/code_wh, or q prefix; filter by type and status.')]
#[IsReadOnly]
class ListWarehouseTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'warehouses';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->warehouses($user);
    }

    protected function baseQuery(): Builder
    {
        return Warehouse::query()
            ->select([
                'id',
                'wh_name',
                'code_wh',
                'type',
                'location',
                'description',
                'status',
                'created_at',
                'updated_at',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'wh_name';
    }

    protected function codeColumn(): ?string
    {
        return 'code_wh';
    }

    protected function orderByColumn(): string
    {
        return 'wh_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'type', 'type');
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'wh_name' => $row->wh_name,
            'code_wh' => $row->code_wh,
            'type' => $row->type,
            'location' => $row->location,
            'description' => $row->description,
            'status' => $row->status,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
            'status' => ['column' => 'status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->description('Filter by exact warehouse type.'),
            'status' => $schema->string()
                ->description('Filter by exact warehouse status.'),
        ];
    }
}
