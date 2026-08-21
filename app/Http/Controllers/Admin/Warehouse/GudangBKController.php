<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Helpers\BatchCodeGenerator;
use App\Http\Controllers\Controller;
use App\Fpdf\BookingReleaseFpdf;
use App\Fpdf\PackagingLabelFpdf;
use App\Models\PackagingType;
use App\Models\ProcurementOrder;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReserve;
use App\Models\Supplier;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class GudangBKController extends Controller
{
    /**
     * Sub-kategori item untuk Gudang Bahan Pengemas.
     */
    public const ITEM_CATEGORIES = [
        'Case Botol',
        'Tube',
        'Botol',
        'Pot',
        'Pouch',
        'Sachet',
        'Jerigen',
        'Dus',
        'Stiker',
        'Sheet Mask',
        'Plastik Shrink',
        'Spons',
    ];

    public function __construct(private StockService $stockService) {}

    /**
     * Detail PO untuk Warehouse (view only untuk keperluan gudang).
     */
    public function showPembelian($id)
    {
        abort_unless(auth()->user()->can('wh-bk.purchase.view'), 403);
        $po = ProcurementOrder::with([
            'supplier',
            'items.uom',
            'createdBy'
        ])->findOrFail($id);

        // Load relationships berdasarkan item_type
        $po->items->each(function ($item) {
            if ($item->item_type === 'PACKAGING' && $item->item_id) {
                $item->load('packagingType');
            }
        });

        // Urutkan: PACKAGING dulu
        $typeOrder = ['PACKAGING' => 0, 'INGREDIENT' => 1, 'OTHER' => 2];
        $po->setRelation('items', $po->items->sortBy(fn($i) => $typeOrder[$i->item_type] ?? 9)->values());

        // Cek apakah masih ada item PACKAGING yang belum lunas
        $hasPackagingPending = $po->items
            ->where('item_type', 'PACKAGING')
            ->filter(fn($i) => $i->qty_received < $i->quantity)
            ->isNotEmpty();

        // Load stok yang sudah masuk dari PO ini
        $stocks = Stock::where('po_reference', $po->po_number)
            ->with(['item', 'uom', 'warehouse', 'coa', 'originalUom', 'convertedUom'])
            ->orderBy('created_at', 'desc')
            ->get();

        $page = 'Detail Pesanan Pembelian - Gudang Pengemas';
        return view('pages.admin.warehouse.gudang_bk.show_pembelian', compact('po', 'page', 'hasPackagingPending', 'stocks'));
    }

    /**
     * Detail item PO untuk Warehouse (per item, bukan per PO).
     */
    public function showPembelianItem($itemId)
    {
        abort_unless(auth()->user()->can('wh-bk.purchase.view'), 403);
        $item = \App\Models\ProcurementOrderItem::with([
            'procurementOrder.supplier',
            'uom',
            'packagingType.product.brand',
            'packagingType.uom',
            'packagingType.supplier'
        ])->findOrFail($itemId);

        $po = $item->procurementOrder;

        // Cek apakah item masih ada sisa yang belum diterima
        $sisa = max(0, $item->quantity - $item->qty_received);
        $canReceive = $sisa > 0 && in_array($po->status, ['Sent', 'InDelivery', 'Partial', 'Return']);

        // Load stok yang sudah masuk untuk item ini
        $stocks = Stock::where('po_reference', $po->po_number)
            ->where('item_id', $item->item_id)
            ->where('item_type', 'PackagingType')
            ->with(['item', 'uom', 'warehouse', 'coa', 'originalUom', 'convertedUom'])
            ->orderBy('created_at', 'desc')
            ->get();

        $itemName = $item->packagingType ? \App\Models\PackagingType::formatDisplayName($item->packagingType) : $item->item_name;
        $page = 'Detail Item Pembelian - ' . $itemName;
        return view('pages.admin.warehouse.gudang_bk.show_pembelian_item', compact('item', 'po', 'page', 'canReceive', 'stocks', 'sisa'));
    }

    /**
     * Tampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Pengemas.
     */
    public function pembelian(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.purchase.view'), 403);
        if ($request->ajax()) {
            // Jika view_mode = items, tampilkan per item
            if ($request->view_mode === 'items') {
                $query = \App\Models\ProcurementOrderItem::with(['procurementOrder.supplier', 'uom', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier'])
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
                    ->where('item_type', 'PACKAGING')
                    ->orderByDesc('id');

                // Filter status
                if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                    if ($request->status_filter === 'Received') {
                        $query->whereColumn('qty_received', '>=', 'quantity');
                    } elseif ($request->status_filter === 'Partial') {
                        $query->whereColumn('qty_received', '<', 'quantity')
                              ->where('qty_received', '>', 0);
                    } elseif ($request->status_filter === 'Sent') {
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
                                  ->orWhereHas('packagingType', function($pq) use ($searchValue) {
                                      $pq->where('package_name', 'like', "%{$searchValue}%")
                                         ->orWhereHas('product', fn($pq2) => $pq2->where('name', 'like', "%{$searchValue}%"))
                                         ->orWhereHas('supplier', fn($pq2) => $pq2->where('supplier_name', 'like', "%{$searchValue}%"));
                                  })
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
                        return $item->packagingType ? \App\Models\PackagingType::formatDisplayName($item->packagingType) : $item->item_name;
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
                        
                        $btn = '';
                        if ($sisa > 0 && in_array($po->status, ['Sent', 'InDelivery', 'Partial', 'Return'])) {
                            if (auth()->user()->can('wh-bk.purchase.receive')) {
                                $label = '<i class="fa fa-inbox"></i> Terima';
                                $btnClass = $po->status === 'Return' ? 'btn-warning' : 'btn-primary';
                                $btn .= '<a href="' . route('warehouse.penerimaan-po.create', ['po_id' => $po->id, 'item_id' => $item->id]) . '" class="btn btn-xs ' . $btnClass . '">';
                                $btn .= $label . '</a> ';
                            }
                        }
                        
                        if (auth()->user()->can('wh-bk.purchase.view')) {
                            $btn .= '<a href="' . route('warehouse.gudang-bk.show-pembelian', $item->id) . '" class="btn btn-xs btn-info" title="Lihat Detail Item">';
                            $btn .= '<i class="fa fa-eye"></i></a>';
                        }
                        
                        return $btn;
                    })
                    ->rawColumns(['qty_po', 'qty_received', 'qty_sisa', 'action'])
                    ->make(true);
            }
        }

        // Status counts - hitung per item PACKAGING
        $baseQuery = fn() => \App\Models\ProcurementOrderItem::whereHas('procurementOrder', fn($q) => 
            $q->whereIn('status', ['Sent', 'InDelivery', 'Partial', 'Received', 'Return']))
            ->where('item_type', 'PACKAGING');

        $counts = [
            'all'       => $baseQuery()->count(),
            'Sent'      => $baseQuery()->where('qty_received', 0)->count(),
            'Partial'   => $baseQuery()->whereColumn('qty_received', '<', 'quantity')
                            ->where('qty_received', '>', 0)->count(),
            'Received'  => $baseQuery()->whereColumn('qty_received', '>=', 'quantity')->count(),
            'Return'    => $baseQuery()->whereHas('procurementOrder', fn($q) => $q->where('status', 'Return'))->count(),
        ];

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Pengemas - Pembelian';
        return view('pages.admin.warehouse.gudang_bk.pembelian', compact('page', 'counts', 'suppliers'));
    }

    /**
     * Daftar stok Gudang Bahan Pengemas dengan filter.
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.view'), 403);
        if ($request->ajax()) {
            $query = Stock::with(['packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier', 'supplier', 'uom', 'warehouse'])
                ->byWarehouseCategory('Gudang Bahan Pengemas')
                ->leftJoin('m_packaging_type', 't_stock.item_id', '=', 'm_packaging_type.id')
                ->select('t_stock.*', 'm_packaging_type.package_name')
                ->orderByRaw("CASE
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
                    $query->orderBy('m_packaging_type.package_name', 'asc');
                    break;
                case 'name_desc':
                    $query->orderBy('m_packaging_type.package_name', 'desc');
                    break;
                default:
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

            // Default: sembunyikan stok habis (qty_available <= 0 & qty_reserved <= 0)
            // Kecuali user secara eksplisit minta lihat stok habis
            $showHabis = $request->input('show_habis', '0') === '1';
            if (!$showHabis && !$request->filled('stock_condition')) {
                $query->where(function ($q) {
                    $q->where('qty_available', '>', 0)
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
                }
            }


            return DataTables::of($query)
                ->addIndexColumn()
                ->filterColumn('packagingType.package_name', function ($query, $keyword) {
                    $query->whereHas('packagingType', function ($iq) use ($keyword) {
                        $iq->where(function ($q) use ($keyword) {
                            $q->where('package_name', 'like', "%{$keyword}%")
                              ->orWhere('netto', 'like', "%{$keyword}%")
                              ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$keyword}%"))
                              ->orWhereHas('product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$keyword}%"))
                              ->orWhereHas('supplier', fn($sq) => $sq->where('supplier_name', 'like', "%{$keyword}%"))
                              ->orWhereHas('uom', fn($uq) => $uq->where('symbol', 'like', "%{$keyword}%")->orWhere('name', 'like', "%{$keyword}%"));
                        });
                    });
                })
                ->addColumn('batch_number_display', function($stock) {
                    $isExpired = $stock->expiry_date && $stock->expiry_date->isPast();
                    $html = $stock->batch_number;
                    if ($isExpired) {
                        $html .= ' <span class="label label-danger">KADALUWARSA</span>';
                    }
                    return $html;
                })
->addColumn('item_name', fn($stock) => $stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-')
                ->addColumn('supplier_name', fn($stock) => optional($stock->supplier)->supplier_name ?? '-')
                ->addColumn('source_display', function($stock) {
                    if ($stock->po_reference) {
                        return '<span style="color: #3c8dbc; font-style: italic;">' . $stock->po_reference . '</span>';
                    }
                    return '<span style="color: #00a65a; font-style: italic;">Manual</span>';
                })
->addColumn('date_expiry_display', function($stock) {
                    $dateIn = $stock->date_in ? $stock->date_in->format('d/m/Y') : '-';
                    if (!$stock->expiry_date) {
                        return $dateIn . '<br><small class="text-muted">Exp: -</small>';
                    }

                    $daysLeft = now()->startOfDay()->diffInDays($stock->expiry_date, false);
                    $isExpired = $daysLeft < 0;

                    $html = $dateIn . '<br><small>Exp: ' . $stock->expiry_date->format('d/m/Y') . '</small>';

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
                    return fmt_qty($stock->qty_total);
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
                    $isExpired   = $stock->expiry_date && $stock->expiry_date->isPast();
                    $hasReserved = $stock->qty_reserved > 0;
                    $hasAvail    = $stock->qty_available > 0;

                    $btn = '';
                    
                    if (auth()->user()->can('wh-bk.stock.view')) {
                        $btn .= '<a href="' . route('warehouse.gudang-bk.show', $stock) . '" class="btn btn-xs btn-info">';
                        $btn .= '<i class="fa fa-eye"></i></a> ';
                    }

                    if (auth()->user()->can('wh-bk.stock.edit')) {
                        $btn .= '<a href="' . route('warehouse.gudang-bk.edit', $stock) . '" class="btn btn-xs btn-warning">';
                        $btn .= '<i class="fa fa-pencil"></i></a> ';
                    }

                    if (auth()->user()->can('wh-bk.stock.release')) {
                        if ($stock->status_qc === 'Release' && !$isExpired && ($hasAvail || $hasReserved)) {
                            $btn .= '<button type="button" class="btn btn-xs btn-danger btn-keluar" ';
                            $btn .= 'data-stock-id="' . $stock->id . '" ';
                            $btn .= 'data-batch="' . $stock->batch_number . '" ';
                            $btn .= 'data-item="' . ($stock->packagingType ? \App\Models\PackagingType::formatDisplayName($stock->packagingType) : '-') . '" ';
                            $btn .= 'data-qty="' . fmt_qty($stock->qty_available) . '" ';
                            $btn .= 'data-qty-reserved="' . fmt_qty($stock->qty_reserved) . '" ';
                            $btn .= 'data-uom="' . uom_lowest_label($stock->uom) . '" ';
                            $btn .= 'data-toggle="modal" data-target="#modalKeluar">';
                            $btn .= '<i class="fa fa-sign-out"></i></button>';
                        }
                    }

                    return $btn;
                })
                ->rawColumns(['batch_number_display', 'source_display', 'date_expiry_display', 'qty_available_display', 'status_qc_display', 'action'])
                ->make(true);
        }

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $page = 'Gudang Bahan Pengemas - Stok';

        $batches = Stock::with('packagingType')
            ->byWarehouseCategory('Gudang Bahan Pengemas')
            ->where('status_qc', 'Release')
            ->orderBy('batch_number')
            ->get(['id', 'batch_number', 'item_id', 'item_type', 'supplier_id'])
            ->map(fn($s) => [
                'id'          => $s->id,
                'text'        => $s->batch_number . ' — ' . optional($s->packagingType)->package_name,
                'supplier_id' => $s->supplier_id,
            ]);

        return view('pages.admin.warehouse.gudang_bk.index', compact('suppliers', 'page', 'batches'));
    }

    /**
     * Form penerimaan baru.
     */
    public function create()
    {
        abort_unless(auth()->user()->can('wh-bk.stock.create'), 403);
        $uoms = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $itemCategories = self::ITEM_CATEGORIES;
        $page = 'Gudang Bahan Pengemas - Penerimaan';

        return view('pages.admin.warehouse.gudang_bk.create', compact('uoms', 'warehouses', 'itemCategories', 'page'));
    }

    /**
     * Preview batch numbers (AJAX).
     */
    public function previewBatch(Request $request)
    {
        $prefix      = 'BK';
        $jumlahKemasan = (int) $request->input('jumlah_kemasan', 1);
        $dateIn      = $request->filled('date_in') ? Carbon::parse($request->date_in) : now();

        $generator = app(BatchCodeGenerator::class);
        $batchNumbers = $generator->generate($prefix, $jumlahKemasan, $dateIn);

        return response()->json(['batch_numbers' => $batchNumbers]);
    }

    /**
     * Simpan penerimaan baru ke Gudang Bahan Pengemas.
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.create'), 403);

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
            'item_id'        => 'required|exists:m_packaging_type,id',
            'supplier_id'    => 'required|exists:m_supplier,id',
            'warehouse_id'   => 'required|exists:m_warehouse,id',
            'uom_id'         => 'required|exists:m_uom,id',
            'date_in'        => 'required|date',
            'expiry_date'    => 'nullable|date|after_or_equal:date_in',
            'qty_input'      => 'required|numeric|min:0.001',
            'jumlah_kemasan' => 'required|integer|min:1',
            'item_category'  => 'nullable|string',
            'status_qc'      => 'nullable|in:Check QC,Release',
            'coa_file'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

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

        // ---- Validasi distribusi integer: Σ Qty kemasan harus = Total Qty, dan bulat (>= 0) ----
        $isCountUom = !in_array(strtolower(trim($uomSymbol)), ['kg', 'l'], true);
        if ($batchQtyList) {
            $batchSum = array_sum($batchQtyList);
            $qtyTotal = (float) $request->qty_input;
            if (abs($batchSum - $qtyTotal) > 0.0001) {
                throw ValidationException::withMessages([
                    'batch_qty_list' => "Total Qty kemasan ({$batchSum}) tidak sama dengan Total Qty ({$qtyTotal}). Nilai tidak disimpan.",
                ]);
            }
            foreach ($batchQtyList as $qtyVal) {
                $qtyNum = (float) $qtyVal;
                if ($qtyNum < 0 || ($isCountUom && abs($qtyNum - round($qtyNum)) > 0.0001)) {
                    throw ValidationException::withMessages([
                        'batch_qty_list' => 'Qty per kemasan harus bilangan bulat (integer) dan ≥ 0 untuk satuan pcs/unit.',
                    ]);
                }
            }
        }

        try {
            $data = [
                'prefix'              => 'BK',
                'item_type'           => 'PackagingType',
                'item_id'             => $request->item_id,
                'supplier_id'         => $request->supplier_id,
                'warehouse_id'        => $request->warehouse_id,
                'warehouses_category' => 'Gudang Bahan Pengemas',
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
                $data['qty_list'] = $this->distributeQty(
                    (float) $request->qty_input,
                    (int) $request->jumlah_kemasan,
                    $isCountUom
                );
            }

            $stocks = $this->stockService->receiveStock($data, $userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success'  => true,
                    'message'  => 'Penerimaan barang berhasil disimpan. ' . count($stocks) . ' batch dibuat.',
                    'redirect' => route('warehouse.gudang-bk.index'),
                ]);
            }

            return redirect()->route('warehouse.gudang-bk.index')
                ->with('success', 'Penerimaan barang berhasil disimpan. ' . count($stocks) . ' batch dibuat.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
            }

            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Bagi total qty ke sejumlah kemasan tanpa pecahan (bilangan bulat).
     * Sisa bagi (remainder) didistribusikan +1 ke kemasan awal.
     * Untuk satuan bobot/volume (kg/L) pecahan tetap diizinkan.
     *
     * @param  float  $total          Total Qty (sumber kebenaran)
     * @param  int    $count          Jumlah kemasan (≥ 1)
     * @param  bool   $forceInteger   Wajib bilangan bulat (pcs/unit)
     * @return array
     */
    private function distributeQty(float $total, int $count, bool $forceInteger = true): array
    {
        $count = max($count, 1);

        if (!$forceInteger) {
            $per = $total / $count;
            return array_fill(0, $count, round($per, 3));
        }

        $base    = (int) floor($total / $count);
        $rem     = $total - ($base * $count);
        $remInt  = (int) floor($rem);
        $out     = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = $i < $remInt ? $base + 1 : $base;
        }

        // Bagian pecahan tak terbagi (jika total bukan bilangan bulat) dilimpahkan ke kemasan pertama
        $leftover = $rem - $remInt;
        if ($leftover > 0) {
            $out[0] += $leftover;
        }

        return $out;
    }

    /**
     * Form edit stok — semua field yang relevan.
     */
    public function edit(Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.edit'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);
        
        $suppliers  = Supplier::orderBy('supplier_name')->get();
        $stock->loadMissing('packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier');
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $itemCategories = self::ITEM_CATEGORIES;
        $page = 'Gudang Bahan Pengemas - Edit Stok';

        $batchPrefix = preg_replace('/[A-Z]+$/', '', $stock->batch_number);
        $siblingStocks = Stock::where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where('item_id', $stock->item_id)
            ->where('supplier_id', $stock->supplier_id)
            ->where('batch_number', 'like', $batchPrefix . '%')
            ->orderBy('batch_number')
            ->get();
        
        return view('pages.admin.warehouse.gudang_bk.edit', compact('stock', 'suppliers', 'uoms', 'warehouses', 'itemCategories', 'page', 'siblingStocks'));
    }

    /**
     * Simpan perubahan stok dengan conversion tracking.
     */
    public function update(Request $request, Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.edit'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);

        $request->validate([
            'item_id'       => 'required|exists:m_packaging_type,id',
            'supplier_id'   => 'required|exists:m_supplier,id',
            'warehouse_id'  => 'required|exists:m_warehouse,id',
            'batch_number'  => 'required|string|max:50',
            'date_in'       => 'required|date',
            'expiry_date'   => 'nullable|date',
            'item_category' => 'nullable|string',
            'qty_total'     => 'required|numeric|min:0',
            'qty_available' => 'nullable|numeric|min:0',
            'qty_reserved'  => 'nullable|numeric|min:0',
            'po_reference'  => 'nullable|string|max:100',
            'note'          => 'nullable|string',
            'coa_file'      => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $stock->update([
            'batch_number'  => $request->batch_number,
            'item_id'       => $request->item_id,
            'supplier_id'   => $request->supplier_id,
            'uom_id'        => $request->uom_id,
            'warehouse_id'  => $request->warehouse_id,
            'date_in'       => $request->date_in,
            'expiry_date'   => $request->expiry_date ?: null,
            'item_category' => $request->item_category ?? $stock->item_category,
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
                $stock->coa->update(['file_path' => $coaPath]);
            } else {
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

        return redirect()->route('warehouse.gudang-bk.index')
            ->with('success', 'Data stok berhasil diperbarui.');
    }

    /**
     * Hapus stok (soft delete) - data tidak benar-benar terhapus.
     */
    public function destroy(Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.delete'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);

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

        return redirect()->route('warehouse.gudang-bk.index')
            ->with('success', "Stok batch {$batchNumber} berhasil dihapus.");
    }

    /**
     * Detail stok + riwayat StockMovement + booking aktif.
     */
    public function show(Stock $stock)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.view'), 403);
        abort_if($stock->warehouses_category !== 'Gudang Bahan Pengemas', 404);

        $stock->load(['packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier', 'supplier', 'uom', 'warehouse', 'coa', 'originalUom', 'convertedUom']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $page = 'Gudang Bahan Pengemas - Detail Stok';

        return view('pages.admin.warehouse.gudang_bk.show', compact('stock', 'movements', 'activeReserves', 'page'));
    }

    /**
     * Riwayat pengeluaran Gudang BK dari StockMovement.
     */
    public function pengeluaran(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.release'), 403);
        if ($request->ajax()) {
            $query = \App\Models\StockMovement::with(['stock.packagingType.product.brand', 'stock.packagingType.uom', 'stock.packagingType.supplier', 'stock.supplier', 'stock.uom', 'creator'])
                ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Bahan Pengemas'))
                ->where('movement_type', 'Keluar')
                ->orderBy('transaction_date', 'desc')
                ->orderBy('created_at', 'desc');

            if ($request->filled('supplier_id')) {
                $query->whereHas('stock', function ($q) use ($request) {
                    $q->where('supplier_id', $request->supplier_id);
                });
            }

            if ($request->filled('creator_id')) {
                $query->where('created_by', $request->creator_id);
            }

            if ($request->filled('date_from')) {
                $query->whereDate('transaction_date', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->whereDate('transaction_date', '<=', $request->date_to);
            }

            if ($request->filled('search') && $request->search['value'] != '') {
                $search = $request->search['value'];
                $query->where(function ($q) use ($search) {
                    $q->where('batch_number', 'like', "%{$search}%")
                      ->orWhere('reference_no', 'like', "%{$search}%")
                      ->orWhereHas('stock.packagingType', function ($iq) use ($search) {
                          $iq->where('package_name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('creator', function ($cq) use ($search) {
                          $cq->where('name', 'like', "%{$search}%");
                      });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('batch_number_display',     fn($m) => $m->batch_number ?? '-')
                ->addColumn('item_name',                fn($m) => $m->stock->packagingType ? \App\Models\PackagingType::formatDisplayName($m->stock->packagingType) : '-')
                ->addColumn('supplier_name',            fn($m) => optional($m->stock->supplier)->supplier_name ?? '-')
                ->addColumn('qty_out_display',          fn($m) => fmt_qty(abs($m->converted_qty)))
                ->addColumn('reference_no_display',     fn($m) => $m->reference_no ?? '-')
                ->addColumn('transaction_date_display', fn($m) => $m->transaction_date ? $m->transaction_date->format('d/m/Y') : '-')
                ->addColumn('created_at_display',       fn($m) => $m->created_at ? $m->created_at->format('d/m/Y H:i') : '-')
                ->addColumn('creator_name',             fn($m) => optional($m->creator)->name ?? '-')
            ->addColumn('notes_display',            fn($m) => $m->notes ?? '-')
            ->addColumn('action', function($m) {
                $editUrl = route('warehouse.gudang-bk.pengeluaran.edit', $m);
                $btn = '<div class="btn-group">';
                $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                $btn .= '<i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                $btn .= '<li><a href="' . $editUrl . '"><i class="fa fa-edit text-warning"></i> Edit</a></li>';
                $btn .= '<li role="separator" class="divider"></li>';
                $btn .= '<li><a href="#" class="text-danger btn-delete-pengeluaran" data-id="' . $m->id . '" data-batch="' . e($m->batch_number ?? '-') . '">';
                $btn .= '<i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                $btn .= '</ul></div>';
                return $btn;
            })
            ->rawColumns(['item_name', 'action'])
                ->make(true);
        }

        $suppliers = Supplier::orderBy('supplier_name')->get();
        $users     = \App\Models\User::orderBy('name')->get();
        $page      = 'Gudang Bahan Pengemas - Pengeluaran';

        return view('pages.admin.warehouse.gudang_bk.pengeluaran', compact('page', 'suppliers', 'users'));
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

        $reserves = StockReserve::with('requester')
            ->where('stock_id', $stockId)
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($r) => [
                'id'                => $r->id,
                'qty'               => (float) $r->qty_number,
                'reference_no'      => $r->reference_no ?? '-',
                'referensi_product' => $r->referensi_product ?? '',
                'product_name'      => $r->referensi_product ?: ($r->reference_no ?? '-'),
                'requester'         => $r->requester ? $r->requester->name : '-',
                'created_at'        => $r->created_at->format('d/m/Y H:i'),
                'keterangan'        => $r->keterangan ?? '',
            ]);

        return response()->json($reserves);
    }

    /**
     * Proses pengeluaran stok kemasan.
     * Mode "reserve": dari booking PPIC (multi, partial didukung).
     * Mode "direct": langsung dari stok tanpa booking.
     */
    public function prosesKeluar(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.release'), 403);
        $request->validate([
            'mode'         => 'required|in:reserve,direct',
            'reference_no' => 'nullable|string|max:255',
            'notes'        => 'nullable|string|max:1000',
            'reserves'                => 'required_if:mode,reserve|array|min:1',
            'reserves.*.reserve_id'   => 'required_if:mode,reserve|exists:t_stock_reserve,id',
            'reserves.*.qty'          => 'required_if:mode,reserve|numeric|min:0.001',
            'stock_id' => 'required_if:mode,direct|nullable|exists:t_stock,id',
            'qty'      => 'required_if:mode,direct|nullable|numeric|min:0.001',
        ]);

        $userId = Auth::id();
        $notes  = $request->notes;

        try {
            $checkId = null;
            $batchNo = '';
            $transactionDate = $request->transaction_date ?? now()->toDateString();

            if ($request->mode === 'reserve') {
                \Illuminate\Support\Facades\DB::transaction(function () use ($request, $userId, $notes, $transactionDate) {
                    foreach ($request->reserves as $item) {
                        $reserve = StockReserve::findOrFail($item['reserve_id']);
                        $ref = $reserve->reference_no ?? '';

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
                    }
                });

                $firstReserve = StockReserve::with('stock')->find($request->reserves[0]['reserve_id']);
                if ($firstReserve) {
                    $checkId = $firstReserve->ppic_packaging_check_id;
                    $batchNo = $firstReserve->stock?->batch_number ?? '';
                }
            } else {
                $stock = Stock::findOrFail($request->stock_id);
                $this->stockService->directRelease(
                    $stock,
                    (float) $request->qty,
                    $request->reference_no,
                    $userId,
                    $notes
                );
            }

            if ($request->mode === 'reserve') {
                $prdDiv = \App\Models\Division::where('code_div', 'PRD')->first();
                if ($prdDiv) {
                    \App\Models\Notification::create([
                        'title'          => 'Penurunan Stok Bahan Pengemas',
                        'message'        => Auth::user()->name . ' melakukan penurunan stok bahan pengemas' . ($batchNo ? ' dari Batch: ' . $batchNo : '') . ' pada ' . $transactionDate . '.',
                        'type'           => 'info',
                        'redirect_url'   => $checkId ? route('ppic.packaging-check.show', $checkId) : route('warehouse.gudang-bk.booking-releases'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $prdDiv->id,
                    ]);
                }
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Pengeluaran stok berhasil diproses.']);
            }
            return redirect()->route('warehouse.gudang-bk.pengeluaran')
                 ->with('success', 'Pengeluaran stok berhasil diproses.');

        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    public function cancelRelease($id)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.release'), 403);

        try {
            $check = \App\Models\PpicPackagingCheck::with('reserves')->findOrFail($id);

            $checkReserveIds = $check->reserves->pluck('id')->filter()->unique()->values()->toArray();
            if (empty($checkReserveIds)) {
                return response()->json(['success' => false, 'message' => 'Tidak ada booking bahan pengemas.'], 404);
            }

            $refNos = StockReserve::whereIn('id', $checkReserveIds)
                ->pluck('reference_no')->filter()->unique()->values()->toArray();

            $allReserveIds = StockReserve::whereIn('reference_no', $refNos)
                ->pluck('id')->toArray();

            $movements = StockMovement::with('stock')->whereIn('stock_reserve_id', $allReserveIds)
                ->where('movement_type', 'Keluar')
                ->get();

            if ($movements->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Tidak ada penurunan stok yang dapat dibatalkan.'], 404);
            }

            $userId = Auth::id();

            DB::transaction(function () use ($movements, $userId) {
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
                        $stock->qty_total += $qty;
                        $stock->qty_available += $excess - $sisa;
                        $stock->qty_reserved += $reserveQty;
                        $stock->last_updated = now();
                        $stock->save();
                    }

                    if ($reserve) {
                        $reserve->status = 'Pending';
                        $reserve->save();
                    }

                    StockMovement::create([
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
            });

            $prdDiv = \App\Models\Division::where('code_div', 'PRD')->first();
            if ($prdDiv) {
                $batchNo = $movements->first()?->stock?->batch_number ?? '';
                \App\Models\Notification::create([
                    'title'          => 'Pembatalan Penurunan Stok Bahan Pengemas',
                    'message'        => Auth::user()->name . ' membatalkan penurunan stok bahan pengemas untuk PO: ' . ($check->purchaseOrder?->po_number ?? $check->po_id ?? '-') . ($batchNo ? ' (Batch: ' . $batchNo . ')' : '') . '.',
                    'type'           => 'warning',
                    'redirect_url'   => route('ppic.packaging-check.show', $id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $prdDiv->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Semua penurunan stok bahan pengemas berhasil dibatalkan. Stok dikembalikan ke gudang.',
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * API: Get suppliers by packaging type ID (for dynamic dropdown).
     */
    public function getSuppliersByPackaging(Request $request)
    {
        $packagingTypeId = $request->packaging_type_id;

        $packaging = PackagingType::with('supplier', 'uom')->find($packagingTypeId);

        if (!$packaging) {
            return response()->json([]);
        }

        $data = [
            'suppliers' => [],
            'uom'       => null,
            'has_uom'   => false,
        ];

        if ($packaging->supplier_id && $packaging->supplier) {
            $data['suppliers'][] = [
                'id'             => $packaging->supplier->id,
                'supplier_name'  => $packaging->supplier->full_name,
                'packaging_id'   => $packaging->id,
                'packaging_name' => $packaging->package_name,
            ];
        }

        if ($packaging->uom) {
            $data['uom'] = [
                'id'     => $packaging->uom->id,
                'name'   => $packaging->uom->name,
                'symbol' => $packaging->uom->symbol,
            ];
            $data['has_uom'] = true;
        }

        return response()->json($data);
    }

    public function editPengeluaran(StockMovement $movement)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.release'), 403);
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Bahan Pengemas', 404);

        $movement->load(['stock.packagingType', 'stock.supplier', 'stock.uom', 'creator']);
        $page = 'Gudang Bahan Pengemas - Edit Pengeluaran';

        return view('pages.admin.warehouse.gudang_bk.edit_pengeluaran', compact('movement', 'page'));
    }

    public function updatePengeluaran(Request $request, StockMovement $movement)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.release'), 403);
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Bahan Pengemas', 404);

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
                        "Stok tersedia tidak mencukupi. Dibutuhkan tambahan {$diff} " . uom_lowest_label($stock->uom) . ", tersedia {$stock->qty_available}."
                    );
                }

                $stock->qty_available -= $diff;
                $stock->qty_total     -= $diff;
                $stock->last_updated   = now();
                $stock->save();

                $movement->update([
                    'qty_change'    => -$newQty,
                    'converted_qty' => $newQty,
                ]);
            }

            $movement->update([
                'transaction_date' => $request->transaction_date,
                'reference_no'     => $request->reference_no,
                'notes'            => $request->notes,
            ]);
        });

        return redirect()->route('warehouse.gudang-bk.pengeluaran')
            ->with('success', 'Data pengeluaran bahan pengemas berhasil diperbarui.');
    }

    public function destroyPengeluaran(StockMovement $movement)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.release'), 403);
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Bahan Pengemas', 404);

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

        return redirect()->route('warehouse.gudang-bk.pengeluaran')
            ->with('success', 'Data pengeluaran berhasil dihapus dan stok dikembalikan.');
    }

    public function searchPackagingTypes(Request $request)
    {
        return response()->json(
            PackagingType::search($request->get('search', ''), [
                'page'  => (int) $request->get('page', 1),
                'limit' => 10,
            ])
        );
    }

    public function searchBatches(Request $request)
    {
        $search = $request->input('q', '');
        $page = (int) $request->input('page', 1);
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $query = Stock::with(['packagingType', 'supplier', 'uom'])
            ->byWarehouseCategory('Gudang Bahan Pengemas')
            ->where('status_qc', 'Release')
            ->orderBy('batch_number');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('packagingType', function ($pq) use ($search) {
                      $pq->where('package_name', 'like', "%{$search}%");
                  });
            });
        }

        $total = $query->count();
        $rows = $query->limit($limit)->offset($offset)->get();

        $results = $rows->map(function ($stock) {
            return [
                'id'   => $stock->id,
                'text' => $stock->batch_number . ' — ' . optional($stock->packagingType)->package_name,
            ];
        });

        return response()->json([
            'results'    => $results,
            'pagination' => ['more' => ($offset + $limit) < $total],
        ]);
    }

    /**
     * Halaman Cek Kondisi Stok (per item, akumulasi semua batch).
     */
    public function stockCondition(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.view'), 403);

        if ($request->ajax()) {
            $query = \DB::table('t_stock')
                ->select([
                    't_stock.item_id',
                    \DB::raw('COALESCE(SUM(t_stock.qty_available), 0) as total_available'),
                    \DB::raw('COALESCE(SUM(t_stock.qty_reserved), 0) as total_reserved'),
                    'pt.package_name',
                    'pt.netto',
                    'u.symbol',
                    's.supplier_name',
                    'p.name as product_name',
                    'b.brand_name',
                ])
                ->leftJoin('m_packaging_type as pt', 't_stock.item_id', '=', 'pt.id')
                ->leftJoin('m_products as p', 'pt.product_id', '=', 'p.id')
                ->leftJoin('m_brand as b', 'p.brand_id', '=', 'b.id')
                ->leftJoin('m_uom as u', 'pt.uom_id', '=', 'u.id')
                ->leftJoin('m_supplier as s', 'pt.supplier_id', '=', 's.id')
                ->where('t_stock.warehouses_category', 'Gudang Bahan Pengemas')
                ->whereNull('t_stock.deleted_at')
                ->groupBy('t_stock.item_id', 'pt.package_name', 'pt.netto', 'u.symbol', 's.supplier_name', 'p.name', 'b.brand_name');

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
                    $q->where(function ($q) use ($keyword) {
                        $q->where('pt.package_name', 'like', "%{$keyword}%")
                          ->orWhere('p.name', 'like', "%{$keyword}%")
                          ->orWhere('b.brand_name', 'like', "%{$keyword}%")
                          ->orWhere('s.supplier_name', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('item_name', function ($row) {
                    $parts = [];
                    if ($row->brand_name) {
                        $parts[] = strtolower($row->brand_name);
                    }
                    $parts[] = strtolower($row->package_name ?? '-');
                    if ($row->product_name) {
                        $parts[] = strtolower($row->product_name);
                    }
                    if ($row->netto && $row->symbol) {
                        $netto = $row->netto;
                        if (floor($netto) == $netto) $netto = (int) $netto;
                        $parts[] = $netto . ' ' . $row->symbol;
                    }
                    if ($row->supplier_name) {
                        $parts[] = strtolower($row->supplier_name);
                    }
                    return implode(' ', $parts);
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

        $page = 'Gudang Bahan Pengemas - Status Item Stok';
        return view('pages.admin.warehouse.gudang_bk.stock_condition', compact('page'));
    }

    /**
     * AJAX: Get batch details for a specific item (for modal).
     */
    public function getItemBatchDetails(Request $request)
    {
        $itemId = $request->item_id;
        if (!$itemId) return response()->json([]);

        $batches = Stock::with(['supplier', 'uom'])
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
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

    public function bookingReleases(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.view'), 403);

        if ($request->ajax()) {
            $query = \App\Models\PpicPackagingCheck::query()
                ->select([
                    't_ppic_packaging_check.*',
                    'u.name as creator_name',
                    'po.po_number',
                ])
                ->selectSub(function ($q) {
                    $q->select(DB::raw("CONCAT(COALESCE(b.brand_name,''), ' ', pr.name)"))
                      ->from('t_purchase_orders_items as poi')
                      ->leftJoin('m_products as pr', 'poi.product_id', '=', 'pr.id')
                      ->leftJoin('m_brand as b', 'pr.brand_id', '=', 'b.id')
                      ->whereColumn('poi.id', 't_ppic_packaging_check.po_item_id')
                      ->limit(1);
                }, 'product_name')
                ->from('t_ppic_packaging_check')
                ->leftJoin('users as u', 't_ppic_packaging_check.created_by', '=', 'u.id')
                ->leftJoin('t_purchase_orders as po', 't_ppic_packaging_check.po_id', '=', 'po.id');

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->filled('search') && $request->search['value'] != '') {
                        $search = $request->search['value'];
                        $query->where(function ($q) use ($search) {
                            $q->where('po.po_number', 'like', "%{$search}%")
                              ->orWhere('u.name', 'like', "%{$search}%")
                              ->orWhereRaw('(SELECT pi2.batch_no FROM t_production_items pi2 JOIN t_production_po_items ppi2 ON pi2.production_id = ppi2.production_id WHERE ppi2.po_item_id = t_ppic_packaging_check.po_item_id LIMIT 1) LIKE ?', ["%{$search}%"])
                              ->orWhereRaw('(SELECT CONCAT(COALESCE(b.brand_name,\'\'), \' \', pr.name) FROM t_purchase_orders_items poi LEFT JOIN m_products pr ON poi.product_id = pr.id LEFT JOIN m_brand b ON pr.brand_id = b.id WHERE poi.id = t_ppic_packaging_check.po_item_id LIMIT 1) LIKE ?', ["%{$search}%"]);
                        });
                    }
                })
                ->addColumn('booking_date_fmt', function ($c) {
                    return $c->created_at ? $c->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('product_name', function ($c) {
                    return $c->product_name ?? '-';
                })
                ->addColumn('production_batch_no', function ($c) {
                    return $c->production_batch_no ?? '-';
                })
                ->addColumn('release_status', function ($c) {
                    $reserves = \App\Models\StockReserve::where('ppic_packaging_check_id', $c->id)
                        ->where('status', '!=', 'Cancelled')
                        ->get();
                    $total = $reserves->count();
                    if ($total === 0) {
                        return '<span class="label label-default">-</span>';
                    }
                    $consumedCount = $reserves->where('status', 'Consumed')->count();
                    if ($consumedCount === 0) {
                        $badge = 'warning'; $label = 'Belum';
                    } elseif ($consumedCount >= $total) {
                        $badge = 'success'; $label = 'Selesai';
                    } else {
                        $badge = 'info'; $label = 'Sebagian';
                    }
                    return '<div style="white-space:nowrap;"><span class="label label-' . $badge . '">' . $label . '</span> <small class="text-muted">' . $consumedCount . '/' . $total . '</small></div>';
                })
                ->addColumn('action', function ($c) {
                    $detailUrl = route('warehouse.gudang-bk.booking-releases.detail', $c->id);
                    $printUrl = route('warehouse.gudang-bk.print-booking-releases', $c->id);
                    return '<div class="btn-group" style="display:flex;gap:3px;">' .
                        '<a href="' . $printUrl . '" target="_blank" class="btn btn-danger btn-xs"><i class="fa fa-file-pdf-o"></i> Print</a>' .
                        '<a href="' . $detailUrl . '" class="btn btn-info btn-xs"><i class="fa fa-list"></i> Detail dan Turunkan Kemasan</a>' .
                        '</div>';
                })
                ->rawColumns(['release_status', 'action'])
                ->make(true);
        }

        $page = 'Booking Releases — Bahan Pengemas';
        return view('pages.admin.warehouse.gudang_bk.booking_releases', compact('page'));
    }

    public function bookingReleaseDetail($id)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.view'), 403);

        $check = \App\Models\PpicPackagingCheck::with([
            'details.packagingType',
            'details.supplier',
            'reserves.stock',
            'purchaseOrder',
            'creator',
        ])->findOrFail($id);

        $details = $check->details;
        $canRelease = auth()->user()->can('wh-bk.stock.release');

        // Load all non-cancelled reserves grouped by packaging_type_id (via stock.item_id)
        $reserves = $check->reserves()->where('status', '!=', 'Cancelled')
            ->with('stock')
            ->get();
        $reservesByPtId = $reserves->groupBy('stock.item_id');

        // Available stock per packaging_type_id
        $today = \Carbon\Carbon::today()->toDateString();
        $packagingTypeIds = $details->pluck('packaging_type_id')->unique()->filter()->values();
        $stockAvail = \App\Models\Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereIn('item_id', $packagingTypeIds)
            ->selectRaw('item_id, SUM(qty_available) as total_available')
            ->groupBy('item_id')
            ->pluck('total_available', 'item_id');

        // Build per-detail batch rows
        $detailBatchRows = [];
        $allBatchItems = [];
        foreach ($details as $dt) {
            $ptId = $dt->packaging_type_id;
            $ptReserves = $reservesByPtId->get($ptId, collect());
            $rows = $ptReserves->map(function ($r) {
                $s = $r->stock;
                return [
                    'batch_no'   => $s?->batch_number ?? '-',
                    'qty'        => (float)($r->qty_number ?? 0),
                    'stock_id'   => $r->stock_id,
                    'reserve_id' => $r->id,
                ];
            })->values()->toArray();

            // If no reserves, add a no-booking placeholder row
            if (empty($rows)) {
                $qtyAvail = (float) ($stockAvail->get($ptId) ?? 0);
                $rows[] = [
                    'batch_no'     => '-',
                    'qty'          => 0,
                    'stock_id'     => null,
                    'reserve_id'   => null,
                    'qty_available'=> $qtyAvail,
                    'kebutuhan'    => (float) $dt->qty_kebutuhan,
                    'no_booking'   => true,
                ];
            }

            $detailBatchRows[$dt->id] = $rows;
            foreach ($rows as $row) {
                $allBatchItems[] = $row;
            }
        }

        // Determine consumed reserves and their original qty
        $allReserveIds = collect($allBatchItems)->pluck('reserve_id')->filter()->unique()->values()->toArray();
        $consumedReserveIds = [];
        $consumedQtyMap = [];
        if (count($allReserveIds)) {
            $reserves = \App\Models\StockReserve::whereIn('id', $allReserveIds)
                ->where('status', 'Consumed')
                ->pluck('id')
                ->map(fn($v) => (int) $v)
                ->values()
                ->toArray();
            $consumedReserveIds = $reserves;

            if (count($consumedReserveIds)) {
                $movements = \App\Models\StockMovement::whereIn('stock_reserve_id', $consumedReserveIds)
                    ->where('movement_type', 'Keluar')
                    ->selectRaw('stock_reserve_id, SUM(converted_qty) as total_qty')
                    ->groupBy('stock_reserve_id')
                    ->pluck('total_qty', 'stock_reserve_id');
                foreach ($movements as $rid => $qty) {
                    $consumedQtyMap[(int) $rid] = (float) $qty;
                }
            }
        }

        $defaultRef = $check->purchaseOrder?->po_number ?? '';
        $page = 'Detail Bahan Pengemas';

        return view('pages.admin.warehouse.gudang_bk.booking_release_detail', compact(
            'check', 'details', 'detailBatchRows', 'allBatchItems', 'page', 'canRelease', 'defaultRef', 'consumedReserveIds', 'consumedQtyMap'
        ));
    }

    public function printBookingReleases(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.view'), 403);

        $id = $request->route('id');

        $check = \App\Models\PpicPackagingCheck::with([
            'details.packagingType',
            'details.supplier',
            'reserves.stock',
            'purchaseOrder',
            'creator',
            'poItem.product.brand',
            'poItem.formula.specification.packagingType',
            'poItem.uom',
            'uom',
        ])->whereHas('reserves')
          ->when($id, fn($q) => $q->where('id', $id))
          ->when(!$id && $request->filled('batch'), function ($q) use ($request) {
              $q->whereHas('reserves.stock', fn($sq) => $sq->where('batch_number', 'like', '%' . $request->batch . '%'));
          })->when(!$id && $request->filled('po'), function ($q) use ($request) {
              $q->whereHas('purchaseOrder', fn($sq) => $sq->where('po_number', 'like', '%' . $request->po . '%'));
          })->orderByDesc('created_at')
          ->first();

        if (!$check) {
            return back()->with('error', 'Booking release tidak ditemukan.');
        }

        $details = $check->details;

        $reserves = $check->reserves()->where('status', '!=', 'Cancelled')
            ->with('stock')
            ->get();
        $reservesByPtId = $reserves->groupBy('stock.item_id');

        $detailBatchRows = [];
        foreach ($details as $dt) {
            $ptId = $dt->packaging_type_id;
            $ptReserves = $reservesByPtId->get($ptId, collect());
            $rows = $ptReserves->map(function ($r) {
                $s = $r->stock;
                return [
                    'batch_no'   => $s?->batch_number ?? '-',
                    'qty'        => (float)($r->qty_number ?? 0),
                    'reserve_id' => $r->id,
                ];
            })->values()->toArray();
            $detailBatchRows[$dt->id] = $rows;
        }

        // Find production batch number via po_item_id through t_production_po_items
        $productionBatchNo = '-';
        if ($check->po_item_id) {
            $prodItem = \App\Models\ProductionItem::whereHas('production.poItems', function ($q) use ($check) {
                $q->where('po_item_id', $check->po_item_id);
            })->first();
            if ($prodItem) {
                $productionBatchNo = $prodItem->batch_no;
            }
        }

        $pdf = new BookingReleaseFpdf($check, $details, $detailBatchRows, $productionBatchNo);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printLabelBatch(Request $request)
    {
        abort_unless(auth()->user()->can('wh-bk.stock.view'), 403);

        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 batch.');
        }

        $stocks = Stock::with(['packagingType', 'supplier', 'uom', 'warehouse'])
            ->whereIn('id', $ids)
            ->get();

        if ($stocks->isEmpty()) {
            return redirect()->back()->with('error', 'Batch tidak ditemukan.');
        }

        $pdf = new PackagingLabelFpdf($stocks);
        $pdf->build();
    }
}
