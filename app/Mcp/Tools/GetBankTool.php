<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\Bank;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_bank')]
#[Description('Returns one ERP bank by ID (read-only). Requires the view banks permission. Includes bank accounts count.')]
#[IsReadOnly]
class GetBankTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'bank';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->banks($user);
    }

    protected function idParameter(): string
    {
        return 'bank_id';
    }

    protected function requestQuery(): Builder
    {
        return Bank::query()
            ->select([
                'id',
                'bank_name',
                'bank_code',
                'swift_code',
                'status',
                'created_at',
                'updated_at',
            ])
            ->withCount('bankAccounts');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'bank_name' => $row->bank_name,
            'bank_code' => $row->bank_code,
            'swift_code' => $row->swift_code,
            'status' => $row->status,
            'bank_accounts_count' => (int) ($row->bank_accounts_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
