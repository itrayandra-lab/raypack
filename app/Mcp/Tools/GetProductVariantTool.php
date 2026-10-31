<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_product_variant')]
#[Description('Returns one ERP product variant by ID (read-only). Requires the view products permission. Includes product and uom info.')]
#[IsReadOnly]
class GetProductVariantTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'product_variant';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->products($user);
    }

    protected function idParameter(): string
    {
        return 'product_variant_id';
    }

    protected function requestQuery(): Builder
    {
        return ProductVariant::query()
            ->select([
                'id',
                'product_id',
                'netto',
                'uom_id',
                'created_at',
                'updated_at',
            ])
            ->with(['product:id,name,sku_code', 'uom:id,name,symbol']);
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
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
