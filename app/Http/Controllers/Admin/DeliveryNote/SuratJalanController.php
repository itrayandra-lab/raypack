<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Fpdf\SuratJalanPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\IngredientsTechnical;
use App\Models\MasterData\Attribute;
use App\Models\PackagingType;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SekunderBox;
use App\Models\Stock;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SuratJalanController extends Controller
{
    private function getRomanMonth($month)
    {
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $romans[$month - 1] ?? 'I';
    }

    private function getCategories()
    {
        return Attribute::whereHas('group', fn($q) => $q->where('code', 'SLS_CATEGORY'))
            ->where('is_active', 1)
            ->whereIn('code', ['FG', 'BB', 'KMS', 'BRG'])
            ->orderBy('code')
            ->get();
    }

    /**
     * Hitung nomor surat jalan berikutnya.
     * Format: {urut:003}/PO-{kategori}/{company}-{customer}/{bulan romawi}/{tahun}
     * Urutan di-reset per bulan dan per kategori.
     */
    private function resolveSjNumber(?string $deliveryDate, ?string $categoryCode, ?string $customerCode): string
    {
        $date = $deliveryDate ? Carbon::parse($deliveryDate) : Carbon::today();
        $companyCode = Auth::user()->company_code ?: 'LBF';

        $categoryId = $categoryCode ? Attribute::where('code', $categoryCode)->value('id') : null;

        $last = DeliveryNote::whereYear('delivery_date', $date->year)
            ->whereMonth('delivery_date', $date->month)
            ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
            ->orderBy('order_number', 'desc')
            ->first();

        $seq = '001';
        if ($last && $last->order_number) {
            $seq = str_pad((int) $last->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        $roman = $this->getRomanMonth($date->month);
        return sprintf('%s/PO-%s/%s%s/%s/%s', $seq, $categoryCode ?: 'XXX', $companyCode, $customerCode ? '-' . $customerCode : '', $roman, $date->year);
    }

    public function index(Request $request)
    {
        $query = DeliveryNote::with(['customer', 'category', 'po'])
            ->withCount('items')
            ->orderBy('delivery_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('sj_no', 'like', "%{$s}%")
                  ->orWhere('receiver_name', 'like', "%{$s}%")
                  ->orWhereHas('customer', fn($cq) => $cq->where('nama_customer', 'like', "%{$s}%"));
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->date_to);
        }

        $deliveries = $query->paginate(20)->withQueryString();
        $categories = $this->getCategories();
        $page = 'Surat Jalan Pengiriman';

        return view('pages.admin.surat_jalan.index', compact('deliveries', 'categories', 'page'));
    }

    public function create()
    {
        $categories   = $this->getCategories();
        $customers    = Customer::orderBy('nama_customer')->get();
        $companyCode  = Auth::user()->company_code ?: 'LBF';
        $currentCategory = $categories->first();
        $previewNumber = $this->resolveSjNumber(null, $currentCategory?->code, null);

        $page = 'Surat Jalan Pengiriman - Buat';

        return view('pages.admin.surat_jalan.create', compact('categories', 'customers', 'companyCode', 'previewNumber', 'page'));
    }

    private function formatNetto($value): string
    {
        $v = (float) $value;
        return ($v == (int) $v)
            ? number_format($v, 0, ',', '.')
            : rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    }

    /**
     * Form mengirim daftar item sebagai JSON di kolom items_json;
     * decode ke request->items agar validation/store memakainya.
     */
    private function decodeItemsJson(Request $request): void
    {
        if ($request->has('items_json') && is_string($request->items_json)) {
            $decoded = json_decode($request->items_json, true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        }
    }

    public function store(Request $request)
    {
        $this->decodeItemsJson($request);

        $request->validate([
            'delivery_date'       => 'required|date',
            'category_id'         => 'required|exists:m_attribute,id',
            'customer_id'         => 'nullable|exists:m_customer,id',
            'customer_address_id' => 'nullable|exists:m_address,id',
            'delivery_address'    => 'nullable|string',
            'phone_number'        => 'nullable|string|max:30',
            'receiver_name'       => 'required|string|max:255',
            'po_id'               => 'nullable|exists:t_purchase_orders,id',
            'note'                => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.nama_produk' => 'required|string',
            'items.*.qty'         => 'required|numeric|min:0',
        ]);

        $user     = Auth::user();
        $category = Attribute::findOrFail($request->category_id);
        $customer = $request->customer_id ? Customer::find($request->customer_id) : null;
        $companyCode = $user->company_code ?: 'LBF';

        try {
            $created = null;

            $sjNo = DB::transaction(function () use ($request, $user, $category, $customer, $companyCode, &$created) {
                $date = Carbon::parse($request->delivery_date);

                $last = DeliveryNote::whereYear('delivery_date', $date->year)
                    ->whereMonth('delivery_date', $date->month)
                    ->where('category_id', $category->id)
                    ->lockForUpdate()
                    ->orderBy('order_number', 'desc')
                    ->first();

                $seq = '001';
                if ($last && $last->order_number) {
                    $seq = str_pad((int) $last->order_number + 1, 3, '0', STR_PAD_LEFT);
                }

                $sjNo = sprintf('%s/PO-%s/%s%s/%s/%s', $seq, $category->code, $companyCode, $customer?->code_cust ? '-' . $customer->code_cust : '', $this->getRomanMonth($date->month), $date->year);

                $poDate = null;
                if ($request->po_id) {
                    $poDate = PurchaseOrder::where('id', $request->po_id)->value('po_date');
                }

                $delivery = DeliveryNote::create([
                    'sj_no'               => $sjNo,
                    'order_number'        => $seq,
                    'po_id'               => $request->po_id,
                    'po_date'             => $poDate,
                    'category_id'         => $category->id,
                    'delivery_date'       => $date->toDateString(),
                    'customer_id'         => $request->customer_id ?: null,
                    'customer_address_id' => $request->customer_address_id,
                    'address_name'        => $request->address_name,
                    'delivery_address'    => $request->delivery_address,
                    'phone_number'        => $request->phone_number,
                    'receiver_name'       => $request->receiver_name,
                    'sender_id'           => $user->id,
                    'status'              => 'draft',
                    'note'                => $request->note,
                    'created_by'          => $user->id,
                ]);

                foreach ($request->items as $i => $item) {
                    DeliveryNoteItem::create([
                        'delivery_note_id' => $delivery->id,
                        'row_number'       => $i + 1,
                        'item_type'        => $item['item_type'] ?? 'product',
                        'item_id'          => $item['item_id'] ?? null,
                        'product_id'       => $item['product_id'] ?? null,
                        'nama_produk'      => $item['nama_produk'],
                        'na_number'        => $item['na_number'] ?? null,
                        'qty_po'           => ($item['qty_po'] ?? null) ?: null,
                        'qty'              => $item['qty'],
                        'batch_no'         => $item['batch_no'] ?? null,
                        'keterangan'       => $item['keterangan'] ?? null,
                    ]);
                }

                $created = $delivery;

                return $delivery->sj_no;
            });

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Surat jalan berhasil disimpan.', 'sj_no' => $sjNo, 'id' => $created->id]);
            }

            return redirect()->route('surat-jalan.show', $created->id)
                ->with('success', "Surat Jalan {$sjNo} berhasil disimpan.");
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function show(DeliveryNote $delivery)
    {
        $delivery->load(['customer', 'customerAddress', 'category', 'po', 'sender', 'items', 'movements']);
        $page = 'Surat Jalan Pengiriman - Detail';

        $productIds = $delivery->items->pluck('product_id')->filter()->unique()->values();
        $unlinkedMovements = collect();
        if ($productIds->isNotEmpty()) {
            $unlinkedMovements = StockMovement::whereNull('surat_jalan_id')
                ->where('movement_type', 'Keluar')
                ->where('qty_change', '<', 0)
                ->whereHas('stock.productionItem.production.product', fn($q) => $q->whereIn('id', $productIds))
                ->orderByDesc('transaction_date')
                ->get();
        }

        return view('pages.admin.surat_jalan.show', compact('delivery', 'page', 'unlinkedMovements'));
    }

    /**
     * Alur B — tautkan pengeluaran gudang (keluar dus tanpa No. SJ) ke Surat Jalan
     * yang dibuat setelah barang keluar.
     */
    public function linkMovement(DeliveryNote $delivery, StockMovement $movement)
    {
        try {
            if ($movement->movement_type !== 'Keluar' || (float) $movement->qty_change >= 0) {
                throw new \Exception('Pengeluaran ini bukan pengeluaran barang keluar.');
            }
            if ($movement->surat_jalan_id !== null) {
                throw new \Exception('Pengeluaran ini sudah tertaut ke surat jalan lain.');
            }

            $qty = abs((float) $movement->qty_change);

            DB::transaction(function () use ($delivery, $movement, $qty) {
                $sj = DeliveryNote::lockForUpdate()->with('items')->findOrFail($delivery->id);

                $productId = $movement->stock?->productionItem?->production?->product_id;
                if (!$productId) {
                    throw new \Exception('Produk dari pengeluaran ini tidak dapat ditentukan.');
                }

                $sjItem = $sj->items->first(fn($i) => (int) $i->product_id === (int) $productId);
                if (!$sjItem) {
                    throw new \Exception('Surat Jalan ini tidak memuat produk dari pengeluaran tersebut.');
                }

                $sjItem->update(['qty_dispatched' => (float) $sjItem->qty_dispatched + $qty]);

                StockMovement::lockForUpdate()->findOrFail($movement->id)
                    ->update(['surat_jalan_id' => $sj->id, 'reference_no' => $sj->sj_no]);

                $remaining = $sj->items
                    ->filter(fn($i) => (float) $i->qty > 0)
                    ->sum(fn($i) => max((float) $i->qty - (float) $i->qty_dispatched, 0));

                $sj->update(['status' => $remaining > 0 ? 'released' : 'sent']);
            });

            return back()->with('success', "Pengeluaran berhasil ditautkan ke {$delivery->sj_no}.");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menautkan pengeluaran: ' . $e->getMessage());
        }
    }

    public function edit(DeliveryNote $delivery)
    {
        $categories = $this->getCategories();
        $customers  = Customer::orderBy('nama_customer')->get();
        $delivery->load(['items', 'customer', 'po', 'customerAddress']);
        $page = 'Surat Jalan Pengiriman - Edit';

        return view('pages.admin.surat_jalan.edit', compact('delivery', 'categories', 'customers', 'page'));
    }

    public function update(Request $request, DeliveryNote $delivery)
    {
        $this->decodeItemsJson($request);

        $request->validate([
            'delivery_date'       => 'required|date',
            'category_id'         => 'required|exists:m_attribute,id',
            'customer_id'         => 'nullable|exists:m_customer,id',
            'customer_address_id' => 'nullable|exists:m_address,id',
            'delivery_address'    => 'nullable|string',
            'phone_number'        => 'nullable|string|max:30',
            'receiver_name'       => 'required|string|max:255',
            'po_id'               => 'nullable|exists:t_purchase_orders,id',
            'note'                => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.nama_produk' => 'required|string',
            'items.*.qty'         => 'required|numeric|min:0',
        ]);

        $user = Auth::user();

        try {
            DB::transaction(function () use ($request, $delivery, $user) {
                $poDate = null;
                if ($request->po_id) {
                    $poDate = PurchaseOrder::where('id', $request->po_id)->value('po_date');
                }

                $delivery->update([
                    'po_id'               => $request->po_id,
                    'po_date'             => $poDate,
                    'category_id'         => $request->category_id,
                    'delivery_date'       => Carbon::parse($request->delivery_date)->toDateString(),
                    'customer_id'         => $request->customer_id ?: null,
                    'customer_address_id' => $request->customer_address_id,
                    'address_name'        => $request->address_name,
                    'delivery_address'    => $request->delivery_address,
                    'phone_number'        => $request->phone_number,
                    'receiver_name'       => $request->receiver_name,
                    'note'                => $request->note,
                    'updated_by'          => $user->id,
                ]);

                $delivery->items()->delete();

                foreach ($request->items as $i => $item) {
                    DeliveryNoteItem::create([
                        'delivery_note_id' => $delivery->id,
                        'row_number'       => $i + 1,
                        'item_type'        => $item['item_type'] ?? 'product',
                        'item_id'          => $item['item_id'] ?? null,
                        'product_id'       => $item['product_id'] ?? null,
                        'nama_produk'      => $item['nama_produk'],
                        'na_number'        => $item['na_number'] ?? null,
                        'qty_po'           => ($item['qty_po'] ?? null) ?: null,
                        'qty'              => $item['qty'],
                        'batch_no'         => $item['batch_no'] ?? null,
                        'keterangan'       => $item['keterangan'] ?? null,
                    ]);
                }
            });

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Surat jalan berhasil diperbarui.']);
            }

            return redirect()->route('surat-jalan.show', $delivery->id)
                ->with('success', "Surat Jalan {$delivery->sj_no} berhasil diperbarui.");
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui: ' . $e->getMessage()], 422);
            }
            return back()->withInput()->with('error', 'Gagal memperbarui: ' . $e->getMessage());
        }
    }

    public function destroy(DeliveryNote $delivery)
    {
        $sjNo = $delivery->sj_no;
        $delivery->items()->delete();
        $delivery->delete();

        return redirect()->route('surat-jalan.index')
            ->with('success', "Surat Jalan {$sjNo} berhasil dihapus.");
    }

    public function print(DeliveryNote $delivery)
    {
        $delivery->load(['customer', 'category', 'po', 'sender', 'items', 'customerAddress']);

        $pdf = new SuratJalanPrintFpdf($delivery);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function generateNumber(Request $request)
    {
        $number = $this->resolveSjNumber($request->delivery_date, $request->category_code, $request->customer_code);

        return response()->json(['sj_no' => $number]);
    }

    public function searchPo(Request $request)
    {
        $term = trim($request->q ?? '');

        $query = PurchaseOrder::where('type', 'in')
            ->with(['customer', 'category'])
            ->whereHas('customer')
            ->whereHas('statusOrder', fn($q) => $q->whereIn('code', ['PENDING_PO', 'CONFIRM_PO', 'PROCESS_PO', 'DONE_PO']));

        if ($term) {
            $query->where(function ($q) use ($term) {
                $q->where('po_number', 'like', "%{$term}%")
                  ->orWhereHas('customer', fn($cq) => $cq->where('nama_customer', 'like', "%{$term}%"));
            });
        }

        $pos = $query->orderByDesc('id')->limit(20)->get();

        return response()->json([
            'results' => $pos->map(fn($po) => [
                'id'   => $po->id,
                'text' => $po->po_number,
            ]),
        ]);
    }

    public function getPoDetail(Request $request)
    {
        $po = PurchaseOrder::with(['customer', 'category'])->find($request->po_id);

        if (!$po) {
            return response()->json(['success' => false, 'message' => 'PO tidak ditemukan.']);
        }

        $categoryCode = null;
        if ($po->category && in_array($po->category->code, ['FG', 'BB', 'KMS', 'BRG'])) {
            $categoryCode = $po->category->code;
        }
        if (!$categoryCode && $po->po_number && preg_match('/PO-([A-Z]+)/i', $po->po_number, $m)) {
            $candidate = strtoupper($m[1]);
            if (in_array($candidate, ['FG', 'BB', 'KMS', 'BRG'])) {
                $categoryCode = $candidate;
            }
        }
        $categoryCode = $categoryCode ?: 'FG';

        return response()->json([
            'success' => true,
            'data'    => [
                'po_number'        => $po->po_number,
                'po_date'          => $po->po_date ? $po->po_date->format('Y-m-d') : null,
                'po_date_display'  => $po->po_date ? $po->po_date->format('d/m/Y') : '-',
                'customer_id'      => $po->customer_id,
                'customer_name'    => $po->customer->full_name,
                'customer_code'    => $po->customer->code_cust,
                'category_code'    => $categoryCode,
            ],
        ]);
    }

    public function getAddresses(Request $request)
    {
        $request->validate(['customer_id' => 'required|exists:m_customer,id']);

        $addresses = CustomerAddress::where('customer_id', $request->customer_id)
            ->orderByDesc('is_primary')
            ->get();

        return response()->json(['success' => true, 'data' => $addresses]);
    }

    /**
     * Pencarian item untuk dropdown produk.
     * Jika PO dipilih, hanya menampilkan item yang ada di PO tsb.
     * Jika tidak, pencarian master data sesuai kategori surat jalan.
     */
    public function searchItems(Request $request)
    {
        $q = trim($request->q ?? '');
        $poId = $request->po_id;
        $category = $request->category;

        if ($poId) {
            $poItems = PurchaseOrderItem::where('purchase_orders_id', $poId)
                ->with(['product.brand', 'ingredient', 'packaging.product.brand', 'packaging.uom', 'uom'])
                ->get();

            $results = $poItems->map(function ($it) {
                switch ($it->item_type) {
                    case 'INGREDIENT':
                        $ing = $it->ingredient;
                        if (!$ing) return null;
                        return [
                            'id'          => 'ingredient-' . $ing->id,
                            'text'        => $ing->ingredient_name,
                            'key'         => 'ingredient-' . $ing->id,
                            'item_type'   => 'ingredient',
                            'item_id'     => $ing->id,
                            'product_id'  => null,
                            'nama_produk' => $ing->ingredient_name,
                            'na_number'   => null,
                            'qty_po'      => $it->qty,
                        ];
                    case 'PACKAGING':
                        $pkg = $it->packaging;
                        if (!$pkg) return null;
                        return [
                            'id'          => 'packaging-' . $pkg->id,
                            'text'        => $pkg->full_name,
                            'key'         => 'packaging-' . $pkg->id,
                            'item_type'   => 'packaging',
                            'item_id'     => $pkg->id,
                            'product_id'  => null,
                            'nama_produk' => $pkg->full_name,
                            'na_number'   => null,
                            'qty_po'      => $it->qty,
                        ];
                    default:
                        $prod = $it->product;
                        if (!$prod) return null;
                        $nama = trim(($prod->brand->brand_name ?? '') . ' ' . $prod->name);
                        if ($it->netto && $it->uom) {
                            $nama .= ' ' . $this->formatNetto($it->netto) . $it->uom->symbol;
                        }
                        return [
                            'id'          => 'product-' . $prod->id,
                            'text'        => $nama,
                            'key'         => 'product-' . $prod->id,
                            'item_type'   => 'product',
                            'item_id'     => $prod->id,
                            'product_id'  => $prod->id,
                            'nama_produk' => $nama,
                            'na_number'   => $it->na_number ?: $prod->no_bpom,
                            'qty_po'      => $it->qty,
                        ];
                }
            })->filter();

            if ($q) {
                $results = $results->filter(fn($r) => stripos($r['nama_produk'], $q) !== false);
            }

            return response()->json(['results' => array_values($results->all())]);
        }

        $limit = 30;

        switch ($category) {
            case 'BB':
                $stocks = Stock::byWarehouseCategory('Gudang Bahan Baku')
                    ->where('item_type', 'IngredientsTechnical')
                    ->where('qty_available', '>', 0)
                    ->with('ingredientTechnical')
                    ->when($q, fn($query) => $query->whereHas('ingredientTechnical',
                        fn($iq) => $iq->where('ingredient_name', 'like', "%{$q}%")))
                    ->get();
                $results = collect();
                $seen = [];
                foreach ($stocks as $stock) {
                    $ing = $stock->ingredientTechnical;
                    if (!$ing || isset($seen[$ing->id])) continue;
                    $seen[$ing->id] = true;
                    $results->push([
                        'id'          => 'ingredient-' . $ing->id,
                        'text'        => $ing->ingredient_name,
                        'key'         => 'ingredient-' . $ing->id,
                        'item_type'   => 'ingredient',
                        'item_id'     => $ing->id,
                        'product_id'  => null,
                        'nama_produk' => $ing->ingredient_name,
                        'na_number'   => null,
                        'qty_po'      => null,
                    ]);
                    if ($results->count() >= $limit) break;
                }
                break;

            case 'KMS':
                $stocks = Stock::byWarehouseCategory('Gudang Bahan Pengemas')
                    ->where('item_type', 'PackagingType')
                    ->where('qty_available', '>', 0)
                    ->with(['packagingType.product.brand', 'packagingType.uom'])
                    ->when($q, fn($query) => $query->whereHas('packagingType', function ($pq) use ($q) {
                        $pq->where('package_name', 'like', "%{$q}%")
                           ->orWhereHas('product', fn($pp) => $pp->where('name', 'like', "%{$q}%"))
                           ->orWhereHas('product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$q}%"));
                    }))
                    ->get();
                $results = collect();
                $seen = [];
                foreach ($stocks as $stock) {
                    $pkg = $stock->packagingType;
                    if (!$pkg || isset($seen[$pkg->id])) continue;
                    $seen[$pkg->id] = true;
                    $results->push([
                        'id'          => 'packaging-' . $pkg->id,
                        'text'        => $pkg->full_name,
                        'key'         => 'packaging-' . $pkg->id,
                        'item_type'   => 'packaging',
                        'item_id'     => $pkg->id,
                        'product_id'  => null,
                        'nama_produk' => $pkg->full_name,
                        'na_number'   => null,
                        'qty_po'      => null,
                    ]);
                    if ($results->count() >= $limit) break;
                }
                break;

            case 'BRG':
                $results = collect();
                $products = Product::with('brand')
                    ->where(function ($qq) use ($q) {
                        $qq->where('name', 'like', "%{$q}%")
                           ->orWhereHas('brand', fn($bq) => $bq->where('brand_name', 'like', "%{$q}%"));
                    })
                    ->limit($limit)->get();
                $results = $results->concat($products->map(fn($prod) => [
                    'id'          => 'product-' . $prod->id,
                    'text'        => trim(($prod->brand->brand_name ?? '') . ' ' . $prod->name),
                    'key'         => 'product-' . $prod->id,
                    'item_type'   => 'product',
                    'item_id'     => $prod->id,
                    'product_id'  => $prod->id,
                    'nama_produk' => trim(($prod->brand->brand_name ?? '') . ' ' . $prod->name),
                    'na_number'   => $prod->no_bpom,
                    'qty_po'      => null,
                ]));
                $ings = IngredientsTechnical::where('ingredient_name', 'like', "%{$q}%")
                    ->limit($limit)->get();
                $results = $results->concat($ings->map(fn($ing) => [
                    'id'          => 'ingredient-' . $ing->id,
                    'text'        => $ing->ingredient_name,
                    'key'         => 'ingredient-' . $ing->id,
                    'item_type'   => 'ingredient',
                    'item_id'     => $ing->id,
                    'product_id'  => null,
                    'nama_produk' => $ing->ingredient_name,
                    'na_number'   => null,
                    'qty_po'      => null,
                ]));
                break;

            default: // FG -> produk dari stok Gudang Produk Jadi
                $stocks = Stock::byWarehouseCategory('Gudang Produk Jadi')
                    ->where('item_type', 'FinishGoodItem')
                    ->where('qty_available', '>', 0)
                    ->with(['productionItem.production.product.brand', 'productionItem.production.uom'])
                    ->when($q, fn($query) => $query->where(function ($w) use ($q) {
                        $w->whereHas('productionItem.production.product', fn($pq) => $pq->where('name', 'like', "%{$q}%"))
                          ->orWhereHas('productionItem.production.product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$q}%"));
                    }))
                    ->get();
                $results = collect();
                $seen = [];
                foreach ($stocks as $stock) {
                    $product = $stock->productionItem?->production?->product;
                    if (!$product || isset($seen[$product->id])) continue;
                    $seen[$product->id] = true;

                    $nama = trim(($product->brand->brand_name ?? '') . ' ' . $product->name);
                    $production = $stock->productionItem?->production;
                    if ($production && $production->netto) {
                        $nama .= ' ' . $this->formatNetto($production->netto) . ($production->uom->symbol ?? '');
                    }

                    $results->push([
                        'id'          => 'product-' . $product->id,
                        'text'        => $nama,
                        'key'         => 'product-' . $product->id,
                        'item_type'   => 'product',
                        'item_id'     => $product->id,
                        'product_id'  => $product->id,
                        'nama_produk' => $nama,
                        'na_number'   => $product->no_bpom,
                        'qty_po'      => null,
                    ]);
                    if ($results->count() >= $limit) break;
                }
                break;
        }

        return response()->json(['results' => array_values($results->all())]);
    }

    /**
     * Data batch Gudang Produk Jadi untuk satu produk (kategori Finish Good).
     */
    public function getBatchData(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:m_products,id',
        ]);

        $productId = $request->product_id;

        $stocks = Stock::with(['item.production.product.brand', 'item.production.uom', 'uom'])
            ->byWarehouseCategory('Gudang Produk Jadi')
            ->where('item_type', 'FinishGoodItem')
            ->where('qty_available', '>', 0)
            ->whereHas('productionItem.production', fn($q) => $q->where('product_id', $productId))
            ->orderBy('batch_number')
            ->get();

        $data = $stocks->map(function ($stock) {
            $boxes = SekunderBox::where('production_item_id', $stock->item_id)
                ->where('status_gudang', 'diterima')
                ->whereRaw('qty_dus > qty_keluar')
                ->orderBy('no_dus')
                ->get(['id', 'id_dus', 'no_dus', 'qty_dus', 'qty_keluar']);

            return [
                'stock_id'     => $stock->id,
                'batch_no'     => $stock->batch_number,
                'produk_label' => $stock->produk_label_no_netto,
                'qty_available'=> (float) $stock->qty_available,
                'qty_total'    => (float) $stock->qty_total,
                'boxes'        => $boxes,
                'info_dus'     => $this->formatBoxesInfo($boxes),
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    private function formatBoxesInfo($boxes): string
    {
        if ($boxes->isEmpty()) {
            return '';
        }

        $groups = $boxes->groupBy(fn($b) => (string) ((float) $b->qty_dus - (float) $b->qty_keluar));
        $groupKeys = $groups->keys()->sort(fn($a, $b) => (float) $b <=> (float) $a);
        $parts = [];

        foreach ($groupKeys as $key) {
            $group = $groups[$key];
            $nos = $group->pluck('no_dus')->map(fn($n) => (int) $n)->sort()->values();
            $count = $nos->count();
            $qtyFmt = rtrim(rtrim(number_format((float) $key, 2, ',', '.'), '0'), ',');
            $parts[] = $count . ' dus @' . $qtyFmt . ' pcs (No ' . $this->formatConsecutive($nos) . ')';
        }

        return implode(', ', $parts);
    }

    private function formatConsecutive($nos): string
    {
        $ranges = [];
        $start = null;
        $prev = null;

        foreach ($nos as $n) {
            if ($start === null) {
                $start = $n;
                $prev = $n;
                continue;
            }
            if ($n === $prev + 1) {
                $prev = $n;
                continue;
            }
            $ranges[] = ($start === $prev) ? (string) $start : $start . '-' . $prev;
            $start = $n;
            $prev = $n;
        }
        if ($start !== null) {
            $ranges[] = ($start === $prev) ? (string) $start : $start . '-' . $prev;
        }

        return implode(', ', $ranges);
    }
}
