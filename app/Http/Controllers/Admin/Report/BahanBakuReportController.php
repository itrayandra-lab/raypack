<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\BahanBakuReportExport;
use App\Helpers\UnitConverter;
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

    /** Validasi tanggal dipakai bersama oleh tabel, grafik, export, dan print. */
    private function dateRangeError(Request $request): ?string
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return null;
        }

        $max = now()->startOfDay();

        $start = \Carbon\Carbon::parse($request->date_from)->startOfDay();
        $end   = \Carbon\Carbon::parse($request->date_to)->startOfDay();

        if ($start->gt($end)) {
            return 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
        }

        if ($end->gt($max)) {
            return 'Tanggal akhir maksimal ' . $max->format('d/m/Y') . '.';
        }

        if ($end->gt($start->copy()->addMonths(3)->subDay())) {
            return 'Rentang tanggal maksimal 3 bulan.';
        }

        return null;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view report wh-ing'), 403);

        if ($error = $this->dateRangeError($request)) {
            return $request->ajax()
                ? response()->json(['error' => $error], 422)
                : back()->with('error', $error);
        }

        // ── DataTables: Rekap (server-side) ──────────────────────────────────
        if ($request->ajax() && $request->filled('tab') && $request->tab === 'rekap') {
            return $this->rekapData($request);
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

        $movementTypes = ['Masuk', 'Keluar', 'Sampling', 'Reject', 'Stok Awal'];
        $page = 'Report Gudang BB';
        $activeTab = $request->get('tab', 'rekap');
        if (!in_array($activeTab, ['rekap', 'pergerakan', 'opname'], true)) {
            $activeTab = 'rekap';
        }
        $action = $request->filled('action') ? $request->input('action') : 'list';
        $sortOptions = self::SORT_LABELS;
        $tabCounts = $this->tabCounts($request);
        $itemSummary = $this->itemSummary($request);
        $movementSummary = $this->movementSummary($request);

        return view('pages.admin.report.bahan_baku.index', compact(
            'suppliers',
            'movementTypes',
            'sortOptions',
            'page',
            'activeTab',
            'action',
            'tabCounts',
            'itemSummary',
            'movementSummary'
        ));
    }

    /** Jumlah ringkas untuk kartu tab di bagian atas halaman. */
    private function tabCounts(Request $request): array
    {
        $movementTable = (new StockMovement)->getTable();

        $rekapQuery = Stock::where('warehouses_category', self::CATEGORY);
        $this->applyStockFilters($rekapQuery, $request, true);
        $rekapCount = $rekapQuery->count();

        $movementQuery = StockMovement::whereHas(
            'stock',
            fn($q) => $q->where('warehouses_category', self::CATEGORY)
        );
        if ($request->filled('item_id')) {
            $movementQuery->whereHas('stock', fn($q) => $q
                ->where('item_type', 'IngredientsTechnical')
                ->where('item_id', $request->item_id));
        }
        if ($request->filled('supplier_id')) {
            $movementQuery->whereHas('stock', fn($q) => $q->where('supplier_id', $request->supplier_id));
        }
        if ($request->filled('movement_type') && $request->movement_type !== 'all') {
            $movementQuery->where($movementTable . '.movement_type', $request->movement_type);
        }
        if ($request->filled('date_from')) {
            $movementQuery->whereDate($movementTable . '.transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $movementQuery->whereDate($movementTable . '.transaction_date', '<=', $request->date_to);
        }

        return [
            'rekap'      => $rekapCount,
            'pergerakan' => $movementQuery->count(),
            'opname'     => $rekapCount,
        ];
    }

    /** Ringkasan qty bahan yang sedang dipilih di filter Nama Item. */
    private function itemSummary(Request $request): ?array
    {
        if (!$request->filled('item_id')) {
            return null;
        }

        $query = Stock::with(['item', 'uom'])
            ->where('warehouses_category', self::CATEGORY)
            ->where('item_type', 'IngredientsTechnical')
            ->where('item_id', $request->item_id);
        $this->applyStockFilters($query, $request, true);

        $stocks = $query->get();
        $first  = $stocks->first();
        $item   = IngredientsTechnical::find($request->item_id);
        // qty_*_display sudah dikonversi ke satuan tampilan (kg/L), bukan satuan terendah.
        $uom    = $first ? ($first->uom->symbol ?? ($first->uom_name ?? '')) : '';

        return [
            'item_name'     => $item->ingredient_name ?? ('Item #' . $request->item_id),
            'batches'       => $stocks->count(),
            'qty_available' => fmt_qty($stocks->sum(fn($s) => (float) $s->qty_available_display)),
            'qty_total'     => fmt_qty($stocks->sum(fn($s) => (float) $s->qty_total_display)),
            'uom'           => $uom,
        ];
    }

    /** Ringkasan transaksi per jenis movement untuk tab Riwayat Transaksi Stok. */
    private function movementSummary(Request $request): ?array
    {
        if (!$request->filled('item_id')) {
            return null;
        }

        $movementTable = (new StockMovement)->getTable();
        $stockTable    = (new Stock)->getTable();

        $query = DB::table($movementTable)
            ->join($stockTable, $stockTable . '.id', '=', $movementTable . '.stock_id')
            ->where($stockTable . '.warehouses_category', self::CATEGORY)
            ->whereNull($stockTable . '.deleted_at')
            ->where($stockTable . '.item_type', 'IngredientsTechnical')
            ->where($stockTable . '.item_id', $request->item_id)
            ->select(
                $movementTable . '.movement_type',
                DB::raw('COUNT(*) AS trx_count'),
                DB::raw('SUM(' . $movementTable . '.qty_change) AS qty_total')
            )
            ->groupBy($movementTable . '.movement_type');

        if ($request->filled('supplier_id')) {
            $query->where($stockTable . '.supplier_id', $request->supplier_id);
        }
        if ($request->filled('movement_type') && $request->movement_type !== 'all') {
            $query->where($movementTable . '.movement_type', $request->movement_type);
        }
        if ($request->filled('date_from')) {
            $query->whereDate($movementTable . '.transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate($movementTable . '.transaction_date', '<=', $request->date_to);
        }

        $representative = Stock::with('uom')
            ->where('warehouses_category', self::CATEGORY)
            ->where('item_type', 'IngredientsTechnical')
            ->where('item_id', $request->item_id)
            ->first();
        $symbol   = $representative?->uom?->symbol ?? '';
        $converter = app(UnitConverter::class);

        $rows = $query->get()->map(function ($r) use ($converter, $symbol) {
            $raw = (float) $r->qty_total;
            try {
                $qty = $converter->fromLowest(abs($raw), $symbol);
            } catch (\Throwable $e) {
                $qty = abs($raw);
            }

            return [
                'type'  => $r->movement_type ?? '-',
                'count' => (int) $r->trx_count,
                'qty'   => fmt_qty($qty),
            ];
        })->values()->all();

        if (!$rows) {
            return null;
        }

        $item = IngredientsTechnical::find($request->item_id);

        return [
            'item_name' => $item->ingredient_name ?? ('Item #' . $request->item_id),
            'rows'      => $rows,
            'uom'       => $symbol,
        ];
    }

    // ── Rekap Stok ──────────────────────────────────────────────────────────────

    private function rekapData(Request $request)
    {
        $stockTable = (new Stock)->getTable();

        $query = Stock::with(['item', 'supplier', 'warehouse', 'uom'])
            ->where('warehouses_category', self::CATEGORY);

        $this->applyStockFilters($query, $request, true);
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
            ->with([
                'tabCounts'   => $this->tabCounts($request),
                'itemSummary' => $this->itemSummary($request),
            ])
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

        // Default: batch dengan stok 0 (atau kurang) disembunyikan.
        if (!$request->boolean('show_empty')) {
            $query->where('qty_available', '>', 0);
        }

        if ($useDates) {
            if ($request->filled('date_from')) {
                $query->whereDate('date_in', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('date_in', '<=', $request->date_to);
            }
        }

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
            ->with([
                'tabCounts'       => $this->tabCounts($request),
                'movementSummary' => $this->movementSummary($request),
            ])
            ->make(true);
    }

    // ── Opname Stok per Batch ─────────────────────────────────────────────────

    private function opnameData(Request $request)
    {
        $stockTable = (new Stock)->getTable();

        $query = Stock::with(['item', 'supplier'])
            ->where('warehouses_category', self::CATEGORY);

        $this->applyStockFilters($query, $request, true);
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
            ->with([
                'tabCounts'   => $this->tabCounts($request),
                'itemSummary' => $this->itemSummary($request),
            ])
            ->make(true);
    }

    // ── Charts & Summary ───────────────────────────────────────────────────────

    public function charts(Request $request)
    {
        abort_unless(auth()->user()->can('view report wh-ing'), 403);

        $stockQuery = Stock::with('item')->where('warehouses_category', self::CATEGORY);
        $this->applyStockFilters($stockQuery, $request, true);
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
            'tab_counts' => $this->tabCounts($request),
            'item_summary' => $this->itemSummary($request),
            'movement_summary' => $this->movementSummary($request),
        ]);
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

        if ($error = $this->dateRangeError($request)) {
            return back()->with('error', $error);
        }

        $rows = $this->buildExportRows($request, $tab);

        if (empty($rows)) {
            abort(404, 'Tidak ada data untuk dicetak.');
        }

        $filters = [
            'date_from' => $request->get('date_from'),
            'date_to'   => $request->get('date_to'),
            'item'      => $this->itemLabel($request->get('item_id')),
            'supplier'  => $this->supplierLabel($request->get('supplier_id')),
            'movement'  => $request->get('movement_type'),
            'sort'      => $this->sortLabel($request),
        ];

        $titles = [
            'rekap'      => 'REKAP STOK GUDANG BB',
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

        if ($error = $this->dateRangeError($request)) {
            return back()->with('error', $error);
        }

        $rows = $this->buildExportRows($request, $tab);

        $filters = [
            'date_from' => $tab === 'opname' ? null : $request->get('date_from'),
            'date_to'   => $tab === 'opname' ? null : $request->get('date_to'),
            'item'      => $this->itemLabel($request->get('item_id')),
            'supplier'  => $this->supplierLabel($request->get('supplier_id')),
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

            $this->applyStockFilters($query, $request, true);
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

        $this->applyStockFilters($query, $request, true);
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