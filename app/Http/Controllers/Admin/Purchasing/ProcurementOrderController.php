<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Converter;
use App\Models\ProcurementOrder;
use App\Models\ProcurementOrderItem;
use App\Models\Supplier;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProcurementOrderController extends Controller
{
    public function searchMasterItems(Request $request)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);
        $q    = $request->input('q', '');
        $type = $request->input('type', 'INGREDIENT');

        $results = [];

        // 1. Dari PR (Approved/Partial) - tampil paling atas
        // Item yang belum pernah masuk PO ATAU hanya masuk ke PO yang Cancelled
        $prItems = \App\Models\PurchaseRequestItem::with(['purchaseRequest', 'uom'])
            ->whereIn('item_status', ['Approved', 'Partial'])
            ->where('item_type', $type)
            ->where('item_name', 'like', "%{$q}%")
            ->whereNotExists(function ($query) {
                // Exclude item yang sudah masuk ke PO dengan status selain Cancelled
                $query->select(DB::raw(1))
                    ->from('t_procurement_order_item as poi')
                    ->join('t_procurement_order as po', 'po.id', '=', 'poi.procurement_order_id')
                    ->whereColumn('poi.purchase_request_item_id', 't_purchase_request_item.id')
                    ->where('po.status', '!=', 'Cancelled');
            })
            ->orderByDesc('created_at')
            ->limit(10)->get();

        foreach ($prItems as $i) {
            // Resolve item_id ke IngredientsTechnical.id jika item_type = INGREDIENT
            $resolvedItemId = $i->item_id;
            if ($i->item_type === 'INGREDIENT' && $i->item_id) {
                // Cek apakah item_id sudah merujuk ke IngredientsTechnical
                $techExists = \App\Models\IngredientsTechnical::find($i->item_id);
                if (!$techExists) {
                    // item_id adalah IngredientMaster.id, resolve ke IngredientsTechnical
                    $tech = \App\Models\IngredientsTechnical::where('ingredient_master_id', $i->item_id)
                        ->first();
                    if ($tech) {
                        $resolvedItemId = $tech->id;
                    }
                }
            }

            $results[] = [
                'id'         => 'PR_' . $i->id,
                'item_name'  => $i->item_name,
                'item_type'  => $i->item_type,
                'item_id'    => $resolvedItemId,
                'pr_id'      => $i->id,
                'pr_number'  => $i->purchaseRequest?->request_number,
                'qty'        => rtrim(rtrim(number_format($i->qty_approved ?? $i->quantity, 4, '.', ''), '0'), '.'),
                'uom_id'     => $i->uom_id,
                'uom_symbol' => $i->uom?->symbol,
                'source'     => 'PR',
            ];
        }

        // 2. Dari Master Data (IngredientsTechnical / PackagingType)
        if ($type === 'INGREDIENT') {
            $masters = \App\Models\IngredientsTechnical::with('supplier')
                ->where('ingredient_name', 'like', "%{$q}%")
                ->orderBy('ingredient_name')
                ->limit(20)
                ->get();
            foreach ($masters as $i) {
                $results[] = [
                    'id'            => 'MASTER_' . $i->id,
                    'item_name'     => $i->ingredient_name,
                    'item_type'     => 'INGREDIENT',
                    'item_id'       => $i->id,
                    'supplier_id'   => $i->supplier_id,
                    'supplier_name' => $i->supplier ? ($i->supplier->prefix ? $i->supplier->prefix . ' ' . $i->supplier->supplier_name : $i->supplier->supplier_name) : null,
                    'source'        => 'MASTER',
                ];
            }
        } else {
            $masters = \App\Models\PackagingType::with('supplier')
                ->where('package_name', 'like', "%{$q}%")
                ->orderBy('package_name')->limit(20)->get();
            foreach ($masters as $i) {
                $results[] = [
                    'id'            => 'MASTER_' . $i->id,
                    'item_name'     => $i->package_name,
                    'item_type'     => 'PACKAGING',
                    'item_id'       => $i->id,
                    'supplier_id'   => $i->supplier_id,
                    'supplier_name' => $i->supplier ? ($i->supplier->prefix ? $i->supplier->prefix . ' ' . $i->supplier->supplier_name : $i->supplier->supplier_name) : null,
                    'source'        => 'MASTER',
                ];
            }
        }

        return response()->json(['results' => $results]);
    }

    public function searchPrItems(Request $request)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);
        $q = $request->input('q', '');
        $items = \App\Models\PurchaseRequestItem::with(['purchaseRequest', 'uom'])
            ->whereIn('item_status', ['Approved', 'Partial'])
            ->whereNotExists(function ($query) {
                // Exclude item yang sudah masuk ke PO dengan status selain Cancelled
                $query->select(DB::raw(1))
                    ->from('t_procurement_order_item as poi')
                    ->join('t_procurement_order as po', 'po.id', '=', 'poi.procurement_order_id')
                    ->whereColumn('poi.purchase_request_item_id', 't_purchase_request_item.id')
                    ->where('po.status', '!=', 'Cancelled');
            })
            ->where(function ($query) use ($q) {
                $query->where('item_name', 'like', "%{$q}%")
                      ->orWhereHas('purchaseRequest', fn($r) =>
                          $r->where('request_number', 'like', "%{$q}%")
                      );
            })
            ->orderByDesc('created_at')
            ->limit(30)->get()
            ->map(function ($i) {
                $diffForHumans = $i->created_at?->diffForHumans(null, false, false, 1, \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW) ?? '-';

                // Resolve item_id ke IngredientsTechnical.id jika INGREDIENT
                $resolvedItemId = $i->item_id;
                if ($i->item_type === 'INGREDIENT' && $i->item_id) {
                    $techExists = \App\Models\IngredientsTechnical::find($i->item_id);
                    if (!$techExists) {
                        $tech = \App\Models\IngredientsTechnical::where('ingredient_master_id', $i->item_id)->first();
                        if ($tech) $resolvedItemId = $tech->id;
                    }
                }

                return [
                    'id'          => $i->id,
                    'item_name'   => $i->item_name,
                    'item_type'   => $i->item_type,
                    'item_id'     => $resolvedItemId,
                    'qty'         => rtrim(rtrim(number_format($i->qty_approved ?? $i->quantity, 4, '.', ''), '0'), '.'),
                    'uom_id'      => $i->uom_id,
                    'uom_symbol'  => $i->uom?->symbol,
                    'pr_number'   => $i->purchaseRequest?->request_number,
                    'time_ago'    => $diffForHumans,
                ];
            });
        return response()->json(['results' => $items]);
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);

        if ($request->ajax()) {
            $query = ProcurementOrder::with(['supplier', 'createdBy'])->orderByDesc('created_at');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }
            if ($request->filled('supplier_id')) {
                $query->where('supplier_id', $request->supplier_id);
            }
            if ($request->filled('date_from')) {
                $query->whereDate('po_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('po_date', '<=', $request->date_to);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_number_link', fn($r) => '<a href="' . route('procurement-orders.show', $r->id) . '" style="font-weight:bold;color:#1a73e8">' . $r->po_number . '</a>')
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('created_by_name', fn($r) => $r->createdBy?->name ?? '-')
                ->addColumn('po_date_fmt', fn($r) => Carbon::parse($r->po_date)->format('d/m/Y'))
                ->addColumn('grand_total_fmt', fn($r) => 'Rp' . number_format($r->grand_total, 0, ',', '.'))
                ->addColumn('status_badge', function ($r) {
                    $e = ProcurementOrder::$statusMap[$r->status] ?? ['label' => $r->status, 'color' => 'default'];
                    $badge = '<span class="badge badge-' . $e['color'] . '">' . $e['label'] . '</span>';
                    // Tambahkan badge "Ada Retur" jika pernah ada retur dan status bukan Received
                    if ($r->status !== 'Received') {
                        $hasRetur = \App\Models\ReturBarang::where('procurement_order_id', $r->id)->exists();
                        if ($hasRetur) {
                            $badge .= ' <span class="badge badge-warning"><i class="fa fa-undo"></i> Ada Retur</span>';
                        }
                    }
                    return $badge;
                })
                ->addColumn('action', function ($r) {
                    $user = auth()->user();
                    $html = '';
                    
                    // Tombol "Kirim ke Supplier" untuk status Draft
                    if ($r->status === 'Draft' && $user->can('edit procurement orders')) {
                        $html .= '<button type="button" class="btn btn-success btn-sm btn-send-po" data-id="' . $r->id . '" data-po="' . e($r->po_number) . '" style="margin-right:5px">';
                        $html .= '<i class="fa fa-paper-plane"></i> Kirim ke Supplier';
                        $html .= '</button>';
                    }

                    // Tombol "Sedang di Antar" untuk status Sent (kirim + update delivery sekaligus)
                    if ($r->status === 'Sent' && $user->can('edit procurement orders')) {
                        $html .= '<button type="button" class="btn btn-warning btn-sm btn-delivery-quick" data-id="' . $r->id . '" data-po="' . e($r->po_number) . '" style="margin-right:5px">';
                        $html .= '<i class="fa fa-truck"></i> Antar';
                        $html .= '</button>';
                    }
                    
                    // Tombol Aksi (dropdown)
                    $html .= '<div class="btn-group">';
                    $html .= '<button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown"><i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $html .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $html .= '<li><a href="' . route('procurement-orders.show', $r->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    $html .= '<li><a href="' . route('procurement-orders.pdf', $r->id) . '" target="_blank"><i class="fa fa-file-pdf-o text-danger"></i> Print PDF</a></li>';
                    if ($user->can('edit procurement orders') && $r->status === 'Draft') {
                        $html .= '<li><a href="' . route('procurement-orders.edit', $r->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                    }
                    if ($r->status === 'Return') {
                        $retur = \App\Models\ReturBarang::where('procurement_order_id', $r->id)->latest()->first();
                        if ($retur) {
                            $html .= '<li class="divider"></li>';
                            $html .= '<li><a href="' . route('warehouse.retur-barang.show', $retur->id) . '"><i class="fa fa-undo text-warning"></i> Lihat Retur</a></li>';
                        }
                    }
                    if ($user->can('delete procurement orders') && $r->status === 'Draft') {
                        $html .= '<li class="divider"></li>';
                        $html .= '<li><a href="#" onclick="deletePO(' . $r->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }
                    $html .= '</ul></div>';
                    return $html;
                })
                ->rawColumns(['po_number_link', 'status_badge', 'action'])
                ->make(true);
        }

        $counts = [
            'all'       => ProcurementOrder::count(),
            'Draft'     => ProcurementOrder::where('status', 'Draft')->count(),
            'Sent'      => ProcurementOrder::where('status', 'Sent')->count(),
            'InDelivery'=> ProcurementOrder::where('status', 'InDelivery')->count(),
            'Partial'   => ProcurementOrder::where('status', 'Partial')->count(),
            'Received'  => ProcurementOrder::where('status', 'Received')->count(),
            'Return'    => ProcurementOrder::where('status', 'Return')->count(),
            'Cancelled' => ProcurementOrder::where('status', 'Cancelled')->count(),
        ];

        $suppliers = Supplier::orderBy('supplier_name')->get();

        return view('pages.admin.purchasing.procurement_order.index', [
            'page'      => 'Pesanan Pembelian',
            'counts'    => $counts,
            'suppliers' => $suppliers,
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create procurement orders'), 403);

        $suppliers  = Supplier::orderBy('supplier_name')->get();
        
        // Load semua UOM
        $allUoms = Uom::orderBy('name')->get();
        
        // Filter UOM untuk Bahan Baku (INGREDIENT): hanya gr, kg, ml, L
        $uomsIngredient = $allUoms->whereIn('symbol', ['gr', 'kg', 'ml', 'L'])->values();
        
        // UOM untuk Kemasan (PACKAGING): semua bisa
        $uomsPackaging = $allUoms;
        
        $converters = Converter::with(['fromCurrency', 'toCurrency'])
            ->orderByDesc('start_date')->get()
            ->unique(fn($c) => $c->from_currency_id . '-' . $c->to_currency_id)
            ->values();

        // Preview nomor PO (belum disimpan)
        $previewPoNumber = $this->generatePoNumber();

        // PPN rate dari attribute TAXS (sama seperti invoice)
        $taxAttr = \App\Models\MasterData\Attribute::where('code', 'TAXS')->first();
        $ppnRate = $taxAttr ? (float) filter_var($taxAttr->name, FILTER_SANITIZE_NUMBER_INT) : 11;

        // Siapkan data uom untuk JS - pisahkan per tipe
        $uomsIngredientJs = $uomsIngredient->map(function ($u) {
            return ['id' => $u->id, 'text' => $u->symbol];
        })->values();
        
        $uomsPackagingJs = $uomsPackaging->map(function ($u) {
            return ['id' => $u->id, 'text' => $u->symbol];
        })->values();
        
        $convertersJs = $converters->map(function ($c) {
            return [
                'id'   => $c->id,
                'label'=> ($c->fromCurrency?->name ?? '?') . ' (Rp' . number_format($c->rate, 0, '.', '.') . ')',
                'code' => $c->fromCurrency?->code ?: $c->fromCurrency?->name,
                'kurs' => (float) $c->rate,
            ];
        })->values();

        return view('pages.admin.purchasing.procurement_order.create', compact(
            'suppliers', 
            'allUoms',
            'uomsIngredient',
            'uomsPackaging',
            'converters', 
            'convertersJs', 
            'uomsIngredientJs',
            'uomsPackagingJs',
            'ppnRate', 
            'previewPoNumber'
        ) + ['page' => 'Buat Pesanan Pembelian']);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create procurement orders'), 403);

        $request->validate([
            'po_number'                    => 'required|string|unique:t_procurement_order,po_number',
            'po_date'                      => 'required|date',
            'supplier_id'                  => 'required|exists:m_supplier,id',
            'ppn_mode'                     => 'required|in:0,ppn',
            'discount_mode'                => 'required|in:nominal,percentage',
            'discount_value'               => 'nullable|numeric|min:0',
            'items'                        => 'required|array|min:1',
            'items.*.item_name'            => 'required|string',
            'items.*.quantity'             => 'required|numeric|min:0.0001',
            'items.*.uom_id'               => 'required|exists:m_uom,id',
            'items.*.kurs'                 => 'required|numeric|min:0',
            'items.*.price_foreign'        => 'nullable|numeric|min:0',
            'items.*.price_idr'            => 'nullable|numeric|min:0',
            'items.*.discount_percent'     => 'nullable|numeric|min:0|max:100',
        ]);

        DB::transaction(function () use ($request) {
            $isPpn   = $request->ppn_mode === 'ppn';
            $ppnRate = 0;
            if ($isPpn) {
                $taxAttr = \App\Models\MasterData\Attribute::where('code', 'TAXS')->first();
                $ppnRate = $taxAttr ? (float) filter_var($taxAttr->name, FILTER_SANITIZE_NUMBER_INT) : 11;
            }

            $po = ProcurementOrder::create([
                'po_number'            => $request->po_number,
                'po_date'              => $request->po_date,
                'supplier_id'          => $request->supplier_id,
                'status'               => 'Draft',
                'note'                 => $request->note,
                'is_ppn'               => $isPpn,
                'tax_rate'             => $ppnRate,
                'discount_mode'        => $request->discount_mode ?? 'nominal',
                'discount_percentage'  => $request->discount_mode === 'percentage' ? ($request->discount_value ?? 0) : 0,
                'discount_amount'      => $request->discount_mode === 'nominal' ? ($request->discount_value ?? 0) : 0,
                'created_by'           => Auth::id(),
                'subtotal'             => 0,
                'tax_amount'           => 0,
                'grand_total'          => 0,
            ]);

            foreach ($request->items as $d) {
                $calc = ProcurementOrderItem::calcTotals($d);
                $po->items()->create([
                    'purchase_request_item_id' => $d['purchase_request_item_id'] ?? null,
                    'item_type'                => $d['item_type'] ?? 'OTHER',
                    'item_id'                  => $d['item_id'] ?? null,
                    'item_name'                => $d['item_name'],
                    'quantity'                 => $d['quantity'],
                    'qty_received'             => 0,
                    'uom_id'                   => $d['uom_id'],
                    'converter_id'             => $d['converter_id'] ?: null,
                    'currency_code'            => $d['currency_code'] ?? null,
                    'kurs'                     => $d['kurs'] ?? 1,
                    'price_foreign'            => $d['price_foreign'] ?: null,
                    'price_idr'                => $d['price_idr'] ?: null,
                    'idr_result'               => $calc['idr_result'],
                    'discount_percent'         => $d['discount_percent'] ?? 0,
                    'total_price'              => $calc['total_price'],
                    'note'                     => $d['note'] ?? null,
                ]);
            }

            $po->recalculateTotals();
        });

        return response()->json(['redirect' => route('procurement-orders.index')]);
    }

    public function show(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);
        $procurementOrder->load(['supplier', 'createdBy', 'items.uom', 'items.converter.fromCurrency', 'items.purchaseRequestItem.purchaseRequest']);
        
        // Hitung qty retur per item
        foreach ($procurementOrder->items as $item) {
            $item->qty_retur = \App\Models\ReturBarangItem::where('procurement_order_item_id', $item->id)->sum('qty_retur');
        }

        return view('pages.admin.purchasing.procurement_order.show', [
            'page' => 'Detail Pesanan Pembelian',
            'po'   => $procurementOrder,
        ]);
    }

    public function destroy(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('delete procurement orders'), 403);
        abort_unless($procurementOrder->status === 'Draft', 403);
        $procurementOrder->delete();
        return response()->json(['success' => true, 'message' => 'Pesanan Pembelian berhasil dihapus.']);
    }

    public function edit(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);
        abort_unless($procurementOrder->status === 'Draft', 403);

        $procurementOrder->load(['items.uom', 'items.converter.fromCurrency']);

        $suppliers  = Supplier::orderBy('supplier_name')->get();
        $uoms       = Uom::orderBy('name')->get();
        $converters = Converter::with(['fromCurrency', 'toCurrency'])
            ->orderByDesc('start_date')->get()
            ->unique(fn($c) => $c->from_currency_id . '-' . $c->to_currency_id)
            ->values();

        $taxAttr = \App\Models\MasterData\Attribute::where('code', 'TAXS')->first();
        $ppnRate = $taxAttr ? (float) filter_var($taxAttr->name, FILTER_SANITIZE_NUMBER_INT) : 11;

        $uomsJs = $uoms->map(fn($u) => ['id' => $u->id, 'text' => $u->symbol])->values();
        $convertersJs = $converters->map(fn($c) => [
            'id'   => $c->id,
            'label'=> ($c->fromCurrency?->name ?? '?') . ' (Rp' . number_format($c->rate, 0, '.', '.') . ')',
            'code' => $c->fromCurrency?->code ?: $c->fromCurrency?->name,
            'kurs' => (float) $c->rate,
        ])->values();

        $existingItemsJs = $procurementOrder->items->map(fn($item) => [
            'purchase_request_item_id' => $item->purchase_request_item_id,
            'item_type'    => $item->item_type,
            'item_id'      => $item->item_id,
            'item_name'    => $item->item_name,
            'quantity'     => (float) $item->quantity,
            'uom_id'       => $item->uom_id,
            'converter_id' => $item->converter_id,
            'currency_code'=> $item->currency_code,
            'kurs'         => (float) $item->kurs,
            'price_foreign'=> (float) $item->price_foreign,
            'price_idr'    => (float) $item->price_idr,
            'discount_percent' => (float) $item->discount_percent,
            'note'         => $item->note,
        ])->values();

        return view('pages.admin.purchasing.procurement_order.edit', compact(
            'procurementOrder', 'suppliers', 'uoms', 'converters',
            'convertersJs', 'uomsJs', 'ppnRate', 'existingItemsJs'
        ) + ['page' => 'Edit Pesanan Pembelian']);
    }

    public function update(Request $request, ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);
        abort_unless($procurementOrder->status === 'Draft', 403);

        $request->validate([
            'po_number'                    => 'required|string|unique:t_procurement_order,po_number,' . $procurementOrder->id,
            'po_date'                      => 'required|date',
            'supplier_id'                  => 'required|exists:m_supplier,id',
            'ppn_mode'                     => 'required|in:0,ppn',
            'discount_mode'                => 'required|in:nominal,percentage',
            'discount_value'               => 'nullable|numeric|min:0',
            'items'                        => 'required|array|min:1',
            'items.*.item_name'            => 'required|string',
            'items.*.quantity'             => 'required|numeric|min:0.0001',
            'items.*.uom_id'               => 'required|exists:m_uom,id',
            'items.*.kurs'                 => 'required|numeric|min:0',
            'items.*.price_foreign'        => 'nullable|numeric|min:0',
            'items.*.price_idr'            => 'nullable|numeric|min:0',
            'items.*.discount_percent'     => 'nullable|numeric|min:0|max:100',
        ]);

        DB::transaction(function () use ($request, $procurementOrder) {
            $isPpn   = $request->ppn_mode === 'ppn';
            $ppnRate = 0;
            if ($isPpn) {
                $taxAttr = \App\Models\MasterData\Attribute::where('code', 'TAXS')->first();
                $ppnRate = $taxAttr ? (float) filter_var($taxAttr->name, FILTER_SANITIZE_NUMBER_INT) : 11;
            }

            $procurementOrder->update([
                'po_number'            => $request->po_number,
                'po_date'              => $request->po_date,
                'supplier_id'          => $request->supplier_id,
                'note'                 => $request->note,
                'is_ppn'               => $isPpn,
                'tax_rate'             => $ppnRate,
                'discount_mode'        => $request->discount_mode ?? 'nominal',
                'discount_percentage'  => $request->discount_mode === 'percentage' ? ($request->discount_value ?? 0) : 0,
                'discount_amount'      => $request->discount_mode === 'nominal' ? ($request->discount_value ?? 0) : 0,
            ]);

            // Hapus semua item lama, ganti dengan yang baru
            $procurementOrder->items()->delete();

            foreach ($request->items as $d) {
                $calc = ProcurementOrderItem::calcTotals($d);
                $procurementOrder->items()->create([
                    'purchase_request_item_id' => $d['purchase_request_item_id'] ?? null,
                    'item_type'                => $d['item_type'] ?? 'OTHER',
                    'item_id'                  => $d['item_id'] ?? null,
                    'item_name'                => $d['item_name'],
                    'quantity'                 => $d['quantity'],
                    'qty_received'             => 0,
                    'uom_id'                   => $d['uom_id'],
                    'converter_id'             => $d['converter_id'] ?: null,
                    'currency_code'            => $d['currency_code'] ?? null,
                    'kurs'                     => $d['kurs'] ?? 1,
                    'price_foreign'            => $d['price_foreign'] ?: null,
                    'price_idr'                => $d['price_idr'] ?: null,
                    'idr_result'               => $calc['idr_result'],
                    'discount_percent'         => $d['discount_percent'] ?? 0,
                    'total_price'              => $calc['total_price'],
                    'note'                     => $d['note'] ?? null,
                ]);
            }

            $procurementOrder->load('items');
            $procurementOrder->recalculateTotals();
        });

        return response()->json(['redirect' => route('procurement-orders.index')]);
    }

    public function updateStatus(Request $request, ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);

        $request->validate(['status' => 'required|in:Draft,Sent,InDelivery,Partial,Received,Return,Cancelled']);

        $from = $procurementOrder->status;
        $to   = $request->status;

        $allowed = [
            'Draft'     => ['Sent', 'Cancelled'],
            'Sent'      => ['InDelivery', 'Cancelled'],
            'InDelivery'=> ['Partial', 'Received', 'Cancelled'],
            'Partial'   => ['Received', 'Return', 'Cancelled'],
            'Received'  => ['Return'],
            'Return'    => [],
            'Cancelled' => [],
        ];

        if (!in_array($to, $allowed[$from] ?? [])) {
            return response()->json(['message' => "Tidak bisa ubah status dari {$from} ke {$to}."], 422);
        }

        $procurementOrder->update(['status' => $to]);

        // Notify Warehouse when PO is sent to supplier
        if ($to === 'Sent') {
            $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
            if ($whsDiv) {
                $supplierName = $procurementOrder->supplier?->supplier_name ?? '-';
                \App\Models\Notification::create([
                    'title'          => 'PO Dikirim ke Supplier',
                    'message'        => Auth::user()->name . ' mengirim PO <strong>' . ($procurementOrder->po_number ?? '-') . '</strong> ke supplier <strong>' . $supplierName . '</strong>. Barang akan segera dalam proses pengiriman.',
                    'type'           => 'info',
                    'redirect_url'   => route('warehouse.gudang-bb.pembelian'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }
        }

        return response()->json(['message' => 'Status berhasil diubah.', 'status' => $to]);
    }

    public function updateDelivery(Request $request, ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);

        $request->validate([
            'sent_date'            => 'nullable|date',
            'received_date'        => 'nullable|date',
            'delivery_note'        => 'nullable|string|max:255',
            'sender_name'          => 'nullable|string|max:255',
            'delivery_attachment'  => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'delivery_notes'       => 'nullable|string',
        ]);

        $data = [
            'sent_date'      => $request->sent_date,
            'received_date'  => $request->received_date,
            'delivery_note'  => $request->delivery_note,
            'sender_name'    => $request->sender_name,
            'delivery_notes' => $request->delivery_notes,
        ];

        // Handle file upload
        if ($request->hasFile('delivery_attachment')) {
            if ($procurementOrder->delivery_attachment && \Storage::disk('public')->exists($procurementOrder->delivery_attachment)) {
                \Storage::disk('public')->delete($procurementOrder->delivery_attachment);
            }

            $file = $request->file('delivery_attachment');
            $filename = 'delivery_' . time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('procurement_orders/delivery', $filename, 'public');
            $data['delivery_attachment'] = $path;
        }

        $oldSentDate = $procurementOrder->getOriginal('sent_date');
        $procurementOrder->update($data);

        // Notify Warehouse if sent_date is set/changed
        if ($request->filled('sent_date') && $request->sent_date !== $oldSentDate) {
            $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
            if ($whsDiv) {
                $supplierName = $procurementOrder->supplier?->supplier_name ?? '-';
                \App\Models\Notification::create([
                    'title'          => 'Barang Akan Datang',
                    'message'        => Auth::user()->name . ' mengupdate tanggal kirim untuk PO <strong>' . ($procurementOrder->po_number ?? '-') . '</strong> dari supplier <strong>' . $supplierName . '</strong>. Barang akan dikirim pada <strong>' . \Carbon\Carbon::parse($request->sent_date)->format('d F Y') . '</strong>. Estimasi sampai: ' . ($request->received_date ? \Carbon\Carbon::parse($request->received_date)->format('d F Y') : '-') . '.',
                    'type'           => 'info',
                    'redirect_url'   => route('warehouse.gudang-bb.pembelian'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }
        }

        return response()->json(['message' => 'Info pengiriman berhasil diupdate.']);
    }

    private function generatePoNumber(): string
    {
        // Ambil code company dari session active_company_id
        $companyCode = 'PCO';
        $companyId   = session('active_company_id');

        if ($companyId && $companyId !== 'all') {
            // Session spesifik company
            $company = \App\Models\Company::find($companyId);
            if ($company?->code) {
                $companyCode = strtoupper($company->code);
            }
        } else {
            // Session 'all' atau kosong: ambil company pertama dari user yang login
            $user = Auth::user();
            if ($user) {
                $company = $user->companies()->orderByDesc('t_access_company.is_primary')->first();
                if ($company?->code) {
                    $companyCode = strtoupper($company->code);
                }
            }
        }

        // Format: 001/PO/{COMPANY_CODE}/{BULAN}/{TAHUN}
        $month = date('n');  // tanpa leading zero
        $year  = date('Y');

        // Cari nomor urut bulan ini (reset tiap bulan)
        $prefix = '%/PO/' . $companyCode . '/' . $month . '/' . $year;
        $last   = ProcurementOrder::where('po_number', 'like', $prefix)
            ->orderByDesc('id')->first();

        if ($last) {
            $seq = (int) explode('/', $last->po_number)[0] + 1;
        } else {
            $seq = 1;
        }

        return str_pad($seq, 3, '0', STR_PAD_LEFT) . '/PO/' . $companyCode . '/' . $month . '/' . $year;
    }
}
