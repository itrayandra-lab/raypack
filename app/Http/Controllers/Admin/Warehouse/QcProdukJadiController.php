<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Fpdf\QcInspectionPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\KopBatchRecord;
use App\Models\MixingQc;
use App\Models\MixingQcItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * QC Produk Jadi. Satuan QC = batch produksi (t_production_items) x item PO
 * (t_production_po_items.po_item_id -> t_purchase_orders_items), karena satu no batch
 * bisa memuat beberapa produk/netto yang harus dicek masing-masing.
 * Hasil di t_quality_check (type FINISHED_GOOD, context ProductionItem, po_item_id) + t_quality_check_item.
 * Semua query memakai query builder (join), tanpa relasi Eloquent. Tidak mengubah stok gudang.
 */
class QcProdukJadiController extends Controller
{
    /** status t_quality_check => label QC */
    private const LABEL = ['diterima' => 'Release', 'ditolak' => 'Tolak', 'pending' => 'Karantina', 'draft' => 'Check QC', 'revisi' => 'Check QC'];

    /** Tanpa baris QC = Draft; klik Proses QC membuat baris berstatus draft = Check QC. */
    private static function labelFor($qcId, $qcStatus): string
    {
        return $qcId ? (self::LABEL[$qcStatus] ?? 'Check QC') : 'Draft';
    }

    /** Batch produksi x item PO, dengan produk/netto dari item PO dan hasil QC (jika ada). */
    private function base()
    {
        return DB::table('t_production_items as pi')
            ->join('t_production as p', 'pi.production_id', '=', 'p.id')
            ->join('t_production_po_items as ppi', 'ppi.production_id', '=', 'p.id')
            ->join('t_purchase_orders_items as poi', 'poi.id', '=', 'ppi.po_item_id')
            ->leftJoin('m_products as prod', 'prod.id', '=', DB::raw('COALESCE(poi.product_id, p.product_id)'))
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->leftJoin('m_uom as nu', 'nu.id', '=', DB::raw('COALESCE(poi.uom_id, p.uom_id)'))
            ->leftJoin('t_quality_check as qc', function ($j) {
                $j->on('qc.context_id', '=', 'pi.id')
                    ->on('qc.po_item_id', '=', 'ppi.po_item_id')
                    ->where('qc.context_type', MixingQc::CONTEXT_PRODUCTION_ITEM)
                    ->where('qc.type', MixingQc::TYPE_FINISHED_GOOD);
            });
    }

    private static function nettoText($netto, $symbol): string
    {
        if ($netto === null || $netto === '') {
            return '-';
        }

        return trim(rtrim(rtrim(number_format((float) $netto, 3, ',', '.'), '0'), ',') . ' ' . ($symbol ?? ''));
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('qc.produk-jadi.view'), 403);

        if ($request->ajax()) {
            $statusFilter = $request->get('status_filter', 'Draft');
            $q = $this->base()
                ->leftJoin('users as cu', 'qc.checked_by', '=', 'cu.id')
                ->select([
                    'pi.id', 'ppi.po_item_id', 'pi.batch_no', 'pi.created_at',
                    'prod.name as product_name', 'prod.no_bpom', 'b.brand_name',
                    DB::raw('COALESCE(poi.netto, p.netto) as netto_value'), 'nu.symbol as netto_uom',
                    'qc.id as qc_id', 'qc.qc_no', 'qc.status as qc_status',
                    'qc.checked_at', 'cu.name as checker_name',
                ]);

            match ($statusFilter) {
                'Draft' => $q->whereNull('qc.id'),
                'Check QC' => $q->whereIn('qc.status', ['draft', 'revisi']),
                'Karantina' => $q->where('qc.status', 'pending'),
                'Release' => $q->where('qc.status', 'diterima'),
                'Tolak' => $q->where('qc.status', 'ditolak'),
                default => null, // semua
            };

            return DataTables::of($q)
                ->addIndexColumn()
                ->addColumn('qc_info', fn ($r) => '<strong>' . e($r->qc_no ?: '-') . '</strong><br><small class="text-muted">' . e($r->batch_no) . '</small>')
                ->addColumn('produk', function ($r) {
                    $netto = self::nettoText($r->netto_value, $r->netto_uom);
                    $nama = trim(($r->brand_name ? $r->brand_name . ' ' : '') . ($r->product_name ?? '-') . ($netto !== '-' ? ' ' . $netto : ''));

                    return '<strong>' . e($nama) . '</strong>';
                })
                ->addColumn('no_bpom', fn ($r) => e($r->no_bpom ?: '-'))
                ->addColumn('tgl', function ($r) {
                    // Tanggal/checker terisi setelah hasil QC disimpan.
                    if (! $r->checked_at) {
                        return '<span class="text-muted">-</span>';
                    }

                    return '<strong>' . e(Carbon::parse($r->checked_at)->format('d/m/Y')) . '</strong><br><small class="text-muted">' . e($r->checker_name ?? '-') . '</small>';
                })
                ->addColumn('status', function ($r) {
                    $label = self::labelFor($r->qc_id, $r->qc_status);
                    $cls = ['Draft' => 'default', 'Check QC' => 'warning', 'Karantina' => 'info', 'Release' => 'success', 'Tolak' => 'danger'][$label];

                    return '<span class="label label-' . $cls . '">' . strtoupper($label) . '</span>';
                })
                ->addColumn('action', function ($r) {
                    $h = '<div class="btn-group"><button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown"><i class="fa fa-gear"></i> Aksi <span class="caret"></span></button><ul class="dropdown-menu dropdown-menu-right">'
                        . '<li><a href="' . route('warehouse.qc.pj.detail', [$r->id, $r->po_item_id]) . '"><i class="fa fa-file-text-o"></i> Detail</a></li>';
                    if ($r->qc_id && ! in_array($r->qc_status, ['draft', 'revisi'], true)) {
                        $h .= '<li><a href="' . route('warehouse.qc.pj.pdf', [$r->id, $r->po_item_id]) . '" target="_blank" rel="noopener"><i class="fa fa-file-pdf-o"></i> Export PDF</a></li>';
                    }
                    if (auth()->user()->can('qc.process')) {
                        $done = in_array($r->qc_status, ['diterima', 'ditolak'], true);
                        $h .= '<li><a href="' . route('warehouse.qc.pj.proses', [$r->id, $r->po_item_id]) . '">'
                            . ($done ? '<i class="fa fa-edit"></i> Edit' : '<i class="fa fa-flask"></i> Proses QC') . '</a></li>';
                    }

                    return $h . '</ul></div>';
                })
                ->filterColumn('qc_info', fn ($query, $k) => $query->where(fn ($w) => $w->where('qc.qc_no', 'like', "%{$k}%")->orWhere('pi.batch_no', 'like', "%{$k}%")))
                ->filterColumn('produk', fn ($query, $k) => $query->where(fn ($w) => $w->where('prod.name', 'like', "%{$k}%")->orWhere('b.brand_name', 'like', "%{$k}%")))
                ->filterColumn('no_bpom', fn ($query, $k) => $query->where('prod.no_bpom', 'like', "%{$k}%"))
                ->rawColumns(['qc_info', 'produk', 'tgl', 'status', 'action'])
                ->make(true);
        }

        $c = fn () => $this->base();
        $statusCounts = [
            'semua' => $c()->count(),
            'draft' => $c()->whereNull('qc.id')->count(),
            'check_qc' => $c()->whereIn('qc.status', ['draft', 'revisi'])->count(),
            'karantina' => $c()->where('qc.status', 'pending')->count(),
            'release' => $c()->where('qc.status', 'diterima')->count(),
            'tolak' => $c()->where('qc.status', 'ditolak')->count(),
        ];
        $statusFilter = $request->get('status_filter', 'Draft');
        $page = 'QC - Produk Jadi';

        return view('pages.admin.warehouse.qc.finish_goods', compact('page', 'statusCounts', 'statusFilter'));
    }

    /** Satu batch x item PO, dengan produk, brand, netto dan jumlahnya. */
    private function itemRow($id, $poItemId): object
    {
        $row = $this->base()
            ->where('pi.id', $id)->where('ppi.po_item_id', $poItemId)
            ->select([
                'pi.id', 'ppi.po_item_id', 'pi.batch_no', 'pi.production_date', 'pi.expired_date',
                'ppi.qty as qty_value', 'p.production_no',
                'prod.id as product_id', 'prod.name as product_name', 'prod.no_bpom', 'b.brand_name',
                DB::raw('COALESCE(poi.netto, p.netto) as netto_value'), 'nu.symbol as netto_uom',
            ])->first();
        abort_unless($row, 404);

        $row->nama_produk = trim(($row->brand_name ? $row->brand_name . ' ' : '') . ($row->product_name ?? '-'));
        $row->netto_text = self::nettoText($row->netto_value, $row->netto_uom);
        $row->qty_text = rtrim(rtrim(number_format((float) $row->qty_value, 3, ',', '.'), '0'), ',') . ' pcs';
        $row->expired_fmt = $row->expired_date ? Carbon::parse($row->expired_date)->format('m/y') : '-';
        $row->production_fmt = $row->production_date ? Carbon::parse($row->production_date)->format('d/m/Y') : '-';

        return $row;
    }

    /** Baris QC produk jadi untuk batch x item PO (join users untuk checker). */
    private function qcRow($itemId, $poItemId): ?object
    {
        $qc = DB::table('t_quality_check as qc')
            ->leftJoin('users as cu', 'qc.checked_by', '=', 'cu.id')
            ->where('qc.type', MixingQc::TYPE_FINISHED_GOOD)
            ->where('qc.context_type', MixingQc::CONTEXT_PRODUCTION_ITEM)
            ->where('qc.context_id', $itemId)
            ->where('qc.po_item_id', $poItemId)
            ->select('qc.*', 'cu.name as checker_name')
            ->first();
        if (! $qc) {
            return null;
        }

        $qc->tanggal_c = $qc->tanggal ? Carbon::parse($qc->tanggal) : null;
        $qc->checked_c = $qc->checked_at ? Carbon::parse($qc->checked_at) : null;
        $qc->kesimpulan = $qc->note ?: $qc->catatan;

        return $qc;
    }

    /** 8 baris tes + hasil tersimpan (t_quality_check_item). */
    private function testRows(?object $qc, array $defaults = []): array
    {
        $saved = $qc
            ? DB::table('t_quality_check_item')->where('quality_check_id', $qc->id)->get()->keyBy('check_point')
            : collect();

        return array_map(fn ($t) => [
            'tes' => $t,
            'spesifikasi' => ($saved[$t]->standard ?? '') !== '' ? $saved[$t]->standard : ($defaults[$t] ?? ''),
            'hasil' => $saved[$t]->result ?? '',
            'status' => $saved[$t]->status ?? '',
        ], MixingQc::FINISHED_GOOD_TESTS);
    }

    public function proses($id, $poItemId)
    {
        $item = $this->itemRow($id, $poItemId);
        $inspection = $this->qcRow($item->id, $item->po_item_id);

        // Klik Proses QC: Draft -> Check QC (baris QC dibuat dengan status draft).
        if (! $inspection) {
            DB::table('t_quality_check')->insert([
                'type' => MixingQc::TYPE_FINISHED_GOOD,
                'context_type' => MixingQc::CONTEXT_PRODUCTION_ITEM,
                'context_id' => $item->id,
                'po_item_id' => $item->po_item_id,
                'qc_no' => MixingQc::nextStockQcNo('J'),
                'batch_no' => $item->batch_no,
                'product_name' => $item->nama_produk,
                'quantity_sample' => null,
                'uom' => 'pcs',
                'tanggal' => now()->toDateString(),
                'status' => 'draft',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $inspection = $this->qcRow($item->id, $item->po_item_id);
        }

        $qcNo = $inspection->qc_no;
        // Spesifikasi produk jadi (menu Spesifikasi QC) jadi isian awal; tetap bisa diedit.
        $specMap = \App\Models\QcSpecification::specificationMap(\App\Models\QcSpecification::TYPE_FINISHED_GOOD, (int) $item->product_id);
        $testRows = $this->testRows($inspection, $specMap);
        $specMissing = $specMap === [] ? 'Spesifikasi Produk Jadi' : null;
        $page = 'QC - Produk Jadi';

        $cfg = \App\Models\QcSpecification::TYPES[\App\Models\QcSpecification::TYPE_FINISHED_GOOD];
        $fgSpec = \App\Models\QcSpecification::findFor(\App\Models\QcSpecification::TYPE_FINISHED_GOOD, (int) $item->product_id);
        $specCreate = [
            'label' => $cfg['label'],
            'slug' => $cfg['slug'],
            'exists' => (bool) $fgSpec,
            'can_edit' => auth()->user()->can('edit ' . $cfg['permission']),
            'url' => $fgSpec ? route('qc.specifications.update', [$cfg['slug'], $fgSpec->id]) : route('qc.specifications.store', $cfg['slug']),
            'update_base' => route('qc.specifications.update', [$cfg['slug'], '__ID__']),
            'physical_form' => $fgSpec?->physical_form,
            'items' => $fgSpec ? $fgSpec->items()->get(['specification_point', 'specification', 'method'])->keyBy('specification_point')->map(fn ($i) => ['specification' => $i->specification, 'method' => $i->method])->all() : (object) [],
            'key' => 'product_id',
            'id' => (int) $item->product_id,
            'subject' => trim(($item->brand_name ? mb_strtoupper($item->brand_name) . ' ' : '') . \App\Models\QcSpecification::properCase((string) $item->product_name)),
            'points' => \App\Models\QcSpecification::defaultPoints(\App\Models\QcSpecification::TYPE_FINISHED_GOOD),
            'can' => auth()->user()->can('create ' . $cfg['permission']),
        ];

        return view('pages.admin.warehouse.qc.proses_fg', compact('item', 'inspection', 'qcNo', 'testRows', 'page', 'specMissing', 'specCreate'));
    }

    public function detail($id, $poItemId)
    {
        abort_unless(auth()->user()->can('qc.produk-jadi.view'), 403);
        $item = $this->itemRow($id, $poItemId);
        $inspection = $this->qcRow($item->id, $item->po_item_id);
        $testRows = $this->testRows($inspection);
        $page = 'QC - Produk Jadi';

        return view('pages.admin.warehouse.qc.detail_fg', compact('item', 'inspection', 'testRows', 'page'));
    }

    public function update(Request $request, $id, $poItemId)
    {
        $item = $this->itemRow($id, $poItemId);
        $request->validate([
            'status' => 'required|in:Release,Tolak,Karantina',
            'tanggal' => 'nullable|date',
            'tests' => 'nullable|array',
            'tests.*.spesifikasi' => 'nullable|string|max:255',
            'tests.*.hasil' => 'nullable|string|max:255',
            'tests.*.status' => 'nullable|in:sesuai,tidak_sesuai',
            'kesimpulan' => 'nullable|string',
            'qty_sampling' => 'nullable|numeric|min:0',
            'qc_no' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('t_quality_check', 'qc_no')->ignore(optional($this->qcRow($item->id, $item->po_item_id))->id)],
        ]);

        $statusMap = ['Release' => 'diterima', 'Tolak' => 'ditolak', 'Karantina' => 'pending'];
        $tests = (array) $request->input('tests', []);

        DB::transaction(function () use ($request, $item, $tests, $statusMap) {
            $now = now();
            $qc = $this->qcRow($item->id, $item->po_item_id);

            // Pengujian yang sudah punya item tersimpan = edit: perbaikan spesifikasi ikut memperbarui spesifikasi masternya.
            if ($qc && DB::table('t_quality_check_item')->where('quality_check_id', $qc->id)->exists()) {
                $standards = [];
                foreach (MixingQc::FINISHED_GOOD_TESTS as $i => $tes) {
                    $standards[$tes] = $tests[$i]['spesifikasi'] ?? null;
                }
                \App\Models\QcSpecification::syncStandards(\App\Models\QcSpecification::TYPE_FINISHED_GOOD, (int) $item->product_id, null, $standards);
            }

            $fields = [
                'batch_no' => $item->batch_no,
                'product_name' => $item->nama_produk,
                'quantity_sample' => $request->filled('qty_sampling') ? $request->input('qty_sampling') : null,
                'uom' => 'pcs',
                'note' => $request->input('kesimpulan'),
                'tanggal' => $request->input('tanggal') ?: ($qc->tanggal ?? $now->toDateString()),
                'status' => $statusMap[$request->status],
                'checked_by' => Auth::id(),
                'checked_at' => $now,
                'updated_at' => $now,
            ];

            // No. QC bisa diedit manual (default otomatis).
            if ($request->filled('qc_no')) {
                $fields['qc_no'] = trim($request->input('qc_no'));
            }

            if ($qc) {
                DB::table('t_quality_check')->where('id', $qc->id)->update($fields);
                $qcId = $qc->id;
            } else {
                $qcId = DB::table('t_quality_check')->insertGetId($fields + [
                    'type' => MixingQc::TYPE_FINISHED_GOOD,
                    'context_type' => MixingQc::CONTEXT_PRODUCTION_ITEM,
                    'context_id' => $item->id,
                    'po_item_id' => $item->po_item_id,
                    'qc_no' => MixingQc::nextStockQcNo('J'),
                    'created_at' => $now,
                ]);
            }

            foreach (MixingQc::FINISHED_GOOD_TESTS as $i => $tes) {
                $vals = [
                    'standard' => MixingQcItem::clean($tests[$i]['spesifikasi'] ?? null),
                    'result' => MixingQcItem::clean($tests[$i]['hasil'] ?? null),
                    'status' => in_array($tests[$i]['status'] ?? null, ['sesuai', 'tidak_sesuai'], true) ? $tests[$i]['status'] : null,
                    'updated_at' => $now,
                ];
                $where = ['quality_check_id' => $qcId, 'check_point' => $tes];

                // Poin tanpa standar, hasil, dan status tidak disimpan (yang lama ikut dibuang).
                if (MixingQcItem::isBlank($vals['standard'], $vals['result'], $vals['status'])) {
                    DB::table('t_quality_check_item')->where($where)->delete();
                    continue;
                }
                if (DB::table('t_quality_check_item')->where($where)->exists()) {
                    DB::table('t_quality_check_item')->where($where)->update($vals);
                } else {
                    DB::table('t_quality_check_item')->insert($where + $vals + ['created_at' => $now]);
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Hasil QC batch ' . $item->batch_no . ' (' . $item->nama_produk . ' ' . $item->netto_text . ') berhasil disimpan (' . $request->status . ').']);
    }

    public function pdf($id, $poItemId)
    {
        abort_unless(auth()->user()->can('qc.produk-jadi.view'), 403);
        $item = $this->itemRow($id, $poItemId);
        $row = DB::table('t_quality_check')
            ->where('type', MixingQc::TYPE_FINISHED_GOOD)
            ->where('context_type', MixingQc::CONTEXT_PRODUCTION_ITEM)
            ->where('context_id', $item->id)
            ->where('po_item_id', $item->po_item_id)
            ->first();
        abort_unless($row, 404, 'Pemeriksaan belum disimpan.');

        // FPDF butuh objek MixingQc (+ item); dibentuk dari hasil query, bukan relasi Eloquent.
        $inspection = (new MixingQc)->newFromBuilder((array) $row);
        $items = DB::table('t_quality_check_item')->where('quality_check_id', $row->id)->get()
            ->map(fn ($r) => (new MixingQcItem)->newFromBuilder((array) $r));
        // Standar kosong dilengkapi dari Spesifikasi Produk Jadi (hanya untuk cetak, tidak disimpan).
        $specMap = \App\Models\QcSpecification::specificationMap(\App\Models\QcSpecification::TYPE_FINISHED_GOOD, (int) $item->product_id);
        $items->each(function ($it) use ($specMap) {
            if (trim((string) $it->standard) === '' && ! empty($specMap[$it->check_point])) {
                $it->standard = $specMap[$it->check_point];
            }
        });
        $inspection->setRelation('items', $items);

        // Kop dokumen (relasi penandatangan dipakai class FPDF).
        $findKop = fn (string $type) => KopBatchRecord::with(['preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'])
            ->where('is_active', true)->where('type', $type)->latest()->first();
        $kop = $findKop('finished_good_testing_record') ?? $findKop('ruahan_testing_record');

        $rows = [
            'Nama Merk' => $item->brand_name ?: '-',
            'Nama Produk' => $item->product_name ?: '-',
            'No. Batch' => $item->batch_no,
            'No. QC' => $row->qc_no ?? '-',
            'Jumlah Barang' => $row->quantity_sample !== null ? trim(rtrim(rtrim(number_format((float) $row->quantity_sample, 3, ',', '.'), '0'), ',') . ' pcs') : '-',
            'Tanggal Terima' => $row->tanggal ? Carbon::parse($row->tanggal)->format('d/m/Y') : '-',
        ];

        $pdf = new QcInspectionPrintFpdf(null, $inspection, $kop, auth()->user(), $rows);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('download') ? 'attachment' : 'inline') . '; filename="' . $pdf->getFilename() . '"',
        ]);
    }
}
