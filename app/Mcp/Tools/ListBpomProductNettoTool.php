<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\BpomProductNetto;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_bpom_product_nettos')]
#[Description('Lists ERP BPOM product nettos (read-only). Requires the view bpom permission. Look up by id; filter by product and uom.')]
#[IsReadOnly]
class ListBpomProductNettoTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'bpom';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->bpom($user);
    }

    protected function baseQuery(): Builder
    {
        return BpomProductNetto::query()
            ->select([
                'id',
                'product_id',
                'netto_value',
                'uom_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'product:id,bpom_id,product_name',
                'uom:id,name,symbol',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
        $this->lookup->equal($query, $request, 'uom_id', 'uom_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'product_id' => $row->product_id,
            'bpom_product_name' => $row->product?->product_name,
            'bpom_code' => $row->product?->bpom?->code,
            'netto_value' => $row->netto_value,
            'formatted_netto' => $row->getFormattedNettoAttribute(),
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'uom' => ['column' => 'uom_id', 'label_table' => 'm_uom', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()
                ->description('Filter by BPOM product ID (from list_bpom_products).'),
            'uom_id' => $schema->integer()
                ->description('Filter by uom ID (from list_uoms).'),
        ];
    }
}
