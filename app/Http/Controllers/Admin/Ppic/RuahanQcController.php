<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\MixingQc;
use App\Models\MixingQcItem;
use App\Models\MixingQcItemRecord;
use App\Models\MixingQcRecord;
use App\Models\MixingQcVisco;
use App\Models\ProductionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

/**
 * Checking Ruahan — mandiri (batch baru), pakai tabel mixing-qc existing.
 * Penanda record ruahan: t_quality_check.type = 'BULK'.
 */
class RuahanQcController extends Controller
{
    public const POINTS = [
        'Warna',
        'Bentuk Sediaan',
        'Bau',
        'pH',
        'Viscositas',
        'Berat Jenis',
        'Homogenitas',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.create', 'qc.ruahan.edit', 'qc.ruahan.import', 'qc.ruahan.export']), 403);

        // Joblist QC ruahan: setiap no batch produksi (PPIC > Produksi) otomatis tampil sebagai Draft
        // sampai ada record t_quality_check type BULK. Satu baris per no batch.
        $listQuery = function () {
            return DB::table('t_production_items as pi')
                ->joinSub(
                    DB::table('t_production_items')->whereNotNull('batch_no')->where('batch_no', '!=', '')->selectRaw('MIN(id) as id')->groupBy('batch_no'),
                    'm',
                    'm.id', '=', 'pi.id'
                )
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('t_quality_check as q', function ($j) {
                    $j->on('q.batch_no', '=', 'pi.batch_no')->where('q.type', 'BULK');
                })
                ->leftJoin('users as cu', 'q.checked_by', '=', 'cu.id');
        };
        $applyStatus = function ($query, string $status) {
            if ($status === 'draft') {
                $query->where(fn ($w) => $w->whereNull('q.id')->orWhere('q.status', 'draft'));
            } elseif ($status !== 'all') {
                $query->where('q.status', $status);
            }

            return $query;
        };

        if ($request->ajax()) {
            $statusFilter = $request->get('status', 'all');

            $query = $applyStatus($listQuery(), $statusFilter)
                ->select([
                    'pi.id as pi_id', 'pi.batch_no', 'prod.name as product_name', 'b.brand_name',
                    'q.id as qc_id', 'q.qc_no', 'q.status as qc_status', 'q.tanggal', 'q.checked_at',
                    'q.product_name as qc_product_name', 'cu.name as checker_name',
                ])
                ->orderByDesc('pi.id');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('qc_info', fn ($r) => '<strong>' . e($r->qc_no ?: '-') . '</strong><br><small class="text-muted">' . e($r->batch_no) . '</small>')
                ->addColumn('produk', function ($r) {
                    $nama = $r->qc_product_name ?: trim(($r->brand_name ? $r->brand_name . ' ' : '') . ($r->product_name ?? '-'));

                    return '<strong>' . e($nama) . '</strong>';
                })
                ->addColumn('tgl', function ($r) {
                    if (! $r->qc_id) {
                        return '<span class="text-muted">-</span>';
                    }
                    $tgl = $r->tanggal ? \Carbon\Carbon::parse($r->tanggal)->format('d/m/Y') : ($r->checked_at ? \Carbon\Carbon::parse($r->checked_at)->format('d/m/Y H:i') : '-');

                    return '<strong>' . e($tgl) . '</strong><br><small class="text-muted">' . e($r->checker_name ?? '-') . '</small>';
                })
                ->addColumn('status', function ($r) {
                    $status = $r->qc_id ? $r->qc_status : 'draft';
                    $map = [
                        'draft' => 'label-default',
                        'pending' => 'label-info',
                        'diterima' => 'label-success',
                        'revisi' => 'label-warning',
                        'ditolak' => 'label-danger',
                    ];

                    return '<span class="label ' . ($map[$status] ?? 'label-default') . '">' . strtoupper($status) . '</span>';
                })
                ->addColumn('action', function ($r) {
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown"><i class="fa fa-gear"></i> Aksi <span class="caret"></span></button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';

                    // Belum ada record: joblist Draft -> tinggal Proses QC (form batch sudah terisi).
                    if (! $r->qc_id) {
                        $btn .= '<li><a href="' . route('ppic.ruahan-qc.batch-detail', ['batch_no' => $r->batch_no]) . '"><i class="fa fa-file-text-o"></i> Detail</a></li>';
                        $btn .= '<li><a href="' . route('ppic.ruahan-qc.batch-pdf', ['batch_no' => $r->batch_no]) . '" target="_blank"><i class="fa fa-file-pdf-o"></i> Export PDF</a></li>';
                        if (auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.create'])) {
                            $btn .= '<li><a href="' . route('ppic.ruahan-qc.create', ['batch_no' => $r->batch_no]) . '"><i class="fa fa-flask"></i> Proses QC</a></li>';
                        }

                        return $btn . '</ul></div>';
                    }

                    $btn .= '<li><a href="' . route('ppic.ruahan-qc.show', $r->qc_id) . '"><i class="fa fa-file-text-o"></i> Detail</a></li>';
                    $btn .= '<li><a href="' . route('ppic.ruahan-qc.pdf', $r->qc_id) . '" target="_blank"><i class="fa fa-file-pdf-o"></i> Export PDF</a></li>';
                    if (auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.edit'])) {
                        $btn .= '<li><a href="' . route('ppic.ruahan-qc.edit', $r->qc_id) . '"><i class="fa fa-edit"></i> ' . ($r->qc_status === 'draft' ? 'Proses QC' : 'Edit') . '</a></li>';
                        $btn .= '<li><a href="' . route('ppic.ruahan-qc.recheck', $r->qc_id) . '"><i class="fa fa-refresh"></i> Cek Ulang</a></li>';
                        $btn .= '<li class="divider"></li>';
                        $btn .= '<li><a href="#" class="btn-delete-ruahan text-danger" data-url="' . route('ppic.ruahan-qc.destroy', $r->qc_id) . '" data-name="' . e(($r->qc_no ?: '-') . ' / ' . $r->batch_no) . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }
                    $btn .= '</ul></div>';

                    return $btn;
                })
                ->filterColumn('qc_info', fn ($q, $k) => $q->where(fn ($w) => $w->where('q.qc_no', 'like', "%{$k}%")->orWhere('pi.batch_no', 'like', "%{$k}%")))
                ->filterColumn('produk', fn ($q, $k) => $q->where(fn ($w) => $w->where('q.product_name', 'like', "%{$k}%")->orWhere('prod.name', 'like', "%{$k}%")->orWhere('b.brand_name', 'like', "%{$k}%")))
                ->rawColumns(['qc_info', 'produk', 'tgl', 'status', 'action'])
                ->make(true);
        }

        $statusFilter = $request->get('status', 'all');
        $statusCounts = [
            'all' => $listQuery()->count(),
            'draft' => $applyStatus($listQuery(), 'draft')->count(),
            'pending' => $applyStatus($listQuery(), 'pending')->count(),
            'diterima' => $applyStatus($listQuery(), 'diterima')->count(),
            'revisi' => $applyStatus($listQuery(), 'revisi')->count(),
            'ditolak' => $applyStatus($listQuery(), 'ditolak')->count(),
        ];

        $page = 'QC - Checking Ruahan';
        return view('pages.admin.ppic.ruahan_qc.index', compact('page', 'statusCounts', 'statusFilter'));
    }

    /** Export PDF batch Draft (belum dicek): lembar kosong berisi data batch, siap diisi. */
    public function batchPdf(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.export']), 403);

        $batchNo = trim((string) $request->query('batch_no'));
        $existing = MixingQc::where('type', 'BULK')->where('batch_no', $batchNo)->first();
        if ($existing) {
            return redirect()->route('ppic.ruahan-qc.pdf', $existing->id);
        }

        $batch = $this->batchesBaseQuery()->where('pi.batch_no', $batchNo)->first();
        abort_unless($batch, 404);

        $kop = \App\Models\KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces',
        ])->where('is_active', true)->where('type', 'ruahan_testing_record')->latest()->first();

        // Record sementara (tidak disimpan) agar layout PDF sama dengan hasil QC.
        $qc = new MixingQc([
            'type' => 'BULK',
            'batch_no' => $batchNo,
            'product_name' => $batch->product_name,
            'qc_round' => 1,
            'status' => 'draft',
        ]);
        $qc->setRelation('items', collect());

        $info = [
            'brand' => $batch->brand_name ?? '-',
            'product' => $batch->product_name ?? '-',
            'bentuk' => '-',
            'quantity' => '-',
            'tanggal' => '-',
            'visco_standar' => "Rotor : -\nRevs : -\nAngel : -\nVisko : -",
        ];

        $pdf = new \App\Fpdf\RuahanQcPrintFpdf($qc, $kop, $info, collect(), collect(), auth()->user(), array_values(array_diff(self::POINTS, ['Bentuk Sediaan'])));
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="QC_Ruahan_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $batchNo) . '.pdf"',
        ]);
    }

    /** Detail batch yang belum dicek (Draft): informasi batch produksi + tombol Proses QC. */
    public function batchDetail(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.create', 'qc.ruahan.edit', 'qc.ruahan.import', 'qc.ruahan.export']), 403);

        $batchNo = trim((string) $request->query('batch_no'));
        $existing = MixingQc::where('type', 'BULK')->where('batch_no', $batchNo)->first();
        if ($existing) {
            return redirect()->route('ppic.ruahan-qc.show', $existing->id);
        }

        $batch = DB::table('t_production_items as pi')
            ->join('t_production as p', 'pi.production_id', '=', 'p.id')
            ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->leftJoin('t_ppic_material_check as c', 'p.check_id', '=', 'c.id')
            ->leftJoin('t_formula as f1', 'p.formula_id', '=', 'f1.id')
            ->leftJoin('t_formula as f2', 'c.formula_id', '=', 'f2.id')
            ->where('pi.batch_no', $batchNo)
            ->orderBy('pi.id')
            ->select([
                'pi.batch_no', 'pi.production_date', 'pi.expired_date', 'p.production_no',
                'prod.name as product_name', 'b.brand_name', 'prod.no_bpom',
                DB::raw('COALESCE(f1.formula_no, f2.formula_no) as formula_no'),
            ])->first();
        abort_unless($batch, 404);

        $page = 'QC - Checking Ruahan';

        return view('pages.admin.ppic.ruahan_qc.batch_detail', compact('page', 'batch'));
    }

    public function create()
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.create']), 403);

        // Dari joblist Draft (?batch_no=...): batch sudah terisi; bila record sudah ada, lanjut ke edit.
        $prefill = trim((string) request('batch_no'));
        if ($prefill !== '') {
            $existing = MixingQc::where('type', 'BULK')->where('batch_no', $prefill)->first();
            if ($existing) {
                return redirect()->route('ppic.ruahan-qc.edit', $existing->id);
            }
        }

        $page = 'QC - Checking Ruahan';
        $qcNo = $this->generateQcNo();
        $ruahan = null;
        $points = self::POINTS;
        $mode = 'create';
        $selectedOption = $this->batchOption(old('batch_no', $prefill !== '' ? $prefill : null));
        return view('pages.admin.ppic.ruahan_qc.form', compact('page', 'qcNo', 'ruahan', 'points', 'selectedOption', 'mode'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.create']), 403);

        $request->validate([
            'qc_no' => ['required', 'string', 'max:50', Rule::unique('t_quality_check', 'qc_no')],
            'batch_no' => ['required', 'string', 'max:100', Rule::exists('t_production_items', 'batch_no'), Rule::unique('t_quality_check', 'batch_no')->where('type', 'BULK')],
            'product_name' => 'required|string|max:255',
            'quantity_sample' => 'nullable|numeric|min:0',
            'uom' => 'nullable|string|max:50',
            'kondisi' => 'nullable|string|max:255',
            'aging' => 'nullable|string|max:255',
            'treatment' => 'nullable|string|max:255',
            'note' => 'nullable|string',
            'catatan' => 'nullable|string',
            'tanggal' => 'nullable|date',
            'status' => 'required|in:draft,pending,diterima,revisi,ditolak',
            'items' => 'nullable|array',
            'items.*.point_pengecekan' => 'required|string',
            'items.*.standar' => 'nullable|string',
            'items.*.hasil' => 'nullable|string',
            'items.*.status' => 'nullable|in:sesuai,tidak_sesuai',
        ]);

        $isFinal = ! in_array($request->status, ['draft', 'pending']);

        $qc = MixingQc::create([
            ...MixingQc::bulkContext((string) $request->batch_no),
            'qc_round' => 1,
            'qc_no' => trim($request->qc_no),
            'batch_no' => $request->batch_no,
            'product_name' => $request->product_name,
            'quantity_sample' => $request->quantity_sample,
            'uom' => $request->uom,
            'kondisi' => $request->kondisi,
            'aging' => $request->aging,
            'treatment' => $request->treatment,
            'note' => $request->note,
            'catatan' => $request->catatan,
            'tanggal' => $request->tanggal ?: null,
            'status' => $request->status,
            'checked_by' => $isFinal ? Auth::id() : null,
            'checked_at' => $isFinal ? now() : null,
        ]);

        $this->saveItems($qc, $request);

        return redirect()->route('ppic.ruahan-qc.show', $qc->id)->with('success', 'Record ruahan berhasil disimpan.');
    }

    public function show(MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.create', 'qc.ruahan.edit', 'qc.ruahan.import', 'qc.ruahan.export']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        $ruahanQc->load(['checker', 'items']);
        $this->fillStandardsFromSpec($ruahanQc, $this->batchSpecMap((string) $ruahanQc->batch_no));
        $page = 'QC - Checking Ruahan';
        $points = self::POINTS;
        // Visco dikelompokkan per round (header id + round); terkini = round header.
        $viscoByRound = MixingQcVisco::where('quality_check_id', $ruahanQc->id)
            ->orderBy('id')->get()->groupBy('qc_round');
        $currentVisco = $viscoByRound[$ruahanQc->qc_round] ?? collect();
        $ruahanQc->items->each(fn ($it) => $it->setRelation(
            'viscoSamples',
            $currentVisco->where('quality_check_item_id', $it->id)->values()
        ));
        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };
        $qcHistory = MixingQcRecord::with(['items', 'checker'])
            ->where('type', 'BULK')
            ->where('batch_no', $ruahanQc->batch_no)
            ->orderBy('qc_round')
            ->get();
        $batchItem = ProductionItem::with(['production.formula', 'production.check.formula'])
            ->where('batch_no', $ruahanQc->batch_no)->first();
        $formulaNo = $batchItem?->production?->formula?->formula_no
            ?? $batchItem?->production?->check?->formula?->formula_no ?? '-';
        return view('pages.admin.ppic.ruahan_qc.show', compact('page', 'points', 'qcHistory', 'fmt', 'viscoByRound', 'formulaNo') + ['ruahan' => $ruahanQc]);
    }

    public function edit(MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.edit']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        $ruahanQc->load(['items']);
        $ruahanQc->items->each(function ($it) use ($ruahanQc) {
            $it->setRelation(
                'viscoSamples',
                MixingQcVisco::where('quality_check_id', $ruahanQc->id)
                    ->where('qc_round', $ruahanQc->qc_round)
                    ->where('quality_check_item_id', $it->id)
                    ->orderBy('id')->get()
            );
        });
        $page = 'QC - Checking Ruahan';
        $points = self::POINTS;
        $mode = 'edit';
        $selectedOption = $this->batchOption(old('batch_no', $ruahanQc->batch_no));
        return view('pages.admin.ppic.ruahan_qc.form', compact('page', 'points', 'mode') + ['ruahan' => $ruahanQc, 'qcNo' => $ruahanQc->qc_no, 'selectedOption' => $selectedOption, 'specMap' => $this->batchSpecMap((string) $ruahanQc->batch_no)]);
    }

    public function update(Request $request, MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.edit']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        $request->validate([
            'qc_no' => ['required', 'string', 'max:50', Rule::unique('t_quality_check', 'qc_no')->ignore($ruahanQc->id)],
            'batch_no' => ['required', 'string', 'max:100', Rule::exists('t_production_items', 'batch_no'), Rule::unique('t_quality_check', 'batch_no')->where('type', 'BULK')->ignore($ruahanQc->id)],
            'product_name' => 'required|string|max:255',
            'quantity_sample' => 'nullable|numeric|min:0',
            'uom' => 'nullable|string|max:50',
            'kondisi' => 'nullable|string|max:255',
            'aging' => 'nullable|string|max:255',
            'treatment' => 'nullable|string|max:255',
            'note' => 'nullable|string',
            'catatan' => 'nullable|string',
            'tanggal' => 'nullable|date',
            'status' => 'required|in:draft,pending,diterima,revisi,ditolak',
            'items' => 'nullable|array',
            'items.*.point_pengecekan' => 'required|string',
            'items.*.standar' => 'nullable|string',
            'items.*.hasil' => 'nullable|string',
            'items.*.status' => 'nullable|in:sesuai,tidak_sesuai',
        ]);

        $isFinal = ! in_array($request->status, ['draft', 'pending']);

        $oldBatch = $ruahanQc->batch_no;
        $newQcNo = trim($request->qc_no);

        // Arsip riwayat round mengikuti No. QC (dan batch) yang baru.
        MixingQcRecord::where('type', 'BULK')->where('batch_no', $oldBatch)
            ->update(['qc_no' => $newQcNo, 'batch_no' => $request->batch_no, 'context_id' => MixingQc::bulkContext((string) $request->batch_no)['context_id']]);

        $ruahanQc->update([
            'qc_no' => $newQcNo,
            'batch_no' => $request->batch_no,
            'context_id' => MixingQc::bulkContext((string) $request->batch_no)['context_id'],
            'product_name' => $request->product_name,
            'quantity_sample' => $request->quantity_sample,
            'uom' => $request->uom,
            'kondisi' => $request->kondisi,
            'aging' => $request->aging,
            'treatment' => $request->treatment,
            'note' => $request->note,
            'catatan' => $request->catatan,
            'tanggal' => $request->tanggal ?: null,
            'status' => $request->status,
            'checked_by' => $isFinal ? Auth::id() : $ruahanQc->checked_by,
            'checked_at' => $isFinal ? now() : $ruahanQc->checked_at,
        ]);

        // Edit = perbaikan tanpa arsip: ganti visco round berjalan (histori round lain utuh).
        // Hanya diganti bila form benar-benar mengirim sampel baru; tanpa itu sampel lama dipertahankan.
        if ($request->filled('visco_samples')) {
            MixingQcVisco::where('quality_check_id', $ruahanQc->id)->where('qc_round', $ruahanQc->qc_round)->delete();
        }

        $this->syncItemsInPlace($ruahanQc, $request);
        $this->syncSpecFromRequest($ruahanQc, $request);

        return redirect()->route('ppic.ruahan-qc.show', $ruahanQc->id)->with('success', 'Record ruahan berhasil diperbarui.');
    }

    /**
     * Standar dari Spesifikasi Produk Ruahan (produk + formulasi batch), kunci memakai nama poin pengecekan
     * (Viscositas, Torq/Angle, Bentuk Sediaan). Dipakai sebagai cadangan bila standar tersimpan di QC kosong.
     */
    private function batchSpecMap(string $batchNo): array
    {
        $item = ProductionItem::with(['production.formula', 'production.check.formula'])->where('batch_no', $batchNo)->first();
        $prod = $item?->production;
        $productId = (int) ($prod?->product_id ?? $prod?->check?->product_id);
        $formulaId = (int) ($prod?->formula_id ?? $prod?->check?->formula_id) ?: null;
        if (! $productId) {
            return [];
        }

        $pointMap = ['Viskositas' => 'Viscositas', 'Viscosity' => 'Viscositas', 'Bentuk' => 'Bentuk Sediaan', 'Angel' => 'Torq/Angle', 'Angle' => 'Torq/Angle'];
        $spec = [];
        foreach (\App\Models\QcSpecification::specificationMap(\App\Models\QcSpecification::TYPE_BULK, $productId, $formulaId) as $point => $value) {
            $key = $pointMap[$point] ?? $point;
            $spec[$key] = $key === 'Viscositas' ? self::normalizeValue('Viscositas', 'standar', $value) : $value;
        }

        return $spec;
    }

    private function formulaSpecificationMap(?\App\Models\FormulaSpecification $source): array
    {
        $value = static function ($value): string {
            $value = trim((string) ($value ?? ''));

            return $value === '-' ? '' : $value;
        };

        return [
            'Warna' => $value($source?->color),
            'Bentuk Sediaan' => $value($source?->form_types),
            'Bau' => $value($source?->odor),
            'pH' => $value($source?->ph_standard),
            'Rotor' => $value($source?->viscosity_standard_rotor),
            'Revs' => $value($source?->revs_standard),
            'Angel' => $value($source?->angle_standard),
            'Viscositas' => self::normalizeValue('Viscositas', 'standar', $value($source?->range_standard)),
            'Berat Jenis' => $value($source?->density_standard),
            'Homogenitas' => $value($source?->homogeneity),
        ];
    }

    /** Perbaikan standar saat edit pengujian ruahan memperbarui Spesifikasi Produk Ruahan (produk + formulasi batch). */
    private function syncSpecFromRequest(MixingQc $qc, Request $request): void
    {
        $item = ProductionItem::with(['production.formula', 'production.check.formula'])->where('batch_no', $qc->batch_no)->first();
        $prod = $item?->production;
        $productId = (int) ($prod?->product_id ?? $prod?->check?->product_id);
        $formulaId = (int) ($prod?->formula_id ?? $prod?->check?->formula_id) ?: null;
        if (! $productId) {
            return;
        }

        $toSpecPoint = ['Viscositas' => 'Viskositas', 'Torq/Angle' => 'Angel'];
        $standards = [];
        foreach ((array) $request->input('items', []) as $row) {
            $point = $row['point_pengecekan'] ?? null;
            if ($point) {
                $standards[$toSpecPoint[$point] ?? $point] = self::normalizeValue($point, 'standar', $row['standar'] ?? null);
            }
        }
        foreach ((array) $request->input('visco_std', []) as $point => $value) {
            $standards[$toSpecPoint[$point] ?? $point] = $value;
        }
        unset($standards['Viskositas']);
        $viscoRow = collect((array) $request->input('items', []))->firstWhere('point_pengecekan', 'Viscositas');
        if (! empty($viscoRow['standar'])) {
            $standards['Viskositas'] = $viscoRow['standar'];
        }

        \App\Models\QcSpecification::syncStandards(\App\Models\QcSpecification::TYPE_BULK, $productId, $formulaId, $standards);
    }

    /** Isi standar kosong pada item (hanya di memori, tidak disimpan) dari spesifikasi ruahan. */
    private function fillStandardsFromSpec(MixingQc $qc, array $specMap): void
    {
        foreach ($qc->items as $item) {
            if (trim((string) $item->standard) === '' && ! empty($specMap[$item->check_point])) {
                $item->standard = $specMap[$item->check_point];
            }
        }
    }

    /**
     * Export PDF hasil QC ruahan. Header dari Kop Batch Record tipe Catatan Pengujian Produk Ruahan,
     * tanda tangan QC dari user yang mengexport.
     */
    public function pdf(MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.export']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        // Kop: Kop Batch Record aktif bertipe "Catatan Pengujian Produk Ruahan".
        $kop = \App\Models\KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces',
        ])->where('is_active', true)->where('type', 'ruahan_testing_record')->latest()->first();

        $ruahanQc->load('items');
        $specMap = $this->batchSpecMap((string) $ruahanQc->batch_no);
        $this->fillStandardsFromSpec($ruahanQc, $specMap);

        // Baris visco round terkini (sama seperti halaman detail), dikelompokkan per item.
        $viscoByItem = MixingQcVisco::where('quality_check_id', $ruahanQc->id)
            ->where('qc_round', $ruahanQc->qc_round)
            ->orderBy('id')
            ->get()
            ->groupBy('quality_check_item_id');

        $batch = $this->batchesBaseQuery()->where('pi.batch_no', $ruahanQc->batch_no)->first();
        // Bentuk Sediaan di header = standar (spesifikasi) poin Bentuk Sediaan pada QC ini; poin itu tidak dicetak di tabel.
        $bentukItem = $ruahanQc->items->firstWhere('check_point', 'Bentuk Sediaan')
            ?? $ruahanQc->items->firstWhere('check_point', 'Bentuk');
        $bentuk = trim((string) $bentukItem?->standard) !== '' ? trim((string) $bentukItem->standard) : trim((string) $bentukItem?->result);
        if ($bentuk === '') {
            $bentuk = trim((string) ($specMap['Bentuk Sediaan'] ?? ''));
        }
        $pdfPoints = array_values(array_diff(self::POINTS, ['Bentuk Sediaan']));

        // Standar viskositas (Rotor, Revs, Angel, Visko) dari standar tersimpan tiap poin (sama dengan halaman detail).
        $standarOf = function (string $point) use ($ruahanQc, $specMap) {
            $value = trim((string) $ruahanQc->items->firstWhere('check_point', $point)?->standard);
            if ($value === '') {
                $value = trim((string) ($specMap[$point] ?? ''));
            }

            return $value !== '' ? $value : '-';
        };
        $viscoStandar = implode("\n", [
            'Rotor : ' . $standarOf('Rotor'),
            'Revs : ' . $standarOf('Revs'),
            'Angel : ' . $standarOf('Torq/Angle'),
            'Visko : ' . ($standarOf('Viscositas') === '-' ? '-' : $standarOf('Viscositas') . ' mPa.s'),
        ]);

        $info = [
            'brand' => $batch->brand_name ?? '-',
            'product' => $batch->product_name ?? $ruahanQc->product_name ?? '-',
            'bentuk' => $bentuk ?: '-',
            'quantity' => $ruahanQc->quantity_sample !== null
                ? trim(number_format((float) $ruahanQc->quantity_sample, 0, ',', '.') . ' ' . ($ruahanQc->uom ?? ''))
                : '-',
            'tanggal' => ($ruahanQc->tanggal ?? $ruahanQc->created_at)?->format('d/m/Y') ?? '-',
            'visco_standar' => $viscoStandar,
        ];

        $pdf = new \App\Fpdf\RuahanQcPrintFpdf($ruahanQc, $kop, $info, $ruahanQc->items, $viscoByItem, auth()->user(), $pdfPoints);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    /**
     * Form cek ulang: header/batch dikunci, yang diubah hanya poin cek (+keputusan).
     */
    public function recheck(MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.edit']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        $ruahanQc->load(['items.viscoSamples']);
        $page = 'QC - Checking Ruahan';
        $points = self::POINTS;
        $mode = 'recheck';
        $selectedOption = $this->batchOption($ruahanQc->batch_no);

        // Form cek ulang = input fresh cek ke-2 dst: hasil + status poin dikosongkan
        // (standar referensi tetap), visco dikosongkan, field header dikosongkan.
        // Hanya tampilan (in-memory, tanpa save); arsip cek sebelumnya tetap utuh di DB.
        $ruahanQc->setRelation('items', $ruahanQc->items->map(function ($it) {
            $it->result = null;
            $it->status = null;
            $it->setRelation('viscoSamples', collect());
            return $it;
        }));
        foreach (['quantity_sample', 'uom', 'kondisi', 'aging', 'treatment', 'note', 'catatan'] as $field) {
            $ruahanQc->$field = null;
        }
        $ruahanQc->status = 'draft';

        return view('pages.admin.ppic.ruahan_qc.form', compact('page', 'points', 'mode', 'selectedOption') + ['ruahan' => $ruahanQc, 'qcNo' => $ruahanQc->qc_no, 'specMap' => $this->batchSpecMap((string) $ruahanQc->batch_no)]);
    }

    /**
     * Simpan cek ulang: hasil cek saat ini diarsipkan ke record (round+1),
     * lalu baris t_mixing_qc_item yang sama di-update dengan hasil baru.
     */
    public function storeRecheck(Request $request, MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.edit']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        $request->validate([
            'quantity_sample' => 'nullable|numeric|min:0',
            'uom' => 'nullable|string|max:50',
            'kondisi' => 'nullable|string|max:255',
            'aging' => 'nullable|string|max:255',
            'treatment' => 'nullable|string|max:255',
            'note' => 'nullable|string',
            'catatan' => 'nullable|string',
            'tanggal' => 'nullable|date',
            'status' => 'required|in:draft,pending,diterima,revisi,ditolak',
            'items' => 'nullable|array',
            'items.*.point_pengecekan' => 'required|string',
            'items.*.standar' => 'nullable|string',
            'items.*.hasil' => 'nullable|string',
            'items.*.status' => 'nullable|in:sesuai,tidak_sesuai',
        ]);

        $ruahanQc->load('items');

        // Round yang diarsipkan = posisi cek saat ini; header naik ke round berikutnya.
        $maxRecordRound = MixingQcRecord::where('type', 'BULK')->where('batch_no', $ruahanQc->batch_no)->max('qc_round') ?? 0;
        $archiveRound = max($ruahanQc->qc_round, $maxRecordRound + 1);
        $newRound = $archiveRound + 1;

        $record = MixingQcRecord::create([
            ...MixingQc::bulkContext((string) $ruahanQc->batch_no),
            'qc_round' => $archiveRound,
            'qc_no' => $ruahanQc->qc_no,
            'batch_no' => $ruahanQc->batch_no,
            'product_name' => $ruahanQc->product_name,
            'quantity_sample' => $ruahanQc->quantity_sample,
            'uom' => $ruahanQc->uom,
            'kondisi' => $ruahanQc->kondisi,
            'aging' => $ruahanQc->aging,
            'treatment' => $ruahanQc->treatment,
            'note' => $ruahanQc->note,
            'catatan' => $ruahanQc->catatan,
            'tanggal' => $ruahanQc->tanggal,
            'status' => $ruahanQc->status,
            'checked_by' => $ruahanQc->checked_by,
            'checked_at' => $ruahanQc->checked_at,
        ]);

        foreach ($ruahanQc->items as $oldItem) {
            MixingQcItemRecord::create([
                'mixing_qc_record_id' => $record->id,
                'point_pengecekan' => $oldItem->check_point,
                'standar' => $oldItem->standard,
                'hasil' => $oldItem->result,
                'status' => $oldItem->status,
            ]);
        }

        $isFinal = ! in_array($request->status, ['draft', 'pending']);

        $ruahanQc->update([
            'qc_round' => $newRound,
            'quantity_sample' => $request->quantity_sample,
            'uom' => $request->uom,
            'kondisi' => $request->kondisi,
            'aging' => $request->aging,
            'treatment' => $request->treatment,
            'note' => $request->note,
            'catatan' => $request->catatan,
            'tanggal' => $request->tanggal ?: null,
            'status' => $request->status,
            'checked_by' => $isFinal ? Auth::id() : $ruahanQc->checked_by,
            'checked_at' => $isFinal ? now() : $ruahanQc->checked_at,
        ]);

        $this->syncItemsInPlace($ruahanQc, $request);
        $this->syncSpecFromRequest($ruahanQc, $request);

        return redirect()->route('ppic.ruahan-qc.show', $ruahanQc->id)->with('success', 'Hasil cek ulang berhasil disimpan. Hasil sebelumnya tersimpan di riwayat.');
    }

    /**
     * Hapus seluruh hasil checking ruahan: header, poin, visco semua round,
     * dan arsip riwayat semua round untuk batch tersebut.
     */
    public function destroy(MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.edit']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        $qcNo = $ruahanQc->qc_no;

        DB::transaction(function () use ($ruahanQc) {
            $records = MixingQcRecord::where('type', 'BULK')->where('batch_no', $ruahanQc->batch_no)->get();
            MixingQcItemRecord::whereIn('mixing_qc_record_id', $records->pluck('id'))->delete();
            MixingQcRecord::whereIn('id', $records->pluck('id'))->delete();

            MixingQcVisco::where('quality_check_id', $ruahanQc->id)->delete();
            MixingQcItem::where('quality_check_id', $ruahanQc->id)->delete();
            $ruahanQc->delete();
        });

        return response()->json(['success' => true, 'message' => "Checking ruahan {$qcNo} beserta seluruh round berhasil dihapus."]);
    }

    /**
     * Hapus round berjalan (mis. round 2) dan kembalikan header ke round sebelumnya (round 1)
     * dari arsip t_mixing_qc_record. Hanya bisa jika ada riwayat.
     */
    public function destroyRound(MixingQc $ruahanQc)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.edit']), 403);
        abort_if($ruahanQc->type !== 'BULK', 404);

        $record = MixingQcRecord::with('items')
            ->where('type', 'BULK')
            ->where('batch_no', $ruahanQc->batch_no)
            ->orderByDesc('qc_round')
            ->first();

        if (! $record) {
            return back()->with('error', 'Tidak ada round sebelumnya. Hapus seluruh record dari daftar jika ingin menghilangkannya.');
        }

        $deletedRound = $ruahanQc->qc_round;

        DB::transaction(function () use ($ruahanQc, $record) {
            // Buang visco round yang dihapus (visco round sebelumnya tetap utuh).
            MixingQcVisco::where('quality_check_id', $ruahanQc->id)
                ->where('qc_round', $ruahanQc->qc_round)->delete();

            // Kembalikan header ke data round sebelumnya.
            $ruahanQc->update([
                'qc_round' => $record->qc_round,
                'quantity_sample' => $record->quantity_sample,
                'uom' => $record->uom,
                'kondisi' => $record->kondisi,
                'aging' => $record->aging,
                'treatment' => $record->treatment,
                'note' => $record->note,
                'catatan' => $record->catatan,
                'tanggal' => $record->tanggal,
                'status' => $record->status,
                'checked_by' => $record->checked_by,
                'checked_at' => $record->checked_at,
            ]);

            // Kembalikan hasil & status tiap poin dari arsip.
            $ruahanQc->load('items');
            foreach ($ruahanQc->items as $item) {
                $old = $record->items->firstWhere('check_point', $item->check_point);
                $item->update([
                    'result' => $old?->result,
                    'status' => $old?->status,
                ]);
            }

            // Arsip round tsb sudah jadi round berjalan lagi -> hapus dari riwayat.
            $record->items()->delete();
            $record->delete();
        });

        return redirect()->route('ppic.ruahan-qc.show', $ruahanQc->id)
            ->with('success', "Round {$deletedRound} dihapus. Data kembali ke round {$record->qc_round}.");
    }

    /**
     * Query dasar daftar batch produksi (t_production_items) + produk/brand/formula.
     * Dipakai bersama oleh API pencarian (select2) dan prefill batch terpilih.
     */
    private function batchesBaseQuery()
    {
        return ProductionItem::query()
            ->select([
                'pi.batch_no',
                'prod.name as product_name',
                'b.brand_name',
                DB::raw('COALESCE(f1.formula_no, f2.formula_no) as formula_no'),
            ])
            ->from('t_production_items as pi')
            ->join('t_production as p', 'pi.production_id', '=', 'p.id')
            ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->leftJoin('t_ppic_material_check as c', 'p.check_id', '=', 'c.id')
            ->leftJoin('t_formula as f1', 'p.formula_id', '=', 'f1.id')
            ->leftJoin('t_formula as f2', 'c.formula_id', '=', 'f2.id')
            ->whereNotNull('pi.batch_no')
            ->where('pi.batch_no', '!=', '')
            ->groupBy('pi.batch_no', 'prod.name', 'b.brand_name', 'f1.formula_no', 'f2.formula_no');
    }

    /**
     * Query daftar batch_no yang belum pernah di-checking ruahan (sumber keyset pagination).
     * Sengaja hanya select pi.batch_no + groupBy, tanpa join produk, supaya MySQL bisa
     * memakai index (batch_no) dan berhenti setelah LIMIT group — aman untuk jutaan baris.
     */
    private function batchNosQuery(?string $excludeBatch = null)
    {
        return ProductionItem::query()
            ->from('t_production_items as pi')
            ->select('pi.batch_no')
            ->whereNotNull('pi.batch_no')
            ->where('pi.batch_no', '!=', '')
            ->whereNotExists(function ($sub) use ($excludeBatch) {
                $sub->selectRaw('1')
                    ->from('t_mixing_qc as mq')
                    ->whereColumn('mq.batch_no', 'pi.batch_no')
                    ->where('mq.type', 'BULK')
                    ->when($excludeBatch !== null && $excludeBatch !== '', fn ($q) => $q->where('mq.batch_no', '!=', $excludeBatch));
            });
    }

    /**
     * Data 1 batch untuk prefill select2 (mode edit / validasi gagal).
     */
    private function batchOption(?string $batchNo): ?array
    {
        if ($batchNo === null || $batchNo === '') {
            return null;
        }

        $item = $this->batchesBaseQuery()
            ->where('pi.batch_no', $batchNo)
            ->first();

        if (! $item) {
            return [
                'batch_no' => $batchNo,
                'product_name' => '',
                'formula_no' => '-',
                'label' => $batchNo,
            ];
        }

        $productName = trim(($item->brand_name ?? '') . ' ' . ($item->product_name ?? ''));

        return [
            'batch_no' => $item->batch_no,
            'product_name' => $productName !== '' ? $productName : $item->batch_no,
            'formula_no' => $item->formula_no ?? '-',
            'label' => $item->batch_no . ($productName !== '' ? ' — ' . $productName : ''),
        ];
    }

    /**
     * GET /ruahan-qc/api/batches?q=...&after=...&page=1&exclude=...
     * Sumber data select2 "No Batch" — dibatasi 20 baris per request (keyset cursor)
     * agar tetap ringan walaupun t_production_items berisi jutaan baris.
     */
    public function apiBatches(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.create', 'qc.ruahan.edit', 'qc.ruahan.import', 'qc.ruahan.export']), 403);

        $request->validate([
            'q' => 'nullable|string|max:100',
            'after' => 'nullable|string|max:100',
            'exclude' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $limit = 20;
        $term = trim((string) $request->input('q'));
        $after = (string) $request->input('after');
        $page = max(1, (int) $request->input('page', 1));

        $query = $this->batchNosQuery($request->input('exclude'));

        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';

            // Pencarian nama produk / brand butuh join; hanya dipasang saat ada kata kunci.
            $query->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->where(function ($sub) use ($like) {
                    $sub->where('pi.batch_no', 'like', $like)
                        ->orWhere('prod.name', 'like', $like)
                        ->orWhere('b.brand_name', 'like', $like);
                });
        }

        if ($after !== '') {
            // Keyset pagination: lanjut dari batch terakhir yang sudah dikirim.
            $query->where('pi.batch_no', '<', $after);
        } elseif ($page > 1) {
            // Fallback offset bila client tidak mengirim cursor.
            $query->skip(($page - 1) * $limit);
        }

        $batchNos = $query->groupBy('pi.batch_no')
            ->orderByDesc('pi.batch_no')
            ->limit($limit + 1)
            ->pluck('pi.batch_no');

        $hasMore = $batchNos->count() > $limit;
        $batchNos = $batchNos->take($limit)->values();

        // Ambil detail (produk/brand/formula) hanya untuk <= 20 batch yang dikirim.
        $details = $batchNos->isEmpty()
            ? collect()
            : $this->batchesBaseQuery()
                ->whereIn('pi.batch_no', $batchNos->all())
                ->get()
                ->keyBy('batch_no');

        $results = $batchNos->map(function ($batchNo) use ($details) {
            $item = $details->get($batchNo);
            $productName = trim(($item->brand_name ?? '') . ' ' . ($item->product_name ?? ''));

            return [
                'id' => $batchNo,
                'text' => $batchNo . ($productName !== '' ? ' — ' . $productName : ''),
                'product_name' => $productName !== '' ? $productName : $batchNo,
                'formula_no' => $item->formula_no ?? '-',
            ];
        })->values();

        return response()->json([
            'results' => $results,
            'more' => $hasMore,
            'pagination' => ['more' => $hasMore],
        ]);
    }

    /**
     * Spesifikasi Produk Ruahan (menu Spesifikasi QC) untuk batch produksi; mengisi kolom Standar otomatis.
     * GET /ruahan-qc/api/specification?batch_no=...
     */
    public function specification(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.view', 'qc.ruahan.process', 'qc.ruahan.create', 'qc.ruahan.edit', 'qc.ruahan.import', 'qc.ruahan.export']), 403);

        $request->validate(['batch_no' => 'required|string']);

        $item = ProductionItem::with(['production.formula.specification', 'production.check.formula.specification'])
            ->where('batch_no', $request->batch_no)
            ->first();

        abort_if(! $item, 404);

        $prod = $item->production;
        $formulaNo = $prod?->formula?->formula_no ?? $prod?->check?->formula?->formula_no;
        $productId = (int) ($prod?->product_id ?? $prod?->check?->product_id);
        $formulaId = (int) ($prod?->formula_id ?? $prod?->check?->formula_id) ?: null;

        $header = \App\Models\QcSpecification::findFor(\App\Models\QcSpecification::TYPE_BULK, $productId, $formulaId);
        $perm = \App\Models\QcSpecification::TYPES[\App\Models\QcSpecification::TYPE_BULK]['permission'];
        $points = \App\Models\QcSpecification::BULK_POINTS;

        if (! $header) {
            $rndSpecification = $prod?->formula?->specification ?? $prod?->check?->formula?->specification;
            $rndSpec = $this->formulaSpecificationMap($rndSpecification);
            $items = collect($points)->mapWithKeys(fn ($point) => [
                $point => ['specification' => $rndSpec[$point] ?? '', 'method' => ''],
            ])->all();

            return response()->json([
                'success' => false,
                'message' => 'Spesifikasi Produk Ruahan QC belum dibuat. Nilai awal diambil dari spesifikasi R&D jika tersedia.',
                'formula_no' => $formulaNo,
                'product_id' => $productId ?: null,
                'formula_id' => $formulaId,
                'can_create' => (bool) $productId && auth()->user()->can('create ' . $perm),
                'points' => array_map(fn ($point) => ['specification_point' => $point, 'specification' => '', 'method' => ''], $points),
                'items' => $items,
            ]);
        }

        // QC menjadi sumber utama setelah spesifikasi pertamanya disimpan.
        $qcSpec = \App\Models\QcSpecification::specificationMap(\App\Models\QcSpecification::TYPE_BULK, $productId, $formulaId);
        $pointMap = ['Viskositas' => 'Viscositas', 'Viscosity' => 'Viscositas', 'Viscositas' => 'Viscositas', 'Bentuk' => 'Bentuk Sediaan', 'Angel' => 'Torq/Angle', 'Angle' => 'Torq/Angle'];
        $spec = [];
        foreach ($qcSpec as $point => $value) {
            $key = $pointMap[$point] ?? $point;
            $spec[$key] = $key === 'Viscositas' ? self::normalizeValue('Viscositas', 'standar', $value) : $value;
        }

        // Bentuk Sediaan: bila tidak ada sebagai poin, pakai kolom Penampakan (header spesifikasi ruahan).
        if (empty($spec['Bentuk Sediaan'])) {
            $spec['Bentuk Sediaan'] = $header->physical_form ?? '';
        }

        return response()->json([
            'success' => true,
            'formula_no' => $formulaNo,
            'spec' => $spec,
            'product_id' => $productId,
            'formula_id' => $formulaId,
            'spec_id' => $header->id,
            'update_url' => route('qc.specifications.update', ['bulk', $header->id]),
            'can_edit' => auth()->user()->can('edit ' . $perm),
            'points' => array_map(fn ($point) => ['specification_point' => $point, 'specification' => '', 'method' => ''], $points),
            'items' => $header->items()->get(['specification_point', 'specification', 'method'])->keyBy('specification_point')->map(fn ($i) => ['specification' => $i->specification, 'method' => $i->method])->all(),
        ]);
    }

    /**
     * Normalisasi nilai poin sebelum disimpan:
     * - pH: "5-Jun" (Excel mengubah "5-6" jadi tanggal) dikembalikan ke "5-6".
     * - Viscositas standar: tanpa satuan "mPa.s" (satuan hanya tampilan).
     * - Viscositas hasil: tanpa satuan "mPa.s".
     */
    public static function normalizeValue(?string $point, string $field, $value)
    {
        if ($value === null || ! is_string($value) || trim($value) === '') {
            return $value;
        }
        $key = strtolower(trim((string) $point));
        if (\App\Models\QcSpecification::isProperPoint($key)) {
            return \App\Models\QcSpecification::properCase(trim($value));
        }
        if ($key === 'ph') {
            $months = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
                'agu' => 8, 'agt' => 8, 'ags' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12];
            if (preg_match('/^\s*(\d+)\s*-\s*([a-z]{3})\.?\s*$/i', $value, $m) && isset($months[strtolower($m[2])])) {
                return $m[1] . '-' . $months[strtolower($m[2])];
            }

            return trim($value);
        }
        if (in_array($key, ['viscositas', 'viskositas'], true)) {
            return trim(preg_replace('/\s*mPa\.?\s*s\s*$/i', '', $value));
        }

        return $value;
    }

    /** "6" -> "6 rpm"; nilai yang sudah ber-rpm / kosong dibiarkan. */
    public static function withRpm($value): string
    {
        $v = trim((string) $value);

        return ($v === '' || preg_match('/rpm\s*$/i', $v)) ? $v : $v . ' rpm';
    }

    /** Ada sampel viscositas yang terisi pada poin ini. */
    private function hasViscoData($samples): bool
    {
        if (! is_array($samples)) {
            return false;
        }
        foreach ($samples as $s) {
            foreach (['visko', 'rotor', 'revs', 'angle'] as $k) {
                if (MixingQcItem::clean($s[$k] ?? null) !== null) {
                    return true;
                }
            }
        }

        return false;
    }

    private function saveItems(MixingQc $qc, Request $request): void
    {
        $viscoSamples = $request->input('visco_samples', []);
        if (! $request->filled('items')) {
            return;
        }

        foreach ($request->items as $idx => $itemData) {
            $standar = MixingQcItem::clean(self::normalizeValue($itemData['point_pengecekan'], 'standar', $itemData['standar'] ?? null));
            $hasil = MixingQcItem::clean(self::normalizeValue($itemData['point_pengecekan'], 'hasil', $itemData['hasil'] ?? null));
            $status = MixingQcItem::clean($itemData['status'] ?? null);

            // Poin tanpa standar, hasil, status (dan tanpa sampel visco) tidak disimpan.
            if (MixingQcItem::isBlank($standar, $hasil, $status) && ! $this->hasViscoData($viscoSamples[$idx] ?? null)) {
                continue;
            }

            $qcItem = MixingQcItem::create([
                'quality_check_id' => $qc->id,
                'check_point' => $itemData['point_pengecekan'],
                'standard' => $standar,
                'result' => $hasil,
                'status' => $status,
            ]);

            if (isset($viscoSamples[$idx]) && is_array($viscoSamples[$idx])) {
                $this->attachVisco($qcItem, $viscoSamples[$idx], $qc->id, $qc->qc_round);
            }
        }

        $this->saveViscoStandards($qc, $request);
    }

    /** Standar Rotor, Revs, Angel (bagian dari blok Viskositas di form) disimpan sebagai poin sendiri; kosong = dihapus. */
    private function saveViscoStandards(MixingQc $qc, Request $request): void
    {
        foreach (['Rotor', 'Revs', 'Torq/Angle'] as $point) {
            $standar = MixingQcItem::clean($request->input('visco_std.' . $point));
            $item = $qc->items()->where('check_point', $point)->first();

            if ($standar === null || $standar === '') {
                if ($item && ! MixingQcVisco::where('quality_check_item_id', $item->id)->exists() && blank($item->result)) {
                    $item->delete();
                }
                continue;
            }

            if ($item) {
                $item->update(['standard' => $standar]);
            } else {
                MixingQcItem::create(['quality_check_id' => $qc->id, 'check_point' => $point, 'standard' => $standar]);
            }
        }
    }

    /**
     * Update poin di baris yang sama (dicocokkan per point_pengecekan),
     * tanpa membuat baris baru di t_quality_check_item.
     * Poin yang menjadi kosong seluruhnya (standar, hasil, status) dihapus barisnya.
     * Visco selalu jadi baris baru (id header + round) — tidak pernah dihapus.
     */
    private function syncItemsInPlace(MixingQc $qc, Request $request): void
    {
        $viscoSamples = $request->input('visco_samples', []);
        if (! $request->filled('items')) {
            return;
        }

        $existing = $qc->items()->get()->keyBy('check_point');

        foreach ($request->items as $idx => $itemData) {
            $standar = MixingQcItem::clean(self::normalizeValue($itemData['point_pengecekan'], 'standar', $itemData['standar'] ?? null));
            $hasil = MixingQcItem::clean(self::normalizeValue($itemData['point_pengecekan'], 'hasil', $itemData['hasil'] ?? null));
            $status = MixingQcItem::clean($itemData['status'] ?? null);
            $qcItem = $existing->get($itemData['point_pengecekan']);
            $hasVisco = $this->hasViscoData($viscoSamples[$idx] ?? null);

            if (MixingQcItem::isBlank($standar, $hasil, $status) && ! $hasVisco) {
                // Kosong semua: tidak disimpan. Bila punya visco lama, baris dipertahankan agar visco tidak yatim.
                if ($qcItem && ! MixingQcVisco::where('quality_check_item_id', $qcItem->id)->exists()) {
                    $qcItem->delete();
                }
                continue;
            }

            if ($qcItem) {
                $qcItem->update(['standard' => $standar, 'result' => $hasil, 'status' => $status]);
            } else {
                $qcItem = MixingQcItem::create([
                    'quality_check_id' => $qc->id,
                    'check_point' => $itemData['point_pengecekan'],
                    'standard' => $standar,
                    'result' => $hasil,
                    'status' => $status,
                ]);
            }

            if (isset($viscoSamples[$idx]) && is_array($viscoSamples[$idx])) {
                $this->attachVisco($qcItem, $viscoSamples[$idx], $qc->id, $qc->qc_round);
            }
        }

        $this->saveViscoStandards($qc, $request);
    }

    /**
     * Simpan rincian visco sebagai baris baru (quality_check_id + qc_round).
     * 4 sampel di modal = 4 baris. Rata-rata ditulis ke hasil poin Viscositas.
     */
    private function attachVisco(MixingQcItem $qcItem, array $samples, int $qcId, int $round): void
    {
        $viskoValues = [];
        foreach ($samples as $sample) {
            if (! isset($sample['visko']) && ! isset($sample['rotor']) && ! isset($sample['revs']) && ! isset($sample['angle'])) {
                continue;
            }
            $viskoVal = (float) ($sample['visko'] ?? 0);
            if ($viskoVal > 0) {
                $viskoValues[] = $viskoVal;
            }
            MixingQcVisco::create([
                'quality_check_item_id' => $qcItem->id,
                'quality_check_id' => $qcId,
                'qc_round' => $round,
                'rotor' => $this->textOrNull($sample['rotor'] ?? null),
                'revs' => $this->textOrNull($sample['revs'] ?? null),
                'angle' => $this->textOrNull($sample['angle'] ?? null),
                'visko' => $this->numOrNull($sample['visko'] ?? null),
            ]);
        }

        if (! empty($viskoValues)) {
            $avgVisko = array_sum($viskoValues) / count($viskoValues);
            $formatted = number_format(round($avgVisko), 0, ',', '.');
            $qcItem->update(['result' => $formatted]);
        }
    }

    /**
     * Kolom visco di DB bertipe decimal; nilai non-numerik (mis. "R3" di rotor)
     * dikembalikan sebagai null agar tidak error 1366 Incorrect decimal value.
     */
    /** Rotor, Revs, Angle bertipe teks: huruf dan tanda (R3, 100 rpm, >10%) boleh disimpan apa adanya. */
    private function textOrNull($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, 50);
    }

    private function numOrNull($value)
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        return is_numeric($value) ? $value : null;
    }

    /**
     * Nomor QC berikutnya: MMYY-Rddd-nnn.
     * nnn = urutan berjalan dalam bulan (max nnn terakhir + 1), ddd = urutan hari kerja dalam bulan
     * (sama dengan record yang dibuat hari ini, atau max ddd + 1 jika hari ini belum ada).
     * Dibaca dari qc_no yang sudah tersimpan, bukan dari jumlah baris, jadi aman terhadap
     * penghapusan, draft, dan data import.
     */
    private function generateQcNo(): string
    {
        $now = now();
        $mmyy = $now->format('my');
        $prefix = $mmyy . '-R';

        $rows = MixingQc::where('qc_no', 'like', $prefix . '%')->get(['qc_no', 'created_at']);

        $maxSeq = 0;
        $maxDay = 0;
        $todayDay = null;
        foreach ($rows as $r) {
            if (! preg_match('/^' . preg_quote($mmyy, '/') . '-R(\d+)-(\d+)$/', $r->qc_no, $m)) {
                continue;
            }
            $day = (int) $m[1];
            $maxDay = max($maxDay, $day);
            $maxSeq = max($maxSeq, (int) $m[2]);
            if ($r->created_at && $r->created_at->isSameDay($now)) {
                $todayDay = max($todayDay ?? 0, $day);
            }
        }

        $dayRank = $todayDay ?? ($maxDay + 1);

        return sprintf('%s-R%03d-%03d', $mmyy, $dayRank, $maxSeq + 1);
    }

    /**
     * Header kolom Excel migrasi — mirror tabel DB tapi relasi pakai batch_no (natural key),
     * bukan id. 1 workbook = 5 sheet: t_mixing_qc, t_mixing_qc_item, t_mixing_qc_visco,
     * t_mixing_qc_record, t_mixing_qc_item_record.
     * Kolom bertanda * wajib diisi saat import.
     */
    public static function excelHeaders(): array
    {
        return self::headerQc();
    }

    public static function headerQc(): array
    {
        return [
            'qc_no',
            'batch_no*',
            'product_name*',
            'quantity_sample',
            'uom',
            'kondisi',
            'aging',
            'treatment',
            'note',
            'catatan',
            'tanggal',
            'status*',
            'tanggal_cek',
            'qc_round',
        ];
    }

    public static function headerItem(): array
    {
        return [
            'batch_no*',
            'point_pengecekan*',
            'standar',
            'hasil',
            'status',
        ];
    }

    public static function headerVisco(): array
    {
        return [
            'batch_no*',
            'rotor',
            'revs',
            'angle',
            'visko',
            'qc_round',
        ];
    }

    public static function headerRecord(): array
    {
        return [
            'batch_no*',
            'qc_round*',
            'qc_no',
            'product_name',
            'quantity_sample',
            'uom',
            'kondisi',
            'aging',
            'treatment',
            'note',
            'catatan',
            'tanggal',
            'status*',
            'tanggal_cek',
        ];
    }

    public static function headerItemRecord(): array
    {
        return [
            'batch_no*',
            'qc_round*',
            'point_pengecekan*',
            'standar',
            'hasil',
            'status',
        ];
    }

    private function exportQuery(?string $statusFilter)
    {
        return MixingQc::query()->with(['items', 'checker'])
            ->where('type', 'BULK')
            ->when($statusFilter && $statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('created_at');
    }

    /**
     * Baris sheet t_mixing_qc: mirror kolom tabel, relasi pakai batch_no.
     */
    private function buildQcSheetRows($records): array
    {
        $rows = [];
        foreach ($records as $r) {
            $rows[] = [
                $r->qc_no,
                $r->batch_no,
                $r->product_name,
                $r->quantity_sample,
                $r->uom,
                $r->kondisi,
                $r->aging,
                $r->treatment,
                $r->note,
                $r->catatan,
                $r->tanggal ? $r->tanggal->format('Y-m-d') : '',
                $r->status,
                $r->checked_at ? $r->checked_at->format('Y-m-d H:i') : ($r->created_at ? $r->created_at->format('Y-m-d H:i') : ''),
                $r->qc_round,
            ];
        }
        return $rows;
    }

    /**
     * Baris sheet t_mixing_qc_item: 1 baris = 1 poin 1 batch (9 baris per batch).
     * Kolom batch_no sebagai pengganti mixing_qc_id.
     */
    private function buildItemSheetRows($records): array
    {
        $rows = [];
        foreach ($records as $r) {
            foreach ($r->items as $it) {
                $rows[] = [
                    $r->batch_no,
                    $it->check_point,
                    $it->standard,
                    $it->result,
                    $it->status,
                ];
            }
        }
        return $rows;
    }

    /**
     * Baris sheet t_mixing_qc_visco: 1 baris = 1 sampel visco.
     * Kolom batch_no sebagai pengganti mixing_qc_id / mixing_qc_item_id.
     */
    private function buildViscoSheetRows($records): array
    {
        $rows = [];
        foreach ($records as $r) {
            $visco = MixingQcVisco::where('quality_check_id', $r->id)
                ->where('qc_round', $r->qc_round)
                ->orderBy('id')->get();
            foreach ($visco as $v) {
                $rows[] = [
                    $r->batch_no,
                    $v->rotor,
                    $v->revs,
                    $v->angle,
                    $v->visko,
                    $v->qc_round,
                ];
            }
        }
        return $rows;
    }

    /**
     * Baris sheet t_mixing_qc_record: 1 baris = 1 round histori 1 batch.
     */
    private function buildRecordSheetRows($histories): array
    {
        $rows = [];
        foreach ($histories as $h) {
            $rows[] = [
                $h->batch_no,
                $h->qc_round,
                $h->qc_no,
                $h->product_name,
                $h->quantity_sample,
                $h->uom,
                $h->kondisi,
                $h->aging,
                $h->treatment,
                $h->note,
                $h->catatan,
                $h->tanggal ? $h->tanggal->format('Y-m-d') : '',
                $h->status,
                $h->checked_at ? $h->checked_at->format('Y-m-d H:i') : ($h->created_at ? $h->created_at->format('Y-m-d H:i') : ''),
            ];
        }
        return $rows;
    }

    /**
     * Baris sheet t_mixing_qc_item_record: 1 baris = 1 poin 1 round histori.
     */
    private function buildItemRecordSheetRows($histories): array
    {
        $rows = [];
        foreach ($histories as $h) {
            foreach ($h->items as $it) {
                $rows[] = [
                    $h->batch_no,
                    $h->qc_round,
                    $it->check_point,
                    $it->standard,
                    $it->result,
                    $it->status,
                ];
            }
        }
        return $rows;
    }

    private function styleSheet($sheet): void
    {
        $lastCol = $sheet->getHighestColumn();
        $lastRow = $sheet->getHighestRow();
        $maxCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($lastCol);
        for ($i = 1; $i <= $maxCol; $i++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $sheet->setAutoFilter("A1:{$lastCol}1");
        $sheet->freezePane('A2');
        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    private function styleAndDownload(Spreadsheet $spreadsheet, string $filename)
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $this->styleSheet($sheet);
        }
        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function writeHeadersToSheet($sheet, string $title, array $headers): void
    {
        $sheet->setTitle($title);
        foreach ($headers as $i => $h) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1) . '1';
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getStyle($cell)->getFont()->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF337AB7');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($cell)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }
    }

    private function fillSheetRows($sheet, array $rows, array $stringCols = []): void
    {
        $r = 2;
        foreach ($rows as $row) {
            foreach ($row as $c => $val) {
                $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1) . $r;
                if (in_array($c, $stringCols, true)) {
                    $sheet->setCellValueExplicit($cell, (string) ($val ?? ''), DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($cell, $val);
                }
            }
            $r++;
        }
    }

    /**
     * Export data ruahan QC ke Excel, mirror 5 tabel DB (relasi pakai batch_no).
     * Mendukung ?status=.
     */
    public function export(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.export']), 403);
        $records = $this->exportQuery($request->get('status', 'all'))->get();
        $histories = MixingQcRecord::with('items')->where('type', 'BULK')
            ->whereIn('batch_no', $records->pluck('batch_no')->all())
            ->orderBy('batch_no')->orderBy('qc_round')->get();

        $spreadsheet = new Spreadsheet();
        $sheetQc = $spreadsheet->getActiveSheet();
        $this->writeHeadersToSheet($sheetQc, 't_mixing_qc', self::headerQc());
        $this->fillSheetRows($sheetQc, $this->buildQcSheetRows($records), [0, 1, 2]);

        $sheetItem = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetItem, 't_mixing_qc_item', self::headerItem());
        $this->fillSheetRows($sheetItem, $this->buildItemSheetRows($records), [0, 1]);

        $sheetVisco = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetVisco, 't_mixing_qc_visco', self::headerVisco());
        $this->fillSheetRows($sheetVisco, $this->buildViscoSheetRows($records), [0]);

        $sheetRecord = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetRecord, 't_mixing_qc_record', self::headerRecord());
        $this->fillSheetRows($sheetRecord, $this->buildRecordSheetRows($histories), [0, 2, 3]);

        $sheetItemRecord = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetItemRecord, 't_mixing_qc_item_record', self::headerItemRecord());
        $this->fillSheetRows($sheetItemRecord, $this->buildItemRecordSheetRows($histories), [0, 2]);

        return $this->styleAndDownload($spreadsheet, 'Ruahan_QC_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Template kosong untuk migrasi/import (5 sheet mirror tabel).
     */
    public function template()
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.import']), 403);
        $spreadsheet = new Spreadsheet();
        $sheetQc = $spreadsheet->getActiveSheet();
        $this->writeHeadersToSheet($sheetQc, 't_mixing_qc', self::headerQc());
        // Contoh 1 baris agar pengisi tahu format
        $sheetQc->setCellValue('B2', '1026 004');
        $sheetQc->setCellValue('C2', 'Contoh Produk');
        $sheetQc->setCellValue('K2', date('Y-m-d'));
        $sheetQc->setCellValue('L2', 'diterima');
        $sheetQc->setCellValue('M2', date('Y-m-d H:i'));
        $sheetQc->setCellValue('N2', 1);

        $sheetItem = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetItem, 't_mixing_qc_item', self::headerItem());
        $sheetItem->setCellValue('A2', '1026 004');
        $sheetItem->setCellValue('B2', 'Bentuk');
        $sheetItem->setCellValue('C2', 'Sesuai standar');
        $sheetItem->setCellValue('D2', 'Baik');
        $sheetItem->setCellValue('E2', 'sesuai');
        $sheetItem->setCellValue('A3', '1026 004');
        $sheetItem->setCellValue('B3', 'Viscositas');
        $sheetItem->setCellValue('E3', 'sesuai');

        $sheetVisco = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetVisco, 't_mixing_qc_visco', self::headerVisco());
        $sheetVisco->setCellValue('A2', '1026 004');
        $sheetVisco->setCellValue('B2', 'R3');
        $sheetVisco->setCellValue('E2', '12500');
        $sheetVisco->setCellValue('F2', 1);

        $sheetRecord = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetRecord, 't_mixing_qc_record', self::headerRecord());
        $sheetRecord->setCellValue('A2', '1026 004');
        $sheetRecord->setCellValue('B2', 1);
        $sheetRecord->setCellValue('D2', 'Contoh Produk');
        $sheetRecord->setCellValue('L2', date('Y-m-d'));
        $sheetRecord->setCellValue('M2', 'revisi');
        $sheetRecord->setCellValue('N2', date('Y-m-d H:i'));

        $sheetItemRecord = $spreadsheet->createSheet();
        $this->writeHeadersToSheet($sheetItemRecord, 't_mixing_qc_item_record', self::headerItemRecord());
        $sheetItemRecord->setCellValue('A2', '1026 004');
        $sheetItemRecord->setCellValue('B2', 1);
        $sheetItemRecord->setCellValue('C2', 'Bentuk');
        $sheetItemRecord->setCellValue('D2', 'Sesuai standar');
        $sheetItemRecord->setCellValue('E2', 'Kurang baik');
        $sheetItemRecord->setCellValue('F2', 'tidak_sesuai');
        $sheetItemRecord->setCellValue('A3', '1026 004');
        $sheetItemRecord->setCellValue('B3', 1);
        $sheetItemRecord->setCellValue('C3', 'Viscositas');
        $sheetItemRecord->setCellValue('F3', 'sesuai');

        return $this->styleAndDownload($spreadsheet, 'Template_Ruahan_QC.xlsx');
    }

    /**
     * Ambil baris sheet berdasarkan nama (case-insensitive, prefix t_ opsional).
     * Return array toArray() atau null bila sheet tidak ada.
     */
    private function sheetRowsByName($spreadsheet, string $name): ?array
    {
        $want = strtolower(ltrim(trim($name), ' '));
        $wantNoPrefix = preg_replace('/^t_/', '', $want);
        foreach ($spreadsheet->getAllSheets() as $sh) {
            $title = strtolower(trim((string) $sh->getTitle()));
            $titleNoPrefix = preg_replace('/^t_/', '', $title);
            if ($title === $want || $titleNoPrefix === $wantNoPrefix) {
                return $sh->toArray(null, true, true, false);
            }
        }
        return null;
    }

    private function headerMapOf(array $rows): array
    {
        $map = [];
        if (empty($rows)) {
            return $map;
        }
        foreach ($rows[0] as $idx => $h) {
            $key = strtolower(trim((string) $h));
            $key = rtrim($key, '*');
            $map[$key] = $idx;
        }
        return $map;
    }

    private function canonicalPoint(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim($v);
        // Nama lama poin bentuk sediaan.
        if (in_array(strtolower($v), ['tekstur', 'bentuk'], true)) {
            $v = 'Bentuk Sediaan';
        }
        foreach (self::POINTS as $p) {
            if (strtolower($p) === strtolower($v)) {
                return $p;
            }
        }
        return null;
    }

    /**
     * Import migrasi dari Excel 3 sheet (mirror tabel, relasi pakai batch_no).
     * Batch yang sudah ada di QC dilewati (skip) beserta item/visco-nya.
     */
    public function import(Request $request)
    {
        abort_unless(auth()->user()->canAny(['qc.ruahan.process', 'qc.ruahan.import']), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:10240']);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());

        $qcRows = $this->sheetRowsByName($spreadsheet, 't_mixing_qc');
        // File hanya berisi sheet t_mixing_qc_item = melengkapi poin batch yang sudah ada di t_quality_check.
        $itemOnly = $qcRows === null && count($this->sheetRowsByName($spreadsheet, 't_mixing_qc_item') ?? []) >= 2;
        if ($itemOnly) {
            $qcRows = [];
        }
        if ($qcRows === null) {
            // File 1 sheet format lama (kolom standar_Bentuk): arahkan ke template baru
            $first = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            $heads = array_map(fn ($h) => rtrim(strtolower(trim((string) $h)), '*'), $first[0] ?? []);
            if (in_array('standar_bentuk', $heads, true)) {
                return response()->json(['success' => false, 'message' => 'Format file lama (1 sheet). Unduh Template terbaru (5 sheet: t_mixing_qc, t_mixing_qc_item, t_mixing_qc_visco, t_mixing_qc_record, t_mixing_qc_item_record) lalu pindahkan datanya.'], 422);
            }
            return response()->json(['success' => false, 'message' => 'Sheet t_mixing_qc tidak ditemukan. Unduh template terbaru.'], 422);
        }
        $itemRows = $this->sheetRowsByName($spreadsheet, 't_mixing_qc_item') ?? [];
        $viscoRows = $this->sheetRowsByName($spreadsheet, 't_mixing_qc_visco') ?? [];

        if (! $itemOnly && count($qcRows) < 2) {
            return response()->json(['success' => false, 'message' => 'Sheet t_mixing_qc kosong atau tidak ada data.'], 422);
        }

        $qcMap = $itemOnly ? [] : $this->headerMapOf($qcRows);
        if (! $itemOnly && (! isset($qcMap['batch_no']) || ! isset($qcMap['product_name']) || ! isset($qcMap['status']))) {
            return response()->json(['success' => false, 'message' => 'Header wajib batch_no*, product_name*, status* tidak ditemukan di sheet t_mixing_qc. Unduh template terbaru.'], 422);
        }

        $getQc = function (array $row, string $name) use ($qcMap) {
            $key = strtolower($name);
            if (! array_key_exists($key, $qcMap)) {
                return null;
            }
            $v = $row[$qcMap[$key]] ?? null;
            if ($v === null) {
                return null;
            }
            $v = trim((string) $v);
            return $v === '' ? null : $v;
        };

        $allowedStatus = ['draft', 'pending', 'diterima', 'revisi', 'ditolak'];
        $created = 0;
        $skipped = 0;
        $errors = [];
        /** @var array<string, MixingQc> batch_no => model baru */
        $qcByBatch = [];

        foreach ($qcRows as $idx => $row) {
            if ($idx === 0) {
                continue;
            }
            $rowNo = $idx + 1;
            $batchNo = $getQc($row, 'batch_no');
            $productName = $getQc($row, 'product_name');
            $status = strtolower((string) ($getQc($row, 'status') ?? ''));

            if ($batchNo === null && $productName === null) {
                continue;
            }
            if ($batchNo === null || $productName === null || $status === '') {
                $skipped++;
                $errors[] = "t_mixing_qc baris {$rowNo}: batch_no / product_name / status wajib diisi.";
                continue;
            }
            if (! in_array($status, $allowedStatus, true)) {
                $skipped++;
                $errors[] = "t_mixing_qc baris {$rowNo} ({$batchNo}): status '{$status}' tidak valid.";
                continue;
            }
            if (! ProductionItem::where('batch_no', $batchNo)->exists()) {
                $skipped++;
                $errors[] = "t_mixing_qc baris {$rowNo}: batch '{$batchNo}' tidak ditemukan di data produksi.";
                continue;
            }
            if (MixingQc::where('type', 'BULK')->where('batch_no', $batchNo)->exists()) {
                $skipped++;
                continue;
            }

            try {
                $qc = DB::transaction(function () use ($getQc, $row, $batchNo, $productName, $status) {
                    $qcNoInput = $getQc($row, 'qc_no');
                    $qcNo = $qcNoInput && ! MixingQc::where('qc_no', $qcNoInput)->exists()
                        ? $qcNoInput
                        : $this->generateQcNo();
                    $checkedAt = $this->parseCheckedAt($getQc($row, 'tanggal_cek'));
                    $isFinal = ! in_array($status, ['draft', 'pending']);
                    $qtyRaw = $getQc($row, 'quantity_sample');
                    $roundRaw = $getQc($row, 'qc_round');
                    return MixingQc::create([
                        ...MixingQc::bulkContext((string) $batchNo),
                        'qc_round' => is_numeric($roundRaw) && (int) $roundRaw > 0 ? (int) $roundRaw : 1,
                        'qc_no' => $qcNo,
                        'batch_no' => $batchNo,
                        'product_name' => $productName,
                        'quantity_sample' => is_numeric($qtyRaw) ? $qtyRaw : null,
                        'uom' => $getQc($row, 'uom'),
                        'kondisi' => $getQc($row, 'kondisi'),
                        'aging' => $getQc($row, 'aging'),
                        'treatment' => $getQc($row, 'treatment'),
                        'note' => $getQc($row, 'note'),
                        'catatan' => $getQc($row, 'catatan'),
                        'tanggal' => $this->parseTanggal($getQc($row, 'tanggal')),
                        'status' => $status,
                        'checked_by' => $isFinal ? Auth::id() : null,
                        'checked_at' => $isFinal ? ($checkedAt ?? now()) : $checkedAt,
                    ]);
                });
                $qcByBatch[$batchNo] = $qc;
                $created++;
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = "t_mixing_qc baris {$rowNo} ({$batchNo}): gagal disimpan.";
            }
        }

        // Sheet item: batch_no + point_pengecekan sebagai pengganti id relasi
        $itemCreated = 0;
        if (count($itemRows) >= 2) {
            $itemMap = $this->headerMapOf($itemRows);
            if (isset($itemMap['batch_no']) && isset($itemMap['point_pengecekan'])) {
                $getItem = function (array $row, string $name) use ($itemMap) {
                    $key = strtolower($name);
                    if (! array_key_exists($key, $itemMap)) {
                        return null;
                    }
                    $v = $row[$itemMap[$key]] ?? null;
                    if ($v === null) {
                        return null;
                    }
                    $v = trim((string) $v);
                    return $v === '' ? null : $v;
                };
                $seenPoint = [];
                $existingQc = [];
                foreach ($itemRows as $idx => $row) {
                    if ($idx === 0) {
                        continue;
                    }
                    $rowNo = $idx + 1;
                    $batchNo = $getItem($row, 'batch_no');
                    $point = $this->canonicalPoint($getItem($row, 'point_pengecekan'));
                    if ($batchNo === null && $point === null) {
                        continue;
                    }
                    // Batch yang sudah ada di DB tidak ditimpa, tetapi poin yang belum ada
                    // (mis. poin baru "Bentuk Sediaan") dilengkapi dari file.
                    $targetQc = $qcByBatch[$batchNo] ?? ($existingQc[$batchNo] ??= MixingQc::where('type', 'BULK')->where('batch_no', $batchNo)->first() ?: false);
                    if (! $targetQc) {
                        continue; // batch tidak ditemukan / tidak lolos validasi header
                    }
                    if ($point === null) {
                        $skipped++;
                        $errors[] = "t_mixing_qc_item baris {$rowNo}: point_pengecekan tidak dikenal.";
                        continue;
                    }
                    $dupKey = $batchNo . '|' . $point;
                    if (isset($seenPoint[$dupKey])) {
                        continue;
                    }
                    $seenPoint[$dupKey] = true;
                    if (! isset($qcByBatch[$batchNo]) && MixingQcItem::where('quality_check_id', $targetQc->id)->where('check_point', $point)->exists()) {
                        continue; // record lama: poin sudah ada, jangan ditimpa
                    }
                    $iStandar = MixingQcItem::clean(self::normalizeValue($point, 'standar', $getItem($row, 'standar')));
                    $iHasil = MixingQcItem::clean(self::normalizeValue($point, 'hasil', $getItem($row, 'hasil')));
                    $iStatus = MixingQcItem::clean($this->normalizeItemStatus($getItem($row, 'status')));
                    // Poin tanpa standar, hasil, status tidak disimpan.
                    if (MixingQcItem::isBlank($iStandar, $iHasil, $iStatus)) {
                        continue;
                    }
                    MixingQcItem::create([
                        'quality_check_id' => $targetQc->id,
                        'check_point' => $point,
                        'standard' => $iStandar,
                        'result' => $iHasil,
                        'status' => $iStatus,
                    ]);
                    $itemCreated++;
                }
            }
        }

        // Poin kosong (standar, hasil, status semuanya kosong) sengaja tidak dibuat.

        // Resolver header: baru dibuat di file ini ATAU sudah ada di DB (untuk histori/record).
        $resolveQc = function (string $batchNo) use ($qcByBatch): ?MixingQc {
            return $qcByBatch[$batchNo] ?? MixingQc::where('type', 'BULK')->where('batch_no', $batchNo)->first();
        };

        // Sheet visco: batch_no sebagai pengganti mixing_qc_id / mixing_qc_item_id
        $viscoBatches = [];
        $viscoSeen = [];
        if (count($viscoRows) >= 2) {
            $viscoMap = $this->headerMapOf($viscoRows);
            if (isset($viscoMap['batch_no'])) {
                $getVisco = function (array $row, string $name) use ($viscoMap) {
                    $key = strtolower($name);
                    if (! array_key_exists($key, $viscoMap)) {
                        return null;
                    }
                    $v = $row[$viscoMap[$key]] ?? null;
                    if ($v === null) {
                        return null;
                    }
                    $v = trim((string) $v);
                    return $v === '' ? null : $v;
                };
                foreach ($viscoRows as $idx => $row) {
                    if ($idx === 0) {
                        continue;
                    }
                    $batchNo = $getVisco($row, 'batch_no');
                    $qc = $batchNo === null ? null : $resolveQc($batchNo);
                    if ($qc === null) {
                        continue;
                    }
                    $rotor = $this->textOrNull($getVisco($row, 'rotor'));
                    $revs = $this->textOrNull($getVisco($row, 'revs'));
                    $angle = $this->textOrNull($getVisco($row, 'angle'));
                    $visko = $this->numOrNull($getVisco($row, 'visko'));
                    if ($rotor === null && $revs === null && $angle === null && $visko === null) {
                        continue;
                    }
                    $viscoItem = MixingQcItem::where('quality_check_id', $qc->id)
                        ->where('check_point', 'Viscositas')->first();
                    if (! $viscoItem) {
                        // Poin Viscositas kosong tidak disimpan; dibuat saat ada data visco.
                        $viscoItem = MixingQcItem::create([
                            'quality_check_id' => $qc->id,
                            'check_point' => 'Viscositas',
                        ]);
                    }
                    $roundRaw = $getVisco($row, 'qc_round');
                    $round = is_numeric($roundRaw) && (int) $roundRaw > 0 ? (int) $roundRaw : $qc->qc_round;
                    $sigKey = $qc->id . '|' . $round;
                    $sig = implode('|', [(string) $rotor, (string) $revs, (string) $angle, (float) $visko]);
                    if (! isset($viscoSeen[$sigKey])) {
                        $viscoSeen[$sigKey] = MixingQcVisco::where('quality_check_id', $qc->id)->where('qc_round', $round)
                            ->get()->map(fn ($v) => implode('|', [(string) $v->rotor, (string) $v->revs, (string) $v->angle, (float) $v->visko]))->all();
                    }
                    if (in_array($sig, $viscoSeen[$sigKey], true)) {
                        continue;
                    }
                    MixingQcVisco::create([
                        'quality_check_item_id' => $viscoItem->id,
                        'quality_check_id' => $qc->id,
                        'qc_round' => $round,
                        'rotor' => $rotor,
                        'revs' => $revs,
                        'angle' => $angle,
                        'visko' => $visko,
                    ]);
                    $viscoSeen[$sigKey][] = $sig;
                    $viscoBatches[$batchNo] = true;
                }
            }
        }

        // Rata-rata visco ditulis ke hasil poin Viscositas (sama seperti input manual)
        foreach (array_keys($viscoBatches) as $batchNo) {
            $qc = $resolveQc($batchNo);
            if ($qc === null) {
                continue;
            }
            $vals = MixingQcVisco::where('quality_check_id', $qc->id)
                ->where('qc_round', $qc->qc_round)
                ->whereNotNull('visko')->pluck('visko')
                ->map(fn ($v) => (float) $v)->filter(fn ($v) => $v > 0)->values();
            if ($vals->isNotEmpty()) {
                $avg = $vals->sum() / $vals->count();
                $formatted = number_format(round($avg), 0, ',', '.');
                MixingQcItem::where('quality_check_id', $qc->id)
                    ->where('check_point', 'Viscositas')
                    ->update(['result' => $formatted]);
            }
        }

        // Sheet record histori: batch_no + qc_round sebagai pengganti id relasi
        $recordRows = $this->sheetRowsByName($spreadsheet, 't_mixing_qc_record') ?? [];
        $itemRecordRows = $this->sheetRowsByName($spreadsheet, 't_mixing_qc_item_record') ?? [];
        $recordCreated = 0;
        $itemRecordCreated = 0;
        /** @var array<string, MixingQcRecord> batch|round => record */
        $recordByKey = [];
        $getCell = function (array $row, array $map, string $name) {
            $key = strtolower($name);
            if (! array_key_exists($key, $map)) {
                return null;
            }
            $v = $row[$map[$key]] ?? null;
            if ($v === null) {
                return null;
            }
            $v = trim((string) $v);
            return $v === '' ? null : $v;
        };

        if (count($recordRows) >= 2) {
            $recMap = $this->headerMapOf($recordRows);
            if (isset($recMap['batch_no']) && isset($recMap['qc_round'])) {
                foreach ($recordRows as $idx => $row) {
                    if ($idx === 0) {
                        continue;
                    }
                    $rowNo = $idx + 1;
                    $batchNo = $getCell($row, $recMap, 'batch_no');
                    $roundRaw = $getCell($row, $recMap, 'qc_round');
                    if ($batchNo === null && $roundRaw === null) {
                        continue;
                    }
                    $round = is_numeric($roundRaw) ? (int) $roundRaw : 0;
                    $qc = $batchNo === null ? null : $resolveQc($batchNo);
                    if ($qc === null) {
                        $skipped++;
                        $errors[] = "t_mixing_qc_record baris {$rowNo}: batch '{$batchNo}' tidak ada di QC (buat dulu via sheet t_mixing_qc / aplikasi).";
                        continue;
                    }
                    if ($round <= 0) {
                        $skipped++;
                        $errors[] = "t_mixing_qc_record baris {$rowNo} ({$batchNo}): qc_round harus angka > 0.";
                        continue;
                    }
                    $status = strtolower((string) ($getCell($row, $recMap, 'status') ?? $qc->status));
                    if (! in_array($status, $allowedStatus, true)) {
                        $skipped++;
                        $errors[] = "t_mixing_qc_record baris {$rowNo} ({$batchNo}): status '{$status}' tidak valid.";
                        continue;
                    }
                    $key = $batchNo . '|' . $round;
                    $existing = MixingQcRecord::where('type', 'BULK')->where('batch_no', $batchNo)->where('qc_round', $round)->first();
                    if ($existing) {
                        $recordByKey[$key] = $existing;
                        continue;
                    }
                    $qtyRaw = $getCell($row, $recMap, 'quantity_sample');
                    $recordByKey[$key] = MixingQcRecord::create([
                        ...MixingQc::bulkContext((string) $batchNo),
                        'qc_round' => $round,
                        'qc_no' => $getCell($row, $recMap, 'qc_no') ?? $qc->qc_no,
                        'batch_no' => $batchNo,
                        'product_name' => $getCell($row, $recMap, 'product_name') ?? $qc->product_name,
                        'quantity_sample' => is_numeric($qtyRaw) ? $qtyRaw : null,
                        'uom' => $getCell($row, $recMap, 'uom'),
                        'kondisi' => $getCell($row, $recMap, 'kondisi'),
                        'aging' => $getCell($row, $recMap, 'aging'),
                        'treatment' => $getCell($row, $recMap, 'treatment'),
                        'note' => $getCell($row, $recMap, 'note'),
                        'catatan' => $getCell($row, $recMap, 'catatan'),
                        'tanggal' => $this->parseTanggal($getCell($row, $recMap, 'tanggal')),
                        'status' => $status,
                        'checked_by' => null,
                        'checked_at' => $this->parseCheckedAt($getCell($row, $recMap, 'tanggal_cek')),
                    ]);
                    $recordCreated++;
                }
            }
        }

        if (count($itemRecordRows) >= 2) {
            $irMap = $this->headerMapOf($itemRecordRows);
            if (isset($irMap['batch_no']) && isset($irMap['qc_round']) && isset($irMap['point_pengecekan'])) {
                foreach ($itemRecordRows as $idx => $row) {
                    if ($idx === 0) {
                        continue;
                    }
                    $rowNo = $idx + 1;
                    $batchNo = $getCell($row, $irMap, 'batch_no');
                    $roundRaw = $getCell($row, $irMap, 'qc_round');
                    $point = $this->canonicalPoint($getCell($row, $irMap, 'point_pengecekan'));
                    if ($batchNo === null && $roundRaw === null && $point === null) {
                        continue;
                    }
                    $round = is_numeric($roundRaw) ? (int) $roundRaw : 0;
                    if ($batchNo === null || $round <= 0) {
                        $skipped++;
                        $errors[] = "t_mixing_qc_item_record baris {$rowNo}: batch_no / qc_round wajib diisi.";
                        continue;
                    }
                    if ($point === null) {
                        $skipped++;
                        $errors[] = "t_mixing_qc_item_record baris {$rowNo}: point_pengecekan tidak dikenal.";
                        continue;
                    }
                    $key = $batchNo . '|' . $round;
                    $record = $recordByKey[$key] ?? MixingQcRecord::where('type', 'BULK')->where('batch_no', $batchNo)->where('qc_round', $round)->first();
                    if (! $record) {
                        $skipped++;
                        $errors[] = "t_mixing_qc_item_record baris {$rowNo}: histori round {$round} batch '{$batchNo}' tidak ditemukan (isi sheet t_mixing_qc_record dulu).";
                        continue;
                    }
                    $recordByKey[$key] = $record;
                    if (MixingQcItemRecord::where('mixing_qc_record_id', $record->id)->where('point_pengecekan', $point)->exists()) {
                        continue;
                    }
                    MixingQcItemRecord::create([
                        'mixing_qc_record_id' => $record->id,
                        'point_pengecekan' => $point,
                        'standar' => $getCell($row, $irMap, 'standar'),
                        'hasil' => $getCell($row, $irMap, 'hasil'),
                        'status' => $this->normalizeItemStatus($getCell($row, $irMap, 'status')),
                    ]);
                    $itemRecordCreated++;
                }
            }
        }

        $message = "Import selesai: {$created} QC dibuat, {$itemCreated} item poin disimpan, {$recordCreated} histori + {$itemRecordCreated} item histori disimpan" . ($skipped > 0 ? ", {$skipped} dilewati." : ".");
        if (! empty($errors)) {
            $message .= ' ' . implode(' ', array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= ' ... dan ' . (count($errors) - 10) . ' baris lainnya.';
            }
        }

        return response()->json(['success' => ($created + $itemCreated + $recordCreated + $itemRecordCreated) > 0, 'message' => $message, 'created' => $created, 'skipped' => $skipped, 'records' => $recordCreated, 'item_records' => $itemRecordCreated]);
    }

    private function normalizeItemStatus(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = strtolower(trim($v));
        if (in_array($v, ['sesuai', 'ok', 'lolos', 'pass'], true)) {
            return 'sesuai';
        }
        if (in_array($v, ['tidak_sesuai', 'tidak sesuai', 'ng', 'tidak', 'fail'], true)) {
            return 'tidak_sesuai';
        }
        return null;
    }

    /** Tanggal import: serial Excel, Y-m-d, d/m/Y atau d-m-Y -> 'Y-m-d' (null bila tidak terbaca). */
    private function parseTanggal(?string $v): ?string
    {
        if ($v === null || trim($v) === '') {
            return null;
        }
        $v = trim($v);
        if (is_numeric($v)) {
            try {
                return \Carbon\Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        $datePart = substr($v, 0, 10);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $d = \Carbon\Carbon::createFromFormat('!' . $format, $datePart);
                if ($d && $d->format($format) === $datePart) {
                    return $d->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // coba format berikutnya
            }
        }
        try {
            return \Carbon\Carbon::parse($v)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseCheckedAt(?string $v)
    {
        if ($v === null) {
            return null;
        }
        if (is_numeric($v)) {
            try {
                return \Carbon\Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v));
            } catch (\Throwable $e) {
                return null;
            }
        }
        try {
            return \Carbon\Carbon::parse($v);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
