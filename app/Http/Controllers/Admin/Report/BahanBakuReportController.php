<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\BahanBakuReportExport;
use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\IngredientsTechnical;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class BahanBakuReportController extends Controller
{
    private const CATEGORY = 'Gudang Bahan Baku';

    private const STATUS_QC_COLORS = [
        'Release'   => 'badge-success',
        'Check QC'  => 'badge-warning',
        'Tolak'     => 'badge-danger',
        'Karantina' => 'badge-info',
    ];

    private const MOVEMENT_COLORS = [
        'Masuk'     => 'badge-success',
        'Keluar'    => 'badge-danger',
        'Sampling'  => 'badge-warning',
        'Reject'    => 'badge-danger',
        'Stok Awal' => 'badge-info',
    ];

    private const SORT_LABELS = [
        'date_desc'  => 'Terbaru',
        'date_asc'   => 'Terlama',
        'name_asc'   => 'A-Z',
        'name_desc'  => 'Z-A',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view report wh-ing'), 403);

        // Date range validation (maksimal 1 tahun)
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $start = \Carbon\Carbon::parse($request->date_from);
            $end   = \Carbon\Carbon::parse($request->date_to);
            if ($start->diffInDays($end) > 366) {
                return $request->ajax()
                    ? response()->json(['error' => 'Rentang tanggal maksimal 1 tahun (366 hari).'], 422)
                    : back()->with('error', 'Rentang tanggal maksimal 1 tahun (366 hari).');
            }
        }

        // ── DataTables: Rekap (server-side) ──────────────────────────────────
        if ($request->ajax() && $request->filled('tab') && $request->tab === 'rekap') {
            return $this->rekapData($request);
        }

        // ── DataTables: Mutasi (client-side, hasil dihitung di sini) ─────────
        if ($request->ajax() && $request->filled('tab') && $request->tab === 'mutasi') {
            return response()->json(['data' => $this->computeMutasi($request)]);
        }

        // ── DataTables: Pergerakan (server-side) ─────────────────────────────
        if ($request->ajax() && $request->filled('tab') && $request->tab === 'pergerakan') {
            return $this->pergerakanData($request);
        }

        // ── DataTables: Opname per Batch (server-side) ────────────────────────
        if ($request->ajax() && $request->filled('tab') && $request->tab === 'opname') {
            return $this->opnameData($request);
        }

        // ── Halaman awal ─────────────────────────────────────────────────────
        $suppliers = Supplier::whereIn('id', function ($q) {
            $q->select('supplier_id')
                ->from((new Stock)->getTable())
                ->where('warehouses_category', self::CATEGORY)
                ->whereNotNull('supplier_id');
        })->orderBy('supplier_name')->orderBy('id')->get()
            ->map(fn($s) => [
                'id'   => $s->id,
                'name' => $s->supplier_name ?? $s->full_name ?? 'Supplier #' . $s->id,
            ])->values();

        $statusQc = ['Release', 'Check QC', 'Tolak', 'Karantina'];
        $movementTypes = ['Masuk', 'Keluar', 'Sampling', 'Reject', 'Stok Awal'];
        $page = 'Report Gudang BB';
        $activeTab = $request->get('tab', 'rekap');
        $action = $request->filled('action') ? $request->input('action') : 'list';
        $sortOptions = self::SORT_LABELS;

        return view('pages.admin.report.bahan_baku.index', compact(
            'suppliers',
            'statusQc',
            'movementTypes',
            'sortOptions',
            'page',
            'activeTab',
            'action'
        ));
    }

    // ── Rekap Stok ──────────────────────────────────────────────────────────────

    private function rekapData(Request $request)
    {
        $stockTable = (new Stock)->getTable();

        $query = Stock::with(['item', 'supplier', 'warehouse', 'uom'])
            ->where('warehouses_category', self::CATEGORY);

        $this->applyStockFilters($query, $request, false);
        $this->applyQuerySort(
            $query,
            $request,
            $stockTable . '.date_in',
            $stockTable . '.id',
            $this->stockItemNameExpression()
        );

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('item_name', fn($r) => optional($r->item)->ingredient_name ?? '-')
            ->addColumn('supplier_name', fn($r) => $r->supplier_name ?? optional($r->supplier)->full_name ?? '-')
            ->addColumn('uom_name', fn($r) => uom_lowest_label($r->uom) ?: ($r->uom_name ?? '-'))
            ->addColumn('qty_total_disp', fn($r) => fmt_qty($r->qty_total_display))
            ->addColumn('qty_available_disp', fn($r) => fmt_qty($r->qty_available_display))
            ->addColumn('qty_reserved_disp', fn($r) => fmt_qty($r->qty_reserved_display))
            ->addColumn('status_badge', function ($r) {
                $color = self::STATUS_QC_COLORS[$r->status_qc] ?? 'badge-secondary';
                return '<span class="badge ' . $color . '">' . e($r->status_qc ?? '-') . '</span>';
            })
            ->addColumn('date_in_disp', fn($r) => $r->date_in ? $r->date_in->format('d/m/Y') : '-')
            ->addColumn('expiry_disp', fn($r) => $r->expiry_date ? $r->expiry_date->format('d/m/Y') : '-')
            ->rawColumns(['status_badge'])
            ->make(true);
    }

    private function applyStockFilters($query, Request $request, bool $useDates = true)
    {
        if ($request->filled('item_id')) {
            $query->where('item_type', 'IngredientsTechnical')
                ->where('item_id', $request->item_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status_qc') && $request->status_qc !== 'all') {
            $query->where('status_qc', $request->status_qc);
        }

        if ($useDates) {
            if ($request->filled('date_from')) {
                $query->whereDate('date_in', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('date_in', '<=', $request->date_to);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('item', function ($iq) use ($search) {
                        $iq->where('ingredient_name', 'like', "%{$search}%");
                    });
            });
        }
    }

    // ── Mutasi (Kartu Stok per item) ───────────────────────────────────────────

    /**
     * Hitung mutasi per item dalam periode.
     * Saldo dihitung via running balance mundur dari qty_available per batch
     * (metode sama seperti halaman detail & export pergerakan stok).
     *
     * @return array
     */
    private function computeMutasi(Request $request): array
    {
        $from = $request->filled('date_from') ? \Carbon\Carbon::parse($request->date_from)->startOfDay() : null;
        $to   = $request->filled('date_to') ? \Carbon\Carbon::parse($request->date_to)->endOfDay() : null;

        $movementQuery = StockMovement::with(['stock'])
            ->whereHas('stock', function ($q) use ($request) {
                $q->where('warehouses_category', self::CATEGORY);
                if ($request->filled('item_id')) {
                    $q->where('item_type', 'IngredientsTechnical')->where('item_id', $request->item_id);
                }
                if ($request->filled('supplier_id')) {
                    $q->where('supplier_id', $request->supplier_id);
                }
            });

        // Butuh semua movement >= awal periode (termasuk yang setelah akhir periode)
        // agar saldo akhir periode bisa dihitung mundur dari qty_available.
        if ($from) {
            $movementQuery->whereDate('transaction_date', '>=', $from->format('Y-m-d'));
        }

        $movements = $movementQuery
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('stock_id');

        if ($movements->isEmpty()) {
            return [];
        }

        $stockIds = $movements->keys();
        $stocks = Stock::with(['item', 'uom'])
            ->whereIn('id', $stockIds)
            ->get()
            ->keyBy('id');

        $perItem = [];

        foreach ($movements as $stockId => $items) {
            $stock = $stocks->get($stockId);
            if (!$stock) continue;

            $key = $stock->item_type . ':' . $stock->item_id;
            if (!isset($perItem[$key])) {
                $perItem[$key] = [
                    'item_name'   => optional($stock->item)->ingredient_name ?? 'Item #' . $stock->item_id,
                    'uom_name'    => uom_lowest_label($stock->uom) ?: ($stock->uom_name ?? '-'),
                    'batch_count' => 0,
                    'saldo_awal'  => 0.0,
                    'masuk'       => 0.0,
                    'keluar'      => 0.0,
                    'saldo_akhir' => 0.0,
                    '_first_date' => null,
                    '_last_date'  => null,
                ];
            }

            // Saldo akhir periode = qty_available dikurangi semua movement setelah akhir periode
            $saldoAkhir = (float) $stock->qty_available;
            $masuk   = 0.0;
            $keluar  = 0.0;
            $netPeriod = 0.0;

            foreach ($items as $mv) {
                $d = $mv->transaction_date;
                $qty = (float) $mv->qty_change;

                if ($to && $d->endOfDay()->greaterThan($to)) {
                    // movement setelah akhir periode → kurangi dari saldo akhir
                    $saldoAkhir -= $qty;
                    continue;
                }

                // dalam periode
                $dateKey = $d ? $d->format('Y-m-d') : null;
                if ($dateKey) {
                    if ($perItem[$key]['_first_date'] === null || $dateKey < $perItem[$key]['_first_date']) {
                        $perItem[$key]['_first_date'] = $dateKey;
                    }
                    if ($perItem[$key]['_last_date'] === null || $dateKey > $perItem[$key]['_last_date']) {
                        $perItem[$key]['_last_date'] = $dateKey;
                    }
                }

                if ($qty >= 0) {
                    $masuk += $qty;
                } else {
                    $keluar += abs($qty);
                }
                $netPeriod += $qty;
            }

            $perItem[$key]['saldo_awal']  += $saldoAkhir - $netPeriod;
            $perItem[$key]['masuk']       += $masuk;
            $perItem[$key]['keluar']      += $keluar;
            $perItem[$key]['saldo_akhir'] += $saldoAkhir;
            $perItem[$key]['batch_count']++;
        }

        $rows = collect($perItem)->map(function ($r) {
            return [
                'item_name'   => $r['item_name'],
                'uom_name'    => $r['uom_name'],
                'batch_count' => $r['batch_count'],
                'saldo_awal'  => fmt_qty($r['saldo_awal']),
                'masuk'       => fmt_qty($r['masuk']),
                'keluar'      => fmt_qty($r['keluar']),
                'saldo_akhir' => fmt_qty($r['saldo_akhir']),
                // Baris tanpa transaksi dalam periode ditaruh di bawah saat sort tanggal.
                '_first_date' => $r['_first_date'] ?? '9999-12-31',
                '_last_date'  => $r['_last_date'] ?? '0000-00-00',
            ];
        });

        $sort = $this->sortKey($request);

        if ($sort === 'name_asc' || $sort === 'name_desc') {
            $rows = $rows->sortBy(
                'item_name',
                SORT_NATURAL | SORT_FLAG_CASE,
                $sort === 'name_desc'
            );
        } elseif ($sort === 'date_asc') {
            $rows = $rows->sortBy('item_name', SORT_NATURAL | SORT_FLAG_CASE)->sortBy('_first_date');
        } else {
            $rows = $rows->sortBy('item_name', SORT_NATURAL | SORT_FLAG_CASE)->sortByDesc('_last_date');
        }

        return $rows->values()->map(function ($r) {
            unset($r['_first_date'], $r['_last_date']);
            return $r;
        })->all();
    }

    // ── Pergerakan Detail ──────────────────────────────────────────────────────

    private function pergerakanData(Request $request)
    {
        $table = (new StockMovement)->getTable();
        $stockTable = (new Stock)->getTable();

        $query = StockMovement::with(['stock.item', 'stock.uom', 'creator'])
            ->selectRaw(
                "(SELECT s.qty_available FROM {$stockTable} s WHERE s.id = {$table}.stock_id)
                    - COALESCE((
                        SELECT SUM(m2.qty_change) FROM {$table} m2
                        WHERE m2.stock_id = {$table}.stock_id
                          AND (m2.transaction_date > {$table}.transaction_date
                               OR (m2.transaction_date = {$table}.transaction_date AND m2.id > {$table}.id))
                    ), 0) AS sisa, {$table}.*"
            )
            ->whereHas('stock', fn($q) => $q->where('warehouses_category', self::CATEGORY));

        if ($request->filled('item_id')) {
            $query->whereHas('stock', fn($q) => $q->where('item_type', 'IngredientsTechnical')->where('item_id', $request->item_id));
        }
        if ($request->filled('supplier_id')) {
            $query->whereHas('stock', fn($q) => $q->where('supplier_id', $request->supplier_id));
        }
        if ($request->filled('movement_type') && $request->movement_type !== 'all') {
            $query->where($table . '.movement_type', $request->movement_type);
        }
        if ($request->filled('date_from')) {
            $query->whereDate($table . '.transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate($table . '.transaction_date', '<=', $request->date_to);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $table) {
                $q->where($table . '.batch_number', 'like', "%{$search}%")
                    ->orWhereHas('stock.item', function ($iq) use ($search) {
                        $iq->where('ingredient_name', 'like', "%{$search}%");
                    });
            });
        }

        $this->applyQuerySort(
            $query,
            $request,
            $table . '.transaction_date',
            $table . '.id',
            $this->movementItemNameExpression()
        );

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('tanggal', fn($r) => $r->transaction_date ? $r->transaction_date->format('d/m/Y') : '-')
            ->addColumn('batch_number', fn($r) => $r->batch_number ?? $r->stock->batch_number ?? '-')
            ->addColumn('item_name', fn($r) => optional($r->stock?->item)->ingredient_name ?? '-')
            ->addColumn('movement_badge', function ($r) {
                $color = self::MOVEMENT_COLORS[$r->movement_type] ?? 'badge-secondary';
                return '<span class="badge ' . $color . '">' . e($r->movement_type ?? '-') . '</span>';
            })
            ->addColumn('qty_change_disp', fn($r) => ($r->qty_change >= 0 ? '+' : '') . fmt_qty($r->qty_change))
            ->addColumn('sisa_disp', fn($r) => fmt_qty($r->sisa ?? 0))
            ->addColumn('reference_no', fn($r) => $r->reference_no ?? '-')
            ->addColumn('notes', fn($r) => $r->notes ?? '-')
            ->rawColumns(['movement_badge'])
            ->make(true);
    }

    // ── Opname Stok per Batch ─────────────────────────────────────────────────

    private function opnameData(Request $request)
    {
        $stockTable = (new Stock)->getTable();

        $query = Stock::with(['item', 'supplier'])
            ->where('warehouses_category', self::CATEGORY);

        $this->applyStockFilters($query, $request, false);
        $this->applyQuerySort(
            $query,
            $request,
            $stockTable . '.date_in',
            $stockTable . '.id',
            $this->stockItemNameExpression()
        );

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('item_name', fn($r) => optional($r->item)->ingredient_name ?? '-')
            ->addColumn('supplier_name', fn($r) => $r->supplier_name ?? optional($r->supplier)->full_name ?? '-')
            ->addColumn('stok_disp', fn($r) => fmt_qty($r->qty_available_display))
            ->addColumn('stok_real', fn($r) => '')
            ->addColumn('selisih', fn($r) => '')
            ->addColumn('ed_disp', fn($r) => $r->expiry_date ? $r->expiry_date->format('d/m/Y') : 'no ED')
            ->orderColumn('stok_disp', fn($query, $dir) => $query->orderBy('qty_available', $dir))
            ->make(true);
    }

    // ── Charts & Summary ───────────────────────────────────────────────────────

    public function charts(Request $request)
    {
        abort_unless(auth()->user()->can('view report wh-ing'), 403);

        $stockQuery = Stock::with('item')->where('warehouses_category', self::CATEGORY);
        $this->applyStockFilters($stockQuery, $request, false);
        $stocks = $stockQuery->get();

        $totalBatch = $stocks->count();
        $totalItem  = $stocks->pluck('item_id')->unique()->count();
        $qtyAvailable = $stocks->sum(fn($s) => (float) $s->qty_available_display);
        $expiring = $stocks->filter(fn($s) => $s->expiry_date && $s->expiry_date->between(now()->startOfDay(), now()->addDays(30)))->count();

        $statusLabels = ['Release', 'Check QC', 'Tolak', 'Karantina'];
        $statusColors = ['#2ecc71', '#f39c12', '#e74c3c', '#3498db'];
        $statusValues = array_map(
            fn($st) => $stocks->where('status_qc', $st)->count(),
            $statusLabels
        );

        $topItems = $stocks
            ->reject(fn($s) => optional($s->item)?->is_unlimited)
            ->groupBy(fn($s) => optional($s->item)->ingredient_name ?? 'Item #' . $s->item_id)
            ->map(fn($group) => (float) $group->sum(fn($s) => (float) $s->qty_available_display))
            ->sortDesc()
            ->take(10)
            ->map(fn($qty, $name) => ['name' => $name, 'qty' => $qty])
            ->values()
            ->all();

        // Mutasi bulanan (berdasarkan movement dalam rentang tanggal)
        $mm = $this->monthlyMutasi($request);

        return response()->json([
            'summary' => [
                'total_batch'    => $totalBatch,
                'total_item'     => $totalItem,
                'qty_available'  => fmt_qty($qtyAvailable),
                'expiring'       => $expiring,
            ],
            'status_qc' => [
                'labels' => $statusLabels,
                'values' => $statusValues,
                'colors' => $statusColors,
            ],
            'top_items' => $topItems,
            'monthly'   => $mm,
        ]);
    }

    private function monthlyMutasi(Request $request): array
    {
        $monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $masuk = array_fill(0, 12, 0.0);
        $keluar = array_fill(0, 12, 0.0);

        $query = StockMovement::with(['stock'])
            ->whereHas('stock', fn($q) => $q->where('warehouses_category', self::CATEGORY));

        if ($request->filled('item_id')) {
            $query->whereHas('stock', fn($q) => $q->where('item_type', 'IngredientsTechnical')->where('item_id', $request->item_id));
        }
        if ($request->filled('supplier_id')) {
            $query->whereHas('stock', fn($q) => $q->where('supplier_id', $request->supplier_id));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        foreach ($query->get(['transaction_date', 'qty_change']) as $mv) {
            $month = (int) $mv->transaction_date->format('n') - 1;
            $qty = (float) $mv->qty_change;
            if ($qty >= 0) $masuk[$month] += $qty;
            else $keluar[$month] += abs($qty);
        }

        return [
            'labels' => $monthLabels,
            'masuk'  => array_map(fn($v) => round($v, 3), $masuk),
            'keluar' => array_map(fn($v) => round($v, 3), $keluar),
        ];
    }

    // ── Search item (select2) ──────────────────────────────────────────────────

    public function searchItems(Request $request)
    {
        abort_unless(auth()->user()->can('view report wh-ing'), 403);

        $search = trim($request->get('q', ''));
        $id = (int) $request->get('id', 0);

        $query = IngredientsTechnical::orderBy('ingredient_name')
            ->whereIn('id', function ($q) {
                $q->select('item_id')
                    ->from((new Stock)->getTable())
                    ->where('warehouses_category', self::CATEGORY)
                    ->where('item_type', 'IngredientsTechnical');
            });

        if ($id > 0) {
            $query->where('id', $id);
        } elseif ($search) {
            $query->where('ingredient_name', 'like', "%{$search}%");
        }

        return response()->json([
            'results' => $query->limit(20)->get()->map(fn($it) => [
                'id'   => $it->id,
                'text' => $it->ingredient_name,
            ]),
        ]);
    }

    // ── Print PDF ───────────────────────────────────────────────────────────────

    public function printPdf(Request $request)
    {
        abort_unless(auth()->user()->can('view report wh-ing'), 403);
        set_time_limit(300);

        $tab = $request->get('tab', 'rekap');

        // Print mutasi/pergerakan: rentang tanggal maksimal 3 bulan
        if (in_array($tab, ['mutasi', 'pergerakan'])
            && $request->filled('date_from') && $request->filled('date_to')) {
            $start = \Carbon\Carbon::parse($request->date_from);
            $end   = \Carbon\Carbon::parse($request->date_to);
            if ($start->copy()->addMonths(3)->lte($end)) {
                return back()->with('error', 'Rentang tanggal maksimal 3 bulan untuk print.');
            }
        }

        if ($tab === 'mutasi') {
            $rows = $this->computeMutasi($request);
        } else {
            $rows = $this->buildExportRows($request, $tab);
        }

        if (empty($rows)) {
            abort(404, 'Tidak ada data untuk dicetak.');
        }

        $filters = [
            'date_from' => $request->get('date_from'),
            'date_to'   => $request->get('date_to'),
            'item'      => $this->itemLabel($request->get('item_id')),
            'supplier'  => $this->supplierLabel($request->get('supplier_id')),
            'status_qc' => $request->get('status_qc'),
            'movement'  => $request->get('movement_type'),
            'sort'      => $this->sortLabel($request),
        ];

        $titles = [
            'rekap'      => 'REKAP STOK GUDANG BB',
            'mutasi'     => 'MUTASI (KARTU STOK) GUDANG BB',
            'pergerakan' => 'PERGERAKAN STOK GUDANG BB',
            'opname'     => 'STOCK OPNAME GUDANG BB',
        ];

        $orientation = $tab === 'opname' ? 'P' : 'L';

        $pdf = new \App\Fpdf\ReportGudangBBFpdf($titles[$tab] ?? 'LAPORAN GUDANG BB', $filters, $orientation);
        $content = $pdf->build($rows, $tab);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename($tab) . '"',
        ]);
    }

    // ── Export ─────────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('export report wh-ing'), 403);
        set_time_limit(300);

        $tab = $request->get('tab', 'rekap');

        // Export mutasi/pergerakan: rentang tanggal maksimal 3 bulan
        if (in_array($tab, ['mutasi', 'pergerakan'])
            && $request->filled('date_from') && $request->filled('date_to')) {
            $start = \Carbon\Carbon::parse($request->date_from);
            $end   = \Carbon\Carbon::parse($request->date_to);
            if ($start->copy()->addMonths(3)->lte($end)) {
                return back()->with('error', 'Rentang tanggal maksimal 3 bulan untuk export.');
            }
        }

        if ($tab === 'mutasi') {
            $rows = $this->computeMutasi($request);
        } else {
            $rows = $this->buildExportRows($request, $tab);
        }

        $filters = [
            'date_from' => $tab === 'opname' ? null : $request->get('date_from'),
            'date_to'   => $tab === 'opname' ? null : $request->get('date_to'),
            'item'      => $this->itemLabel($request->get('item_id')),
            'supplier'  => $this->supplierLabel($request->get('supplier_id')),
            'status_qc' => $request->get('status_qc'),
            'movement'  => $request->get('movement_type'),
            'sort'      => $this->sortLabel($request),
        ];

        return (new BahanBakuReportExport())->download($rows, $tab, $filters);
    }

    private function buildExportRows(Request $request, string $tab): array
    {
        $stockTable = (new Stock)->getTable();

        if ($tab === 'pergerakan') {
            $table = (new StockMovement)->getTable();
            $stockTable = (new Stock)->getTable();

            $query = StockMovement::with(['stock.item', 'stock.uom'])
                ->selectRaw(
                    "(SELECT s.qty_available FROM {$stockTable} s WHERE s.id = {$table}.stock_id)
                        - COALESCE((
                            SELECT SUM(m2.qty_change) FROM {$table} m2
                            WHERE m2.stock_id = {$table}.stock_id
                              AND (m2.transaction_date > {$table}.transaction_date
                                   OR (m2.transaction_date = {$table}.transaction_date AND m2.id > {$table}.id))
                        ), 0) AS sisa, {$table}.*"
                )
                ->whereHas('stock', fn($q) => $q->where('warehouses_category', self::CATEGORY));

            if ($request->filled('item_id')) {
                $query->whereHas('stock', fn($q) => $q->where('item_type', 'IngredientsTechnical')->where('item_id', $request->item_id));
            }
            if ($request->filled('supplier_id')) {
                $query->whereHas('stock', fn($q) => $q->where('supplier_id', $request->supplier_id));
            }
            if ($request->filled('movement_type') && $request->movement_type !== 'all') {
                $query->where($table . '.movement_type', $request->movement_type);
            }
            if ($request->filled('date_from')) {
                $query->whereDate($table . '.transaction_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate($table . '.transaction_date', '<=', $request->date_to);
            }
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search, $table) {
                    $q->where($table . '.batch_number', 'like', "%{$search}%");
                });
            }

            $this->applyQuerySort(
                $query,
                $request,
                $table . '.transaction_date',
                $table . '.id',
                $this->movementItemNameExpression()
            );

            return $query->get()->map(fn($r) => [
                'tanggal'       => $r->transaction_date ? $r->transaction_date->format('d/m/Y') : '-',
                'batch_number'  => $r->batch_number ?? $r->stock->batch_number ?? '-',
                'item_name'     => optional($r->stock?->item)->ingredient_name ?? '-',
                'movement_type' => $r->movement_type ?? '-',
                'qty_change'    => ($r->qty_change >= 0 ? '+' : '') . fmt_qty($r->qty_change),
                'sisa'          => fmt_qty($r->sisa ?? 0),
                'reference_no'  => $r->reference_no ?? '-',
                'notes'         => $r->notes ?? '-',
            ])->all();
        }

        if ($tab === 'opname') {
            $query = Stock::with(['item', 'supplier'])
                ->where('warehouses_category', self::CATEGORY);

            $this->applyStockFilters($query, $request, false);
            $this->applyQuerySort(
                $query,
                $request,
                $stockTable . '.date_in',
                $stockTable . '.id',
                $this->stockItemNameExpression()
            );

            return $query->get()->map(fn($r) => [
                'batch_number'  => $r->batch_number ?? '-',
                'item_name'     => optional($r->item)->ingredient_name ?? '-',
                'supplier_name' => $r->supplier_name ?? optional($r->supplier)->full_name ?? '-',
                'stok'          => fmt_qty($r->qty_available_display),
                'stok_real'     => '',
                'selisih'       => '',
                'ed'            => $r->expiry_date ? $r->expiry_date->format('d/m/Y') : 'no ED',
            ])->all();
        }

        // Default: rekap
        $query = Stock::with(['item', 'supplier', 'warehouse', 'uom'])
            ->where('warehouses_category', self::CATEGORY);

        $this->applyStockFilters($query, $request, false);
        $this->applyQuerySort(
            $query,
            $request,
            $stockTable . '.date_in',
            $stockTable . '.id',
            $this->stockItemNameExpression()
        );

        return $query->get()->map(fn($r) => [
            'batch_number'   => $r->batch_number ?? '-',
            'item_name'      => optional($r->item)->ingredient_name ?? '-',
            'item_category'  => $r->item_category ?? '-',
            'supplier_name'  => $r->supplier_name ?? optional($r->supplier)->full_name ?? '-',
            'uom_name'       => uom_lowest_label($r->uom) ?: ($r->uom_name ?? '-'),
            'qty_total'      => fmt_qty($r->qty_total_display),
            'qty_available'  => fmt_qty($r->qty_available_display),
            'qty_reserved'   => fmt_qty($r->qty_reserved_display),
            'status_qc'      => $r->status_qc ?? '-',
            'date_in'        => $r->date_in ? $r->date_in->format('d/m/Y') : '-',
            'expiry_date'    => $r->expiry_date ? $r->expiry_date->format('d/m/Y') : '-',
        ])->all();
    }

    // ── Sorting ─────────────────────────────────────────────────────────────────

    private function sortKey(Request $request): string
    {
        $sort = (string) $request->get('filter_sort', 'date_desc');

        return array_key_exists($sort, self::SORT_LABELS) ? $sort : 'date_desc';
    }

    private function sortLabel(Request $request): string
    {
        return self::SORT_LABELS[$this->sortKey($request)];
    }

    /**
     * DataTables mengirim order[0][column] hanya ketika user meng-klik header kolom.
     * Jika ada, urutan dari header tabel menang atas filter Urutan.
     */
    private function hasExplicitDataTableOrder(Request $request): bool
    {
        $order = $request->input('order');

        return is_array($order)
            && isset($order[0])
            && is_array($order[0])
            && array_key_exists('column', $order[0]);
    }

    private function stockItemNameExpression(): string
    {
        $stockTable = (new Stock)->getTable();
        $itemTable = (new IngredientsTechnical)->getTable();

        return "(SELECT i.ingredient_name FROM {$itemTable} i "
            . "WHERE i.id = {$stockTable}.item_id AND {$stockTable}.item_type = 'IngredientsTechnical')";
    }

    private function movementItemNameExpression(): string
    {
        $movementTable = (new StockMovement)->getTable();
        $stockTable = (new Stock)->getTable();
        $itemTable = (new IngredientsTechnical)->getTable();

        return "(SELECT i.ingredient_name FROM {$itemTable} i "
            . "INNER JOIN {$stockTable} s ON s.id = {$movementTable}.stock_id "
            . "WHERE i.id = s.item_id AND s.item_type = 'IngredientsTechnical')";
    }

    private function applyQuerySort(
        $query,
        Request $request,
        string $dateColumn,
        string $idColumn,
        ?string $nameExpression = null
    ): void {
        if ($this->hasExplicitDataTableOrder($request)) {
            return;
        }

        $sort = $this->sortKey($request);
        $direction = str_ends_with($sort, '_asc') ? 'asc' : 'desc';

        if (str_starts_with($sort, 'name_') && $nameExpression !== null) {
            // Nama kosong ditaruh di paling bawah untuk A-Z maupun Z-A.
            $query->orderByRaw(
                '(' . $nameExpression . ' IS NULL OR TRIM(' . $nameExpression . ") = '') ASC"
            );
            $query->orderByRaw('LOWER(COALESCE(' . $nameExpression . ", '')) {$direction}");
            $query->orderBy($dateColumn, 'desc')->orderBy($idColumn, 'desc');
            return;
        }

        $query->orderBy($dateColumn, $direction)->orderBy($idColumn, 'desc');
    }

    private function itemLabel($id): string
    {
        if (!$id) return '-';
        $item = IngredientsTechnical::find((int) $id);
        return $item ? $item->ingredient_name : '-';
    }

    private function supplierLabel($id): string
    {
        if (!$id) return '-';
        $supplier = Supplier::find((int) $id);
        return $supplier ? ($supplier->supplier_name ?? $supplier->full_name ?? 'Supplier #' . $supplier->id) : '-';
    }
}