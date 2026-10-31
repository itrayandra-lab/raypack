<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_customer_address')]
#[Description('Returns one ERP customer address by ID (read-only). Requires the view customers permission. Includes customer info.')]
#[IsReadOnly]
class GetCustomerAddressTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'customer_address';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->customers($user);
    }

    protected function idParameter(): string
    {
        return 'customer_address_id';
    }

    protected function requestQuery(): Builder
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
}
