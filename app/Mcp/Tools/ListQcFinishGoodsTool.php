<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\QcFinishGoods;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_qc_finish_goods')]
#[Description('Lists ERP QC finish goods (read-only). Requires the view production permission. Look up by id; filter by production item and conclusion.')]
#[IsReadOnly]
class ListQcFinishGoodsTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'produksi';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->produksi($user);
    }

    protected function baseQuery(): Builder
    {
        return QcFinishGoods::query()
            ->select([
                'id',
                'production_item_id',
                'conclusion',
                'notes',
                'inspected_by',
                'inspected_at',
                'created_at',
                'updated_at',
            ])
            ->with(['productionItem:id,production_id', 'inspectedBy:id,name']);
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
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'production_item_id', 'production_item_id');
        $this->lookup->equal($query, $request, 'conclusion', 'conclusion');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'production_item_id' => $row->production_item_id,
            'conclusion' => $row->conclusion,
            'notes' => $row->notes,
            'inspected_by' => $row->inspected_by,
            'inspected_by_name' => $row->inspectedBy?->name,
            'inspected_at' => $row->inspected_at?->toIso8601String(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'conclusion' => ['column' => 'conclusion'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'production_item_id' => $schema->integer()
                ->description('Filter by production item ID.'),
            'conclusion' => $schema->string()
                ->description('Filter by exact QC conclusion.'),
        ];
    }
}
