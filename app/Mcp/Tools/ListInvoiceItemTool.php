<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_invoice_items')]
#[Description('Lists ERP invoice items (read-only). Requires the view invoices permission. Look up by id; filter by invoice.')]
#[IsReadOnly]
class ListInvoiceItemTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'invoices';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrderInvoicePrices($user);
    }

    protected function baseQuery(): Builder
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

    protected function nameColumn(): string
    {
        return 'description';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'invoice_id', 'invoice_id');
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

    protected function aggregateGroups(): array
    {
        return [];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'invoice_id' => $schema->integer()
                ->description('Filter by invoice ID (from list_invoices).'),
        ];
    }
}
