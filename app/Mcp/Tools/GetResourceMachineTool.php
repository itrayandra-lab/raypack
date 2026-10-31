<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\ResourceMachine;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_resource_machine')]
#[Description('Returns one ERP resource machine by ID (read-only). Requires the view resource machines permission. Includes maintenance status.')]
#[IsReadOnly]
class GetResourceMachineTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'resource_machine';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->resourceMachines($user);
    }

    protected function idParameter(): string
    {
        return 'resource_machine_id';
    }

    protected function requestQuery(): Builder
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
}
