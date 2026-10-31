<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\SekunderBox;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_sekunder_boxes')]
#[Description('Lists ERP sekunder boxes (read-only). Requires the view production permission. Look up by id, exact uuid/box_code, or q prefix; filter by sekunder job, stock, QC status, and warehouse status.')]
#[IsReadOnly]
class ListSekunderBoxTool extends MasterDataListTool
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
        return SekunderBox::query()
            ->select([
                'id',
                'uuid',
                'secondary_job_id',
                'production_item_id',
                'stock_id',
                'returned_at',
                'return_reason',
                'returned_by',
                'returned_from_status',
                'needs_reprint',
                'last_printed_at',
                'box_code',
                'batch_number',
                'product_name',
                'total_units',
                'packaging_type',
                'units_per_inner_box',
                'inner_box_quantity',
                'outgoing_quantity',
                'box_number',
                'remarks',
                'qc_status',
                'warehouse_status',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'sekunderJob:id,status',
                'productionItem:id,production_id',
                'stock:id,batch_number',
                'creator:id,name',
                'updater:id,name',
                'returnedBy:id,name',
            ]);
    }

    protected function nameColumn(): string
    {
        return 'box_code';
    }

    protected function codeColumn(): ?string
    {
        return 'box_code';
    }

    protected function orderByColumn(): string
    {
        return 'box_number';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'secondary_job_id', 'secondary_job_id');
        $this->lookup->equal($query, $request, 'stock_id', 'stock_id');
        $this->lookup->equal($query, $request, 'qc_status', 'qc_status');
        $this->lookup->equal($query, $request, 'warehouse_status', 'warehouse_status');
        $this->lookup->boolean($query, $request, 'needs_reprint', 'needs_reprint');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'uuid' => $row->uuid,
            'secondary_job_id' => $row->secondary_job_id,
            'production_item_id' => $row->production_item_id,
            'stock_id' => $row->stock_id,
            'stock_batch_number' => $row->stock?->batch_number,
            'returned_at' => $row->returned_at?->toIso8601String(),
            'return_reason' => $row->return_reason,
            'returned_by' => $row->returned_by,
            'returned_from_status' => $row->returned_from_status,
            'needs_reprint' => (bool) $row->needs_reprint,
            'last_printed_at' => $row->last_printed_at?->toIso8601String(),
            'box_code' => $row->box_code,
            'batch_number' => $row->batch_number,
            'product_name' => $row->product_name,
            'total_units' => $row->total_units,
            'packaging_type' => $row->packaging_type,
            'packaging_type_label' => $row->getPackagingTypeLabelAttribute(),
            'packaging_summary' => $row->getPackagingSummaryAttribute(),
            'units_per_inner_box' => $row->units_per_inner_box,
            'inner_box_quantity' => $row->inner_box_quantity,
            'outgoing_quantity' => $row->outgoing_quantity,
            'box_number' => $row->box_number,
            'qty_sisa' => $row->getQtySisaAttribute(),
            'is_lunas' => $row->getIsLunasAttribute(),
            'remarks' => $row->remarks,
            'qc_status' => $row->qc_status,
            'warehouse_status' => $row->warehouse_status,
            'warehouse_status_label' => $row->getWarehouseStatusLabelAttribute(),
            'created_by' => $row->created_by,
            'created_by_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updated_by_name' => $row->updater?->name,
            'returned_by_name' => $row->returnedBy?->name,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'qc_status' => ['column' => 'qc_status'],
            'warehouse_status' => ['column' => 'warehouse_status'],
            'packaging_type' => ['column' => 'packaging_type'],
            'needs_reprint' => ['column' => 'needs_reprint'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'secondary_job_id' => $schema->integer()
                ->description('Filter by sekunder job ID (from list_sekunder_jobs).'),
            'stock_id' => $schema->integer()
                ->description('Filter by stock ID (from list_stocks).'),
            'qc_status' => $schema->string()
                ->description('Filter by exact QC status.'),
            'warehouse_status' => $schema->string()
                ->description('Filter by exact warehouse status.'),
            'needs_reprint' => $schema->boolean()
                ->description('Filter by needs reprint flag.'),
        ];
    }
}
