<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Price;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_prices')]
#[Description('Lists ERP prices (read-only). Requires the view raw prices permission. Look up by id; filter by context type, context ID, status, and parent ID.')]
#[IsReadOnly]
class ListPriceTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'prices';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->rawPrices($user);
    }

    protected function baseQuery(): Builder
    {
        return Price::query()
            ->select([
                'id',
                'context_type',
                'context_id',
                'start_qty',
                'end_qty',
                'price',
                'status',
                'parent_id',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with(['createdBy:id,name', 'updatedBy:id,name']);
    }

    protected function nameColumn(): string
    {
        return 'id';
    }

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'context_type';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'context_type', 'context_type');
        $this->lookup->equal($query, $request, 'context_id', 'context_id');
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->equal($query, $request, 'parent_id', 'parent_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'context_type' => $row->context_type,
            'context_id' => $row->context_id,
            'start_qty' => $row->start_qty,
            'end_qty' => $row->end_qty,
            'price' => $row->price,
            'status' => $row->status,
            'parent_id' => $row->parent_id,
            'created_by' => $row->created_by,
            'created_by_name' => $row->createdBy?->name,
            'updated_by' => $row->updated_by,
            'updated_by_name' => $row->updatedBy?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'context_type' => ['column' => 'context_type'],
            'status' => ['column' => 'status'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'context_type' => $schema->string()
                ->description('Filter by exact context type.'),
            'context_id' => $schema->integer()
                ->description('Filter by exact context ID.'),
            'status' => $schema->string()
                ->description('Filter by exact price status.'),
            'parent_id' => $schema->integer()
                ->description('Filter by exact parent price ID.'),
        ];
    }
}
