<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\SekunderJob;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_sekunder_jobs')]
#[Description('Lists ERP sekunder jobs (read-only). Requires the view production permission. Look up by id; filter by production item, filling, and status.')]
#[IsReadOnly]
class ListSekunderJobTool extends MasterDataListTool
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
        return SekunderJob::query()
            ->select([
                'id',
                'production_item_id',
                'filling_id',
                'status',
                'jenis_dus',
                'qty_per_dus',
                'qty_dikerjakan',
                'qty_produk_packing',
                'tanggal_mulai',
                'tanggal_selesai',
                'operator',
                'sample_pertinggal',
                'keterangan',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'productionItem:id,production_id,netto,uom_id',
                'filling:id',
                'creator:id,name',
                'updater:id,name',
            ])
            ->withCount('boxes');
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
        $this->lookup->equal($query, $request, 'filling_id', 'filling_id');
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
            'filling_id' => $row->filling_id,
            'status' => $row->status,
            'jenis_dus' => $row->jenis_dus,
            'qty_per_dus' => $row->qty_per_dus,
            'qty_dikerjakan' => $row->qty_dikerjakan,
            'qty_produk_packing' => $row->qty_produk_packing,
            'tanggal_mulai' => $row->tanggal_mulai?->toIso8601String(),
            'tanggal_selesai' => $row->tanggal_selesai?->toIso8601String(),
            'operator' => $row->operator,
            'sample_pertinggal' => $row->sample_pertinggal,
            'keterangan' => $row->keterangan,
            'created_by' => $row->created_by,
            'created_by_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updated_by_name' => $row->updater?->name,
            'boxes_count' => (int) ($row->boxes_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'jenis_dus' => ['column' => 'jenis_dus'],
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
            'filling_id' => $schema->integer()
                ->description('Filter by filling ID.'),
            'status' => $schema->string()
                ->description('Filter by exact sekunder job status.'),
        ];
    }
}
