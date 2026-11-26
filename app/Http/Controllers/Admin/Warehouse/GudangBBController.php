<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Helpers\BatchCodeGenerator;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\IngredientMaster;
use App\Models\IngredientsTechnical;
use App\Models\ProcurementOrder;
use App\Models\ProductionItem;
use App\Models\Production;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReserve;
use App\Models\Supplier;
use App\Models\Division;
use App\Models\Notification;
use App\Models\PenimbanganItem;
use App\Fpdf\RawMaterialLabelFpdf;
use Illuminate\Support\Facades\DB;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class GudangBBController extends Controller
{
    /**
     * Sub-kategori item untuk Gudang Bahan Baku.
     */
    public function __construct(private StockService $stockService) {}

    /**
     * Semua company yang bisa diakses user (abaikan session aktif).
     *
     * @return array<int, int>
     */
    private function accessibleCompanyIds(): array
    {
        $user = Auth::user();

        if (!$user) {
            return [];
        }

        $ids = $user->hasRole(['Super Admin', 'IT Raycorp'])
            ? Company::pluck('id')
            : $user->companies()->pluck('m_company.id');

        if ($ids->isEmpty() && $user->employee && $user->employee->company) {
            $ids = collect([$user->employee->company->id]);
        }

        return $ids->map(fn($id) => (int) $id)->values()->all();
    }

    /**
     * Daftar company id yang stoknya boleh tampil.
     *
     * - session 'all'      => semua company yang bisa diakses user
     * - session numerik    => company itu saja (tetap difilter, termasuk Super Admin)
     *
     * @return array<int, int>
     */
    private function companyIds(): array
    {
        $allowed = $this->accessibleCompanyIds();

        // Tidak ada company yang bisa diakses => jangan tampilkan stok apa pun.
        if (empty($allowed)) {
            return [0];
        }

        $user = Auth::user();
        $activeCompanyId = session('active_company_id');

        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        if ($activeCompanyId === 'all') {
            return $allowed;
        }

        if (is_numeric($activeCompanyId)) {
            $id = (int) $activeCompanyId;

            // Jaga-jaga kalau session lama/show company yang sudah tidak diakses.
            return in_array($id, $allowed, true) ? [$id] : $allowed;
        }

        return $allowed;
    }

    /**
     * Detail PO untuk Warehouse (view only untuk keperluan gudang).
     */
    public function showPembelian($id)
    {
        abort_unless(auth()->user()->can('wh-ing.purchase.view'), 403);
        $po = ProcurementOrder::with([
            'supplier',
            'items.uom',
            'createdBy'
        ])->findOrFail($id);

        // Load relationships berdasarkan item_type
        $po->items->each(function ($item) {
            if ($item->item_type === 'INGREDIENT' && $item->item_id) {
                $item->load('ingredientMaster');
            } elseif ($item->item_type === 'PACKAGING' && $item->item_id) {
                $item->load('packagingType');
            }
        });

        // Urutkan: INGREDIENT dulu, baru PACKAGING, OTHER
        $typeOrder = ['INGREDIENT' => 0, 'PACKAGING' => 1, 'OTHER' => 2];
        $po->setRelation('items', $po->items->sortBy(fn($i) => $typeOrder[$i->item_type] ?? 9)->values());

        // Cek apakah masih ada item INGREDIENT yang belum lunas
        $hasIngredientPending = $po->items
            ->where('item_type', 'INGREDIENT')
            ->filter(fn($i) => $i->qty_received < $i->quantity)
            ->isNotEmpty();

        // Load stok yang sudah masuk dari PO ini
        $stocks = Stock::where('po_reference', $po->po_number)
            ->with(['item', 'uom', 'warehouse', 'coa', 'originalUom', 'convertedUom'])
            ->orderBy('created_at', 'desc')
            ->get();

        $page = 'Detail Pesanan Pembelian - Gudang';
        return view('pages.admin.warehouse.gudang_bb.show_pembelian', compact('po', 'page', 'hasIngredientPending', 'stocks'));
    }

    /**
     * Detail item PO untuk Warehouse (per item, bukan per PO).
     */
    public function showPembelianItem($itemId)
    {
        abort_unless(auth()->user()->can('wh-ing.purchase.view'), 403);
        $item = \App\Models\ProcurementOrderItem::with([
            'procurementOrder.supplier',
            'uom',
            'ingredientMaster'
        ])->findOrFail($itemId);

        $po = $item->procurementOrder;

        // Load relationships berdasarkan item_type
        if ($item->item_type === 'INGREDIENT' && $item->item_id) {
            $item->load('ingredientMaster');
        } elseif ($item->item_type === 'PACKAGING' && $item->item_id) {
            $item->load('packagingType');
        }

        // Cek apakah item masih ada sisa yang belum diterima.
        // PO Return tidak bisa diterima langsung — pengganti harus lewat PO pengganti baru.
        $sisa = max(0, $item->quantity - $item->qty_received);
        $canReceive = $sisa > 0 && in_array($po->status, ['Sent', 'InDelivery', 'Partial']);

        // Load stok yang sudah masuk untuk item ini
        $stocks = Stock::where('po_reference', $po->po_number)
            ->where('item_id', $item->item_id)
            ->where('item_type', 'IngredientsTechnical')
            ->with(['item', 'uom', 'warehouse', 'coa', 'originalUom', 'convertedUom'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Batch yang pernah dihapus masih bisa dipulihkan dari halaman daftar stok.
        $trashedCount = Stock::onlyTrashed()
            ->where('po_reference', $po->po_number)
            ->where('item_id', $item->item_id)
            ->where('item_type', 'IngredientsTechnical')
            ->count();

        $page = 'Detail Item Pembelian - ' . $item->item_name;
        return view('pages.admin.warehouse.gudang_bb.show_pembelian_item', compact('item', 'po', 'page', 'canReceive', 'stocks', 'sisa', 'trashedCount'));
    }

    /**
     * Tampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Baku.
     */
    public function pembelian(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.purchase.view'), 403);
        if ($request->ajax()) {
            // Jika view_mode = items, tampilkan per item
            if ($request->view_mode === 'items') {
                $query = \App\Models\ProcurementOrderItem::with(['procurementOrder.supplier', 'uom', 'ingredientMaster'])
                    ->whereHas('procurementOrder', function($q) use ($request) {
                        $q->whereIn('status', ['Sent', 'InDelivery', 'Partial', 'Received', 'Return']);
                        
                        if ($request->filled('supplier_id')) {
                            $q->where('supplier_id', $request->supplier_id);
                        }
                        if ($request->filled('date_from')) {
                            $q->whereDate('po_date', '>=', $request->date_from);
                        }
                        if ($request->filled('date_to')) {
                            $q->whereDate('po_date', '<=', $request->date_to);
                        }
                        if ($request->filled('po_number')) {
                            $q->where('po_number', 'like', '%' . $request->po_number . '%');
                        }
                    })
                    ->where('item_type', 'INGREDIENT')
                    ->orderByDesc('id');

                // Filter status
                if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                    if ($request->status_filter === 'Received') {
                        // Item yang sudah diterima penuh
                        $query->whereColumn('qty_received', '>=', 'quantity');
                    } elseif ($request->status_filter === 'Partial') {
                        // Item yang diterima sebagian
                        $query->whereColumn('qty_received', '<', 'quantity')
                              ->where('qty_received', '>', 0);
                    } elseif ($request->status_filter === 'Sent') {
                        // Item yang belum diterima sama sekali
                        $query->where('qty_received', 0);
                    } elseif ($request->status_filter === 'Return') {
                        $query->whereHas('procurementOrder', fn($q) => $q->where('status', 'Return'));
                    }
                }

                return DataTables::of($query)
                    ->addIndexColumn()
                    ->filter(function ($query) use ($request) {
                        if ($request->has('search') && $request->search['value'] != '') {
                            $searchValue = $request->search['value'];
                            $query->where(function($q) use ($searchValue) {
                                $q->where('item_name', 'like', "%{$searchValue}%")
                                  ->orWhereHas('procurementOrder', function($po) use ($searchValue) {
                                      $po->where('po_number', 'like', "%{$searchValue}%")
                                         ->orWhereHas('supplier', function($sup) use ($searchValue) {
                                             $sup->where('supplier_name', 'like', "%{$searchValue}%");
                                         });
                                  });
                            });
                        }
                    })
                    ->addColumn('item_name', function($item) {
                        return $item->item_name;
                    })
                    ->addColumn('supplier_name', function($item) {
                        return $item->procurementOrder->supplier?->full_name ?? '-';
                    })
                    ->addColumn('qty_po', function($item) {
                        $qty = rtrim(rtrim(number_format($item->quantity, 3), '0'), '.');
                        return '<strong>' . $qty . '</strong> <small class="text-muted">' . ($item->uom?->symbol ?? '') . '</small>';
                    })
                    ->addColumn('qty_received', function($item) {
                        $qty = rtrim(rtrim(number_format($item->qty_received, 3), '0'), '.');
                        $color = $item->qty_received > 0 ? 'text-success' : 'text-muted';
                        return '<span class="' . $color . '" style="font-weight:600">' . $qty . '</span> <small class="text-muted">' . ($item->uom?->symbol ?? '') . '</small>';
                    })
                    ->addColumn('qty_sisa', function($item) {
                        $sisa = max(0, $item->quantity - $item->qty_received);
                        $qty = rtrim(rtrim(number_format($sisa, 3), '0'), '.');
                        $color = $sisa > 0 ? 'text-primary' : 'text-muted';
                        return '<strong class="' . $color . '">' . $qty . '</strong> <small class="text-muted">' . ($item->uom?->symbol ?? '') . '</small>';
                    })
                    ->addColumn('action', function($item) {
                        $po = $item->procurementOrder;
                        $sisa = max(0, $item->quantity - $item->qty_received);
                        $user = auth()->user();

                        $btn = '';
                        // PO Return tidak bisa diterima langsung — pengganti harus lewat PO baru
                        if ($sisa > 0 && in_array($po->status, ['Sent', 'InDelivery', 'Partial']) && $user->can('wh-ing.purchase.receive')) {
                            $btn .= '<a href="' . route('warehouse.penerimaan-po.create', ['po_id' => $po->id, 'item_id' => $item->id]) . '" class="btn btn-xs btn-primary">';
                            $btn .= '<i class="fa fa-inbox"></i> Terima</a> ';
                        }
                        
                        // Detail per item, bukan per PO
                        $btn .= '<a href="' . route('warehouse.gudang-bb.show-pembelian', $item->id) . '" class="btn btn-xs btn-info" title="Lihat Detail Item">';
                        $btn .= '<i class="fa fa-eye"></i></a>';
                        
                        return $btn;
                    })
                    ->rawColumns(['qty_po', 'qty_received', 'qty_sisa', 'action'])
                    ->make(true);
            }

            // Original code untuk view per PO (fallback)
            $query = ProcurementOrder::with(['supplier', 'createdBy', 'items'])
                ->orderByDesc('updated_at')
                // Hanya PO yang punya item bahan baku (INGREDIENT)
                ->whereHas('items', function($q) {
                    $q->where('item_type', 'INGREDIENT');
                });

            // Filter status untuk gudang (tidak tampilkan Draft & Cancelled)
            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                if ($request->status_filter === 'Received') {
                    // "Diterima" = semua item INGREDIENT sudah penuh
                    $query->whereDoesntHave('items', fn($q) => $q->where('item_type', 'INGREDIENT')
                        ->whereColumn('qty_received', '<', 'quantity'))
                        ->whereIn('status', ['Sent', 'InDelivery', 'Partial', 'Received', 'Return']);
                } elseif ($request->status_filter === 'Partial') {
                    // "Sebagian" = ada item INGREDIENT yang belum penuh, status Partial
                    $query->where('status', 'Partial')
                        ->whereHas('items', fn($q) => $q->where('item_type', 'INGREDIENT')
                            ->whereColumn('qty_received', '<', 'quantity'));
                } else {
                    $query->where('status', $request->status_filter);
                }
            } else {
                // Default: hanya tampilkan yang relevan untuk gudang
                $query->whereIn('status', ['Sent', 'InDelivery', 'Partial', 'Received', 'Return']);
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
                ->addColumn('po_number_link', fn($r) => '<a href="' . route('warehouse.gudang-bb.show-pembelian', $r->id) . '" style="font-weight:bold;color:#1a73e8">' . $r->po_number . '</a>')
                ->addColumn('supplier_name', fn($r) => $r->supplier?->full_name ?? '-')
                ->addColumn('created_by_name', fn($r) => $r->createdBy?->name ?? '-')
                ->addColumn('po_date_fmt', fn($r) => Carbon::parse($r->po_date)->format('d/m/Y'))
                ->addColumn('grand_total_fmt', fn($r) => 'Rp ' . number_format($r->grand_total, 0, ',', '.'))
                ->addColumn('status_badge', function ($r) {
                    // Status map khusus untuk perspektif gudang
                    $warehouseStatusMap = [
                        'Draft'     => ['label' => 'Draft',                    'color' => 'default'],
                        'Sent'      => ['label' => 'Dalam Pengiriman',         'color' => 'info'],
                        'InDelivery'=> ['label' => 'Sedang Dikirim',           'color' => 'warning'],
                        'Partial'   => ['label' => 'Diterima Sebagian',        'color' => 'primary'],
                        'Received'  => ['label' => 'Diterima',                 'color' => 'success'],
                        'Return'    => ['label' => 'Retur',                    'color' => 'warning'],
                        'Cancelled' => ['label' => 'Dibatalkan',               'color' => 'danger'],
                    ];
                    
                    $e = $warehouseStatusMap[$r->status] ?? ['label' => $r->status, 'color' => 'default'];
                    
                    // Hitung status khusus berdasarkan item INGREDIENT saja
                    $ingredientItems = $r->items->where('item_type', 'INGREDIENT');
                    if ($ingredientItems->isNotEmpty()) {
                        $allFull     = $ingredientItems->every(fn($i) => $i->qty_received >= $i->quantity);
                        $anyReceived = $ingredientItems->some(fn($i) => $i->qty_received > 0);
                        $allZero     = $ingredientItems->every(fn($i) => $i->qty_received <= 0);

                        if ($allFull) {
                            $badge = '<span class="badge badge-success">Diterima (BB)</span>';
                        } elseif ($anyReceived) {
                            $badge = '<span class="badge badge-' . $e['color'] . '">' . $e['label'] . '</span>';
                        } else {
                            $badge = '<span class="badge badge-' . $e['color'] . '">' . $e['label'] . '</span>';
                        }
                    } else {
                        $badge = '<span class="badge badge-' . $e['color'] . '">' . $e['label'] . '</span>';
                    }

                    // Tampilkan badge "Ada Retur" hanya jika status Partial tapi pernah ada retur
                    if ($r->status === 'Partial') {
                        $hasRetur = \App\Models\ReturBarang::where('procurement_order_id', $r->id)->exists();
                        if ($hasRetur) {
                            $badge .= ' <span class="badge badge-warning" title="PO ini pernah ada retur barang"><i class="fa fa-undo"></i> Ada Retur</span>';
                        }
                    }

                    // PO Return menunggu keputusan supplier (refund / dibuatkan PO pengganti)
                    if ($r->status === 'Return') {
                        $badge .= ' <div style="font-size:10px;color:#8a6d3b;margin-top:3px"><i class="fa fa-hourglass-half"></i> Menunggu Keputusan Supplier</div>';
                    }
                    return $badge;
                })
                ->addColumn('action', function ($r) {
                    $user = auth()->user();
                    // Cek apakah masih ada item INGREDIENT yang belum lunas
                    $ingredientItems = $r->items->where('item_type', 'INGREDIENT');
                    $allIngredientFull = $ingredientItems->isNotEmpty() &&
                        $ingredientItems->every(fn($i) => $i->qty_received >= $i->quantity);

                    $btn = '';
                    // Tombol Terima hanya jika masih ada INGREDIENT yang belum lunas.
                    // PO Return tidak bisa diterima langsung — barang pengganti harus lewat PO pengganti baru.
                    if (!$allIngredientFull && in_array($r->status, ['Sent', 'InDelivery', 'Partial']) && $user->can('wh-ing.purchase.receive')) {
                        $btn .= '<a href="' . route('warehouse.penerimaan-po.create', ['po_id' => $r->id]) . '" class="btn btn-xs btn-primary">';
                        $btn .= '<i class="fa fa-inbox"></i> Terima</a> ';
                    }
                    // Tampilkan tombol Lihat Retur hanya jika status bukan Received
                    if ($r->status !== 'Received') {
                        $retur = \App\Models\ReturBarang::where('procurement_order_id', $r->id)->latest()->first();
                        if ($retur) {
                            $btn .= '<a href="' . route('warehouse.retur-barang.show', $retur->id) . '" class="btn btn-xs btn-warning">';
                            $btn .= '<i class="fa fa-undo"></i> Retur</a> ';
                        }
                    }
                    $btn .= '<a href="' . route('warehouse.gudang-bb.show-pembelian', $r->id) . '" class="btn btn-xs btn-info">';
                    $btn .= '<i class="fa fa-eye"></i></a>';
                    return $btn;
                })
                ->rawColumns(['po_number_link', 'status_badge', 'action'])
                ->make(true);
        }

        // Status counts - hitung per item INGREDIENT
        $baseQuery = fn() => \App\Models\ProcurementOrderItem::whereHas('procurementOrder', fn($q) => 
            $q->whereIn('status', ['Sent', 'InDelivery', 'Partial', 'Received', 'Return']))
            ->where('item_type', 'INGREDIENT');

        $counts = [
            'all'       => $baseQuery()->count(),
            'Sent'      => $baseQuery()->where('qty_received', 0)->count(),
            'Partial'   => $baseQuery()->whereColumn('qty_received', '<', 'quantity')
                            ->where('qty_received', '>', 0)->count(),
            'Received'  => $baseQuery()->whereColumn('qty_received', '>=', 'quantity')->count(),
            'Return'    => $baseQuery()->whereHas('procurementOrder', fn($q) => $q->where('status', 'Return'))->count(),
        ];

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Baku - Pembelian';
        return view('pages.admin.warehouse.gudang_bb.pembelian', compact('page', 'counts', 'suppliers'));
    }

    /**
     * Daftar stok Gudang Bahan Baku dengan filter.
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);
        if ($request->ajax()) {
            try {
                \Log::info('GudangBBController index called with ajax request', ['request' => $request->all()]);
                $showAll = $request->boolean('show_all');

                $query = Stock::with(['item', 'supplier', 'uom', 'warehouse'])
                    ->byWarehouseCategory('Gudang Bahan Baku')
                    ->when($showAll, fn($q) => $q->withTrashed())
                    ->join('m_ingredients_technical', 't_stock.item_id', '=', 'm_ingredients_technical.id')
                    ->select('t_stock.*', 'm_ingredients_technical.ingredient_name');

                // Filter company sesuai session aktif ('all' => semua company yang diakses user).
                $query->whereIn('t_stock.company_id', $this->companyIds());

                $query->orderByRaw("CASE
                        WHEN t_stock.expiry_date IS NULL THEN 999
                        WHEN t_stock.expiry_date < CURDATE() THEN 0
                        WHEN DATEDIFF(t_stock.expiry_date, CURDATE()) <= 7 THEN 1
                        WHEN DATEDIFF(t_stock.expiry_date, CURDATE()) <= 30 THEN 2
                        WHEN DATEDIFF(t_stock.expiry_date, CURDATE()) <= 90 THEN 3
                        ELSE 4
                    END ASC");

                $sortKey = $request->input('filter_sort', 'date_desc');
                switch ($sortKey) {
                    case 'date_asc':
                        $query->orderBy('t_stock.date_in', 'asc')->orderBy('t_stock.created_at', 'asc');
                        break;
                    case 'name_asc':
                        $query->orderBy('m_ingredients_technical.ingredient_name', 'asc');
                        break;
                    case 'name_desc':
                        $query->orderBy('m_ingredients_technical.ingredient_name', 'desc');
                        break;
                    default: // date_desc
                        $query->orderBy('t_stock.date_in', 'desc')->orderBy('t_stock.created_at', 'desc');
                        break;
                }

                if ($request->filled('status_qc')) {
                    $query->where('status_qc', $request->status_qc);
                }

                if ($request->filled('supplier_id')) {
                    $query->where('supplier_id', $request->supplier_id);
                }

                // Filter berdasarkan sumber (PO atau Manual)
                if ($request->filled('source')) {
                    if ($request->source === 'po') {
                        $query->whereNotNull('po_reference');
                    } elseif ($request->source === 'manual') {
                        $query->whereNull('po_reference');
                    }
                }

                if ($request->filled('date_from')) {
                    $query->whereDate('date_in', '>=', $request->date_from);
                }

                if ($request->filled('date_to')) {
                    $query->whereDate('date_in', '<=', $request->date_to);
                }

                // Kecuali user secara eksplisit minta lihat stok habis / semua stok
                $showHabis = $request->input('show_habis', '0') === '1';
                if (!$showAll && !$showHabis && !$request->filled('stock_condition')) {
                    $query->where(function ($q) {
                        $q->where('qty_total', '>', 0)
                          ->orWhere('qty_reserved', '>', 0);
                    });
                }

                // Filter kondisi stok (per batch — seperti aslinya)
                if ($request->filled('stock_condition')) {
                    switch ($request->stock_condition) {
                        case 'habis':
                            $query->where('qty_available', '<=', 0)->where('qty_reserved', '<=', 0);
                            break;
                        case 'ready':
                            $query->where('qty_available', '>', 0);
                            break;
                        case 'reserved':
                            $query->where('qty_reserved', '>', 0);
                            break;
                        case 'menipis':
                            $threshold = $request->filled('stock_threshold') ? (float) $request->stock_threshold : 10;
                            $query->where('qty_available', '>', 0)->where('qty_available', '<', $threshold);
                            break;
                        case 'expired':
                            $query->where('expiry_date', '<', now()->toDateString())->whereNotNull('expiry_date');
                            break;
                    }
                }

                // Search dari DataTables
                if ($request->filled('search') && $request->search['value'] != '') {
                    $search = $request->search['value'];
                    $query->where(function ($q) use ($search) {
                        $q->where('batch_number', 'like', "%{$search}%")
                          ->orWhereHas('item', function ($iq) use ($search) {
                              $iq->where('ingredient_name', 'like', "%{$search}%");
                          })
                          ->orWhereHas('supplier', function ($sq) use ($search) {
                              $sq->where('supplier_name', 'like', "%{$search}%");
                          });
                    });
                }

                \Log::info('Query built, getting data', ['query' => $query->toSql(), 'bindings' => $query->getBindings()]);
                $datatables = DataTables::of($query)
                    ->addIndexColumn()
                    ->addColumn('batch_number_display', function($stock) {
                        $isExpired = $stock->expiry_date && $stock->expiry_date->isPast();
                        $html = $stock->batch_number;
                        if ($stock->trashed()) {
                            $html .= ' <span class="label label-default">DIHAPUS</span>';
                        }
                        if ($isExpired) {
                            $html .= ' <span class="label label-danger">KADALUWARSA</span>';
                        }
                        return $html;
                    })
                    ->addColumn('item_name', fn($stock) => optional($stock->item)->ingredient_name ?? '-')
                    ->addColumn('supplier_name', fn($stock) => optional($stock->supplier)->supplier_name ?? optional($stock->supplier)->full_name ?? '-')
                    ->addColumn('source_display', function($stock) {
                        if ($stock->po_reference) {
                            return '<span style="color: #3c8dbc; font-style: italic;">' . $stock->po_reference . '</span>';
                        }
                        return '<span style="color: #00a65a; font-style: italic;">Manual</span>';
                    })
                    ->addColumn('date_in_display', fn($stock) => $stock->date_in ? $stock->date_in->format('d/m/Y') : '-')
                    ->addColumn('expiry_date_display', function($stock) {
                        if (!$stock->expiry_date) return '-';
                        
                        $daysLeft = now()->startOfDay()->diffInDays($stock->expiry_date, false);
                        $isExpired = $daysLeft < 0;
                        
                        $html = $stock->expiry_date->format('d/m/Y');
                        
                        if ($isExpired) {
                            $html .= ' <span class="label label-danger">KADALUWARSA</span>';
                        } elseif ($daysLeft <= 7) {
                            $label = $daysLeft == 0 ? 'Hari ini exp' : ($daysLeft == 1 ? '1 hari lagi exp' : $daysLeft . ' hari lagi exp');
                            $html .= ' <span class="label label-danger">' . $label . '</span>';
                        } elseif ($daysLeft <= 30) {
                            $weeks = ceil($daysLeft / 7);
                            $label = $weeks >= 4 ? '1 bulan lagi exp' : $weeks . ' minggu lagi exp';
                            $html .= ' <span class="label label-warning">' . $label . '</span>';
                        } elseif ($daysLeft <= 90) {
                            $months = ceil($daysLeft / 30);
                            $label = $months . ' bulan lagi exp';
                            $html .= ' <span class="label label-info">' . $label . '</span>';
                        }
                        
                        return $html;
                    })
                    ->addColumn('qty_total_display', function($stock) {
                        return fmt_qty($stock->qty_total) . ' ' . uom_lowest_label($stock->uom);
                    })
                    ->addColumn('qty_available_display', function($stock) {
                        $html = fmt_qty($stock->qty_available);
                        if ($stock->qty_available <= 0 && $stock->status_qc === 'Release') {
                            $html .= ' <span class="label label-danger">HABIS</span>';
                        }
                        return $html;
                    })
                    ->addColumn('qty_reserved_display', fn($stock) => fmt_qty($stock->qty_reserved))
                    ->addColumn('status_qc_display', function($stock) {
                        $badgeMap = [
                            'Release'   => 'success',
                            'Check QC'  => 'warning',
                            'Tolak'     => 'danger',
                            'Karantina' => 'info',
                        ];
                        $badge = $badgeMap[$stock->status_qc] ?? 'default';
                        return '<span class="label label-' . $badge . '">' . $stock->status_qc . '</span>';
                    })
                    ->addColumn('action', function($stock) {
                        $user = auth()->user();

                        // Stok terhapus (soft delete): hanya bisa dipulihkan.
                        if ($stock->trashed()) {
                            if (!$user->can('wh-ing.stock.restore')) {
                                return '<span class="text-muted">-</span>';
                            }

                            return '<button type="button" class="btn btn-xs btn-success btn-restore-stock" '
                                . 'data-id="' . $stock->id . '" '
                                . 'data-batch="' . e($stock->batch_number) . '" '
                                . 'data-url="' . route('warehouse.gudang-bb.restore', $stock->id) . '" '
                                . 'title="Pulihkan Stok"><i class="fa fa-undo"></i> Pulihkan</button>';
                        }

                        $isExpired   = $stock->expiry_date && $stock->expiry_date->isPast();
                        $hasReserved = $stock->qty_reserved > 0;
                        $hasAvail    = $stock->qty_available > 0;

                        $btn = '<a href="' . route('warehouse.gudang-bb.show', $stock) . '" class="btn btn-xs btn-info">';
                        $btn .= '<i class="fa fa-eye"></i></a> ';

                        if ($user->can('wh-ing.stock.edit')) {
                            $btn .= '<a href="' . route('warehouse.gudang-bb.edit', $stock) . '" class="btn btn-xs btn-warning">';
                            $btn .= '<i class="fa fa-pencil"></i></a> ';
                        }

                        // Tampilkan tombol keluar jika:
                        // - Status Release
                        // - Tidak kadaluarsa
                        // - Ada qty_available (langsung) ATAU ada qty_reserved (dari booking PPIC)
                        $isUnlimited = $stock->item_type === 'IngredientsTechnical'
                            && \App\Models\IngredientsTechnical::where('id', $stock->item_id)
                                ->where('is_unlimited', true)->exists();
                        if ($user->can('wh-ing.stock.release') && $stock->status_qc === 'Release' && !$isExpired && ($hasAvail || $hasReserved)) {
                            $btn .= '<button type="button" class="btn btn-xs btn-danger btn-keluar" ';
                            $btn .= 'data-stock-id="' . $stock->id . '" ';
                            $btn .= 'data-batch="' . $stock->batch_number . '" ';
                            $btn .= 'data-item="' . optional($stock->item)->ingredient_name . '" ';
                            $btn .= 'data-qty="' . fmt_qty($stock->qty_available) . '" ';
                            $btn .= 'data-qty-reserved="' . fmt_qty($stock->qty_reserved) . '" ';
                            $btn .= 'data-uom="' . uom_lowest_label($stock->uom) . '" ';
                            $btn .= 'data-is-unlimited="' . ($isUnlimited ? '1' : '0') . '" ';
                            $btn .= 'data-toggle="modal" data-target="#modalKeluar">';
                            $btn .= '<i class="fa fa-sign-out"></i></button>';
                        }
                        
                        return $btn;
                    })
                    ->rawColumns(['batch_number_display', 'source_display', 'expiry_date_display', 'qty_available_display', 'status_qc_display', 'action']);
                \Log::info('DataTables configured, making response');
                return $datatables->make(true);
            } catch (\Exception $e) {
                \Log::error('GudangBBController index error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Baku - Stok';

        $batchesQuery = Stock::with('item')
            ->byWarehouseCategory('Gudang Bahan Baku')
            ->where('status_qc', 'Release');

        $batchesQuery->whereIn('company_id', $this->companyIds());

        $batches = $batchesQuery->orderBy('batch_number')
            ->get(['id', 'batch_number', 'item_id', 'item_type', 'supplier_id'])
            ->map(fn($s) => [
                'id'          => $s->id,
                'text'        => $s->batch_number . ' — ' . optional($s->item)->ingredient_name,
                'supplier_id' => $s->supplier_id,
            ]);

        return view('pages.admin.warehouse.gudang_bb.index', compact('suppliers', 'page', 'batches'));
    }

    /**
     * API: Get suppliers by ingredient master ID (for dynamic dropdown).
     */
    public function getSuppliersByIngredient(Request $request)
    {
        $ingredientMasterId = $request->ingredient_master_id;

        $technicals = IngredientsTechnical::with('supplier')
            ->where('ingredient_master_id', $ingredientMasterId)
            ->whereNotNull('supplier_id')
            ->get();

        $suppliers = $technicals->map(function ($tech) {
            return [
                'id'             => $tech->supplier->id,
                'supplier_name'  => $tech->supplier->full_name,
                'technical_id'   => $tech->id,
                'ingredient_name'=> $tech->ingredient_name,
                'text'           => $tech->supplier->full_name . ' — ' . $tech->ingredient_name,
            ];
        })->values();

        return response()->json($suppliers);
    }

    /**
     * Form penerimaan baru.
     */
    public function create()
    {
        abort_unless(auth()->user()->can('wh-ing.stock.create'), 403);
        
        // Filter UOM hanya untuk bahan baku: gr, kg, ml, L
        $uoms = Uom::whereIn('symbol', ['gr', 'kg', 'ml', 'L'])
            ->orderBy('name')
            ->get();
            
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $itemCategories = form_types();

        $user = Auth::user();
        $companies = Company::whereIn('id', $this->accessibleCompanyIds())
            ->orderBy('nama')
            ->get();

        // Default: company primary user; fallback ke session aktif / company pertama.
        $primaryCompany = $user->companies()->wherePivot('is_primary', true)->first();
        $activeCompanyId = session('active_company_id');
        $defaultCompanyId = $primaryCompany?->id
            ?: (is_numeric($activeCompanyId) ? (int) $activeCompanyId : null)
            ?: $companies->first()?->id;

        $page = 'Gudang Bahan Baku - Penerimaan';

        return view('pages.admin.warehouse.gudang_bb.create', compact(
            'uoms', 'warehouses', 'itemCategories', 'companies', 'defaultCompanyId', 'page'
        ));
    }

    public function searchIngredientMasters(Request $request)
    {
        $search = $request->get('search', '');
        $id     = (int) $request->get('id', 0);
        $page   = (int) $request->get('page', 1);
        $limit  = 10;
        $offset = ($page - 1) * $limit;

        $query = IngredientMaster::orderBy('name');

        if ($id > 0) {
            $query->where('id', $id);
        } elseif ($search) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $total  = $query->count();
        $results = $query->limit($limit)->offset($offset)->get();

        return response()->json([
            'results'    => $results->map(function ($im) {
                return [
                    'id'   => $im->id,
                    'text' => $im->name,
                ];
            }),
            'pagination' => [
                'more' => ($offset + $limit) < $total,
            ],
        ]);
    }

    public function searchIngredientsTechnical(Request $request)
    {
        $search = $request->get('search', '');
        $page   = (int) $request->get('page', 1);
        $limit  = 10;
        $offset = ($page - 1) * $limit;

        $query = IngredientsTechnical::orderBy('ingredient_name');

        if ($search) {
            $query->where('ingredient_name', 'like', '%' . $search . '%');
        }

        $total   = $query->count();
        $results = $query->limit($limit)->offset($offset)->get();

        return response()->json([
            'results'    => $results->map(function ($it) {
                return [
                    'id'   => $it->id,
                    'text' => $it->ingredient_name,
                ];
            }),
            'pagination' => [
                'more' => ($offset + $limit) < $total,
            ],
        ]);
    }

    /**
     * Preview batch numbers (AJAX).
     */
    public function previewBatch(Request $request)
    {
        $prefix      = 'BB';
        $jumlahKemasan = (int) $request->input('jumlah_kemasan', 1);
        $dateIn      = $request->filled('date_in') ? Carbon::parse($request->date_in) : now();

        $generator = app(BatchCodeGenerator::class);
        $batchNumbers = $generator->generate($prefix, $jumlahKemasan, $dateIn);

        return response()->json(['batch_numbers' => $batchNumbers]);
    }

    /**
     * Simpan penerimaan baru ke Gudang Bahan Baku.
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.create'), 403);

        // Sanitize numeric: comma → dot, strip thousand separators (keep last dot)
        $sanitizeNumber = function ($value) {
            $value = str_replace(',', '.', $value);
            $parts = explode('.', $value);
            if (count($parts) > 2) {
                $last = array_pop($parts);
                $value = implode('', $parts) . '.' . $last;
            }
            return $value;
        };
        if ($request->has('qty_input')) {
            $request->merge(['qty_input' => $sanitizeNumber($request->qty_input)]);
        }
        if ($request->has('batch_qty_list') && is_array($request->batch_qty_list)) {
            $sanitized = array_map($sanitizeNumber, $request->batch_qty_list);
            $request->merge(['batch_qty_list' => $sanitized]);
        }

        $request->validate([
            'company_id'     => 'required|exists:m_company,id',
            'item_id'        => 'required|exists:m_ingredients_technical,id',
            'supplier_id'    => 'required|exists:m_supplier,id',
            'warehouse_id'   => 'required|exists:m_warehouse,id',
            'uom_id'         => 'required|exists:m_uom,id',
            'date_in'        => 'required|date',
            'expiry_date'    => 'nullable|date|after_or_equal:date_in',
            'qty_input'      => 'required|numeric|min:0.001',
            'jumlah_kemasan' => 'required|integer|min:1',
            'item_category'  => 'required|string',
            'status_qc'      => 'nullable|in:Check QC,Release',
            'coa_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        // Company yang dipilih harus masih bisa diakses user.
        if (!in_array((int) $request->company_id, $this->accessibleCompanyIds(), true)) {
            throw ValidationException::withMessages([
                'company_id' => 'Anda tidak memiliki akses ke company ini.',
            ]);
        }

        $userId = Auth::id();
        $uom = Uom::findOrFail($request->uom_id);
        $uomSymbol = $uom->symbol ?? 'pcs';

        // Determine converted UOM for tracking
        $convertedUomId = $request->uom_id;
        if (strtolower($uomSymbol) === 'kg') {
            $convertedUom = Uom::where('symbol', 'gr')->first();
            $convertedUomId = $convertedUom?->id ?? $request->uom_id;
        } elseif (strtolower($uomSymbol) === 'l') {
            $convertedUom = Uom::where('symbol', 'ml')->first();
            $convertedUomId = $convertedUom?->id ?? $request->uom_id;
        }

        // Handle COA file upload
        $coaPath = null;
        if ($request->hasFile('coa_file')) {
            $file = $request->file('coa_file');
            $coaPath = \App\Helpers\FileHelper::saveFile($file, 'stock/coa', 'coa_' . time());
        }

        $batchNumbers = null;
        if ($request->filled('batch_numbers') && is_array($request->batch_numbers)) {
            $batchNumbers = $request->batch_numbers;
        }
        $batchQtyList = null;
        if ($request->filled('batch_qty_list') && is_array($request->batch_qty_list)) {
            $batchQtyList = $request->batch_qty_list;
        }

        // ---- Validasi: Σ Qty kemasan harus = Total Qty (desimal gram/ml tetap diizinkan) ----
        if ($batchQtyList) {
            $batchSum = array_sum($batchQtyList);
            $qtyTotal = (float) $request->qty_input;
            if (abs($batchSum - $qtyTotal) > 0.0001) {
                throw ValidationException::withMessages([
                    'batch_qty_list' => "Total Qty kemasan ({$batchSum}) tidak sama dengan Total Qty ({$qtyTotal}). Nilai tidak disimpan.",
                ]);
            }
            foreach ($batchQtyList as $qtyVal) {
                if ((float) $qtyVal < 0) {
                    throw ValidationException::withMessages([
                        'batch_qty_list' => 'Qty per kemasan tidak boleh negatif.',
                    ]);
                }
            }
        }

        try {
            $data = [
                'prefix'              => 'BB',
                'company_id'          => (int) $request->company_id,
                'item_type'           => 'IngredientsTechnical',
                'item_id'             => $request->item_id,
                'supplier_id'         => $request->supplier_id,
                'warehouse_id'        => $request->warehouse_id,
                'warehouses_category' => 'Gudang Bahan Baku',
                'item_category'       => $request->item_category,
                'uom_id'              => $request->uom_id,
                'uom_name'            => $uomSymbol,
                'date_in'             => $request->date_in,
                'expiry_date'         => $request->expiry_date,
                'po_reference'        => $request->po_reference,
                'note'                => $request->note,
                'coa_file_path'       => $coaPath,
                'converted_uom_id'    => $convertedUomId,
                'status_qc'           => $request->status_qc ?? 'Check QC',
            ];

            if ($batchNumbers) {
                $data['batch_numbers'] = $batchNumbers;
            }
            if ($batchQtyList) {
                $data['qty_list'] = $batchQtyList;
            } else {
                $data['qty_list'] = $this->distributeQtyDecimal(
                    (float) $request->qty_input,
                    (int) $request->jumlah_kemasan
                );
            }

            $stocks = $this->stockService->receiveStock($data, $userId);

            if ($request->expectsJson()) {
                
                return response()->json([
                    'success'  => true,
                    'message'  => 'Penerimaan barang berhasil disimpan. ' . count($stocks) . ' batch dibuat.',
                    'redirect' => $request->redirect_back ?? route('warehouse.gudang-bb.index'),
                ]);
            }


            return redirect()->route('warehouse.gudang-bb.index')
                ->with('success', 'Penerimaan barang berhasil disimpan. ' . count($stocks) . ' batch dibuat.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
            }

            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Bagi total qty ke sejumlah kemasan secara rata (desimal, gram/ml tetap diizinkan).
     * Kemasan terakhir menyerap selisih pembulatan agar Σ == total.
     *
     * @param  float  $total  Total Qty (sumber kebenaran)
     * @param  int    $count  Jumlah kemasan (≥ 1)
     * @return array
     */
    private function distributeQtyDecimal(float $total, int $count): array
    {
        $count = max($count, 1);
        $per = $total / $count;
        $out = [];
        $assigned = 0;
        for ($i = 0; $i < $count; $i++) {
            if ($i === $count - 1) {
                $out[] = round($total - $assigned, 3);
            } else {
                $out[] = round($per, 3);
                $assigned += $out[$i];
            }
        }
        return $out;
    }

    /**
     * Form edit stok — semua field yang relevan.
     */
    public function edit(Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.edit'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);
        
        $suppliers  = Supplier::orderBy('supplier_name')->get();
        
        // Filter UOM hanya untuk bahan baku: gr, kg, ml, L
        $uoms = Uom::whereIn('symbol', ['gr', 'kg', 'ml', 'L'])
            ->orderBy('name')
            ->get();
            
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $itemCategories = form_types();

        $companies = Company::whereIn('id', $this->accessibleCompanyIds())
            ->orderBy('nama')
            ->get();

        // Pastikan company yang sedang dipakai stok tetap tampil di dropdown.
        if ($stock->company_id && !$companies->contains('id', $stock->company_id)) {
            $companies->push(Company::find($stock->company_id));
            $companies = $companies->sortBy('nama')->values();
        }

        $page = 'Gudang Bahan Baku - Edit Stok';

        // Sibling batches in the same group (same sequence prefix, e.g. BB0626-001)
        $batchPrefix = preg_replace('/[A-Z]+$/', '', $stock->batch_number);
        $siblingStocks = Stock::where('warehouses_category', 'Gudang Bahan Baku')
            ->where('item_id', $stock->item_id)
            ->where('supplier_id', $stock->supplier_id)
            ->where('batch_number', 'like', $batchPrefix . '%')
            ->orderBy('batch_number')
            ->get();
        
        return view('pages.admin.warehouse.gudang_bb.edit', compact(
            'stock', 'suppliers', 'uoms', 'warehouses', 'itemCategories', 'companies', 'page', 'siblingStocks'
        ));
    }

    /**
     * Simpan perubahan stok dengan conversion tracking.
     */
    public function update(Request $request, Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.edit'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);

        $request->validate([
            'company_id'      => 'required|exists:m_company,id',
            'item_id'         => 'required|exists:m_ingredients_technical,id',
            'supplier_id'     => 'required|exists:m_supplier,id',
            'warehouse_id'    => 'required|exists:m_warehouse,id',
            'batch_number'    => [
                'required', 'string', 'max:50',
                Rule::unique('t_stock', 'batch_number')
                    ->where(fn ($q) => $q->where('company_id', $request->company_id)
                                         ->whereNull('deleted_at'))
                    ->ignore($stock->id),
            ],
            'date_in'         => 'required|date',
            'expiry_date'     => 'nullable|date',
            'item_category'   => 'required|string',
            'qty_total'       => 'required|numeric|min:0',
            'qty_available'   => 'nullable|numeric|min:0',
            'qty_reserved'    => 'nullable|numeric|min:0',
            'po_reference'    => 'nullable|string|max:100',
            'note'            => 'nullable|string',
            'coa_file'        => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if (!in_array((int) $request->company_id, $this->accessibleCompanyIds(), true)) {
            throw ValidationException::withMessages([
                'company_id' => 'Anda tidak memiliki akses ke company ini.',
            ]);
        }

        $stock->update([
            'company_id'    => (int) $request->company_id,
            'batch_number'  => $request->batch_number,
            'item_id'       => $request->item_id,
            'supplier_id'   => $request->supplier_id,
            'warehouse_id'  => $request->warehouse_id,
            'date_in'       => $request->date_in,
            'expiry_date'   => $request->expiry_date ?: null,
            'item_category' => $request->item_category,
            'qty_total'     => $request->qty_total,
            'qty_available' => $request->qty_available ?? 0,
            'qty_reserved'  => $request->qty_reserved ?? 0,
            'po_reference'  => $request->po_reference,
            'note'          => $request->note,
            'last_updated'  => now(),
        ]);

        // Handle COA file upload
        if ($request->hasFile('coa_file')) {
            $file = $request->file('coa_file');
            $coaPath = \App\Helpers\FileHelper::saveFile($file, 'stock/coa', 'coa_' . $stock->id . '_' . time());
            
            if ($stock->coa) {
                // Update existing COA
                $stock->coa->update(['file_path' => $coaPath]);
            } else {
                // Create new COA
                $coa = \App\Models\StockCoa::create([
                    'stock_id'     => $stock->id,
                    'file_path'    => $coaPath,
                    'expired_date' => $request->expiry_date,
                    'created_by'   => Auth::id(),
                ]);
                $stock->update(['coa_id' => $coa->id]);
            }
        }

        // Return JSON response
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Data stok berhasil diperbarui.',
                'data' => $stock
            ]);
        }

        return redirect()->route('warehouse.gudang-bb.show', $stock)
            ->with('success', 'Data stok berhasil diperbarui.');
    }

    /**
     * Hapus stok (soft delete) - data tidak benar-benar terhapus.
     */
    public function destroy(Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.delete'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);

        $batchNumber = $stock->batch_number;
        
        // Soft delete - data tidak benar-benar terhapus, hanya ditandai deleted_at
        // Movements dan reserves tetap ada untuk audit trail
        $stock->delete();

        // Return JSON response
        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Stok batch {$batchNumber} berhasil dihapus (soft delete)."
            ]);
        }

        return redirect()->route('warehouse.gudang-bb.index')
            ->with('success', "Stok batch {$batchNumber} berhasil dihapus.");
    }

    /**
     * Pulihkan stok yang sebelumnya dihapus (soft delete).
     * Movement / COA / reserve tidak ikut terhapus saat soft delete, jadi cukup restore baris stoknya.
     */
    public function restore($stock)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.restore'), 403);

        $isAjax = request()->expectsJson() || request()->ajax();
        $trashed = Stock::onlyTrashed()->find($stock);

        if (!$trashed) {
            $message = 'Stok tidak ditemukan atau sudah dalam kondisi aktif.';
            return $isAjax
                ? response()->json(['success' => false, 'message' => $message], 404)
                : redirect()->route('warehouse.gudang-bb.index')->with('error', $message);
        }

        if ($trashed->warehouses_category !== 'Gudang Bahan Baku') {
            abort(404);
        }

        // Nomor batch unik untuk baris dengan deleted_at = NULL.
        // BatchCodeGenerator sudah menghindari nomor trashed, tapi tetap dijaga kalau ada input manual.
        $batchConflict = Stock::where('batch_number', $trashed->batch_number)
            ->where('id', '!=', $trashed->id)
            ->exists();

        if ($batchConflict) {
            $message = "Nomor batch {$trashed->batch_number} sudah dipakai stok aktif lain. "
                . 'Ganti nomor batch tersebut terlebih dahulu sebelum memulihkan.';
            return $isAjax
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->route('warehouse.gudang-bb.index')->with('error', $message);
        }

        $batchNumber = $trashed->batch_number;
        $trashed->restore();

        $message = "Stok batch {$batchNumber} berhasil dipulihkan.";

        if ($isAjax) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('warehouse.gudang-bb.index')->with('success', $message);
    }

    /**
     * Detail stok + riwayat StockMovement + booking aktif.
     */
    public function show(Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);

        $stock->load(['item', 'supplier', 'uom', 'warehouse', 'coa']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $page = 'Gudang Bahan Baku - Stok';

        return view('pages.admin.warehouse.gudang_bb.show', compact('stock', 'movements', 'activeReserves', 'page'));
    }

    /**
     * Export riwayat pergerakan stok detail stock ke file Excel.
     */
    public function exportMovements(Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Baku', 404);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        if ($movements->isEmpty()) {
            return back()->with('error', 'Tidak ada data pergerakan stok untuk diexport.');
        }

        return (new \App\Exports\StockMovementExport())->download($movements, $stock);
    }

    /**
     * Daftar riwayat pengeluaran Gudang BB dari StockMovement.
     */
    public function pengeluaran(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        if ($request->ajax()) {
            $query = \App\Models\StockMovement::with(['stock.item', 'stock.supplier', 'stock.uom', 'creator'])
                ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Bahan Baku'))
                ->where('movement_type', 'Keluar')
                ->orderBy('transaction_date', 'desc')
                ->orderBy('created_at', 'desc');

            // Filter berdasarkan supplier
            if ($request->filled('supplier_id')) {
                $query->whereHas('stock', function($q) use ($request) {
                    $q->where('supplier_id', $request->supplier_id);
                });
            }

            // Filter berdasarkan user yang memproses
            if ($request->filled('creator_id')) {
                $query->where('created_by', $request->creator_id);
            }

            // Filter berdasarkan tanggal transaksi
            if ($request->filled('date_from')) {
                $query->whereDate('transaction_date', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->whereDate('transaction_date', '<=', $request->date_to);
            }

            // Search dari DataTables
            if ($request->filled('search') && $request->search['value'] != '') {
                $search = $request->search['value'];
                $query->where(function ($q) use ($search) {
                    $q->where('batch_number', 'like', "%{$search}%")
                      ->orWhere('reference_no', 'like', "%{$search}%")
                      ->orWhereHas('stock.item', function ($iq) use ($search) {
                          $iq->where('ingredient_name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('creator', function ($cq) use ($search) {
                          $cq->where('name', 'like', "%{$search}%");
                      });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('batch_number_display', fn($movement) => $movement->batch_number ?? '-')
                ->addColumn('qty_out_display', function($movement) {
                    return fmt_qty(abs($movement->converted_qty)) . ' ' . uom_lowest_label($movement->stock->uom);
                })
                ->addColumn('reference_no_display', fn($movement) => $movement->reference_no ?? '-')
                ->addColumn('tanggal_keluar', fn($movement) => $movement->transaction_date ? $movement->transaction_date->format('d/m/Y') : '-')
                ->addColumn('bahan_baku', function($movement) {
                    $item = optional($movement->stock->item)->ingredient_name ?? '-';
                    $sup  = optional($movement->stock->supplier)->supplier_name ?? '-';
                    return $item . '<br><small class="text-muted">' . $sup . '</small>';
                })
                ->addColumn('oprator', fn($movement) => optional($movement->creator)->name ?? '-')
                ->addColumn('notes_display', fn($movement) => $movement->notes ?? '-')
                ->addColumn('action', function($movement) {
                    $editUrl = route('warehouse.gudang-bb.pengeluaran.edit', $movement);
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="' . $editUrl . '"><i class="fa fa-edit text-warning"></i> Edit</a></li>';
                    $btn .= '<li role="separator" class="divider"></li>';
                    $btn .= '<li><a href="#" class="text-danger btn-delete-pengeluaran" data-id="' . $movement->id . '" data-batch="' . e($movement->batch_number ?? '-') . '">';
                    $btn .= '<i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                    $btn .= '</ul></div>';
                    return $btn;
                })
                ->rawColumns(['bahan_baku', 'action'])
                ->make(true);
        }

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $users = \App\Models\User::orderBy('name')->get();

        $page = 'Gudang Bahan Baku - Pengeluaran';

        return view('pages.admin.warehouse.gudang_bb.pengeluaran', compact('page', 'suppliers', 'users'));
    }

    /**
     * Form create pengeluaran bahan baku.
     */
    public function createPengeluaran()
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        // Ambil stok yang available (status Release dan qty > 0)
        $stocks = Stock::with(['item', 'supplier', 'uom'])
            ->byWarehouseCategory('Gudang Bahan Baku')
            ->where('status_qc', 'Release')
            ->where('qty_available', '>', 0)
            ->orderBy('batch_number')
            ->get();

        // Ambil reserve Pending dari PPIC (booking yang belum dikeluarkan)
        $reserves = StockReserve::with(['stock.item', 'stock.supplier', 'stock.uom', 'requester'])
            ->where('status', 'Pending')
            ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Bahan Baku'))
            ->orderBy('created_at', 'desc')
            ->get();

        $page = 'Gudang Bahan Baku - Buat Pengeluaran';

        return view('pages.admin.warehouse.gudang_bb.create_pengeluaran', compact('stocks', 'reserves', 'page'));
    }

    /**
     * Simpan pengeluaran bahan baku.
     * Mode 1: dari reserve/booking PPIC (reserve_id diisi)
     * Mode 2: langsung dari stok tanpa booking (stock_id diisi)
     */
    public function storePengeluaran(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        $request->validate([
            'mode'             => 'required|in:reserve,direct',
            'reserve_id'       => 'required_if:mode,reserve|nullable|exists:t_stock_reserve,id',
            'stock_id'         => 'required_if:mode,direct|nullable|exists:t_stock,id',
            'qty'              => 'required|numeric|min:0.001',
            'transaction_date' => 'required|date',
            'reference_no'     => 'nullable|string|max:255',
            'notes'            => 'nullable|string',
        ]);

        $userId = Auth::id();
        $transactionDate = $request->transaction_date;

        try {
            if ($request->mode === 'reserve') {
                $reserve = StockReserve::findOrFail($request->reserve_id);
                $ref = $reserve->reference_no ?? '';
                $this->stockService->releaseStock(
                    $reserve,
                    (float) $request->qty,
                    $request->reference_no ?: $ref,
                    $userId,
                    $request->notes,
                    $transactionDate
                );
            } else {
                $stock = Stock::findOrFail($request->stock_id);

                if ($request->qty > $stock->qty_available) {
                    return back()->withInput()->with('error', 'Qty pengeluaran melebihi qty tersedia (' . $stock->qty_available . ').');
                }

                $this->stockService->directRelease(
                    $stock,
                    (float) $request->qty,
                    $request->reference_no,
                    $userId,
                    $request->notes,
                    $transactionDate
                );
            }

            return redirect()->route('warehouse.gudang-bb.pengeluaran')
                ->with('success', 'Pengeluaran bahan baku berhasil diproses.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Form edit pengeluaran bahan baku.
     */
    public function editPengeluaran(StockMovement $movement)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Bahan Baku', 404);

        $movement->load(['stock.item', 'stock.supplier', 'stock.uom', 'creator']);
        $page = 'Gudang Bahan Baku - Edit Pengeluaran';

        return view('pages.admin.warehouse.gudang_bb.edit_pengeluaran', compact('movement', 'page'));
    }

    /**
     * Simpan perubahan pengeluaran bahan baku.
     */
    public function updatePengeluaran(Request $request, StockMovement $movement)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Bahan Baku', 404);

        $request->validate([
            'qty'              => 'required|numeric|min:0.001',
            'transaction_date' => 'required|date',
            'reference_no'     => 'nullable|string|max:255',
            'notes'            => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $movement) {
            $newQty = (float) $request->qty;
            $oldQty = abs($movement->converted_qty);
            $diff   = $newQty - $oldQty;

            $stock = Stock::lockForUpdate()->findOrFail($movement->stock_id);

            if ($stock->expiry_date && Carbon::parse($stock->expiry_date)->isPast()) {
                throw new \Exception('Stok sudah kadaluwarsa, tidak dapat mengubah pengeluaran.');
            }

            if ($diff != 0) {
                if ($diff > 0 && $diff > $stock->qty_available) {
                    throw new \Exception(
                        "Stok tersedia tidak mencukupi. Dibutuhkan tambahan {$diff} {$this->getUomSymbol($stock)}, tersedia {$stock->qty_available}."
                    );
                }

                $stock->qty_available -= $diff;
                $stock->qty_total     -= $diff;
                $stock->last_updated   = now();
                $stock->save();

                $ratio = $this->calcOriginalQtyRatio($movement);
                $originalQty = $ratio !== null ? round($newQty * $ratio, 3) : $newQty;

                $movement->update([
                    'qty_change'    => -$newQty,
                    'original_qty'  => $originalQty,
                    'converted_qty' => $newQty,
                ]);
            }

            $movement->update([
                'transaction_date' => $request->transaction_date,
                'reference_no'     => $request->reference_no,
                'notes'            => $request->notes,
            ]);
        });

        return redirect()->route('warehouse.gudang-bb.pengeluaran')
            ->with('success', 'Data pengeluaran bahan baku berhasil diperbarui.');
    }

    private function getUomSymbol(Stock $stock): string
    {
        return $stock->uom ? uom_lowest_label($stock->uom) : 'pcs';
    }

    private function calcOriginalQtyRatio(StockMovement $movement): ?float
    {
        if (
            $movement->converted_qty > 0 &&
            $movement->original_qty  > 0 &&
            $movement->original_uom_id !== $movement->converted_uom_id
        ) {
            return $movement->original_qty / $movement->converted_qty;
        }
        return null;
    }

    /**
     * Hapus pengeluaran bahan baku (reverse stock + hapus movement).
     */
    public function destroyPengeluaran(StockMovement $movement)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Bahan Baku', 404);

        DB::transaction(function () use ($movement) {
            $stock = Stock::lockForUpdate()->findOrFail($movement->stock_id);
            $qty   = abs($movement->converted_qty);

            $stock->qty_available += $qty;
            $stock->qty_total     += $qty;
            $stock->last_updated   = now();
            $stock->save();

            if ($movement->stock_reserve_id) {
                $reserve = StockReserve::lockForUpdate()->find($movement->stock_reserve_id);
                if ($reserve && $reserve->status === 'Consumed') {
                    $reserve->status = 'Pending';

                    $stock->qty_reserved += $reserve->qty_number;
                    $stock->qty_available -= $reserve->qty_number;
                    $stock->save();

                    $reserve->save();
                }
            }

            $movement->delete();
        });

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Data pengeluaran berhasil dihapus dan stok dikembalikan.'
            ]);
        }

        return redirect()->route('warehouse.gudang-bb.pengeluaran')
            ->with('success', 'Data pengeluaran berhasil dihapus dan stok dikembalikan.');
    }

    /**
     * API: Get pending reserves for a specific stock (for modal keluar).
     */
    public function getReservesByStock(Request $request)
    {
        $stockId = $request->stock_id;
        if (!$stockId) {
            return response()->json([]);
        }

        $reserves = StockReserve::with(['requester', 'stock.item'])
            ->where('stock_id', $stockId)
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($r) => [
                'id'           => $r->id,
                'qty'          => (float) $r->qty_number,
                'reference_no' => $r->reference_no ?? '-',
                'product_name' => $r->referensi_product ?: ($r->reference_no ?? '-'),
                'requester'    => $r->requester ? $r->requester->name : '-',
                'created_at'   => $r->created_at->format('d/m/Y H:i'),
                'keterangan'   => $r->keterangan ?? '',
            ]);

        return response()->json($reserves);
    }

    /**
     * Proses pengeluaran stok.
     * Mode "reserve": keluarkan dari 1 atau lebih booking PPIC (partial didukung).
     * Mode "direct": keluarkan langsung dari stok tanpa booking.
     */
    public function prosesKeluar(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        $request->validate([
            'mode'             => 'required|in:reserve,direct',
            'transaction_date' => 'required|date',
            'reference_no'     => 'nullable|string|max:255',
            'notes'            => 'nullable|string|max:1000',
            'reserves'                => 'required_if:mode,reserve|array|min:1',
            'reserves.*.reserve_id'   => 'required_if:mode,reserve|exists:t_stock_reserve,id',
            'reserves.*.qty'          => 'required_if:mode,reserve|numeric|min:0.001',
            'reserves.*.stock_id'     => 'nullable|exists:t_stock,id',
            'stock_id' => 'required_if:mode,direct|nullable|exists:t_stock,id',
            'qty'      => 'required_if:mode,direct|nullable|numeric|min:0.001',
        ]);

        $userId = Auth::id();
        $notes  = $request->notes;
        $transactionDate = $request->transaction_date;

        try {
            $productName = '';
            $batchNo = '';

            if ($request->mode === 'reserve') {
                \Illuminate\Support\Facades\DB::transaction(function () use ($request, $userId, $notes, $transactionDate) {
                    foreach ($request->reserves as $item) {
                        $reserve = StockReserve::findOrFail($item['reserve_id']);
                        $ref = $reserve->reference_no ?? '';
                        $overrideStockId = isset($item['stock_id']) && $item['stock_id'] ? (int) $item['stock_id'] : null;

                        if ($overrideStockId && $overrideStockId !== (int) $reserve->stock_id) {
                            $oldStockId = (int) $reserve->stock_id;
                            $this->switchReserveStock($reserve, $overrideStockId);
                            $this->syncPenimbanganItemBatch($reserve, $oldStockId, $overrideStockId);
                        }

                        if ($reserve->status === 'Consumed') {
                            $this->stockService->correctRelease(
                                $reserve,
                                (float) $item['qty'],
                                $ref,
                                $userId,
                                $notes,
                                $transactionDate
                            );
                        } else {
                            $this->stockService->releaseStock(
                                $reserve,
                                (float) $item['qty'],
                                $ref,
                                $userId,
                                $notes,
                                $transactionDate
                            );
                        }

                        // Sync to t_ppic_material_check_detail
                        $reserve->load('stock.ingredientTechnical');
                        $ingMasterId = $reserve->stock?->ingredientTechnical?->ingredient_master_id;
                        if ($reserve->ppic_material_check_id && $ingMasterId) {
                            $check = \App\Models\PpicMaterialCheck::with('formula.details')
                                ->find($reserve->ppic_material_check_id);
                            $fd = $check?->formula?->details
                                ?->firstWhere('ingredient_master_id', $ingMasterId);
                            \App\Models\PpicMaterialCheckDetail::updateOrCreate(
                                ['stock_reserve_id' => $reserve->id],
                                [
                                    'check_id'             => $reserve->ppic_material_check_id,
                                    'ingredient_master_id' => $ingMasterId,
                                    'supplier_id'          => $reserve->stock?->ingredientTechnical?->supplier_id,
                                    'formula_detail_id'    => $fd?->id,
                                    'percentage'           => $fd?->percentage ?? 0,
                                    'qty_kebutuhan'        => $reserve->qty_number,
                                    'status_ketersediaan'  => 'CUKUP',
                                    'selisih_kekurangan'   => 0,
                                ]
                            );
                        }
                    }
                });

                $firstReserve = StockReserve::with('stock')->find($request->reserves[0]['reserve_id']);
                if ($firstReserve) {
                    $batchNo = $firstReserve->stock?->batch_number ?? '';
                }
            } else {
                $stock = Stock::findOrFail($request->stock_id);
                $this->stockService->directRelease(
                    $stock,
                    (float) $request->qty,
                    $request->reference_no,
                    $userId,
                    $notes,
                    $transactionDate
                );
            }

            $checkId = null;
            if ($request->mode === 'reserve' && !empty($request->reserves[0]['reserve_id'])) {
                $firstReserveCheck = \App\Models\StockReserve::find($request->reserves[0]['reserve_id']);
                $checkId = $firstReserveCheck?->ppic_material_check_id;
            }

            $prdDiv = \App\Models\Division::where('code_div', 'PRD')->first();
            if ($prdDiv) {
                \App\Models\Notification::create([
                    'title'          => 'Penurunan Stok Bahan Baku',
                    'message'        => Auth::user()->name . ' melakukan penurunan stok bahan baku' . ($batchNo ? ' dari Batch: ' . $batchNo : '') . ' pada ' . $transactionDate . '.',
                    'type'           => 'info',
                    'redirect_url'   => $checkId ? route('ppic.material-check.show', $checkId) : route('warehouse.gudang-bb.booking-releases'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $prdDiv->id,
                ]);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Pengeluaran stok berhasil diproses.']);
            }
            return redirect()->back()->with('success', 'Pengeluaran stok berhasil diproses.');

        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Pindahkan booking ke stok/batch lain: kembalikan reservasi ke stok asal,
     * lalu reservasi ulang pada stok tujuan sebelum release.
     */
    private function switchReserveStock(StockReserve $reserve, int $newStockId): void
    {
        $newStock = Stock::lockForUpdate()->findOrFail($newStockId);
        if ($newStock->id === (int) $reserve->stock_id) return;

        if ($newStock->status_qc !== 'Release') {
            throw new \Exception("Stok batch {$newStock->batch_number} belum berstatus Release.");
        }

        $tech = IngredientsTechnical::where('is_unlimited', true)
            ->where('id', $newStock->item_id)
            ->first();
        if (!$tech && $newStock->qty_available < $reserve->qty_number) {
            throw new \Exception("Stok batch {$newStock->batch_number} tidak mencukupi. Tersedia: {$newStock->qty_available}.");
        }

        $origStock = Stock::lockForUpdate()->find($reserve->stock_id);
        if ($origStock) {
            $origStock->qty_reserved -= $reserve->qty_number;
            $origStock->qty_available += $reserve->qty_number;
            $origStock->save();
        }

        $newStock->qty_reserved += $reserve->qty_number;
        $newStock->qty_available -= $reserve->qty_number;
        $newStock->save();

        $reserve->stock_id = $newStock->id;
        $reserve->save();
    }

    /**
     * Saat batch dipindah pada proses penurunan gudang, data penimbangan
     * (t_penimbangan_item) untuk production item terkait juga ikut diupdate
     * agar qty yang sudah ditimbang tetap terikat ke batch baru.
     */
    private function syncPenimbanganItemBatch(StockReserve $reserve, int $oldStockId, int $newStockId): void
    {
        $checkId = (int) $reserve->ppic_material_check_id;
        if (!$checkId) return;

        $productionItemIds = \App\Models\ProductionItem::where(function ($q) use ($checkId) {
            $q->whereHas('production', function ($pq) use ($checkId) {
                $pq->where('check_id', $checkId);
            })->orWhereHas('production.poItems', function ($pq) use ($checkId) {
                $pq->where('check_id', $checkId);
            });
        })->pluck('id');

        if ($productionItemIds->isEmpty()) return;

        $newStock = \App\Models\Stock::with('ingredientTechnical.ingredientMaster', 'supplier')->find($newStockId);
        if (!$newStock || !$newStock->ingredientTechnical) return;

        \App\Models\PenimbanganItem::whereIn('production_item_id', $productionItemIds)
            ->where('stock_id', $oldStockId)
            ->get()
            ->each(function ($pi) use ($newStock) {
                $pi->update([
                    'stock_id'       => $newStock->id,
                    'nama_bahan'     => $newStock->ingredientTechnical->ingredientMaster?->name ?? $pi->nama_bahan,
                    'supplier_name'  => $newStock->supplier?->supplier_name ?? $pi->supplier_name,
                    'batch_no'       => $newStock->batch_number ?? '-',
                ]);
            });
    }

    /**
     * Keluarkan booking (change from cancel to release).
     */
    public function cancelBooking($id)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);
        try {
            $reserve = StockReserve::findOrFail($id);

            if ($reserve->status !== 'Pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking sudah tidak dalam status Pending'
                ], 400);
            }

            $qty = $reserve->qty_number;
            $this->stockService->releaseStock(
                $reserve,
                (float) $qty,
                $reserve->reference_no ?? '',
                Auth::id(),
                'Pengeluaran penuh booking'
            );

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dikeluarkan (' . number_format($qty, 2) . ')'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengeluarkan booking: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Batalkan (unbooking) sebuah reserve yang masih berstatus Pending.
     * Stok dikembalikan ke gudang (qty_available pulih, qty_reserved berkurang).
     */
    public function cancelBookingReserve(Request $request)
    {
        $request->validate([
            'reserve_id' => 'required|integer|exists:t_stock_reserve,id',
        ]);

        try {
            $reserve = StockReserve::with(['stock.ingredientTechnical.ingredientMaster', 'requester'])
                ->findOrFail($request->reserve_id);

            if ($reserve->status !== 'Pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking sudah tidak berstatus Pending, tidak dapat di-unbooking.'
                ], 400);
            }

            if ($this->reserveIsWeighed($reserve)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Batch ini sudah ditimbang di penimbangan. Batalkan penimbangan atau pindahkan batch terlebih dahulu.'
                ], 400);
            }

            $batchNumber   = $reserve->stock?->batch_number ?? '-';
            $ingredientName = $reserve->stock?->ingredientTechnical?->ingredientMaster?->name ?? '-';
            $qty           = (float) $reserve->qty_number;
            $poNumber      = $reserve->reference_no ?? '-';

            $this->stockService->cancelBooking($reserve, Auth::id());

            $updatedStock = Stock::find($reserve->stock_id);

            $prdDiv = Division::where('code_div', 'PRD')->first();
            if ($prdDiv) {
                Notification::create([
                    'title'          => 'Pembatalan Booking Bahan Baku oleh Warehouse',
                    'message'        => Auth::user()->name . ' membatalkan booking bahan baku <strong>' . e($ingredientName) . '</strong> untuk PO ' . e($poNumber) . ' (Batch: ' . e($batchNumber) . ', Qty: ' . number_format($qty, 2) . '). Stok dikembalikan ke gudang.',
                    'type'           => 'warning',
                    'redirect_url'   => $reserve->ppic_material_check_id
                        ? route('ppic.material-check.show', $reserve->ppic_material_check_id)
                        : route('ppic.material-check.index'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $prdDiv->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dibatalkan. Stok dikembalikan ke gudang.',
                'data'    => [
                    'stock_id'     => $reserve->stock_id,
                    'batch_number' => $updatedStock?->batch_number ?? $batchNumber,
                    'qty_available' => (float) ($updatedStock?->qty_available ?? 0),
                    'qty_reserved'  => (float) ($updatedStock?->qty_reserved ?? 0),
                    'qty_total'     => (float) ($updatedStock?->qty_total ?? 0),
                    'original_qty'  => (float) ($updatedStock?->original_qty ?? 0),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan booking: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cek apakah batch milik reserve ini sudah ditimbang (SudahDitimbang)
     * pada produksi terkait material check.
     */
    private function reserveIsWeighed(StockReserve $reserve): bool
    {
        $checkId = (int) $reserve->ppic_material_check_id;
        if (!$checkId) return false;

        $productionItemIds = ProductionItem::where(function ($q) use ($checkId) {
            $q->whereHas('production', function ($pq) use ($checkId) {
                $pq->where('check_id', $checkId);
            })->orWhereHas('production.poItems', function ($pq) use ($checkId) {
                $pq->where('check_id', $checkId);
            });
        })->pluck('id');

        if ($productionItemIds->isEmpty()) return false;

        return PenimbanganItem::where('status', 'SudahDitimbang')
            ->where('stock_id', $reserve->stock_id)
            ->whereIn('production_item_id', $productionItemIds)
            ->exists();
    }

    /**
     * Batalkan semua penurunan stok (release) untuk suatu production item.
     */
    public function cancelRelease($id)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.release'), 403);

        try {
            $item = ProductionItem::with([
                'production.check.reserves',
                'production.poItems.check.reserves',
            ])->findOrFail($id);

            $prod = $item->production;

            // Collect ALL check IDs from production (merged batches may have multiple checks)
            $allChecks = collect();
            if ($prod?->check) $allChecks->push($prod->check);
            $prod->poItems->each(function ($poi) use ($allChecks) {
                if ($poi->check) $allChecks->push($poi->check);
            });
            $allChecks = $allChecks->unique('id');

            if ($allChecks->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Tidak ditemukan sesi pengecekan.'], 404);
            }

            // Get ALL reserve IDs from ALL checks (merged batches may span multiple checks)
            $allCheckIds = $allChecks->pluck('id')->toArray();
            $detailReserveIds = StockReserve::whereIn('ppic_material_check_id', $allCheckIds)
                ->where('status', '!=', 'Cancelled')
                ->pluck('id')->toArray();

            if (empty($detailReserveIds)) {
                return response()->json(['success' => false, 'message' => 'Tidak ada booking bahan baku.'], 404);
            }

            // Also expand by reference_no to catch any related reserves
            $refNos = StockReserve::whereIn('id', $detailReserveIds)
                ->pluck('reference_no')->filter()->unique()->values()->toArray();

            $allReserveIds = StockReserve::whereIn('reference_no', $refNos)
                ->pluck('id')->toArray();

            // Merge with check-based IDs to ensure completeness
            $allReserveIds = array_unique(array_merge($allReserveIds, $detailReserveIds));

            $movements = StockMovement::whereIn('stock_reserve_id', $allReserveIds)
                ->where('movement_type', 'Keluar')
                ->get();

            if ($movements->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Tidak ada penurunan stok yang dapat dibatalkan.'], 404);
            }

            $userId = Auth::id();

            \Illuminate\Support\Facades\DB::transaction(function () use ($movements, $allReserveIds, $userId) {
                foreach ($movements as $mov) {
                    $stock = Stock::lockForUpdate()->find($mov->stock_id);

                    $qty = (float) $mov->converted_qty;
                    $reserve = StockReserve::find($mov->stock_reserve_id);
                    $reserveQty = $reserve ? (float) $reserve->qty_number : $qty;

                    // Saat releaseStock: avail -= excess (keluar > booking) dan avail += sisa (keluar < booking).
                    // Cancel harus membalik perubahan avail tersebut saja, bukan menambah qty penuh.
                    $excess = max(0, $qty - $reserveQty);
                    $sisa   = max(0, $reserveQty - $qty);

                    if ($stock) {
                        $isUnlimited = $stock->item_type === 'IngredientsTechnical'
                            && \App\Models\IngredientsTechnical::where('id', $stock->item_id)
                                ->where('is_unlimited', true)->exists();
                        if (!$isUnlimited) {
                            $stock->qty_total += $qty;
                        }
                        $stock->qty_available += $excess - $sisa;
                        $stock->qty_reserved += $reserveQty;
                        $stock->last_updated = now();
                        $stock->save();
                    }

                    if ($reserve) {
                        $reserve->status = 'Pending';
                        $reserve->save();
                    }

                    \App\Models\StockMovement::create([
                        'stock_id'         => $mov->stock_id,
                        'movement_type'    => 'Masuk',
                        'qty_change'       => $qty,
                        'converted_qty'    => $qty,
                        'original_qty'     => $mov->original_qty,
                        'original_uom_id'  => $mov->original_uom_id,
                        'converted_uom_id' => $mov->converted_uom_id,
                        'reference_no'     => $mov->reference_no,
                        'stock_reserve_id' => $mov->stock_reserve_id,
                        'notes'            => 'Pembatalan pengeluaran (otomatis oleh sistem)',
                        'created_by'       => $userId,
                        'transaction_date' => now()->toDateString(),
                    ]);

                    $mov->delete();
                }

                // Hapus check detail untuk reserve yang dibatalkan
                \App\Models\PpicMaterialCheckDetail::whereIn('stock_reserve_id', $allReserveIds)->delete();
            });

            $prdDiv = \App\Models\Division::where('code_div', 'PRD')->first();
            if ($prdDiv) {
                $checkId = null;
                $firstReserveCheck = StockReserve::whereIn('id', $allReserveIds)->first();
                if ($firstReserveCheck) {
                    $checkId = $firstReserveCheck->ppic_material_check_id;
                }
                \App\Models\Notification::create([
                    'title'          => 'Pembatalan Penurunan Stok Bahan Baku',
                    'message'        => Auth::user()->name . ' membatalkan penurunan stok bahan baku untuk ' . ($item->production->product?->name ?? '') . ' (Batch: ' . ($item->batch_no ?? '-') . ').',
                    'type'           => 'warning',
                    'redirect_url'   => $checkId ? route('ppic.material-check.show', $checkId) : route('warehouse.gudang-bb.booking-releases'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $prdDiv->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Semua penurunan stok berhasil dibatalkan. Stok dikembalikan.',
                'redirect' => route('warehouse.gudang-bb.booking-releases.detail', $id),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan penurunan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Halaman Cek Kondisi Stok (per item, akumulasi semua batch).
     */
    public function stockCondition(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);

        if ($request->ajax()) {
            $query = \DB::table('t_stock')
                ->select([
                    't_stock.item_id',
                    \DB::raw('COALESCE(SUM(t_stock.qty_available), 0) as total_available'),
                    \DB::raw('COALESCE(SUM(t_stock.qty_reserved), 0) as total_reserved'),
                    \DB::raw('COUNT(DISTINCT t_stock.batch_number) as batch_count'),
                    \DB::raw('COALESCE(it.ingredient_name, \'-\') as item_name'),
                ])
                ->leftJoin('m_ingredients_technical as it', 't_stock.item_id', '=', 'it.id')
                ->where('t_stock.warehouses_category', 'Gudang Bahan Baku')
                ->whereNull('t_stock.deleted_at')
                ->groupBy('t_stock.item_id', 'it.ingredient_name');

            // Filter kondisi stok
            if ($request->filled('condition')) {
                switch ($request->condition) {
                    case 'habis':
                        $query->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) <= 0')
                              ->havingRaw('COALESCE(SUM(t_stock.qty_reserved), 0) <= 0');
                        break;
                    case 'ready':
                        $query->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) > 0');
                        break;
                    case 'reserved':
                        $query->havingRaw('COALESCE(SUM(t_stock.qty_reserved), 0) > 0');
                        break;
                    case 'menipis':
                        $threshold = $request->filled('threshold') ? (float) $request->threshold : 10;
                        $query->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) > 0')
                              ->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) < ?', [$threshold]);
                        break;
                }
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->filterColumn('item_name', function ($q, $keyword) {
                    $q->where('it.ingredient_name', 'like', "%{$keyword}%");
                })
                ->addColumn('total_available_display', function ($row) {
                    return fmt_qty($row->total_available);
                })
                ->addColumn('total_reserved_display', function ($row) {
                    return fmt_qty($row->total_reserved);
                })
                ->addColumn('badge', function ($row) {
                    if ($row->total_available <= 0 && $row->total_reserved <= 0) {
                        return '<span class="label label-danger">Habis</span>';
                    }
                    if ($row->total_reserved > 0 && $row->total_available > 0) {
                        return '<span class="label label-warning">Ada Booking</span>';
                    }
                    if ($row->total_available > 0) {
                        return '<span class="label label-success">Ready</span>';
                    }
                    return '<span class="label label-default">-</span>';
                })
                ->rawColumns(['badge'])
                ->make(true);
        }

        $page = 'Gudang Bahan Baku - Status Item Stok';
        return view('pages.admin.warehouse.gudang_bb.stock_condition', compact('page'));
    }

    /**
     * AJAX: Get batch details for a specific item (for modal).
     */
    public function getItemBatchDetails(Request $request)
    {
        $itemId = $request->item_id;
        if (!$itemId) return response()->json([]);

        $batches = Stock::with(['supplier', 'uom'])
            ->where('warehouses_category', 'Gudang Bahan Baku')
            ->where('item_id', $itemId)
            ->orderBy('expiry_date', 'asc')
            ->orderBy('batch_number', 'asc')
            ->get()
            ->map(function ($s) {
                return [
                    'batch_number' => $s->batch_number,
                    'supplier'     => optional($s->supplier)->supplier_name ?? '-',
                    'date_in'      => $s->date_in ? $s->date_in->format('d/m/Y') : '-',
                    'expiry_date'  => $s->expiry_date ? $s->expiry_date->format('d/m/Y') : '-',
                    'is_expired'   => $s->expiry_date ? $s->expiry_date->isPast() : false,
                    'qty_available' => fmt_qty($s->qty_available) . ' ' . uom_lowest_label($s->uom),
                    'qty_reserved'  => fmt_qty($s->qty_reserved) . ' ' . uom_lowest_label($s->uom),
                    'status_qc'    => $s->status_qc ?? '-',
                ];
            });

        return response()->json($batches);
    }

    public function searchBatches(Request $request)
    {
        $search = $request->input('q', '');
        $page = (int) $request->input('page', 1);
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $query = Stock::with(['item', 'supplier', 'uom'])
            ->byWarehouseCategory('Gudang Bahan Baku')
            ->where('status_qc', 'Release')
            ->orderBy('batch_number');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('item', function ($iq) use ($search) {
                      $iq->where('ingredient_name', 'like', "%{$search}%");
                  });
            });
        }

        $total = $query->count();
        $rows = $query->limit($limit)->offset($offset)->get();

        $results = $rows->map(function ($stock) {
            return [
                'id'   => $stock->id,
                'text' => $stock->batch_number . ' — ' . optional($stock->item)->ingredient_name,
            ];
        });

        return response()->json([
            'results'    => $results,
            'pagination' => ['more' => ($offset + $limit) < $total],
        ]);
    }

    public function printLabelBatch(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);

        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 batch.');
        }

        $stocks = Stock::with(['item', 'supplier', 'uom', 'warehouse'])
            ->whereIn('id', $ids)
            ->get();

        if ($stocks->isEmpty()) {
            return redirect()->back()->with('error', 'Batch tidak ditemukan.');
        }

        $pdf = new RawMaterialLabelFpdf($stocks);
        $pdf->build();
    }

    public function countPendingBooking()
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);

        $items = \App\Models\ProductionItem::with([
            'production.check.reserves',
            'production.poItems.check.reserves',
        ])->where('status', '!=', 'pending')->get();

        $count = $items->filter(function ($pi) {
            $prod = $pi->production;
            $check = $prod?->check ?? $prod?->poItems->first()?->check;
            if (!$check) return false;
            $reserves = $check->reserves->where('status', '!=', 'Cancelled');
            $total = $reserves->count();
            if ($total === 0) return false;
            $consumed = $reserves->where('status', 'Consumed')->count();
            return $consumed === 0;
        })->count();

        return response()->json(['count' => $count]);
    }

    public function bookingReleases(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);

        if ($request->ajax()) {
            $query = ProductionItem::query()
                ->with(['production.check.reserves', 'production.poItems.check.reserves'])
                ->select([
                    't_production_items.*',
                    'p.production_no',
                    'p.created_at as booking_date',
                    'p.check_id',
                    'u.name as creator_name',
                    'pr.name as product_name',
                    'b.brand_name',
                    't_production_items.production_date',
                ])
                ->from('t_production_items')
                ->join('t_production as p', 't_production_items.production_id', '=', 'p.id')
                ->leftJoin('m_products as pr', 'p.product_id', '=', 'pr.id')
                ->leftJoin('m_brand as b', 'pr.brand_id', '=', 'b.id')
                ->leftJoin('users as u', 'p.created_by', '=', 'u.id')
                ->where('t_production_items.status', '!=', 'pending');

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->filled('search') && $request->search['value'] != '') {
                        $search = $request->search['value'];
                        $query->where(function ($q) use ($search) {
                            $q->where('pr.name', 'like', "%{$search}%")
                              ->orWhere('b.brand_name', 'like', "%{$search}%")
                              ->orWhere('u.name', 'like', "%{$search}%")
                              ->orWhere('t_production_items.batch_no', 'like', "%{$search}%");
                        });
                    }
                })
                ->addColumn('product_display', function ($pi) {
                    $brand = $pi->brand_name ?? '';
                    $name  = $pi->product_name ?? '-';
                    return $brand ? $brand . ' ' . $name : $name;
                })
                ->addColumn('booking_date_fmt', function ($pi) {
                    return $pi->booking_date ? \Carbon\Carbon::parse($pi->booking_date)->format('d/m/Y H:i') : '-';
                })
                ->addColumn('production_date_fmt', function ($pi) {
                    if (!$pi->production_date) return '-';
                    $date = \Carbon\Carbon::parse($pi->production_date)->startOfDay();
                    $diff = \Carbon\Carbon::now()->startOfDay()->diffInDays($date, false);
                    if ($diff > 0) {
                        return $diff . ' hari lagi';
                    }
                    return $date->format('d/m/Y');
                })
                ->addColumn('release_status', function ($pi) {
                    // Find check from production or poItems
                    $prod = $pi->production;
                    $check = $prod?->check ?? $prod?->poItems->first()?->check;
                    if (!$check) {
                        return '<span class="label label-default">-</span>';
                    }
                    $reserves = $check->reserves->where('status', '!=', 'Cancelled');
                    $total = $reserves->count();
                    if ($total === 0) {
                        return '<span class="label label-default">Tidak ada bahan</span>';
                    }

                    $consumedCount = $reserves->where('status', 'Consumed')->count();

                    if ($consumedCount === 0) {
                        $badge = 'warning';
                        $label = 'Belum';
                    } elseif ($consumedCount >= $total) {
                        $badge = 'success';
                        $label = 'Selesai';
                    } else {
                        $badge = 'info';
                        $label = 'Sebagian';
                    }

                    return '<div style="white-space:nowrap;">' .
                        '<span class="label label-' . $badge . '">' . $label . '</span> ' .
                        '<small class="text-muted">' . $consumedCount . '/' . $total . '</small>' .
                        '</div>';
                })
                ->addColumn('action', function ($pi) {
                    $detailUrl = route('warehouse.gudang-bb.booking-releases.detail', $pi->id);
                    $printUrl = route('ppic.produksi.print-batch', ['batch' => $pi->batch_no]);
                    return '<div class="btn-group" style="display:flex;gap:3px;">' .
                        '<a href="' . $detailUrl . '" class="btn btn-info btn-xs"><i class="fa fa-list"></i> Detail dan Turunkan Bahan</a>' .
                        '<a href="' . $printUrl . '" target="_blank" class="btn btn-danger btn-xs" title="Print Penimbangan Batch"><i class="fa fa-print"></i></a>' .
                        '</div>';
                })
                ->rawColumns(['release_status', 'action'])
                ->make(true);
        }

        $page = 'Booking Batch Releases & Pengecekan Bahan (Produksi)';
        return view('pages.admin.warehouse.gudang_bb.booking_releases', compact('page'));
    }

    public function bookingReleasesMaterialCheck(Request $request)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);

        if ($request->ajax()) {
            // Subquery: find all check_ids from the same production (merged batch support)
            // Path: check.po_item_id → t_production_po_items.po_item_id → production_id → all check_ids
            // UNION with current check_id as fallback for non-merged checks
            $mergedChecksSql = 'SELECT tppo2.check_id FROM t_purchase_orders_items tpoi1 JOIN t_production_po_items tppo1 ON tppo1.po_item_id = tpoi1.id JOIN t_production tp ON tp.id = tppo1.production_id JOIN t_production_po_items tppo2 ON tppo2.production_id = tp.id WHERE tpoi1.id = t_ppic_material_check.po_item_id AND tppo2.check_id IS NOT NULL UNION SELECT t_ppic_material_check.id';

            $query = \App\Models\PpicMaterialCheck::query()
                ->select([
                    't_ppic_material_check.id',
                    't_ppic_material_check.created_by',
                    'pr.name as product_name',
                    'b.brand_name',
                    'u.name as creator_name',
                    't_ppic_material_check.created_at as booking_date',
                    \DB::raw('COUNT(DISTINCT fd.ingredient_master_id) as total_items'),
                    \DB::raw("(SELECT COUNT(DISTINCT ti.ingredient_master_id) FROM t_stock_reserve sr1 JOIN t_stock s1 ON s1.id = sr1.stock_id JOIN m_ingredients_technical ti ON ti.id = s1.item_id WHERE sr1.ppic_material_check_id IN ({$mergedChecksSql}) AND sr1.status != 'Cancelled') as booked_items"),
                    \DB::raw("(SELECT COUNT(DISTINCT ti2.ingredient_master_id) FROM t_stock_reserve sr2 JOIN t_stock s2 ON s2.id = sr2.stock_id JOIN m_ingredients_technical ti2 ON ti2.id = s2.item_id WHERE sr2.ppic_material_check_id IN ({$mergedChecksSql}) AND sr2.status = 'Consumed' AND NOT EXISTS (SELECT 1 FROM t_stock_reserve sr3 JOIN t_stock s3 ON s3.id = sr3.stock_id JOIN m_ingredients_technical ti3 ON ti3.id = s3.item_id WHERE sr3.ppic_material_check_id IN ({$mergedChecksSql}) AND ti3.ingredient_master_id = ti2.ingredient_master_id AND sr3.status = 'Pending')) as consumed_items"),
                ])
                ->join('t_formula_detail as fd', 'fd.formula_id', '=', 't_ppic_material_check.formula_id')
                ->leftJoin('t_purchase_orders_items as poi', 't_ppic_material_check.po_item_id', '=', 'poi.id')
                ->leftJoin('m_products as pr', 'poi.product_id', '=', 'pr.id')
                ->leftJoin('m_brand as b', 'pr.brand_id', '=', 'b.id')
                ->leftJoin('users as u', 't_ppic_material_check.created_by', '=', 'u.id')
                ->groupBy('t_ppic_material_check.id', 't_ppic_material_check.created_by', 'pr.name', 'b.brand_name', 'u.name', 't_ppic_material_check.created_at');

            return \DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->filled('search') && $request->search['value'] != '') {
                        $search = $request->search['value'];
                        $query->where(function ($q) use ($search) {
                            $q->where('pr.name', 'like', "%{$search}%")
                              ->orWhere('b.brand_name', 'like', "%{$search}%")
                              ->orWhere('u.name', 'like', "%{$search}%");
                        });
                    }
                })
                ->addColumn('product_display', function ($d) {
                    $brand = $d->brand_name ?? '';
                    $name  = $d->product_name ?? '-';
                    return $brand ? $brand . ' ' . $name : $name;
                })
                ->addColumn('booking_date_fmt', function ($d) {
                    return $d->booking_date ? \Carbon\Carbon::parse($d->booking_date)->format('d/m/Y H:i') : '-';
                })
                ->addColumn('release_status', function ($d) {
                    $total = (int) $d->total_items;
                    $booked = (int) $d->booked_items;
                    $consumed = (int) $d->consumed_items;
                    if ($booked === 0) {
                        return '<span class="label label-default">Belum Booking</span>';
                    }
                    if ($consumed === $total) {
                        return '<span class="label label-success">Selesai (' . $consumed . '/' . $total . ')</span>';
                    }
                    return '<span class="label label-warning">Pending (' . $booked . '/' . $total . ')</span>';
                })
                ->addColumn('action', function ($d) {
                    $url = route('warehouse.gudang-bb.booking-releases.material-check-detail', $d->id);
                    return '<a href="' . $url . '" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Detail</a>';
                })
                ->rawColumns(['release_status', 'action'])
                ->make(true);
        }

        abort(404);
    }

    public function bookingReleaseMcDetail($id)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);

        $check = \App\Models\PpicMaterialCheck::with([
            'purchaseOrder',
            'poItem.product.brand',
            'creator',
            'poItem.formula.details.ingredientMaster.technicalIngredients',
            'poItem.formula.details.supplier',
        ])->findOrFail($id);

        // Find production that owns this check (merged batch support)
        $production = \App\Models\Production::where('check_id', $id)
            ->orWhereHas('poItems', fn($q) => $q->where('check_id', $id))
            ->with(['poItems.check', 'poItems.purchaseOrder.customer'])
            ->first();

        // Collect ALL check IDs from merged production (not just current check)
        $allCheckIds = collect([$id]);
        if ($production) {
            if ($production->check_id) $allCheckIds->push($production->check_id);
            $production->poItems->each(fn($pi) => $allCheckIds->push($pi->check_id));
        }
        $allCheckIds = $allCheckIds->filter()->unique()->values()->toArray();

        // Load reserves from ALL merged checks so merged PO batches show correctly
        $reserves = \App\Models\StockReserve::whereIn('ppic_material_check_id', $allCheckIds)
            ->where('status', '!=', 'Cancelled')
            ->with('stock.ingredientTechnical.ingredientMaster')
            ->get();

        $ingMasterIds = $check->poItem?->formula?->details->pluck('ingredient_master_id')->filter()->unique()->values()->toArray();

        $stockAvail = collect();
        $stockTotal = collect();
        if (!empty($ingMasterIds)) {
            $stockAvail = \App\Models\Stock::where('status_qc', 'Release')
                ->where('item_type', 'IngredientsTechnical')
                ->where('qty_available', '>', 0)
                ->whereHas('ingredientTechnical', function ($q) use ($ingMasterIds) {
                    $q->whereIn('ingredient_master_id', $ingMasterIds);
                })
                ->selectRaw('SUM(qty_available) as total, item_id')
                ->groupBy('item_id')
                ->pluck('total', 'item_id');

            $stockTotal = \App\Models\Stock::where('status_qc', 'Release')
                ->where('item_type', 'IngredientsTechnical')
                ->where('qty_available', '>', 0)
                ->whereHas('ingredientTechnical', function ($q) use ($ingMasterIds) {
                    $q->whereIn('ingredient_master_id', $ingMasterIds);
                })
                ->selectRaw('SUM(qty_total) as total, item_id')
                ->groupBy('item_id')
                ->pluck('total', 'item_id');
        }

        $details = $check->poItem?->formula?->details->map(function ($fd) use ($reserves, $stockAvail, $stockTotal, $check) {
            $itemReserves = $reserves->filter(function ($r) use ($fd) {
                return $r->stock && $r->stock->ingredientTechnical
                    && $r->stock->ingredientTechnical->ingredient_master_id == $fd->ingredient_master_id;
            });

            $totalAvail = 0;
            $totalQty = 0;
            $isUnlimited = false;
            $techIds = $fd->ingredientMaster?->technicalIngredients;
            if ($techIds) {
                $isUnlimited = $techIds->where('is_unlimited', true)->isNotEmpty();
                foreach ($techIds as $ti) {
                    $totalAvail += (float) ($stockAvail->get($ti->id) ?? 0);
                    $totalQty   += (float) ($stockTotal->get($ti->id) ?? 0);
                }
            }

            $qtyKebutuhan = round($check->total_produksi * (float) $fd->percentage / 100, 3);
            $hasBooking = $itemReserves->isNotEmpty();
            // Kekurangan hanya relevan untuk bahan YANG BELUM dibooking
            // Jika sudah dibooking, kekurangan = 0 (sudah aman)
            $kekurangan = ($isUnlimited || $hasBooking) ? 0 : max(0, round($qtyKebutuhan - $totalAvail, 3));

            return (object) [
                'id' => $fd->id,
                'ingredientMaster' => $fd->ingredientMaster,
                'supplier' => $fd->supplier,
                'percentage' => $fd->percentage,
                'stockReserve' => $itemReserves->first(),
                'reserves' => $itemReserves,
                'has_booking' => $itemReserves->isNotEmpty(),
                'stok_tersedia' => $totalAvail,
                'stok_total' => $totalQty,
                'is_unlimited' => $isUnlimited,
                'qty_kebutuhan' => $qtyKebutuhan,
                'kekurangan' => $kekurangan,
            ];
        })->filter();

        $page = 'Rencana Penurunan Bahan';

        return view('pages.admin.warehouse.gudang_bb.material_check_booking_detail', compact('check', 'details', 'page', 'production'));
    }

    public function bookingReleaseDetail($id)
    {
        abort_unless(auth()->user()->can('wh-ing.stock.view'), 403);

        $item = ProductionItem::with([
            'production.formula.details.ingredientMaster',
            'production.formula.details.supplier',
            'production.check.reserves.stock.ingredientTechnical.ingredientMaster',
            'production.check.reserves.stock.uom',
            'production.poItems.check.reserves.stock.ingredientTechnical.ingredientMaster',
            'production.poItems.check.reserves.stock.uom',
            'production.product.brand',
            'production.purchaseOrder',
            'production.poItems.purchaseOrder',
            'uom',
        ])->findOrFail($id);

        $prod = $item->production;
        $check = $prod?->check ?? $prod?->poItems->first()?->check;
        if (!$check) {
            abort(404, 'Check tidak ditemukan');
        }

        // Collect ALL check IDs from production (merged batches may have multiple checks)
        $allCheckIds = collect();
        if ($prod?->check_id) $allCheckIds->push($prod->check_id);
        $prod->poItems->each(fn($pi) => $allCheckIds->push($pi->check_id));
        $allCheckIds = $allCheckIds->filter()->unique()->values()->toArray();

        // Load all non-cancelled StockReserves from ALL checks grouped by ingredient_master_id
        $reserves = \App\Models\StockReserve::whereIn('ppic_material_check_id', $allCheckIds)
            ->where('status', '!=', 'Cancelled')
            ->with('stock.ingredientTechnical.ingredientMaster', 'stock.uom', 'stock.originalUom')
            ->orderBy('id')
            ->get();
        $reservesByIng = $reserves->groupBy('stock.ingredientTechnical.ingredient_master_id');

        $formula = $prod?->formula;
        $formulaDetails = $formula ? $formula->details()->with('ingredientMaster', 'supplier')->get() : collect();

        // Unlimited ingredient IDs
        $unlimitedIngIds = \App\Models\IngredientsTechnical::whereIn('ingredient_master_id', $formulaDetails->pluck('ingredient_master_id'))
            ->where('is_unlimited', true)
            ->pluck('ingredient_master_id')
            ->unique()
            ->toArray();
        

        // Auto-create or update StockReserve for unlimited ingredients
        foreach ($formulaDetails as $fd) {
            if (!in_array($fd->ingredient_master_id, $unlimitedIngIds)) continue;

            $totalProduksiGram = (float) ($item->qty ?? 0);
            $uomSymbol = $item?->uom?->symbol ?? 'gr';
            $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
            $totalProduksiGram = $totalProduksiGram / $kgFactor;
            $kebutuhan = ((float)$fd->percentage / 100) * $totalProduksiGram;

            $poNumber  = $item->production?->purchaseOrder?->po_number
                ?? $item->production?->poItems?->first()?->purchaseOrder?->po_number
                ?? '-';
            $prodName  = $item->production?->product?->name ?? '-';
            $brandName = $item->production?->product?->brand?->name ?? '';
            $keterangan = 'Booking massal dari PPIC'
                . ($brandName ? " untuk Brand {$brandName}" : '')
                . ($prodName !== '-' ? " Produk {$prodName}" : '');

            $ingReserves = $reservesByIng->get($fd->ingredient_master_id, collect());

            if ($ingReserves->isNotEmpty()) {
                // Update existing reserves' metadata
                foreach ($ingReserves as $existingReserve) {
                    $s = $existingReserve->stock;
                    $existingReserve->update([
                        'reference_no'          => $poNumber,
                        'original_uom_id'       => $s->original_uom_id ?? $s->uom_id,
                        'converted_uom_id'      => $s->converted_uom_id ?? $s->uom_id,
                        'original_qty'          => $kebutuhan,
                        'converted_qty'         => $kebutuhan,
                        'referensi_product'     => $prodName,
                        'product_id'            => $item->production?->product_id,
                        'keterangan'            => $keterangan,
                    ]);
                }
                continue;
            }

            // Ensure stock exists
            app(\App\Services\StockAutoCreateService::class)->ensureStock($fd->ingredient_master_id, $kebutuhan);

            // Pick a stock with enough qty_available, or create a dedicated one
            $stock = \App\Models\Stock::whereHas('ingredientTechnical', function ($q) use ($fd) {
                    $q->where('ingredient_master_id', $fd->ingredient_master_id);
                })
                ->where('qty_available', '>=', $kebutuhan)
                ->orderBy('qty_available', 'asc')
                ->first();

            if (!$stock) {
                app(\App\Services\StockAutoCreateService::class)->ensureStock($fd->ingredient_master_id, $kebutuhan);
                $stock = \App\Models\Stock::whereHas('ingredientTechnical', function ($q) use ($fd) {
                        $q->where('ingredient_master_id', $fd->ingredient_master_id);
                    })
                    ->where('qty_available', '>=', $kebutuhan)
                    ->orderBy('qty_available', 'asc')
                    ->first();
            }

            if ($stock) {
                $stock->qty_reserved  += $kebutuhan;
                $stock->qty_available -= $kebutuhan;
                $stock->last_updated   = now();
                $stock->save();

                \App\Models\StockReserve::create([
                    'stock_id'              => $stock->id,
                    'qty_number'            => $kebutuhan,
                    'original_uom_id'       => $stock->original_uom_id ?? $stock->uom_id,
                    'converted_uom_id'      => $stock->converted_uom_id ?? $stock->uom_id,
                    'original_qty'          => $kebutuhan,
                    'converted_qty'         => $kebutuhan,
                    'reference_no'          => $poNumber,
                    'referensi_product'     => $prodName,
                    'product_id'            => $item->production?->product_id,
                    'status'                => 'Pending',
                    'ppic_material_check_id'=> $check->id,
                    'requester_id'          => Auth::id(),
                    'keterangan'            => $keterangan,
                    'created_at'            => now(),
                    'updated_at'            => now(),
                ]);
            }
        }

        // Re-fetch reserves after auto-creation (from ALL checks)
        $reserves = \App\Models\StockReserve::whereIn('ppic_material_check_id', $allCheckIds)
            ->where('status', '!=', 'Cancelled')
            ->with('stock.ingredientTechnical.ingredientMaster', 'stock.uom', 'stock.originalUom')
            ->orderBy('id')
            ->get();
        $reservesByIng = $reserves->groupBy('stock.ingredientTechnical.ingredient_master_id');

        // Weighed qty (qty_actual) from penimbangan for this production item, keyed by stock_id
        $weighedByStock = \App\Models\PenimbanganItem::with('operator')
            ->where('production_item_id', $item->id)
            ->whereNotNull('stock_id')
            ->where('qty_actual', '>', 0)
            ->get()
            ->keyBy('stock_id');

        // Determine consumed reserves (sudah diturunkan ke gudang) before building
        // rows, so the released qty can be allocated per formula detail as well.
        $allReserveIds = $reserves->pluck('id')->filter()->unique()->values()->toArray();
        $consumedReserveIds = [];
        $consumedQtyMap = [];
        $consumedByMap = [];
        if (count($allReserveIds)) {
            $consumedReserves = \App\Models\StockReserve::whereIn('id', $allReserveIds)
                ->where('status', 'Consumed')
                ->pluck('id')
                ->map(fn($v) => (int) $v)
                ->values()
                ->toArray();
            $consumedReserveIds = $consumedReserves;

            if (count($consumedReserveIds)) {
                $movements = \App\Models\StockMovement::whereIn('stock_reserve_id', $consumedReserveIds)
                    ->where('movement_type', 'Keluar')
                    ->selectRaw('stock_reserve_id, SUM(converted_qty) as total_qty, MAX(created_by) as created_by')
                    ->groupBy('stock_reserve_id')
                    ->get();
                $creatorNames = \App\Models\User::whereIn('id', $movements->pluck('created_by')->filter()->unique())
                    ->pluck('name', 'id');
                foreach ($movements as $m) {
                    $consumedQtyMap[(int) $m->stock_reserve_id] = (float) $m->total_qty;
                    $consumedByMap[(int) $m->stock_reserve_id] = $creatorNames->get($m->created_by) ?? null;
                }
            }
        }

        // Build detail collection from formula details with computed status_ketersediaan
        $details = $formulaDetails->map(function ($fd) use ($reservesByIng, $unlimitedIngIds) {
            $ingId = $fd->ingredient_master_id;
            $ingReserves = $reservesByIng->get($ingId, collect());
            $fd->status_ketersediaan = in_array($ingId, $unlimitedIngIds) || $ingReserves->isNotEmpty() ? 'CUKUP' : 'KURANG';
            return $fd;
        });

        $totalProduksiGram = (float) ($prod->total_production ?? 0) > 0
            ? (float) $prod->total_production
            : (float) ($item->qty ?? 0);

        // Booking dan qty yang sudah diturunkan dialokasikan berurutan per
        // baris formula, sehingga bahan yang muncul di beberapa baris tidak
        // menampilkan total booking yang sama berulang kali.
        $detailBatchRows = $this->allocateReserveRowsByFormulaDetail(
            $formulaDetails,
            $reservesByIng,
            $totalProduksiGram,
            $weighedByStock,
            $unlimitedIngIds,
            $consumedQtyMap,
            $consumedByMap
        );

        // Flatten allocated batch rows for the summary counters.
        $allBatchItems = collect($detailBatchRows)->flatten(1)->values()->all();

        // Add formula details without any booking as read-only rows
        $ingMasterIds = $formulaDetails->pluck('ingredient_master_id')->filter()->unique()->values()->toArray();
        $stockAvail = collect();
        if (!empty($ingMasterIds)) {
            $stockAvail = \App\Models\Stock::where('status_qc', 'Release')
                ->where('item_type', 'IngredientsTechnical')
                ->where('qty_available', '>', 0)
                ->whereHas('ingredientTechnical', function ($q) use ($ingMasterIds) {
                    $q->whereIn('ingredient_master_id', $ingMasterIds);
                })
                ->selectRaw('SUM(qty_available) as total, item_id')
                ->groupBy('item_id')
                ->pluck('total', 'item_id');
        }
        foreach ($formulaDetails as $fd) {
            if (!isset($detailBatchRows[$fd->id]) || empty($detailBatchRows[$fd->id])) {
                $totalAvail = 0;
                $techIds = $fd->ingredientMaster?->technicalIngredients;
                if ($techIds) {
                    foreach ($techIds as $ti) {
                        $totalAvail += (float) ($stockAvail->get($ti->id) ?? 0);
                    }
                }
                $totalProduksiGram = (float) ($prod->total_production ?? 0) > 0
                    ? (float) $prod->total_production
                    : (float) ($item->qty ?? 0);
                $kebutuhan = round($totalProduksiGram * (float) $fd->percentage / 100, 3);
                $detailBatchRows[$fd->id] = [[
                    'batch_no'            => '-',
                    'qty'                 => 0,
                    'stock_id'            => null,
                    'reserve_id'          => null,
                    'qty_available'       => $totalAvail,
                    'qty_total'           => $totalAvail,
                    'orig_available'      => $totalAvail,
                    'orig_total'          => $totalAvail,
                    'orig_uom_symbol'     => 'gr',
                    'is_unlimited'        => in_array($fd->ingredient_master_id ?? null, $unlimitedIngIds),
                    'no_booking'          => true,
                    'kebutuhan'           => $kebutuhan,
                    'weighed_qty'         => 0,
                    'weighed_by'          => null,
                ]];
            }
        }

        // Available stocks per ingredient (for batch switching on release)
        $availableStocksByIngredient = [];
        foreach ($formulaDetails as $fd) {
            $ingId = $fd->ingredient_master_id;
            if (!$ingId) continue;
            $ingReserves = $reservesByIng->get($ingId, collect());
            $reservedStockIds = $ingReserves->pluck('stock_id')->filter()
                ->map(fn($v) => (int) $v)->values()->toArray();
            $availableStocksByIngredient[$ingId] = Stock::where('item_type', 'IngredientsTechnical')
                ->whereHas('ingredientTechnical', function ($q) use ($ingId) {
                    $q->where('ingredient_master_id', $ingId);
                })
                ->with('uom', 'originalUom')
                ->get()
                ->filter(function ($s) use ($reservedStockIds) {
                    if ((float) $s->qty_available > 0 && $s->status_qc === 'Release') return true;
                    return in_array((int) $s->id, $reservedStockIds);
                })
                ->sortBy('batch_number')
                ->values();
        }

        $page = 'Detail Bahan Baku';
        $canRelease = auth()->user()->can('wh-ing.stock.release');

        // Build default reference from ALL POs (merged batch support)
        $allPoNumbers = $item->production?->poItems
            ?->load('purchaseOrder')
            ->map(fn($p) => $p->purchaseOrder?->po_number)
            ->filter()
            ->unique()
            ->values()
            ->toArray();
        $defaultRef = !empty($allPoNumbers) ? implode(' | ', $allPoNumbers) : ($item->production?->purchaseOrder?->po_number ?? '');

        return view('pages.admin.warehouse.gudang_bb.booking_release_detail', compact(
            'item', 'details', 'detailBatchRows', 'page', 'canRelease', 'allBatchItems', 'defaultRef', 'consumedReserveIds', 'consumedQtyMap', 'consumedByMap', 'availableStocksByIngredient'
        ));
    }

    /**
     * Allocate booked quantities to formula detail rows in formula order.
     *
     * StockReserve rows only reference the ingredient, not the formula detail.
     * Without this allocation the same total booking is shown on every row
     * that uses the ingredient (for example PUROLAN in phase A and phase E).
     * Each formula detail consumes up to its own requirement from the booking
     * pool, and the remaining quantity continues to the next duplicate row.
     *
     * @param  Collection  $formulaDetails
     * @param  Collection  $reservesByIng   Reserves grouped by ingredient_master_id
     * @param  float       $totalProduksiGram
     * @param  Collection  $weighedByStock  PenimbanganItem keyed by stock_id
     * @param  array       $unlimitedIngIds
     * @param  array       $consumedQtyMap  Released qty keyed by stock_reserve_id
     * @param  array       $consumedByMap   Released-by name keyed by stock_reserve_id
     * @return array<int, array<int, array<string, mixed>>> Batch rows keyed by formula detail ID
     */
    private function allocateReserveRowsByFormulaDetail(
        Collection $formulaDetails,
        Collection $reservesByIng,
        float $totalProduksiGram,
        Collection $weighedByStock,
        array $unlimitedIngIds,
        array $consumedQtyMap,
        array $consumedByMap
    ): array {
        $segmentsByIngredient = [];

        foreach ($reservesByIng as $ingredientId => $ingReserves) {
            $segments = [];
            $byBatch = $ingReserves->groupBy(fn($r) => $r->stock?->batch_number ?? '-');

            foreach ($byBatch as $batchNo => $group) {
                if ($batchNo === '-') {
                    continue;
                }

                foreach ($group as $reserve) {
                    $qty = (float) ($reserve->qty_number ?? 0);

                    if ($qty <= 0) {
                        continue;
                    }

                    $segments[] = [
                        'batch_no'           => $batchNo,
                        'stock'              => $reserve->stock,
                        'stock_id'           => $reserve->stock_id,
                        'reserve_id'         => $reserve->id,
                        'qty_remaining'      => $qty,
                        'consumed_remaining' => (float) ($consumedQtyMap[(int) $reserve->id] ?? 0),
                        'consumed_by'        => $consumedByMap[(int) $reserve->id] ?? null,
                    ];
                }
            }

            $segmentsByIngredient[(int) $ingredientId] = $segments;
        }

        $detailRows = [];
        $cursorByIngredient = [];

        foreach ($formulaDetails as $fd) {
            $ingredientId = (int) $fd->ingredient_master_id;
            $needed = round($totalProduksiGram * (float) $fd->percentage / 100, 3);
            $segments = $segmentsByIngredient[$ingredientId] ?? [];

            if (!isset($cursorByIngredient[$ingredientId])) {
                $cursorByIngredient[$ingredientId] = 0;
            }

            $rows = [];
            $remaining = $needed;

            while ($remaining > 0.0001 && isset($segments[$cursorByIngredient[$ingredientId]])) {
                $index = $cursorByIngredient[$ingredientId];
                $segment = $segments[$index];

                $take = round(min($remaining, $segment['qty_remaining']), 3);

                if ($take <= 0) {
                    $cursorByIngredient[$ingredientId]++;
                    continue;
                }

                $consumedTake = round(min($take, $segment['consumed_remaining']), 3);
                $batchNo = $segment['batch_no'];
                $stock = $segment['stock'];

                if (!isset($rows[$batchNo])) {
                    $origSymbol = $stock?->originalUom?->symbol ?? 'gr';
                    $origTotal  = (float) ($stock?->original_qty ?? 0);
                    $convTotal  = (float) ($stock?->converted_qty ?? 1);
                    $origAvail  = $convTotal > 0
                        ? round(($origTotal / $convTotal) * (float) ($stock?->qty_available ?? 0), 3)
                        : 0;
                    $weighed = $weighedByStock->get($segment['stock_id']);
                    $weighedQty = (float) ($weighed?->qty_actual ?? 0);

                    $rows[$batchNo] = [
                        'batch_no'        => $batchNo,
                        'qty'             => 0.0,
                        'stock_id'        => $segment['stock_id'],
                        'reserve_id'      => null,
                        'reserve_ids'     => [],
                        'qty_available'   => (float) ($stock?->qty_available ?? 0),
                        'qty_total'       => (float) ($stock?->qty_total ?? 0),
                        'orig_available'  => $origAvail,
                        'orig_total'      => $origTotal,
                        'orig_uom_symbol' => $origSymbol,
                        'is_unlimited'    => in_array($ingredientId, $unlimitedIngIds),
                        'weighed_qty'     => $weighedQty,
                        'weighed_by'      => $weighedQty > 0
                            ? ($weighed?->operator?->name ?? null)
                            : null,
                    ];
                }

                $rows[$batchNo]['qty'] = round($rows[$batchNo]['qty'] + $take, 3);
                $rows[$batchNo]['reserve_ids'][] = (int) $segment['reserve_id'];

                if ($consumedTake > 0) {
                    $rows[$batchNo]['_consumed_qty'] = round(
                        ($rows[$batchNo]['_consumed_qty'] ?? 0) + $consumedTake,
                        3
                    );
                    $rows[$batchNo]['_consumed_by'] = $rows[$batchNo]['_consumed_by']
                        ?? $segment['consumed_by'];
                }

                $segments[$index]['qty_remaining'] = round($segment['qty_remaining'] - $take, 3);
                $segments[$index]['consumed_remaining'] = round($segment['consumed_remaining'] - $consumedTake, 3);
                $remaining = round($remaining - $take, 3);

                if ($segments[$index]['qty_remaining'] <= 0.0001) {
                    $cursorByIngredient[$ingredientId]++;
                }
            }

            $segmentsByIngredient[$ingredientId] = $segments;

            foreach ($rows as &$row) {
                $row['reserve_ids'] = array_values(array_unique($row['reserve_ids']));

                if (count($row['reserve_ids']) === 1) {
                    $row['reserve_id'] = $row['reserve_ids'][0];
                }

                if (($row['_consumed_qty'] ?? 0) <= 0) {
                    unset($row['_consumed_qty'], $row['_consumed_by']);
                }
            }
            unset($row);

            $detailRows[$fd->id] = array_values($rows);
        }

        return $detailRows;
    }
}
