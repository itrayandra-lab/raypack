<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_invoices')]
#[Description('Lists ERP invoices (read-only). Requires the view invoices permission. Look up by id, exact invoice_no, or q prefix; filter by PO, company, type, and PPN/PPH23 flags.')]
#[IsReadOnly]
class ListInvoiceTool extends MasterDataListTool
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
        return Invoice::query()
            ->select([
                'id',
                'po_id',
                'company_id',
                'bank_account_id',
                'tax_attribute_id',
                'invoice_no',
                'type',
                'dp_percentage',
                'dp_amount',
                'discount_amount',
                'discount_percentage',
                'due_date',
                'notes',
                'is_ppn',
                'tax_rate_value',
                'is_pph23',
                'pph23_rate',
                'pph23_amount',
                'grand_total',
                'total_paid',
                'unpaid_balance',
                'upload_token',
                'sign_token',
                'signed_by',
                'signed_at',
                'closed_at',
                'final_invoice_id',
                'created_at',
                'updated_at',
            ])
            ->with([
                'po:id,po_number',
                'company:id,company_name',
                'bankAccount:id,account_name,account_number',
            ])
            ->withCount('items');
    }

    protected function nameColumn(): string
    {
        return 'invoice_no';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'invoice_no';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'po_id', 'po_id');
        $this->lookup->equal($query, $request, 'company_id', 'company_id');
        $this->lookup->equal($query, $request, 'type', 'type');
        $this->lookup->boolean($query, $request, 'is_ppn', 'is_ppn');
        $this->lookup->boolean($query, $request, 'is_pph23', 'is_pph23');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'po_id' => $row->po_id,
            'po_number' => $row->po?->po_number,
            'company_id' => $row->company_id,
            'company_name' => $row->company?->company_name,
            'bank_account_id' => $row->bank_account_id,
            'bank_account_name' => $row->bankAccount?->account_name,
            'tax_attribute_id' => $row->tax_attribute_id,
            'invoice_no' => $row->invoice_no,
            'type' => $row->type,
            'dp_percentage' => $row->dp_percentage,
            'dp_amount' => $row->dp_amount,
            'discount_amount' => $row->discount_amount,
            'discount_percentage' => $row->discount_percentage,
            'due_date' => $row->due_date?->format('Y-m-d'),
            'notes' => $row->notes,
            'is_ppn' => (bool) $row->is_ppn,
            'tax_rate_value' => $row->tax_rate_value,
            'is_pph23' => (bool) $row->is_pph23,
            'pph23_rate' => $row->pph23_rate,
            'pph23_amount' => $row->pph23_amount,
            'grand_total' => $row->grand_total,
            'total_paid' => $row->total_paid,
            'unpaid_balance' => $row->unpaid_balance,
            'upload_token' => $row->upload_token,
            'sign_token' => $row->sign_token,
            'signed_by' => $row->signed_by,
            'signed_at' => $row->signed_at?->toIso8601String(),
            'closed_at' => $row->closed_at?->toIso8601String(),
            'final_invoice_id' => $row->final_invoice_id,
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'type' => ['column' => 'type'],
            'is_ppn' => ['column' => 'is_ppn'],
            'is_pph23' => ['column' => 'is_pph23'],
            'company' => ['column' => 'company_id', 'label_table' => 'm_company', 'label_column' => 'company_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'po_id' => $schema->integer()
                ->description('Filter by purchase order ID (from list_purchase_orders).'),
            'company_id' => $schema->integer()
                ->description('Filter by company ID (from list_companies).'),
            'type' => $schema->string()
                ->description('Filter by exact invoice type.'),
            'is_ppn' => $schema->boolean()
                ->description('Filter by PPN flag.'),
            'is_pph23' => $schema->boolean()
                ->description('Filter by PPH23 flag.'),
        ];
    }
}
