<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProductHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product_history')]
#[Description('Returns one ERP product history by ID (read-only). Requires the view products permission. Includes product and changer info. Attachments are replaced with has_attachments flag.')]
#[IsReadOnly]
class GetProductHistoryTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'product_history';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->products($user);
    }

    protected function idParameter(): string
    {
        return 'product_history_id';
    }

    protected function requestQuery(): Builder
    {
        return ProductHistory::query()
            ->select([
                'id',
                'product_id',
                'type',
                'formulation_id',
                'no_bpom',
                'no_halal',
                'no_kemenkes',
                'status',
                'pendaftar_bpom',
                'name',
                'changed_by',
                'notes',
                'start_date',
                'end_date',
                'attachments',
                'created_at',
                'updated_at',
            ])
            ->with(['product:id,name,sku_code', 'changedBy:id,name']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'product_sku_code' => $row->product?->sku_code,
            'type' => $row->type,
            'formulation_id' => $row->formulation_id,
            'no_bpom' => $row->no_bpom,
            'no_halal' => $row->no_halal,
            'no_kemenkes' => $row->no_kemenkes,
            'status' => $row->status,
            'pendaftar_bpom' => $row->pendaftar_bpom,
            'name' => $row->name,
            'changed_by' => $row->changed_by,
            'changed_by_name' => $row->changedBy?->name,
            'notes' => $row->notes,
            'start_date' => $row->start_date?->format('Y-m-d'),
            'end_date' => $row->end_date?->format('Y-m-d'),
            'has_attachments' => $row->attachments !== null,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
