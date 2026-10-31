<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\SampleDelivery;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_sample_deliveries')]
#[Description('Lists ERP sample deliveries (read-only). Requires the view sample requests permission. Look up by id, exact sj_no, or q prefix; filter by customer, sender, and status. Includes items count.')]
#[IsReadOnly]
class ListSampleDeliveryTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'sample_requests';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->sampleRequests($user);
    }

    protected function baseQuery(): Builder
    {
        return SampleDelivery::query()
            ->select([
                'id',
                'sj_no',
                'delivery_date',
                'customer_id',
                'sender_id',
                'receiver_name',
                'delivery_address',
                'status_delivery',
                'created_at',
                'updated_at',
            ])
            ->with([
                'customer:id,nama_customer',
                'sender:id,name',
            ])
            ->withCount('items');
    }

    protected function nameColumn(): string
    {
        return 'sj_no';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'sj_no';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
        $this->lookup->equal($query, $request, 'sender_id', 'sender_id');
        $this->lookup->equal($query, $request, 'status_delivery', 'status_delivery');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'sj_no' => $row->sj_no,
            'delivery_date' => $row->delivery_date?->format('Y-m-d'),
            'formatted_delivery_date' => $row->getFormattedDeliveryDateAttribute(),
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'sender_id' => $row->sender_id,
            'sender_name' => $row->sender?->name,
            'receiver_name' => $row->receiver_name,
            'delivery_address' => $row->delivery_address,
            'status_delivery' => $row->status_delivery,
            'status_label' => $row->getStatusLabelAttribute(),
            'status_color' => $row->getStatusColorAttribute(),
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status_delivery' => ['column' => 'status_delivery'],
            'customer' => ['column' => 'customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
            'sender' => ['column' => 'sender_id', 'label_table' => 'm_employee', 'label_column' => 'name'],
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
            'sender_id' => $schema->integer()
                ->description('Filter by sender employee ID (from list_employees).'),
            'status_delivery' => $schema->string()
                ->description('Filter by exact delivery status.'),
        ];
    }
}
