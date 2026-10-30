<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_users')]
#[Description('Lists ERP user accounts (read-only). Requires the view users permission. Never returns passwords, tokens, or permissions. Look up by id, exact name, exact email, or q prefix; filter by active status, role, or employee.')]
#[IsReadOnly]
class ListUsersTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'users';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->users($user);
    }

    protected function baseQuery(): Builder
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
            ->with('roles:id,name');
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'email';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->boolean($query, $request, 'is_active', 'is_active');
        $this->lookup->equal($query, $request, 'employee_id', 'employee_id');

        $role = $this->lookup->text($request->get('role'));

        if ($role !== null) {
            $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', $role));
        }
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
            'employee_id' => $row->employee_id,
            'roles' => $row->roles->pluck('name')->values()->all(),
            'last_login_at' => $row->last_login_at?->toIso8601String(),
            'login_count' => (int) ($row->login_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'is_active' => ['column' => 'is_active'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'is_active' => $schema->boolean()
                ->description('Filter by active status.'),
            'role' => $schema->string()
                ->description('Filter by exact role name, for example Super Admin.'),
            'employee_id' => $schema->integer()
                ->description('Filter by linked employee record ID (m_employee.id).'),
        ];
    }
}
