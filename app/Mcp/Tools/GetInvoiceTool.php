<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_invoice')]
#[Description('Returns one ERP invoice by ID (read-only). Requires the view invoices permission. Includes PO, company, bank account, items, and payment logs info.')]
#[IsReadOnly]
class GetInvoiceTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'invoice';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->purchaseOrderInvoicePrices($user);
    }

    protected function idParameter(): string
    {
        return 'invoice_id';
    }

    protected function requestQuery(): Builder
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
                'items:id,invoice_id,description,netto,qty,price,subtotal',
                'paymentLogs:id,invoice_id,amount_paid,evidence_file,notes,verified_at',
            ]);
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
            'bank_account_number' => $row->bankAccount?->account_number,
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
            'items' => $row->items->map(fn ($item) => [
                'id' => $item->id,
                'description' => $item->description,
                'netto' => $item->netto,
                'qty' => $item->qty,
                'price' => $item->price,
                'subtotal' => $item->subtotal,
            ])->values()->all(),
            'payment_logs' => $row->paymentLogs->map(fn ($log) => [
                'id' => $log->id,
                'amount_paid' => $log->amount_paid,
                'evidence_file' => $log->evidence_file !== null,
                'notes' => $log->notes,
                'verified_at' => $log->verified_at?->toIso8601String(),
            ])->values()->all(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
