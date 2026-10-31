<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\PackagingType;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_packaging_types')]
#[Description('Lists ERP packaging types (read-only). Requires the view packaging types permission. Look up by id, exact package_name, or q prefix; filter by type, active state, supplier, and product.')]
#[IsReadOnly]
class ListPackagingTypeTool extends MasterDataListTool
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
        return PackagingType::query()
            ->select([
                'id',
                'package_name',
                'material',
                'material_id',
                'product_id',
                'item',
                'image',
                'supplier_id',
                'netto',
                'uom_id',
                'type',
                'is_active',
                'created_at',
                'updated_at',
                'deleted_at',
            ])
            ->with([
                'materialRelation:id,name',
                'uom:id,name,symbol',
                'product:id,name,sku_code',
                'supplier:id,supplier_name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'package_name';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'package_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'type', 'type');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');

        $isActive = filter_var($request->get('is_active'), FILTER_VALIDATE_BOOLEAN);
        if ($isActive !== false) {
            $query->where('is_active', $isActive);
        }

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
            'package_name' => $row->package_name,
            'full_name' => $row->full_name,
            'material' => $row->material,
            'material_id' => $row->material_id,
            'material_name' => $row->materialRelation?->name,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'item' => $row->item,
            'image' => $row->image !== null,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'netto' => $row->netto,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'type' => $row->type,
            'is_active' => (bool) $row->is_active,
            'is_trashed' => $row->deleted_at !== null,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
            'is_active' => ['column' => 'is_active'],
            'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->description('Filter by exact packaging type.'),
            'supplier_id' => $schema->integer()
                ->description('Filter by supplier ID (from list_suppliers).'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'is_active' => $schema->boolean()
                ->description('Filter by active state.'),
            'state' => $schema->string()
                ->enum(['active', 'trashed', 'all'])
                ->default('active')
                ->description('Deletion state: active (default), trashed, or all.'),
        ];
    }
}
