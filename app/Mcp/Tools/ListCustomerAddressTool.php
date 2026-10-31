<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_customer_addresses')]
#[Description('Lists ERP customer addresses (read-only). Requires the view customers permission. Look up by id, exact name, or q prefix; filter by customer and primary flag.')]
#[IsReadOnly]
class ListCustomerAddressTool extends MasterDataListTool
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
        return CustomerAddress::query()
            ->select([
                'id',
                'customer_id',
                'name',
                'phone_number',
                'receiver_name',
                'address',
                'is_primary',
                'created_at',
                'updated_at',
            ])
            ->with(['customer:id,id,nama_customer,greeting']);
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
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');

        $isPrimary = filter_var($request->get('is_primary'), FILTER_VALIDATE_BOOLEAN);
        if ($isPrimary !== false) {
            $query->where('is_primary', $isPrimary);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'customer_greeting' => $row->customer?->greeting,
            'name' => $row->name,
            'phone_number' => $row->phone_number,
            'receiver_name' => $row->receiver_name,
            'address' => $row->address,
            'is_primary' => (bool) $row->is_primary,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'customer' => ['column' => 'customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
            'is_primary' => ['column' => 'is_primary'],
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
            'is_primary' => $schema->boolean()
                ->description('Filter by primary address flag.'),
        ];
    }
}
