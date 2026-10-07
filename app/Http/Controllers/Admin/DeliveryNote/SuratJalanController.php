<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Enums\SuratJalanCategory;
use App\Fpdf\SuratJalanPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\DeliveryNoteSignoff;
use App\Models\IngredientsTechnical;
use App\Models\PackagingType;
use App\Models\Product;
use App\Models\ProductionItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SekunderBox;
use App\Models\SekunderJob;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Uom;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SuratJalanController extends Controller
{
    private function getRomanMonth($month)
    {
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $romans[$month - 1] ?? 'I';
    }

    private function getCategories()
    {
        return SuratJalanCategory::cases();
    }

    /**
     * Hitung nomor surat jalan berikutnya.
     * Format: {urut:003}/SJ-{kategori}/LCA/{bulan romawi}/{tahun} (mis. 001/SJ-FG/LCA/X/2026)
     * Urutan di-reset per bulan dan per kategori.
     */
    private function resolveSjNumber(?string $deliveryDate, ?string $categoryCode, ?string $customerCode): string
    {
        $date = $deliveryDate ? Carbon::parse($deliveryDate) : Carbon::today();

        $last = DeliveryNote::whereYear('delivery_date', $date->year)
            ->whereMonth('delivery_date', $date->month)
            ->when($categoryCode, fn($q) => $q->where('category_code', $categoryCode))
            ->orderBy('order_number', 'desc')
            ->first();

        $seq = '001';
        if ($last && $last->order_number) {
            $seq = str_pad((int) $last->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        $roman = $this->getRomanMonth($date->month);
        return sprintf('%s/SJ-%s/LCA/%s/%s', $seq, $categoryCode ?: 'XXX', $roman, $date->year);
    }

    public function index(Request $request)
    {
        $query = DeliveryNote::with(['customer', 'po'])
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
        if ($request->filled('category_code')) {
            $query->where('category_code', $request->category_code);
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
        $currentCategory = $categories[0] ?? null;
        $previewNumber = $this->resolveSjNumber(null, $currentCategory?->value, null);

        $page = 'Surat Jalan Pengiriman - Buat';

        $uoms = Uom::orderBy('name')->get();

        return view('pages.admin.surat_jalan.create', compact('categories', 'customers', 'companyCode', 'previewNumber', 'page', 'uoms'));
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
            'category_code'       => 'required|in:BB,FG,KMS,BRG',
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
            'items.*.uom_id'      => 'nullable|exists:m_uom,id',
            'sj_no'               => 'nullable|string|max:100|unique:t_delivery_note,sj_no',
        ]);

        $user     = Auth::user();
        $category = SuratJalanCategory::from($request->category_code);

        try {
            $created = null;

            $sjNo = DB::transaction(function () use ($request, $user, $category, &$created) {
                $date = Carbon::parse($request->delivery_date);

                // Nomor manual dari form bila diisi, selain itu generate otomatis
                $manualSjNo = $request->filled('sj_no') ? trim($request->sj_no) : null;

                $last = DeliveryNote::whereYear('delivery_date', $date->year)
                    ->whereMonth('delivery_date', $date->month)
                    ->where('category_code', $category->value)
                    ->lockForUpdate()
                    ->orderBy('order_number', 'desc')
                    ->first();

                $seq = '001';
                if ($last && $last->order_number) {
                    $seq = str_pad((int) $last->order_number + 1, 3, '0', STR_PAD_LEFT);
                }

                $sjNo = $manualSjNo ?: sprintf('%s/SJ-%s/LCA/%s/%s', $seq, $category->value, $this->getRomanMonth($date->month), $date->year);

                $poDate = null;
                if ($request->po_id) {
                    $poDate = PurchaseOrder::where('id', $request->po_id)->value('po_date');
                }

                $delivery = DeliveryNote::create([
                    'sj_no'               => $sjNo,
                    'order_number'        => $seq,
                    'po_id'               => $request->po_id,
                    'po_date'             => $poDate,
                    'category_code'       => $category->value,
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

                // Siapkan 5 baris signoff + pengirim otomatis tanda tangan
                DeliveryNoteSignoff::ensureFor($delivery->id);
                $delivery->signoffs()->where('role', 'pengirim')->update([
                    'sign_status' => 'approved',
                    'signed_by'   => $user->id,
                    'signed_at'   => now(),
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
                        'uom_id'           => $item['uom_id'] ?? null,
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
        $delivery->load(['customer', 'customerAddress', 'po', 'sender', 'items.uom', 'movements', 'signoffs.signedBy']);
        $page = 'Surat Jalan Pengiriman - Detail';

        return view('pages.admin.surat_jalan.show', compact('delivery', 'page'));
    }

    public function edit(DeliveryNote $delivery)
    {
        $categories = $this->getCategories();
        $customers  = Customer::orderBy('nama_customer')->get();
        $delivery->load(['items', 'customer', 'po', 'customerAddress']);
        $page = 'Surat Jalan Pengiriman - Edit';

        $uoms = Uom::orderBy('name')->get();

        return view('pages.admin.surat_jalan.edit', compact('delivery', 'categories', 'customers', 'page', 'uoms'));
    }

    public function update(Request $request, DeliveryNote $delivery)
    {
        $this->decodeItemsJson($request);

        $request->validate([
            'delivery_date'       => 'required|date',
            'category_code'       => 'required|in:BB,FG,KMS,BRG',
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
            'items.*.uom_id'      => 'nullable|exists:m_uom,id',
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
                    'category_code'       => $request->category_code,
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
                        'uom_id'           => $item['uom_id'] ?? null,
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
        $delivery->load(['customer', 'po', 'sender', 'items.uom', 'customerAddress', 'signoffs.signedBy']);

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
        $category = strtoupper(trim($request->category ?? ''));

        $query = PurchaseOrder::where('type', 'in')
            ->with(['customer', 'category'])
            ->whereHas('customer')
            ->whereHas('statusOrder', fn($q) => $q->whereIn('code', ['PENDING_PO', 'CONFIRM_PO', 'PROCESS_PO', 'DONE_PO']));

        // Filter PO mengikuti kategori surat jalan (FG/BB/KMS/BRG):
        // cocok via relasi kategori ATAU pola nomor PO (PO-{KODE}/...)
        if ($category && SuratJalanCategory::tryFrom($category)) {
            $query->where(function ($q) use ($category) {
                $q->whereHas('category', fn($cq) => $cq->where('code', $category))
                  ->orWhere(function ($q2) use ($category) {
                      $q2->whereNull('po_category')
                         ->where('po_number', 'like', '%PO-' . $category . '%');
                  });
            });
        }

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
        if ($po->category && SuratJalanCategory::tryFrom($po->category->code)) {
            $categoryCode = $po->category->code;
        }
        if (!$categoryCode && $po->po_number && preg_match('/PO-([A-Z]+)/i', $po->po_number, $m)) {
            $candidate = strtoupper($m[1]);
            if (SuratJalanCategory::tryFrom($candidate)) {
                $categoryCode = $candidate;
            }
        }
        $categoryCode = $categoryCode ?: SuratJalanCategory::FG->value;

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
     * Daftar master untuk dropdown "Tambah Manual" per kategori:
     * FG  -> master produk [Brand] [Nama] [netto] [uom]
     * BB  -> master bahan (ingredient master) nama bahan
     * KMS -> master kemasan (packaging type) nama kemasan
     * BRG -> bebas (free text, tanpa dropdown)
     */
    public function searchManualItems(Request $request)
    {
        $q = trim($request->q ?? '');
        $category = strtoupper(trim($request->category ?? ''));
        $limit = 30;
        $results = collect();

        if ($category === 'FG') {
            $products = Product::with(['brand', 'variants.uom'])
                ->when($q, fn($query) => $query->where(function ($qq) use ($q) {
                    $qq->where('name', 'like', "%{$q}%")
                       ->orWhereHas('brand', fn($bq) => $bq->where('brand_name', 'like', "%{$q}%"));
                }))
                ->limit($limit)->get();
            foreach ($products as $prod) {
                $nama = trim(($prod->brand->brand_name ?? '') . ' ' . $prod->name);
                $variant = $prod->variants->first();
                if ($variant && $variant->formatted_netto) {
                    $nama .= ' ' . $variant->formatted_netto . ' ' . ($variant->uom->symbol ?? '');
                }
                $results->push([
                    'id'          => 'product-' . $prod->id,
                    'text'        => trim($nama),
                    'key'         => 'product-' . $prod->id,
                    'item_type'   => 'product',
                    'item_id'     => $prod->id,
                    'product_id'  => $prod->id,
                    'nama_produk' => trim($nama),
                    'na_number'   => $prod->no_bpom,
                    'qty_po'      => null,
                ]);
            }
        } elseif ($category === 'BB') {
            $ings = \App\Models\IngredientMaster::where('name', 'like', "%{$q}%")
                ->limit($limit)->get();
            foreach ($ings as $ing) {
                $results->push([
                    'id'          => 'ingredient-' . $ing->id,
                    'text'        => $ing->name,
                    'key'         => 'ingredient-' . $ing->id,
                    'item_type'   => 'ingredient',
                    'item_id'     => $ing->id,
                    'product_id'  => null,
                    'nama_produk' => $ing->name,
                    'na_number'   => null,
                    'qty_po'      => null,
                ]);
            }
        } elseif ($category === 'KMS') {
            $pkgs = PackagingType::with(['product.brand', 'uom'])
                ->where('is_active', true)
                ->when($q, fn($query) => $query->where(function ($qq) use ($q) {
                    $qq->where('package_name', 'like', "%{$q}%")
                       ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$q}%"))
                       ->orWhereHas('product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$q}%"));
                }))
                ->limit($limit)->get();
            foreach ($pkgs as $pkg) {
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
            }
        }

        return response()->json(['results' => array_values($results->all())]);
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

            default: // FG -> master produk (portal/products); stok dicek via modal Batch
                $products = Product::with(['brand', 'variants.uom'])
                    ->when($q, fn($query) => $query->where(function ($qq) use ($q) {
                        $qq->where('name', 'like', "%{$q}%")
                           ->orWhereHas('brand', fn($bq) => $bq->where('brand_name', 'like', "%{$q}%"));
                    }))
                    ->limit($limit)->get();
                $results = collect();
                foreach ($products as $prod) {
                    $nama = trim(($prod->brand->brand_name ?? '') . ' ' . $prod->name);
                    $variant = $prod->variants->first();
                    if ($variant && $variant->formatted_netto) {
                        $nama .= ' ' . $variant->formatted_netto . ' ' . ($variant->uom->symbol ?? '');
                    }
                    $results->push([
                        'id'          => 'product-' . $prod->id,
                        'text'        => trim($nama),
                        'key'         => 'product-' . $prod->id,
                        'item_type'   => 'product',
                        'item_id'     => $prod->id,
                        'product_id'  => $prod->id,
                        'nama_produk' => trim($nama),
                        'na_number'   => $prod->no_bpom,
                        'qty_po'      => null,
                    ]);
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

        $stocks = Stock::with(['productionItem.production.product.brand', 'productionItem.production.uom', 'uom'])
            ->byWarehouseCategory('Gudang Produk Jadi')
            ->where('item_type', 'FinishGoodItem')
            ->where('qty_available', '>', 0)
            ->whereHas('productionItem.production', function ($q) use ($productId, $request) {
                $q->where('product_id', $productId);
                // Samakan dengan PO surat jalan bila dipilih: produksi yang
                // terhubung ke PO tsb (langsung atau via t_production_po_items)
                if ($request->filled('po_id')) {
                    $poId = $request->po_id;
                    $q->where(function ($qq) use ($poId) {
                        $qq->where('po_id', $poId)
                           ->orWhereExists(function ($sub) use ($poId) {
                               $sub->select(DB::raw(1))
                                   ->from('t_production_po_items as ppi')
                                   ->whereRaw('ppi.production_id = t_production.id')
                                   ->where('ppi.po_id', $poId);
                           });
                    });
                }
            })
            ->orderBy('batch_number')
            ->get();

        $data = $stocks->map(function ($stock) {
            $boxes = SekunderBox::where('production_item_id', $stock->item_id)
                ->whereIn('status_gudang', ['diterima', 'draft'])
                ->whereRaw('qty_dus > qty_keluar')
                ->orderBy('no_dus')
                ->get(['id', 'id_dus', 'no_dus', 'qty_dus', 'qty_keluar']);

            return [
                'stock_id'     => $stock->id,
                'batch_no'     => $stock->batch_number,
                'produk_label' => $stock->produk_label,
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

    /**
     * Daftar batch produksi untuk satu produk (dipakai modal Tambah Stok FG).
     * Sumber info sama seperti halaman PPIC > Produksi: no produksi, batch,
     * formula, mesin, tanggal, status, qty.
     */
    public function getProductions(Request $request)
    {
        $request->validate(['product_id' => 'required|exists:m_products,id']);

        $items = ProductionItem::with(['production.product.brand', 'production.formula', 'production.machine', 'machine'])
            ->whereHas('production', fn($q) => $q->where('product_id', $request->product_id))
            ->orderByDesc('production_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn($it) => [
                'id'              => $it->id,
                'batch_no'        => $it->batch_no,
                'production_no'   => $it->production->production_no ?? '-',
                'production_date' => $it->production_date,
                'qty'             => (float) ($it->qty ?? 0),
                'uom_id'          => $it->uom_id,
                'status'          => $it->status,
                'formula_no'      => $it->production->formula->formula_no ?? '-',
                'machine'         => $it->machine->machine_name ?? $it->production->machine->machine_name ?? '-',
            ]);

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * Tambah stok finish good dari form surat jalan (saat stok produk kosong).
     * Hanya kategori FG. Stok langsung release (qty_available = qty) sehingga
     * detik itu juga bisa dipilih di surat jalan.
     * Membuat Stock FinishGoodItem (link production item) + record dus (SekunderBox).
     * Catatan: gudang kemasan tidak ada proses QC (QC di akhir vs fisik),
     * dan kategori BB/KMS/BRG tidak boleh tambah stok langsung dari sini.
     */
    public function storeStock(Request $request)
    {
        $request->validate([
            'category'          => 'required|in:FG',
            'batch_number'      => 'required|string|max:100',
            'qty_total'         => 'required|numeric|min:0.001',
            'uom_id'            => 'nullable|exists:m_uom,id',
            'expiry_date'       => 'nullable|date',
            'note'              => 'nullable|string',
            'product_id'        => 'required|exists:m_products,id',
            'production_item_id'=> 'required|exists:t_production_items,id',
            'dus'               => 'required|array|min:1',
            'dus.*.no_dus'      => 'required|integer|min:1',
            'dus.*.qty_dus'     => 'required|numeric|min:0.01',
        ]);

        $userId = Auth::id();
        $batchNumber = trim($request->batch_number);
        $warehousesCategory = 'Gudang Produk Jadi';
        $warehouse = Warehouse::find(2) ?? Warehouse::first();
        if (!$warehouse) {
            return response()->json(['success' => false, 'message' => 'Data gudang tidak ditemukan.'], 422);
        }

        // Cegah duplikat batch di Gudang Produk Jadi
        $duplicate = Stock::where('batch_number', $batchNumber)
            ->where('warehouses_category', $warehousesCategory)
            ->exists();
        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => "Nomor batch '{$batchNumber}' sudah ada di {$warehousesCategory}.",
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $userId, $batchNumber, $warehouse, $warehousesCategory) {
                $prodItem = ProductionItem::with('production')->findOrFail($request->production_item_id);
                if ((int) optional($prodItem->production)->product_id !== (int) $request->product_id) {
                    throw new \Exception('Batch produksi tidak sesuai dengan produk yang dipilih.');
                }

                // Total qty dus harus sama dengan qty stok
                $dusTotal = collect($request->dus)->sum(fn($d) => (float) $d['qty_dus']);
                if (abs($dusTotal - (float) $request->qty_total) > 0.001) {
                    throw new \Exception('Total qty dus (' . $dusTotal . ') harus sama dengan qty stok (' . $request->qty_total . ').');
                }

                $uomId = $request->uom_id ?: $prodItem->uom_id;
                if (!$uomId) {
                    throw new \Exception('Satuan (UOM) wajib diisi.');
                }

                $stock = Stock::create([
                    'batch_number'        => $batchNumber,
                    'item_type'           => 'FinishGoodItem',
                    'item_id'             => $prodItem->id,
                    'supplier_id'         => null,
                    'warehouse_id'        => $warehouse->id,
                    'warehouses_category' => $warehousesCategory,
                    'uom_id'              => $uomId,
                    'date_in'             => Carbon::today()->toDateString(),
                    'expiry_date'         => $request->expiry_date,
                    'qty_total'           => (float) $request->qty_total,
                    'qty_available'       => (float) $request->qty_total,
                    'qty_reserved'        => 0,
                    'status_qc'           => 'Release',
                    'note'                => trim(($request->note ? $request->note . ' | ' : '') . 'Dibuat dari Surat Jalan (langsung release)'),
                    'last_updated'        => now(),
                    'created_by'          => $userId,
                ]);

                StockMovement::create([
                    'stock_id'         => $stock->id,
                    'transaction_date' => Carbon::today()->toDateString(),
                    'batch_number'     => $batchNumber,
                    'movement_type'    => 'Masuk',
                    'qty_change'       => (float) $request->qty_total,
                    'reference_no'     => 'SJ-STOK/' . $stock->id,
                    'notes'            => 'Tambah stok dari Surat Jalan (masuk QC)',
                    'created_by'       => $userId,
                ]);

                // Job sekunder untuk menampung dus (pakai yang ada, atau buat minimal)
                $job = SekunderJob::where('production_item_id', $prodItem->id)
                    ->orderByDesc('id')->first();
                if (!$job) {
                    $job = SekunderJob::create([
                        'production_item_id' => $prodItem->id,
                        'status'             => 'draft',
                        'created_by'         => $userId,
                    ]);
                }

                $namaProduk = trim(
                    (optional(optional($prodItem->production)->product)->brand->brand_name ?? '') . ' ' .
                    (optional(optional($prodItem->production)->product)->name ?? '')
                ) ?: ('Item #' . $prodItem->id);

                $dusRows = [];
                foreach ($request->dus as $d) {
                    $idDus = 'DUS-' . Carbon::today()->format('Ymd') . '-' . $stock->id . '-' . $d['no_dus'];
                    if (SekunderBox::where('id_dus', $idDus)->exists()) {
                        $idDus .= '-' . strtoupper(\Illuminate\Support\Str::random(4));
                    }
                    $dusRows[] = SekunderBox::create([
                        'sekunder_job_id'    => $job->id,
                        'production_item_id' => $prodItem->id,
                        'id_dus'             => $idDus,
                        'no_batch'           => $batchNumber,
                        'nama_produk'        => $namaProduk,
                        'qty_dus'            => (float) $d['qty_dus'],
                        'qty_keluar'         => 0,
                        'no_dus'             => (int) $d['no_dus'],
                        'status_qc'          => 'qc_pass',
                        'status_gudang'      => 'diterima',
                        'created_by'         => $userId,
                    ]);
                }

                return ['stock' => $stock, 'dus_count' => count($dusRows)];
            });

            return response()->json([
                'success' => true,
                'message' => "Stok batch '{$batchNumber}' ({$result['dus_count']} dus) berhasil dibuat dan langsung release. Sudah bisa dipilih di surat jalan.",
                'data'    => ['stock_id' => $result['stock']->id, 'batch_number' => $batchNumber],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan stok: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Tanda tangan internal: gudang (pengeluar barang) / qc (validasi SJ vs fisik).
     * Penandatangan boleh siapa saja yang ditunjuk (tidak harus ber-jabatan
     * gudang/QC, mis. untuk pengiriman urgent) — dipilih via user_id.
     */
    public function sign(Request $request, DeliveryNote $delivery, string $role)
    {
        if (!in_array($role, ['gudang', 'qc'], true)) {
            return back()->with('error', 'Peran penandatangan tidak valid.');
        }
        if (!auth()->user()->can('edit surat jalan')) {
            abort(403);
        }

        $request->validate([
            'user_id' => 'nullable|exists:users,id',
        ]);

        $signoff = $delivery->signoffs()->where('role', $role)->firstOrFail();
        if ($signoff->isApproved()) {
            return back()->with('error', 'Sudah ditandatangani sebelumnya.');
        }

        $signoff->update([
            'sign_status' => 'approved',
            'signed_by'   => $request->user_id ?: Auth::id(),
            'signed_at'   => now(),
        ]);
        $delivery->syncStatusFromSignoffs();

        $label = $role === 'gudang' ? 'Gudang' : 'QC';
        return back()->with('success', "Tanda tangan {$label} berhasil dicatat.");
    }

    /**
     * Ubah status manual oleh admin (pending/cancelled/aktifkan lagi).
     * Hanya selama driver belum tanda tangan.
     */
    public function setStatus(Request $request, DeliveryNote $delivery)
    {
        if (!auth()->user()->can('edit surat jalan')) {
            abort(403);
        }

        $request->validate([
            'status' => 'required|in:draft,pending,cancelled',
        ]);

        if (!$delivery->canManualStatus()) {
            return back()->with('error', 'Status tidak dapat diubah manual karena driver sudah tanda tangan.');
        }

        $delivery->update(['status' => $request->status]);
        $labels = DeliveryNote::statusLabels();

        return back()->with('success', 'Status surat jalan diubah menjadi "' . ($labels[$request->status] ?? $request->status) . '".');
    }

    /**
     * Cari user untuk dropdown penandatangan (select2 ajax).
     */
    public function searchUsers(Request $request)
    {
        $q = trim($request->q ?? '');
        $users = \App\Models\User::with('employee.division')
            ->when($q, fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->limit(30)
            ->get()
            ->map(fn($u) => [
                'id'   => $u->id,
                'text' => $u->name . ($u->employee && $u->employee->division ? ' - ' . $u->employee->division->nama_divisi : ''),
            ]);

        // Pastikan user login selalu ada di pilihan
        $me = Auth::user();
        if ($me && !$users->contains('id', $me->id)) {
            $users->prepend(['id' => $me->id, 'text' => $me->name . ' (Saya)']);
        }

        return response()->json(['results' => $users->values()]);
    }

    protected function findSignoff(string $code, ?string $role = null): DeliveryNoteSignoff
    {
        return DeliveryNoteSignoff::with('deliveryNote')
            ->where('verification_code', $code)
            ->when($role, fn($q) => $q->where('role', $role))
            ->firstOrFail();
    }

    /**
     * Halaman publik driver (tanpa login) via kode verifikasi:
     * konfirmasi sudah menerima barang untuk dikirim (nama + foto opsional).
     * QR tidak berubah; submit hanya memperbarui status.
     */
    public function publicDriverPage(string $code)
    {
        $signoff = $this->findSignoff($code, 'driver');
        if ($signoff->isApproved()) {
            return redirect()->route('verification.verify', $code);
        }
        $delivery = DeliveryNote::with(['customer', 'items.uom'])->findOrFail($signoff->delivery_note_id);
        $page = 'Konfirmasi Driver ' . $delivery->sj_no;

        return view('pages.public.surat_jalan_driver', compact('delivery', 'page', 'signoff'));
    }

    /**
     * Submit konfirmasi driver dari sharelink.
     */
    public function publicDriverSign(Request $request, string $code)
    {
        $signoff = $this->findSignoff($code, 'driver');

        if ($signoff->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Sudah dikonfirmasi sebelumnya.'], 400);
        }

        $request->validate([
            'driver_name' => 'required|string|max:255',
            'photo'       => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
        ]);

        $signoff->update([
            'sign_status' => 'approved',
            'signed_name' => $request->driver_name,
            'signed_at'   => now(),
            'photo'       => $request->hasFile('photo')
                ? $request->file('photo')->store('signatures/sj', 'public')
                : null,
        ]);
        $signoff->deliveryNote->syncStatusFromSignoffs();

        return response()->json(['success' => true, 'message' => 'Terima kasih! Konfirmasi penerimaan barang berhasil dicatat.', 'verify_url' => route('verification.verify', $code)]);
    }

    /**
     * Halaman publik penerima (tanpa login) via kode verifikasi:
     * verifikasi SJ + tanda tangan terima (QR/konfirmasi atau basah).
     */
    public function publicPage(string $code)
    {
        $signoff = $this->findSignoff($code, 'penerima');
        if ($signoff->isApproved()) {
            return redirect()->route('verification.verify', $code);
        }
        $delivery = DeliveryNote::with(['customer', 'items.uom'])->findOrFail($signoff->delivery_note_id);
        $page = 'Terima Surat Jalan ' . $delivery->sj_no;

        return view('pages.public.surat_jalan_receive', compact('delivery', 'page', 'signoff'));
    }

    /**
     * Submit tanda tangan penerima dari sharelink.
     */
    public function publicSign(Request $request, string $code)
    {
        $signoff = $this->findSignoff($code, 'penerima');

        if ($signoff->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Surat jalan ini sudah ditandatangani penerima.'], 400);
        }

        $request->validate([
            'receiver_name' => 'required|string|max:255',
            'method'        => 'required|in:qr,wet',
            'signature'     => 'required_if:method,wet|string|nullable',
        ]);

        $photo = null;
        if ($request->method === 'wet') {
            $photo = $this->storeSignatureImage($request->signature, 'receiver-' . $signoff->delivery_note_id);
            if (!$photo) {
                return response()->json(['success' => false, 'message' => 'Gambar tanda tangan tidak valid.'], 422);
            }
        }

        $signoff->update([
            'sign_status' => 'approved',
            'signed_name' => $request->receiver_name,
            'signed_at'   => now(),
            'sign_method' => $request->method,
            'photo'       => $photo,
        ]);

        $delivery = $signoff->deliveryNote;
        $delivery->update(['receiver_name' => $request->receiver_name]);
        $delivery->syncStatusFromSignoffs();

        return response()->json(['success' => true, 'message' => 'Terima kasih! Tanda tangan penerimaan berhasil dicatat.', 'verify_url' => route('verification.verify', $code)]);
    }

    /**
     * Gambar QR ber-logo untuk satu kode verifikasi (per peran).
     * Dipakai di halaman web & PDF. QR tidak berubah setelah ditandatangani.
     */
    public function qrImage(string $code)
    {
        $signoff = $this->findSignoff($code);

        $url = match ($signoff->role) {
            'driver'         => route('public.surat-jalan.driver', $code),
            'gudang', 'qc'   => route('public.surat-jalan.role-sign', ['role' => $signoff->role, 'code' => $code]),
            default          => route('public.surat-jalan.receive', $code),
        };

        $path = (new \App\Services\SuratJalanQrService)->imageFor($url, $code);
        if (!$path) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($path));
    }

    /**
     * Halaman publik tanda tangan Gudang / QC via QR masing-masing (tanpa login).
     * Validasi: nama + no karyawan harus cocok dengan database karyawan.
     */
    public function publicRolePage(string $role, string $code)
    {
        if (!in_array($role, ['gudang', 'qc'], true)) {
            abort(404);
        }
        $signoff = $this->findSignoff($code, $role);
        if ($signoff->isApproved()) {
            return redirect()->route('verification.verify', $code);
        }
        $delivery = DeliveryNote::with(['customer', 'items.uom'])->findOrFail($signoff->delivery_note_id);
        $page = 'Tanda Tangan ' . strtoupper($role) . ' ' . $delivery->sj_no;

        return view('pages.public.surat_jalan_role_sign', compact('delivery', 'page', 'role', 'signoff'));
    }

    /**
     * Submit tanda tangan Gudang / QC dari QR.
     */
    public function publicRoleSign(Request $request, string $role, string $code)
    {
        if (!in_array($role, ['gudang', 'qc'], true)) {
            return response()->json(['success' => false, 'message' => 'Peran tidak valid.'], 404);
        }
        $signoff = $this->findSignoff($code, $role);

        if ($signoff->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Sudah ditandatangani sebelumnya.'], 400);
        }

        $request->validate([
            'name'        => 'required|string|max:255',
            'employee_no' => 'required|string|max:50',
        ]);

        $name = trim($request->name);
        $employeeNo = trim($request->employee_no);

        $employee = \App\Models\Employee::where('employee_id', $employeeNo)->first();
        if (!$employee || mb_strtolower(trim($employee->name)) !== mb_strtolower($name)) {
            return response()->json([
                'success' => false,
                'message' => 'Nama dan NIK Karyawan tidak cocok dengan database karyawan (cek di menu Employees).',
            ], 422);
        }

        $signoff->update([
            'sign_status' => 'approved',
            'signed_by'   => $employee->user?->id,
            'signed_name' => $employee->name,
            'employee_no' => $employee->employee_id,
            'signed_at'   => now(),
        ]);
        $signoff->deliveryNote->syncStatusFromSignoffs();

        $label = $role === 'gudang' ? 'Gudang' : 'QC';
        return response()->json(['success' => true, 'message' => "Terima kasih! Tanda tangan {$label} berhasil dicatat.", 'verify_url' => route('verification.verify', $code)]);
    }

    /**
     * Simpan base64 PNG tanda tangan ke disk public. Return path relatif atau null.
     */
    protected function storeSignatureImage(?string $base64, string $prefix): ?string
    {
        if (!$base64 || !str_contains($base64, 'base64,')) {
            return null;
        }
        $raw = base64_decode(explode('base64,', $base64, 2)[1] ?? '');
        if (!$raw || strlen($raw) < 100 || strlen($raw) > 2 * 1024 * 1024) {
            return null;
        }
        // Validasi benar file gambar PNG/JPEG
        $info = @getimagesizefromstring($raw);
        if (!$info || !in_array($info['mime'], ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        $filename = 'signatures/sj/' . $prefix . '-' . time() . '.png';
        Storage::disk('public')->put($filename, $raw);

        return $filename;
    }
}
