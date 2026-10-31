<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_bank_accounts')]
#[Description('Lists ERP bank accounts (read-only). Requires the view banks permission. Look up by id, exact account_number/account_name, or q prefix; filter by bank, accountable type, and primary flag.')]
#[IsReadOnly]
class ListBankAccountTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'banks';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->banks($user);
    }

    protected function baseQuery(): Builder
    {
        return BankAccount::query()
            ->select([
                'id',
                'bank_id',
                'accountable_type',
                'accountable_id',
                'account_number',
                'account_name',
                'branch',
                'is_primary',
                'notes',
                'created_at',
                'updated_at',
            ])
            ->with(['bank:id,bank_name,bank_code']);
    }

    protected function nameColumn(): string
    {
        return 'account_name';
    }

    protected function codeColumn(): ?string
    {
        return 'account_number';
    }

    protected function orderByColumn(): string
    {
        return 'account_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'bank_id', 'bank_id');
        $this->lookup->equal($query, $request, 'accountable_type', 'accountable_type');

        $isPrimary = filter_var($request->get('is_primary'), FILTER_VALIDATE_BOOLEAN);
        if ($isPrimary !== false) {
            $query->where('is_primary', $isPrimary);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'bank_id' => $row->bank_id,
            'bank_name' => $row->bank?->bank_name,
            'bank_code' => $row->bank?->bank_code,
            'accountable_type' => $row->accountable_type,
            'accountable_id' => $row->accountable_id,
            'account_number' => $row->account_number,
            'account_name' => $row->account_name,
            'branch' => $row->branch,
            'is_primary' => (bool) $row->is_primary,
            'notes' => $row->notes,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'bank' => ['column' => 'bank_id', 'label_table' => 'm_bank', 'label_column' => 'bank_name'],
            'accountable_type' => ['column' => 'accountable_type'],
            'is_primary' => ['column' => 'is_primary'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'bank_id' => $schema->integer()
                ->description('Filter by bank ID (from list_banks).'),
            'accountable_type' => $schema->string()
                ->description('Filter by accountable polymorphic type, for example App\\Models\\Customer.'),
            'is_primary' => $schema->boolean()
                ->description('Filter by primary account flag.'),
        ];
    }
}
