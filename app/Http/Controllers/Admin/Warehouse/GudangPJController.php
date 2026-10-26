<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Helpers\BatchCodeGenerator;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\IngredientsTechnical;
use App\Models\Product;
use App\Models\ProductionItem;
use App\Models\SekunderBox;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReserve;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Services\SekunderBoxReturnService;
use App\Services\SekunderBoxStockService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class GudangPJController extends Controller
{
    public function __construct(
        private StockService $stockService,
        private SekunderBoxStockService $sekunderStock,
        private SekunderBoxReturnService $sekunderReturn,
    ) {}

    /**
     * Daftar stok Gudang Produk Jadi dengan filter.
     * Requirements: 1.2, 10.1
     */
    public function index(Request $request)
    {
        // NOTE: Stock::item() dinamis per item_type sehingga tidak aman untuk
        // eager-load koleksi campuran (IngredientsTechnical + FinishGoodItem).
        // Eager-load relasi spesifik agar tidak crash:
        // "Call to undefined relationship [production] on IngredientsTechnical".
        $query = Stock::with([
                'uom',
                'warehouse',
                'qcFinishGoods',
                'ingredientTechnical',
                'productionItem.production.product.brand',
                'productionItem.production.uom',
                'sekunderBoxes' => fn ($q) => $q
                    ->select(['stock_id', 'total_units'])
                    ->where('warehouse_status', 'diterima')
                    ->whereRaw('total_units > outgoing_quantity'),
            ])
            ->byWarehouseCategory('Gudang Produk Jadi');

        if ($request->filled('status_qc')) {
            $query->where('status_qc', $request->status_qc);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date_in', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date_in', '<=', $request->date_to);
        }

        // Kecuali user secara eksplisit minta lihat stok habis
        $showHabis = $request->input('show_habis', '0') === '1';
        if (!$showHabis) {
            $query->where(function ($q) {
                $q->where('qty_total', '>', 0)
                  ->orWhere('qty_reserved', '>', 0);
            });
        }

        if ($request->ajax()) {
            try {
                // Search global per-kata (token): setiap kata harus cocok di salah satu
                // kolom (batch, produk, brand, batch produksi, atau netto+uom).
                // Token-based agar frasa lintas kolom seperti "KANAK Baby" tetap ketemu.
                $search = trim((string) $request->input('search.value'));
                if ($search !== '') {
                    $tokens = array_filter(preg_split('/\s+/', $search), fn ($t) => $t !== '');
                    foreach ($tokens as $token) {
                        $like = "%{$token}%";
                        $query->where(function ($q) use ($like, $token) {
                            $q->where('batch_number', 'like', $like)
                              // Stok lama manual (IngredientsTechnical)
                              ->orWhereHas('ingredientTechnical', function ($iq) use ($like) {
                                  $iq->where('ingredient_name', 'like', $like);
                              })
                              // Stok finish-good dari sekunder (ProductionItem)
                              ->orWhereHas('productionItem', function ($iq) use ($like) {
                                  $iq->where('batch_no', 'like', $like);
                              })
                              ->orWhereHas('productionItem.production.product', function ($pq) use ($like) {
                                  $pq->where('name', 'like', $like);
                              })
                              ->orWhereHas('productionItem.production.product.brand', function ($bq) use ($like) {
                                  $bq->where('brand_name', 'like', $like);
                              })
                              // Netto + uom (contoh: "60ml") sesuai label produk
                              ->orWhereHas('productionItem.production', function ($pq) use ($like) {
                                  $pq->whereRaw(
                                      "CONCAT(CASE WHEN netto = FLOOR(netto) THEN CAST(netto AS UNSIGNED) ELSE CAST(netto AS CHAR) END, COALESCE((SELECT symbol FROM m_uom WHERE m_uom.id = t_production.uom_id), '')) LIKE ?",
                                      [$like]
                                  );
                              });
                        });
                    }
                }

                $query->orderBy('date_in', 'desc')->orderBy('created_at', 'desc');

                return DataTables::of($query)
                    ->addIndexColumn()
                    ->addColumn('batch_number_display', function ($stock) {
                        $isExpired = $stock->expiry_date && $stock->expiry_date->isPast();
                        $html = e($stock->batch_number);
                        if ($isExpired) {
                            $html .= ' <span class="label label-danger">KADALUWARSA</span>';
                        }
                        return $html;
                    })
                    ->addColumn('produk_display', fn ($stock) => html_entity_decode($stock->produk_label ?? '-', ENT_QUOTES, 'UTF-8'))
                    ->addColumn('date_in_display', fn ($stock) => $stock->date_in ? $stock->date_in->format('d/m/Y') : '-')
                    ->addColumn('expiry_date_display', function ($stock) {
                        if (!$stock->expiry_date) {
                            return '-';
                        }

                        $daysLeft  = now()->startOfDay()->diffInDays($stock->expiry_date, false);
                        $isExpired = $daysLeft < 0;

                        // Format "mmm yyyy" (singkatan bulan Indonesia)
                        $bulanAbbr = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                        $html = $bulanAbbr[$stock->expiry_date->month - 1] . ' ' . $stock->expiry_date->year;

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
                    ->addColumn('qty_total_display', fn ($stock) => fmt_qty($stock->qty_total) . ' ' . uom_lowest_label($stock->uom))
                    ->addColumn('qty_available_display', function ($stock) {
                        $html = fmt_qty($stock->qty_available);
                        if ($stock->qty_available <= 0 && $stock->canReleaseManually()) {
                            $html .= ' <span class="label label-danger">STOK HABIS</span>';
                        }
                        return $html;
                    })
                    ->addColumn('box_qty_display', function ($stock) {
                        if ($stock->item_type !== 'FinishGoodItem') {
                            return '-';
                        }

                        // Kelompokkan dus yang qty pcs per-duusnya sama,
                        // misal: "5 Dus (@100 pcs), 1 Dus (@50 pcs)".
                        $groups = $stock->sekunderBoxes
                            ->groupBy('total_units')
                            ->map(fn ($boxes) => [
                                'units_per_box' => (float) $boxes->first()->total_units,
                                'jml_dus'       => $boxes->count(),
                            ])
                            ->sortByDesc('units_per_box')
                            ->values();

                        if ($groups->isEmpty()) {
                            return '-';
                        }

                        return $groups
                            ->map(fn ($g) => fmt_qty($g['jml_dus']) . ' Dus (@' . fmt_qty($g['units_per_box']) . ' pcs)')
                            ->implode(', ');
                    })
                    ->addColumn('status_qc_display', function ($stock) {
                        $qcStatus = $stock->qc_status_display;
                        $badgeMap = [
                            'Release'   => 'success',
                            'Check QC'  => 'warning',
                            'Tolak'     => 'danger',
                            'Karantina' => 'info',
                        ];
                        $badge = $badgeMap[$qcStatus] ?? 'default';
                        return '<span class="label label-' . $badge . '">' . e($qcStatus) . '</span>';
                    })
                    ->addColumn('action', function ($stock) {
                        $btn = '';

                        if (auth()->user()->can('gudang-pj.stock.view')) {
                            $btn .= '<a href="' . route('warehouse.gudang-pj.show', $stock) . '" class="btn btn-xs btn-info" title="Detail">';
                            $btn .= '<i class="fa fa-eye"></i></a> ';
                        }

                        if (auth()->user()->can('gudang-pj.stock.edit')) {
                            $btn .= '<a href="' . route('warehouse.gudang-pj.edit', $stock) . '" class="btn btn-xs btn-warning" title="Edit">';
                            $btn .= '<i class="fa fa-pencil"></i></a> ';
                        }

                        if ($stock->item_type === 'FinishGoodItem' && auth()->user()->can('gudang-pj.release')) {
                            $btn .= '<a href="' . route('warehouse.gudang-pj.keluar-dus.page', $stock) . '" class="btn btn-xs btn-danger" title="Pengeluaran">';
                            $btn .= '<i class="fa fa-sign-out"></i></a> ';
                            $btn .= '<a href="' . route('warehouse.gudang-pj.retur-dus.page', $stock) . '" class="btn btn-xs btn-warning" title="Retur ke Sekunder">';
                            $btn .= '<i class="fa fa-undo"></i></a>';
                        }

                        return $btn;
                    })
                    ->rawColumns(['batch_number_display', 'expiry_date_display', 'status_qc_display', 'action'])
                    ->make(true);
            } catch (\Exception $e) {
                \Log::error('GudangPJController index error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }

        $page = 'Gudang Produk Jadi - Stok';

        return view('pages.admin.warehouse.gudang_pj.index', compact('page'));
    }

    /**
     * Form penerimaan produk jadi baru.
     * Requirements: 10.1, 10.2
     */
    public function create()
    {
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $defaultWarehouseId = Warehouse::where('wh_name', 'like', '%Gudang Jadi%')->value('id');
        $selectedProduct = Product::with('brand')->find(old('item_id'));
        $page = 'Gudang Produk Jadi - Penerimaan';

        return view('pages.admin.warehouse.gudang_pj.create', compact('uoms', 'warehouses', 'defaultWarehouseId', 'selectedProduct', 'page'));
    }

    /**
     * Pencarian produk (m_products) untuk select2 AJAX, 20 data per halaman.
     */
    public function searchProducts(Request $request)
    {
        $search = trim((string) $request->get('search', $request->get('q', '')));
        $page   = max(1, (int) $request->get('page', 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $query = Product::with('brand')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku_code', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($b) => $b->where('brand_name', 'like', "%{$search}%"));
            });
        }

        $total   = $query->count();
        $results = $query->skip($offset)->take($limit)->get();

        return response()->json([
            'results' => $results->map(function ($product) {
                $brand = optional($product->brand)->brand_name;

                return [
                    'id'   => $product->id,
                    'text' => trim(($brand ? $brand . ' ' : '') . $product->name),
                ];
            }),
            'pagination' => [
                'more' => ($offset + $limit) < $total,
            ],
        ]);
    }

    /**
     * Preview nomor batch PJ berikutnya (format PJ{MMYY}-{NNN}).
     */
    public function previewBatch(Request $request)
    {
        $request->validate([
            'date_in' => 'nullable|date',
        ]);

        $dateIn = $request->filled('date_in') ? Carbon::parse($request->date_in) : now();
        $batchNumbers = app(BatchCodeGenerator::class)->generate('PJ', 1, $dateIn);

        return response()->json(['batch_numbers' => $batchNumbers]);
    }

    /**
     * Simpan penerimaan produk jadi baru.
     *
     * - batch_number diisi otomatis dari previewBatch (PJ{MMYY}-{NNN}), bisa diedit
     * - Validasi duplikasi batch di Gudang Produk Jadi
     * - Jika duplikat, tampilkan warning dan minta konfirmasi via confirm_duplicate
     * - Buat Stock dan StockMovement langsung via DB::transaction
     * - Set warehouses_category = 'Gudang Produk Jadi' otomatis
     * - status_qc dari pilihan user; qty_available = qty_total saat Release
     *
     * Requirements: 10.1, 10.2, 10.3, 10.4, 10.5
     */
    public function store(Request $request)
    {
        $request->validate([
            'batch_number'     => 'required|string|max:100',
            'item_id'          => 'required|exists:m_products,id',
            'warehouse_id'     => 'required|exists:m_warehouse,id',
            'uom_id'           => 'required|exists:m_uom,id',
            'date_in'          => 'required|date',
            'expiry_date'      => 'nullable|date|after_or_equal:date_in',
            'qty_total'        => 'required|numeric|min:0.001',
            'status_qc'        => 'required|in:Check QC,Release',
            'note'             => 'nullable|string',
            'confirm_duplicate'=> 'nullable|boolean',
        ]);

        $batchNumber = trim($request->batch_number);
        $statusQc    = $request->status_qc;

        // Cek duplikasi batch_number di Gudang Produk Jadi (Req 10.5)
        $duplicate = Stock::where('batch_number', $batchNumber)
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->exists();

        if ($duplicate && !$request->boolean('confirm_duplicate')) {
            $message = "Nomor batch produksi '{$batchNumber}' sudah ada di Gudang Produk Jadi. Apakah Anda yakin ingin menyimpan duplikasi ini?";

            if ($request->expectsJson()) {
                return response()->json([
                    'success'   => false,
                    'duplicate' => true,
                    'message'   => $message,
                ], 422);
            }

            return back()
                ->withInput()
                ->with('warning_duplicate', $message);
        }

        $userId = Auth::id();

        try {
            DB::transaction(function () use ($request, $batchNumber, $userId, $statusQc) {
                $dateIn   = Carbon::parse($request->date_in);
                $qtyTotal = (float) $request->qty_total;

                // Buat Stock (Req 10.2, 10.3)
                $stock = Stock::create([
                    'batch_number'        => $batchNumber,
                    'item_type'           => 'FinishGoodItem',
                    'item_id'             => $request->item_id,
                    'supplier_id'         => null,
                    'warehouse_id'        => $request->warehouse_id,
                    'warehouses_category' => 'Gudang Produk Jadi',
                    'item_category'       => null,
                    'uom_id'              => $request->uom_id,
                    'date_in'             => $dateIn->toDateString(),
                    'expiry_date'         => $request->filled('expiry_date')
                                                ? Carbon::parse($request->expiry_date)->toDateString()
                                                : null,
                    'qty_total'           => $qtyTotal,
                    'qty_available'       => $statusQc === 'Release' ? $qtyTotal : 0,
                    'qty_reserved'        => 0,
                    'status_qc'           => $statusQc,
                    'po_reference'        => null,
                    'note'                => $request->note,
                    'last_updated'        => now(),
                    'created_by'          => $userId,
                ]);

                // Buat StockMovement 'Masuk' (Req 10.4)
                StockMovement::create([
                    'stock_id'         => $stock->id,
                    'transaction_date' => $dateIn->toDateString(),
                    'batch_number'     => $batchNumber,
                    'movement_type'    => 'Masuk',
                    'qty_change'       => $qtyTotal,
                    'reference_no'     => null,
                    'notes'            => $request->note,
                    'created_by'       => $userId,
                ]);
            });

            $message = "Produk jadi dengan batch '{$batchNumber}' berhasil disimpan.";

            if ($request->expectsJson()) {
                return response()->json([
                    'success'  => true,
                    'message'  => $message,
                    'redirect' => route('warehouse.gudang-pj.index'),
                ]);
            }

            return redirect()->route('warehouse.gudang-pj.index')->with('success', $message);
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan: ' . $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    /**
     * Form edit stok produk jadi.
     */
    public function edit(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        // Jangan eager-load 'item': relasinya dinamis per item_type, dan eager load
        // membangun relasi di instance kosong (item_type null) -> salah tabel.
        $uoms       = Uom::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('wh_name')->get();
        $page = 'Gudang Produk Jadi - Edit Stok';
        return view('pages.admin.warehouse.gudang_pj.edit', compact('stock', 'uoms', 'warehouses', 'page'));
    }

    /**
     * Simpan perubahan stok produk jadi.
     */
    public function update(Request $request, Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $request->validate([
            'batch_number' => 'required|string|max:100',
            'warehouse_id' => 'required|exists:m_warehouse,id',
            'uom_id'       => 'required|exists:m_uom,id',
            'date_in'      => 'required|date',
            'expiry_date'  => 'nullable|date|after_or_equal:date_in',
            'qty_total'    => 'required|numeric|min:0',
            'status_qc'    => 'required|in:Check QC,Release',
            'note'         => 'nullable|string',
        ]);

        $userId = Auth::id();
        $statusQc = $request->status_qc;

        try {
            DB::transaction(function () use ($request, $stock, $userId, $statusQc) {
                /** @var Stock $locked */
                $locked   = Stock::lockForUpdate()->findOrFail($stock->id);
                $oldTotal = (float) $locked->qty_total;
                $newTotal = (float) $request->qty_total;
                $reserved = (float) $locked->qty_reserved;

                if ($newTotal < $reserved) {
                    throw new \Exception('Qty Total tidak boleh lebih kecil dari Qty Reserved (' . fmt_qty($reserved) . ').');
                }

                $delta = $newTotal - $oldTotal;

                $locked->batch_number = trim($request->batch_number);
                $locked->warehouse_id = $request->warehouse_id;
                $locked->uom_id       = $request->uom_id;
                $locked->date_in      = $request->date_in;
                $locked->expiry_date  = $request->expiry_date ?: null;
                $locked->qty_total    = $newTotal;
                // Qty Tersedia = Qty Total - Qty Reserved, hanya saat status Release.
                $locked->qty_available = $statusQc === 'Release' ? ($newTotal - $reserved) : 0;
                $locked->status_qc    = $statusQc;
                if ($delta != 0) {
                    $locked->original_qty  = (float) $locked->original_qty + $delta;
                    $locked->converted_qty = (float) $locked->converted_qty + $delta;
                }
                $locked->note         = $request->note;
                $locked->last_updated = now();
                $locked->save();

                // Catat movement penyesuaian agar total movement tetap = qty_total
                if ($delta != 0) {
                    StockMovement::create([
                        'stock_id'         => $locked->id,
                        'transaction_date' => now()->toDateString(),
                        'batch_number'     => $locked->batch_number,
                        'movement_type'    => 'Penyesuaian',
                        'qty_change'       => $delta,
                        'original_uom_id'  => $locked->original_uom_id ?? $locked->uom_id,
                        'converted_uom_id' => $locked->converted_uom_id ?? $locked->uom_id,
                        'original_qty'     => $delta,
                        'converted_qty'    => $delta,
                        'reference_no'     => null,
                        'notes'            => 'Penyesuaian manual qty total: ' . fmt_qty($oldTotal) . ' → ' . fmt_qty($newTotal),
                        'created_by'       => $userId,
                    ]);
                }
            });
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan: ' . $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }

        $message = 'Data stok berhasil diperbarui.';

        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'message'  => $message,
                'redirect' => route('warehouse.gudang-pj.show', $stock),
            ]);
        }

        return redirect()->route('warehouse.gudang-pj.show', $stock)->with('success', $message);
    }

    /**
     * Hapus stok produk jadi (soft delete) - data tidak benar-benar terhapus.
     */
    public function destroy(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $batchNumber = $stock->batch_number;

        // Soft delete - data tidak benar-benar terhapus, hanya ditandai deleted_at.
        // Movements, reserves, dan COA tetap ada untuk audit trail (sama seperti Gudang BB/BK).
        $stock->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Stok batch {$batchNumber} berhasil dihapus.",
            ]);
        }

        return redirect()->route('warehouse.gudang-pj.index')
            ->with('success', "Stok batch {$batchNumber} berhasil dihapus.");
    }

    public function receiving(Request $request)
    {
        if ($request->ajax() || $request->expectsJson() || $request->input('draw')) {
            return $this->receivingData($request);
        }

        $hasItems = ProductionItem::whereHas('sekunderJob.boxes', fn ($q) => $q
            ->where('warehouse_status', 'dikirim')
            ->whereNull('stock_id')
        )->exists();

        $page = 'Gudang Produk Jadi - Penerimaan';
        return view('pages.admin.warehouse.gudang_pj.receiving', compact('hasItems', 'page'));
    }

    /**
     * Data serverSide untuk Yajra DataTables (daftar penerimaan Gudang Produk Jadi).
     */
    protected function receivingData(Request $request)
    {
        $fmtQty = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $query = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'sekunderJob.boxes' => fn ($q) => $q
                ->where('warehouse_status', 'dikirim')
                ->whereNull('stock_id')
                ->orderBy('box_number'),
        ])
            ->whereHas('sekunderJob.boxes', fn ($q) => $q
                ->where('warehouse_status', 'dikirim')
                ->whereNull('stock_id')
            )
            ->orderBy('batch_no');

        // Search token-based: setiap kata harus cocok di batch / nama produk / brand.
        $search = trim((string) $request->input('search.value'));
        if ($search !== '') {
            $tokens = array_filter(preg_split('/\s+/', $search), fn ($t) => $t !== '');
            foreach ($tokens as $token) {
                $like = "%{$token}%";
                $query->where(function ($q) use ($like) {
                    $q->where('batch_no', 'like', $like)
                        ->orWhereHas('production.product', fn ($pq) => $pq->where('name', 'like', $like))
                        ->orWhereHas('production.product.brand', fn ($bq) => $bq->where('brand_name', 'like', $like));
                });
            }
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('batch_no_display', fn ($row) => '<strong>' . e($row->batch_no) . '</strong>')
            ->addColumn('produk_display', function ($row) use ($fmtQty) {
                $prod = $row->production;
                $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
                $nettoVal = $prod?->netto;
                $nettoFmt = ($nettoVal === null || $nettoVal === '') ? '' : $fmtQty($nettoVal);
                return '<strong>' . e($namaProduk) . '</strong>' . ($nettoFmt ? ' ' . $nettoFmt . ' ' . e($prod?->uom?->symbol ?? '') : '');
            })
            ->addColumn('jumlah_dus_display', function ($row) {
                $boxes = $row->sekunderJob ? $row->sekunderJob->boxes : collect();
                return '<strong>' . $boxes->count() . '</strong> dus';
            })
            ->addColumn('total_qty_display', function ($row) {
                $boxes = $row->sekunderJob ? $row->sekunderJob->boxes : collect();
                return number_format((float) $boxes->sum('total_units'), 0, ',', '.') . ' pcs';
            })
            ->addColumn('action', function ($row) {
                $url = route('warehouse.gudang-pj.receiving.detail', $row);
                return '<a href="' . $url . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i> Detail</a>';
            })
            ->rawColumns(['batch_no_display', 'produk_display', 'jumlah_dus_display', 'total_qty_display', 'action'])
            ->make(true);
    }

    public function receivingDetail(ProductionItem $item)
    {
        $boxes = SekunderBox::with('creator')
            ->where('production_item_id', $item->id)
            ->where('warehouse_status', 'dikirim')
            ->whereNull('stock_id')
            ->orderBy('box_number')
            ->get();

        // Dus terakhir baru saja diterima (terimaBox → back ke sini):
        // alihkan ke daftar penerimaan, bukan 404.
        if ($boxes->isEmpty()) {
            return redirect()->route('warehouse.gudang-pj.receiving')
                ->with('success', "Tidak ada dus batch {$item->batch_no} yang menunggu penerimaan.");
        }

        $page = 'Gudang Produk Jadi - Detail Penerimaan';
        return view('pages.admin.warehouse.gudang_pj.receiving_detail', compact('item', 'boxes', 'page'));
    }

    public function terimaBox(Request $request, SekunderBox $box)
    {
        // Submit ganda / refresh setelah terima: dus sudah tidak berstatus
        // dikirim → alihkan ke daftar, bukan 404.
        if ($box->warehouse_status !== 'dikirim') {
            return redirect()->route('warehouse.gudang-pj.receiving')
                ->with('success', 'Dus ' . ($box->box_code ?? $box->box_number) . ' sudah diterima sebelumnya.');
        }

        try {
            DB::transaction(function () use ($box) {
                $locked = SekunderBox::lockForUpdate()->findOrFail($box->id);

                if ($locked->warehouse_status !== 'dikirim') {
                    throw new \Exception('Dus sudah tidak berstatus dikirim.');
                }
                if ($locked->needs_reprint) {
                    throw new \Exception('Label dus sudah berubah. Minta PPIC print ulang sebelum diterima.');
                }

                $this->sekunderStock->createStockFromBox($locked);
                $locked->update(['warehouse_status' => 'diterima', 'updated_by' => Auth::id()]);
            });
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', 'Gagal menerima dus: ' . $e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Dus berhasil diterima.']);
        }

        return back()->with('success', 'Dus berhasil diterima.');
    }

    public function terimaBatch(Request $request)
    {
        $request->validate([
            'box_ids'   => 'required|array|min:1',
            'box_ids.*' => 'exists:t_sekunder_boxes,id',
        ]);

        $boxes = SekunderBox::whereIn('id', $request->box_ids)
            ->where('warehouse_status', 'dikirim')
            ->get();

        if ($boxes->isEmpty()) {
            return back()->with('error', 'Tidak ada dus yang dapat diterima.');
        }

        $received = 0;

        try {
            DB::transaction(function () use ($boxes, &$received) {
                foreach ($boxes as $box) {
                    $locked = SekunderBox::lockForUpdate()->findOrFail($box->id);

                    if ($locked->warehouse_status !== 'dikirim') {
                        continue;
                    }
                    if ($locked->needs_reprint) {
                        throw new \Exception(
                            'Dus ' . ($locked->box_code ?? $locked->box_number) .
                            ' wajib dicetak ulang oleh PPIC sebelum diterima.'
                        );
                    }

                    $this->sekunderStock->createStockFromBox($locked);
                    $locked->update(['warehouse_status' => 'diterima', 'updated_by' => Auth::id()]);
                    $received++;
                }
            });
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', 'Gagal menerima dus: ' . $e->getMessage());
        }

        if ($received === 0) {
            return back()->with('error', 'Tidak ada dus yang dapat diterima.');
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $received . ' dus berhasil diterima.']);
        }

        return redirect()->route('warehouse.gudang-pj.receiving')
            ->with('success', $received . ' dus berhasil diterima.');
    }

    /**
     * Detail stok produk jadi + riwayat StockMovement.
     * Requirements: 10.1
     */
    public function show(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);

        $stock->load(['uom', 'warehouse', 'coa']);

        $movements = $stock->movements()
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $activeReserves = $stock->reserves()
            ->where('status', 'Pending')
            ->with('requester')
            ->get();

        $boxes = ($stock->item_type === 'FinishGoodItem')
            ? $this->returnableBoxesQuery($stock)
                ->whereRaw('total_units > outgoing_quantity')
                ->orderBy('box_number')
                ->get(['id', 'box_code', 'box_number', 'total_units', 'outgoing_quantity', 'packaging_type', 'units_per_inner_box', 'inner_box_quantity', 'qc_status', 'warehouse_status', 'remarks'])
            : collect();

        $page = 'Gudang Produk Jadi - Stok';

        return view('pages.admin.warehouse.gudang_pj.show', compact('stock', 'movements', 'activeReserves', 'boxes', 'page'));
    }

    /**
     * Riwayat pengeluaran produk jadi (DataTable server-side).
     */
    public function pengeluaran(Request $request)
    {
        if ($request->ajax()) {
            $query = StockMovement::with(['stock.uom', 'stock.productionItem.production.product', 'stock.productionItem.production.uom', 'creator'])
                ->whereHas('stock', fn($q) => $q->byWarehouseCategory('Gudang Produk Jadi'))
                ->where('movement_type', 'Keluar')
                ->orderBy('transaction_date', 'desc')
                ->orderBy('created_at', 'desc');

            if ($request->filled('product_id')) {
                $query->whereHas('stock', fn($q) => $q->where('item_type', 'FinishGoodItem')
                    ->where('item_id', $request->product_id));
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

            $search = $request->filled('search') && $request->search['value'] != ''
                ? $request->search['value']
                : null;

            return DataTables::of($query)
                // Nonaktifkan global search bawaan Yajra agar pencarian produk/brand
                // tidak digabung (AND) dengan filter kolom lain.
                ->filter(function ($query) use ($search) {
                    if (!$search) {
                        return;
                    }

                    $query->where(function ($q) use ($search) {
                        $q->where('batch_number', 'like', "%{$search}%")
                          ->orWhere('reference_no', 'like', "%{$search}%")
                          ->orWhereHas('creator', fn($cq) => $cq->where('name', 'like', "%{$search}%"))
                          ->orWhereHas('stock', function ($sq) use ($search) {
                              $sq->where('item_type', 'FinishGoodItem')
                                 ->whereIn('item_id', Product::query()
                                     ->where(function ($pq) use ($search) {
                                         $pq->where('name', 'like', "%{$search}%")
                                            ->orWhere('sku_code', 'like', "%{$search}%")
                                            ->orWhereHas('brand', fn($bq) => $bq->where('brand_name', 'like', "%{$search}%"));
                                     })
                                     ->select('id'));
                          });
                    });
                })
                ->addIndexColumn()
                ->addColumn('batch_number_display', fn($movement) => $movement->batch_number ?? '-')
                ->addColumn('produk', function ($movement) {
                    $stock = $movement->stock;
                    return $stock ? e($stock->produk_label) : '-';
                })
                ->addColumn('qty_out_display', function ($movement) {
                    $uom = $movement->stock?->uom;
                    return fmt_qty(abs($movement->converted_qty)) . ' ' . ($uom ? uom_lowest_label($uom) : '');
                })
                ->addColumn('reference_no_display', fn($movement) => $movement->reference_no ?? '-')
                ->addColumn('tanggal_keluar', fn($movement) => $movement->transaction_date ? $movement->transaction_date->format('d/m/Y') : '-')
                ->addColumn('oprator', fn($movement) => optional($movement->creator)->name ?? '-')
                ->addColumn('notes_display', fn($movement) => $movement->notes ?? '-')
                ->addColumn('action', function ($movement) {
                    if ($this->isReturnMovement($movement)) {
                        return '<span class="label label-warning" title="Movement retur dikunci">Retur</span>';
                    }

                    $editUrl = route('warehouse.gudang-pj.pengeluaran.edit', $movement);
                    $canEdit = auth()->user()->can('gudang-pj.release.edit');
                    $canDelete = auth()->user()->can('gudang-pj.release.delete');

                    if (!$canEdit && !$canDelete) {
                        return '-';
                    }

                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    if ($canEdit) {
                        $btn .= '<li><a href="' . $editUrl . '"><i class="fa fa-edit text-warning"></i> Edit</a></li>';
                    }
                    if ($canDelete) {
                        if ($canEdit) {
                            $btn .= '<li role="separator" class="divider"></li>';
                        }
                        $btn .= '<li><a href="#" class="text-danger btn-delete-pengeluaran" data-id="' . $movement->id . '" data-batch="' . e($movement->batch_number ?? '-') . '">';
                        $btn .= '<i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                    }
                    $btn .= '</ul></div>';
                    return $btn;
                })
                ->rawColumns(['produk', 'action'])
                ->make(true);
        }

        $users = \App\Models\User::orderBy('name')->get();

        $page = 'Gudang Produk Jadi - Pengeluaran';

        return view('pages.admin.warehouse.gudang_pj.pengeluaran', compact('page', 'users'));
    }

    /**
     * Form edit pengeluaran produk jadi.
     */
    public function editPengeluaran(StockMovement $movement)
    {
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_if($this->isReturnMovement($movement), 403, 'Movement retur tidak dapat diedit.');

        $stock = $movement->stock;
        abort_unless($stock && $stock->warehouses_category === 'Gudang Produk Jadi', 404);

        $movement->load(['stock.uom', 'stock.warehouse', 'stock.productionItem.production.product', 'creator']);
        $page = 'Gudang Produk Jadi - Edit Pengeluaran';

        return view('pages.admin.warehouse.gudang_pj.edit_pengeluaran', compact('movement', 'page'));
    }

    /**
     * Simpan perubahan pengeluaran produk jadi.
     */
    public function updatePengeluaran(Request $request, StockMovement $movement)
    {
        abort_if($movement->movement_type !== 'Keluar', 404);
        abort_if($this->isReturnMovement($movement), 403, 'Movement retur tidak dapat diedit.');

        $stockCheck = $movement->stock;
        abort_unless($stockCheck && $stockCheck->warehouses_category === 'Gudang Produk Jadi', 404);

        $request->validate([
            'qty'              => 'required|numeric|min:0.001',
            'transaction_date' => 'required|date',
            'reference_no'     => 'nullable|string|max:255',
            'notes'            => 'nullable|string',
        ]);

        try {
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
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'Gagal memperbarui pengeluaran: ' . $e->getMessage());
        }

        return redirect()->route('warehouse.gudang-pj.pengeluaran')
            ->with('success', 'Data pengeluaran produk jadi berhasil diperbarui.');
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
     * Hapus pengeluaran produk jadi (kembalikan stok + hapus movement).
     */
    public function destroyPengeluaran(StockMovement $movement)
    {
        abort_if($movement->movement_type !== 'Keluar', 404);

        if ($this->isReturnMovement($movement)) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Movement retur tidak dapat dihapus. Retur harus dibatalkan dari alur sekunder.',
                ], 422);
            }

            abort(403, 'Movement retur tidak dapat dihapus.');
        }

        $stockCheck = $movement->stock;
        abort_unless($stockCheck && $stockCheck->warehouses_category === 'Gudang Produk Jadi', 404);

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

        return redirect()->route('warehouse.gudang-pj.pengeluaran')
            ->with('success', 'Data pengeluaran berhasil dihapus dan stok dikembalikan.');
    }

    /**
     * Proses pengeluaran stok produk jadi (dari booking atau langsung).
     * Requirements: 10.1
     */
    public function prosesKeluar(Request $request)
    {
        $request->validate([
            'qty'          => 'required|numeric|min:0.001',
            'reference_no' => 'required|string|max:255',
            'reserve_id'   => 'nullable|exists:t_stock_reserve,id',
            'stock_id'     => 'required_without:reserve_id|exists:t_stock,id',
        ]);

        $userId = Auth::id();

        try {
            if ($request->filled('reserve_id')) {
                $reserve = StockReserve::findOrFail($request->reserve_id);
                $this->stockService->releaseStock(
                    $reserve,
                    (float) $request->qty,
                    $request->reference_no,
                    $userId
                );
            } else {
                $stock = Stock::findOrFail($request->stock_id);
                $this->stockService->directRelease(
                    $stock,
                    (float) $request->qty,
                    $request->reference_no,
                    $userId
                );
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Pengeluaran stok berhasil diproses.']);
            }

            return redirect()->route('warehouse.gudang-pj.pengeluaran')
                ->with('success', 'Pengeluaran stok berhasil diproses.');
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Halaman pengeluaran manual per dus.
     * Operator gudang menyebut no dus (mis. "1-4" atau "2,4") lalu tabel dus muncul.
     * Requirements: 10.1
     */
    public function pengeluaranDus(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $stock->load(['uom', 'warehouse', 'productionItem.production.product']);

        $hasBoxes = $stock->sekunderBoxes()->exists();
        $productId = $stock->item_id;

        // Daftar dus tersisa untuk dropdown select2 (all + no dus).
        $availableDus = SekunderBox::where('stock_id', $stock->id)
            ->where('warehouse_status', 'diterima')
            ->whereRaw('total_units > outgoing_quantity')
            ->orderBy('box_number')
            ->get(['box_number', 'total_units', 'outgoing_quantity'])
            ->map(fn ($b) => [
                'box_number'     => (int) $b->box_number,
                'remaining_units' => (float) $b->total_units - (float) $b->outgoing_quantity,
            ])
            ->values();

        $suratJalans = collect();
        if ($productId) {
            $suratJalans = DeliveryNote::with(['items', 'customer'])
                ->whereIn('status', ['draft', 'released'])
                ->whereHas('items', fn($q) => $q->where('product_id', $productId)
                    ->whereRaw('qty > qty_dispatched'))
                ->orderBy('sj_no')
                ->get()
                ->map(function ($sj) use ($productId) {
                    $item = $sj->items->first(fn($i) => (int) $i->product_id === (int) $productId);
                    return [
                        'id'        => $sj->id,
                        'sj_no'     => $sj->sj_no,
                        'customer'  => $sj->customer?->nama_customer ?? '-',
                        'qty_po'    => (float) $item->qty_po,
                        'qty'       => (float) $item->qty,
                        'qty_sisa'  => max((float) $item->qty - (float) $item->qty_dispatched, 0),
                    ];
                });
        }

        $page = 'Gudang Produk Jadi - Pengeluaran Manual' . ($hasBoxes ? ' (Dus)' : ' (Tanpa Dus)');

        return view('pages.admin.warehouse.gudang_pj.keluar_dus', compact('stock', 'page', 'suratJalans', 'hasBoxes', 'availableDus'));
    }

    /**
     * Halaman retur dus dari Gudang Produk Jadi ke sekunder.
     */
    public function returDus(Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $stock->load(['uom', 'warehouse', 'productionItem.production.product']);

        $boxes = $this->returnableBoxesQuery($stock)
            ->with('productionItem.production.product')
            ->orderBy('box_number')
            ->get();

        $page = 'Gudang Produk Jadi - Retur ke Sekunder';

        return view('pages.admin.warehouse.gudang_pj.retur_dus', compact('stock', 'boxes', 'page'));
    }

    /**
     * Proses retur satu dus ke sekunder.
     * Dipakai oleh halaman retur GPJ dan tombol retur di halaman QR.
     */
    public function prosesReturDus(Request $request)
    {
        $request->validate([
            'box_id'   => 'required|exists:t_sekunder_boxes,id',
            'stock_id' => 'nullable|exists:t_stock,id',
            'qty'      => 'required|numeric|min:0.01',
            'reason'   => 'nullable|string|max:500',
        ]);

        $box = SekunderBox::findOrFail($request->box_id);
        $stock = $request->filled('stock_id') ? Stock::findOrFail($request->stock_id) : null;

        if ($stock) {
            abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
            abort_if($stock->item_type !== 'FinishGoodItem', 404);
        }

        try {
            $result = $this->sekunderReturn->returnBox(
                $box,
                (float) $request->qty,
                $stock?->id,
                $request->reason,
                Auth::id()
            );

            $message = $result['full']
                ? 'Dus ' . ($result['box']->box_code ?? $result['box']->box_number) . ' berhasil diretur ke sekunder.'
                : 'Retur sebagian ' . fmt_qty($result['qty']) . ' pcs berhasil. Dus baru ' .
                    ($result['new_box']->box_code ?? '-') . ' dibuat.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'  => true,
                    'message'  => $message,
                    'redirect' => $stock ? route('warehouse.gudang-pj.show', $stock) : null,
                ]);
            }

            if ($stock) {
                return redirect()->route('warehouse.gudang-pj.retur-dus.page', $stock)
                    ->with('success', $message);
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', 'Gagal memproses retur: ' . $e->getMessage());
        }
    }

    /**
     * Query dus yang berpotensi diretur untuk sebuah stok GPJ.
     * stock_id menjadi sumber utama, lalu fallback produk + batch untuk dus lama.
     */
    private function returnableBoxesQuery(Stock $stock)
    {
        return SekunderBox::query()
            ->whereIn('warehouse_status', ['dikirim', 'diterima'])
            ->where(function ($query) use ($stock) {
                // Dus yang sudah tertaut ke stok ini boleh diretur, termasuk
                // dus lama yang statusnya masih dikirim.
                $query->where('stock_id', $stock->id)
                    // Dus lama tanpa stock_id hanya boleh ikut jika sudah
                    // diterima. Dus yang masih dikirim belum masuk stok GPJ,
                    // jadi harus diterima dulu sebelum diretur.
                    ->orWhere(function ($fallback) use ($stock) {
                        $fallback->whereNull('stock_id')
                            ->where('warehouse_status', 'diterima')
                            ->where('batch_number', $stock->batch_number)
                            ->whereHas('productionItem.production', function ($production) use ($stock) {
                                $production->where('product_id', $stock->item_id);
                            });
                    });
            });
    }

    /**
     * Ambil daftar dus yang tersedia untuk pengeluaran manual berdasarkan no dus.
     * Format input: "1-3", "1,3,5", atau kombinasi (sama seperti di sekunder).
     */
    public function getBoxesDus(Request $request, Stock $stock)
    {
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $request->validate([
            'dus' => 'required|string',
        ]);

        $isAll = strtolower(trim($request->dus)) === 'all';
        $boxNumberList = $isAll ? [] : $this->parseNoDusInput($request->dus);

        $query = SekunderBox::where('stock_id', $stock->id)
            ->where('warehouse_status', 'diterima')
            ->whereRaw('total_units > outgoing_quantity');

        if (!$isAll) {
            $query->whereIn('box_number', $boxNumberList);
        }

        $boxes = $query->orderBy('box_number')->get(['id', 'box_code', 'box_number', 'total_units', 'outgoing_quantity']);

        // Info tambahan agar pesan "tidak ada dus cocok" di halaman pengeluaran jelas:
        // daftar no dus yang masih tersedia, dan no dus yang diminta tapi tidak ketemu.
        $availableBoxes = SekunderBox::where('stock_id', $stock->id)
            ->where('warehouse_status', 'diterima')
            ->whereRaw('total_units > outgoing_quantity')
            ->orderBy('box_number')
            ->get(['box_number', 'total_units', 'outgoing_quantity']);

        $availableNumbers = $availableBoxes
            ->pluck('box_number')
            ->map(fn ($v) => (int) $v)
            ->values()
            ->all();

        $matchedNumbers = $boxes->pluck('box_number')->map(fn ($v) => (int) $v)->all();
        $notFound = $isAll ? [] : array_values(array_diff(array_unique($boxNumberList), $matchedNumbers));

        return response()->json([
            'success' => true,
            'boxes'   => $boxes->map(fn ($b) => [
                'id'              => $b->id,
                'box_code'        => $b->box_code,
                'box_number'      => $b->box_number,
                'total_units'     => (float) $b->total_units,
                'remaining_units' => $b->qty_sisa,
            ]),
            'available_box_numbers' => $availableNumbers,
            'not_found'             => $notFound,
        ]);
    }

    /**
     * Proses pengeluaran manual per dus.
     * - Setiap dus hanya boleh dikeluarkan maksimal sesuai sisa (total_units - outgoing_quantity).
     * - Qty penuh (sama dengan sisa): dus lama lunas, warehouse_status menjadi 'dikeluarkan'.
     * - Qty parsial (sebagian): dibuatkan DUS BARU (repacking) sebesar qty keluar
     *   dengan status langsung 'dikeluarkan'; dus lama tetap 'diterima' menyimpan sisa.
     */
    public function prosesKeluarDus(Request $request)
    {
        $request->validate([
            'stock_id'       => 'required|exists:t_stock,id',
            'reference_no'   => 'nullable|string|max:255',
            'surat_jalan_id' => 'nullable|exists:t_delivery_note,id',
            'items'          => 'required|array|min:1',
            'items.*.box_id' => 'required|exists:t_sekunder_boxes,id',
            'items.*.qty'    => 'required|numeric|min:0.001',
        ]);

        $stock = Stock::findOrFail($request->stock_id);
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $userId = Auth::id();
        $referenceNo = trim($request->reference_no) ?: 'DUS-MANUAL';
        $repackCount = 0;

        try {
            DB::transaction(function () use ($request, $stock, $userId, $referenceNo, &$repackCount) {
                $locked = Stock::lockForUpdate()->findOrFail($stock->id);
                $locked->load('productionItem.production.product');

                if (!$locked->canReleaseManually()) {
                    throw new \Exception("Stok tidak dapat dikeluarkan karena hasil QC: {$locked->qc_status_display}.");
                }

                $items = $request->input('items');
                $totalQty = 0;

                foreach ($items as $item) {
                    $box = SekunderBox::lockForUpdate()->findOrFail($item['box_id']);

                    if ((int) $box->stock_id !== (int) $locked->id) {
                        throw new \Exception("Dus {$box->box_code} bukan milik stok ini.");
                    }

                    if ($box->warehouse_status !== 'diterima') {
                        throw new \Exception("Dus {$box->box_code} tidak dalam status diterima.");
                    }

                    $qty = (float) $item['qty'];
                    $sisa = $box->qty_sisa;
                    if ($qty > $sisa) {
                        throw new \Exception("Qty keluar dus {$box->box_code} melebihi sisa ({$sisa} pcs).");
                    }

                    $totalQty += $qty;
                }

                if ($totalQty > $locked->qty_available) {
                    throw new \Exception("Total qty ({$totalQty}) melebihi stok tersedia ({$locked->qty_available}).");
                }

                // ─── Realisasi atas Surat Jalan (jika dipilih) ───
                $sj = null;
                $sjItem = null;
                if ($request->filled('surat_jalan_id')) {
                    $sj = DeliveryNote::lockForUpdate()->with('items')->find($request->surat_jalan_id);
                    if (!$sj) {
                        throw new \Exception('Surat jalan tidak ditemukan.');
                    }

                    $productId = $locked->productionItem?->production?->product_id;
                    $sjItem = $sj->items->first(fn($i) => (int) $i->product_id === (int) $productId);

                    if (!$sjItem) {
                        throw new \Exception("Surat Jalan {$sj->sj_no} tidak memuat produk stok ini.");
                    }

                    $sjRemaining = (float) $sjItem->qty - (float) $sjItem->qty_dispatched;
                    if ($totalQty > $sjRemaining) {
                        throw new \Exception("Qty keluar ({$totalQty}) melebihi sisa Surat Jalan {$sj->sj_no} ({$sjRemaining} pcs).");
                    }

                    $referenceNo = $sj->sj_no;
                }

                // Nomor dus berikutnya untuk dus baru hasil repacking.
                $nextNo = ((int) SekunderBox::where('stock_id', $locked->id)->max('box_number')) + 1;
                $repackCount = 0;

                foreach ($items as $item) {
                    $box = SekunderBox::findOrFail($item['box_id']);
                    $qty = (float) $item['qty'];
                    $sisaBefore = $box->qty_sisa;

                    // Parsial (sisa > toleransi pembulatan): pecah ke dus baru (repacking).
                    // Dus baru langsung keluar, dus lama menyimpan sisa.
                    $newBox = null;
                    if (($sisaBefore - $qty) > 0.005) {
                        $newBox = $this->createRepackBox($box, $qty, $nextNo, $userId);
                        $nextNo++;
                    }

                    $box->outgoing_quantity = (float) $box->outgoing_quantity + $qty;
                    if ($box->qty_sisa <= 0) {
                        $box->warehouse_status = 'dikeluarkan';
                    }
                    $box->updated_by = $userId;
                    $box->save();

                    if ($newBox) {
                        $repackCount++;
                    }

                    StockMovement::create([
                        'stock_id'         => $locked->id,
                        'transaction_date' => now()->toDateString(),
                        'batch_number'     => $locked->batch_number,
                        'movement_type'    => 'Keluar',
                        'qty_change'       => -$qty,
                        'original_uom_id'  => $locked->uom_id,
                        'converted_uom_id' => $locked->uom_id,
                        'original_qty'     => $qty,
                        'converted_qty'    => $qty,
                        'reference_no'     => $referenceNo,
                        'product_id'       => $locked->productionItem?->production?->product_id,
                        'notes'            => $newBox
                            ? 'Repacking: ' . $box->box_code . ' -> ' . $newBox->box_code . ' | ' . $locked->batch_number
                            : 'Manual Dus: ' . $box->box_code . ' | ' . $locked->batch_number,
                        'created_by'       => $userId,
                        'surat_jalan_id'   => $sj ? $sj->id : null,
                    ]);
                }

                $locked->qty_available -= $totalQty;
                $locked->qty_total -= $totalQty;
                $locked->last_updated = now();
                $locked->save();

                // ─── Perbarui realisasi & status Surat Jalan ───
                if ($sj) {
                    if ($sjItem) {
                        $newDispatched = (float) $sjItem->qty_dispatched + $totalQty;
                        $sjItem->update(['qty_dispatched' => $newDispatched]);
                    }

                    $remaining = $sj->items
                        ->filter(fn($i) => (float) $i->qty > 0)
                        ->sum(fn($i) => max((float) $i->qty - (float) $i->qty_dispatched, 0));

                    $sj->update(['status' => $remaining > 0 ? 'released' : 'sent']);
                }
            });

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Pengeluaran per dus berhasil diproses.' . ($repackCount > 0 ? " {$repackCount} dus baru (repacking) dibuat." : ''), 'repack_count' => $repackCount]);
            }

            return back()->with('success', 'Pengeluaran per dus berhasil diproses.' . ($repackCount > 0 ? " {$repackCount} dus baru (repacking) dibuat." : ''));
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Pengeluaran stok produk jadi tanpa dus (stok input manual), berbasis qty.
     */
    public function prosesKeluarTanpaDus(Request $request)
    {
        $request->validate([
            'stock_id'       => 'required|exists:t_stock,id',
            'qty'            => 'required|numeric|min:0.001',
            'reference_no'   => 'nullable|string|max:255',
            'surat_jalan_id' => 'nullable|exists:t_delivery_note,id',
        ]);

        $stock = Stock::findOrFail($request->stock_id);
        abort_if($stock->warehouses_category !== 'Gudang Produk Jadi', 404);
        abort_if($stock->item_type !== 'FinishGoodItem', 404);

        $userId = Auth::id();
        $qty = (float) $request->qty;
        $referenceNo = trim((string) $request->reference_no) ?: 'TANPA-DUS-MANUAL';

        try {
            DB::transaction(function () use ($request, $stock, $qty, $userId, &$referenceNo) {
                $locked = Stock::lockForUpdate()->findOrFail($stock->id);

                if (! $locked->canReleaseManually()) {
                    throw new \Exception("Stok tidak dapat dikeluarkan karena status QC: {$locked->qc_status_display}.");
                }

                if ($qty > (float) $locked->qty_available) {
                    throw new \Exception("Qty keluar ({$qty}) melebihi stok tersedia ({$locked->qty_available}).");
                }

                $sj = null;
                $sjItem = null;

                if ($request->filled('surat_jalan_id')) {
                    $sj = DeliveryNote::lockForUpdate()->with('items')->find($request->surat_jalan_id);
                    if (! $sj) {
                        throw new \Exception('Surat jalan tidak ditemukan.');
                    }

                    $sjItem = $sj->items->first(fn ($i) => (int) $i->product_id === (int) $locked->item_id);
                    if (! $sjItem) {
                        throw new \Exception("Surat Jalan {$sj->sj_no} tidak memuat produk stok ini.");
                    }

                    $sjRemaining = (float) $sjItem->qty - (float) $sjItem->qty_dispatched;
                    if ($qty > $sjRemaining) {
                        throw new \Exception("Qty keluar ({$qty}) melebihi sisa Surat Jalan {$sj->sj_no} ({$sjRemaining} pcs).");
                    }

                    $referenceNo = $sj->sj_no;
                }

                $this->stockService->directRelease(
                    $locked,
                    $qty,
                    $referenceNo,
                    $userId,
                    'Tanpa Dus: ' . $locked->batch_number
                );

                if ($sj && $sjItem) {
                    $sjItem->update(['qty_dispatched' => (float) $sjItem->qty_dispatched + $qty]);

                    $remaining = $sj->items
                        ->filter(fn ($i) => (float) $i->qty > 0)
                        ->sum(fn ($i) => max((float) $i->qty - (float) $i->qty_dispatched, 0));

                    $sj->update(['status' => $remaining > 0 ? 'released' : 'sent']);
                }
            });

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'  => true,
                    'message'  => 'Pengeluaran tanpa dus berhasil diproses.',
                    'redirect' => route('warehouse.gudang-pj.show', $stock),
                ]);
            }

            return redirect()->route('warehouse.gudang-pj.show', $stock)
                ->with('success', 'Pengeluaran tanpa dus berhasil diproses.');
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', 'Gagal memproses pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Buat dus baru hasil repacking (pengeluaran parsial).
     * Dus baru langsung berstatus 'dikeluarkan' sebesar qty keluar;
     * dus lama tetap 'diterima' menyimpan sisa.
     */
    private function createRepackBox(SekunderBox $box, float $qty, int $noDus, int $userId): SekunderBox
    {
        $prefix = preg_replace('/[^A-Za-z0-9]/', '', $box->batch_number ?? '');
        $date = date('dmy');
        $packaging = SekunderBox::inheritedPackagingAttributes($box, $qty);
        $packaging['total_units'] = round((float) $packaging['total_units'], 2);

        // box_code unik, maks 20 karakter (kolom t_sekunder_boxes.box_code).
        $n = $noDus;
        do {
            $suffix = '-' . $date . '-' . str_pad($n, 3, '0', STR_PAD_LEFT);
            $boxCode = substr($prefix, 0, max(0, 20 - strlen($suffix))) . $suffix;
            $n++;
        } while (SekunderBox::where('box_code', $boxCode)->exists());

        return SekunderBox::create(array_merge([
            'secondary_job_id'   => $box->secondary_job_id,
            'production_item_id' => $box->production_item_id,
            'stock_id'           => $box->stock_id,
            'box_code'           => $boxCode,
            'batch_number'       => $box->batch_number,
            'product_name'       => $box->product_name,
            'outgoing_quantity'  => round($qty, 2),
            'box_number'         => $noDus,
            'remarks'            => 'Repacking dari ' . $box->box_code,
            'qc_status'          => $box->qc_status,
            'warehouse_status'   => 'dikeluarkan',
            'created_by'         => $userId,
            'updated_by'         => $userId,
        ], $packaging));
    }

    private function isReturnMovement(StockMovement $movement): bool
    {
        return str_starts_with((string) $movement->reference_no, 'RETUR-SEKUNDER-');
    }

    private function parseNoDusInput(string $input): array
    {
        $nos = [];
        foreach (explode(',', $input) as $part) {
            $part = trim($part);
            if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $part, $m)) {
                $start = (int) $m[1];
                $end   = (int) $m[2];
                for ($i = $start; $i <= $end; $i++) {
                    $nos[] = $i;
                }
            } elseif (is_numeric($part)) {
                $nos[] = (int) $part;
            }
        }
        return array_values(array_unique($nos));
    }
}
