<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\ProductionReportExport;
use App\Fpdf\ReportProduksiFpdf;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProductionReportController extends Controller
{
    /** Status yang dipakai di t_production_items. */
    private const STATUS_LABELS = [
        'pending'     => 'Pending',
        'planned'     => 'Direncanakan',
        'in_progress' => 'Diproses',
        'completed'   => 'Selesai',
        'rejected'    => 'Ditolak',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view report produksi'), 403);

        if ($request->ajax()) {
            $query = $this->baseQuery($request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    $keyword = trim((string) $request->input('search.value'));
                    if ($keyword === '') {
                        return;
                    }
                    $q->where(function ($sub) use ($keyword) {
                        $sub->where('pi.batch_no', 'like', "%{$keyword}%")
                            ->orWhere('prod.name', 'like', "%{$keyword}%")
                            ->orWhere('b.brand_name', 'like', "%{$keyword}%")
                            ->orWhere('f.formula_no', 'like', "%{$keyword}%")
                            ->orWhere('mc.machine_name', 'like', "%{$keyword}%")
                            ->orWhere('mp.machine_name', 'like', "%{$keyword}%")
                            ->orWhere('pi.notes', 'like', "%{$keyword}%")
                            ->orWhereExists(function ($po) use ($keyword) {
                                $po->select(DB::raw(1))
                                    ->from('t_production_po_items as ppi')
                                    ->join('t_purchase_orders as po2', 'ppi.po_id', '=', 'po2.id')
                                    ->whereRaw('ppi.production_id = p.id')
                                    ->where('po2.po_number', 'like', "%{$keyword}%");
                            });
                    });
                })
                ->addColumn('tanggal_disp', fn ($r) => $this->displayDate($r->production_date))
                ->addColumn('category_disp', fn ($r) => $r->category === 'sample' ? 'Sample' : 'Finished Goods')
                ->addColumn('product_disp', function ($r) {
                    $name = trim(($r->brand_name ? $r->brand_name . ' ' : '') . ($r->product_name ?? '-'));
                    $netto = $r->netto !== null && $r->netto !== '' ? fmt_qty($r->netto) . ' ' . ($r->uom_symbol ?? '') : '';
                    return $name . ($netto ? ' ' . $netto : '');
                })
                ->addColumn('qty_disp', fn ($r) => fmt_qty($r->qty_display) . ' ' . ($r->qty_uom ?? ''))
                ->addColumn('status_disp', function ($r) {
                    $label = self::STATUS_LABELS[$r->status] ?? ($r->status ?: '-');
                    $cls = [
                        'pending' => 'label-default',
                        'planned' => 'label-info',
                        'in_progress' => 'label-warning',
                        'completed' => 'label-success',
                        'rejected' => 'label-danger',
                    ][$r->status] ?? 'label-default';
                    return '<span class="label ' . $cls . '">' . e($label) . '</span>';
                })
                ->addColumn('ed_disp', fn ($r) => $this->displayDate($r->expired_date))
                ->addColumn('notes_disp', function ($r) {
                    $notes = trim(strip_tags((string) ($r->notes ?? '')));
                    if ($notes === '') {
                        return '-';
                    }
                    return strlen($notes) > 80 ? e(substr($notes, 0, 80)) . '...' : e($notes);
                })
                ->rawColumns(['status_disp'])
                ->make(true);
        }

        $page = 'Report Produksi';

        return view('pages.admin.report.production.index', compact('page'));
    }

    /** Query dasar rekap produksi: satu baris = satu batch produksi. */
    private function baseQuery(Request $request)
    {
        $query = DB::table('t_production_items as pi')
            ->join('t_production as p', 'pi.production_id', '=', 'p.id')
            ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->leftJoin('t_formula as f', 'p.formula_id', '=', 'f.id')
            ->leftJoin('m_uom as u', 'pi.uom_id', '=', 'u.id')
            ->leftJoin('m_resource_machine as mc', 'pi.machine_id', '=', 'mc.id')
            ->leftJoin('m_resource_machine as mp', 'p.machine_id', '=', 'mp.id')
            ->leftJoin('t_formula_specification as fs', function ($join) {
                $join->on('f.id', '=', 'fs.formula_id')
                    ->whereRaw('fs.id = (SELECT fs2.id FROM t_formula_specification fs2 WHERE fs2.formula_id = f.id ORDER BY (fs2.packaging_type_id IS NULL) ASC, fs2.id ASC LIMIT 1)');
            })
            ->leftJoin('m_packaging_type as pt', 'fs.packaging_type_id', '=', 'pt.id')
            ->select([
                'pi.id as id',
                'pi.batch_no',
                'pi.production_date',
                'pi.expired_date',
                'pi.qty',
                'pi.lot_total',
                'pi.status',
                'pi.notes',
                'p.production_no',
                'p.category',
                'p.netto',
                'p.total_lot',
                'p.product_id',
                'prod.name as product_name',
                'b.brand_name',
                'f.formula_no',
                'u.symbol as uom_symbol',
                DB::raw('COALESCE(mc.machine_name, mp.machine_name) as machine_name'),
                'pt.package_name as packaging_name',
                DB::raw("(SELECT GROUP_CONCAT(DISTINCT po2.po_number ORDER BY po2.id SEPARATOR ', ')
                          FROM t_production_po_items ppi
                          JOIN t_purchase_orders po2 ON ppi.po_id = po2.id
                          WHERE ppi.production_id = p.id) as po_numbers"),
                DB::raw("CASE WHEN LOWER(COALESCE(u.symbol, '')) IN ('kg', 'l') THEN pi.qty ELSE pi.qty * 1000 END as qty_display"),
                DB::raw("CASE
                    WHEN LOWER(COALESCE(u.symbol, '')) IN ('kg', 'l') THEN UPPER(u.symbol)
                    WHEN LOWER(u.symbol) = 'ml' THEN 'ml'
                    ELSE 'gr'
                END as qty_uom"),
            ])
            ->orderByDesc('pi.production_date')
            ->orderByDesc('pi.id');

        if ($request->filled('date_from')) {
            $query->whereDate('pi.production_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('pi.production_date', '<=', $request->date_to);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('pi.status', $request->status);
        }
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('p.category', $request->category);
        }
        if ($request->filled('product_id')) {
            $query->where('p.product_id', (int) $request->product_id);
        }
        if ($request->filled('po_number')) {
            $keyword = '%' . $request->po_number . '%';
            $query->whereExists(function ($po) use ($keyword) {
                $po->select(DB::raw(1))
                    ->from('t_production_po_items as ppi')
                    ->join('t_purchase_orders as po2', 'ppi.po_id', '=', 'po2.id')
                    ->whereRaw('ppi.production_id = p.id')
                    ->where('po2.po_number', 'like', $keyword);
            });
        }
        if ($request->filled('batch')) {
            $query->where('pi.batch_no', 'like', '%' . $request->batch . '%');
        }

        return $query;
    }

    /** Baris siap pakai untuk export Excel / PDF. */
    private function buildRows(Request $request): array
    {
        return $this->baseQuery($request)->get()->map(function ($r) {
            return [
                'production_date' => $this->displayDate($r->production_date),
                'production_no'   => $r->production_no ?? '-',
                'batch_no'        => $r->batch_no ?? '-',
                'po_numbers'      => $r->po_numbers ?: '-',
                'category'        => $r->category === 'sample' ? 'Sample' : 'Finished Goods',
                'product_name'    => trim(($r->brand_name ? $r->brand_name . ' ' : '') . ($r->product_name ?? '-')),
                'netto'           => $r->netto !== null && $r->netto !== '' ? fmt_qty($r->netto) . ' ' . ($r->uom_symbol ?? '') : '-',
                'formula_no'      => $r->formula_no ?? '-',
                'qty'             => fmt_qty($r->qty_display) . ' ' . ($r->qty_uom ?? ''),
                'total_lot'       => fmt_qty($r->total_lot ?: $r->lot_total),
                'machine'         => $r->machine_name ?? '-',
                'packaging'       => $r->packaging_name ?? '-',
                'status'          => self::STATUS_LABELS[$r->status] ?? ($r->status ?: '-'),
                'expired_date'    => $this->displayDate($r->expired_date),
                'notes'           => trim(strip_tags((string) ($r->notes ?? ''))) ?: '-',
            ];
        })->all();
    }

    private function displayDate($date): string
    {
        if (empty($date)) {
            return '-';
        }
        return Carbon::parse($date)->format('d/m/Y');
    }

    /** Filter ringkas untuk kop Excel/PDF. */
    private function filterInfo(Request $request): array
    {
        return [
            'date_from'  => $request->date_from,
            'date_to'    => $request->date_to,
            'status'     => $request->status,
            'category'   => $request->category,
            'product'    => $request->filled('product_id')
                ? DB::table('m_products')->where('id', (int) $request->product_id)->value('name')
                : null,
            'po_number'  => $request->po_number,
            'batch'      => $request->batch,
        ];
    }

    // ── Grafik ───────────────────────────────────────────────────────────────────

    /**
     * Data grafik rekap produksi. Memakai filter yang sama dengan tabel,
     * sehingga angka di grafik selalu konsisten dengan rekap yang terlihat.
     */
    public function charts(Request $request)
    {
        abort_unless(auth()->user()->can('view report produksi'), 403);

        $rows = $this->baseQuery($request)->get();

        $statusMeta = [
            'planned'     => ['label' => 'Direncanakan', 'color' => '#36a2eb'],
            'in_progress' => ['label' => 'Diproses',     'color' => '#ffcd56'],
            'completed'   => ['label' => 'Selesai',      'color' => '#27ae60'],
            'rejected'    => ['label' => 'Ditolak',      'color' => '#e74c3c'],
            'pending'     => ['label' => 'Pending',      'color' => '#95a5a6'],
        ];

        $status = [];
        foreach ($statusMeta as $key => $meta) {
            $status[] = [
                'label' => $meta['label'],
                'color' => $meta['color'],
                'value' => $rows->where('status', $key)->count(),
            ];
        }

        $category = [];
        foreach ([
            ['key' => 'finished_goods', 'label' => 'Finished Goods', 'color' => '#1F4E79'],
            ['key' => 'sample',         'label' => 'Sample',         'color' => '#f39c12'],
        ] as $cat) {
            $category[] = [
                'label' => $cat['label'],
                'color' => $cat['color'],
                'value' => $rows->where('category', $cat['key'])->count(),
            ];
        }

        $months = $this->chartMonths($rows, $request);
        $monthly = [];
        foreach ($months as $m) {
            $monthly[$m['key']] = ['kg' => 0.0, 'l' => 0.0, 'batches' => 0];
        }

        $flat = $rows->map(function ($r) {
            [$kg, $l] = $this->toMetric($r);

            return [
                'name'   => trim(($r->brand_name ? $r->brand_name . ' ' : '') . ($r->product_name ?? '-')),
                'kg'     => $kg,
                'l'      => $l,
                'month'  => $r->production_date ? Carbon::parse($r->production_date)->format('Y-m') : null,
                'status' => $r->status,
            ];
        });

        foreach ($flat as $r) {
            if ($r['month'] && isset($monthly[$r['month']])) {
                $monthly[$r['month']]['kg'] += $r['kg'];
                $monthly[$r['month']]['l'] += $r['l'];
                $monthly[$r['month']]['batches']++;
            }
        }

        $top = $flat->groupBy('name')
            ->map(function ($g, $name) {
                return [
                    'name'    => $name,
                    'batches' => $g->count(),
                    'kg'      => round($g->sum('kg'), 2),
                    'l'       => round($g->sum('l'), 2),
                ];
            })
            ->sortByDesc('batches')
            ->take(8)
            ->values()
            ->all();

        $total = $rows->count();
        $completed = $rows->where('status', 'completed')->count();

        return response()->json([
            'summary' => [
                'total_batch'    => $total,
                'total_product'  => $rows->pluck('product_id')->filter()->unique()->count(),
                'total_kg'       => round($flat->sum('kg'), 2),
                'total_l'        => round($flat->sum('l'), 2),
                'completed'      => $completed,
                'in_progress'    => $rows->where('status', 'in_progress')->count(),
                'planned'        => $rows->where('status', 'planned')->count(),
                'completion_pct' => $total ? round($completed / $total * 100, 1) : 0,
            ],
            'status' => [
                'labels' => array_column($status, 'label'),
                'values' => array_column($status, 'value'),
                'colors' => array_column($status, 'color'),
            ],
            'category' => [
                'labels' => array_column($category, 'label'),
                'values' => array_column($category, 'value'),
                'colors' => array_column($category, 'color'),
            ],
            'monthly' => [
                'labels'  => array_column($months, 'label'),
                'kg'      => array_map(fn ($m) => round($monthly[$m['key']]['kg'], 2), $months),
                'l'       => array_map(fn ($m) => round($monthly[$m['key']]['l'], 2), $months),
                'batches' => array_map(fn ($m) => $monthly[$m['key']]['batches'], $months),
            ],
            'top' => $top,
        ]);
    }

    /** Konversi qty tampilan ke metrik: kg untuk berat, liter untuk volume. */
    private function toMetric($row): array
    {
        $symbol = strtolower(trim((string) ($row->uom_symbol ?? '')));
        $qty = (float) ($row->qty_display ?? 0);

        if ($symbol === 'kg') {
            return [$qty, 0.0];
        }
        if ($symbol === 'l') {
            return [0.0, $qty];
        }
        if ($symbol === 'ml') {
            return [0.0, $qty / 1000];
        }

        // gr / unknown: qty_display sudah dalam gram.
        return [$qty / 1000, 0.0];
    }

    /**
     * Sumbu bulan grafik.
     *
     * - Jika periode lengkap dipilih, tampilkan bulan kontinu dalam periode itu.
     * - Jika tidak, tampilkan bulan yang benar-benar ada datanya (maks. 12 bulan
     *   terakhir) agar outlier tanggal tidak membuat grafik penuh bulan kosong.
     */
    private function chartMonths($rows, Request $request): array
    {
        $names = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $label = function (Carbon $d) use ($names) {
            return [
                'key'   => $d->format('Y-m'),
                'label' => $names[$d->month - 1] . ' ' . $d->year,
            ];
        };

        $dates = collect($rows)->pluck('production_date')
            ->filter()
            ->map(fn ($d) => Carbon::parse($d)->startOfMonth());

        $hasFullPeriod = $request->filled('date_from') && $request->filled('date_to');

        if (! $hasFullPeriod) {
            if ($dates->isEmpty()) {
                return [];
            }

            return $dates->unique(fn (Carbon $d) => $d->format('Y-m'))
                ->sort()
                ->values()
                ->slice(-12)
                ->map($label)
                ->values()
                ->all();
        }

        $start = Carbon::parse($request->date_from)->startOfMonth();
        $end = Carbon::parse($request->date_to)->startOfMonth();
        if ($end->lt($start)) {
            $end = $start->copy();
        }

        $out = [];
        for ($c = $start->copy(); $c->lte($end); $c->addMonth()) {
            $out[] = $label($c);
            if (count($out) >= 24) {
                break;
            }
        }

        return $out;
    }

    // ── Select2 produk ──────────────────────────────────────────────────────────

    public function searchProducts(Request $request)
    {
        abort_unless(auth()->user()->can('view report produksi'), 403);

        $search = trim((string) $request->get('q', ''));
        $query = DB::table('m_products as prod')
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->whereIn('prod.id', function ($q) {
                $q->select('product_id')->from('t_production')->whereNotNull('product_id');
            })
            ->select('prod.id', DB::raw("TRIM(CONCAT(COALESCE(b.brand_name, ''), ' ', prod.name)) as text"));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('prod.name', 'like', "%{$search}%")
                    ->orWhere('b.brand_name', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'results' => $query->orderBy('prod.name')->limit(20)->get()->map(fn ($r) => [
                'id'   => $r->id,
                'text' => trim($r->text) ?: '-',
            ]),
        ]);
    }

    // ── Export / cetak ──────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('export report produksi'), 403);

        $rows = $this->buildRows($request);
        return app(ProductionReportExport::class)->download($rows, $this->filterInfo($request));
    }

    public function printPdf(Request $request)
    {
        abort_unless(auth()->user()->can('view report produksi'), 403);
        set_time_limit(300);

        $rows = $this->buildRows($request);
        if (empty($rows)) {
            abort(404, 'Tidak ada data untuk dicetak.');
        }

        $pdf = new ReportProduksiFpdf('REKAP PRODUKSI', $this->filterInfo($request));
        $content = $pdf->build($rows);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }
}
