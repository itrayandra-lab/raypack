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
use Yajra\DataTables\Facades\DataTables;

class ProduksiController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = ProductionItem::with([
                'production.check.purchaseOrder',
                'production.check.poItem.product.brand',
                'production.check.formula',
                'production.check.uom',
                'production.purchaseOrder',
                'production.formula',
                'production.uom',
                'machine',
            ])
            ->select('t_production_items.*')
            ->orderByDesc('created_at');

            $fmtQty = function($v) {
                return (float)$v == (int)$v ? (int)$v : rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
            };

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('product_info', function($pi) use ($fmtQty) {
                    $prod = $pi->production?->check?->poItem?->product ?? null;
                    $productName = $prod ? (($prod->brand->brand_name ?? '') . ' ' . $prod->name) : '-';
                    $formulaNo = $pi->production?->formula?->formula_no ?? $pi->production?->check?->formula?->formula_no ?? '-';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $productName . '</strong><br>'
                        . '<small class="text-muted">#' . $formulaNo . '</small>'
                        . '</div>';
                })
                ->addColumn('batch_info', function($pi) {
                    return '<div style="line-height:1.6"><strong>' . $pi->batch_no . '</strong></div>';
                })
                ->addColumn('tgl_produksi', function($pi) {
                    $hasDate = $pi->production_date ? true : false;
                    $text = $hasDate ? date('d/m/Y', strtotime($pi->production_date)) : 'Atur Rencana';
                    $dateVal = $hasDate ? date('Y-m-d', strtotime($pi->production_date)) : '';
                    return '<span class="btn-atur-rencana label label-' . ($hasDate ? 'primary' : 'warning') . '" style="cursor:pointer;font-size:11px;display:inline-block;padding:4px 8px;position:relative;" data-tt="Klik disini untuk atur rencana" data-id="' . $pi->id . '" data-batch="' . $pi->batch_no . '" data-production-date="' . $dateVal . '" data-status="' . $pi->status . '"><i class="fa fa-calendar"></i> ' . $text . '<span class="tt-hover">Klik disini untuk atur rencana</span></span>';
                })
                ->addColumn('netto_qty', function($pi) use ($fmtQty) {
                    $netto = $pi->production?->netto ? $fmtQty($pi->production->netto) . ' ' . ($pi->production?->uom?->symbol ?? $pi->production?->check?->uom?->symbol ?? '') : '-';
                    $qtyBatch = $fmtQty($pi->qty) . ' gr';
                    return '<div style="line-height:1.6">'
                        . '<span>Netto: ' . $netto . '</span><br>'
                        . '<span>Qty Batch: ' . $qtyBatch . '</span>'
                        . '</div>';
                })
                ->addColumn('estimasi', function($pi) use ($fmtQty) {
                    $nettoVal = (float)($pi->production?->netto ?? 0);
                    $qtyVal   = (float)$pi->qty;
                    $hasil    = ($nettoVal > 0) ? $qtyVal / $nettoVal : 0;
                    $estimasi = $fmtQty($hasil);
                    return '<div style="line-height:1.6"><strong>' . $estimasi . ' pcs</strong></div>';
                })
                ->addColumn('status', function($pi) {
                    $labels = ['pending' => 'label-default', 'planned' => 'label-primary', 'in_progress' => 'label-warning', 'completed' => 'label-success', 'rejected' => 'label-danger'];
                    $statusText = ucfirst(str_replace('_', ' ', $pi->status));
                    $dateVal = $pi->production_date ? date('Y-m-d', strtotime($pi->production_date)) : '';
                    return '<span class="btn-atur-rencana label ' . ($labels[$pi->status] ?? 'label-default') . '" style="cursor:pointer;position:relative;" data-tt="Klik disini untuk atur rencana" data-id="' . $pi->id . '" data-batch="' . $pi->batch_no . '" data-production-date="' . $dateVal . '" data-status="' . $pi->status . '"><i class="fa fa-pencil-square-o"></i> ' . $statusText . '<span class="tt-hover">Klik disini untuk atur rencana</span></span>';
                })
                ->addColumn('action', function($pi) {
                    return '<a href="' . route('ppic.produksi.show', $pi->production_id) . '" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Detail</a>';
                })
                ->filterColumn('product_info', function($query, $keyword) {
                    $query->whereHas('production.check.poItem.product', function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    })->orWhereHas('production.check.poItem.product.brand', function($q) use ($keyword) {
                        $q->where('brand_name', 'like', "%{$keyword}%");
                    })->orWhereHas('production.formula', function($q) use ($keyword) {
                        $q->where('formula_no', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('batch_info', function($query, $keyword) {
                    $query->where('batch_no', 'like', "%{$keyword}%");
                })
                ->rawColumns(['product_info', 'batch_info', 'tgl_produksi', 'netto_qty', 'estimasi', 'status', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Produksi';
        return view('pages.admin.ppic.produksi.index', compact('page'));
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
        $validated['status'] = 'planned';

        $production = Production::create($validated);

        foreach ($validated['items'] as $item) {
            $production->items()->create([
                'batch_no' => $item['batch_no'],
                'lot_total' => 1,
                'qty' => $item['qty'],
                'qty_produced' => 0,
                'qty_rejected' => 0,
                'uom_id' => $validated['uom_id'],
                'production_date' => $item['production_date'],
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
                'text' => "{$po} — Qty: {$qty}",
                'po' => $po,
                'product' => $c->poItem && $c->poItem->product
                    ? ($c->poItem->product->brand->brand_name ?? '') . ' ' . $c->poItem->product->name : '-',
                'formula' => $c->formula->formula_no ?? '-',
                'netto' => $c->netto_produk,
                'uom' => $c->uom->symbol ?? '',
                'uom_id' => $c->uom_id,
                'qty_po' => $c->poItem->qty ?? 0,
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

    public function updateRencana(Request $request, $id)
    {
        $request->validate([
            'production_date' => 'required|date',
            'status' => 'required|in:pending,planned,in_progress,completed,rejected',
        ]);

        $item = ProductionItem::findOrFail($id);
        $item->update([
            'production_date' => $request->production_date,
            'status' => $request->status,
        ]);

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
