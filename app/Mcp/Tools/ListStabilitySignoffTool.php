<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\StabilitySignoff;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_stability_signoffs')]
#[Description('Lists ERP stability signoffs (read-only). Requires the view stability permission. Look up by id; filter by stability header, role, and sign status.')]
#[IsReadOnly]
class ListStabilitySignoffTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'stability';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->stability($user);
    }

    protected function baseQuery(): Builder
    {
        return StabilitySignoff::query()
            ->select([
                'id',
                'stability_header_id',
                'role',
                'title',
                'sign_status',
                'employee_id',
                'signed_name',
                'verification_code',
                'signed_at',
                'note',
                'order',
                'created_at',
                'updated_at',
            ])
            ->with(['header:id,data_no,status', 'employee:id,name']);
    }

    protected function nameColumn(): string
    {
        return 'role';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'order';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'stability_header_id', 'stability_header_id');
        $this->lookup->equal($query, $request, 'role', 'role');
        $this->lookup->equal($query, $request, 'sign_status', 'sign_status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'stability_header_id' => $row->stability_header_id,
            'stability_data_no' => $row->header?->data_no,
            'role' => $row->role,
            'title' => $row->title,
            'sign_status' => $row->sign_status,
            'employee_id' => $row->employee_id,
            'employee_name' => $row->employee?->name,
            'signed_name' => $row->signed_name,
            'verification_code' => $row->verification_code,
            'signed_at' => $row->signed_at?->toIso8601String(),
            'note' => $row->note,
            'order' => $row->order,
            'is_approved' => $row->isApproved(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'role' => ['column' => 'role'],
            'sign_status' => ['column' => 'sign_status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'stability_header_id' => $schema->integer()
                ->description('Filter by stability header ID (from list_stability_headers).'),
            'role' => $schema->string()
                ->description('Filter by exact signoff role.'),
            'sign_status' => $schema->string()
                ->description('Filter by exact sign status.'),
        ];
    }
}
