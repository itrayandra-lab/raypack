<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('check_po_invoice_coverage')]
#[Description('Checks which purchase orders have delivery notes (surat jalan) but no invoice yet. Helps answer: "Are all POs with delivery notes already invoiced?" Returns POs with delivery notes but missing invoices, plus POs that are fully covered. Requires view delivery notes and view invoices permission.')]
#[IsReadOnly]
class CheckPoInvoiceCoverageTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'purchase_orders';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->deliveryNotes($user) && $this->access->purchaseOrderInvoicePrices($user);
    }

    protected function baseQuery(): Builder
    {
        return DeliveryNote::query()
            ->select([
                't_delivery_note.id',
                't_delivery_note.po_id',
                't_delivery_note.sj_no',
                't_delivery_note.order_number',
                't_delivery_note.delivery_date',
                't_delivery_note.status',
                't_delivery_note.customer_id',
                't_delivery_note.company_id',
            ])
            ->with([
                'po:id,po_number,order_number,customer_id,grand_total,status_order_id',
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
        return 'delivery_date';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'company_id', 'company_id');
        $this->lookup->equal($query, $request, 'customer_id', 'customer_id');
        $this->lookup->equal($query, $request, 'status', 'status');

        $poId = $request->get('po_id');
        if (is_numeric($poId)) {
            $query->where('t_delivery_note.po_id', (int) $poId);
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));
        if ($dateFrom !== null) {
            $query->whereDate('t_delivery_note.delivery_date', '>=', $dateFrom);
        }

        $dateTo = $this->lookup->text($request->get('date_to'));
        if ($dateTo !== null) {
            $query->whereDate('t_delivery_note.delivery_date', '<=', $dateTo);
        }

        $onlyMissingInvoice = filter_var($request->get('only_missing_invoice'), FILTER_VALIDATE_BOOLEAN);
        if ($onlyMissingInvoice) {
            $query->whereNotExists(function ($subQuery) {
                $subQuery->select('id')
                    ->from('t_invoice')
                    ->whereColumn('t_invoice.po_id', 't_delivery_note.po_id');
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        $po = $row->po;
        $hasInvoice = $this->poHasInvoice((int) $row->po_id);

        return [
            'delivery_note_id' => $row->id,
            'sj_no' => $row->sj_no,
            'order_number' => $row->order_number,
            'po_id' => $row->po_id,
            'po_number' => $po?->po_number,
            'po_order_number' => $po?->order_number,
            'delivery_date' => $row->delivery_date?->format('Y-m-d'),
            'delivery_status' => $row->status,
            'customer_id' => $row->customer_id,
            'customer_name' => $row->po?->customer?->nama_customer,
            'company_id' => $row->company_id,
            'grand_total' => $po?->grand_total,
            'po_status_order_id' => $po?->status_order_id,
            'has_invoice' => $hasInvoice,
            'invoice_status' => $hasInvoice ? 'INVOICED' : 'MISSING_INVOICE',
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
        ];
    }

    /**
     * Check if a PO has at least one invoice.
     */
    private function poHasInvoice(int $poId): bool
    {
        return Invoice::query()
            ->where('po_id', $poId)
            ->exists();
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
                ->description('Filter by delivery note status (draft, warehouse, qc, driver, received, pending, cancelled).'),
            'po_id' => $schema->integer()
                ->description('Filter by specific purchase order ID.'),
            'date_from' => $schema->string()
                ->description('Filter delivery notes from this date (YYYY-MM-DD).'),
            'date_to' => $schema->string()
                ->description('Filter delivery notes to this date (YYYY-MM-DD).'),
            'only_missing_invoice' => $schema->boolean()
                ->default(false)
                ->description('Set true to show only POs with delivery notes but NO invoice yet.'),
        ];
    }
}
