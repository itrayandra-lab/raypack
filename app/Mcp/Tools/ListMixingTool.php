<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Mixing;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_mixings')]
#[Description('Lists ERP mixings (read-only). Requires the view production permission. Look up by id; filter by production item, operator, and status. Includes total duration minutes.')]
#[IsReadOnly]
class ListMixingTool extends MasterDataListTool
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
        return Mixing::query()
            ->select([
                'id',
                'production_item_id',
                'operator_id',
                'temp',
                'waktu',
                'speed',
                'berat_ruahan_aktual',
                'status',
                'step',
                'started_at',
                'completed_at',
                'durasi_menit',
                'created_at',
                'updated_at',
            ])
            ->with([
                'productionItem:id,production_id,batch_no',
                'operator:id,name',
            ])
            ->withCount(['bahanBaku', 'procedureTracking', 'tambahanBahanBaku', 'tambahanProsedur', 'catatan', 'qcRecords']);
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
        $this->lookup->equal($query, $request, 'operator_id', 'operator_id');
        $this->lookup->equal($query, $request, 'status', 'status');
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
            'operator_id' => $row->operator_id,
            'operator_name' => $row->operator?->name,
            'temp' => $row->temp,
            'waktu' => $row->waktu,
            'speed' => $row->speed,
            'berat_ruahan_aktual' => $row->berat_ruahan_aktual,
            'status' => $row->status,
            'step' => $row->step,
            'started_at' => $row->started_at?->toIso8601String(),
            'completed_at' => $row->completed_at?->toIso8601String(),
            'durasi_menit' => $row->durasi_menit,
            'durasi_menit_total' => $row->durasiMenitTotal(),
            'bahan_baku_count' => (int) ($row->bahan_baku_count ?? 0),
            'procedure_tracking_count' => (int) ($row->procedure_tracking_count ?? 0),
            'tambahan_bahan_baku_count' => (int) ($row->tambahan_bahan_baku_count ?? 0),
            'tambahan_prosedur_count' => (int) ($row->tambahan_prosedur_count ?? 0),
            'catatan_count' => (int) ($row->catatan_count ?? 0),
            'qc_records_count' => (int) ($row->qc_records_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'operator' => ['column' => 'operator_id', 'label_table' => 'users', 'label_column' => 'name'],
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
            'operator_id' => $schema->integer()
                ->description('Filter by operator user ID (from list_users).'),
            'status' => $schema->string()
                ->description('Filter by exact mixing status.'),
        ];
    }
}
