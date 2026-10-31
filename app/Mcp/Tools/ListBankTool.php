<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Bank;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_banks')]
#[Description('Lists ERP banks (read-only). Requires the view banks permission. Look up by id, exact bank_name/bank_code, or q prefix; filter by status.')]
#[IsReadOnly]
class ListBankTool extends MasterDataListTool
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

    protected function nameColumn(): string
    {
        return 'bank_name';
    }

    protected function codeColumn(): ?string
    {
        return 'bank_code';
    }

    protected function orderByColumn(): string
    {
        return 'bank_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'status', 'status');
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

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->description('Filter by exact bank status, for example Active.'),
        ];
    }
}
