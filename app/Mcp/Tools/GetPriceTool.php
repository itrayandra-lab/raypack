<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Price;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_price')]
#[Description('Returns one ERP price by ID (read-only). Requires the view raw prices permission. Includes creator and updater info.')]
#[IsReadOnly]
class GetPriceTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'price';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->rawPrices($user);
    }

    protected function idParameter(): string
    {
        return 'price_id';
    }

    protected function requestQuery(): Builder
    {
        return Price::query()
            ->select([
                'id',
                'context_type',
                'context_id',
                'start_qty',
                'end_qty',
                'price',
                'status',
                'parent_id',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with(['createdBy:id,name', 'updatedBy:id,name']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'context_type' => $row->context_type,
            'context_id' => $row->context_id,
            'start_qty' => $row->start_qty,
            'end_qty' => $row->end_qty,
            'price' => $row->price,
            'status' => $row->status,
            'parent_id' => $row->parent_id,
            'created_by' => $row->created_by,
            'created_by_name' => $row->createdBy?->name,
            'updated_by' => $row->updated_by,
            'updated_by_name' => $row->updatedBy?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
