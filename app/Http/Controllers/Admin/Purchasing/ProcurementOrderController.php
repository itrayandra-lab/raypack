<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Converter;
use App\Models\Division;
use App\Models\ProcurementOrder;
use App\Models\ProcurementOrderItem;
use App\Models\Supplier;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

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
            $keyword = $q;
            $masters = \App\Models\PackagingType::with(['supplier', 'product.brand', 'uom'])
                ->whereNotIn('type', ['Primary Master', 'Secondary Master'])
                ->where(function ($query) use ($keyword) {
                    $query->where('package_name', 'like', "%{$keyword}%")
                        ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$keyword}%"))
                        ->orWhereHas('supplier', fn($sq) => $sq->where('supplier_name', 'like', "%{$keyword}%"))
                        ->orWhereHas('product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$keyword}%"));
                })
                ->orderBy('package_name')->limit(20)->get();
            foreach ($masters as $i) {
                $results[] = [
                    'id'            => 'MASTER_' . $i->id,
                    'item_name'     => \App\Models\PackagingType::formatDisplayName($i),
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
        $items = \App\Models\PurchaseRequestItem::with(['purchaseRequest', 'uom', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier'])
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
                    'item_name'   => $i->item_type === 'PACKAGING' && $i->packagingType
                                        ? \App\Models\PackagingType::formatDisplayName($i->packagingType)
                                        : $i->item_name,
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
            if ($request->filled('po_number')) {
                $query->where('po_number', 'like', '%' . $request->po_number . '%');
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

                    // Menu Retur Barang — hanya untuk PO yang eligible diretur
                    if (in_array($r->status, ['Partial', 'Received', 'Return']) && $user->can('wh-ing.return.create')) {
                        $html .= '<li><a href="' . route('warehouse.retur-barang.create', ['po_id' => $r->id]) . '"><i class="fa fa-undo text-warning"></i> Retur Barang</a></li>';
                    }

                    if ($user->can('edit procurement orders')) {
                        $html .= '<li><a href="' . route('procurement-orders.edit', $r->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                    }
                    
                    // Action untuk Biaya Internal
                    if ($user->can('edit procurement orders')) {
                        $html .= '<li><a href="#" onclick="openBiayaInternalModal(' . $r->id . ', \'' . e($r->po_number) . '\')"><i class="fa fa-calculator text-info"></i> Biaya Internal</a></li>';
                    }
                    
                    if ($r->status === 'Return') {
                        $retur = \App\Models\ReturBarang::where('procurement_order_id', $r->id)->latest()->first();
                        if ($retur) {
                            $html .= '<li class="divider"></li>';
                            $html .= '<li><a href="' . route('warehouse.retur-barang.show', $retur->id) . '"><i class="fa fa-undo text-warning"></i> Lihat Retur</a></li>';
                        }
                    }
                    if ($user->can('delete procurement orders')) {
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
            'currency'                     => 'required|string|max:10',
            'exchange_rate'                => 'nullable|numeric|min:0',
            'ppn_mode'                     => 'required|in:0,ppn',
            'discount_mode'                => 'required|in:nominal,percentage',
            'discount_value'               => 'nullable|numeric|min:0',
            'items'                        => 'required|array|min:1',
            'items.*.item_name'            => 'required|string',
            'items.*.quantity'             => 'required|numeric|min:0.0001',
            'items.*.uom_id'               => 'required|exists:m_uom,id',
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
                $exchangeRate = (float) ($request->exchange_rate ?? 1);
                $currency     = $request->currency ?? 'IDR';
                $d['kurs']    = $exchangeRate;
                $calc = ProcurementOrderItem::calcTotals($d);
                $po->items()->create([
                    'purchase_request_item_id' => $d['purchase_request_item_id'] ?? null,
                    'item_type'                => $d['item_type'] ?? 'OTHER',
                    'item_id'                  => $d['item_id'] ?? null,
                    'item_name'                => $d['item_name'],
                    'quantity'                 => $d['quantity'],
                    'qty_received'             => 0,
                    'uom_id'                   => $d['uom_id'],
                    'converter_id'             => null,
                    'currency_code'            => $currency,
                    'kurs'                     => $exchangeRate,
                    'price_foreign'            => $d['price_foreign'] ?: null,
                    'price_idr'                => $d['price_idr'] ?: null,
                    'idr_result'               => $calc['idr_result'],
                    'discount_percent'         => $d['discount_percent'] ?? 0,
                    'total_price'              => $calc['total_price'],
                    'note'                     => $d['note'] ?? null,
                ]);
            }

            // Simpan biaya tambahan (charge_ex — dibebankan ke supplier)
            foreach ((array) $request->input('additional_costs', []) as $cost) {
                $amount = (float) ($cost['amount'] ?? 0);
                $desc   = trim($cost['description'] ?? '');
                if ($amount > 0 || $desc !== '') {
                    $po->additionalCosts()->create([
                        'description' => $desc ? ucwords(strtolower($desc)) : '-',
                        'type'        => 'charge_ex',
                        'amount'      => $amount,
                    ]);
                }
            }

            $po->load('additionalCosts');
            $po->recalculateTotals();
        });

        return response()->json(['redirect' => route('procurement-orders.index')]);
    }

    public function show(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);
        $procurementOrder->load(['supplier', 'createdBy', 'items.uom', 'items.converter.fromCurrency', 'items.purchaseRequestItem.purchaseRequest', 'additionalCosts', 'items.ingredientTechnical', 'items.packagingType.product.brand', 'items.packagingType.uom', 'items.packagingType.supplier']);
        // Rantai retur & penggantian
        $procurementOrder->load([
            'originalPo',
            'sourceReturn',
            'replacements.supplier',
            'returBarang.items.procurementOrderItem.uom',
            'returBarang.items.stock.convertedUom',
            'returBarang.items.resolutions.replacementPo',
        ]);

        // Hitung qty retur per item
        foreach ($procurementOrder->items as $item) {
            $item->qty_retur = \App\Models\ReturBarangItem::where('procurement_order_item_id', $item->id)->sum('qty_retur');
        }

        // Ringkasan alur qty (satuan item PO)
        $qtySummary = [
            'dibeli'     => (float) $procurementOrder->items->sum('quantity'),
            'diterima'   => (float) $procurementOrder->items->sum('qty_received'),
            'diretur'    => 0.0,
            'diganti'    => 0.0,
            'refundQty'  => 0.0,
            'refundRp'   => 0.0,
        ];
        foreach ($procurementOrder->returBarang as $retur) {
            foreach ($retur->items as $ri) {
                $qtySummary['diretur'] += $ri->konversiKeSatuanPo((float) $ri->qty_retur);
                foreach ($ri->resolutions as $res) {
                    $konv = $ri->konversiKeSatuanPo((float) $res->qty);
                    if ($res->resolution_type === \App\Models\ReturnResolution::TYPE_REPLACEMENT) {
                        $qtySummary['diganti']   += $konv;
                    } elseif ($res->resolution_type === \App\Models\ReturnResolution::TYPE_REFUND) {
                        $qtySummary['refundQty'] += $konv;
                        $qtySummary['refundRp']  += (float) ($res->refund_amount ?? 0);
                    }
                }
            }
        }
        $qtySummary['lolosQc'] = max(0, $qtySummary['diterima'] - $qtySummary['diretur']);

        return view('pages.admin.purchasing.procurement_order.show', [
            'page'       => 'Detail Pesanan Pembelian',
            'po'         => $procurementOrder,
            'qtySummary' => $qtySummary,
        ]);
    }

    public function destroy(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('delete procurement orders'), 403);

        $blockers = $this->collectDeleteBlockers($procurementOrder);

        if (!empty($blockers)) {
            $hardBlockers = $this->collectHardBlockers($procurementOrder);

            return response()->json([
                'success'            => false,
                'message'            => 'PO ' . $procurementOrder->po_number . ' tidak dapat dihapus karena sudah terhubung dengan data di bawah ini.',
                'blockers'           => $blockers,
                'can_force_delete'   => empty($hardBlockers),
                'hard_blockers'      => $hardBlockers,
                'force_delete_scope' => $this->forceDeleteScope($procurementOrder),
            ], 422);
        }

        $procurementOrder->delete();
        return response()->json(['success' => true, 'message' => 'Pesanan Pembelian berhasil dihapus.']);
    }

    /**
     * Hapus paksa: PO + penerimaan + stok, tanpa caring soal status PO.
     * Hanya boleh jalan bila tidak ada data yang tidak bisa dibatalkan
     * (booking stok, pengeluaran, sampling, retur, arus kas, PO pengganti).
     */
    public function forceDestroy(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('delete procurement orders'), 403);

        $po = $procurementOrder;

        DB::beginTransaction();
        try {
            $hardBlockers = $this->collectHardBlockers($po);

            if (!empty($hardBlockers)) {
                DB::rollBack();
                return response()->json([
                    'success'  => false,
                    'message'  => 'PO ' . $po->po_number . ' tidak bisa dihapus paksa karena ada data yang tidak dapat dibatalkan.',
                    'blockers' => $hardBlockers,
                ], 422);
            }

            $scope    = $this->forceDeleteScope($po);
            $summary  = [];

            // 1. Hapus file COA yang menempel di item penerimaan
            $receiptItems = \App\Models\GoodsReceiptItem::whereIn('goods_receipt_id', $scope['goods_receipt_ids'])->get();
            foreach ($receiptItems as $ri) {
                $this->unlinkStoredFile($ri->coa_file);
            }
            $summary['penerimaan_item'] = $receiptItems->count();
            $receiptItems->each->delete();

            // 2. Hapus penerimaan (GRN)
            foreach ($scope['goods_receipt_ids'] as $grId) {
                \App\Models\GoodsReceipt::whereKey($grId)->delete();
            }
            $summary['penerimaan'] = count($scope['goods_receipt_ids']);

            // 3. Hapus stok (force delete agar cascade movement/reserve/COA ikut terhapus)
            foreach ($scope['stock_ids'] as $stockId) {
                $stock = \App\Models\Stock::withTrashed()->find($stockId);
                if (! $stock) {
                    continue;
                }
                $this->unlinkStoredFile($stock->coa?->file_path);
                $stock->forceDelete();
            }
            $summary['stok'] = count($scope['stock_ids']);

            // 4. Hapus file lampiran pengiriman
            $this->unlinkStoredFile($po->delivery_attachment);

            // 5. Bersihkan notifikasi yang menaut ke PO ini
            $notifIds = DB::table('notifications')
                ->where('redirect_url', 'like', '%procurement-orders%' . $po->id . '%')
                ->pluck('id');
            if ($notifIds->isNotEmpty()) {
                DB::table('notifications')->whereIn('id', $notifIds)->delete();
            }
            $summary['notifikasi'] = $notifIds->count();

            // 6. Hapus PO (item + biaya internal ikut cascade)
            $summary['item_po'] = $po->items()->count();
            $po->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'PO ' . $po->po_number . ' beserta penerimaan dan stoknya berhasil dihapus.',
                'summary' => $summary,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus paksa: ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Data turunan yang TIDAK bisa dibatalkan, sehingga force delete ditolak. */
    private function collectHardBlockers(ProcurementOrder $po): array
    {
        $blockers = [];

        // 1. Batch stok yang sudah punya aktivitas
        foreach ($this->collectStockStatuses($po) as $row) {
            if (!empty($row['flags'])) {
                $blockers[] = [
                    'type'  => 'stock_activity',
                    'label' => 'Stok sudah punya aktivitas',
                    'count' => 1,
                    'lines' => [$row['batch'] . ' - ' . implode(' + ', $row['flags'])],
                    'total' => null,
                ];
            }
        }

        // 2. Retur Barang
        $returs = $po->returBarang()->get();
        if ($returs->isNotEmpty()) {
            $blockers[] = [
                'type'  => 'retur',
                'label' => 'Retur Barang ke Supplier',
                'count' => $returs->count(),
                'lines' => $returs->pluck('nomor_retur')->all(),
                'total' => 'Hapus retur barang lebih dulu lewat menu Retur Barang.',
            ];
        }

        // 3. Return Resolution yang menunjuk PO ini
        $resolutions = \App\Models\ReturnResolution::where('replacement_po_id', $po->id)->get();
        if ($resolutions->isNotEmpty()) {
            $blockers[] = [
                'type'  => 'return_resolution',
                'label' => 'Dipakai sebagai Barang Pengganti pada Retur',
                'count' => $resolutions->count(),
                'lines' => $resolutions->map(fn($r) => $r->retur_barang_id . ' - ' . $r->resolution_type)->all(),
                'total' => 'Resolusi retur akan terkunci selamanya. Batalkan resolusinya dulu.',
            ];
        }

        // 4. Arus Kas
        $cashflows = DB::table('t_cash_flows')
            ->where('cashflowable_type', \App\Models\ProcurementOrder::class)
            ->where('cashflowable_id', $po->id)
            ->count();
        if ($cashflows > 0) {
            $blockers[] = [
                'type'  => 'cash_flow',
                'label' => 'Arus Kas / Pembayaran',
                'count' => $cashflows,
                'lines' => [],
                'total' => 'Sudah ada transaksi kas. Batalkan pembayarannya dulu.',
            ];
        }

        // 5. PO Pengganti turunan
        if ($po->replacements()->exists()) {
            $blockers[] = [
                'type'  => 'replacement',
                'label' => 'PO Pengganti yang berasal dari PO ini',
                'count' => $po->replacements()->count(),
                'lines' => $po->replacements()->pluck('po_number')->all(),
                'total' => 'Hapus PO penggantinya lebih dulu.',
            ];
        }

        return $blockers;
    }

    /** Ringkasan apa yang akan ikut terhapus saat force delete. */
    private function forceDeleteScope(ProcurementOrder $po): array
    {
        $goodsReceiptIds = \App\Models\GoodsReceipt::where('procurement_order_id', $po->id)->pluck('id')->all();
        $stockIds        = $this->poStocks($po)->pluck('id')->all();

        return [
            'goods_receipt_ids' => $goodsReceiptIds,
            'stock_ids'         => $stockIds,
            'counts'            => [
                'penerimaan' => count($goodsReceiptIds),
                'stok'       => count($stockIds),
                'item_po'    => $po->items()->count(),
            ],
        ];
    }

    /** Hapus file di storage/public, abaikan kalau tidak ada. */
    private function unlinkStoredFile(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $path = storage_path('app/public/' . ltrim($relativePath, '/'));
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Kumpulkan seluruh data turunan yang membuat sebuah PO tidak aman dihapus.
     * Dipakai untuk memberi keterangan detail, bukan sekadar penolakan kosong.
     */
    private function collectDeleteBlockers(ProcurementOrder $po): array
    {
        $blockers = [];

        // 1. Penerimaan Barang (GRN) - stok sudah masuk ke gudang
        $receipts = \App\Models\GoodsReceipt::with('items.unit')
            ->where('procurement_order_id', $po->id)
            ->orderBy('id')
            ->get();

        if ($receipts->isNotEmpty()) {
            $lines     = [];
            $stokMasuk = 0;

            foreach ($receipts as $gr) {
                $items = [];
                foreach ($gr->items as $gi) {
                    $qty       = (float) $gi->qty;
                    $stokMasuk += $qty;
                    $uom       = $gi->unit?->name;
                    $batch     = ($gi->batch_number && $gi->batch_number !== '-') ? $gi->batch_number : null;
                    $items[]   = trim(
                        ($gi->description ?: '-')
                        . ' ' . $this->trimNum($qty, 3)
                        . ($uom ? ' ' . $uom : '')
                        . ($batch ? ' (Batch ' . $batch . ')' : '')
                    );
                }

                $lines[] = $gr->receipt_number
                    . ($gr->destination ? ' - ' . $gr->destination : '')
                    . ($items ? ': ' . implode(', ', $items) : '');
            }

            $blockers[] = [
                'type'  => 'goods_receipt',
                'label' => 'Penerimaan Barang (GRN) - stok sudah masuk ke gudang',
                'count' => $receipts->count(),
                'lines' => $lines,
                'total' => 'Total stok masuk: ' . $this->trimNum($stokMasuk, 3),
            ];
        }

        // 2. Status stok gudang untuk batch yang berasal dari PO ini
        $stockRows = $this->collectStockStatuses($po);

        if (!empty($stockRows)) {
            $lines = array_map(function ($r) {
                $ket = $r['flags']
                    ? implode(' + ', $r['flags'])
                    : ($r['trashed'] ? 'sudah dihapus dari gudang' : 'masih utuh, aman dikembalikan');

                return $r['batch'] . ' - ' . $r['qc'] . ' | ' . $r['warehouse']
                    . ' | total ' . $r['total'] . ', tersedia ' . $r['available'] . ', booking ' . $r['reserved']
                    . ' -> ' . $ket;
            }, $stockRows);

            $bermasalah = array_filter($stockRows, fn($r) => !empty($r['flags']));

            $blockers[] = [
                'type'  => 'stock',
                'label' => 'Status Stok Gudang',
                'count' => count($stockRows),
                'lines' => $lines,
                'rows'  => $stockRows,
                'total' => $bermasalah
                    ? count($bermasalah) . ' dari ' . count($stockRows) . ' batch sudah punya aktivitas (stok tidak bisa dikembalikan).'
                    : null,
            ];
        }

        // 3. Qty received di item PO (bisa tanpa GRN, mis. data tidak konsisten)
        $receivedItems = $po->items()
            ->where('qty_received', '>', 0)
            ->get(['item_name', 'quantity', 'qty_received']);

        if ($receivedItems->isNotEmpty()) {
            $lines = $receivedItems->map(function ($i) {
                return ($i->item_name ?: '-') . ' - diterima ' . $this->trimNum((float) $i->qty_received, 4)
                    . ' dari ' . $this->trimNum((float) $i->quantity, 4);
            })->all();

            $blockers[] = [
                'type'  => 'qty_received',
                'label' => 'Item PO yang sudah tercatat diterima',
                'count' => $receivedItems->count(),
                'lines' => $lines,
                'total' => null,
            ];
        }

        // 4. Retur Barang
        $returs = $po->returBarang()->with('items')->orderBy('id')->get();

        if ($returs->isNotEmpty()) {
            $lines = $returs->map(function ($r) {
                $qty = (float) $r->items->sum('qty_retur');
                return $r->nomor_retur
                    . ' - ' . $r->items->count() . ' item'
                    . ($qty > 0 ? ', ' . $this->trimNum($qty, 4) . ' diretur' : '');
            })->all();

            $blockers[] = [
                'type'  => 'retur',
                'label' => 'Retur Barang ke Supplier',
                'count' => $returs->count(),
                'lines' => $lines,
                'total' => null,
            ];
        }

        // 5. PO ini dipakai sebagai barang pengganti pada Return Resolution
        $resolutions = \App\Models\ReturnResolution::with('returBarang')
            ->where('replacement_po_id', $po->id)
            ->get();

        if ($resolutions->isNotEmpty()) {
            $lines = $resolutions->map(function ($res) {
                return trim(($res->returBarang?->nomor_retur ?? 'Retur #?') . ' - ' . $res->resolution_type);
            })->all();

            $blockers[] = [
                'type'  => 'return_resolution',
                'label' => 'Dipakai sebagai Barang Pengganti pada Retur',
                'count' => $resolutions->count(),
                'lines' => $lines,
                'total' => null,
            ];
        }

        // 6. Rantai PO pengganti
        if ($po->replacements()->exists()) {
            $lines = $po->replacements()->pluck('po_number')->all();

            $blockers[] = [
                'type'  => 'replacement',
                'label' => 'PO Pengganti yang berasal dari PO ini',
                'count' => count($lines),
                'lines' => $lines,
                'total' => null,
            ];
        }

        if ($po->original_po_id) {
            $blockers[] = [
                'type'  => 'replacement_origin',
                'label' => 'PO ini adalah barang pengganti dari PO lain',
                'count' => 1,
                'lines' => [($po->originalPo?->po_number ?? 'PO #' . $po->original_po_id)],
                'total' => null,
            ];
        }

        // 7. Arus Kas (polimorfik)
        $cashflows = DB::table('t_cash_flows')
            ->where('cashflowable_type', \App\Models\ProcurementOrder::class)
            ->where('cashflowable_id', $po->id)
            ->get();

        if ($cashflows->isNotEmpty()) {
            $lines = $cashflows->map(function ($c) {
                $desc = trim($c->description ?: 'Arus Kas #' . $c->id);
                return $desc . ' - Rp ' . number_format((float) $c->amount, 0, ',', '.')
                    . ' (' . $c->flow_type . ', ' . $c->status . ')';
            })->all();

            $blockers[] = [
                'type'  => 'cash_flow',
                'label' => 'Arus Kas / Pembayaran',
                'count' => $cashflows->count(),
                'lines' => $lines,
                'total' => null,
            ];
        }

        // 8. Status terminal: sudah diterima / sudah retur
        if (in_array($po->status, ['Received', 'Return'], true) && empty($blockers)) {
            $blockers[] = [
                'type'  => 'status',
                'label' => 'Status PO',
                'count' => 1,
                'lines' => ['Status saat ini: ' . (ProcurementOrder::$statusMap[$po->status]['label'] ?? $po->status)],
                'total' => $po->status === 'Received'
                    ? 'Seluruh item PO sudah diterima penuh dari supplier.'
                    : 'Barang pada PO ini sudah pernah diretur ke supplier.',
            ];
        }

        return $blockers;
    }

    /**
     * Semua stok (termasuk yang sudah soft delete) yang berasal dari PO ini.
     * Discope lewat po_reference karena isinya sama persis dengan po_number,
     * sedangkan nomor batch bisa dipakai ulang antar supplier dan item_id
     * di stok tidak selalu sama dengan item_id di item PO.
     */
    private function poStocks(ProcurementOrder $po)
    {
        return \App\Models\Stock::withTrashed()
            ->where('po_reference', $po->po_number)
            ->orderBy('batch_number');
    }

    /**
     * Status stok gudang untuk batch yang berasal dari PO ini.
     * Menandai batch yang sudah punya aktivitas sehingga stok tidak bisa dikembalikan.
     */
    private function collectStockStatuses(ProcurementOrder $po): array
    {
        $rows = [];

        foreach ($this->poStocks($po)->get() as $s) {
            $flags = [];

            if ((float) $s->qty_reserved > 0) {
                $flags[] = 'ada booking aktif';
            }
            if ($s->status_qc === 'Release' && (float) $s->qty_available < (float) $s->qty_total) {
                $flags[] = 'sudah pernah ada pengeluaran';
            }
            if ((float) $s->qty_total < (float) $s->converted_qty) {
                $flags[] = 'sudah pernah di-sampling';
            }
            if ($s->returBarangItems()->exists()) {
                $flags[] = 'sudah pernah diretur';
            }

            $rows[] = [
                'batch'     => ($s->batch_number && $s->batch_number !== '-') ? $s->batch_number : 'Tanpa nomor batch',
                'qc'        => $s->status_qc ?: '-',
                'warehouse' => $s->warehouses_category ?: ($s->warehouse?->wh_name ?? '-'),
                'total'     => $this->trimNum((float) $s->qty_total, 3),
                'available' => $this->trimNum((float) $s->qty_available, 3),
                'reserved'  => $this->trimNum((float) $s->qty_reserved, 3),
                'trashed'   => (bool) $s->deleted_at,
                'flags'     => $flags,
            ];
        }

        return $rows;
    }

    /** Buang nol di belakang koma: 100.000 -> 100, 3.500 -> 3,5 */
    private function trimNum(float $value, int $decimals): string
    {
        $formatted = number_format($value, $decimals, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    /**
     * Simpan biaya internal (charge_in) — tidak masuk grand total & tidak di-print.
     */
    public function storeChargeIn(Request $request, ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);

        $request->validate([
            'items'               => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.amount'      => 'required|numeric|min:0',
        ]);

        foreach ($request->items as $item) {
            $cost = $procurementOrder->additionalCosts()->create([
                'description' => ucwords(strtolower(trim($item['description']))),
                'type'        => 'charge_in',
                'amount'      => (float) $item['amount'],
            ]);

        }

        return response()->json(['message' => 'Biaya internal berhasil disimpan.']);
    }

    public function getChargeIn(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);

        $costs = $procurementOrder->additionalCosts()
            ->where('type', 'charge_in')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $costs,
        ]);
    }

    /**
     * Hapus satu entry charge_in.
     */
    public function destroyChargeIn(ProcurementOrder $procurementOrder, \App\Models\ProcurementOrderAdditionalCost $cost)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);
        abort_if($cost->procurement_order_id !== $procurementOrder->id, 403);
        abort_if($cost->type !== 'charge_in', 403);
        $cost->delete();
        return response()->json(['message' => 'Berhasil dihapus.']);
    }

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('view procurement orders'), 403);

        $query = ProcurementOrder::with(['supplier', 'createdBy', 'items.uom', 'items.purchaseRequestItem.purchaseRequest', 'additionalCosts'])->orderByDesc('created_at');

        if ($request->filled('status_filter') && $request->status_filter !== 'all') {
            $query->where('status', $request->status_filter);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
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

        $orders = $query->get();

        if ($orders->isEmpty()) {
            return redirect()->route('procurement-orders.index')->with('error', 'Tidak ada data untuk diexport.');
        }

        $spreadsheet = new Spreadsheet();
        $statusMap = ProcurementOrder::$statusMap;

        // ── Sheet 1: Rekapitulasi PO ──
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Rekapitulasi PO');

        $headers1 = [
            'No', 'No PO', 'Tanggal PO', 'Supplier', 'Status',
            'Subtotal', 'Diskon Mode', 'Diskon (%)', 'Diskon (Rp)', 'PPN', 'Tarif PPN (%)', 'PPN (Rp)',
            'Biaya Eksternal (Rp)', 'Grand Total',
            'Payment Terms', 'Alamat Kirim', 'Catatan',
            'Dibuat Oleh', 'Tgl Dibuat',
            'Tgl Kirim', 'Tgl Estimasi Sampai', 'No Surat Jalan', 'Pengirim', 'Catatan Kirim'
        ];
        $col1 = 'A';
        foreach ($headers1 as $h) {
            $cell = $col1 . '1';
            $sheet1->setCellValue($cell, $h);
            $sheet1->getStyle($cell)->getFont()->setBold(true);
            $sheet1->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF337AB7');
            $sheet1->getStyle($cell)->getFont()->getColor()->setARGB('FFFFFFFF');
            $sheet1->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle($cell)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $col1++;
        }

        $row1 = 2;
        foreach ($orders as $i => $o) {
            $chargeExTotal = $o->additionalCosts->where('type', 'charge_ex')->sum('amount');
            $isPpn = $o->is_ppn ? 'Ya' : 'Tidak';

            $sheet1->setCellValue('A' . $row1, $i + 1);
            $sheet1->setCellValue('B' . $row1, $o->po_number);
            $sheet1->setCellValue('C' . $row1, Carbon::parse($o->po_date)->format('d/m/Y'));
            $sheet1->setCellValue('D' . $row1, $o->supplier?->full_name ?? '-');
            $sheet1->setCellValue('E' . $row1, $statusMap[$o->status]['label'] ?? $o->status);
            $sheet1->setCellValue('F' . $row1, (float) $o->subtotal);
            $sheet1->setCellValue('G' . $row1, $o->discount_mode ?? '-');
            $sheet1->setCellValue('H' . $row1, (float) $o->discount_percentage);
            $sheet1->setCellValue('I' . $row1, (float) $o->discount_amount);
            $sheet1->setCellValue('J' . $row1, $isPpn);
            $sheet1->setCellValue('K' . $row1, (float) $o->tax_rate);
            $sheet1->setCellValue('L' . $row1, (float) $o->tax_amount);
            $sheet1->setCellValue('M' . $row1, (float) $chargeExTotal);
            $sheet1->setCellValue('N' . $row1, (float) $o->grand_total);
            $sheet1->setCellValue('O' . $row1, $o->payment_terms ?? '-');
            $sheet1->setCellValue('P' . $row1, $o->delivery_address ?? '-');
            $sheet1->setCellValue('Q' . $row1, $o->note ?? '-');
            $sheet1->setCellValue('R' . $row1, $o->createdBy?->name ?? '-');
            $sheet1->setCellValue('S' . $row1, $o->created_at ? Carbon::parse($o->created_at)->format('d/m/Y H:i') : '-');
            $sheet1->setCellValue('T' . $row1, $o->sent_date ? Carbon::parse($o->sent_date)->format('d/m/Y') : '-');
            $sheet1->setCellValue('U' . $row1, $o->received_date ? Carbon::parse($o->received_date)->format('d/m/Y') : '-');
            $sheet1->setCellValue('V' . $row1, $o->delivery_note ?? '-');
            $sheet1->setCellValue('W' . $row1, $o->sender_name ?? '-');
            $sheet1->setCellValue('X' . $row1, $o->delivery_notes ?? '-');

            foreach (['F', 'I', 'L', 'M', 'N'] as $col) {
                $sheet1->getStyle($col . $row1)->getNumberFormat()->setFormatCode('#,##0');
            }
            foreach (['H', 'K'] as $col) {
                $sheet1->getStyle($col . $row1)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $row1++;
        }

        // Auto-size sheet1
        foreach (range('A', 'X') as $c) {
            $sheet1->getColumnDimension($c)->setAutoSize(true);
        }
        $sheet1->setAutoFilter('A1:' . 'X' . ($row1 - 1));
        $sheet1->getStyle('A1:' . 'X' . ($row1 - 1))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        // ── Sheet 2: Detail Item ──
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Detail Item');

        $headers2 = [
            'No PO', 'Item Type', 'Item Name', 'No PR',
            'Qty PO', 'Qty Diterima', 'Satuan',
            'Mata Uang', 'Kurs', 'Harga Foreign', 'Harga IDR', 'IDR Result',
            'Disc %', 'Total Price', 'Catatan Item'
        ];
        $col2 = 'A';
        foreach ($headers2 as $h) {
            $cell = $col2 . '1';
            $sheet2->setCellValue($cell, $h);
            $sheet2->getStyle($cell)->getFont()->setBold(true);
            $sheet2->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF27AE60');
            $sheet2->getStyle($cell)->getFont()->getColor()->setARGB('FFFFFFFF');
            $sheet2->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle($cell)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $col2++;
        }

        $row2 = 2;
        foreach ($orders as $o) {
            foreach ($o->items as $item) {
                $typeMap = ['INGREDIENT' => 'Bahan Baku', 'PACKAGING' => 'Kemasan', 'OTHER' => 'Lainnya'];
                $prNumber = $item->purchaseRequestItem?->purchaseRequest?->request_number ?? '-';

                $sheet2->setCellValue('A' . $row2, $o->po_number);
                $sheet2->setCellValue('B' . $row2, $typeMap[$item->item_type] ?? $item->item_type);
                $sheet2->setCellValue('C' . $row2, $item->item_name);
                $sheet2->setCellValue('D' . $row2, $prNumber);
                $sheet2->setCellValue('E' . $row2, (float) $item->quantity);
                $sheet2->setCellValue('F' . $row2, (float) $item->qty_received);
                $sheet2->setCellValue('G' . $row2, $item->uom?->symbol ?? '-');
                $sheet2->setCellValue('H' . $row2, $item->currency_code ?? '-');
                $sheet2->setCellValue('I' . $row2, (float) $item->kurs);
                $sheet2->setCellValue('J' . $row2, (float) $item->price_foreign);
                $sheet2->setCellValue('K' . $row2, (float) $item->price_idr);
                $sheet2->setCellValue('L' . $row2, (float) $item->idr_result);
                $sheet2->setCellValue('M' . $row2, (float) $item->discount_percent);
                $sheet2->setCellValue('N' . $row2, (float) $item->total_price);
                $sheet2->setCellValue('O' . $row2, $item->note ?? '-');

                $sheet2->getStyle('E' . $row2)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet2->getStyle('F' . $row2)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet2->getStyle('I' . $row2)->getNumberFormat()->setFormatCode('#,##0');
                $sheet2->getStyle('J' . $row2)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet2->getStyle('K' . $row2)->getNumberFormat()->setFormatCode('#,##0');
                $sheet2->getStyle('L' . $row2)->getNumberFormat()->setFormatCode('#,##0');
                $sheet2->getStyle('M' . $row2)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet2->getStyle('N' . $row2)->getNumberFormat()->setFormatCode('#,##0');
                $row2++;
            }
        }

        foreach (range('A', 'O') as $c) {
            $sheet2->getColumnDimension($c)->setAutoSize(true);
        }
        $sheet2->setAutoFilter('A1:' . 'O' . ($row2 - 1));

        // ── Sheet 3: Biaya Lain & Internal ──
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Biaya Lain & Internal');

        $headers3 = ['No PO', 'Tipe', 'Keterangan', 'Nominal'];
        $col3 = 'A';
        foreach ($headers3 as $h) {
            $cell = $col3 . '1';
            $sheet3->setCellValue($cell, $h);
            $sheet3->getStyle($cell)->getFont()->setBold(true);
            $sheet3->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF39C12');
            $sheet3->getStyle($cell)->getFont()->getColor()->setARGB('FFFFFFFF');
            $sheet3->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet3->getStyle($cell)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $col3++;
        }

        $row3 = 2;
        $hasCost = false;
        foreach ($orders as $o) {
            foreach ($o->additionalCosts as $cost) {
                $tipe = $cost->type === 'charge_ex' ? 'Eksternal' : 'Internal';
                $sheet3->setCellValue('A' . $row3, $o->po_number);
                $sheet3->setCellValue('B' . $row3, $tipe);
                $sheet3->setCellValue('C' . $row3, $cost->description);
                $sheet3->setCellValue('D' . $row3, (float) $cost->amount);
                $sheet3->getStyle('D' . $row3)->getNumberFormat()->setFormatCode('#,##0');
                $row3++;
                $hasCost = true;
            }
        }

        if (!$hasCost) {
            $sheet3->setCellValue('A' . $row3, 'Tidak ada data biaya tambahan.');
            $sheet3->getStyle('A' . $row3)->getFont()->setItalic(true)->getColor()->setARGB('FF999999');
        }

        foreach (range('A', 'D') as $c) {
            $sheet3->getColumnDimension($c)->setAutoSize(true);
        }
        if ($hasCost) {
            $sheet3->setAutoFilter('A1:' . 'D' . ($row3 - 1));
        }

        // ── Output ──
        $writer = new Xlsx($spreadsheet);
        $filename = 'Procurement_Orders_' . date('Ymd') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    public function edit(ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);

        $procurementOrder->load(['items.uom', 'items.converter.fromCurrency', 'additionalCosts', 'items.packagingType.product.brand', 'items.packagingType.uom', 'items.packagingType.supplier']);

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
            'item_name'    => $item->item_type === 'PACKAGING' && $item->packagingType
                                ? \App\Models\PackagingType::formatDisplayName($item->packagingType)
                                : $item->item_name,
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

        // Ambil currency & kurs dari item pertama untuk pre-fill header
        $firstItem   = $procurementOrder->items->first();
        $poCurrency  = $firstItem?->currency_code ?? 'IDR';
        $poKurs      = (float) ($firstItem?->kurs ?? 1);

        $existingAdditionalCostsJs = $procurementOrder->additionalCosts->where('type', 'charge_ex')->map(fn($c) => [
            'description' => $c->description,
            'amount'      => (float) $c->amount,
        ])->values();

        return view('pages.admin.purchasing.procurement_order.edit', compact(
            'procurementOrder', 'suppliers', 'uoms', 'converters',
            'convertersJs', 'uomsJs', 'ppnRate', 'existingItemsJs', 'existingAdditionalCostsJs',
            'poCurrency', 'poKurs'
        ) + ['page' => 'Edit Pesanan Pembelian']);
    }

    public function update(Request $request, ProcurementOrder $procurementOrder)
    {
        abort_unless(auth()->user()->can('edit procurement orders'), 403);
        abort_unless(in_array($procurementOrder->status, ['Draft', 'Received']), 403);

        $request->validate([
            'po_number'                    => 'required|string|unique:t_procurement_order,po_number,' . $procurementOrder->id,
            'po_date'                      => 'required|date',
            'supplier_id'                  => 'required|exists:m_supplier,id',
            'currency'                     => 'required|string|max:10',
            'exchange_rate'                => 'nullable|numeric|min:0',
            'ppn_mode'                     => 'required|in:0,ppn',
            'discount_mode'                => 'required|in:nominal,percentage',
            'discount_value'               => 'nullable|numeric|min:0',
            'items'                        => 'required|array|min:1',
            'items.*.item_name'            => 'required|string',
            'items.*.quantity'             => 'required|numeric|min:0.0001',
            'items.*.uom_id'               => 'required|exists:m_uom,id',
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
            $oldItems = $procurementOrder->items()->get()->keyBy(fn($it) => $it->purchase_request_item_id ?: ($it->item_type . ':' . $it->item_id));

            $procurementOrder->items()->delete();

            foreach ($request->items as $d) {
                $exchangeRate = (float) ($request->exchange_rate ?? 1);
                $currency     = $request->currency ?? 'IDR';
                $d['kurs']    = $exchangeRate;
                $calc = ProcurementOrderItem::calcTotals($d);
                $key  = ($d['purchase_request_item_id'] ?? null) ?: (($d['item_type'] ?? '') . ':' . ($d['item_id'] ?? ''));
                $oldItem = $oldItems->get($key);
                $procurementOrder->items()->create([
                    'purchase_request_item_id' => $d['purchase_request_item_id'] ?? null,
                    'item_type'                => $d['item_type'] ?? 'OTHER',
                    'item_id'                  => $d['item_id'] ?? null,
                    'item_name'                => $d['item_name'],
                    'quantity'                 => $d['quantity'],
                    'qty_received'             => $oldItem?->qty_received ?? 0,
                    'uom_id'                   => $d['uom_id'],
                    'converter_id'             => null,
                    'currency_code'            => $currency,
                    'kurs'                     => $exchangeRate,
                    'price_foreign'            => $d['price_foreign'] ?: null,
                    'price_idr'                => $d['price_idr'] ?: null,
                    'idr_result'               => $calc['idr_result'],
                    'discount_percent'         => $d['discount_percent'] ?? 0,
                    'total_price'              => $calc['total_price'],
                    'note'                     => $d['note'] ?? null,
                ]);
            }

            // Hapus biaya tambahan lama, ganti dengan yang baru (charge_ex saja)
            $procurementOrder->additionalCosts()->where('type', 'charge_ex')->delete();
            foreach ((array) $request->input('additional_costs', []) as $cost) {
                $amount = (float) ($cost['amount'] ?? 0);
                $desc   = trim($cost['description'] ?? '');
                if ($amount > 0 || $desc !== '') {
                    $procurementOrder->additionalCosts()->create([
                        'description' => $desc ? ucwords(strtolower($desc)) : '-',
                        'type'        => 'charge_ex',
                        'amount'      => $amount,
                    ]);
                }
            }

            $procurementOrder->load('items', 'additionalCosts');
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

    public function generatePoNumber(): string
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
