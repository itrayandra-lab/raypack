<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_customer_contacts')]
#[Description('Lists ERP CRM customer contacts (read-only). Requires the view customer contacts permission. Look up by id, exact PIC name, or q prefix; filter by customer. Phone numbers are business contact data.')]
#[IsReadOnly]
class ListCustomerContactsTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'customer contacts';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->customerContacts($user);
    }

    protected function baseQuery(): Builder
    {
        return CustomerContact::query()
            ->select(['id', 'customer_id', 'salutation', 'pic_name', 'position', 'phone', 'created_at', 'updated_at'])
            ->with('customer:id,greeting,nama_customer')
            ->withCount('brands');
    }

    protected function nameColumn(): string
    {
        return 'pic_name';
    }

    protected function orderByColumn(): string
    {
        return 'pic_name';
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
            'full_name' => $row->full_name,
            'salutation' => $row->salutation,
            'pic_name' => $row->pic_name,
            'position' => $row->position,
            'phone' => $row->phone,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->full_name,
            'brands_count' => (int) ($row->brands_count ?? 0),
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
                ->description('Filter by customer ID (from list_customers).'),
        ];
    }
}
