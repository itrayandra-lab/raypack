<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\ProductionItem;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_production_items')]
#[Description('Lists ERP production items (read-only). Requires the view production permission. Look up by id, exact batch_no, or q prefix; filter by production, uom, machine, and status.')]
#[IsReadOnly]
class ListProductionItemTool extends MasterDataListTool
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
        return ProductionItem::query()
            ->select([
                'id',
                'production_id',
                'batch_no',
                'lot_total',
                'qty',
                'qty_produced',
                'qty_rejected',
                'uom_id',
                'production_date',
                'expired_date',
                'machine_id',
                'status',
                'notes',
                'created_at',
                'updated_at',
            ])
            ->with([
                'production:id,production_no',
                'uom:id,name,symbol',
                'machine:id,machine_name,code_mc',
            ])
            ->withCount(['penimbangan', 'mixing', 'filling', 'sekunderJob', 'qcFinishGoods', 'kopBatchRecords']);
    }

    protected function nameColumn(): string
    {
        return 'batch_no';
    }

    protected function codeColumn(): ?string
    {
        return 'batch_no';
    }

    protected function orderByColumn(): string
    {
        return 'batch_no';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'production_id', 'production_id');
        $this->lookup->equal($query, $request, 'uom_id', 'uom_id');
        $this->lookup->equal($query, $request, 'machine_id', 'machine_id');
        $this->lookup->equal($query, $request, 'status', 'status');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'production_id' => $row->production_id,
            'production_no' => $row->production?->production_no,
            'batch_no' => $row->batch_no,
            'lot_total' => $row->lot_total,
            'qty' => $row->qty,
            'qty_produced' => $row->qty_produced,
            'qty_rejected' => $row->qty_rejected,
            'uom_id' => $row->uom_id,
            'uom_name' => $row->uom?->name,
            'uom_symbol' => $row->uom?->symbol,
            'production_date' => $row->production_date?->format('Y-m-d'),
            'expired_date' => $row->expired_date?->format('Y-m-d'),
            'machine_id' => $row->machine_id,
            'machine_name' => $row->machine?->machine_name,
            'status' => $row->status,
            'notes' => $row->notes,
            'has_penimbangan' => (bool) $row->penimbangan_count,
            'has_mixing' => (bool) $row->mixing_count,
            'has_filling' => (bool) $row->filling_count,
            'has_sekunder_job' => (bool) $row->sekunder_job_count,
            'has_qc_finish_goods' => (bool) $row->qc_finish_goods_count,
            'has_kop_batch_record' => (bool) $row->kop_batch_records_count,
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'uom' => ['column' => 'uom_id', 'label_table' => 'm_uom', 'label_column' => 'name'],
            'machine' => ['column' => 'machine_id', 'label_table' => 'm_resource_machine', 'label_column' => 'machine_name'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [
            'production_id' => $schema->integer()
                ->description('Filter by production ID (from list_productions).'),
            'uom_id' => $schema->integer()
                ->description('Filter by uom ID (from list_uoms).'),
            'machine_id' => $schema->integer()
                ->description('Filter by machine ID (from list_resource_machines).'),
            'status' => $schema->string()
                ->description('Filter by exact production item status.'),
        ];
    }
}
