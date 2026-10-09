<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\PembelianReportExport;
use App\Http\Controllers\Controller;
use App\Models\ProcurementOrder;
use App\Models\ProcurementOrderAdditionalCost;
use App\Models\ProcurementOrderItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PembelianReportController extends Controller
{
    private const ITEM_TYPE_LABELS = [
        'INGREDIENT' => 'Bahan Baku',
        'PACKAGING'  => 'Kemasan',
        'OTHER'      => 'Lainnya',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view report purchasing'), 403);

        // ── Date validation (maksimal 1 tahun) ─────────────────────────────
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $start = \Carbon\Carbon::parse($request->date_from);
            $end   = \Carbon\Carbon::parse($request->date_to);
            if ($start->diffInDays($end) > 366) {
                return $request->ajax()
                    ? response()->json(['error' => 'Rentang tanggal maksimal 1 tahun (366 hari).'], 422)
                    : back()->with('error', 'Rentang tanggal maksimal 1 tahun (366 hari).');
            }
        }

        // ── DataTable daftar item (join header) ─────────────────────────────
        if ($request->ajax() && $request->filled('tab') && $request->tab === 'item') {
            return $this->itemData($request);
        }

        // ── DataTable daftar PO / List Header ──────────────────────────────
        if ($request->ajax() && !$request->has('monthly') && !$request->has('top_items') && !$request->has('top_suppliers') && !$request->has('top_bb')) {
            $query = ProcurementOrder::with(['supplier', 'createdBy'])
                ->select('t_procurement_order.*')
                ->selectSub(function ($q) {
                    $q->from('t_procurement_order_additional_costs')
                        ->whereRaw('t_procurement_order_additional_costs.procurement_order_id = t_procurement_order.id')
                        ->selectRaw('COALESCE(SUM(amount), 0)');
                }, 'biaya_tambahan_total');
            $this->applyPoFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_number_link', fn($r) => '<a href="' . route('procurement-orders.show', $r->id) . '" style="font-weight:bold;color:#1a73e8">' . $r->po_number . '</a>')
                ->addColumn('po_date_display', fn($r) => $r->po_date ? $r->po_date->format('d/m/Y') : '-')
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('status_badge', function ($r) {
                    $e = ProcurementOrder::$statusMap[$r->status] ?? ['label' => $r->status, 'color' => 'default'];
                    return '<span class="badge badge-' . $e['color'] . '">' . e($e['label']) . '</span>';
                })
                ->addColumn('grand_total_display', fn($r) => 'Rp' . number_format((float) $r->grand_total, 0, ',', '.'))
                ->addColumn('ppn_display', fn($r) => $r->tax_amount > 0 ? 'Rp' . number_format((float) $r->tax_amount, 0, ',', '.') : '-')
                ->addColumn('biaya_tambahan_display', fn($r) => $r->biaya_tambahan_total > 0 ? 'Rp' . number_format((float) $r->biaya_tambahan_total, 0, ',', '.') : '-')
                ->rawColumns(['po_number_link', 'status_badge'])
                ->orderColumn('grand_total_display', fn($q, $dir) => $q->orderBy('grand_total', $dir))
                ->orderColumn('ppn_display', fn($q, $dir) => $q->orderBy('tax_amount', $dir))
                ->orderColumn('biaya_tambahan_display', fn($q, $dir) => $q->orderBy('biaya_tambahan_total', $dir))
                ->make(true);
        }

        // ── Data chart / analisis ───────────────────────────────────────────
        if ($request->ajax() && ($request->has('monthly') || $request->has('top_items') || $request->has('top_suppliers') || $request->has('top_bb'))) {
            return $this->chartData($request);
        }

        $page = 'Report Purchasing';
        $statusOptions = ['Draft', 'Sent', 'InDelivery', 'Partial', 'Received', 'Return'];
        return view('pages.admin.report.pembelian.index', compact('page', 'statusOptions'));
    }

    // ── DataTable List Item ────────────────────────────────────────────────

    private function itemData(Request $request)
    {
        $query = ProcurementOrderItem::select(
            't_procurement_order_item.*',
            'po_hdr.po_number',
            'po_hdr.po_date',
            'po_hdr.supplier_id as po_supplier_id',
            'po_hdr.tax_amount'
        )
            ->selectSub(function ($q) {
                $q->from('t_procurement_order_additional_costs')
                    ->whereRaw('t_procurement_order_additional_costs.procurement_order_id = t_procurement_order_item.procurement_order_id')
                    ->selectRaw('COALESCE(SUM(amount), 0)');
            }, 'biaya_tambahan_total')
            ->with(['uom', 'procurementOrder.supplier', 'ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom'])
            ->join('t_procurement_order as po_hdr', 'po_hdr.id', '=', 't_procurement_order_item.procurement_order_id');

        $this->applyItemFilters($query, $request);

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('po_number_link', fn($r) => '<a href="' . route('procurement-orders.show', $r->procurement_order_id) . '" style="font-weight:bold;color:#1a73e8">' . $r->po_number . '</a>')
            ->addColumn('po_date_display', fn($r) => $r->po_date ? date('d/m/Y', strtotime($r->po_date)) : '-')
            ->addColumn('item_name_display', function ($r) {
                if ($r->item_type === 'PACKAGING' && $r->packagingType) {
                    return \App\Models\PackagingType::formatDisplayName($r->packagingType);
                }
                if ($r->item_type === 'INGREDIENT' && $r->ingredientTechnical) {
                    return $r->ingredientTechnical->ingredient_name;
                }
                return $r->item_name;
            })
            ->addColumn('type_label', fn($r) => self::ITEM_TYPE_LABELS[$r->item_type] ?? $r->item_type)
            ->addColumn('supplier_name', fn($r) => $r->procurementOrder?->supplier?->full_name ?? '-')
            ->addColumn('qty_unit', function ($r) {
                $qty = rtrim(rtrim(number_format((float) $r->quantity, 4, ',', '.'), '0'), ',');
                return $qty . ' ' . (optional($r->uom)->symbol ?: '-');
            })
            ->addColumn('price_disp', fn($r) => $r->idr_result != 0 ? 'Rp' . number_format((float) $r->idr_result, 0, ',', '.') : '-')
            ->addColumn('total_disp', fn($r) => 'Rp' . number_format((float) $r->total_price, 0, ',', '.'))
            ->addColumn('ppn_display', fn($r) => $r->tax_amount > 0 ? 'Rp' . number_format((float) $r->tax_amount, 0, ',', '.') : '-')
            ->addColumn('biaya_tambahan_display', fn($r) => $r->biaya_tambahan_total > 0 ? 'Rp' . number_format((float) $r->biaya_tambahan_total, 0, ',', '.') : '-')
            ->rawColumns(['po_number_link'])
            ->make(true);
    }

    // ── Query helpers ──────────────────────────────────────────────────────

    /**
     * Filter untuk query model ProcurementOrder (header).
     * Status Cancelled SELALU dikeluarkan dari analisis.
     */
    private function applyPoFilters($query, Request $request)
    {
        $query->where('status', '!=', 'Cancelled');

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('item_type') && $request->item_type !== 'all') {
            $query->whereHas('items', fn($q) => $q->where('item_type', $request->item_type));
        }
        if ($request->filled('item_name')) {
            $query->whereHas('items', function ($q) use ($request) {
                $q->where('t_procurement_order_item.item_name', 'like', '%' . $request->item_name . '%')
                  ->orWhereHas('ingredientTechnical', fn($iq) => $iq->where('ingredient_name', 'like', '%' . $request->item_name . '%'));
            });
        }
        if ($request->filled('po_number')) {
            $query->where('po_number', 'like', '%' . $request->po_number . '%');
        }
        if ($request->filled('date_from')) {
            $query->whereDate('po_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('po_date', '<=', $request->date_to);
        }
    }

    /**
     * Filter untuk query item (sudah join po_hdr). Status Cancelled selalu dikeluarkan.
     */
    private function applyItemFilters($query, Request $request)
    {
        $query->where('po_hdr.status', '!=', 'Cancelled');

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('po_hdr.supplier_id', $request->supplier_id);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('po_hdr.status', $request->status);
        }
        if ($request->filled('item_type') && $request->item_type !== 'all') {
            $query->where('t_procurement_order_item.item_type', $request->item_type);
        }
        if ($request->filled('item_name')) {
            $query->where(function ($q) use ($request) {
                $q->where('t_procurement_order_item.item_name', 'like', '%' . $request->item_name . '%')
                  ->orWhereHas('ingredientTechnical', fn($iq) => $iq->where('ingredient_name', 'like', '%' . $request->item_name . '%'));
            });
        }
        if ($request->filled('po_number')) {
            $query->where('po_hdr.po_number', 'like', '%' . $request->po_number . '%');
        }
        if ($request->filled('date_from')) {
            $query->whereDate('po_hdr.po_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('po_hdr.po_date', '<=', $request->date_to);
        }
    }

// ── Chart / analisis ───────────────────────────────────────────────────

    private function chartData(Request $request)
    {
        $monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        // ── POs terfilter (untuk summary + monthly + top supplier) ──────────
        $poQuery = ProcurementOrder::with('supplier');
        $this->applyPoFilters($poQuery, $request);
        $pos = $poQuery->get(['id', 'po_date', 'grand_total', 'supplier_id', 'status']);

        $totalNominal = $pos->sum(fn($p) => (float) $p->grand_total);
        $totalPo      = $pos->count();

        $nominalMonthly = array_fill(0, 12, 0.0);
        $poMonthly      = array_fill(0, 12, 0);
        foreach ($pos as $p) {
            if (!$p->po_date) continue;
            $m = (int) $p->po_date->format('n') - 1;
            $nominalMonthly[$m] += (float) $p->grand_total;
            $poMonthly[$m]++;
        }
        $monthly = [];
        for ($i = 0; $i < 12; $i++) {
            $monthly[] = [
                'bulan'   => $monthLabels[$i],
                'nominal' => round($nominalMonthly[$i], 2),
                'po'      => $poMonthly[$i],
            ];
        }

        // ── Top 10 supplier (by jumlah PO) ──────────────────────────────────
        $supplierGroups = $pos->groupBy('supplier_id');
        $topSuppliers = $supplierGroups->map(function ($group) {
            $first = $group->first();
            return [
                'supplier' => $first->supplier?->full_name ?? ('Supplier #' . $first->supplier_id),
                'po'       => $group->count(),
                'nominal'  => round($group->sum(fn($p) => (float) $p->grand_total), 2),
            ];
        })->sortByDesc('po')->take(10)->values()->all();

        // ── Top 10 supplier (by total nilai/nominal pembelian) ──────────────
        $topSuppliersPrice = $supplierGroups->map(function ($group) {
            $first = $group->first();
            return [
                'supplier' => $first->supplier?->full_name ?? ('Supplier #' . $first->supplier_id),
                'po'       => $group->count(),
                'nominal'  => round($group->sum(fn($p) => (float) $p->grand_total), 2),
            ];
        })->sortByDesc('nominal')->take(10)->values()->all();

        // ── Jumlah baris item (menghormati filter item) ─────────────────────
        $itemCountQuery = ProcurementOrderItem::select(DB::raw('COUNT(t_procurement_order_item.id) as cnt'))
            ->join('t_procurement_order as po_hdr', 'po_hdr.id', '=', 't_procurement_order_item.procurement_order_id');
        $this->applyItemFilters($itemCountQuery, $request);
        $totalItems = (int) $itemCountQuery->value('cnt');

        // ── Top 10 barang (by total quantity) ───────────────────────────────
        $topItems = $this->topItemRows($request, null);

        // ── Top 10 barang (by total price/nilai pembelian) ─────────────────
        $topItemsPrice = $this->topItemRows($request, null, 'total_value');

        // ── Top 10 bahan baku / BB (item_type INGREDIENT) ───────────────────
        $topBb = $this->topItemRows($request, 'INGREDIENT');

        // ── Distribusi tipe item (by total qty) ─────────────────────────────
        $typeQuery = ProcurementOrderItem::select(
            't_procurement_order_item.item_type',
            DB::raw('SUM(t_procurement_order_item.quantity) as total_qty')
        )
            ->join('t_procurement_order as po_hdr', 'po_hdr.id', '=', 't_procurement_order_item.procurement_order_id');
        $this->applyItemFilters($typeQuery, $request);
        $typeDist = $typeQuery
            ->groupBy('t_procurement_order_item.item_type')
            ->get()
            ->map(fn($r) => [
                'type'       => $r->item_type,
                'type_label' => self::ITEM_TYPE_LABELS[$r->item_type] ?? $r->item_type,
                'qty'        => round((float) $r->total_qty, 4),
            ])
            ->all();

        return response()->json([
            'summary' => [
                'total_nominal' => round($totalNominal, 2),
                'total_po'      => $totalPo,
                'total_items'   => $totalItems,
                'top_supplier'  => $topSuppliers[0]['supplier'] ?? '-',
            ],
            'months'       => $monthLabels,
            'monthly'      => $monthly,
            'top_suppliers'=> $topSuppliers,
            'top_suppliers_price' => $topSuppliersPrice,
            'top_items'    => $topItems,
            'top_items_price' => $topItemsPrice,
            'top_bb'       => $topBb,
            'type_dist'    => $typeDist,
        ]);
    }

    private function topItemRows(Request $request, ?string $forceType, string $orderBy = 'total_qty'): array
    {
        $query = ProcurementOrderItem::select(
            't_procurement_order_item.item_name',
            't_procurement_order_item.item_type',
            't_procurement_order_item.item_id',
            DB::raw('SUM(t_procurement_order_item.quantity) as total_qty'),
            DB::raw('SUM(t_procurement_order_item.total_price) as total_value')
        )
            ->join('t_procurement_order as po_hdr', 'po_hdr.id', '=', 't_procurement_order_item.procurement_order_id');

        $this->applyItemFilters($query, $request);

        if ($forceType) {
            $query->where('t_procurement_order_item.item_type', $forceType);
        }

        $rows = $query
            ->groupBy('t_procurement_order_item.item_type', 't_procurement_order_item.item_id', 't_procurement_order_item.item_name')
            ->orderByDesc($orderBy)
            ->limit(10)
            ->get();

        $ingredients = \App\Models\IngredientsTechnical::whereIn('id', $rows->pluck('item_id'))
            ->get()->keyBy('id');
        $packagings = \App\Models\PackagingType::with(['product.brand', 'uom'])
            ->whereIn('id', $rows->pluck('item_id'))
            ->get()->keyBy('id');

        return $rows->map(function ($r) use ($ingredients, $packagings) {
            if ($r->item_type === 'INGREDIENT' && isset($ingredients[$r->item_id])) {
                $name = $ingredients[$r->item_id]->ingredient_name;
            } elseif ($r->item_type === 'PACKAGING' && isset($packagings[$r->item_id])) {
                $name = \App\Models\PackagingType::formatDisplayName($packagings[$r->item_id]);
            } else {
                $name = $r->item_name;
            }

            return [
                'name'       => $name,
                'type'       => $r->item_type,
                'type_label' => self::ITEM_TYPE_LABELS[$r->item_type] ?? $r->item_type,
                'qty'        => round((float) $r->total_qty, 4),
                'value'      => round((float) $r->total_value, 2),
            ];
        })->all();
    }

    // ── Export ─────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('export report purchasing'), 403);

        set_time_limit(300);

        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        if ($dateFrom && $dateTo) {
            $start = \Carbon\Carbon::parse($dateFrom);
            $end   = \Carbon\Carbon::parse($dateTo);
            if ($start->diffInDays($end) > 366) {
                return back()->with('error', 'Rentang tanggal maksimal 1 tahun (366 hari).');
            }
        }

        // Daftar PO
        $poQuery = ProcurementOrder::with('supplier')
            ->select('t_procurement_order.*')
            ->selectSub(function ($q) {
                $q->from('t_procurement_order_additional_costs')
                    ->whereRaw('t_procurement_order_additional_costs.procurement_order_id = t_procurement_order.id')
                    ->selectRaw('COALESCE(SUM(amount), 0)');
            }, 'biaya_tambahan_total');
        $this->applyPoFilters($poQuery, $request);
        $pos = $poQuery->orderByDesc('po_date')->get()->map(fn($r) => [
            'po_number' => $r->po_number,
            'po_date'   => $r->po_date ? $r->po_date->format('d/m/Y') : '-',
            'supplier'  => $r->supplier?->full_name ?? '-',
            'status'    => ProcurementOrder::$statusMap[$r->status]['label'] ?? $r->status,
            'ppn'       => (float) $r->tax_amount,
            'biaya_tambahan' => (float) $r->biaya_tambahan_total,
            'grand_total' => (float) $r->grand_total,
        ])->all();

        if (empty($pos)) {
            return back()->with('error', 'Tidak ada data pembelian untuk diexport.');
        }

        $topItems       = $this->topItemRows($request, null);
        $topSuppliers   = $this->topSupplierRows($request);
        $topBb          = $this->topItemRows($request, 'INGREDIENT');
        $items          = $this->exportItemRows($request);
        $costs          = $this->exportCostRows($request);

        $export = new PembelianReportExport();
        return $export->download($pos, $topItems, $topSuppliers, $topBb, $items, $costs, $dateFrom, $dateTo);
    }

    private function exportCostRows(Request $request): array
    {
        $query = ProcurementOrder::with('additionalCosts')
            ->whereHas('additionalCosts');

        $this->applyPoFilters($query, $request);

        $rows = [];
        foreach ($query->get(['id', 'po_number', 'po_date']) as $po) {
            foreach ($po->additionalCosts as $cost) {
                $rows[] = [
                    'po_number'  => $po->po_number,
                    'po_date'    => $po->po_date ? $po->po_date->format('d/m/Y') : '-',
                    'type'       => $cost->type === 'charge_ex' ? 'Eksternal' : 'Internal',
                    'description'=> $cost->description,
                    'amount'     => (float) $cost->amount,
                ];
            }
        }

        usort($rows, fn($a, $b) => strcmp($b['po_date'], $a['po_date']));

        return $rows;
    }

    private function exportItemRows(Request $request): array
    {
        $query = ProcurementOrderItem::select(
            't_procurement_order_item.*',
            'po_hdr.po_number',
            'po_hdr.po_date',
            'po_hdr.supplier_id as po_supplier_id',
            'po_hdr.tax_amount',
            'po_hdr.grand_total'
        )
            ->selectSub(function ($q) {
                $q->from('t_procurement_order_additional_costs')
                    ->whereRaw('t_procurement_order_additional_costs.procurement_order_id = t_procurement_order_item.procurement_order_id')
                    ->selectRaw('COALESCE(SUM(amount), 0)');
            }, 'biaya_tambahan_total')
            ->with(['uom', 'procurementOrder.supplier', 'ingredientTechnical', 'packagingType.product.brand', 'packagingType.uom'])
            ->join('t_procurement_order as po_hdr', 'po_hdr.id', '=', 't_procurement_order_item.procurement_order_id');

        $this->applyItemFilters($query, $request);

        return $query->orderByDesc('po_hdr.po_date')->get()->map(function ($r) {
            if ($r->item_type === 'PACKAGING' && $r->packagingType) {
                $name = \App\Models\PackagingType::formatDisplayName($r->packagingType);
            } elseif ($r->item_type === 'INGREDIENT' && $r->ingredientTechnical) {
                $name = $r->ingredientTechnical->ingredient_name;
            } else {
                $name = $r->item_name;
            }

            $qty = rtrim(rtrim(number_format((float) $r->quantity, 4, ',', '.'), '0'), ',');

            return [
                'po_number' => $r->po_number,
                'po_date'   => $r->po_date ? date('d/m/Y', strtotime($r->po_date)) : '-',
                'item_name' => $name,
                'item_type' => self::ITEM_TYPE_LABELS[$r->item_type] ?? $r->item_type,
                'supplier'  => $r->procurementOrder?->supplier?->full_name ?? '-',
                'qty_unit'  => $qty . ' ' . (optional($r->uom)->symbol ?: '-'),
                'price'     => (float) $r->idr_result,
                'total'     => (float) $r->total_price,
                'ppn'       => (float) ($r->tax_amount ?? 0),
                'biaya_tambahan' => (float) ($r->biaya_tambahan_total ?? 0),
            ];
        })->all();
    }

    private function topSupplierRows(Request $request): array
    {
        $poQuery = ProcurementOrder::with('supplier');
        $this->applyPoFilters($poQuery, $request);
        $pos = $poQuery->get(['supplier_id', 'grand_total']);

        return $pos->groupBy('supplier_id')->map(function ($group) {
            $first = $group->first();
            return [
                'supplier' => $first->supplier?->full_name ?? ('Supplier #' . $first->supplier_id),
                'po'       => $group->count(),
                'nominal'  => round($group->sum(fn($p) => (float) $p->grand_total), 2),
            ];
        })->sortByDesc('po')->take(10)->values()->all();
    }

    // ── Select2 AJAX ───────────────────────────────────────────────────────

    public function searchSuppliers(Request $request)
    {
        abort_unless(auth()->user()->can('view report purchasing'), 403);

        $q = $request->get('q', '');
        $suppliers = Supplier::where('supplier_name', 'like', "%{$q}%")
            ->orderBy('supplier_name')
            ->limit(20)
            ->get(['id', 'prefix', 'supplier_name']);

        return response()->json(['results' => $suppliers->map(fn($s) => [
            'id'   => $s->id,
            'text' => $s->full_name,
        ])]);
    }
}