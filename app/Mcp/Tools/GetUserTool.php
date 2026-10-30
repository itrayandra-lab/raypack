<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_user')]
#[Description('Returns one ERP user account by ID (read-only). Requires the view users permission. Never returns passwords, tokens, or raw permission lists.')]
#[IsReadOnly]
class GetUserTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'user';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->users($user);
    }

    protected function idParameter(): string
    {
        return 'user_id';
    }

    protected function requestQuery(): Builder
    {
        return User::query()
            ->select([
                'id',
                'name',
                'email',
                'is_active',
                'employee_id',
                'last_login_at',
                'login_count',
                'created_at',
            ])
            ->with([
                'roles:id,name',
                'employee:id,employee_id,name,division_id,company_id',
                'employee.division:id,division_name,code_div',
                'employee.company:id,nama,code',
                'companies:id,nama,code',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'name' => $row->name,
            'email' => $row->email,
            'is_active' => (bool) $row->is_active,
            'roles' => $row->roles->pluck('name')->values()->all(),
            'employee' => $row->employee === null ? null : [
                'id' => $row->employee->id,
                'employee_id' => $row->employee->employee_id,
                'name' => $row->employee->name,
                'division_name' => $row->employee->division?->division_name,
                'company_name' => $row->employee->company?->nama,
                'company_code' => $row->employee->company?->code,
            ],
            'companies' => $row->companies
                ->map(fn ($company) => [
                    'id' => $company->id,
                    'name' => $company->nama,
                    'code' => $company->code,
                    'is_primary' => (bool) $company->pivot->is_primary,
                ])
                ->values()
                ->all(),
            'last_login_at' => $row->last_login_at?->toIso8601String(),
            'login_count' => (int) ($row->login_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
        ];
    }
}
