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

#[Name('list_qc_finish_goods_ppiC')]
#[Description('Lists ERP QC finish goods (read-only). Requires the view production permission. Look up by id; filter by production item and conclusion. Includes conclusion label.')]
#[IsReadOnly]
class ListQcFinishGoodsPpicTool extends MasterDataListTool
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
                'product_id',
                'batch_number',
                'product_name',
                'conclusion',
                'deviation_file',
                'deviation_note',
                'checked_by',
                'checked_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'productionItem:id,production_id,batch_no',
                'product:id,name,sku_code',
                'checkedBy:id,name',
            ])
            ->withCount('items');
    }

    protected function nameColumn(): string
    {
        return 'batch_number';
    }

    protected function codeColumn(): ?string
    {
        return 'batch_number';
    }

    protected function orderByColumn(): string
    {
        return 'batch_number';
    }

    protected function orderDirection(): string
    {
        return 'desc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'production_item_id', 'production_item_id');
        $this->lookup->equal($query, $request, 'product_id', 'product_id');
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
            'production_no' => $row->productionItem?->production?->production_no,
            'batch_no' => $row->productionItem?->batch_no,
            'product_id' => $row->product_id,
            'product_name' => $row->product?->name,
            'product_sku_code' => $row->product?->sku_code,
            'batch_number' => $row->batch_number,
            'product_name_field' => $row->product_name,
            'conclusion' => $row->conclusion,
            'conclusion_label' => $row->getConclusionLabelAttribute(),
            'deviation_file' => $row->deviation_file !== null,
            'deviation_note' => $row->deviation_note,
            'checked_by' => $row->checked_by,
            'checked_by_name' => $row->checkedBy?->name,
            'checked_at' => $row->checked_at?->toIso8601String(),
            'items_count' => (int) ($row->items_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'conclusion' => ['column' => 'conclusion'],
            'product' => ['column' => 'product_id', 'label_table' => 'm_products', 'label_column' => 'name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'production_item_id' => $schema->integer()
                ->description('Filter by production item ID (from list_production_items).'),
            'product_id' => $schema->integer()
                ->description('Filter by product ID (from list_products).'),
            'conclusion' => $schema->string()
                ->description('Filter by exact QC conclusion (diluluskan/ditolak).'),
        ];
    }
}
