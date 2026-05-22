<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Production;
use App\Models\ProductionItem;
use App\Models\PpicMaterialCheck;
use App\Models\ResourceMachine;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProduksiController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = ProductionItem::query()->setEagerLoads([])
                ->select([
                    'pi.*',
                    'p.production_no',
                    'p.netto as production_netto',
                    'p.qty_po as production_qty_po',
                    'p.qty_production as production_qty_production',
                    'p.total_production as production_total_production',
                    'p.total_lot as production_total_lot',
                    'p.notes as production_notes',
                    'p.check_id',
                    'p.formula_id as production_formula_id',
                    'p.uom_id as production_uom_id',
                    'p.machine_id as production_machine_id',
                    'c.overhead_type',
                    'c.overhead_value',
                    'c.po_id',
                    'c.po_item_id',
                    'c.formula_id as check_formula_id',
                    'c.uom_id as check_uom_id',
                    'po.po_number',
                    'poi.product_id',
                    'poi.qty as po_item_qty',
                    'prod.name as product_name',
                    'b.brand_name',
                    'f.formula_no',
                    'u.symbol as uom_symbol',
                    'mc.machine_name as batch_machine_name',
                    'mp.machine_name as prod_machine_name',
                ])
                ->from('t_production_items as pi')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->leftJoin('t_ppic_material_check as c', 'p.check_id', '=', 'c.id')
                ->leftJoin('t_purchase_orders as po', 'c.po_id', '=', 'po.id')
                ->leftJoin('t_purchase_orders_items as poi', 'c.po_item_id', '=', 'poi.id')
                ->leftJoin('t_formula as f', function($j) {
                    $j->whereRaw('COALESCE(p.formula_id, c.formula_id) = f.id');
                })
                ->leftJoin('m_uom as u', function($j) {
                    $j->whereRaw('COALESCE(p.uom_id, c.uom_id) = u.id');
                })
                ->leftJoin('m_products as prod', 'poi.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('m_resource_machine as mc', 'pi.machine_id', '=', 'mc.id')
                ->leftJoin('m_resource_machine as mp', 'p.machine_id', '=', 'mp.id')
                ->orderByDesc('pi.created_at');

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('pi.status', $request->status);
            }

            $fmtQty = function($v) {
                return (float)$v == (int)$v ? (int)$v : rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
            };

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('info_po', function($pi) use ($fmtQty) {
                    $poNumber = $pi->po_number ?? '-';
                    $qtyPo = $pi->po_item_qty ?? 0;
                    $overhead = '';
                    if ($pi->overhead_type && $pi->overhead_type !== 'None') {
                        $ohVal = $fmtQty($pi->overhead_value);
                        $suffix = $pi->overhead_type === 'Persentase' ? '%' : ($pi->uom_symbol ?? '');
                        $overhead = '<br><small class="text-muted">OH: ' . $ohVal . ' ' . $suffix . '</small>';
                    }
                    $mesin = $pi->batch_machine_name ?? $pi->prod_machine_name ?? '-';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $poNumber . '</strong>'
                        . '<br><small class="text-muted">Qty PO: ' . $fmtQty($qtyPo) . '</small>'
                        . $overhead
                        . '<br><small class="text-muted"><i class="fa fa-cog"></i> ' . $mesin . '</small>'
                        . '</div>';
                })
                ->addColumn('product_info', function($pi) use ($fmtQty) {
                    $productName = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    $formulaNo = $pi->formula_no ?? '-';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $productName . '</strong><br>'
                        . '<small class="text-muted">#' . $formulaNo . '</small>'
                        . '</div>';
                })
                ->addColumn('batch_info', function($pi) {
                    return '<div style="line-height:1.6"><strong>' . $pi->batch_no . '</strong></div>';
                })
                ->addColumn('tgl_produksi', function($pi) {
                    $date = $pi->production_date;
                    $dateVal = $date ? date('Y-m-d', strtotime($date)) : '';
                    return '<input type="date" class="form-control input-sm tgl-produksi-input status-' . $pi->status . '" data-id="' . $pi->id . '" value="' . $dateVal . '">';
                })
                ->addColumn('netto_qty', function($pi) use ($fmtQty) {
                    $netto = $pi->production_netto ? $fmtQty($pi->production_netto) . ' ' . ($pi->uom_symbol ?? '') : '-';
                    $qtyBatch = $fmtQty($pi->qty) . ' gr';
                    return '<div style="line-height:1.6">'
                        . '<span>Netto: ' . $netto . '</span><br>'
                        . '<span>Qty Batch: ' . $qtyBatch . '</span>'
                        . '</div>';
                })
                ->addColumn('estimasi', function($pi) use ($fmtQty) {
                    $nettoVal = (float)($pi->production_netto ?? 0);
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
                    $qtyInUom = (float)$pi->qty / $kgFactor;
                    $hasil    = ($nettoVal > 0) ? $qtyInUom / $nettoVal : 0;
                    $estimasi = number_format($hasil, 0, ',', '.');
                    return '<div style="line-height:1.6"><strong>' . $estimasi . ' pcs</strong></div>';
                })
                ->addColumn('status', function($pi) {
                    $statuses = [
                        'pending' => 'Pending',
                        'planned' => 'Direncanakan',
                        'in_progress' => 'Diproses',
                        'completed' => 'Selesai',
                        'rejected' => 'Ditolak',
                    ];
                    $html = '<select class="form-control input-sm status-select status-' . $pi->status . '" data-id="' . $pi->id . '">';
                    foreach ($statuses as $val => $label) {
                        $sel = $pi->status === $val ? ' selected' : '';
                        $html .= '<option value="' . $val . '"' . $sel . '>' . $label . '</option>';
                    }
                    $html .= '</select>';
                    return $html;
                })
                ->addColumn('action', function($pi) {
                    $btn = '<a href="' . route('ppic.produksi.show-item', $pi->id) . '" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Detail</a>';
                    $btn .= ' <button type="button" class="btn btn-warning btn-xs btn-edit-item" data-id="' . $pi->id . '" data-batch="' . e($pi->batch_no) . '" data-qty="' . $pi->qty . '" data-production_date="' . $pi->production_date . '" data-expired_date="' . $pi->expired_date . '" data-machine_id="' . $pi->machine_id . '" data-status="' . $pi->status . '"><i class="fa fa-pencil"></i> Edit</button>';
                    return $btn;
                })
                ->filterColumn('product_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('prod.name', 'like', "%{$keyword}%")
                          ->orWhere('b.brand_name', 'like', "%{$keyword}%")
                          ->orWhere('f.formula_no', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('info_po', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('po.po_number', 'like', "%{$keyword}%")
                          ->orWhere('mc.machine_name', 'like', "%{$keyword}%")
                          ->orWhere('mp.machine_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('batch_info', function($query, $keyword) {
                    $query->where('pi.batch_no', 'like', "%{$keyword}%");
                })
                ->rawColumns(['info_po', 'product_info', 'batch_info', 'tgl_produksi', 'netto_qty', 'estimasi', 'status', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Produksi';
        $statusCounts = [
            'pending' => ProductionItem::where('status', 'pending')->count(),
            'planned' => ProductionItem::where('status', 'planned')->count(),
            'in_progress' => ProductionItem::where('status', 'in_progress')->count(),
            'completed' => ProductionItem::where('status', 'completed')->count(),
            'rejected' => ProductionItem::where('status', 'rejected')->count(),
        ];
        $totalCount = array_sum($statusCounts);
        $machines = ResourceMachine::where('status', 'Active')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);
        return view('pages.admin.ppic.produksi.index', compact('page', 'statusCounts', 'totalCount', 'machines'));
    }

    public function create()
    {
        $machines = ResourceMachine::where('status', 'Active')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);

        $yearMonth = date('ym');
        $lastBatch = ProductionItem::where('batch_no', 'like', $yearMonth . '%')
            ->orderBy('id', 'desc')->first();
        $batchSeq = $lastBatch && preg_match('/^(\d{4})\s(\d{3})/', $lastBatch->batch_no, $m) ? (int) $m[2] + 1 : 1;

        $page = 'PPIC - Rencana Produksi';
        return view('pages.admin.ppic.produksi.create', compact('page', 'machines', 'yearMonth', 'batchSeq'));
    }

    public function createWithCheck(PpicMaterialCheck $check)
    {
        return redirect()->route('ppic.produksi.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'check_id' => 'required|exists:t_ppic_material_check,id',
            'po_id' => 'required|exists:t_purchase_orders,id',
            'po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'product_id' => 'required|exists:m_products,id',
            'formula_id' => 'required|exists:t_formula,id',
            'netto' => 'required|numeric',
            'uom_id' => 'nullable|exists:m_uom,id',
            'qty_po' => 'required|integer|min:0',
            'qty_production' => 'required|numeric|min:0',
            'total_production' => 'required|numeric|min:0',
            'total_lot' => 'required|numeric|min:0',
            'machine_id' => 'required|exists:m_resource_machine,id',
            'warehouse_id' => 'nullable|exists:m_warehouse,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.batch_no' => 'required|string',
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.production_date' => 'required|date',
            'items.*.expired_date' => 'nullable|date',
        ]);

        $check = PpicMaterialCheck::with('productions')->find($validated['check_id']);
        $producedQty = $check->productions->sum('qty_production');
        $remainingQty = $check->qty_produksi - $producedQty;

        if ($validated['qty_production'] > $remainingQty) {
            return redirect()->route('ppic.produksi.index')
                ->with('error', 'Qty produksi melebihi sisa (' . $remainingQty . ').');
        }

        $validated['production_no'] = $this->generateProductionNo();
        $validated['created_by'] = Auth::id();

        $production = Production::create($validated);

        foreach ($validated['items'] as $item) {
            $production->items()->create([
                'batch_no' => $item['batch_no'],
                'lot_total' => 1,
                'qty' => $item['qty'],
                'qty_produced' => 0,
                'qty_rejected' => 0,
                'uom_id' => $validated['uom_id'],
                'production_date' => $item['production_date'] ?? $validated['production_date'],
                'expired_date' => $item['expired_date'] ?? null,
                'machine_id' => $validated['machine_id'],
                'status' => 'pending',
            ]);
        }

        return redirect()->route('ppic.produksi.index')
            ->with('success', 'Produksi ' . $validated['production_no'] . ' berhasil dibuat.');
    }

    public function show(Production $production)
    {
        $production->load([
            'check.purchaseOrder.customer',
            'check.poItem.product.brand',
            'check.formula',
            'check.uom',
            'items.machine',
            'machine',
            'creator',
        ]);

        $uomSymbol = $production->check->uom->symbol ?? 'gr';
        $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;

        $page = 'PPIC - Detail Produksi';
        return view('pages.admin.ppic.produksi.show', compact('page', 'production', 'kgFactor', 'uomSymbol'));
    }

    public function showItem(ProductionItem $item)
    {
        $item->load([
            'production.check.purchaseOrder.customer',
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'production.machine',
            'production.creator',
            'machine',
        ]);

        $uomSymbol = $item->production?->check?->uom?->symbol ?? 'gr';
        $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;

        $machines = ResourceMachine::where('status', 'Active')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);

        $page = 'PPIC - Detail Batch';
        return view('pages.admin.ppic.produksi.show-item', compact('page', 'item', 'kgFactor', 'uomSymbol', 'machines'));
    }

    public function apiChecks(Request $request)
    {
        $search = $request->input('search');

        $query = PpicMaterialCheck::with([
            'purchaseOrder', 'poItem.product.brand', 'formula', 'uom',
        ])
        ->withCount('details as total_details')
        ->withCount(['details as cukup_details' => function ($q) {
            $q->where('status_ketersediaan', 'CUKUP');
        }])
        ->havingRaw('cukup_details * 1.0 / NULLIF(total_details, 0) >= 0.8');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->whereHas('purchaseOrder', function($po) use ($search) {
                    $po->where('po_number', 'like', "%{$search}%");
                })
                ->orWhereHas('poItem.product', function($p) use ($search) {
                    $p->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('formula', function($f) use ($search) {
                    $f->where('formula_no', 'like', "%{$search}%");
                });
            });
        }

        $checks = $query->orderByDesc('created_at')
            ->paginate(20);

        $mapped = $checks->getCollection()->filter(function ($c) {
            $remaining = $c->qty_produksi - $c->productions()->sum('qty_production');
            return $remaining > 0;
        })->map(function ($c) {
            $remaining = $c->qty_produksi - $c->productions()->sum('qty_production');
            $po = $c->purchaseOrder->po_number ?? 'PO#' . $c->po_id;
            $qty = rtrim(rtrim(number_format($remaining, 3, '.', ''), '0'), '.');

            return [
                'id' => $c->id,
                'text' => "{$po} ({$qty})",
                'po' => $po,
                'product' => $c->poItem && $c->poItem->product
                    ? ($c->poItem->product->brand->brand_name ?? '') . ' ' . $c->poItem->product->name : '-',
                'formula' => $c->formula->formula_no ?? '-',
                'netto' => $c->netto_produk,
                'uom' => $c->uom->symbol ?? '',
                'uom_id' => $c->uom_id,
                'qty_po' => $c->poItem->qty ?? 0,
                'qty_remaining' => $qty,
                'qty_prod' => $c->qty_produksi,
                'po_id' => $c->po_id,
                'po_item_id' => $c->po_item_id,
                'product_id' => $c->poItem->product_id ?? '',
                'formula_id' => $c->formula_id,
                'overhead_type' => $c->overhead_type,
                'overhead_value' => (float) $c->overhead_value,
            ];
        })->values();

        return response()->json([
            'results' => $mapped,
            'pagination' => [
                'more' => $checks->currentPage() < $checks->lastPage(),
            ],
        ]);
    }

    public function updateItem(Request $request, ProductionItem $item)
    {
        $request->validate([
            'qty' => 'nullable|numeric|min:0',
            'production_date' => 'nullable|date',
            'expired_date' => 'nullable|date',
            'machine_id' => 'nullable|exists:m_resource_machine,id',
            'status' => 'nullable|in:pending,planned,in_progress,completed,rejected',
        ]);

        $data = array_filter($request->only(['qty', 'production_date', 'expired_date', 'machine_id', 'status']), fn($v) => !is_null($v));

        if (empty($data)) {
            return response()->json(['message' => 'Tidak ada data yang diubah.'], 422);
        }

        $item->update($data);

        return response()->json(['success' => true, 'message' => 'Item produksi berhasil diperbarui.']);
    }

    public function updateRencana(Request $request, $id)
    {
        $request->validate([
            'production_date' => 'nullable|date',
            'status' => 'nullable|in:pending,planned,in_progress,completed,rejected',
        ]);

        $data = array_filter($request->only(['production_date', 'status']), fn($v) => !is_null($v));
        if (empty($data)) {
            return response()->json(['message' => 'Tidak ada data yang diubah.'], 422);
        }

        $item = ProductionItem::findOrFail($id);
        $item->update($data);

        return response()->json(['success' => true, 'message' => 'Rencana produksi berhasil diperbarui.']);
    }

    protected function generateProductionNo(): string
    {
        $prefix = 'PRO/' . date('Y/m');
        $last = Production::where('production_no', 'like', $prefix . '/%')
            ->orderBy('id', 'desc')->first();
        $seq = $last ? ((int) substr($last->production_no, -4)) + 1 : 1;
        return $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    protected function generateBatchNo(int $productionId, int $seq): string
    {
        return 'BATCH/' . date('Ymd') . '/' . str_pad($productionId, 4, '0', STR_PAD_LEFT) . '/' . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
