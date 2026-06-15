<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Production;
use App\Models\ProductionItem;
use App\Models\PpicMaterialCheck;
use App\Models\ResourceMachine;
use App\Models\StockReserve;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Codedge\Fpdf\Facades\Fpdf;

class ProduksiController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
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
                    'p.product_id',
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
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('m_resource_machine as mc', 'pi.machine_id', '=', 'mc.id')
                ->leftJoin('m_resource_machine as mp', 'p.machine_id', '=', 'mp.id')
                ->orderByDesc('pi.created_at');

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('pi.status', $request->status);
            }

            if ($request->filled('print_date_start')) {
                $query->where('pi.production_date', '>=', $request->print_date_start);
            }
            if ($request->filled('print_date_end')) {
                $query->where('pi.production_date', '<=', $request->print_date_end);
            }
            if ($request->filled('print_status')) {
                $query->where('pi.status', $request->print_status);
            }
            if ($request->filled('print_batch')) {
                $query->where('pi.batch_no', 'like', '%' . $request->print_batch . '%');
            }

            $fmtQty = function($v) {
                $v = (float) $v;
                if ($v == (int)$v) {
                    return number_format($v, 0, ',', '.');
                }
                return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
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
                    $html = '<input type="date" class="form-control input-sm tgl-produksi-input status-' . $pi->status . '" data-id="' . $pi->id . '" value="' . $dateVal . '">';

                    $notes = e($pi->notes ?? '');
                    $id = $pi->id;
                    if (empty($notes)) {
                        $html .= '<div style="margin-top:4px;"><button type="button" class="btn btn-xs btn-default btn-add-keterangan" data-id="' . $id . '"><i class="fa fa-plus"></i> Keterangan</button></div>';
                    } elseif (strlen($notes) > 50) {
                        $short = e(substr($pi->notes, 0, 50)) . '...';
                        $html .= '<div class="keterangan-wrap" style="margin-top:4px;font-size:11px;line-height:1.3;">'
                            . '<span class="keterangan-short">' . $short . '</span>'
                            . '<span class="keterangan-full" style="display:none">' . $notes . '</span>'
                            . ' <a href="javascript:void(0)" class="toggle-keterangan" style="font-size:10px">Read more</a>'
                            . ' <button type="button" class="btn btn-xs btn-link btn-edit-keterangan" data-id="' . $id . '" data-notes="' . e($notes) . '" style="padding:0;margin-left:2px;vertical-align:baseline"><i class="fa fa-pencil"></i></button>'
                            . '</div>';
                    } else {
                        $html .= '<div style="margin-top:4px;font-size:11px;line-height:1.3;">' . $notes
                            . ' <button type="button" class="btn btn-xs btn-link btn-edit-keterangan" data-id="' . $id . '" data-notes="' . e($notes) . '" style="padding:0;margin-left:2px;vertical-align:baseline"><i class="fa fa-pencil"></i></button>'
                            . '</div>';
                    }

                    return $html;
                })
                ->addColumn('netto_qty', function($pi) use ($fmtQty) {
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
                    $netto = $pi->production_netto ? $fmtQty($pi->production_netto) . ' ' . $uomSymbol : '-';
                    $qtyBatch = $fmtQty($pi->qty / $kgFactor) . ' ' . $uomSymbol;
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
                ->addColumn('action', function($pi) use ($fmtQty) {
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown"><i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="' . route('ppic.produksi.show-item', $pi->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    $btn .= '<li><a href="javascript:void(0)" class="btn-edit-item" data-id="' . $pi->id . '" data-batch="' . e($pi->batch_no) . '" data-qty="' . $fmtQty($pi->qty / $kgFactor) . '" data-netto="' . ($pi->production_netto ? $fmtQty($pi->production_netto) : '') . '" data-uom="' . $uomSymbol . '" data-production_date="' . $pi->production_date . '" data-expired_date="' . $pi->expired_date . '" data-machine_id="' . $pi->machine_id . '" data-status="' . $pi->status . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    $btn .= '</ul>';
                    $btn .= '</div>';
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
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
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
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
        return redirect()->route('ppic.produksi.create');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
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
            'items.*.production_date' => 'nullable|date',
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
                'production_date' => $item['production_date'] ?? null,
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
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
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
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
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
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $search = $request->input('search');

        $query = PpicMaterialCheck::with([
            'purchaseOrder', 'poItem.product.brand', 'formula', 'uom', 'details',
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

            $cukup = $c->details->where('status_ketersediaan', 'CUKUP')->count();
            $kurang = $c->details->where('status_ketersediaan', 'KURANG')->count();
            $booking = $c->details->whereNotNull('stock_reserve_id')->count();

            $packagingCheck = \App\Models\PpicPackagingCheck::with('details')
                ->where('po_item_id', $c->po_item_id)
                ->latest()
                ->first();
            $pckCukup = 0;
            $pckKurang = 0;
            $pckBooking = 0;
            $pckCheckId = null;
            if ($packagingCheck) {
                $pckCukup = $packagingCheck->details->where('status_ketersediaan', 'CUKUP')->count();
                $pckKurang = $packagingCheck->details->where('status_ketersediaan', 'KURANG')->count();
                $pckBooking = $packagingCheck->details->whereNotNull('stock_reserve_id')->count();
                $pckCheckId = $packagingCheck->id;
            }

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
                'bb_cukup' => $cukup,
                'bb_kurang' => $kurang,
                'bb_booking' => $booking,
                'pck_cukup' => $pckCukup,
                'pck_kurang' => $pckKurang,
                'pck_booking' => $pckBooking,
                'pck_check_id' => $pckCheckId,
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
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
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
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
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

    public function updateNotes(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $request->validate(['notes' => 'nullable|string|max:1000']);

        $item = ProductionItem::findOrFail($id);
        $item->notes = $request->notes;
        $item->save();

        return response()->json(['success' => true, 'message' => 'Keterangan berhasil disimpan.']);
    }

    public function printRencana(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $query = $this->buildPrintQuery($request);
        $items = $query->get();
        $user = Auth::user();

        $pageW = 297;
        $pageH = 210;
        $margin = 8;
        $fmtDateId = function($date) {
            if (!$date) return '-';
            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $t = strtotime($date);
            return date('d', $t) . ' ' . $months[(int)date('m', $t) - 1] . ' ' . date('Y', $t);
        };

        Fpdf::AddPage('L', 'A4');
        Fpdf::SetMargins($margin, $margin, $margin);
        Fpdf::SetAutoPageBreak(true, 15);
        Fpdf::AliasNbPages();

        // Watermark
        $wmPath = public_path('assets/watermak.png');
        if (file_exists($wmPath)) {
            $wmW = 80; $wmH = 50;
            Fpdf::Image($wmPath, ($pageW - $wmW) / 2, ($pageH - $wmH) / 2, $wmW, $wmH);
        }

        // Header: Logo + Company + Title
        $startY = Fpdf::GetY();
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            Fpdf::Image($logoPath, $margin, $startY, 30);
        }
        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::SetXY(42, $startY + 1);
        Fpdf::Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
        Fpdf::SetFont('Arial', '', 6);
        Fpdf::SetX(42);
        Fpdf::MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
        Fpdf::SetX(42);
        Fpdf::Cell(80, 2.5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
        $yKiri = Fpdf::GetY();

        $periode = $fmtDateId($request->date_start) . ' s/d ' . $fmtDateId($request->date_end);
        Fpdf::SetY($startY);
        Fpdf::SetX(105);
        Fpdf::SetFont('Arial', 'B', 12);
        Fpdf::Cell(0, 7, 'RENCANA PRODUKSI', 0, 1, 'R');
        Fpdf::SetX(105);
        Fpdf::SetFont('Arial', '', 8);
        Fpdf::Cell(0, 4, 'Periode: ' . $periode, 0, 1, 'R');
        $yKanan = Fpdf::GetY();
        Fpdf::SetY(max($yKiri, $yKanan));
        Fpdf::Ln(2);

        // Line
        Fpdf::SetLineWidth(0.5);
        Fpdf::Line($margin, Fpdf::GetY(), $pageW - $margin, Fpdf::GetY());
        Fpdf::Ln(2);

        // Table
        $header = ['No', 'Batch', 'Nama Produk', 'Netto', 'Qty Batch (gr)', 'Estimasi (pcs)', 'Rencana Produksi', 'Keterangan'];
        $w = [8, 32, 65, 28, 28, 32, 32, 56];
        $tableX = $margin;
        $tableW = array_sum($w);

        // Outer top line
        Fpdf::SetLineWidth(0.3);
        $topY = Fpdf::GetY();
        Fpdf::Line($tableX, $topY, $tableX + $tableW, $topY);

        // Header
        Fpdf::SetFont('Arial', 'B', 8);
        Fpdf::SetFillColor(230, 230, 230);
        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::SetX($tableX);
        foreach ($header as $i => $h) {
            $align = in_array($i, [0, 4, 5, 6]) ? 'C' : 'L';
            Fpdf::Cell($w[$i], 8, ($align === 'L' ? '  ' : '') . $h, 0, 0, $align, true);
        }
        Fpdf::Ln();

        // Line below header
        $headerBottomY = Fpdf::GetY();
        Fpdf::Line($tableX, $headerBottomY, $tableX + $tableW, $headerBottomY);

        Fpdf::SetTextColor(0, 0, 0);

        $fmt = function($v) {
            $v = (float)$v;
            if ($v == (int)$v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        foreach ($items as $i => $pi) {
            if (Fpdf::GetY() > $pageH - 55) {
                // Bottom line before page break
                $bottomY = Fpdf::GetY();
                Fpdf::Line($tableX, $bottomY, $tableX + $tableW, $bottomY);
                Fpdf::AddPage('L', 'A4');
                // Top line on new page
                $newTopY = Fpdf::GetY();
                Fpdf::Line($tableX, $newTopY, $tableX + $tableW, $newTopY);
                // Repeat header on new page
                Fpdf::SetFont('Arial', 'B', 8);
                Fpdf::SetFillColor(230, 230, 230);
                Fpdf::SetTextColor(0, 0, 0);
                Fpdf::SetX($tableX);
                foreach ($header as $j => $h) {
                    $align = in_array($j, [0, 4, 5, 6]) ? 'C' : 'L';
                    Fpdf::Cell($w[$j], 8, ($align === 'L' ? '  ' : '') . $h, 0, 0, $align, true);
                }
                Fpdf::Ln();
                $headerBottomY = Fpdf::GetY();
                Fpdf::Line($tableX, $headerBottomY, $tableX + $tableW, $headerBottomY);
                Fpdf::SetTextColor(0, 0, 0);
            }

            $uom = $pi->uom_symbol ?? 'gr';
            $kgFactor = in_array($uom, ['kg', 'L']) ? 1 : 0.001;
            $product = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
            $qtyInUom = (float)$pi->qty / $kgFactor;
            $nettoVal = (float)($pi->production_netto ?? 0);
            $estimasi = ($nettoVal > 0) ? number_format(round($qtyInUom / $nettoVal), 0, ',', '.') . ' pcs' : '-';

            Fpdf::SetFont('Arial', '', 7);
            $fillColor = ($i % 2 == 0) ? [242, 242, 242] : [255, 255, 255];
            Fpdf::SetFillColor($fillColor[0], $fillColor[1], $fillColor[2]);

            $row = [
                $i + 1,
                $pi->batch_no,
                $product,
                $pi->production_netto ? $fmt($pi->production_netto) . ' ' . $uom : '-',
                $fmt($qtyInUom) . ' ' . $uom,
                $estimasi,
                $pi->production_date ? $fmtDateId($pi->production_date) : '-',
                $pi->production_notes ?? $pi->notes ?? '-',
            ];

            Fpdf::SetTextColor(0, 0, 0);
            Fpdf::SetFont('Arial', '', 7);
            $lineH = 3.8;
            $ketText = strval($row[7]);

            $rowY = Fpdf::GetY();
            $minRowH = 6;

            // Cells 0-6: draw with minimum height + fill
            $cellX = $tableX;
            for ($j = 0; $j <= 6; $j++) {
                $align = in_array($j, [0, 4, 5, 6]) ? 'C' : 'L';
                $pad = ($align === 'L' && $j !== 0) ? '  ' : '';
                $textY = $rowY + ($minRowH - $lineH) / 2;
                Fpdf::SetFillColor($fillColor[0], $fillColor[1], $fillColor[2]);
                Fpdf::SetXY($cellX, $textY);
                Fpdf::Cell($w[$j], $minRowH, $pad . $row[$j], 0, 0, $align, true);
                $cellX += $w[$j];
            }

            // Keterangan: MultiCell with fill (auto-wrap, actual Y advance)
            Fpdf::SetFillColor($fillColor[0], $fillColor[1], $fillColor[2]);
            Fpdf::SetXY($cellX + 1, $rowY + 1);
            Fpdf::MultiCell($w[7] - 1, $lineH, '  ' . $ketText, 0, 'L', true);

            $actualEndY = Fpdf::GetY();
            $actualRowH = $actualEndY - $rowY;

            // If keterangan taller than minRowH, fill background gap below cells 0-6
            if ($actualRowH > $minRowH) {
                $extraH = $actualRowH - $minRowH;
                Fpdf::SetFillColor($fillColor[0], $fillColor[1], $fillColor[2]);
                $gapX = $tableX;
                for ($j = 0; $j <= 6; $j++) {
                    Fpdf::Rect($gapX, $rowY + $minRowH, $w[$j], $extraH, 'F');
                    $gapX += $w[$j];
                }
            }

            Fpdf::SetY($actualEndY);
        }

        // Bottom line
        $bottomY = Fpdf::GetY();
        Fpdf::Line($tableX, $bottomY, $tableX + $tableW, $bottomY);

        // Page break check: ensure enough room for signature
        if (Fpdf::GetY() > $pageH - 55) {
            Fpdf::AddPage('L', 'A4');
        } else {
            Fpdf::Ln(3);
        }

        // Signature
        Fpdf::Ln(5);
        $signX = $pageW - $margin - 80;
        Fpdf::SetX($signX);
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(80, 6, 'Dibuat Oleh,', 0, 1, 'C');
        Fpdf::Ln(15);
        $name = $user->name ?? $user->username ?? '( _______________ )';
        $divisi = $user->division_name ?? 'PPIC';
        $lineW = 80;
        $lineX = $signX;
        $lineY = Fpdf::GetY();
        Fpdf::SetLineWidth(0.5);
        Fpdf::Line($lineX, $lineY, $lineX + $lineW, $lineY);
        Fpdf::Ln(2);
        Fpdf::SetX($signX);
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::Cell(80, 6, $name, 0, 1, 'C');
        Fpdf::SetX($signX);
        Fpdf::SetFont('Arial', 'I', 10);
        Fpdf::Cell(80, 6, $divisi, 0, 1, 'C');

        Fpdf::Output('I', 'Rencana_Produksi_' . date('Ymd') . '.pdf');
        exit;
    }

    public function printBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $query = $this->buildPrintQuery($request);
        $items = $query->get();
        $user = Auth::user();

        $items->load([
            'production.formula.specification.packagingType',
            'production.formula.procedures',
            'production.check.poItem.uom',
            'production.check.details.ingredientMaster',
            'production.check.details.supplier',
            'production.check.details.formulaDetail.formula',
            'production.check.details.formulaDetail.supplier',
            'production.check.details.stockReserve.stock',
        ]);

        $pageW = 210;
        $pageH = 297;
        $margin = 8;
        $colW = $pageW - $margin * 2;

        $fmt = function($v) {
            $v = (float)$v;
            if ($v == (int)$v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };
        $fmtDateId = function($date) {
            if (!$date) return '-';
            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $t = strtotime($date);
            return date('d', $t) . ' ' . $months[(int)date('m', $t) - 1] . ' ' . date('Y', $t);
        };

        Fpdf::SetMargins($margin, $margin, $margin);
        Fpdf::SetAutoPageBreak(true, 15);
        Fpdf::AliasNbPages();

        foreach ($items as $idx => $pi) {
            $prod = $pi->production;
            $formula = $prod->formula ?? null;
            $spec = $formula?->specification;
            $procedures = $formula?->procedures ?? collect();
            $check = $prod?->check;
            $details = $check?->details ?? collect();
            $poItem = $check?->poItem;

            if ($idx > 0) {
                Fpdf::AddPage('P', 'A4');
            } else {
                Fpdf::AddPage('P', 'A4');
            }

            // Watermark
            $wmPath = public_path('assets/watermak.png');
            if (file_exists($wmPath)) {
                Fpdf::Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
            }

            // Logo + Company + Title
            $startY = Fpdf::GetY();
            $logoPath = public_path('assets/logo.png');
            if (file_exists($logoPath)) {
                Fpdf::Image($logoPath, $margin, $startY, 30);
            }
            Fpdf::SetFont('Arial', 'B', 10);
            Fpdf::SetXY(42, $startY + 1);
            Fpdf::Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
            Fpdf::SetFont('Arial', '', 6);
            Fpdf::SetX(42);
            Fpdf::MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
            Fpdf::SetX(42);
            Fpdf::Cell(80, 2.5, 'Telp. 0822-8959-4567 / (022) 86691991', 0, 1, 'L');
            $yKiri = Fpdf::GetY();

            Fpdf::SetY($startY);
            Fpdf::SetX(105);
            Fpdf::SetFont('Arial', 'B', 12);
            Fpdf::Cell(0, 7, 'CATATAN BATCH', 0, 1, 'R');
            if ($request->filled('date_start') || $request->filled('date_end')) {
                Fpdf::SetX(105);
                Fpdf::SetFont('Arial', '', 8);
                $periode = $fmtDateId($request->date_start) . ' s/d ' . $fmtDateId($request->date_end);
                Fpdf::Cell(0, 4, 'Periode: ' . $periode, 0, 1, 'R');
            }
            $yKanan = Fpdf::GetY();
            Fpdf::SetY(max($yKiri, $yKanan));
            Fpdf::Ln(2);

            // Line separator
            Fpdf::SetLineWidth(0.5);
            Fpdf::Line($margin, Fpdf::GetY(), $pageW - $margin, Fpdf::GetY());
            Fpdf::Ln(4);

            // === BATCH INFO SECTION ===
            $product = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
            $batchSize = (float)$pi->qty;
            $uom = $pi->uom_symbol ?? 'gr';
            $kgFactor = in_array($uom, ['kg', 'L']) ? 1 : 0.001;

            Fpdf::SetFont('Arial', '', 9);
            $lineH = 5;
            $labelW = 32;
            $midX = $margin + ($pageW - $margin * 2) / 2;

            $left = [
                ['Nama Produk', $product],
                ['No. Batch', $pi->batch_no],
                ['No. PO', $pi->po_number ?? '-'],
                ['No. Formula', $formula?->formula_no ?? '-'],
            ];
            $right = [
                ['Ukuran Batch', $fmt($batchSize / $kgFactor) . ' ' . $uom],
                ['Bentuk Sediaan', $spec?->form_types ?? '-'],
                ['Ukuran Kemasan', $spec?->packagingType?->package_name ?? '-'],
            ];
            if ($poItem) {
                $right[] = ['Netto PO', $fmt($poItem->netto) . ' ' . ($poItem->uom?->symbol ?? 'gr')];
            }

            $maxRows = max(count($left), count($right));
            for ($r = 0; $r < $maxRows; $r++) {
                if (Fpdf::GetY() > $pageH - 40) {
                    Fpdf::AddPage('P', 'A4');
                }
                // Left column
                if (isset($left[$r])) {
                    Fpdf::SetFont('Arial', 'B', 9);
                    Fpdf::Cell($labelW, $lineH, $left[$r][0], 0, 0, 'L');
                    Fpdf::SetFont('Arial', '', 9);
                    Fpdf::Cell($midX - $margin - $labelW, $lineH, ':  ' . $left[$r][1], 0, 0, 'L');
                } else {
                    Fpdf::Cell($midX - $margin, $lineH, '', 0, 0, 'L');
                }
                // Right column
                if (isset($right[$r])) {
                    Fpdf::SetFont('Arial', 'B', 9);
                    Fpdf::Cell($labelW, $lineH, $right[$r][0], 0, 0, 'L');
                    Fpdf::SetFont('Arial', '', 9);
                    Fpdf::Cell(0, $lineH, ':  ' . $right[$r][1], 0, 1, 'L');
                } else {
                    Fpdf::Cell(0, $lineH, '', 0, 1, 'L');
                }
            }

            Fpdf::Ln(3);

            // Check page break before material table
            if (Fpdf::GetY() > $pageH - 50) {
                Fpdf::AddPage('P', 'A4');
            }

            // === MATERIAL CHECK TABLE ===
            $hdr = ['No', 'Nama Bahan', 'Supplier', 'No. Batch BB', 'Qty', 'Status'];
            $cw = [7, 50, 35, 32, 43, 27];
            $tw = array_sum($cw);

            Fpdf::SetLineWidth(0.3);
            Fpdf::Line($margin, Fpdf::GetY(), $margin + $tw, Fpdf::GetY());

            Fpdf::SetFont('Arial', 'B', 7.5);
            Fpdf::SetFillColor(230, 230, 230);
            Fpdf::SetTextColor(0, 0, 0);
            Fpdf::SetX($margin);
            foreach ($hdr as $j => $h) {
                $a = in_array($j, [0, 4, 5]) ? 'C' : 'L';
                Fpdf::Cell($cw[$j], 7, ($a === 'C' ? '' : '  ') . $h, 0, 0, $a, true);
            }
            Fpdf::Ln();
            $hdrBot = Fpdf::GetY();
            Fpdf::Line($margin, $hdrBot, $margin + $tw, $hdrBot);
            Fpdf::SetTextColor(0, 0, 0);

            // Collect all direct stock_reserve_ids and reference_nos for this check
            $directReserveIds = $details->pluck('stock_reserve_id')->filter()->unique()->values()->toArray();
            $directRefNos = StockReserve::whereIn('id', $directReserveIds)
                ->pluck('reference_no')->filter()->unique()->values()->toArray();

            // Pre-load ALL StockReserve records for this check's reference numbers, grouped by ingredient
            $allCheckReserves = collect([]);
            if (count($directRefNos) > 0) {
                $allCheckReserves = StockReserve::whereIn('reference_no', $directRefNos)
                    ->whereNotIn('id', $directReserveIds)
                    ->with('stock.item.ingredientMaster')
                    ->get()
                    ->groupBy(fn($r) => $r->stock?->item?->ingredientMaster?->id ?? 0);
            }

            // Build per-detail batch rows: [direct reserve] + [sibling reserves with same ingredient]
            $detailBatchRows = [];
            foreach ($details as $dt) {
                $rows = [];
                if ($dt->stockReserve && $dt->stockReserve->stock) {
                    $rows[] = [
                        'batch_no' => $dt->stockReserve->stock->batch_number,
                        'qty' => (float)($dt->stockReserve->qty_number ?? 0),
                    ];
                    $ingId = $dt->ingredient_master_id;
                    if ($ingId && $allCheckReserves->has($ingId)) {
                        foreach ($allCheckReserves->get($ingId) as $o) {
                            if ($o->stock) {
                                $rows[] = [
                                    'batch_no' => $o->stock->batch_number,
                                    'qty' => (float)($o->qty_number ?? 0),
                                ];
                            }
                        }
                    }
                    // Deduplicate by batch_no
                    $seen = [];
                    $rows = array_values(array_filter($rows, function($r) use (&$seen) {
                        if (in_array($r['batch_no'], $seen, true)) return false;
                        $seen[] = $r['batch_no'];
                        return true;
                    }));
                }
                $detailBatchRows[$dt->id] = $rows;
            }

            if ($details->count() > 0) {
                foreach ($details as $d => $dt) {
                    $batchRows = $detailBatchRows[$dt->id] ?? [];
                    $totalSubRows = max(1, count($batchRows));

                    $namaBahan = $dt->ingredientMaster?->name ?? '-';
                    $satuan = ($dt->formulaDetail?->formula->unit ?? $poItem?->uom?->symbol ?? $uom);
                    $status = $dt->status_ketersediaan ?? '-';
                    $sup = $dt->supplier ?? $dt->formulaDetail?->supplier;
                    $supplierName = $sup ? trim(($sup->prefix ?? '') . ' ' . ($sup->supplier_name ?? '')) : '-';

                    for ($r = 0; $r < $totalSubRows; $r++) {
                        if (Fpdf::GetY() > $pageH - 30) {
                            $botY = Fpdf::GetY();
                            Fpdf::Line($margin, $botY, $margin + $tw, $botY);
                            Fpdf::AddPage('P', 'A4');
                            $newY = Fpdf::GetY();
                            Fpdf::Line($margin, $newY, $margin + $tw, $newY);
                            Fpdf::SetFont('Arial', 'B', 7.5);
                            Fpdf::SetFillColor(230, 230, 230);
                            Fpdf::SetTextColor(0, 0, 0);
                            Fpdf::SetX($margin);
                            foreach ($hdr as $j => $h) {
                                $a = in_array($j, [0, 4, 5]) ? 'C' : 'L';
                                Fpdf::Cell($cw[$j], 7, ($a === 'C' ? '' : '  ') . $h, 0, 0, $a, true);
                            }
                            Fpdf::Ln();
                            $hdrBot = Fpdf::GetY();
                            Fpdf::Line($margin, $hdrBot, $margin + $tw, $hdrBot);
                            Fpdf::SetTextColor(0, 0, 0);
                        }

                        $fill = ($d % 2 == 0) ? [242, 242, 242] : [255, 255, 255];
                        Fpdf::SetFillColor($fill[0], $fill[1], $fill[2]);

                        if (count($batchRows) > 0) {
                            $batchNo = $batchRows[$r]['batch_no'];
                            $qtyVal = $fmt($batchRows[$r]['qty']) . ' ' . $satuan;
                        } else {
                            $batchNo = '-';
                            $qtyVal = $fmt($dt->qty_kebutuhan) . ' ' . $satuan;
                        }

                        if ($r === 0) {
                            $rowData = [$d + 1, $namaBahan, $supplierName, $batchNo, $qtyVal, $status];
                        } else {
                            $rowData = ['', '', '', $batchNo, $qtyVal, $status];
                        }

                        Fpdf::SetFont('Arial', '', 6.5);
                        Fpdf::SetX($margin);
                        foreach ($rowData as $j => $v) {
                            $a = in_array($j, [0, 4, 5]) ? 'C' : 'L';
                            $pad = ($a === 'L' && $j !== 0) ? '  ' : '';
                            Fpdf::Cell($cw[$j], 5, $pad . $v, 0, 0, $a, $fill[0] !== 255);
                        }
                        Fpdf::Ln();
                    }
                }
            } else {
                Fpdf::SetFont('Arial', '', 7);
                Fpdf::SetX($margin);
                Fpdf::Cell($tw, 5, 'Tidak ada data material', 0, 1, 'C');
            }

            // Bottom line
            $botY = Fpdf::GetY();
            Fpdf::Line($margin, $botY, $margin + $tw, $botY);
            Fpdf::Ln(4);

            // === PROCEDURE SECTION ===
            if (Fpdf::GetY() > $pageH - 40) {
                Fpdf::AddPage('P', 'A4');
            }

            if ($procedures->count() > 0) {
                Fpdf::SetFont('Arial', 'B', 9);
                Fpdf::Cell(0, 6, 'Prosedur Pembuatan:', 0, 1, 'L');
                Fpdf::Ln(1);

                foreach ($procedures as $proc) {
                    if (Fpdf::GetY() > $pageH - 20) {
                        Fpdf::AddPage('P', 'A4');
                    }
                    Fpdf::SetFont('Arial', '', 7.5);
                    Fpdf::MultiCell($colW, 4, ($proc->step_no . '. ' . $proc->description) ?? '-', 0, 'L');
                    Fpdf::Ln(1);
                }
            }

            Fpdf::Ln(3);
        }

        // Signature
        if (Fpdf::GetY() < $pageH - 60) {
            Fpdf::SetAutoPageBreak(false);
            Fpdf::Ln(4);
            $scw = ($pageW - $margin * 2) / 3;
            $sy = Fpdf::GetY();

            // Row 1: titles
            $titles = ['Diajukan oleh:', 'Diperiksa oleh:', 'Disetujui oleh:'];
            Fpdf::SetFont('Arial', '', 10);
            foreach ($titles as $ti => $t) {
                Fpdf::SetXY($margin + $ti * $scw, $sy);
                Fpdf::Cell($scw, 6, $t, 0, 0, 'C');
            }
            Fpdf::Ln(18);

            // Row 2: lines
            $ly = Fpdf::GetY();
            Fpdf::SetLineWidth(0.5);
            foreach ($titles as $ti => $t) {
                $lx = $margin + $ti * $scw;
                Fpdf::Line($lx + 5, $ly, $lx + $scw - 5, $ly);
            }
            Fpdf::Ln(3);

            // Row 3: names
            $userName = ucwords(strtolower(trim($user->name ?? $user->username ?? '')));
            $names = [$userName, 'Apt. Rina Susanti, S.Si', 'Ir. AB Adikusumah, M.M'];
            $ny = Fpdf::GetY();
            Fpdf::SetFont('Arial', '', 10);
            foreach ($names as $ni => $n) {
                Fpdf::SetXY($margin + $ni * $scw, $ny);
                Fpdf::Cell($scw, 6, $n, 0, 0, 'C');
            }
        }

        Fpdf::Output('I', 'Cetak_Batch_' . date('Ymd') . '.pdf');
        exit;
    }

    public function printCatatanPengolahanBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $m = 10;
        $pw = 210;
        $cw = $pw - $m * 2;

        Fpdf::AddPage('P', 'A4');
        Fpdf::SetMargins($m, $m, $m);
        Fpdf::SetAutoPageBreak(true, 10);
        Fpdf::AliasNbPages();

        $y0 = Fpdf::GetY();

        // === ROW 1: 3-cell header ===
        $h1 = 32;
        // Left cell (50mm)
        $lw = 50;
        Fpdf::SetLineWidth(0.4);
        Fpdf::Rect($m, $y0, $lw, $h1);
        $logoPath = public_path('assets/logo.png');
        if (file_exists($logoPath)) {
            Fpdf::Image($logoPath, $m + 2, $y0 + 2, 18, 18);
        }
        Fpdf::SetTextColor(0, 70, 180);
        Fpdf::SetFont('Arial', 'B', 8);
        Fpdf::SetXY($m + 1, $y0 + 22);
        Fpdf::Cell($lw - 2, 4, 'Lunaray Cahya Abadi', 0, 1, 'C');

        // Center cell (90mm)
        $tw = 90;
        $cx = $m + $lw;
        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::SetLineWidth(0.4);
        Fpdf::Rect($cx, $y0, $tw, $h1);
        Fpdf::SetFont('Arial', 'B', 17);
        Fpdf::SetXY($cx, $y0 + 4);
        Fpdf::Cell($tw, 9, 'LAMPIRAN', 0, 1, 'C');
        Fpdf::SetFont('Arial', '', 10);
        Fpdf::SetX($cx);
        Fpdf::Cell($tw, 6, 'Catatan Pengolahan Batch', 0, 1, 'C');

        // Right cell (50mm)
        $rw = $cw - $lw - $tw;
        $rx = $cx + $tw;
        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::SetLineWidth(0.4);
        Fpdf::Rect($rx, $y0, $rw, $h1);
        Fpdf::SetFont('Arial', '', 7);
        Fpdf::SetXY($rx + 1, $y0 + 3);
        Fpdf::Cell($rw - 2, 4.5, 'Halaman 1 dari {nb}', 0, 1, 'L');
        Fpdf::SetX($rx + 1);
        Fpdf::Cell($rw - 2, 4.5, 'Nomor:', 0, 1, 'L');
        Fpdf::SetX($rx + 1);
        Fpdf::Cell($rw - 2, 4.5, 'Lamp.PD.144.1.R3', 0, 1, 'L');

        // === ROW 2: Full-width red bar (Departemen | Produksi) ===
        Fpdf::SetY($y0 + $h1);
        $y1 = Fpdf::GetY();
        $rh = 8;
        $deptW = $cw / 2;
        Fpdf::SetFillColor(255, 0, 0);
        Fpdf::Rect($m, $y1, $cw, $rh, 'F');
        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::SetFont('Arial', 'B', 8);
        Fpdf::SetXY($m, $y1);
        Fpdf::Cell($deptW, $rh, '  Departemen', 0, 0, 'L');
        Fpdf::Cell($deptW, $rh, 'Produksi', 0, 0, 'L');

        // === ROW 3-5: 4-column block ===
        Fpdf::SetY($y1 + $rh);
        $y2 = Fpdf::GetY();
        $col4 = $cw / 4;
        $roles = ['Disusun Oleh', 'Diperiksa Oleh', 'Disetujui Oleh', 'Mengganti Nomor'];

        // Row 3: Roles (grey bg)
        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::SetFont('Arial', 'B', 7);
        Fpdf::SetFillColor(230, 230, 230);
        $y3 = Fpdf::GetY();
        Fpdf::SetX($m);
        for ($i = 0; $i < 4; $i++) {
            Fpdf::Cell($col4, 7, '  ' . $roles[$i], 1, 0, 'L', true);
        }
        Fpdf::Ln();

        // Row 4: empty cells
        $y4 = Fpdf::GetY();
        Fpdf::SetFont('Arial', '', 7);
        Fpdf::SetX($m);
        for ($i = 0; $i < 4; $i++) {
            Fpdf::Cell($col4, 16, '', 1, 0, 'C');
        }
        Fpdf::Ln();

        // Row 5: Tanggal row (draw borders first)
        $row5y = Fpdf::GetY();
        Fpdf::SetX($m);
        for ($i = 0; $i < 4; $i++) {
            Fpdf::Cell($col4, 14, '', 1, 0, 'C');
        }
        Fpdf::Ln();

        // Labels inside row 5
        $dateStr = '10 Oktober 2024';
        for ($i = 0; $i < 4; $i++) {
            $x5 = $m + $i * $col4;
            if ($i < 3) {
                Fpdf::SetFont('Arial', 'B', 7);
                Fpdf::SetXY($x5, $row5y + 1);
                Fpdf::Cell($col4, 5, '  Tanggal', 0, 0, 'L');
                Fpdf::SetFont('Arial', '', 7);
                Fpdf::SetXY($x5, $row5y + 7);
                Fpdf::Cell($col4, 5, '  ' . $dateStr, 0, 0, 'L');
            } else {
                Fpdf::SetFont('Arial', 'B', 7);
                Fpdf::SetXY($x5, $row5y + 1);
                Fpdf::Cell($col4, 5, '  Tanggal', 0, 0, 'L');
                Fpdf::SetFont('Arial', '', 6);
                Fpdf::SetXY($x5, $row5y + 7);
                Fpdf::Cell($col4, 5, '  Lamp.PD.144.1.R2', 0, 0, 'L');
            }
        }

        Fpdf::Output('I', 'Lampiran_Catatan_Pengolahan_Batch.pdf');
        exit;
    }

    protected function buildPrintQuery(Request $request)
    {
        return ProductionItem::query()->setEagerLoads([])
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
                'c.overhead_type',
                'c.overhead_value',
                'c.po_id',
                'c.po_item_id',
                'po.po_number',
                'p.product_id',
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
            ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->leftJoin('m_resource_machine as mc', 'pi.machine_id', '=', 'mc.id')
            ->leftJoin('m_resource_machine as mp', 'p.machine_id', '=', 'mp.id')
            ->orderBy('pi.created_at')

            ->when($request->filled('date_start'), fn($q) => $q->where('pi.production_date', '>=', $request->date_start))
            ->when($request->filled('date_end'), fn($q) => $q->where('pi.production_date', '<=', $request->date_end))
            ->when($request->filled('status'), fn($q) => $q->where('pi.status', $request->status))
            ->when($request->filled('batch'), fn($q) => $q->where('pi.batch_no', 'like', '%' . $request->batch . '%'));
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
