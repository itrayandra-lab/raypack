<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ResourceMachine;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_resource_machines')]
#[Description('Lists ERP resource machines (read-only). Requires the view resource machines permission. Look up by id, exact machine_name/code_mc, or q prefix; filter by process type and status.')]
#[IsReadOnly]
class ListResourceMachineTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'resource_machines';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->resourceMachines($user);
    }

    protected function baseQuery(): Builder
    {
        return ResourceMachine::query()
            ->select([
                'id',
                'machine_name',
                'code_mc',
                'process_type',
                'max_cap_kg',
                'status',
                'description',
                'last_maintenance',
                'next_maintenance',
                'created_at',
                'updated_at',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'machine_name';
    }

    protected function codeColumn(): ?string
    {
        return 'code_mc';
    }

    protected function orderByColumn(): string
    {
        return 'machine_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'process_type', 'process_type');
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'machine_name' => $row->machine_name,
            'code_mc' => $row->code_mc,
            'process_type' => $row->process_type,
            'max_cap_kg' => $row->max_cap_kg,
            'status' => $row->status,
            'description' => $row->description,
            'last_maintenance' => $row->last_maintenance?->format('Y-m-d'),
            'next_maintenance' => $row->next_maintenance?->format('Y-m-d'),
            'maintenance_status' => $row->getMaintenanceStatusAttribute(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'process_type' => ['column' => 'process_type'],
            'status' => ['column' => 'status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'process_type' => $schema->string()
                ->description('Filter by exact process type.'),
            'status' => $schema->string()
                ->description('Filter by exact machine status.'),
        ];
    }
}
