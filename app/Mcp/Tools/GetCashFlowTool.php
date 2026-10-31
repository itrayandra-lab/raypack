<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\CashFlow;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_cash_flow')]
#[Description('Returns one ERP cash flow by ID (read-only). Requires the view cash flows permission. Evidence file is replaced with has_evidence flag. Includes division, bank account, creator, and verifier info.')]
#[IsReadOnly]
class GetCashFlowTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'cash_flow';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->cashFlows($user);
    }

    protected function idParameter(): string
    {
        return 'cash_flow_id';
    }

    protected function requestQuery(): Builder
    {
        return CashFlow::query()
            ->select([
                'id',
                'cashflowable_type',
                'cashflowable_id',
                'division_id',
                'flow_type',
                'category',
                'payment_method',
                'bank_account_id',
                'amount',
                'evidence_file',
                'description',
                'transaction_date',
                'status',
                'verified_at',
                'verified_by',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'division:id,division_name',
                'bankAccount:id,account_name,account_number',
                'createdBy:id,name',
                'verifiedBy:id,name',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'cashflowable_type' => $row->cashflowable_type,
            'cashflowable_id' => $row->cashflowable_id,
            'division_id' => $row->division_id,
            'division_name' => $row->division?->division_name,
            'flow_type' => $row->flow_type,
            'category' => $row->category,
            'payment_method' => $row->payment_method,
            'bank_account_id' => $row->bank_account_id,
            'bank_account_name' => $row->bankAccount?->account_name,
            'amount' => $row->amount,
            'has_evidence' => $row->evidence_file !== null,
            'description' => $row->description,
            'transaction_date' => $row->transaction_date?->format('Y-m-d'),
            'status' => $row->status,
            'verified_at' => $row->verified_at?->toIso8601String(),
            'verified_by' => $row->verified_by,
            'verified_by_name' => $row->verifiedBy?->name,
            'created_by' => $row->created_by,
            'created_by_name' => $row->createdBy?->name,
            'updated_by' => $row->updated_by,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
