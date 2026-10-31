<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\MasterDataListTool;
use App\Models\Filling;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_fillings')]
#[Description('Lists ERP fillings (read-only). Requires the view production permission. Look up by id; filter by production item, status, and machine. Includes counts for rejects, packaging, QC, samples, records, and handovers.')]
#[IsReadOnly]
class ListFillingTool extends MasterDataListTool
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
        return Filling::query()
            ->select([
                'id',
                'production_item_id',
                'status',
                'step',
                'qty_target',
                'berat_ruahan',
                'batch_ruahan',
                'tanggal_terima',
                'kemasan_masuk',
                'uom',
                'netto_label',
                'netto_target',
                'toleransi',
                'metode_ukur',
                'output_pcs',
                'filling_output_qty',
                'sisa_ruahan',
                'reject_ruahan',
                'keterangan_ruahan',
                'sisa_kemasan',
                'losses',
                'mesin_filling',
                'metode_transfer',
                'jenis_kemasan',
                'batch_kemasan',
                'batch_tutup',
                'batch_label',
                'operators_text',
                'catatan',
                'checklist_data',
                'cl_line_clearance',
                'cl_cek_bahan_pengemas',
                'cl_cek_peralatan_kemas',
                'cl_cek_produk_ruahan',
                'cl_isi_dan_timbang',
                'cl_tutup_kemasan',
                'cl_hitung_jumlah_produk',
                'cl_hitung_bahan_pengemas_pakai',
                'cl_hitung_bahan_pengemas_rusak',
                'cl_berat_rata_rata',
                'cl_hitung_produk_ruahan_sisa',
                'cl_kembalikan_sisa_bahan_pengemas',
                'cl_checked_at',
                'cl_checked_by',
                'started_at',
                'completed_at',
                'durasi_menit',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'productionItem:id,production_id,batch_no',
                'creator:id,name',
                'updater:id,name',
            ])
            ->withCount(['rejects', 'kemasanItems', 'qcChecks', 'samples', 'qcRecords', 'handovers']);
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
        $this->lookup->equal($query, $request, 'status', 'status');
        $this->lookup->equal($query, $request, 'mesin_filling', 'mesin_filling');
        $this->lookup->equal($query, $request, 'jenis_kemasan', 'jenis_kemasan');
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
            'status' => $row->status,
            'step' => $row->step,
            'qty_target' => $row->qty_target,
            'berat_ruahan' => $row->berat_ruahan,
            'batch_ruahan' => $row->batch_ruahan,
            'tanggal_terima' => $row->tanggal_terima?->toIso8601String(),
            'kemasan_masuk' => $row->kemasan_masuk,
            'uom' => $row->uom,
            'netto_label' => $row->netto_label,
            'netto_target' => $row->netto_target,
            'toleransi' => $row->toleransi,
            'metode_ukur' => $row->metode_ukur,
            'output_pcs' => $row->output_pcs,
            'filling_output_qty' => $row->filling_output_qty,
            'sisa_ruahan' => $row->sisa_ruahan,
            'reject_ruahan' => $row->reject_ruahan,
            'keterangan_ruahan' => $row->keterangan_ruahan,
            'sisa_kemasan' => $row->sisa_kemasan,
            'losses' => $row->losses,
            'mesin_filling' => $row->mesin_filling,
            'metode_transfer' => $row->metode_transfer,
            'jenis_kemasan' => $row->jenis_kemasan,
            'batch_kemasan' => $row->batch_kemasan,
            'batch_tutup' => $row->batch_tutup,
            'batch_label' => $row->batch_label,
            'operators_text' => $row->operators_text,
            'catatan' => $row->catatan,
            'has_checklist_data' => $row->checklist_data !== null,
            'cl_line_clearance' => $row->cl_line_clearance,
            'cl_cek_bahan_pengemas' => $row->cl_cek_bahan_pengemas,
            'cl_cek_peralatan_kemas' => $row->cl_cek_peralatan_kemas,
            'cl_cek_produk_ruahan' => $row->cl_cek_produk_ruahan,
            'cl_isi_dan_timbang' => $row->cl_isi_dan_timbang,
            'cl_tutup_kemasan' => $row->cl_tutup_kemasan,
            'cl_hitung_jumlah_produk' => $row->cl_hitung_jumlah_produk,
            'cl_hitung_bahan_pengemas_pakai' => $row->cl_hitung_bahan_pengemas_pakai,
            'cl_hitung_bahan_pengemas_rusak' => $row->cl_hitung_bahan_pengemas_rusak,
            'cl_berat_rata_rata' => $row->cl_berat_rata_rata,
            'cl_hitung_produk_ruahan_sisa' => $row->cl_hitung_produk_ruahan_sisa,
            'cl_kembalikan_sisa_bahan_pengemas' => $row->cl_kembalikan_sisa_bahan_pengemas,
            'cl_checked_at' => $row->cl_checked_at?->toIso8601String(),
            'cl_checked_by' => $row->cl_checked_by,
            'started_at' => $row->started_at?->toIso8601String(),
            'completed_at' => $row->completed_at?->toIso8601String(),
            'durasi_menit' => $row->durasi_menit,
            'created_by' => $row->created_by,
            'created_by_name' => $row->creator?->name,
            'updated_by' => $row->updated_by,
            'updated_by_name' => $row->updater?->name,
            'rejects_count' => (int) ($row->rejects_count ?? 0),
            'kemasan_items_count' => (int) ($row->kemasan_items_count ?? 0),
            'qc_checks_count' => (int) ($row->qc_checks_count ?? 0),
            'samples_count' => (int) ($row->samples_count ?? 0),
            'qc_records_count' => (int) ($row->qc_records_count ?? 0),
            'handovers_count' => (int) ($row->handovers_count ?? 0),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    protected function aggregateGroups(): array
    {
        return [
            'status' => ['column' => 'status'],
            'jenis_kemasan' => ['column' => 'jenis_kemasan'],
            'mesin_filling' => ['column' => 'mesin_filling'],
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
            'status' => $schema->string()
                ->description('Filter by exact filling status.'),
            'mesin_filling' => $schema->string()
                ->description('Filter by exact filling machine.'),
            'jenis_kemasan' => $schema->string()
                ->description('Filter by exact packaging type.'),
        ];
    }
}
