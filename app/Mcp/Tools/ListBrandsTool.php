<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_brands')]
#[Description('Lists ERP CRM brands (read-only). Requires the view brands permission. Look up by id, exact brand name, exact brand_code, or q prefix; filter by owning customer. Returns assigned customer counts, not the full customer list.')]
#[IsReadOnly]
class ListBrandsTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'brands';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->brands($user);
    }

    protected function baseQuery(): Builder
    {
        return Brand::query()
            ->select(['id', 'customer_id', 'brand_name', 'brand_code', 'haki_number', 'created_at', 'updated_at'])
            ->with('customer:id,greeting,nama_customer')
            ->withCount(['customers', 'contacts']);
    }

    protected function nameColumn(): string
    {
        return 'brand_name';
    }

    protected function codeColumn(): ?string
    {
        return 'brand_code';
    }

    protected function orderByColumn(): string
    {
        return 'brand_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
    }

    protected function scopeForUser(Builder $query, User $user): void
    {
        $this->lookup->applyCompanyAccess($query, $user, 'customer.salesPic.employee');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'brand_name' => $row->brand_name,
            'brand_code' => $row->brand_code,
            'haki_number' => $row->haki_number,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->full_name,
            'customers_count' => (int) ($row->customers_count ?? 0),
            'contacts_count' => (int) ($row->contacts_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'customer' => ['column' => 'customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'customer_id' => $schema->integer()
                ->description('Filter by owning customer ID (from list_customers).'),
        ];
    }
}
