<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\ProductionItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReserve;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class GudangRuahanController extends Controller
{
    public function __construct(private StockService $stockService) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Stock::with(['uom', 'warehouse'])
                ->byWarehouseCategory('Gudang Ruahan')
                ->orderBy('date_in', 'desc');

            if ($request->filled('date_from')) {
                $query->whereDate('date_in', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('date_in', '<=', $request->date_to);
            }
            if ($request->filled('search') && $request->search['value'] != '') {
                $search = $request->search['value'];
                $query->where(function ($q) use ($search) {
                    $q->where('batch_number', 'like', "%{$search}%")
                      ->orWhereHas('item', function ($iq) use ($search) {
                          $iq->where('name', 'like', "%{$search}%");
                      });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('batch_number_display', fn($s) => $s->batch_number)
                ->addColumn('produk_label', fn($s) => $s->produk_label_no_netto)
                ->addColumn('tanggal_masuk', fn($s) => $s->date_in ? $s->date_in->format('d/m/Y') : '-')
                ->addColumn('expiry_display', fn($s) => $s->expiry_date ? $s->expiry_date->format('m/y') : '-')
                ->addColumn('qty_total_display', fn($s) => fmt_qty($s->qty_total) . ' gr')
                ->addColumn('qty_available_display', fn($s) => fmt_qty($s->qty_available) . ' gr')
                ->addColumn('qty_reserved_display', fn($s) => fmt_qty($s->qty_reserved) . ' gr')
                ->addColumn('action', function ($s) {
                    $showUrl = route('warehouse.gudang-ruahan.show', $s->id);
                    $isExpired = $s->expiry_date && $s->expiry_date->isPast();
                    $canRelease = $s->status_qc === 'Release' && !$isExpired && ($s->qty_available > 0 || $s->qty_reserved > 0);

                    $btn = '<a href="' . $showUrl . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i></a> ';
                    if ($canRelease) {
                        $btn .= '<button type="button" class="btn btn-xs btn-danger btn-keluar" ';
                        $btn .= 'data-stock-id="' . $s->id . '" ';
                        $btn .= 'data-batch="' . $s->batch_number . '" ';
                        $btn .= 'data-item="' . $s->produk_label_no_netto . '" ';
                        $btn .= 'data-qty="' . fmt_qty($s->qty_available) . '" ';
                        $btn .= 'data-qty-reserved="' . fmt_qty($s->qty_reserved) . '" ';
                        $btn .= 'data-uom="gr" ';
                        $btn .= 'data-toggle="modal" data-target="#modalKeluar">';
                        $btn .= '<i class="fa fa-sign-out"></i></button>';
                    }
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Gudang Ruahan - Stok';
        return view('pages.admin.warehouse.gudang_ruahan.index', compact('page'));
    }

    public function create()
    {
        $uomList = Uom::whereIn('symbol', ['gr', 'kg'])->orderBy('name')->get();
        $products = Product::with('brand')->orderBy('name')->get();
        $page = 'Gudang Ruahan - Tambah Stok';
        return view('pages.admin.warehouse.gudang_ruahan.create', compact('uomList', 'products', 'page'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'batch_number'  => 'required|string|max:100|unique:t_stock,batch_number',
            'product_id'    => 'required|exists:m_products,id',
            'qty'           => 'required|numeric|min:0.001',
            'uom_id'        => 'required|exists:m_uom,id',
            'expired_date'  => 'nullable|date_format:Y-m',
        ]);

        $uom = Uom::findOrFail($request->uom_id);
        $qty = (float) $request->qty;
        if (strtolower($uom->symbol ?? '') === 'kg') {
            $grUom = Uom::where('symbol', 'gr')->first();
            if ($grUom) {
                $qty *= 1000;
                $request->merge(['uom_id' => $grUom->id]);
            }
        }

        $expiredDate = null;
        if ($request->filled('expired_date')) {
            $base = Carbon::parse($request->expired_date . '-01');
            $expiredDate = $base->copy()->day(min(now()->day, $base->daysInMonth));
        }

        $warehouse = Warehouse::firstOrCreate(
            ['type' => 'Gudang Ruahan'],
            [
                'wh_name'  => 'Gudang Ruahan',
                'code_wh'  => 'GD-RUAH',
                'type'     => 'Gudang Ruahan',
                'location' => 'Plant',
            ]
        );

        DB::beginTransaction();
        try {
            $stock = Stock::create([
                'warehouse_id'       => $warehouse->id,
                'warehouses_category'=> 'Gudang Ruahan',
                'batch_number'       => $request->batch_number,
                'item_type'          => 'Product',
                'item_id'            => $request->product_id,
                'qty_total'          => $qty,
                'qty_available'      => $qty,
                'qty_reserved'       => 0,
                'uom_id'             => $request->uom_id,
                'date_in'            => now(),
                'expiry_date'        => $expiredDate,
                'status_qc'          => 'Release',
                'created_by'         => Auth::id(),
                'last_updated'       => now(),
            ]);

            $stock->movements()->create([
                'movement_type'    => 'Masuk',
                'warehouse_id'     => $warehouse->id,
                'batch_number'     => $stock->batch_number,
                'qty_change'       => $qty,
                'original_qty'     => $qty,
                'converted_qty'    => $qty,
                'transaction_date' => now(),
                'reference_no'     => 'MANUAL/' . $stock->id,
                'notes'            => 'Tambah stok manual',
                'created_by'       => Auth::id(),
            ]);

            DB::commit();
            if ($request->ajax() || $request->wantsJson()) {
                session()->flash('success', 'Stok Bulk manual berhasil ditambahkan.');
                return response()->json([
                    'success'  => true,
                    'message'  => 'Stok Bulk manual berhasil ditambahkan.',
                    'redirect' => route('warehouse.gudang-ruahan.index'),
                ]);
            }
            return redirect()->route('warehouse.gudang-ruahan.index')
                ->with('success', 'Stok Bulk manual berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menambah stok: ' . $e->getMessage(),
                ], 422);
            }
            return back()->withInput()->with('error', 'Gagal menambah stok: ' . $e->getMessage());
        }
    }

    public function show(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Ruahan', 404);

        $stock->load(['uom', 'warehouse']);
        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();
        $page = 'Gudang Ruahan - Stok';
        return view('pages.admin.warehouse.gudang_ruahan.show', compact('stock', 'movements', 'activeReserves', 'page'));
    }

    public function pengeluaran(Request $request)
    {
        if ($request->ajax()) {
            $query = StockMovement::with(['stock.uom', 'creator'])
                ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Ruahan'))
                ->where('movement_type', 'Keluar')
                ->orderBy('transaction_date', 'desc')
                ->orderBy('created_at', 'desc');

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
                      ->orWhereHas('creator', function ($cq) use ($search) {
                          $cq->where('name', 'like', "%{$search}%");
                      });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('batch_number_display', fn($m) => $m->batch_number ?? '-')
                ->addColumn('produk_label', fn($m) => $m->stock?->produk_label_no_netto ?? '-')
                ->addColumn('qty_out_display', fn($m) => fmt_qty(abs($m->converted_qty)) . ' gr')
                ->addColumn('reference_no_display', fn($m) => $m->reference_no ?? '-')
                ->addColumn('tanggal_keluar', fn($m) => $m->transaction_date ? $m->transaction_date->format('d/m/Y') : '-')
                ->addColumn('creator_name', fn($m) => optional($m->creator)->name ?? '-')
                ->addColumn('notes_display', fn($m) => $m->notes ?? '-')
                ->addColumn('action', function ($m) {
                    $editUrl = route('warehouse.gudang-ruahan.pengeluaran.edit', $m);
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
                ->rawColumns(['action'])
                ->make(true);
        }

        $reserves = StockReserve::with(['stock.uom', 'requester'])
            ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Ruahan'))
            ->where('status', 'Pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stocks = Stock::with(['uom'])
            ->byWarehouseCategory('Gudang Ruahan')
            ->release()
            ->orderBy('batch_number')
            ->get();

        $page = 'Gudang Ruahan - Pengeluaran';
        return view('pages.admin.warehouse.gudang_ruahan.pengeluaran', compact('reserves', 'stocks', 'page'));
    }

    public function editPengeluaran(StockMovement $movement)
    {
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Ruahan', 404);

        $movement->load(['stock.uom', 'creator']);
        $page = 'Gudang Ruahan - Edit Pengeluaran';
        return view('pages.admin.warehouse.gudang_ruahan.edit_pengeluaran', compact('movement', 'page'));
    }

    public function updatePengeluaran(Request $request, StockMovement $movement)
    {
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Ruahan', 404);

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

                $ratio = $movement->original_qty && $oldQty > 0 ? $movement->original_qty / $oldQty : null;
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

        return redirect()->route('warehouse.gudang-ruahan.pengeluaran')
            ->with('success', 'Data pengeluaran berhasil diperbarui.');
    }

    public function destroyPengeluaran(StockMovement $movement)
    {
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_unless($movement->stock && $movement->stock->warehouses_category === 'Gudang Ruahan', 404);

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

        return redirect()->route('warehouse.gudang-ruahan.pengeluaran')
            ->with('success', 'Data pengeluaran berhasil dihapus dan stok dikembalikan.');
    }

    public function prosesKeluar(Request $request)
    {
        $request->validate([
            'mode'             => 'required|in:reserve,direct',
            'notes'            => 'nullable|string|max:1000',
            'reserves'                => 'required_if:mode,reserve|array|min:1',
            'reserves.*.reserve_id'   => 'required_if:mode,reserve|exists:t_stock_reserve,id',
            'reserves.*.qty'          => 'required_if:mode,reserve|numeric|min:0.001',
            'stock_id' => 'required_if:mode,direct|nullable|exists:t_stock,id',
            'qty'      => 'required_if:mode,direct|nullable|numeric|min:0.001',
            'reference_no' => 'nullable|string|max:255',
        ]);

        $userId = Auth::id();
        $notes  = $request->notes;

        try {
            if ($request->mode === 'reserve') {
                DB::transaction(function () use ($request, $userId, $notes) {
                    foreach ($request->reserves as $item) {
                        $reserve = StockReserve::findOrFail($item['reserve_id']);
                        $ref = $reserve->reference_no ?? '';
                        $this->stockService->releaseStock(
                            $reserve,
                            (float) $item['qty'],
                            $ref,
                            $userId,
                            $notes
                        );
                    }
                });
            } else {
                $stock = Stock::findOrFail($request->stock_id);
                $this->stockService->directRelease(
                    $stock,
                    (float) $request->qty,
                    $request->reference_no ?? 'DIRECT-' . $stock->id,
                    $userId,
                    $notes
                );
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Pengeluaran stok berhasil diproses.']);
            }
            return redirect()->route('warehouse.gudang-ruahan.pengeluaran')
                ->with('success', 'Pengeluaran stok berhasil diproses.');
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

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
                'id'           => $r->id,
                'qty'          => (float) $r->qty_number,
                'reference_no' => $r->reference_no ?? '-',
                'product_name' => $r->referensi_product ?: ($r->reference_no ?? '-'),
                'requester'    => $r->requester ? $r->requester->name : '-',
                'created_at'   => $r->created_at->format('d/m/Y H:i'),
            ]);

        return response()->json($reserves);
    }

 
}
