<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\EmployeeInventory;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_employee_assets')]
#[Description('Lists ERP employee inventories (read-only). Requires view employees permission. To check a specific employee\'s inventory, first get their ID from list_employees, then filter by employee_id here. Look up by id, exact item_name/serial_number, or q prefix on item_name/serial_number. Filter by employee_id, category, brand, condition. Returns has_photo (boolean) and photo_url instead of raw photo path.')]
#[IsReadOnly]
class ListEmployeeInventoryTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'employees';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->employees($user);
    }

    protected function baseQuery(): Builder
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

    protected function nameColumn(): string
    {
        return 'item_name';
    }

    protected function codeColumn(): ?string
    {
        return 'serial_number';
    }

    protected function orderByColumn(): string
    {
        return 'item_name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'employee_id', 'employee_id');
        $this->lookup->equal($query, $request, 'category', 'category');
        $this->lookup->equal($query, $request, 'brand', 'brand');
        $this->lookup->equal($query, $request, 'condition', 'condition');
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

    protected function aggregateGroups(): array
    {
        return [
            'category' => ['column' => 'category'],
            'brand' => ['column' => 'brand'],
            'condition' => ['column' => 'condition'],
            'employee' => ['column' => 'employee_id', 'label_table' => 'm_employee', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'employee_id' => $schema->integer()
                ->description('Filter by employee ID (from list_employees).'),
            'category' => $schema->string()
                ->description('Filter by exact inventory category.'),
            'brand' => $schema->string()
                ->description('Filter by exact inventory brand.'),
            'condition' => $schema->string()
                ->description('Filter by exact inventory condition.'),
        ];
    }
}
