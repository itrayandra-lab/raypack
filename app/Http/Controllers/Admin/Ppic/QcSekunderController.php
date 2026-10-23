<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\ProductionItem;
use App\Models\QcFinishGoods;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class QcSekunderController extends Controller
{
    /**
     * Antrian QC Produk Jadi dari Sekunder.
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $statusFilter = $request->get('status', 'check_qc');

        if ($request->ajax()) {
            $query = ProductionItem::query()->setEagerLoads([])
                ->select([
                    'pi.*',
                    'p.production_no',
                    'p.netto as production_netto',
                    'p.product_id',
                    'p.uom_id as production_uom_id',
                    'prod.name as product_name',
                    'b.brand_name',
                    'u.symbol as uom_symbol',
                    'sk.id as sekunder_id',
                    'sk.status as sekunder_status',
                    'sk.jenis_dus',
                    'sk.qty_per_dus',
                    'sk.qty_dikerjakan',
                    'sk.sample_pertinggal',
                    DB::raw('(SELECT COALESCE(SUM(total_units), 0) FROM t_sekunder_boxes WHERE secondary_job_id = sk.id) as box_total_qty'),
                    DB::raw('(SELECT COUNT(*) FROM t_sekunder_boxes WHERE secondary_job_id = sk.id) as box_count'),
                    'qc.id as qc_id',
                    'qc.conclusion as qc_conclusion',
                    'qc.checked_at as qc_checked_at',
                ])
                ->from('t_production_items as pi')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->join('t_sekunder as sk', 'sk.production_item_id', '=', 'pi.id')
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('m_uom as u', 'p.uom_id', '=', 'u.id')
                ->leftJoin('t_qc_finish_goods as qc', 'qc.production_item_id', '=', 'pi.id')
                ->where('sk.status', '!=', 'draft')
                ->when($statusFilter === 'check_qc', fn($q) => $q->whereNull('qc.id'))
                ->when($statusFilter === 'diluluskan', fn($q) => $q->where('qc.conclusion', 'diluluskan'))
                ->when($statusFilter === 'dikarantina', fn($q) => $q->where('qc.conclusion', 'dikarantina'))
                ->when($statusFilter === 'ditolak', fn($q) => $q->where('qc.conclusion', 'ditolak'))
                ->orderByDesc('pi.created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('no_batch', fn($row) => '<strong>' . e($row->batch_no ?? '-') . '</strong>')
                ->addColumn('produk', function ($row) {
                    $name = ($row->brand_name ? $row->brand_name . ' ' : '') . ($row->product_name ?? '-');
                    if ($row->production_netto) {
                        $fmt = function ($v) {
                            $v = (float) $v;
                            if ($v == (int) $v) return number_format($v, 0, ',', '.');
                            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
                        };
                        $name .= ' ' . $fmt($row->production_netto) . ($row->uom_symbol ?? '');
                    }
                    return '<strong>' . e($name) . '</strong>';
                })
                ->addColumn('informasi_sekunder', function ($row) {
                    $labels = [
                        'draft'   => ['label' => 'Draft',    'class' => 'label-default'],
                        'pending' => ['label' => 'Ditunda',  'class' => 'label-info'],
                        'proses'  => ['label' => 'Diproses', 'class' => 'label-warning'],
                        'selesai' => ['label' => 'Selesai',  'class' => 'label-success'],
                    ];
                    $s = $labels[$row->sekunder_status] ?? ['label' => strtoupper($row->sekunder_status ?? '-'), 'class' => 'label-default'];
                    return '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                })
                ->addColumn('status_qc', function ($row) {
                    if ($row->qc_conclusion === 'diluluskan') {
                        return '<span class="label label-success">Diluluskan</span>';
                    }
                    if ($row->qc_conclusion === 'dikarantina') {
                        return '<span class="label label-warning">Dikarantina</span>';
                    }
                    if ($row->qc_conclusion === 'ditolak') {
                        return '<span class="label label-danger">Ditolak</span>';
                    }
                    return '<span class="label label-warning">Belum di-check</span>';
                })
                ->addColumn('action', function ($row) {
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-flask"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    if ($row->qc_id) {
                        $btn .= '<li><a href="' . route('ppic.sekunder-qc.check', $row->id) . '"><i class="fa fa-eye"></i> Detail Hasil QC</a></li>';
                        $btn .= '<li><a href="' . route('ppic.sekunder-qc.check', $row->id) . '"><i class="fa fa-pencil"></i> Ubah Hasil QC</a></li>';
                    } else {
                        $btn .= '<li><a href="' . route('ppic.sekunder-qc.check', $row->id) . '"><i class="fa fa-check"></i> Cek QC</a></li>';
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
                ->rawColumns(['no_batch', 'produk', 'informasi_sekunder', 'status_qc', 'action'])
                ->make(true);
        }

        $baseQuery = ProductionItem::whereHas('sekunderJob', fn($q) => $q->where('status', '!=', 'draft'));

        $statusCounts = [
            'check_qc'   => (clone $baseQuery)->whereDoesntHave('qcFinishGoods')->count(),
            'diluluskan' => (clone $baseQuery)->whereHas('qcFinishGoods', fn($q) => $q->where('conclusion', 'diluluskan'))->count(),
            'dikarantina' => (clone $baseQuery)->whereHas('qcFinishGoods', fn($q) => $q->where('conclusion', 'dikarantina'))->count(),
            'ditolak'    => (clone $baseQuery)->whereHas('qcFinishGoods', fn($q) => $q->where('conclusion', 'ditolak'))->count(),
        ];

        $page = 'QC - Sekunder';
        return view('pages.admin.ppic.sekunder.qc.index', compact('page', 'statusCounts', 'statusFilter'));
    }

    /**
     * Form QC (atau lihat hasil jika sudah di-check).
     */
    public function check($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'production.formula.specification',
            'sekunderJob.boxes',
            'qcFinishGoods.items',
            'qcFinishGoods.checkedBy',
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || $sekunder->status === 'draft', 404);

        $prod = $item->production;
        $spec = $prod?->formula?->specification;
        $product = $prod?->product;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $nettoDisplay = $prod?->netto
            ? $fmt($prod->netto) . ($prod?->uom?->symbol ?? ' gr')
            : '';

        $qcChecklist = [
            ['point_pengecekan' => 'Bentuk',                'standar' => $spec?->form_types ?? 'krim'],
            ['point_pengecekan' => 'Warna',                 'standar' => $spec?->color ?? 'putih'],
            ['point_pengecekan' => 'Bau',                   'standar' => $spec?->odor ?? 'khas frag'],
            ['point_pengecekan' => 'pH',                    'standar' => $spec?->ph_standard ?? '6-7'],
            ['point_pengecekan' => 'Kesesuaian No Batch',   'standar' => $item->batch_no ?? '-'],
            ['point_pengecekan' => 'Kesesuaian POM NA',     'standar' => $product?->no_bpom ?? ''],
            ['point_pengecekan' => 'Kesesuaian Berat Netto','standar' => $nettoDisplay],
            ['point_pengecekan' => 'Kesesuaian Stiker',     'standar' => 'DIP'],
        ];

        $qcFinishGoods = $item->qcFinishGoods;

        $pageTitle = 'QC Sekunder - ' . ($item->batch_no ?? '-');
        $page = 'QC - Sekunder';

        $isCheckMode = auth()->user()->can('ppic.produksi.update');

        return view('pages.admin.ppic.sekunder.qc.check', compact(
            'pageTitle', 'page', 'item', 'sekunder', 'qcChecklist', 'qcFinishGoods', 'isCheckMode'
        ));
    }

    public function store(Request $request, $itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'production.formula.specification',
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || $sekunder->status === 'draft', 404);

        $request->validate([
            'conclusion' => 'required|in:diluluskan,dikarantina,ditolak',
            'deviation_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'deviation_note' => 'nullable|string|max:1000',
            'checklist.*.hasil' => 'nullable|string|max:255',
            'checklist.*.ket' => 'nullable|string|max:255',
        ]);

        $prod = $item->production;
        $product = $prod?->product;

        $data = [
            'production_item_id' => $item->id,
            'product_id' => $product?->id,
            'batch_number' => $item->batch_no,
            'product_name' => $product ? trim(($product->brand?->brand_name ?? '') . ' ' . ($product->name ?? '')) : null,
            'conclusion' => $request->conclusion,
            'deviation_note' => $request->deviation_note,
            'checked_by' => Auth::id(),
            'checked_at' => now(),
        ];

        $qc = QcFinishGoods::updateOrCreate(['production_item_id' => $item->id], $data);

        if ($request->hasFile('deviation_file')) {
            $path = $request->file('deviation_file')->store('qc/sekunder', 'public');
            $qc->update(['deviation_file' => $path]);
        }

        $qc->items()->delete();
        if ($request->filled('checklist')) {
            foreach ($request->input('checklist') as $row) {
                if (empty($row['hasil']) && empty($row['ket'])) {
                    continue;
                }
                $qc->items()->create([
                    'point_pengecekan' => $row['point_pengecekan'] ?? '',
                    'standar' => $row['standar'] ?? '',
                    'hasil' => $row['hasil'] ?? '',
                    'ket' => $row['ket'] ?? '',
                ]);
            }
        }

        return redirect()->route('ppic.sekunder-qc.index')
            ->with('success', 'Hasil QC Sekunder berhasil disimpan.');
    }
}
