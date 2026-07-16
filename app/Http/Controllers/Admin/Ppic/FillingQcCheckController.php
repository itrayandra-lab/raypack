<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Filling;
use App\Models\FillingQc;
use App\Models\FillingSampling;
use App\Models\ProductionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class FillingQcCheckController extends Controller
{
    protected $postFillingChecklist = [
        'tutup_kemasan' => 'Menutup Pot/botol/tube/kemasan lain yang sudah diisi dengan tutup.',
        'hitung_jumlah_produk' => 'Hitung Jumlah produk yang diperoleh',
        'hitung_bahan_pengemas_pakai' => 'Hitung Jumlah bahan pengemas primer yang dipakai',
        'hitung_bahan_pengemas_rusak' => 'Hitung Jumlah bahan pengemas primer yang rusak',
        'berat_rata_rata' => 'Hitung Berat rata-rata produk jadi (keseragaman bobot)',
        'hitung_produk_ruahan_sisa' => 'Hitung Produk ruahan yang tersisa',
        'kembalikan_sisa_bahan_pengemas' => 'Kembalikan sisa bahan pengemas primer yang belum terpakai ke gudang bahan pengemas dengan menggunakan surat pengembalian barang',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $statusFilter = $request->get('status', 'semuanya');

        if ($request->ajax()) {
            $query = ProductionItem::query()->setEagerLoads([])
                ->select([
                    'pi.*',
                    'p.product_id',
                    'p.netto as netto_value',
                    'prod.name as product_name',
                    'b.brand_name',
                    'u.symbol as uom_symbol',
                    'fl.id as filling_id',
                    'fl.status as filling_status',
                    'fl.operators_text',
                    'qc.status as qc_result',
                ])
                ->from('t_production_items as pi')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->join('t_filling as fl', 'fl.production_item_id', '=', 'pi.id')
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('m_uom as u', 'p.uom_id', '=', 'u.id')
                ->leftJoin('t_filling_qc as qc', function ($join) {
                    $join->on('qc.filling_id', '=', 'fl.id')
                         ->whereRaw('qc.id = (select max(id) from t_filling_qc where filling_id = fl.id)');
                })
                ->when($statusFilter === 'check_qc', function ($q) {
                    $q->whereNull('qc.id');
                })
                ->when(in_array($statusFilter, ['diterima', 'revisi', 'ditolak']), fn($q) => $q->where('qc.status', $statusFilter))
                ->orderByDesc('pi.created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('no_batch', fn($pi) => '<strong>' . e($pi->batch_no ?? '-') . '</strong>')
                ->addColumn('produk', function ($pi) {
                    $name = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    if ($pi->netto_value) {
                        $fmt = function ($v) {
                            $v = (float) $v;
                            if ($v == (int) $v) return number_format($v, 0, ',', '.');
                            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
                        };
                        $name .= ' ' . $fmt($pi->netto_value) . ($pi->uom_symbol ?? '');
                    }
                    return '<strong>' . e($name) . '</strong>';
                })
                ->addColumn('operator', fn($pi) => $pi->operators_text ?? '-')
                ->addColumn('status_filling', function ($pi) {
                    $labels = [
                        'proses'  => ['label' => 'Diproses',  'class' => 'label-warning'],
                        'pending' => ['label' => 'Ditunda', 'class' => 'label-info'],
                        'selesai' => ['label' => 'Selesai', 'class' => 'label-success'],
                        'revisi'  => ['label' => 'Revisi',  'class' => 'label-warning'],
                        'ditolak' => ['label' => 'Ditolak', 'class' => 'label-danger'],
                    ];
                    $s = $labels[$pi->filling_status] ?? ['label' => strtoupper($pi->filling_status ?? '-'), 'class' => 'label-default'];
                    return '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                })
                ->addColumn('status_qc', function ($pi) {
                    if ($pi->qc_result) {
                        $labels = [
                            'diterima' => ['label' => 'Diterima', 'class' => 'label-success'],
                            'revisi'   => ['label' => 'Revisi',   'class' => 'label-warning'],
                            'ditolak'  => ['label' => 'Ditolak',  'class' => 'label-danger'],
                        ];
                        $s = $labels[$pi->qc_result] ?? ['label' => strtoupper($pi->qc_result), 'class' => 'label-default'];
                        return '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                    }
                    return '<span class="label label-default">-</span>';
                })
                ->addColumn('action', function ($pi) {
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-flask"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="' . route('ppic.filling.qc-check.show', $pi->id) . '"><i class="fa fa-eye"></i> Detail</a></li>';
                    if ($pi->qc_result === 'revisi' || !$pi->qc_result) {
                        $btn .= '<li><a href="' . route('ppic.filling.qc-check.qc-check', $pi->id) . '"><i class="fa fa-check"></i> Cek</a></li>';
                    }
                    $btn .= '</ul></div>';
                    return $btn;
                })
                ->filterColumn('produk', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('prod.name', 'like', "%{$keyword}%")
                          ->orWhere('b.brand_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('no_batch', fn($query, $keyword) => $query->where('pi.batch_no', 'like', "%{$keyword}%"))
                ->rawColumns(['no_batch', 'produk', 'status_filling', 'status_qc', 'action'])
                ->make(true);
        }

        $allQuery = ProductionItem::whereHas('filling');

        $statusCounts = [
            'semuanya' => (clone $allQuery)->count(),
            'check_qc' => (clone $allQuery)->whereDoesntHave('filling.qcChecks')->count(),
            'diterima' => (clone $allQuery)->whereHas('filling.qcChecks', fn($q) => $q->where('status', 'diterima')->whereRaw('id = (select max(id) from t_filling_qc where filling_id = t_filling.id)'))->count(),
            'revisi'   => (clone $allQuery)->whereHas('filling.qcChecks', fn($q) => $q->where('status', 'revisi')->whereRaw('id = (select max(id) from t_filling_qc where filling_id = t_filling.id)'))->count(),
            'ditolak'  => (clone $allQuery)->whereHas('filling.qcChecks', fn($q) => $q->where('status', 'ditolak')->whereRaw('id = (select max(id) from t_filling_qc where filling_id = t_filling.id)'))->count(),
        ];

        $page = 'QC - Filling';
        return view('pages.admin.ppic.filling.qc_check.index', compact('page', 'statusCounts', 'statusFilter'));
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.formula',
            'production.uom',
            'filling.rejects',
            'filling.samples',
            'filling.handovers',
            'filling.kemasanItems.stock.packagingType',
            'filling.qcChecks.checker',
            'filling.qcRecords',
        ])->findOrFail($id);

        $filling = $item->filling;
        abort_if(!$filling, 404);
        $prod = $item->production;
        $nettoLabel = (float) ($prod?->netto ?? 0);
        $uomSymbol = $prod?->uom?->symbol ?? 'gr';

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $avgFill = $filling->samples->count() ? $filling->samples->avg('netto_aktual') : null;

        $checklistItems = $this->postFillingChecklist;

        $qcHistory = $filling->qcChecks;

        $page = 'QC - Filling';
        return view('pages.admin.ppic.filling.qc_check.show', compact(
            'page', 'item', 'filling', 'prod', 'fmt', 'nettoLabel', 'uomSymbol',
            'checklistItems', 'qcHistory',
            'avgFill'
        ));
    }

    public function qcCheck($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.formula',
            'production.uom',
            'filling.rejects',
            'filling.samples',
            'filling.handovers',
            'filling.kemasanItems.stock.packagingType',
            'filling.qcChecks.checker',
            'filling.qcRecords',
        ])->findOrFail($id);

        $filling = $item->filling;
        abort_if(!$filling, 404);
        $prod = $item->production;
        $nettoLabel = (float) ($prod?->netto ?? 0);
        $uomSymbol = $prod?->uom?->symbol ?? 'gr';

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $avgFill = $filling->samples->count() ? $filling->samples->avg('netto_aktual') : null;

        $checklistItems = $this->postFillingChecklist;

        $qcHistory = $filling->qcChecks;

        $page = 'QC - Filling';

        $isCheckMode = true;

        return view('pages.admin.ppic.filling.qc_check.show', compact(
            'page', 'item', 'filling', 'prod', 'fmt', 'nettoLabel', 'uomSymbol',
            'checklistItems', 'qcHistory',
            'avgFill', 'isCheckMode'
        ));
    }

    public function store(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || !in_array($filling->status, ['proses', 'pending', 'selesai', 'revisi']), 404);

        $rules = [
            'catatan' => 'nullable|string',
            'status' => 'required|in:diterima,revisi,ditolak',
            'samples' => 'nullable|array',
            'samples.*.sample_no' => 'required|integer|min:1',
            'samples.*.netto_aktual' => 'nullable|string',
            'samples.*.keterangan' => 'nullable|string|max:255',
        ];
        foreach (array_keys($this->postFillingChecklist) as $key) {
            $rules['cl_' . $key] = 'nullable|in:sesuai,tidak_sesuai';
        }
        $rules['cl_sampling_netto_aktual'] = 'nullable|in:sesuai,tidak_sesuai';

        $request->validate($rules);

        $lastRound = $filling->qcChecks()->max('qc_round') ?? 0;
        $qcRound = $lastRound + 1;

        // Archive previous round data to record table
        if ($filling->samples()->count() > 0) {
            $previousQc = $filling->qcChecks()->where('qc_round', $lastRound)->first();
            $samplingSnapshot = $filling->samples()->get()->map(function ($s) {
                return [
                    'sample_no'    => $s->sample_no,
                    'netto_aktual' => $s->netto_aktual,
                    'keterangan'   => $s->keterangan,
                ];
            })->toArray();

            $filling->qcRecords()->create([
                'qc_round'      => $lastRound,
                'checked_by'    => $previousQc?->checked_by,
                'status'        => $previousQc?->status,
                'catatan'       => $previousQc?->catatan,
                'sampling_data' => $samplingSnapshot,
                'checked_at'    => $previousQc?->checked_at,
            ]);

            $filling->samples()->delete();
        }

        // Save sampling data
        if ($request->samples) {
            foreach ($request->samples as $s) {
                $netto = $this->parseIndonesianNumber($s['netto_aktual'] ?? '');
                if ($netto === '' || $netto === null) continue;
                FillingSampling::updateOrCreate(
                    ['filling_id' => $filling->id, 'sample_no' => $s['sample_no']],
                    [
                        'netto_aktual' => (float) $netto,
                        'keterangan' => $s['keterangan'] ?? null,
                    ]
                );
            }
        }

        $data = [
            'filling_id' => $filling->id,
            'qc_round' => $qcRound,
            'checked_by' => Auth::id(),
            'catatan' => $request->catatan,
            'status' => $request->status,
            'checked_at' => now(),
        ];

        foreach (array_keys($this->postFillingChecklist) as $key) {
            $data['cl_' . $key] = $request->input('cl_' . $key);
        }
        $data['cl_sampling_netto_aktual'] = $request->input('cl_sampling_netto_aktual');

        FillingQc::create($data);

        return redirect()->route('ppic.filling.qc-check.index')
            ->with('success', 'Hasil pengecekan QC Filling berhasil disimpan.');
    }

    private function parseIndonesianNumber($value)
    {
        if ($value === null || $value === '' || $value === '-') return null;
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
        return is_numeric($value) ? (float) $value : null;
    }
}
