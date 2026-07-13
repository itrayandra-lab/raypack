<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\PpicPackagingCheck;
use App\Models\PpicPackagingCheckDetail;
use App\Models\PurchaseOrderItem;
use App\Models\PackagingType;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Services\PackagingRequirementService;
use App\Services\StockService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PpicPackagingCheckController extends Controller
{
    protected PackagingRequirementService $service;
    protected StockService $stockService;

    public function __construct(PackagingRequirementService $service, StockService $stockService)
    {
        $this->service = $service;
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);
        if ($request->ajax()) {
            $query = \App\Models\PurchaseOrder::with([
                'customer',
                'items.formula',
                'items.product.brand',
                'items.uom',
                'statusOrder',
                'category',
                'packagingChecks.details',
            ])
            ->whereHas('category', function ($q) {
                $q->where('code', 'LIKE', '%FG%')
                  ->orWhere('name', 'LIKE', '%Finish Good%');
            })
            ->whereHas('statusOrder', function ($q) {
                $q->where('code', 'PROCESS_PO');
            })
            ->orderByDesc('po_date');

            if ($request->filled('search') && $request->search['value'] != '') {
                $searchValue = $request->search['value'];
                $query->where(function($q) use ($searchValue) {
                    $q->where('po_number', 'like', "%{$searchValue}%")
                      ->orWhereHas('customer', function($cust) use ($searchValue) {
                          $cust->where('nama_customer', 'like', "%{$searchValue}%");
                      })
                      ->orWhereHas('items.product', function($prod) use ($searchValue) {
                          $prod->where('name', 'like', "%{$searchValue}%");
                      })
                      ->orWhereHas('items.product.brand', function($brand) use ($searchValue) {
                          $brand->where('brand_name', 'like', "%{$searchValue}%");
                      });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_number_display', fn($po) => $po->po_number ?? '-')
                ->addColumn('po_date_display', fn($po) => $po->po_date ? \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') : '-')
                ->addColumn('customer_name', fn($po) => $po->customer ? $po->customer->nama_customer : '-')
                ->addColumn('items_info', function($po) {
                    $html = '';
                    foreach($po->items as $item) {
                        $brandName = $item->product && $item->product->brand ? $item->product->brand->brand_name : null;
                        $productName = $item->product ? $item->product->name : '-';
                        $display = $brandName ? $brandName . ' ' . $productName : $productName;

                        $qty = number_format($item->qty, 0, ',', '.');

                        $netto = (float) $item->netto;
                        $nettoFormatted = $netto == floor($netto)
                            ? number_format($netto, 0, ',', '.')
                            : rtrim(number_format($netto, 3, ',', '.'), '0');
                        $satuan = $item->uom ? $item->uom->symbol : '';

                        $html .= '<div style="margin-bottom:8px">';
                        $html .= '<strong>' . $display . '</strong><br>';
                        $html .= '<small class="text-muted">Qty: ' . $qty . ' | Netto: ' . $nettoFormatted . ' ' . $satuan . '</small>';
                        $html .= '</div>';
                    }
                    return $html;
                })
                ->addColumn('verification_status', function($po) {
                    $html = '';
                    foreach ($po->items as $item) {
                        $formulaNo = $item->formula ? $item->formula->formula_no : '-';
                        $isVerified = $item->status_verif === 'VERIFIED_FORM';
                        $badge = $isVerified
                            ? '<span class="label label-success">Terverifikasi</span>'
                            : '<span class="label label-warning">Verifikasi RND</span>';
                        $html .= '<div style="margin-bottom:8px">';
                        $html .= '<small class="text-muted">' . e($formulaNo) . '</small><br>';
                        $html .= $badge;
                        $html .= '</div>';
                    }
                    return $html ?: '<span class="text-muted">-</span>';
                })
                ->addColumn('status', function($po) {
                    $checks = $po->packagingChecks;
                    if ($checks && $checks->isNotEmpty()) {
                        $count       = $checks->count();
                        $totalCukup  = 0;
                        $totalKurang = 0;
                        foreach ($checks as $c) {
                            $totalCukup  += $c->details->where('status_ketersediaan', 'CUKUP')->count();
                            $totalKurang += $c->details->where('status_ketersediaan', 'KURANG')->count();
                        }

                        if ($totalKurang === 0 && $totalCukup > 0) {
                            $statusText = '<span style="color:#3c763d;">semua cukup</span>';
                        } elseif ($totalCukup === 0) {
                            $statusText = '<span style="color:#a94442;">semua kurang</span>';
                        } else {
                            $statusText = '<span style="color:#8a6d3b;">' . $totalCukup . ' cukup, ' . $totalKurang . ' kurang</span>';
                        }

                        return '<span style="font-size:13px;color:#555;">'
                            . $count . ' sesi · ' . $statusText
                            . '</span>';
                    }

                    return '<span class="text-muted" style="font-size:11px;">—</span>';
                })
                ->addColumn('action', function($po) {
                    $allVerified = $po->items->every(fn($i) => $i->status_verif === 'VERIFIED_FORM');
                    $btn = '<div style="white-space:nowrap;">';
                    if (!$allVerified) {
                        $btn .= '<button type="button" class="btn btn-warning btn-xs" onclick="ingatkanRnd(' . $po->id . ')" title="Ingatkan RND">
                                    <i class="fa fa-bell"></i> Ingatkan RND
                                </button>';
                    }
                    $btn .= '<a href="' . route('ppic.packaging-check.create', ['po_id' => $po->id]) . '" class="btn btn-primary btn-xs" style="margin-left:2px;">
                                <i class="fa fa-search"></i> Cek Kebutuhan
                            </a>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->filterColumn('po_number_display', function($query, $keyword) {
                    $query->where('po_number', 'like', "%{$keyword}%");
                })
                ->filterColumn('po_date_display', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('po_date', 'like', "%{$keyword}%");

                        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $keyword, $matches)) {
                            $dbDate = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                            $q->orWhere('po_date', 'like', "%{$dbDate}%");
                        }
                    });
                })
                ->rawColumns(['items_info', 'verification_status', 'status', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Cek Kebutuhan Kemasan';
        return view('pages.admin.ppic.packaging_check.index', compact('page'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.create'), 403);
        $poId = $request->query('po_id');

        if (!$poId) {
            return redirect()->route('ppic.packaging-check.index')
                ->with('error', 'PO tidak ditemukan.');
        }

        $po = \App\Models\PurchaseOrder::with([
            'items.product.brand',
            'items.formula',
            'items.uom',
            'customer',
        ])->findOrFail($poId);

        $poItem  = $po->items->first();
        $formula = $poItem ? $poItem->formula : null;

        $existingChecks = PpicPackagingCheck::with(['creator', 'details', 'uom'])
            ->where('po_id', $poId)
            ->orderByDesc('created_at')
            ->get();

        $page = 'PPIC - Cek Kebutuhan Kemasan';

        return view('pages.admin.ppic.packaging_check.create', compact('po', 'poItem', 'formula', 'page', 'existingChecks'));
    }

    public function searchPackagingTypes(Request $request)
    {
        $search = $request->get('search', '');
        $page   = (int) $request->get('page', 1);
        $limit  = 10;
        $offset = ($page - 1) * $limit;

        $query = PackagingType::with(['supplier', 'product.brand', 'uom'])
            ->where('is_active', true)
            ->whereNotIn('type', ['Primary Master', 'Secondary Master']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('package_name', 'like', '%' . $search . '%')
                  ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        $total    = $query->count();
        $packaging = $query->limit($limit)->offset($offset)->get();

        return response()->json([
            'results'    => $packaging->map(function ($pt) {
                return [
                    'id'            => $pt->id,
                    'text'          => PackagingType::formatDisplayName($pt),
                    'supplier_id'   => $pt->supplier_id,
                    'supplier_name' => $pt->supplier ? $pt->supplier->supplier_name : null,
                ];
            }),
            'pagination' => [
                'more' => ($offset + $limit) < $total,
            ],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.create'), 403);
        $validated = $request->validate([
            'po_item_id'                      => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi'                    => 'required|numeric|min:0.001',
            'overhead_type'                   => 'required|in:Persentase,Nominal,None',
            'overhead_value'                  => 'required|numeric|min:0',
            'packaging_types'                 => 'required|array|min:1',
            'packaging_types.*.packaging_type_id' => 'required|exists:m_packaging_type,id',
            'packaging_types.*.qty_kebutuhan' => 'required|numeric|min:0.001',
        ]);

        try {
            $poItem = PurchaseOrderItem::with('product.brand', 'formula', 'uom')
                ->findOrFail($validated['po_item_id']);

            $nettoProduk   = (float) $poItem->netto;
            $totalProduksi = $this->service->calculateTotalProduksi(
                (float) $validated['qty_produksi'],
                $nettoProduk,
                $validated['overhead_type'],
                (float) $validated['overhead_value']
            );

            $check = DB::transaction(function () use ($poItem, $validated, $totalProduksi, $nettoProduk) {
                $check = PpicPackagingCheck::create([
                    'po_id'          => $poItem->purchase_orders_id,
                    'po_item_id'     => $poItem->id,
                    'qty_produksi'   => (float) $validated['qty_produksi'],
                    'netto_produk'   => $nettoProduk,
                    'overhead_type'  => $validated['overhead_type'],
                    'overhead_value' => (float) $validated['overhead_value'],
                    'total_produksi' => $totalProduksi,
                    'uom_id'         => $poItem->uom_id,
                    'created_by'     => Auth::id(),
                ]);

                $today = \Carbon\Carbon::today()->toDateString();

                foreach ($validated['packaging_types'] as $ptData) {
                    $packagingType = PackagingType::find($ptData['packaging_type_id']);

                    $qtyKebutuhan = (float) $ptData['qty_kebutuhan'];

                    $stokGudang = Stock::where('status_qc', 'Release')
                        ->where('item_type', 'PackagingType')
                        ->where('warehouses_category', 'Gudang Bahan Pengemas')
                        ->where(function ($q) use ($today) {
                            $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                        })
                        ->where('item_id', $packagingType->id)
                        ->sum('qty_available');

                    $stokGudang = (float) $stokGudang;
                    $status     = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
                    $selisih    = max(0.0, $qtyKebutuhan - $stokGudang);

                    PpicPackagingCheckDetail::create([
                        'check_id'            => $check->id,
                        'packaging_type_id'   => $packagingType->id,
                        'supplier_id'         => $packagingType->supplier_id,
                        'qty_kebutuhan'       => $qtyKebutuhan,
                        'status_ketersediaan' => $status,
                        'selisih_kekurangan'  => $selisih,
                    ]);
                }

                return $check;
            });

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Pengecekan kebutuhan kemasan berhasil dilakukan.');
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show(PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);
        $check->load([
            'details.packagingType.product.brand',
            'details.packagingType.uom',
            'details.packagingType.supplier',
            'details.supplier',
            'details.stockReserve.stock',
            'details.prItem',
            'purchaseOrder.customer',
            'poItem.product.brand',
            'poItem.uom',
            'uom',
        ]);

        $packagingTypeIds = $check->details->pluck('packaging_type_id')->unique()->filter()->values();

        $today = \Carbon\Carbon::today()->toDateString();

        $stokRows = Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereIn('item_id', $packagingTypeIds)
            ->selectRaw('item_id, SUM(qty_available) as total_available')
            ->groupBy('item_id')
            ->pluck('total_available', 'item_id');

        $sisaStokByDetail = [];
        foreach ($check->details as $detail) {
            $sisaStokByDetail[$detail->id] = (float) ($stokRows[$detail->packaging_type_id] ?? 0);
        }

        $batchInfoByDetail = [];
        $allocated = $check->details->whereNotNull('stock_reserve_id');
        if ($allocated->isNotEmpty()) {
            $allocReserveIds = $allocated->pluck('stock_reserve_id')->toArray();
            $refNos = StockReserve::whereIn('id', $allocReserveIds)
                ->pluck('reference_no')->filter()->unique()->toArray();
            $allReserves = collect([]);
            if (count($refNos) > 0) {
                $allReserves = StockReserve::whereIn('reference_no', $refNos)
                    ->whereNotIn('id', $allocReserveIds)
                    ->with('stock')
                    ->get()
                    ->groupBy(fn($r) => $r->stock?->item_id ?? 0);
            }
            foreach ($allocated as $detail) {
                $batches = collect([]);
                if ($detail->stockReserve?->stock) {
                    $batches->push($detail->stockReserve->stock->batch_number);
                }
                $ptId = $detail->packaging_type_id;
                if ($ptId && $allReserves->has($ptId)) {
                    foreach ($allReserves->get($ptId) as $r) {
                        if ($r->stock) $batches->push($r->stock->batch_number);
                    }
                }
                $batchInfoByDetail[$detail->id] = $batches->unique()->values()->implode(', ');
            }
        }

        // Supplier per detail dari packaging type
        $suppliersByDetail = [];
        foreach ($check->details as $detail) {
            $pt = $detail->packagingType;
            if ($pt && $pt->supplier) {
                $suppliersByDetail[$detail->id] = collect([$pt->supplier]);
            } else {
                $suppliersByDetail[$detail->id] = collect([]);
            }
        }

        $page = 'PPIC - Cek Kebutuhan Kemasan';

        return view('pages.admin.ppic.packaging_check.show', compact('check', 'page', 'suppliersByDetail', 'sisaStokByDetail', 'batchInfoByDetail'));
    }

    public function history(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);
        if ($request->ajax()) {
            $query = PpicPackagingCheck::with([
                'purchaseOrder',
                'poItem.product.brand',
                'creator',
                'details',
                'uom',
            ]);

            $user = Auth::user();
            if (!$user->can('ppic.packaging-check.view-all')) {
                $query->where('created_by', $user->id);
            }

            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }
            if ($request->filled('po_number')) {
                $query->whereHas('purchaseOrder', fn($q) => $q->where('po_number', 'like', "%{$request->po_number}%"));
            }
            if ($request->filled('product_name')) {
                $query->whereHas('poItem.product', fn($q) => $q->where('name', 'like', "%{$request->product_name}%"));
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('created_info', function($c) {
                    $date = $c->created_at->format('d/m/Y H:i');
                    $user = $c->creator ? $c->creator->name : '-';
                    return '<strong>' . $date . '</strong><br><small class="text-muted">' . $user . '</small>';
                })
                ->addColumn('po_number', fn($c) => $c->purchaseOrder ? $c->purchaseOrder->po_number : '-')
                ->addColumn('product_name', function($c) {
                    $brandN = $c->poItem->product && $c->poItem->product->brand ? $c->poItem->product->brand->brand_name : null;
                    $prodN  = $c->poItem->product ? $c->poItem->product->name : '-';
                    return $brandN ? $brandN . ' ' . $prodN : $prodN;
                })
                ->addColumn('qty_produksi', function($c) {
                    $qty = rtrim(rtrim(number_format($c->qty_produksi, 3), '0'), '.');
                    return $qty;
                })
                ->addColumn('overhead_display', function($c) {
                    if ($c->overhead_type === 'None') return '-';
                    if ($c->overhead_type === 'Persentase') {
                        return number_format($c->overhead_value, 2) . '%';
                    }
                    return 'Rp ' . number_format($c->overhead_value, 0, ',', '.');
                })
                ->addColumn('status_summary', function($c) {
                    $cukup = $c->details->where('status_ketersediaan', 'CUKUP')->count();
                    $kurang = $c->details->where('status_ketersediaan', 'KURANG')->count();
                    $html = '<div style="line-height:1.7;">';
                    $html .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" style="vertical-align:-2px;"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" fill="#4caf50"/></svg> ';
                    $html .= '<strong style="color:#4caf50;font-size:13px;">' . $cukup . '</strong> Cukup';
                    if ($kurang > 0) {
                        $html .= '<br>';
                        $html .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" style="vertical-align:-2px;"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" fill="#f44336"/></svg> ';
                        $html .= '<strong style="color:#f44336;font-size:13px;">' . $kurang . '</strong> Kurang';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('booking_status', function($c) {
                    $terbooking = $c->details->whereNotNull('stock_reserve_id')->count();
                    $belum = $c->details->count() - $terbooking;
                    $html = '<div style="line-height:1.7;">';
                    $html .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" style="vertical-align:-2px;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1s3.1 1.39 3.1 3.1v2z" fill="#337ab7"/></svg> ';
                    $html .= '<strong style="color:#337ab7;font-size:13px;">' . $terbooking . '</strong> Booking';
                    if ($belum > 0) {
                        $html .= '<br>';
                        $html .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" style="vertical-align:-2px;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" fill="#f0ad4e"/></svg> ';
                        $html .= '<strong style="color:#f0ad4e;font-size:13px;">' . $belum . '</strong> Belum';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('revision_info', function($c) {
                    $count = \App\Models\PpicFormulaRevision::whereHas('check', function($q) use ($c) {
                        $q->where('po_item_id', $c->po_item_id);
                    })->count();
                    if ($count === 0) return '<span class="text-muted">—</span>';
                    return '<span class="label label-warning" style="cursor:default;"><i class="fa fa-exchange"></i> ' . $count . ' Revisi</span>';
                })
                ->addColumn('action', function($c) {
                    $bookingCount = $c->details->whereNotNull('stock_reserve_id')->count();
                    $hasBooking = $bookingCount > 0;

                    $btn = '<a href="' . route('ppic.packaging-check.show', $c->id) . '" class="btn btn-info btn-xs">
                                <i class="fa fa-eye"></i> Detail
                            </a>';
                    $btn .= ' <button type="button" class="btn btn-warning btn-xs btn-edit-check"
                                data-check-id="' . $c->id . '"
                                data-edit-url="' . route('ppic.packaging-check.edit', $c->id) . '"
                                data-booking-count="' . $bookingCount . '"
                                data-has-booking="' . ($hasBooking ? '1' : '0') . '"
                                title="' . ($hasBooking ? $bookingCount . ' kemasan sudah dibooking' : 'Edit sesi cek') . '">
                                <i class="fa fa-edit"></i>
                            </button>';
                    $btn .= ' <button type="button" class="btn btn-danger btn-xs btn-delete-check"
                                data-check-id="' . $c->id . '"
                                data-delete-url="' . route('ppic.packaging-check.destroy', $c->id) . '"
                                data-booking-count="' . $bookingCount . '"
                                data-has-booking="' . ($hasBooking ? '1' : '0') . '"
                                title="' . ($hasBooking ? $bookingCount . ' kemasan sudah dibooking' : 'Hapus sesi cek') . '">
                                <i class="fa fa-trash"></i>
                            </button>';
                    return $btn;
                })
                ->rawColumns(['created_info', 'status_summary', 'booking_status', 'revision_info', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Riwayat Cek Kemasan';
        return view('pages.admin.ppic.packaging_check.history', compact('page'));
    }

    public function edit(PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $check->load([
            'details.packagingType',
            'purchaseOrder.customer',
            'poItem.product.brand',
            'poItem.uom',
            'uom',
        ]);

        $hasBooking = $check->details->whereNotNull('stock_reserve_id')->isNotEmpty();
        if ($hasBooking) {
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Tidak dapat mengedit sesi yang sudah memiliki booking. Batalkan booking terlebih dahulu.');
        }

        $existingChecks = PpicPackagingCheck::with(['details', 'creator', 'uom'])
            ->where('po_id', $check->po_id)
            ->where('id', '!=', $check->id)
            ->orderByDesc('created_at')
            ->get();

        $po      = $check->purchaseOrder;
        $poItem  = $check->poItem;

        $page = 'PPIC - Edit Cek Kebutuhan Kemasan';
        return view('pages.admin.ppic.packaging_check.edit', compact('check', 'page', 'po', 'poItem', 'existingChecks'));
    }

    public function update(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $check->load('details');
        $hasBooking = $check->details->whereNotNull('stock_reserve_id')->isNotEmpty();
        if ($hasBooking) {
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Tidak dapat mengedit sesi yang sudah memiliki booking. Batalkan booking terlebih dahulu.');
        }

        $validated = $request->validate([
            'qty_produksi'   => 'required|numeric|min:0.001',
            'overhead_type'  => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'notes'          => 'nullable|string|max:1000',
        ]);

        if ($validated['overhead_type'] === 'Persentase') {
            if ($validated['overhead_value'] < 0 || $validated['overhead_value'] > 100) {
                return redirect()->back()->withInput()->with('error', 'Nilai overhead persentase harus antara 0 dan 100.');
            }
        }

        try {
            $poItem = $check->poItem;
            if (!$poItem) {
                throw new \RuntimeException('PO Item tidak ditemukan.');
            }

            $nettoProduk    = (float) $poItem->netto;
            $totalProduksi  = $this->service->calculateTotalProduksi(
                (float) $validated['qty_produksi'],
                $nettoProduk,
                $validated['overhead_type'] ?? 'None',
                (float) ($validated['overhead_value'] ?? 0)
            );

            if (!$poItem->formula) {
                throw new \RuntimeException('PO item tidak memiliki formula.');
            }

            $packagingTypes = $this->service->fetchPackagingTypes($poItem->formula);
            $packagingNeeds = $this->service->calculatePackagingNeeds($packagingTypes, (float) $validated['qty_produksi']);
            $packagingNeeds = $this->service->checkStockAvailability($packagingNeeds);

            DB::transaction(function () use ($check, $validated, $totalProduksi, $packagingNeeds, $nettoProduk) {
                $check->update([
                    'qty_produksi'   => (float) $validated['qty_produksi'],
                    'netto_produk'   => $nettoProduk,
                    'overhead_type'  => $validated['overhead_type'] ?? 'None',
                    'overhead_value' => (float) ($validated['overhead_value'] ?? 0),
                    'total_produksi' => $totalProduksi,
                    'notes'          => $validated['notes'] ?? null,
                ]);

                $check->details()->delete();

                foreach ($packagingNeeds as $need) {
                    PpicPackagingCheckDetail::create([
                        'check_id'            => $check->id,
                        'packaging_type_id'   => $need['packaging_type_id'],
                        'supplier_id'         => $need['supplier_id'],
                        'qty_kebutuhan'       => $need['qty_kebutuhan'],
                        'status_ketersediaan' => $need['status_ketersediaan'],
                        'selisih_kekurangan'  => $need['selisih_kekurangan'],
                    ]);
                }
            });

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Data pengecekan kemasan berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy(PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $check->load('details');
        $hasBooking = $check->details->whereNotNull('stock_reserve_id')->isNotEmpty();

        if ($hasBooking) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Tidak dapat menghapus sesi yang sudah memiliki booking. Batalkan booking terlebih dahulu.'], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Tidak dapat menghapus sesi yang sudah memiliki booking. Batalkan booking terlebih dahulu.');
        }

        try {
            DB::transaction(function () use ($check) {
                $check->details()->delete();
                $check->delete();
            });

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'Sesi pengecekan kemasan berhasil dihapus.']);
            }

            return redirect()->route('ppic.packaging-check.history')
                ->with('success', 'Sesi pengecekan kemasan berhasil dihapus.');
        } catch (\Exception $e) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus sesi: ' . $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.history')
                ->with('error', 'Gagal menghapus sesi: ' . $e->getMessage());
        }
    }

    public function refreshStock(PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $today = \Carbon\Carbon::today()->toDateString();

        try {
            foreach ($check->details as $detail) {
                $stokGudang = Stock::where('status_qc', 'Release')
                    ->where('item_type', 'PackagingType')
                    ->where('warehouses_category', 'Gudang Bahan Pengemas')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                    })
                    ->where('item_id', $detail->packaging_type_id)
                    ->sum('qty_available');

                $stokGudang = (float) $stokGudang;
                $qtyKebutuhan = (float) $detail->qty_kebutuhan;

                $status = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
                $selisih = max(0.0, $qtyKebutuhan - $stokGudang);

                $detail->update([
                    'status_ketersediaan' => $status,
                    'selisih_kekurangan'  => $selisih,
                ]);
            }

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'Stok kemasan berhasil diperbarui.']);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Stok kemasan berhasil diperbarui.');
        } catch (Exception $e) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function booking(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $validated = $request->validate([
            'detail_id'  => 'required|exists:t_ppic_packaging_check_detail,id',
            'stock_id'   => 'required|exists:t_stock,id',
            'qty'        => 'required|numeric|min:0.001',
            'keterangan' => 'nullable|string',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::findOrFail($validated['detail_id']);
            $stock  = Stock::findOrFail($validated['stock_id']);
            $userId = Auth::id();

            $reserve = $this->stockService->bookStock(
                $stock,
                (float) $validated['qty'],
                $check->purchaseOrder->po_number,
                $validated['keterangan'] ?? '',
                $userId
            );

            if ($check->poItem && $check->poItem->product) {
                $reserve->update([
                    'referensi_product' => $check->poItem->product->name,
                    'product_id'        => $check->poItem->product->id,
                ]);
            }

            $detail->update([
                'stock_reserve_id'    => $reserve->id,
                'status_ketersediaan' => 'CUKUP',
                'selisih_kekurangan'  => 0,
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                $detail->refresh();
                return response()->json([
                    'success'     => true,
                    'message'     => 'Alokasi stok batch <strong>' . $stock->batch_number . '</strong> berhasil dilakukan.',
                    'detail_id'   => $detail->id,
                    'status'      => $detail->status_ketersediaan,
                    'batch_info'  => $stock->batch_number,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Booking stok kemasan berhasil dilakukan.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan saat booking: ' . $e->getMessage());
        }
    }

    public function bookingMulti(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $request->validate([
            'detail_id'          => 'required|exists:t_ppic_packaging_check_detail,id',
            'batches'            => 'required|array|min:1',
            'batches.*.stock_id' => 'required|exists:t_stock,id',
            'batches.*.qty'      => 'required|numeric|min:0.001',
            'keterangan'         => 'nullable|string',
        ]);

        try {
            $detail    = PpicPackagingCheckDetail::findOrFail($request->detail_id);
            $userId    = Auth::id();
            $keterangan = $request->keterangan ?? '';

            $reserveIds = [];
            $batchNumbers = [];

            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check, $detail, $userId, $keterangan, &$reserveIds, &$batchNumbers) {
                foreach ($request->batches as $batchData) {
                    $stock = Stock::findOrFail($batchData['stock_id']);
                    $qty   = (float) $batchData['qty'];

                    if ($qty <= 0) continue;

                    $reserve = $this->stockService->bookStock(
                        $stock,
                        $qty,
                        $check->purchaseOrder->po_number,
                        $keterangan,
                        $userId
                    );

                    if ($check->poItem && $check->poItem->product) {
                        $reserve->update([
                            'referensi_product' => $check->poItem->product->name,
                            'product_id'        => $check->poItem->product->id,
                        ]);
                    }

                    $reserveIds[]   = $reserve->id;
                    $batchNumbers[] = $stock->batch_number;
                }

                if (!empty($reserveIds)) {
                    $detail->update([
                        'stock_reserve_id'    => $reserveIds[0],
                        'status_ketersediaan' => 'CUKUP',
                        'selisih_kekurangan'  => 0,
                    ]);
                }
            });

            if ($request->expectsJson() || $request->ajax()) {
                $today = \Carbon\Carbon::today()->toDateString();
                $qtyAvailable = (float) Stock::where('status_qc', 'Release')
                    ->where('item_type', 'PackagingType')
                    ->where('warehouses_category', 'Gudang Bahan Pengemas')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                    })
                    ->where('item_id', $detail->packaging_type_id)
                    ->sum('qty_available');

                $detail->refresh();

                return response()->json([
                    'success'     => true,
                    'message'     => 'Alokasi dari <strong>' . count($batchNumbers) . ' batch</strong> (' . implode(', ', $batchNumbers) . ') berhasil dilakukan.',
                    'detail_id'   => $detail->id,
                    'stok_gudang' => (float) $qtyAvailable,
                    'status'      => $detail->status_ketersediaan,
                    'batch_info'  => implode(', ', $batchNumbers),
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Alokasi multi-batch kemasan berhasil.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function cancelBooking(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.cancel-booking'), 403);
        $validated = $request->validate([
            'detail_id' => 'required|exists:t_ppic_packaging_check_detail,id',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::with('stockReserve')->findOrFail($validated['detail_id']);

            if ($detail->check_id !== $check->id) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Detail tidak ditemukan pada sesi ini.'], 403);
                }
                abort(403, 'Detail tidak ditemukan pada sesi ini.');
            }

            $user = Auth::user();
            if ($check->created_by !== $user->id && !$user->hasRole('Admin')) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk membatalkan alokasi ini.'], 403);
                }
                abort(403, 'Unauthorized to cancel this booking.');
            }

            if (!$detail->stock_reserve_id) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Tidak ada alokasi yang aktif.'], 404);
                }
                return redirect()->back()->with('warning', 'Tidak ada alokasi yang aktif.');
            }

            $refNo  = $detail->stockReserve->reference_no;
            $ptId   = $detail->packaging_type_id;

            $reserves = StockReserve::where('reference_no', $refNo)
                ->where('status', 'Pending')
                ->whereHas('stock', function ($q) use ($ptId) {
                    $q->where('item_type', 'PackagingType');
                })
                ->get();

            if ($reserves->isEmpty()) {
                $reserves = collect([$detail->stockReserve]);
            }

            foreach ($reserves as $reserve) {
                $this->stockService->cancelBooking($reserve, $user->id);
            }

            $detail->update([
                'stock_reserve_id'    => null,
                'status_ketersediaan' => 'KURANG',
                'selisih_kekurangan'  => $detail->qty_kebutuhan,
            ]);

            $message = 'Alokasi berhasil dibatalkan untuk ' . $reserves->count() . ' batch.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $message]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', $message);
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function updateSupplier(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $validated = $request->validate([
            'detail_id'            => 'required|exists:t_ppic_packaging_check_detail,id',
            'packaging_type_id'    => 'required|exists:m_packaging_type,id',
            'supplier_id'          => 'nullable|exists:m_supplier,id',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::findOrFail($validated['detail_id']);

            $detail->update([
                'supplier_id' => $validated['supplier_id'],
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Supplier berhasil diperbarui.']);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Supplier berhasil diperbarui.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function createPurchaseRequest(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $validated = $request->validate([
            'detail_id'     => 'required|exists:t_ppic_packaging_check_detail,id',
            'quantity'      => 'required|numeric|min:0.001',
            'supplier_id'   => 'nullable|exists:m_supplier,id',
            'required_date' => 'required|date',
            'note'          => 'nullable|string',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::with('packagingType')->findOrFail($validated['detail_id']);

            if ($detail->pr_item_id) {
                throw new Exception('Bahan ini sudah diajukan.');
            }

            $prNumber = null;

            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check, $detail, $validated, &$prNumber) {
                $prefix = 'PR/' . date('Y/m');
                $last   = \App\Models\PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                    ->orderBy('id', 'desc')->first();
                $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                $pr = \App\Models\PurchaseRequest::create([
                    'request_number' => $prNumber,
                    'request_date'   => now()->toDateString(),
                    'requester_id'   => Auth::id(),
                    'note'           => $validated['note'] ?? 'Pengajuan dari PPIC untuk PO ' . $check->purchaseOrder->po_number,
                ]);

                $uomId = $detail->packagingType?->uom_id ?? $check->uom_id;
                if (!$uomId) {
                    $uomId = \App\Models\Uom::where('symbol', 'pcs')->orWhere('name', 'PCS')->first()?->id;
                }

                $prItem = $pr->items()->create([
                    'item_type'     => 'PACKAGING',
                    'item_model'    => 'PackagingType',
                    'item_id'       => $detail->packaging_type_id,
                    'item_name'     => $detail->packagingType?->package_name ?? '-',
                    'quantity'      => $validated['quantity'],
                    'uom_id'        => $uomId,
                    'required_date' => $validated['required_date'],
                    'supplier_id'   => $validated['supplier_id'] ?? $detail->supplier_id,
                    'note'          => 'PPIC Packaging Check #' . $check->id . ' | PO: ' . $check->purchaseOrder->po_number,
                ]);

                $detail->update(['pr_item_id' => $prItem->id]);
            });

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pengadaan berhasil diajukan. Nomor PR: ' . $prNumber,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Pengadaan berhasil diajukan. Nomor PR: ' . $prNumber);
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function bulkCreatePurchaseRequest(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $validated = $request->validate([
            'detail_ids'    => 'required|array|min:1',
            'detail_ids.*'  => 'exists:t_ppic_packaging_check_detail,id',
            'required_date' => 'required|date',
            'note'          => 'nullable|string',
        ]);

        try {
            $details = PpicPackagingCheckDetail::with('packagingType')
                ->whereIn('id', $validated['detail_ids'])
                ->whereNull('pr_item_id')
                ->get();

            if ($details->isEmpty()) {
                throw new Exception('Tidak ada item yang bisa diajukan.');
            }

            $prNumber = null;

            \Illuminate\Support\Facades\DB::transaction(function () use ($check, $details, $validated, &$prNumber) {
                $prefix = 'PR/' . date('Y/m');
                $last   = \App\Models\PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                    ->orderBy('id', 'desc')->first();
                $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                $pr = \App\Models\PurchaseRequest::create([
                    'request_number' => $prNumber,
                    'request_date'   => now()->toDateString(),
                    'requester_id'   => Auth::id(),
                    'note'           => $validated['note'] ?? 'Pengajuan massal dari PPIC untuk PO ' . $check->purchaseOrder->po_number,
                ]);

                foreach ($details as $detail) {
                    $uomId = $detail->packagingType?->uom_id ?? $check->uom_id;
                    if (!$uomId) {
                        $uomId = \App\Models\Uom::where('symbol', 'pcs')->orWhere('name', 'PCS')->first()?->id;
                    }

                    $prItem = $pr->items()->create([
                        'item_type'     => 'PACKAGING',
                        'item_model'    => 'PackagingType',
                        'item_id'       => $detail->packaging_type_id,
                        'item_name'     => $detail->packagingType?->package_name ?? '-',
                        'quantity'      => $detail->selisih_kekurangan,
                        'uom_id'        => $uomId,
                        'required_date' => $validated['required_date'],
                        'supplier_id'   => $detail->supplier_id,
                        'note'          => 'PPIC Packaging Check #' . $check->id . ' | PO: ' . $check->purchaseOrder->po_number,
                    ]);

                    $detail->update(['pr_item_id' => $prItem->id]);
                }
            });

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => count($details) . ' item berhasil diajukan. Nomor PR: ' . $prNumber,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', count($details) . ' item berhasil diajukan.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function getBatches(Request $request)
    {
        $search  = $request->q;
        $page    = (int) ($request->p ?? 1);
        $ptId    = (int) ($request->ingredient_master_id ?? $request->packaging_type_id);
        $today   = \Carbon\Carbon::today()->toDateString();
        $selectedStockId = $request->selected_stock_id;
        $nextAfter = $request->next_after;

        $query = Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->where('item_id', $ptId);

        if ($nextAfter) {
            $query->where('id', '>', (int) $nextAfter)
                  ->orderBy('qty_available', 'asc')
                  ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                  ->orderBy('expiry_date', 'asc')
                  ->orderBy('date_in', 'asc')
                  ->orderBy('id', 'asc');
        } else {
            $query->orderBy('qty_available', 'asc')
                  ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                  ->orderBy('expiry_date', 'asc')
                  ->orderBy('date_in', 'asc')
                  ->orderBy('id', 'asc');
        }

        if ($search) {
            $query->where(function ($q) use ($search, $selectedStockId) {
                $q->where('batch_number', 'like', "%{$search}%");
                if ($selectedStockId) {
                    $q->orWhere('id', $selectedStockId);
                }
            });
        } elseif ($selectedStockId) {
            $query->orWhere('id', $selectedStockId);
        }

        $results = $nextAfter ? $query->get() : $query->paginate(10);

        $data = $results->map(function ($s) {
            $available = (float) $s->qty_available;
            return [
                'id'   => $s->id,
                'text' => $s->batch_number . ' — Tersedia: ' . (
                    $available == floor($available)
                        ? number_format($available, 0, ',', '.')
                        : rtrim(number_format($available, 3, ',', '.'), '0')
                ) . ' | Exp: ' . ($s->expiry_date ? \Carbon\Carbon::parse($s->expiry_date)->format('d/m/Y') : '-'),
                'qty_available' => $available,
            ];
        });

        if ($nextAfter) {
            return response()->json(['results' => $data]);
        }

        return response()->json([
            'results' => $data,
            'pagination' => [
                'more' => $results->hasMorePages(),
            ],
        ]);
    }

    public function getBatchesForCascade(Request $request)
    {
        $ptId  = (int) ($request->ingredient_master_id ?? $request->packaging_type_id);
        $today = \Carbon\Carbon::today()->toDateString();

        $stocks = Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->where('item_id', $ptId)
            ->where('qty_available', '>', 0)
            ->orderBy('qty_available', 'asc')
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('date_in', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json(
            $stocks->map(fn($s) => [
                'id'            => $s->id,
                'batch_number'  => $s->batch_number,
                'qty_available' => (float) $s->qty_available,
                'expiry_date'   => $s->expiry_date,
            ])
        );
    }

    public function getStockUom(Request $request)
    {
        $stock = Stock::with('uom', 'originalUom', 'convertedUom')->find($request->stock_id);
        if (!$stock) {
            return response()->json([]);
        }

        $options = [
            ['id' => $stock->converted_uom_id ?? $stock->uom_id, 'text' => ($stock->convertedUom ? $stock->convertedUom->symbol : ($stock->uom ? $stock->uom->symbol : '')) . ' (satuan stok)'],
        ];

        if ($stock->original_uom_id && $stock->original_uom_id !== $stock->converted_uom_id) {
            $options[] = ['id' => $stock->original_uom_id, 'text' => ($stock->originalUom ? $stock->originalUom->symbol : '') . ' (satuan asli)'];
        }

        return response()->json($options);
    }

    public function getSuppliers(Request $request)
    {
        $ptId = $request->packaging_type_id;
        $search = $request->q;
        $selectedId = $request->selected_id;

        $query = \App\Models\Supplier::query();

        if ($selectedId) {
            $query->where('id', $selectedId);
        } elseif ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'like', "%{$search}%")
                  ->orWhere('supplier_code', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->limit(20)->get();

        return response()->json(
            $suppliers->map(fn($s) => [
                'id'   => $s->id,
                'text' => $s->full_name ?? $s->supplier_name,
            ])
        );
    }

    public function getPrProgress(Request $request)
    {
        $prItemId = $request->pr_item_id;

        if (!$prItemId) {
            return response()->json(['error' => 'PR Item ID diperlukan'], 400);
        }

        $prItem = \App\Models\PurchaseRequestItem::with([
            'purchaseRequest.requester',
            'uom',
            'supplier',
            'approvedBy',
            'procurementOrderItems.procurementOrder.supplier',
        ])->find($prItemId);

        if (!$prItem) {
            return response()->json(['error' => 'Item PR tidak ditemukan'], 404);
        }

        $pr = $prItem->purchaseRequest;

        $fmt = fn($val) => rtrim(rtrim(number_format((float)$val, 3, ',', '.'), '0'), ',');

        $statusLabel = [
            'Pending'  => 'Menunggu Review',
            'Approved' => 'Disetujui',
            'Partial'  => 'Disetujui Sebagian',
            'Rejected' => 'Ditolak',
            'Hold'     => 'Ditahan',
        ];

        $qcLabel = [
            'Check QC'  => 'Sedang Diperiksa QC',
            'Release'   => 'Lulus QC',
            'Tolak'     => 'Ditolak QC',
            'Karantina' => 'Karantina',
        ];

        // ── Step 1: PR ──
        $step1 = [
            'title'    => 'Permintaan Pembelian (PR) Dibuat',
            'subtitle' => $pr->request_number . ' &nbsp;·&nbsp; ' . $pr->request_date->format('d/m/Y'),
            'detail'   => 'Dibuat oleh: <strong>' . ($pr->requester->name ?? '-') . '</strong>',
            'status'   => 'done',
            'icon'     => 'fa-file-text-o',
        ];

        // ── Step 2: Review Purchasing ──
        $itemStatus  = $prItem->item_status ?? 'Pending';
        $uomSymbol   = $prItem->uom->symbol ?? '';
        $qtyReq      = $fmt($prItem->quantity);
        $qtyApproved = $fmt($prItem->qty_approved ?? $prItem->quantity);

        $step2Detail = match($itemStatus) {
            'Approved' => 'Qty disetujui: <strong>' . $qtyApproved . ' ' . $uomSymbol . '</strong>' .
                          ($prItem->approvedBy ? ' &nbsp;·&nbsp; Oleh: <strong>' . $prItem->approvedBy->name . '</strong>' : '') .
                          ($prItem->approved_at ? ' &nbsp;·&nbsp; ' . $prItem->approved_at->format('d/m/Y') : ''),
            'Partial'  => 'Disetujui sebagian: <strong>' . $qtyApproved . ' ' . $uomSymbol . '</strong> dari ' . $qtyReq . ' ' . $uomSymbol .
                          ($prItem->approvedBy ? ' &nbsp;·&nbsp; Oleh: ' . $prItem->approvedBy->name : ''),
            'Rejected' => 'Alasan: ' . ($prItem->approval_note ?? '-'),
            'Hold'     => 'Catatan: ' . ($prItem->approval_note ?? '-'),
            default    => 'Qty diminta: <strong>' . $qtyReq . ' ' . $uomSymbol . '</strong> &nbsp;·&nbsp; Menunggu review dari Purchasing',
        };

        $step2 = [
            'title'    => 'Review Purchasing',
            'subtitle' => $statusLabel[$itemStatus] ?? $itemStatus,
            'detail'   => $step2Detail,
            'status'   => match($itemStatus) {
                'Approved', 'Partial' => 'done',
                'Rejected'            => 'rejected',
                'Hold'                => 'warning',
                default               => 'pending',
            },
            'icon'     => 'fa-check-circle',
        ];

        // ── Step 3: PO ──
        $poItems = $prItem->procurementOrderItems;
        if ($poItems->isNotEmpty()) {
            $poItem    = $poItems->first();
            $po        = $poItem->procurementOrder;
            $poUom     = $poItem->uom->symbol ?? '';
            $poQty     = $fmt($poItem->quantity);
            $poQtyRcv  = $fmt($poItem->qty_received ?? 0);
            $poStatus  = \App\Models\ProcurementOrder::$statusMap[$po->status]['label'] ?? $po->status;

            $step3 = [
                'title'    => 'Surat Pesanan (PO) Dibuat',
                'subtitle' => $po->po_number . ' &nbsp;·&nbsp; ' . $po->po_date->format('d/m/Y'),
                'detail'   => 'Supplier: <strong>' . ($po->supplier->supplier_name ?? '-') . '</strong>' .
                              ' &nbsp;·&nbsp; Qty pesan: <strong>' . $poQty . ' ' . $poUom . '</strong>' .
                              ' &nbsp;·&nbsp; Diterima: <strong>' . $poQtyRcv . ' ' . $poUom . '</strong>' .
                              ' &nbsp;·&nbsp; Status: <strong>' . $poStatus . '</strong>',
                'status'   => 'done',
                'icon'     => 'fa-shopping-cart',
            ];
        } else {
            $step3 = [
                'title'    => 'Surat Pesanan (PO)',
                'subtitle' => 'Belum dibuat',
                'detail'   => 'Purchasing belum membuat PO untuk item ini',
                'status'   => 'pending',
                'icon'     => 'fa-shopping-cart',
            ];
        }

        // ── Step 3.5: Sedang Dikirim ──
        $step35 = [
            'title'    => 'Sedang Dikirim oleh Supplier',
            'subtitle' => 'Belum dikirim',
            'detail'   => 'Supplier belum mengirimkan barang',
            'status'   => 'pending',
            'icon'     => 'fa-paper-plane',
        ];

        if ($poItems->isNotEmpty()) {
            $poItem = $poItems->first();
            $po     = $poItem->procurementOrder;

            if ($po->status === 'InDelivery' || $po->sent_date) {
                $sentDate = $po->sent_date ? $po->sent_date->format('d/m/Y') : '-';
                $sender   = $po->sender_name ?? '-';
                $note     = $po->delivery_note ?: '-';

                $detail = 'Tanggal kirim: <strong>' . $sentDate . '</strong>' .
                          ' &nbsp;·&nbsp; Pengirim: <strong>' . $sender . '</strong>';

                if ($po->delivery_attachment) {
                    $detail .= ' &nbsp;·&nbsp; <a href="' . asset('storage/' . $po->delivery_attachment) . '" target="_blank" class="text-primary"><i class="fa fa-paperclip"></i> Lampiran</a>';
                }

                $step35 = [
                    'title'    => 'Sedang Dikirim oleh Supplier',
                    'subtitle' => 'Sedang dalam perjalanan',
                    'detail'   => $detail,
                    'status'   => 'done',
                    'icon'     => 'fa-paper-plane',
                ];
            }
        }

        // ── Step 4: Penerimaan Gudang ──
        $step4 = [
            'title'    => 'Penerimaan Gudang',
            'subtitle' => 'Belum diterima',
            'detail'   => 'Barang belum diterima di gudang',
            'status'   => 'pending',
            'icon'     => 'fa-truck',
        ];

        if ($poItems->isNotEmpty()) {
            $po            = $poItems->first()->procurementOrder;
            $goodsReceipts = \App\Models\GoodsReceipt::where('procurement_order_id', $po->id)->get();

            if ($goodsReceipts->isNotEmpty()) {
                $gr        = $goodsReceipts->first();
                $poItem    = $poItems->first();
                $poUom     = $poItem->uom->symbol ?? '';
                $qtyRcvRaw = (float)($poItem->qty_received ?? 0);
                $qtyRcv    = $fmt($qtyRcvRaw);

                if ($qtyRcvRaw > 0) {
                    $grStatusLabel = $gr->status === 'confirmed' ? 'Dikonfirmasi' : 'Draft';
                    $step4 = [
                        'title'    => 'Penerimaan Gudang',
                        'subtitle' => $gr->receipt_number . ' &nbsp;·&nbsp; ' . $gr->received_date->format('d/m/Y'),
                        'detail'   => 'Qty diterima: <strong>' . $qtyRcv . ' ' . $poUom . '</strong>' .
                                      ' &nbsp;·&nbsp; Tujuan: <strong>' . ($gr->destination ?? '-') . '</strong>' .
                                      ' &nbsp;·&nbsp; Status: <strong>' . $grStatusLabel . '</strong>',
                        'status'   => $gr->status === 'confirmed' ? 'done' : 'warning',
                        'icon'     => 'fa-truck',
                    ];
                } else {
                    $step4 = [
                        'title'    => 'Penerimaan Gudang',
                        'subtitle' => 'Masih dalam perjalanan',
                        'detail'   => 'GR sudah dibuat (' . $gr->receipt_number . ') namun barang belum diterima (qty = 0)',
                        'status'   => 'pending',
                        'icon'     => 'fa-truck',
                    ];
                }
            }
        }

        // ── Step 5: QC ──
        $step5 = [
            'title'    => 'Pemeriksaan Kualitas (QC)',
            'subtitle' => 'Belum ada data stok',
            'detail'   => 'Stok belum masuk atau belum diperiksa QC',
            'status'   => 'pending',
            'icon'     => 'fa-flask',
        ];

        if ($poItems->isNotEmpty()) {
            $po     = $poItems->first()->procurementOrder;
            $poItem = $poItems->first();

            $stocks = \App\Models\Stock::where('po_reference', $po->po_number)
                ->where('item_type', 'PackagingType')
                ->where(function($q) use ($poItem, $prItem) {
                    if ($poItem->item_id) {
                        $q->where('item_id', $poItem->item_id);
                    } elseif ($prItem->item_id) {
                        $q->where('item_id', $prItem->item_id);
                    }
                })
                ->with(['uom', 'originalUom'])
                ->get();

            if ($stocks->isNotEmpty()) {
                $stock    = $stocks->first();
                $qcStatus = $stock->status_qc;
                $qcDisp   = $qcLabel[$qcStatus] ?? $qcStatus;
                $uomSym   = $stock->originalUom->symbol ?? $stock->uom->symbol ?? '';
                $qtyDisp  = $fmt($stock->qty_total);

                $step5 = [
                    'title'    => 'Pemeriksaan Kualitas (QC)',
                    'subtitle' => $qcDisp,
                    'detail'   => 'Batch: <strong>' . $stock->batch_number . '</strong>' .
                                  ' &nbsp;·&nbsp; Qty: <strong>' . $qtyDisp . ' ' . $uomSym . '</strong>' .
                                  ($stock->expiry_date ? ' &nbsp;·&nbsp; Kadaluarsa: <strong>' . $stock->expiry_date->format('d/m/Y') . '</strong>' : ''),
                    'status'   => match($qcStatus) {
                        'Release'   => 'done',
                        'Tolak'     => 'rejected',
                        'Karantina' => 'warning',
                        default     => 'pending',
                    },
                    'icon'     => 'fa-flask',
                    'batches'  => $stocks->map(fn($s) => [
                        'batch'   => $s->batch_number,
                        'status'  => $s->status_qc,
                        'label'   => $qcLabel[$s->status_qc] ?? $s->status_qc,
                        'qty'     => $fmt($s->qty_total) . ' ' . ($s->originalUom->symbol ?? $s->uom->symbol ?? ''),
                        'expiry'  => $s->expiry_date ? $s->expiry_date->format('d/m/Y') : '-',
                    ])->toArray(),
                ];
            }
        }

        // ── Step 6: Stok Tersedia ──
        $step6 = [
            'title'    => 'Stok Tersedia di Gudang',
            'subtitle' => 'Belum tersedia',
            'detail'   => 'Stok belum di-release oleh QC',
            'status'   => 'pending',
            'icon'     => 'fa-cubes',
        ];

        if ($poItems->isNotEmpty()) {
            $po     = $poItems->first()->procurementOrder;
            $poItem = $poItems->first();

            $stocks = \App\Models\Stock::where('po_reference', $po->po_number)
                ->where('item_type', 'PackagingType')
                ->where(function($q) use ($poItem, $prItem) {
                    if ($poItem->item_id) {
                        $q->where('item_id', $poItem->item_id);
                    } elseif ($prItem->item_id) {
                        $q->where('item_id', $prItem->item_id);
                    }
                })
                ->where('status_qc', 'Release')
                ->with(['uom', 'originalUom'])
                ->get();

            if ($stocks->isNotEmpty()) {
                $totalAvail = $stocks->sum('qty_available');
                $uomSym     = $stocks->first()->originalUom->symbol ?? $stocks->first()->uom->symbol ?? '';
                $step6 = [
                    'title'    => 'Stok Tersedia di Gudang',
                    'subtitle' => 'Sudah tersedia',
                    'detail'   => 'Total tersedia: <strong>' . $fmt($totalAvail) . ' ' . $uomSym . '</strong>' .
                                  ' dari <strong>' . $stocks->count() . ' batch</strong>',
                    'status'   => 'done',
                    'icon'     => 'fa-cubes',
                ];
            }
        }

        return response()->json([
            'success'    => true,
            'pr_number'  => $pr->request_number,
            'item_name'  => $prItem->item_name,
            'steps'      => [$step1, $step2, $step3, $step35, $step4, $step5, $step6],
        ]);
    }
}
