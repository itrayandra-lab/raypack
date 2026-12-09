<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Enums\SuratJalanCategory;
use App\Fpdf\SuratJalanPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\Company;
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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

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
     * Urutan nomor berikutnya (3 digit), di-reset per bulan, kategori, dan company.
     */
    private function nextSjSequence(Carbon $date, ?string $categoryCode, ?string $companyId = null, bool $lockForUpdate = false): string
    {
        $query = DeliveryNote::whereYear('delivery_date', $date->year)
            ->whereMonth('delivery_date', $date->month)
            ->when($categoryCode, fn($q) => $q->where('category_code', $categoryCode))
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->orderBy('order_number', 'desc');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $last = $query->first();

        return ($last && $last->order_number)
            ? str_pad((int) $last->order_number + 1, 3, '0', STR_PAD_LEFT)
            : '001';
    }

    private function companyCode(?string $companyId): string
    {
        $company = $companyId ? Company::find($companyId) : null;

        return $company?->code ?: 'LCA';
    }

    /**
     * Pastikan kode company pada No. Surat Jalan sama dengan company yang dipilih.
     * Format nomor: {urut}/SJ-{kategori}/{kode company}/{bulan romawi}/{tahun}.
     * Nomor manual dengan format bebas tidak dipaksa mengikuti format ini.
     */
    private function assertSjCompanyMatches(string $sjNo, ?string $companyId): void
    {
        $sjNo = trim($sjNo);
        if ($sjNo === '') {
            return;
        }

        if (!preg_match('#^(\d{3,})/SJ-([A-Za-z0-9]+)/([A-Za-z0-9]+)/([IVX]+)/(\d{4})$#', $sjNo, $matches)) {
            return;
        }

        $numberCompanyCode   = strtoupper($matches[3]);
        $selectedCompanyCode = strtoupper($this->companyCode($companyId));

        if ($numberCompanyCode !== $selectedCompanyCode) {
            throw ValidationException::withMessages([
                'sj_no' => "Kode company pada No. Surat Jalan ({$numberCompanyCode}) tidak sesuai dengan company yang dipilih ({$selectedCompanyCode}). Silakan perbaiki nomor surat jalan atau pilih company yang benar.",
            ]);
        }
    }

    private function buildSjNumber(string $seq, ?string $categoryCode, ?string $companyId, Carbon $date): string
    {
        return sprintf(
            '%s/SJ-%s/%s/%s/%s',
            $seq,
            $categoryCode ?: 'XXX',
            $this->companyCode($companyId),
            $this->getRomanMonth($date->month),
            $date->year
        );
    }

    private function extractSjSequence(?string $sjNo, string $categoryCode, ?string $companyId, Carbon $date): ?string
    {
        if (!$sjNo) {
            return null;
        }

        $pattern = sprintf(
            '/^(\d{3,})\/SJ-%s\/%s\/%s\/%s$/',
            preg_quote($categoryCode, '/'),
            preg_quote($this->companyCode($companyId), '/'),
            $this->getRomanMonth($date->month),
            $date->year
        );

        if (!preg_match($pattern, $sjNo, $matches)) {
            return null;
        }

        return str_pad((string) ((int) $matches[1]), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Hitung nomor surat jalan berikutnya.
     * Format: {urut:003}/SJ-{kategori}/{company}/{bulan romawi}/{tahun} (mis. 001/SJ-FG/LCA/X/2026)
     * Urutan di-reset per bulan, per kategori, dan per company.
     */
    private function resolveSjNumber(?string $deliveryDate, ?string $categoryCode, ?string $customerCode, ?string $companyId = null): string
    {
        $date = $deliveryDate ? Carbon::parse($deliveryDate) : Carbon::today();
        $seq = $this->nextSjSequence($date, $categoryCode, $companyId);

        return $this->buildSjNumber($seq, $categoryCode, $companyId, $date);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            if ($request->has('get_counts')) {
                return response()->json(['statusCounts' => $this->getStatusCounts()]);
            }

            $query = DeliveryNote::select('t_delivery_note.*')
                ->with(['customer', 'po', 'company'])
                ->withCount('items')
                ->orderByDesc('t_delivery_note.id');

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('t_delivery_note.status', $request->status);
            }
            if ($request->filled('category_code')) {
                $query->where('category_code', $request->category_code);
            }
            if ($request->filled('company_id')) {
                $query->where('t_delivery_note.company_id', $request->company_id);
            }
            if ($request->filled('date_from')) {
                $query->whereDate('delivery_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('delivery_date', '<=', $request->date_to);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('sj_info', function ($row) {
                    $company = $row->company;
                    $companyLine = '';
                    if ($company) {
                        $color = $company->color ? '#' . ltrim($company->color, '#') : null;
                        $companyLine = '<div><i class="fa fa-building-o text-muted"></i> '
                            . '<span style="font-weight:600;' . ($color ? 'color:' . e($color) . ';' : '') . '">' . e($company->nama) . '</span>'
                            . ($company->code ? ' <span class="text-muted">(' . e($company->code) . ')</span>' : '')
                            . '</div>';
                    }

                    return $companyLine . '
                        <div class="font-weight-bold">' . e($row->sj_no) . '</div>
                        <div class="text-muted"><i class="fa fa-calendar"></i> ' . ($row->delivery_date ? $row->delivery_date->format('d/m/Y') : '-') . '</div>
                        <div class="text-muted"><i class="fa fa-tag"></i> ' . e($row->category_label) . '</div>
                    ';
                })
                ->filterColumn('sj_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('sj_no', 'like', "%{$keyword}%")
                          ->orWhere('receiver_name', 'like', "%{$keyword}%")
                          ->orWhereHas('customer', fn($cq) => $cq->where('nama_customer', 'like', "%{$keyword}%"))
                          ->orWhereHas('company', function ($cq) use ($keyword) {
                              $cq->where('nama', 'like', "%{$keyword}%")
                                 ->orWhere('code', 'like', "%{$keyword}%");
                          });
                    });
                })
                ->addColumn('po_info', function ($row) {
                    return '
                        <div><i class="fa fa-file-text-o text-muted"></i> ' . e($row->po ? ($row->po->po_number ?: '-') : '-') . '</div>
                        <div><i class="fa fa-user text-muted"></i> ' . e($row->customer ? $row->customer->full_name : '-') . '</div>
                        ' . ($row->po_date ? '<div class="text-muted"><i class="fa fa-calendar"></i> ' . $row->po_date->format('d/m/Y') . '</div>' : '') . '
                    ';
                })
                ->filterColumn('po_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereHas('po', fn($pq) => $pq->where('po_number', 'like', "%{$keyword}%"))
                          ->orWhereHas('customer', fn($cq) => $cq->where('nama_customer', 'like', "%{$keyword}%"));
                    });
                })
                ->addColumn('shipping_info', function ($row) {
                    return '
                        <div>
                            <i class="fa fa-phone text-muted"></i> ' . e($row->receiver_name ?: '-') . '
                            ' . ($row->phone_number ? '<span class="text-muted">(' . e($row->phone_number) . ')</span>' : '') . '
                        </div>
                        <div class="text-muted sj-addr" style="max-width:280px;display:flex;align-items:flex-start;gap:6px;">
                            <i class="fa fa-map-marker" style="margin-top:3px;flex-shrink:0;"></i>
                            <div style="flex:1;min-width:0;">
                                <div class="sj-addr-text" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;" data-full-address="' . e($row->delivery_address ?: ($row->customer ? $row->customer->address : '-')) . '">' . e($row->delivery_address ?: ($row->customer ? $row->customer->address : '-')) . '</div>
                                <a href="javascript:void(0)" class="sj-addr-toggle" style="font-size:11px;">Baca selengkapnya</a>
                            </div>
                        </div>
                    ';
                })
                ->filterColumn('shipping_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('receiver_name', 'like', "%{$keyword}%")
                          ->orWhere('delivery_address', 'like', "%{$keyword}%")
                          ->orWhere('phone_number', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('status_info', function ($row) {
                    $badges = [
                        'draft'     => 'label-default',
                        'warehouse' => 'label-info',
                        'qc'        => 'label-primary',
                        'driver'    => 'label-warning',
                        'received'  => 'label-success',
                        'pending'   => 'label-warning',
                        'cancelled' => 'label-danger',
                    ];
                    $class = $badges[$row->status] ?? 'label-default';

                    return '<span class="label ' . $class . '">' . e($row->status_label) . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $actions = '<div class="btn-group dropup">
                                    <button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fa fa-gear"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';

                    $actions .= '<li><a href="' . route('surat-jalan.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat</a></li>';

                    if (auth()->user()->can('print surat jalan')) {
                        $actions .= '<li><a href="' . route('surat-jalan.print', $row->id) . '" target="_blank"><i class="fa fa-print"></i> Cetak</a></li>';
                    }
                    if (auth()->user()->can('edit surat jalan')) {
                        $actions .= '<li><a href="' . route('surat-jalan.edit', $row->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                    }
                    if (auth()->user()->can('delete surat jalan')) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" class="delete-sj text-danger" data-id="' . $row->id . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    $actions .= '</ul></div>';

                    return $actions;
                })
                ->rawColumns(['sj_info', 'po_info', 'shipping_info', 'status_info', 'action'])
                ->make(true);
        }

        $categories = $this->getCategories();
        $companies = Company::orderBy('nama')->get();
        $statusCounts = $this->getStatusCounts();
        $page = 'Surat Jalan Pengiriman';

        return view('pages.admin.surat_jalan.index', compact('categories', 'companies', 'page', 'statusCounts'));
    }

    public function getStatusCounts(): array
    {
        return [
            'all'       => DeliveryNote::count(),
            'draft'     => DeliveryNote::where('status', 'draft')->count(),
            'warehouse' => DeliveryNote::where('status', 'warehouse')->count(),
            'qc'        => DeliveryNote::where('status', 'qc')->count(),
            'driver'    => DeliveryNote::where('status', 'driver')->count(),
            'received'  => DeliveryNote::where('status', 'received')->count(),
            'pending'   => DeliveryNote::where('status', 'pending')->count(),
            'cancelled' => DeliveryNote::where('status', 'cancelled')->count(),
        ];
    }

    public function create()
    {
        $categories   = $this->getCategories();
        $customers    = Customer::orderBy('nama_customer')->get();
        $companies    = Company::orderBy('nama')->get();
        $companyCode  = Auth::user()->company_code ?: 'LBF';
        $currentCategory = $categories[0] ?? null;
        $userCompany = Auth::user()->companies()->first();
        $defaultCompanyId = $userCompany?->id;
        $previewNumber = $this->resolveSjNumber(null, $currentCategory?->value, null, $defaultCompanyId);

        $page = 'Surat Jalan Pengiriman - Buat';

        $uoms = Uom::orderBy('name')->get();

        return view('pages.admin.surat_jalan.create', compact('categories', 'customers', 'companies', 'companyCode', 'defaultCompanyId', 'previewNumber', 'page', 'uoms'));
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

        // Form selalu mengirim sj_no (prefill hasil generate), jadi penanda
        // manual diperlukan agar nomor otomatis tetap dihitung di server.
        $isManualSjNo = $request->boolean('sj_no_manual');

        $rules = [
            'delivery_date'       => 'required|date',
            'category_code'       => 'required|in:BB,FG,KMS,BRG,REG',
            'company_id'          => 'nullable|exists:m_company,id',
            'customer_id'         => 'nullable|exists:m_customer,id',
            'customer_address_id' => 'nullable|exists:m_address,id',
            'delivery_address'    => 'nullable|string',
            'phone_number'        => 'nullable|string|max:30',
            'sender_phone_number' => 'nullable|string|max:30',
            'receiver_name'       => 'required|string|max:255',
            'po_id'               => 'nullable|exists:t_purchase_orders,id',
            'note'                => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.nama_produk' => 'required|string',
            'items.*.qty'         => 'required|numeric|min:0',
            'items.*.uom_id'      => 'nullable|exists:m_uom,id',
            'items.*.po_item_id'  => 'nullable|exists:t_purchase_orders_items,id',
        ];

        if ($isManualSjNo) {
            $request->merge(['sj_no' => trim((string) $request->sj_no)]);
            $rules['sj_no'] = 'required|string|max:100|unique:t_delivery_note,sj_no';
        }

        $request->validate($rules);

        // Jangan mentah-mentah menyimpan nomor yang kode company-nya tidak
        // sesuai dengan company yang dipilih (mis. DIA vs LCA).
        if ($request->filled('sj_no')) {
            $this->assertSjCompanyMatches($request->sj_no, $request->company_id);
        }

        $user     = Auth::user();
        $category = SuratJalanCategory::from($request->category_code);

        try {
            $created = null;

            $sjNo = DB::transaction(function () use ($request, $user, $category, $isManualSjNo, &$created) {
                $date = Carbon::parse($request->delivery_date);
                $companyId = $request->company_id ?: null;

                if ($isManualSjNo) {
                    $sjNo = $request->sj_no;
                    // Bila manual mengikuti format, urutan berikutnya ikut
                    // melanjutkan nomor tsb; bila bebas, urutan tidak dipakai.
                    $seq = $this->extractSjSequence($sjNo, $category->value, $companyId, $date);
                } else {
                    $seq = $this->nextSjSequence($date, $category->value, $companyId, true);
                    $sjNo = $this->buildSjNumber($seq, $category->value, $companyId, $date);
                }

                $poDate = null;
                if ($request->po_id) {
                    $poDate = PurchaseOrder::where('id', $request->po_id)->value('po_date');
                }

                $delivery = DeliveryNote::create([
                    'sj_no'               => $sjNo,
                    'order_number'        => $seq,
                    'company_id'          => $companyId,
                    'po_id'               => $request->po_id,
                    'po_date'             => $poDate,
                    'category_code'       => $category->value,
                    'delivery_date'       => $date->toDateString(),
                    'customer_id'         => $request->customer_id ?: null,
                    'customer_address_id' => $request->customer_address_id,
                    'address_name'        => $request->address_name,
                    'delivery_address'    => $request->delivery_address,
                    'phone_number'        => $request->phone_number,
                    'sender_phone_number' => $request->sender_phone_number,
                    'receiver_name'       => $request->receiver_name,
                    'sender_id'           => $user->id,
                    'status'              => 'draft',
                    'note'                => $request->note,
                    'created_by'          => $user->id,
                ]);

                // Siapkan 5 baris signoff + pengirim otomatis tanda tangan
                DeliveryNoteSignoff::ensureFor($delivery->id);
                $creator = $user->employee;
                $delivery->signoffs()->where('role', 'pengirim')->update([
                    'sign_status' => 'approved',
                    'signed_by'   => $user->id,
                    'signed_name' => $creator?->name ?? $user->name,
                    'employee_no' => $creator?->employee_id,
                    'signed_at'   => now(),
                ]);

                foreach ($request->items as $i => $item) {
                    DeliveryNoteItem::create([
                        'delivery_note_id' => $delivery->id,
                        'row_number'       => $i + 1,
                        'item_type'        => $item['item_type'] ?? 'product',
                        'item_id'          => $item['item_id'] ?? null,
                        'po_item_id'       => ($item['po_item_id'] ?? null) ?: null,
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
                return response()->json([
                    'success'      => true,
                    'message'      => 'Surat jalan berhasil disimpan.',
                    'sj_no'        => $sjNo,
                    'id'           => $created->id,
                    'redirect_url' => route('surat-jalan.show', $created->id),
                ]);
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
        $companies  = Company::orderBy('nama')->get();
        $delivery->load(['items', 'customer', 'po', 'customerAddress']);
        $page = 'Surat Jalan Pengiriman - Edit';

        $uoms = Uom::orderBy('name')->get();

        return view('pages.admin.surat_jalan.edit', compact('delivery', 'categories', 'customers', 'companies', 'page', 'uoms'));
    }

    public function update(Request $request, DeliveryNote $delivery)
    {
        $this->decodeItemsJson($request);

        if ($request->filled('sj_no')) {
            $request->merge(['sj_no' => trim($request->sj_no)]);
        }

        $request->validate([
            'sj_no'               => ['nullable', 'string', 'max:100', Rule::unique('t_delivery_note', 'sj_no')->ignore($delivery->id)],
            'delivery_date'       => 'required|date',
            'category_code'       => 'required|in:BB,FG,KMS,BRG,REG',
            'company_id'          => 'nullable|exists:m_company,id',
            'customer_id'         => 'nullable|exists:m_customer,id',
            'customer_address_id' => 'nullable|exists:m_address,id',
            'delivery_address'    => 'nullable|string',
            'phone_number'        => 'nullable|string|max:30',
            'sender_phone_number' => 'nullable|string|max:30',
            'receiver_name'       => 'required|string|max:255',
            'po_id'               => 'nullable|exists:t_purchase_orders,id',
            'note'                => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.nama_produk' => 'required|string',
            'items.*.qty'         => 'required|numeric|min:0',
            'items.*.uom_id'      => 'nullable|exists:m_uom,id',
            'items.*.po_item_id'  => 'nullable|exists:t_purchase_orders_items,id',
        ]);

        // Nomor surat jalan yang diubah manual juga harus memakai kode company
        // yang sesuai dengan company terpilih.
        if ($request->filled('sj_no')) {
            $this->assertSjCompanyMatches($request->sj_no, $request->company_id ?: $delivery->company_id);
        }

        $user = Auth::user();

        try {
            DB::transaction(function () use ($request, $delivery, $user) {
                $poDate = null;
                if ($request->po_id) {
                    $poDate = PurchaseOrder::where('id', $request->po_id)->value('po_date');
                }

                $delivery->update([
                    'sj_no'               => $request->filled('sj_no') ? $request->sj_no : $delivery->sj_no,
                    'company_id'          => $request->company_id ?: null,
                    'po_id'               => $request->po_id,
                    'po_date'             => $poDate,
                    'category_code'       => $request->category_code,
                    'delivery_date'       => Carbon::parse($request->delivery_date)->toDateString(),
                    'customer_id'         => $request->customer_id ?: null,
                    'customer_address_id' => $request->customer_address_id,
                    'address_name'        => $request->address_name,
                    'delivery_address'    => $request->delivery_address,
                    'phone_number'        => $request->phone_number,
                    'sender_phone_number' => $request->sender_phone_number,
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
                        'po_item_id'       => ($item['po_item_id'] ?? null) ?: null,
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
                return response()->json([
                    'success'      => true,
                    'message'      => 'Surat jalan berhasil diperbarui.',
                    'redirect_url' => route('surat-jalan.show', $delivery->id),
                ]);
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

    public function destroy(Request $request, DeliveryNote $delivery)
    {
        $sjNo = $delivery->sj_no;
        $delivery->items()->delete();
        $delivery->signoffs()->delete();
        $delivery->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Surat Jalan {$sjNo} berhasil dihapus.",
            ]);
        }

        return redirect()->route('surat-jalan.index')
            ->with('success', "Surat Jalan {$sjNo} berhasil dihapus.");
    }

    public function print(DeliveryNote $delivery)
    {
        $delivery->load(['customer', 'po', 'sender', 'items.uom', 'customerAddress', 'signoffs.signedBy', 'company']);

        $pdf = new SuratJalanPrintFpdf($delivery);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function generateNumber(Request $request)
    {
        $number = $this->resolveSjNumber($request->delivery_date, $request->category_code, $request->customer_code, $request->company_id);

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

    public function checkPo(Request $request)
    {
        $request->validate([
            'po_id' => 'required|exists:t_purchase_orders,id',
        ]);

        $query = DeliveryNote::with([
            'customer:id,nama_customer,greeting',
            'company:id,code,nama',
            'po:id,po_number',
            'items.uom:id,symbol,name',
        ])->where('po_id', $request->po_id);

        if ($request->filled('exclude_id')) {
            $query->where('id', '!=', $request->exclude_id);
        }

        $count = (clone $query)->count();
        $deliveries = (clone $query)
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->limit(20)
            ->get([
                'id', 'sj_no', 'delivery_date', 'status', 'category_code',
                'customer_id', 'company_id', 'po_id', 'delivery_address',
                'receiver_name', 'note',
            ]);

        return response()->json([
            'success'   => true,
            'exists'    => $count > 0,
            'count'     => $count,
            'po_number' => PurchaseOrder::where('id', $request->po_id)->value('po_number'),
            'deliveries' => $deliveries->map(fn ($d) => [
                'id'             => $d->id,
                'sj_no'          => $d->sj_no,
                'delivery_date'  => $d->delivery_date ? $d->delivery_date->format('d/m/Y') : '-',
                'status'         => $d->status,
                'status_label'   => $d->status_label,
                'category_code'  => $d->category_code instanceof SuratJalanCategory
                    ? $d->category_code->value
                    : $d->category_code,
                'category_label' => $d->category_label,
                'customer_name'  => $d->customer?->full_name ?? '-',
                'company_name'   => trim(($d->company?->code ? $d->company->code . ' - ' : '') . ($d->company?->nama ?? '')),
                'po_number'      => $d->po?->po_number ?? '-',
                'receiver_name'  => $d->receiver_name,
                'delivery_address' => $d->delivery_address,
                'items'          => $d->items->map(fn ($item) => [
                    'row_number'     => $item->row_number,
                    'nama_produk'    => $item->nama_produk,
                    'na_number'      => $item->na_number,
                    'qty_po'         => $item->qty_po !== null ? (float) $item->qty_po : null,
                    'qty'            => (float) $item->qty,
                    'qty_dispatched' => $item->qty_dispatched !== null ? (float) $item->qty_dispatched : null,
                    'uom'            => $item->uom?->symbol ?: ($item->uom?->name ?? ''),
                    'batch_no'       => $item->batch_no,
                    'keterangan'     => $item->keterangan,
                ])->values(),
                'url'            => route('surat-jalan.show', $d->id),
            ])->values(),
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
                            'po_item_id'  => $it->id,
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
                            'po_item_id'  => $it->id,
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
                            'po_item_id'  => $it->id,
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
                    // ->where('qty_available', '>', 0)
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
                    // ->where('qty_available', '>', 0)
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
                ->whereIn('warehouse_status', ['diterima', 'draft'])
                ->whereRaw('total_units > outgoing_quantity')
                ->orderBy('box_number')
                ->get(['id', 'box_code', 'box_number', 'total_units', 'outgoing_quantity']);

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

        $groups = $boxes->groupBy(fn($b) => (string) ((float) $b->total_units - (float) $b->outgoing_quantity));
        $groupKeys = $groups->keys()->sort(fn($a, $b) => (float) $b <=> (float) $a);
        $parts = [];

        foreach ($groupKeys as $key) {
            $group = $groups[$key];
            $nos = $group->pluck('box_number')->map(fn($n) => (int) $n)->sort()->values();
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
            'dus.*.box_number'  => 'required|integer|min:1',
            'dus.*.total_units' => 'required|numeric|min:0.01',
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
                $dusTotal = collect($request->dus)->sum(fn($d) => (float) $d['total_units']);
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
                    $boxCode = 'DUS-' . Carbon::today()->format('Ymd') . '-' . $stock->id . '-' . $d['box_number'];
                    if (SekunderBox::where('box_code', $boxCode)->exists()) {
                        $boxCode .= '-' . strtoupper(\Illuminate\Support\Str::random(4));
                    }
                    $dusRows[] = SekunderBox::create([
                        'secondary_job_id'   => $job->id,
                        'production_item_id' => $prodItem->id,
                        'box_code'           => $boxCode,
                        'batch_number'       => $batchNumber,
                        'product_name'       => $namaProduk,
                        'total_units'        => (float) $d['total_units'],
                        'packaging_type'     => 'direct',
                        'units_per_inner_box' => null,
                        'inner_box_quantity' => null,
                        'outgoing_quantity'  => 0,
                        'box_number'         => (int) $d['box_number'],
                        'qc_status'          => 'qc_pass',
                        'warehouse_status'   => 'diterima',
                        'created_by'         => $userId,
                        'updated_by'         => $userId,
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
    /**
     * Upload / ganti no resi dan file resi pengiriman (AJAX, fallback redirect).
     */
    public function uploadResi(Request $request, DeliveryNote $delivery)
    {
        abort_unless(Auth::user()->can('upload resi surat jalan'), 403);

        $request->validate([
            'resi_no'   => 'nullable|string|max:100',
            'resi_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if (!$request->filled('resi_no') && !$request->hasFile('resi_file') && !$delivery->resi_file) {
            $message = 'Isi no resi atau pilih file resi.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $data = ['resi_no' => $request->filled('resi_no') ? trim($request->resi_no) : null];

        if ($request->hasFile('resi_file')) {
            if ($delivery->resi_file) {
                Storage::disk('public')->delete($delivery->resi_file);
            }
            $data['resi_file'] = $request->file('resi_file')->store('delivery-note/resi', 'public');
        }

        $delivery->update($data + ['updated_by' => Auth::id()]);

        if ($request->expectsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => 'Resi pengiriman berhasil disimpan.',
                'resi_no'   => $delivery->resi_no,
                'resi_url'  => $delivery->resi_file ? Storage::disk('public')->url($delivery->resi_file) : null,
            ]);
        }

        return back()->with('success', 'Resi pengiriman berhasil disimpan.');
    }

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

        $signer = \App\Models\User::with('employee')->find($request->user_id ?: Auth::id());

        $signoff->update([
            'sign_status' => 'approved',
            'signed_by'   => $signer?->id ?? Auth::id(),
            'signed_name' => $signer?->employee?->name ?? $signer?->name,
            'employee_no' => $signer?->employee?->employee_id,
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
     * Cari user untuk dropdown penandatangan (select2 ajax, 10 per halaman).
     */
    public function searchUsers(Request $request)
    {
        $request->validate([
            'q'    => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1|max:500',
        ]);

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;

        $me = Auth::user();

        $users = \App\Models\User::with('employee.division')
            ->when($q !== '', fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->when($q === '' && $me, fn($query) => $query->where('id', '!=', $me->id))
            ->orderBy('name')
            ->forPage($page, $perPage + 1)
            ->get();

        $hasMore = $users->count() > $perPage;
        $users = $users->take($perPage);

        $results = $users->map(fn($u) => [
            'id'   => $u->id,
            'text' => $u->name . ($u->employee && $u->employee->division && $u->employee->division->nama_divisi ? ' - ' . $u->employee->division->nama_divisi : ''),
        ])->values();

        // Pastikan user login selalu ada di pilihan (halaman pertama tanpa pencarian)
        if ($me && $page === 1 && $q === '') {
            $results->prepend(['id' => $me->id, 'text' => $me->name . ' (Saya)']);
        }

        return response()
            ->json([
                'results'   => $results,
                'has_more'  => $hasMore,
                'next_page' => $hasMore ? $page + 1 : null,
            ])
            ->header('Cache-Control', 'no-store');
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
            'photo'       => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'agree'       => 'accepted',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->storeSignoffPhoto($request->file('photo'), $signoff->delivery_note_id);
        }

        $signoff->update([
            'sign_status' => 'approved',
            'signed_name' => $request->driver_name,
            'signed_at'   => now(),
            'photo'       => $photoPath,
        ]);
        $signoff->deliveryNote->syncStatusFromSignoffs();

        return response()->json(['success' => true, 'message' => 'Terima kasih! Konfirmasi penerimaan barang berhasil dicatat.', 'verify_url' => route('verification.verify', $code)]);
    }

    protected function storeSignoffPhoto($file, int $deliveryNoteId): ?string
    {
        $isWebp = $file->getMimeType() === 'image/webp'
            || strtolower((string) $file->getClientOriginalExtension()) === 'webp';

        if (!$isWebp) {
            return $file->store('signatures/sj', 'public');
        }

        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (!$image) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'sjp_') . '.jpg';
        imagejpeg($image, $tmp, 82);
        imagedestroy($image);

        if (!file_exists($tmp)) {
            return null;
        }

        $path = 'signatures/sj/signoff-' . $deliveryNoteId . '-' . time() . '.jpg';
        Storage::disk('public')->put($path, file_get_contents($tmp));
        @unlink($tmp);

        return $path;
    }

    /**
     * Proxy kompresi foto driver ke layanan eksternal (API key tetap di server).
     */
    public function compressPhoto(Request $request, string $code)
    {
        $signoff = $this->findSignoff($code, 'driver');

        if ($signoff->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Sudah dikonfirmasi sebelumnya.'], 403);
        }

        return $this->compressPhotoResponse($request);
    }

    /**
     * Proxy kompresi foto untuk tanda tangan Gudang / QC.
     */
    public function compressRolePhoto(Request $request, string $role, string $code)
    {
        if (!in_array($role, ['gudang', 'qc'], true)) {
            return response()->json(['message' => 'Peran tidak valid.'], 404);
        }

        $signoff = $this->findSignoff($code, $role);

        if ($signoff->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Sudah ditandatangani sebelumnya.'], 403);
        }

        return $this->compressPhotoResponse($request);
    }

    /**
     * Proxy kompresi foto untuk tanda tangan penerima.
     */
    public function compressReceiverPhoto(Request $request, string $code)
    {
        $signoff = $this->findSignoff($code, 'penerima');

        if ($signoff->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Surat jalan ini sudah ditandatangani penerima.'], 403);
        }

        return $this->compressPhotoResponse($request);
    }

    protected function compressPhotoResponse(Request $request)
    {
        $request->validate([
            'photo' => 'required|file|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        $url = config('services.image_compression.url');
        $key = config('services.image_compression.key');

        if (!$url || !$key) {
            return response()->json(['success' => false, 'message' => 'Layanan kompresi belum dikonfigurasi.'], 500);
        }

        $file = $request->file('photo');

        try {
            $response = Http::timeout(30)
                ->withHeaders(['X-API-KEY' => $key])
                ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->post($url, [
                    'quality' => (string) config('services.image_compression.quality', '10'),
                    'format'  => (string) config('services.image_compression.format', 'webp'),
                ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menghubungi layanan kompresi.'], 502);
        }

        if (!$response->successful()) {
            return response()->json(['success' => false, 'message' => 'Kompresi gagal (HTTP ' . $response->status() . ').'], 422);
        }

        $binary = $response->body();
        if (!$binary || strlen($binary) < 100) {
            return response()->json(['success' => false, 'message' => 'Hasil kompresi tidak valid.'], 422);
        }

        $contentType = (string) ($response->header('Content-Type') ?: 'image/webp');
        if (!str_starts_with($contentType, 'image/')) {
            $contentType = 'image/webp';
        }

        return response($binary)
            ->header('Content-Type', $contentType)
            ->header('Cache-Control', 'no-store');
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
            'photo'         => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'agree'         => 'accepted',
        ]);

        $photo = null;
        if ($request->hasFile('photo')) {
            $photo = $this->storeSignoffPhoto($request->file('photo'), $signoff->delivery_note_id);
        } elseif ($request->method === 'wet') {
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
            'photo'       => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'agree'       => 'accepted',
        ]);

        $name = trim($request->name);
        $employeeNo = trim($request->employee_no);

        $normalizeName = function (string $value): string {
            $value = str_replace(["\xC2\xA0", "\xE2\x80\xAF"], ' ', $value);
            $value = preg_replace('/\s+/u', ' ', $value);
            return mb_strtolower(trim($value));
        };

        $employee = \App\Models\Employee::where('employee_id', $employeeNo)->first();

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'NIK/ID Karyawan tidak ditemukan di database karyawan (cek di menu Employees).',
            ], 422);
        }

        if (strcasecmp((string) $employee->status, 'Active') !== 0) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan dengan NIK tersebut berstatus tidak aktif dan tidak dapat menandatangani.',
            ], 422);
        }

        if ($normalizeName($employee->name) !== $normalizeName($name)) {
            return response()->json([
                'success' => false,
                'message' => 'Nama tidak cocok dengan NIK tersebut. Pastikan penulisan nama sama persis dengan data karyawan.',
            ], 422);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->storeSignoffPhoto($request->file('photo'), $signoff->delivery_note_id);
        }

        $signoff->update([
            'sign_status' => 'approved',
            'signed_by'   => $employee->user?->id,
            'signed_name' => $employee->name,
            'employee_no' => $employee->employee_id,
            'signed_at'   => now(),
            'photo'       => $photoPath,
        ]);
        $signoff->deliveryNote->syncStatusFromSignoffs();

        $label = $role === 'gudang' ? 'Gudang' : 'QC';
        return response()->json(['success' => true, 'message' => "Terima kasih! Tanda tangan {$label} berhasil dicatat.", 'verify_url' => route('verification.verify', $code)]);
    }

    /**
     * Daftar nama karyawan (dropdown) untuk halaman tanda tangan Gudang/QC.
     * Hanya mengembalikan nama, 10 per halaman, terikat kode verifikasi.
     */
    public function employeeNames(Request $request, string $role, string $code)
    {
        if (!in_array($role, ['gudang', 'qc'], true)) {
            return response()->json(['message' => 'Peran tidak valid.'], 404);
        }

        $signoff = $this->findSignoff($code, $role);
        if ($signoff->isApproved()) {
            return response()->json(['message' => 'Sudah ditandatangani sebelumnya.'], 403);
        }

        $request->validate([
            'q'    => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1|max:500',
        ]);

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;

        $names = \App\Models\Employee::query()
            ->where('status', 'Active')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->when($q !== '', fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->select('name')
            ->distinct()
            ->forPage($page, $perPage + 1)
            ->pluck('name');

        $hasMore = $names->count() > $perPage;

        return response()
            ->json([
                'results'   => $names->take($perPage)->values(),
                'has_more'  => $hasMore,
                'next_page' => $hasMore ? $page + 1 : null,
            ])
            ->header('Cache-Control', 'no-store');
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
