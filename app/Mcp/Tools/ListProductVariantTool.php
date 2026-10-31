<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_product_variants')]
#[Description('Lists ERP product variants (read-only). Requires the view products permission. Look up by id; filter by product and uom.')]
#[IsReadOnly]
class ListProductVariantTool extends MasterDataListTool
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
        return ProductVariant::query()
            ->select([
                'id',
                'product_id',
                'netto',
                'uom_id',
                'created_at',
                'updated_at',
                'deleted_at',
            ])
            ->with(['product:id,name,sku_code', 'uom:id,name,symbol']);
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

        $state = $this->lookup->text($request->get('state'));
        if ($state === 'trashed') {
            $query->onlyTrashed();
        } elseif ($state === 'all') {
            $query->withTrashed();
        }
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
            'netto' => $row->netto,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'display_name' => $row->getDisplayNameAttribute(),
            'formatted_netto' => $row->getFormattedNettoAttribute(),
            'is_trashed' => $row->deleted_at !== null,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'product' => ['column' => 'product_id', 'label_table' => 'm_products', 'label_column' => 'name'],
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
                ->description('Filter by product ID (from list_products).'),
            'uom_id' => $schema->integer()
                ->description('Filter by uom ID (from list_uoms).'),
            'state' => $schema->string()
                ->enum(['active', 'trashed', 'all'])
                ->default('active')
                ->description('Deletion state: active (default), trashed, or all.'),
        ];
    }
}
