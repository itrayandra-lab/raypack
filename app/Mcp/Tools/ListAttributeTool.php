<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\MasterData\Attribute;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_attributes')]
#[Description('Lists ERP attributes (read-only). Requires the view attributes permission. Look up by id, exact name/code, or q prefix; filter by group and active state.')]
#[IsReadOnly]
class ListAttributeTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'attributes';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->attributes($user);
    }

    protected function baseQuery(): Builder
    {
        return Attribute::query()
            ->select([
                'id',
                'group_id',
                'code',
                'name',
                'description',
                'data_type',
                'is_active',
                'created_at',
                'updated_at',
            ])
            ->with(['group:id,id,code,name']);
    }

    protected function nameColumn(): string
    {
        return 'name';
    }

    protected function codeColumn(): ?string
    {
        return 'code';
    }

    protected function orderByColumn(): string
    {
        return 'name';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'group_id', 'group_id');
        $this->lookup->equal($query, $request, 'data_type', 'data_type');

        $isActive = filter_var($request->get('is_active'), FILTER_VALIDATE_BOOLEAN);
        if ($isActive !== false) {
            $query->where('is_active', $isActive);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'group_id' => $row->group_id,
            'group_code' => $row->group?->code,
            'group_name' => $row->group?->name,
            'code' => $row->code,
            'name' => $row->name,
            'description' => $row->description,
            'data_type' => $row->data_type,
            'is_active' => (bool) $row->is_active,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'group' => ['column' => 'group_id', 'label_table' => 'm_attribute_group', 'label_column' => 'name'],
            'data_type' => ['column' => 'data_type'],
            'is_active' => ['column' => 'is_active'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'group_id' => $schema->integer()
                ->description('Filter by attribute group ID (from list_attribute_groups).'),
            'data_type' => $schema->string()
                ->description('Filter by exact data type.'),
            'is_active' => $schema->boolean()
                ->description('Filter by active state.'),
        ];
    }
}
