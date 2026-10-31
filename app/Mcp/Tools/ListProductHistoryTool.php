<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProductHistory;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_product_histories')]
#[Description('Lists ERP product histories (read-only). Requires the view products permission. Look up by id; filter by product, type, and status. Attachments are replaced with has_attachments flag.')]
#[IsReadOnly]
class ListProductHistoryTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'products';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->products($user);
    }

    protected function baseQuery(): Builder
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
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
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
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'type' => $schema->string()
                ->description('Filter by exact history type.'),
            'status' => $schema->string()
                ->description('Filter by exact history status.'),
        ];
    }
}
