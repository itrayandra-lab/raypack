<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataShowTool;
use App\Models\EmployeeInventory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_employee_inventory')]
#[Description('Returns one ERP employee inventory by ID (read-only). Requires the view employees permission. Includes employee info. Photo path replaced with has_photo flag.')]
#[IsReadOnly]
class GetEmployeeInventoryTool extends MasterDataShowTool
{
    protected function module(): string
    {
        return 'employee_inventory';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->employees($user);
    }

    protected function idParameter(): string
    {
        return 'employee_inventory_id';
    }

    protected function requestQuery(): Builder
    {
        return EmployeeInventory::query()
            ->select([
                'id',
                'employee_id',
                'item_name',
                'category',
                'brand',
                'model',
                'specifications',
                'serial_number',
                'condition',
                'photo',
                'received_date',
                'notes',
                'created_at',
                'updated_at',
            ])
            ->with(['employee:id,name']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'employee_id' => $row->employee_id,
            'employee_name' => $row->employee?->name,
            'item_name' => $row->item_name,
            'category' => $row->category,
            'brand' => $row->brand,
            'model' => $row->model,
            'specifications' => $row->specifications,
            'serial_number' => $row->serial_number,
            'condition' => $row->condition,
            'has_photo' => $row->photo !== null,
            'photo_url' => $row->getPhotoUrlAttribute(),
            'received_date' => $row->received_date?->format('Y-m-d'),
            'notes' => $row->notes,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }
}
