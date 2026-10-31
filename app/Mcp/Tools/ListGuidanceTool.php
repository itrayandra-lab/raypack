<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Guidance;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_guidances')]
#[Description('Lists ERP guidance documents (read-only). Requires the view guidance permission. Look up by id, exact doc_number, or q prefix; filter by brand, product, and customer. Token and arrays replaced with has_* flags.')]
#[IsReadOnly]
class ListGuidanceTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'guidance';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->guidance($user);
    }

    protected function baseQuery(): Builder
    {
        return Guidance::query()
            ->select([
                'id',
                'doc_number',
                'effective_date',
                'brand_id',
                'product_id',
                'customer_id',
                'no_bpom',
                'token',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'brand:id,brand_name,brand_code',
                'product:id,name,sku_code',
                'customer:id,nama_customer',
                'creator:id,name',
                'updater:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'doc_number';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'doc_number';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'brand_id', 'brand_id');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'doc_number' => $row->doc_number,
            'effective_date' => $row->effective_date?->format('Y-m-d'),
            'brand_id' => $row->brand_id,
            'brand_name' => $row->brand?->brand_name,
            'brand_code' => $row->brand?->brand_code,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'no_bpom' => $row->no_bpom,
            'bpom_number' => $row->getBpomNumberAttribute(),
            'has_token' => $row->token !== null,
            'share_url' => $row->getShareUrlAttribute(),
            'has_primary_packaging' => $row->primary_packaging !== null,
            'has_secondary_packaging' => $row->secondary_packaging !== null,
            'has_marking_design' => $row->marking_design !== null,
            'has_additional_notes' => $row->additional_notes !== null,
            'has_signatures' => $row->signatures !== null,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'brand' => ['column' => 'brand_id', 'label_table' => 'm_brand', 'label_column' => 'brand_name'],
            'product' => ['column' => 'product_id', 'label_table' => 'm_products', 'label_column' => 'name'],
            'customer' => ['column' => 'customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'brand_id' => $schema->integer()
                ->description('Filter by brand ID (from list_brands).'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'customer_id' => $schema->integer()
                ->description('Filter by customer ID (from list_customers).'),
        ];
    }
}
