<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\SampleDeliveryItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_sample_delivery_items')]
#[Description('Lists ERP sample delivery items (read-only). Requires the view sample requests permission. Look up by id; filter by delivery, formula, unit, and status.')]
#[IsReadOnly]
class ListSampleDeliveryItemTool extends MasterDataListTool
{
    protected function module(): string
    {
        return 'sample_requests';
    }

    protected function permitted(User $user): bool
    {
        return $this->access->sampleRequests($user);
    }

    protected function baseQuery(): Builder
    {
        return SampleDeliveryItem::query()
            ->select([
                'id',
                'delivery_id',
                'formula_id',
                'unit_id',
                'date',
                'netto_custom',
                'qty_send',
                'remark_item',
                'status_item',
                'feedback_notes',
                'feedback_date',
                'feedback_by',
                'is_approved',
                'created_at',
                'updated_at',
            ])
            ->with([
                'delivery:id,sj_no,status_delivery',
                'formula:id,formula_no,product_name',
                'unit:id,name,symbol',
                'feedbackBy:id,name',
            ]);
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
        $this->lookup->equal($query, $request, 'delivery_id', 'delivery_id');
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'unit_id', 'unit_id');
        $this->lookup->equal($query, $request, 'status_item', 'status_item');
        $this->lookup->boolean($query, $request, 'is_approved', 'is_approved');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'delivery_id' => $row->delivery_id,
            'sj_no' => $row->delivery?->sj_no,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'formula_product_name' => $row->formula?->product_name,
            'unit_id' => $row->unit_id,
            'unit_name' => $row->unit?->name,
            'unit_symbol' => $row->unit?->symbol,
            'date' => $row->date?->format('Y-m-d'),
            'netto_custom' => $row->netto_custom,
            'formatted_netto' => $row->getFormattedNettoAttribute(),
            'qty_send' => $row->qty_send,
            'formatted_qty' => $row->getFormattedQtyAttribute(),
            'remark_item' => $row->remark_item,
            'status_item' => $row->status_item,
            'status_label' => $row->getStatusLabelAttribute(),
            'status_color' => $row->getStatusColorAttribute(),
            'feedback_notes' => $row->feedback_notes,
            'feedback_date' => $row->feedback_date?->toIso8601String(),
            'feedback_by' => $row->feedback_by,
            'feedback_by_name' => $row->feedbackBy?->name,
            'is_approved' => (bool) $row->is_approved,
            'formula_info' => $row->getFormulaInfoAttribute(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status_item' => ['column' => 'status_item'],
            'is_approved' => ['column' => 'is_approved'],
            'formula' => ['column' => 'formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'delivery_id' => $schema->integer()
                ->description('Filter by sample delivery ID (from list_sample_deliveries).'),
            'formula_id' => $schema->integer()
                ->description('Filter by formula ID (from list_formulas).'),
            'unit_id' => $schema->integer()
                ->description('Filter by uom ID (from list_uoms).'),
            'status_item' => $schema->string()
                ->description('Filter by exact item status.'),
            'is_approved' => $schema->boolean()
                ->description('Filter by approved flag.'),
        ];
    }
}
