<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_customers')]
#[Description('Lists ERP CRM customers (read-only). Requires the view customers permission. Look up by id, exact customer name, exact code_cust, or q prefix; filter by sales PIC. Bank accounts are not returned.')]
#[IsReadOnly]
class ListCustomersTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'customers';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->customers($user);
    }

    protected function baseQuery(): Builder
    {
        return Customer::query()
            ->select(['id', 'greeting', 'nama_customer', 'code_cust', 'address', 'phone', 'sales_pic_id', 'created_at', 'updated_at'])
            ->with([
                'salesPic:id,name',
                'salesPic.employee:id,name,company_id,division_id',
                'salesPic.employee.company:id,nama,code',
                'salesPic.employee.division:id,division_name,code_div',
            ])
            ->withCount(['contacts', 'brands', 'addresses']);
    }

    protected function nameColumn(): string
    {
        return 'nama_customer';
    }

    protected function codeColumn(): ?string
    {
        return 'code_cust';
    }

    protected function orderByColumn(): string
    {
        return 'nama_customer';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'sales_pic_id', 'sales_pic_id');
    }

    protected function scopeForUser(Builder $query, User $user): void
    {
        $this->lookup->applyCompanyAccess($query, $user, 'salesPic.employee');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'full_name' => $row->full_name,
            'nama_customer' => $row->nama_customer,
            'greeting' => $row->greeting,
            'code_cust' => $row->code_cust,
            'address' => $row->address,
            'phone' => $row->phone,
            'sales_pic_id' => $row->sales_pic_id,
            'sales_pic_name' => $row->salesPic?->name,
            'company_name' => $row->salesPic?->employee?->company?->nama,
            'company_code' => $row->salesPic?->employee?->company?->code,
            'division_name' => $row->salesPic?->employee?->division?->division_name,
            'contacts_count' => (int) ($row->contacts_count ?? 0),
            'brands_count' => (int) ($row->brands_count ?? 0),
            'addresses_count' => (int) ($row->addresses_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'sales_pic' => ['column' => 'sales_pic_id', 'label_table' => 'users', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'sales_pic_id' => $schema->integer()
                ->description('Filter by sales PIC user ID (from list_users).'),
        ];
    }
}
