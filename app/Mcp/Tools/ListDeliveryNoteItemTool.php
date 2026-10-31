<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\DeliveryNoteItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_delivery_note_items')]
#[Description('Lists ERP delivery note items (read-only). Requires the view surat jalan permission. Look up by id; filter by delivery note, item type, and product.')]
#[IsReadOnly]
class ListDeliveryNoteItemTool extends MasterDataListTool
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
        return DeliveryNoteItem::query()
            ->select([
                'id',
                'delivery_note_id',
                'row_number',
                'item_type',
                'item_id',
                'product_id',
                'nama_produk',
                'na_number',
                'qty_po',
                'qty',
                'uom_id',
                'qty_dispatched',
                'batch_no',
                'keterangan',
                'created_at',
                'updated_at',
            ])
            ->with([
                'deliveryNote:id,sj_no,status',
                'product:id,name,sku_code',
                'uom:id,name,symbol',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'row_number';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'delivery_note_id', 'delivery_note_id');
        $this->lookup->equal($query, $request, 'item_type', 'item_type');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'delivery_note_id' => $row->delivery_note_id,
            'sj_no' => $row->deliveryNote?->sj_no,
            'row_number' => $row->row_number,
            'item_type' => $row->item_type,
            'item_id' => $row->item_id,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'product_sku_code' => $row->product?->sku_code,
            'nama_produk' => $row->nama_produk,
            'na_number' => $row->na_number,
            'qty_po' => $row->qty_po,
            'qty' => $row->qty,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'qty_dispatched' => $row->qty_dispatched,
            'batch_no' => $row->batch_no,
            'keterangan' => $row->keterangan,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'item_type' => ['column' => 'item_type'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'delivery_note_id' => $schema->integer()
                ->description('Filter by delivery note ID (from list_delivery_notes).'),
            'item_type' => $schema->string()
                ->description('Filter by exact item type.'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
        ];
    }
}
