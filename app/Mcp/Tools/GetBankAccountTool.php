<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_bank_account')]
#[Description('Returns one ERP bank account by ID (read-only). Requires the view banks permission. Includes bank info.')]
#[IsReadOnly]
class GetBankAccountTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'bank_account';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->banks($user);
    }

    protected function idParameter(): string
    {
        return 'bank_account_id';
    }

    protected function requestQuery(): Builder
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
}
