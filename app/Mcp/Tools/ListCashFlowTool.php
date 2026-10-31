<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\CashFlow;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_cash_flows')]
#[Description('Lists ERP cash flows (read-only). Requires the view cash flows permission. Look up by id; filter by division, flow type, category, payment method, bank account, and status. Evidence file is replaced with has_evidence flag.')]
#[IsReadOnly]
class ListCashFlowTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'cash_flows';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->cashFlows($user);
    }

    protected function baseQuery(): Builder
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
        return 'transaction_date';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'division_id', 'division_id');
        $this->lookup->equal($query, $request, 'flow_type', 'flow_type');
        $this->lookup->equal($query, $request, 'category', 'category');
        $this->lookup->equal($query, $request, 'payment_method', 'payment_method');
        $this->lookup->equal($query, $request, 'bank_account_id', 'bank_account_id');
        $this->lookup->equal($query, $request, 'status', 'status');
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

    protected function aggregateGroups(): array
    {
        return [
            'flow_type' => ['column' => 'flow_type'],
            'category' => ['column' => 'category'],
            'status' => ['column' => 'status'],
            'division' => ['column' => 'division_id', 'label_table' => 'm_division', 'label_column' => 'division_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'division_id' => $schema->integer()
                ->description('Filter by division ID (from list_divisions).'),
            'flow_type' => $schema->string()
                ->description('Filter by exact flow type.'),
            'category' => $schema->string()
                ->description('Filter by exact category.'),
            'payment_method' => $schema->string()
                ->description('Filter by exact payment method.'),
            'bank_account_id' => $schema->integer()
                ->description('Filter by bank account ID (from list_bank_accounts).'),
            'status' => $schema->string()
                ->description('Filter by exact status.'),
        ];
    }
}
