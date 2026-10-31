<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\PackagingType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_packaging_type')]
#[Description('Returns one ERP packaging type by ID (read-only). Requires the view packaging types permission. Includes material, uom, product, and supplier info.')]
#[IsReadOnly]
class GetPackagingTypeTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'packaging_type';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->packagingTypes($user);
    }

    protected function idParameter(): string
    {
        return 'packaging_type_id';
    }

    protected function requestQuery(): Builder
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
            ])
            ->with([
                'materialRelation:id,name',
                'uom:id,name,symbol',
                'product:id,name,sku_code,brand_id',
                'supplier:id,supplier_name',
            ]);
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
            'has_image' => $row->image !== null,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'netto' => $row->netto,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'type' => $row->type,
            'is_active' => (bool) $row->is_active,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
