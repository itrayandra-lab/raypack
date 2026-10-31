<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_invoice_item')]
#[Description('Returns one ERP invoice item by ID (read-only). Requires the view invoices permission. Includes invoice info.')]
#[IsReadOnly]
class GetInvoiceItemTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'invoice_item';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrderInvoicePrices($user);
    }

    protected function idParameter(): string
    {
        return 'invoice_item_id';
    }

    protected function requestQuery(): Builder
    {
        return InvoiceItem::query()
            ->select([
                'id',
                'invoice_id',
                'description',
                'netto',
                'qty',
                'price',
                'subtotal',
                'created_at',
                'updated_at',
            ])
            ->with(['invoice:id,invoice_no']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'invoice_id' => $row->invoice_id,
            'invoice_no' => $row->invoice?->invoice_no,
            'description' => $row->description,
            'netto' => $row->netto,
            'qty' => $row->qty,
            'price' => $row->price,
            'subtotal' => $row->subtotal,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
