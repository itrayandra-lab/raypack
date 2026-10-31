<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\DeliveryNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_delivery_note')]
#[Description('Returns one ERP delivery note by ID (read-only). Requires the view surat jalan permission. Includes company, customer, PO, items, signoffs, creator, and updater info.')]
#[IsReadOnly]
class GetDeliveryNoteTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'delivery_note';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->deliveryNotes($user);
    }

    protected function idParameter(): string
    {
        return 'delivery_note_id';
    }

    protected function requestQuery(): Builder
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
                'items',
                'signoffs',
            ]);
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
            'items' => $row->items->map(fn ($item) => [
                'id' => $item->id,
                'row_number' => $item->row_number,
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'nama_produk' => $item->nama_produk,
                'na_number' => $item->na_number,
                'qty_po' => $item->qty_po,
                'qty' => $item->qty,
                'uom_id' => $item->uom_id,
                'uom_name' => $item->uom?->name,
                'qty_dispatched' => $item->qty_dispatched,
                'batch_no' => $item->batch_no,
                'keterangan' => $item->keterangan,
            ])->values()->all(),
            'signoffs' => $row->signoffs->map(fn ($s) => [
                'id' => $s->id,
                'role' => $s->role,
                'sign_status' => $s->sign_status,
                'signed_name' => $s->signed_name,
                'signed_at' => $s->signed_at?->toIso8601String(),
                'is_approved' => $s->isApproved(),
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
