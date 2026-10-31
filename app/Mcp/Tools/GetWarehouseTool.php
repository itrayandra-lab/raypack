<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Warehouse;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_warehouse')]
#[Description('Returns one ERP warehouse by ID (read-only). Requires the view warehouses permission.')]
#[IsReadOnly]
class GetWarehouseTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'warehouse';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->warehouses($user);
    }

    protected function idParameter(): string
    {
        return 'warehouse_id';
    }

    protected function requestQuery(): Builder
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
}
