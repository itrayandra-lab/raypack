<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\DeliveryNote;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_delivery_notes')]
#[Description('Lists ERP delivery notes (surat jalan) (read-only). Requires the view surat jalan permission. Look up by id, exact sj_no, or q prefix; filter by company, customer, status, and category code.')]
#[IsReadOnly]
class ListDeliveryNoteTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'delivery_notes';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->deliveryNotes($user);
    }

    protected function baseQuery(): Builder
    {
        return DeliveryNote::query()
            ->select([
                'id',
                'company_id',
                'sj_no',
                'uuid',
                'order_number',
                'po_id',
                'po_date',
                'category_code',
                'delivery_date',
                'customer_id',
                'customer_address_id',
                'address_name',
                'delivery_address',
                'phone_number',
                'receiver_name',
                'sender_id',
                'status',
                'note',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'company:id,company_name',
                'customer:id,nama_customer',
                'po:id,po_number',
                'customerAddress:id,name,address',
                'sender:id,name',
                'creator:id,name',
                'updater:id,name',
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
        $this->lookup->equal($query, $request, 'company_id', 'company_id');
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->equal($query, $request, 'category_code', 'category_code');
        $this->lookup->equal($query, $request, 'po_id', 'po_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'company_id' => $row->company_id,
            'company_name' => $row->company?->company_name,
            'sj_no' => $row->sj_no,
            'uuid' => $row->uuid,
            'order_number' => $row->order_number,
            'po_id' => $row->po_id,
            'po_number' => $row->po?->po_number,
            'po_date' => $row->po_date?->format('Y-m-d'),
            'category_code' => $row->category_code,
            'category_label' => $row->getCategoryLabelAttribute(),
            'is_finish_good' => $row->isFinishGood(),
            'delivery_date' => $row->delivery_date?->format('Y-m-d'),
            'customer_id' => $row->customer_id,
            'customer_name' => $row->customer?->nama_customer,
            'customer_address_id' => $row->customer_address_id,
            'customer_address_name' => $row->customerAddress?->name,
            'address_name' => $row->address_name,
            'delivery_address' => $row->delivery_address,
            'phone_number' => $row->phone_number,
            'receiver_name' => $row->receiver_name,
            'sender_id' => $row->sender_id,
            'sender_name' => $row->sender?->name,
            'status' => $row->status,
            'status_label' => $row->getStatusLabelAttribute(),
            'note' => $row->note,
            'created_by' => $row->created_by,
            'creator_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updater_name' => $row->updater?->name,
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'category_code' => ['column' => 'category_code'],
            'company' => ['column' => 'company_id', 'label_table' => 'm_company', 'label_column' => 'company_name'],
            'customer' => ['column' => 'customer_id', 'label_table' => 'm_customer', 'label_column' => 'nama_customer'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'company_id' => $schema->integer()
                ->description('Filter by company ID (from list_companies).'),
            'customer_id' => $schema->integer()
                ->description('Filter by customer ID (from list_customers).'),
            'status' => $schema->string()
                ->description('Filter by exact delivery note status.'),
            'category_code' => $schema->string()
                ->description('Filter by exact delivery note category code.'),
            'po_id' => $schema->integer()
                ->description('Filter by purchase order ID (from list_purchase_orders).'),
        ];
    }
}
