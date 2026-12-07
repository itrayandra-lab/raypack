<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Formula;
use App\Models\Bpom;
use App\Models\BpomProduct;
use App\Models\Customer;
use App\Models\PackagingType;
use App\Models\PurchaseOrder;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class BpomController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view bpom')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($request->ajax()) {
            $requests = Bpom::with(['brand.customer', 'creator', 'products'])
                ->select('t_bpom.*')
                ->leftJoin('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
                ->leftJoin('m_customer', 'm_customer.id', '=', 'm_brand.customer_id');
            
            $requests = $this->applyCompanyFilter($requests);
            
            $requests = $requests->orderBy('t_bpom.request_date', 'desc')
                ->orderBy('t_bpom.created_at', 'desc');
            
            return DataTables::of($requests)
                ->addIndexColumn()
                ->addColumn('formatted_request_date', function($row) {
                    return $row->request_date ? \Carbon\Carbon::parse($row->request_date)->format('d/m/Y') : '-';
                })
                ->addColumn('code_info', function($row) {
                    return '<strong class="text-primary">' . $row->code . '</strong>';
                })
                ->addColumn('brand_info', function($row) {
                    return '
                        <div>
                            <strong>' . ($row->brand->brand_name ?? '-') . '</strong><br>
                            <span class="text-muted">' . ($row->brand->customer->nama_customer ?? '-') . '</span>
                        </div>
                    ';
                })
                ->filterColumn('brand_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('m_brand.brand_name', 'like', "%{$keyword}%")
                          ->orWhere('m_customer.nama_customer', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('product_count', function($row) {
                    return $row->products->count() . ' produk';
                })
                ->addColumn('status_info', function($row) {
                    return '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';
                    
                    $actions .= '<li><a href="' . route('marketing.bpom.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    
                    if (auth()->user()->can('edit bpom')) {
                        $actions .= '<li><a href="' . route('marketing.bpom.edit', $row->id) . '"><i class="fa fa-edit text-warning"></i> Edit</a></li>';
                    }
                    
                    if (auth()->user()->can('delete bpom')) {
                        $actions .= '<li><a href="javascript:void(0);" class="delete-bpom" data-id="' . $row->id . '"><i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                    }
                    
                    $actions .= '</ul></div>';
                    
                    return $actions;
                })
                ->rawColumns(['code_info', 'brand_info', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'Registrasi BPOM';
        return view('pages.admin.marketing.bpom.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create bpom')) {
            abort(403);
        }

        $page = 'Pengajuan BPOM';
        $user = Auth::user();
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId || $activeCompanyId === 'all') {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $customersQuery = Customer::query();
        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $customersQuery->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId)
                ->select('m_customer.*');
        }
        $customers = $customersQuery->orderBy('m_customer.nama_customer', 'asc')->get();

        $brandsQuery = Brand::query();
        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $brandsQuery->join('m_customer', 'm_brand.customer_id', '=', 'm_customer.id')
                ->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId)
                ->select('m_brand.*');
        }
        $brands = $brandsQuery->orderBy('m_brand.brand_name', 'asc')->get();
        
        $packagingTypes = PackagingType::where('is_active', true)->orderBy('package_name')->get();
        $uoms = Uom::orderBy('name')->get();
        
        return view('pages.admin.marketing.bpom.create', compact('page', 'customers', 'brands', 'packagingTypes', 'uoms'));
    }

    /**
     * Data PO untuk prefilling pengajuan BPOM.
     */
    public function poPrefill(Request $request)
    {
        if (!auth()->user()->can('create bpom')) {
            abort(403);
        }

        $request->validate([
            'po' => 'required|integer|exists:t_purchase_orders,id',
        ]);

        $po = PurchaseOrder::with([
            'customer',
            'brand',
            'category',
            'items.formula',
            'items.uom',
            'items.product',
        ])->findOrFail($request->po);

        if ($po->type !== 'in' || !in_array($po->category->code ?? null, ['LEGAL', 'REG'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'PO ini bukan PO Internal kategori LEGAL/REG.',
            ], 422);
        }

        // Batasi akses sesuai company aktif, sama seperti daftar PO.
        $user = Auth::user();
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if (!$isExcludedRole) {
            if ($activeCompanyId === 'all') {
                $userCompanies = $user->companies()
                    ->pluck('m_company.id')
                    ->map(fn ($id) => (int) $id)
                    ->toArray();

                if (!empty($userCompanies) && !in_array((int) $po->po_source, $userCompanies, true)) {
                    abort(403);
                }
            } elseif ($activeCompanyId && (int) $po->po_source !== (int) $activeCompanyId) {
                abort(403);
            }
        }

        $grouped = [];

        foreach ($po->items as $item) {
            if (!$item->formula_id || !$item->formula) {
                continue;
            }

            $formulaId = (int) $item->formula_id;

            if (!isset($grouped[$formulaId])) {
                $formulaNo = trim((string) ($item->formula->formula_no ?? ''));
                $productName = $item->formula->product_name ?: ($item->product->name ?? '');
                $formulaText = $formulaNo;

                if ($productName) {
                    $formulaText = $formulaText !== '' ? $formulaText . ' - ' . $productName : $productName;
                }

                $grouped[$formulaId] = [
                    'formula_id' => $formulaId,
                    'formula_no' => $formulaNo,
                    'formula_text' => $formulaText,
                    'product_name' => $productName,
                    'nettos' => [],
                ];
            }

            if ((float) $item->netto > 0 && $item->uom_id) {
                $nettoKey = $item->netto . '|' . $item->uom_id;
                $grouped[$formulaId]['nettos'][$nettoKey] = [
                    'value' => (float) $item->netto,
                    'uom_id' => (int) $item->uom_id,
                    'uom_symbol' => $item->uom->symbol ?? '',
                ];
            }
        }

        $products = array_values(array_map(function ($product) {
            $product['nettos'] = array_values($product['nettos']);
            return $product;
        }, $grouped));

        return response()->json([
            'success' => true,
            'po_id' => $po->id,
            'po_number' => $po->po_number,
            'customer_id' => $po->customer_id,
            'customer_name' => $po->customer->nama_customer ?? '',
            'brand_id' => $po->brand_id,
            'brand_name' => $po->brand->brand_name ?? '',
            'request_date' => now()->toDateString(),
            'products' => $products,
        ]);
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create bpom')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk membuat BPOM.');
        }

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'required|exists:m_brand,id',
            'request_date' => 'required|date',
            'products' => 'required|array|min:1',
            'products.*.formula_id' => 'required|exists:t_formula,id',
            'products.*.product_name' => 'required|string|max:255',
            'products.*.product_form' => 'nullable|string|max:100',
            'products.*.product_color' => 'nullable|string|max:100',
            'products.*.packaging_primer' => 'required|array|min:1',
            'products.*.nettos' => 'required|array|min:1',
            'products.*.nettos.*.value' => 'required|numeric|min:0',
            'products.*.nettos.*.uom_id' => 'required|exists:m_uom,id',
        ]);

        DB::beginTransaction();
        try {
            $bpom = Bpom::createWithUniqueCode([
                'brand_id' => $request->brand_id,
                'request_date' => $request->request_date,
                'status' => 'submission',
                'created_by' => auth()->id()
            ]);

            foreach ($request->products as $productData) {
                $product = BpomProduct::create([
                    'bpom_id' => $bpom->id,
                    'formula_id' => $productData['formula_id'],
                    'product_name' => $productData['product_name'],
                    'product_form' => $productData['product_form'] ?? null,
                    'product_color' => $productData['product_color'] ?? null,
                ]);

                if (!empty($productData['packaging_primer'])) {
                    $product->packagingTypes()->attach($productData['packaging_primer']);
                }

                if (!empty($productData['nettos'])) {
                    foreach ($productData['nettos'] as $netto) {
                        $product->nettos()->create([
                            'netto_value' => $netto['value'],
                            'uom_id' => $netto['uom_id']
                        ]);
                    }
                }
            }

            DB::commit();
            return redirect()->route('marketing.bpom.index')->with('success', 'BPOM berhasil dibuat');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        if (!auth()->user()->can('view bpom')) {
            abort(403);
        }

        $query = Bpom::with(['brand.customer', 'creator', 'products.formula', 'products.packagingTypes', 'products.nettos.uom'])
            ->select('t_bpom.*')
            ->leftJoin('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 'm_brand.customer_id');
        
        $query = $this->applyCompanyFilter($query);
        
        $bpom = $query->findOrFail($id);
        
        $page = 'Detail BPOM';
        return view('pages.admin.marketing.bpom.show', compact('page', 'bpom'));
    }

    public function edit($id)
    {
        if (!auth()->user()->can('edit bpom')) {
            abort(403);
        }

        $query = Bpom::with(['brand.customer', 'products.formula', 'products.packagingTypes', 'products.nettos.uom'])
            ->select('t_bpom.*')
            ->leftJoin('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 'm_brand.customer_id');
        
        $query = $this->applyCompanyFilter($query);
        
        $bpom = $query->findOrFail($id);
        
        $page = 'Edit BPOM';
        $customers = Customer::orderBy('nama_customer')->get();
        $packagingTypes = PackagingType::where('is_active', true)->orderBy('package_name')->get();
        $uoms = Uom::orderBy('name')->get();
        
        return view('pages.admin.marketing.bpom.edit', compact('page', 'bpom', 'customers', 'packagingTypes', 'uoms'));
    }

    public function getProducts(Request $request, $id)
    {
        $bpom = Bpom::with(['brand', 'products.formula', 'products.packagingTypes', 'products.nettos.uom'])->findOrFail($id);
        
        $products = $bpom->products->map(function($product, $index) use ($bpom) {
            $primerPackagings = $product->packagingTypes->whereIn('type', ['Primary Master']);
            $sekunderPackagings = $product->packagingTypes->whereIn('type', ['Secondary Master', 'Packaging Features']);
            
            $nettos = $product->nettos->map(function($netto) {
                $value = rtrim(rtrim(number_format($netto->netto_value, 2, '.', ''), '0'), '.');
                return $value . ' ' . $netto->uom->symbol;
            })->join(', ');
            
            return [
                'DT_RowIndex' => $index + 1,
                'product_name' => '<strong>' . '<span style="text-transform: uppercase;">' . $bpom->brand->brand_name . '</span>' . ' ' . $product->product_name . '</strong><br><small class="text-muted">' . $product->formula->formula_no . '</small>',
                'nettos' => $nettos,
                'primer_packaging' => $primerPackagings->pluck('package_name')->join(', ') ?: '-',
                'sekunder_packaging' => $sekunderPackagings->pluck('package_name')->join(', ') ?: '-',
                'product_form' => $product->product_form ?: '-',
                'product_color' => $product->product_color ?: '-',
                'action' => $this->getProductActionButtons($product, $primerPackagings, $sekunderPackagings)
            ];
        });
        
        return response()->json(['data' => $products]);
    }

    private function getProductActionButtons($product, $primerPackagings, $sekunderPackagings)
    {
        $nettos = $product->nettos->map(function($n) {
            return ['value' => $n->netto_value, 'uom_id' => $n->uom_id];
        });
        
        return '<div class="btn-group">
                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right">
                        <li>
                            <a href="javascript:void(0);" class="editProduct" 
                                data-id="' . $product->id . '"
                                data-formula-id="' . $product->formula_id . '"
                                data-formula-text="' . $product->formula->formula_no . ' - ' . $product->formula->product_name . '"
                                data-product-name="' . $product->product_name . '"
                                data-product-form="' . $product->product_form . '"
                                data-product-color="' . $product->product_color . '"
                                data-primer-ids="' . $primerPackagings->pluck('id')->join(',') . '"
                                data-sekunder-ids="' . $sekunderPackagings->pluck('id')->join(',') . '"
                                data-nettos=\'' . json_encode($nettos) . '\'>
                                <i class="fa fa-edit text-warning"></i> Edit
                            </a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="deleteProduct" data-id="' . $product->id . '">
                                <i class="fa fa-trash text-danger"></i> Hapus
                            </a>
                        </li>
                    </ul>
                </div>';
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit bpom')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit BPOM.');
        }

        $query = Bpom::select('t_bpom.*')
            ->leftJoin('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 'm_brand.customer_id');
        
        $query = $this->applyCompanyFilter($query);
        
        $bpom = $query->findOrFail($id);

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'required|exists:m_brand,id',
            'request_date' => 'required|date',
            'products' => 'required|array|min:1',
            'products.*.formula_id' => 'required|exists:t_formula,id',
            'products.*.product_name' => 'required|string|max:255',
            'products.*.product_form' => 'nullable|string|max:100',
            'products.*.product_color' => 'nullable|string|max:100',
            'products.*.packaging_primer' => 'required|array|min:1',
            'products.*.nettos' => 'required|array|min:1',
            'products.*.nettos.*.value' => 'required|numeric|min:0',
            'products.*.nettos.*.uom_id' => 'required|exists:m_uom,id',
        ]);

        DB::beginTransaction();
        try {
            $sameBrand = $bpom->brand_id == $request->brand_id;
            $sameYear = $bpom->request_date
                && $request->request_date
                && $bpom->request_date->format('Y') === \Carbon\Carbon::parse($request->request_date)->format('Y');

            if ($sameBrand && $sameYear) {
                $bpom->update([
                    'brand_id' => $request->brand_id,
                    'request_date' => $request->request_date,
                ]);
            } else {
                $bpom->update([
                    'code' => Bpom::generateCode($request->brand_id, \Carbon\Carbon::parse($request->request_date)->year),
                    'brand_id' => $request->brand_id,
                    'request_date' => $request->request_date,
                ]);
            }

            $bpom->products()->delete();

            foreach ($request->products as $productData) {
                $product = BpomProduct::create([
                    'bpom_id' => $bpom->id,
                    'formula_id' => $productData['formula_id'],
                    'product_name' => $productData['product_name'],
                    'product_form' => $productData['product_form'] ?? null,
                    'product_color' => $productData['product_color'] ?? null,
                ]);

                if (!empty($productData['packaging_primer'])) {
                    $product->packagingTypes()->attach($productData['packaging_primer']);
                }

                if (!empty($productData['nettos'])) {
                    foreach ($productData['nettos'] as $netto) {
                        $product->nettos()->create([
                            'netto_value' => $netto['value'],
                            'uom_id' => $netto['uom_id']
                        ]);
                    }
                }
            }

            DB::commit();
            return redirect()->route('marketing.bpom.index')->with('success', 'BPOM berhasil diperbarui');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function searchFormula(Request $request)
    {
        try {
            $search = $request->get('q', '');
            $page = $request->get('page', 1);
            $perPage = 10;
            
            $query = Formula::with(['sampleRequest.customer'])
                ->whereIn('status', ['release', 'approved']);
            
            // Jika ada search term, filter berdasarkan formula_no atau product_name
            if (!empty($search)) {
                $query->where(function($q) use ($search) {
                    $q->where('formula_no', 'like', "%{$search}%")
                      ->orWhere('product_name', 'like', "%{$search}%");
                });
            }
            
            // Order by terbaru (created_at descending)
            $query->orderBy('created_at', 'desc');
            
            // Pagination
            $offset = ($page - 1) * $perPage;
            $formulas = $query->skip($offset)->take($perPage + 1)->get();
            
            $hasMore = $formulas->count() > $perPage;
            if ($hasMore) {
                $formulas = $formulas->slice(0, $perPage);
            }

            $results = [];
            foreach ($formulas as $formula) {
                $results[] = [
                    'id' => $formula->id,
                    'text' => $formula->formula_no . ' - ' . ($formula->product_name ?? 'No Name'),
                    'formula_no' => $formula->formula_no,
                    'product_name' => $formula->product_name ?? '',
                ];
            }
            
            return response()->json([
                'results' => $results,
                'pagination' => [
                    'more' => $hasMore
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'results' => [],
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getBrandsByCustomer(Request $request)
    {
        try {
            $customerId = $request->get('customer_id');
            
            if (!$customerId) {
                return response()->json(['brands' => []]);
            }
            
            $user = Auth::user();
            $activeCompanyId = session('active_company_id');
            if (!$activeCompanyId || $activeCompanyId === 'all') {
                $activeCompanyId = $user->getActiveCompanyId();
            }
            
            $brandsQuery = Brand::where('m_brand.customer_id', $customerId)
                ->orWhereHas('customers', fn($q) => $q->where('m_brand_customer.customer_id', $customerId));
            
            if ($activeCompanyId && $activeCompanyId !== 'all') {
                $brandsQuery->join('m_customer', 'm_brand.customer_id', '=', 'm_customer.id')
                    ->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                    ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                    ->where('m_employee.company_id', $activeCompanyId)
                    ->select('m_brand.*');
            }
            
            $brands = $brandsQuery->orderBy('m_brand.brand_name', 'asc')->get();

            return response()->json(['brands' => $brands]);
            
        } catch (\Exception $e) {
            return response()->json([
                'brands' => [],
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function generateCode(Request $request)
    {
        try {
            $brandId = $request->get('brand_id');
            
            if (!$brandId) {
                return response()->json(['code' => '']);
            }
            
            $code = Bpom::generateCode($brandId);

            return response()->json(['code' => $code]);
            
        } catch (\Exception $e) {
            return response()->json([
                'code' => '',
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function storeProduct(Request $request)
    {
        try {
            $request->validate([
                'bpom_id' => 'nullable|exists:t_bpom,id',
                'brand_id' => 'required|exists:m_brand,id',
                'request_date' => 'required|date',
                'formula_id' => 'required|exists:t_formula,id',
                'product_name' => 'required|string|max:255',
                'product_form' => 'nullable|string|max:100',
                'product_color' => 'nullable|string|max:100',
                'packaging_primer' => 'required|array|min:1',
                'packaging_sekunder' => 'nullable|array',
                'nettos' => 'required|array|min:1',
                'nettos.*.value' => 'required|numeric|min:0',
                'nettos.*.uom_id' => 'required|exists:m_uom,id',
            ]);

            DB::beginTransaction();

            if ($request->bpom_id) {
                $bpomQuery = Bpom::select('t_bpom.*')
                    ->leftJoin('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
                    ->leftJoin('m_customer', 'm_customer.id', '=', 'm_brand.customer_id');
                $bpomQuery = $this->applyCompanyFilter($bpomQuery);
                $bpom = $bpomQuery->findOrFail($request->bpom_id);
            } else {
                $bpom = Bpom::createWithUniqueCode([
                    'brand_id' => $request->brand_id,
                    'request_date' => $request->request_date,
                    'created_by' => auth()->id()
                ]);
            }

            $product = BpomProduct::create([
                'bpom_id' => $bpom->id,
                'formula_id' => $request->formula_id,
                'product_name' => $request->product_name,
                'product_form' => $request->product_form,
                'product_color' => $request->product_color,
            ]);

            $packagingIds = array_merge(
                $request->packaging_primer ?? [],
                $request->packaging_sekunder ?? []
            );
            
            if (!empty($packagingIds)) {
                $product->packagingTypes()->attach($packagingIds);
            }

            foreach ($request->nettos as $netto) {
                $product->nettos()->create([
                    'netto_value' => $netto['value'],
                    'uom_id' => $netto['uom_id']
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil ditambahkan',
                'bpom_id' => $bpom->id,
                'product_id' => $product->id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function deleteProduct($id)
    {
        try {
            $product = BpomProduct::findOrFail($id);
            
            $product->delete();

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateProduct(Request $request, $id)
    {
        try {
            $request->validate([
                'formula_id' => 'required|exists:t_formula,id',
                'product_name' => 'required|string|max:255',
                'product_form' => 'nullable|string|max:100',
                'product_color' => 'nullable|string|max:100',
                'packaging_primer' => 'required|array|min:1',
                'packaging_sekunder' => 'nullable|array',
                'nettos' => 'required|array|min:1',
                'nettos.*.value' => 'required|numeric|min:0',
                'nettos.*.uom_id' => 'required|exists:m_uom,id',
            ]);

            DB::beginTransaction();

            $product = BpomProduct::findOrFail($id);
            
            $product->update([
                'formula_id' => $request->formula_id,
                'product_name' => $request->product_name,
                'product_form' => $request->product_form,
                'product_color' => $request->product_color,
            ]);

            $product->packagingTypes()->detach();
            $packagingIds = array_merge(
                $request->packaging_primer ?? [],
                $request->packaging_sekunder ?? []
            );
            
            if (!empty($packagingIds)) {
                $product->packagingTypes()->attach($packagingIds);
            }

            $product->nettos()->delete();
            foreach ($request->nettos as $netto) {
                $product->nettos()->create([
                    'netto_value' => $netto['value'],
                    'uom_id' => $netto['uom_id']
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil diupdate',
                'product_id' => $product->id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getFormulaDetails(Request $request)
    {
        try {
            $formulaId = $request->get('formula_id');
            
            if (!$formulaId) {
                return response()->json(['error' => 'Formula ID required'], 400);
            }
            
            $formula = Formula::with(['sampleRequest', 'specification'])->find($formulaId);

            if (!$formula) {
                return response()->json(['error' => 'Formula not found'], 404);
            }

            $specification = $formula->specification;
            
            $primaryPackagings = [];
            $secondaryPackagings = [];
            $selectedPrimaryIds = [];
            $selectedSecondaryIds = [];
            
            if ($formula->sampleRequest) {
                if ($formula->sampleRequest->primary_pkg_id) {
                    $ids = explode(',', $formula->sampleRequest->primary_pkg_id);
                    $selectedPrimaryIds = array_map('intval', array_map('trim', $ids));
                }
                
                if ($formula->sampleRequest->secondary_pkg_id) {
                    $ids = explode(',', $formula->sampleRequest->secondary_pkg_id);
                    $selectedSecondaryIds = array_map('intval', array_map('trim', $ids));
                }
            }

            $allPrimaryPackagings = \App\Models\PackagingType::whereIn('type', ['Primary Master'])->where('is_active', true)->get();
            foreach ($allPrimaryPackagings as $pkg) {
                $primaryPackagings[] = [
                    'id' => $pkg->id,
                    'name' => $pkg->package_name,
                    'checked' => in_array($pkg->id, $selectedPrimaryIds)
                ];
            }
            
            usort($primaryPackagings, function($a, $b) {
                if ($a['checked'] === $b['checked']) {
                    return 0;
                }
                return $a['checked'] ? -1 : 1;
            });

            $allSecondaryPackagings = \App\Models\PackagingType::whereIn('type', ['Secondary Master', 'Packaging Features'])->where('is_active', true)->get();
            foreach ($allSecondaryPackagings as $pkg) {
                $secondaryPackagings[] = [
                    'id' => $pkg->id,
                    'name' => $pkg->package_name,
                    'checked' => in_array($pkg->id, $selectedSecondaryIds)
                ];
            }
            
            usort($secondaryPackagings, function($a, $b) {
                if ($a['checked'] === $b['checked']) {
                    return 0;
                }
                return $a['checked'] ? -1 : 1;
            });

            return response()->json([
                'product_name' => $formula->product_name ?? '',
                'product_form' => $specification ? ($specification->form_types ?? '') : '',
                'product_color' => $specification ? ($specification->color ?? '') : '',
                'primary_packagings' => $primaryPackagings,
                'secondary_packagings' => $secondaryPackagings,
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('delete bpom')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk menghapus BPOM.'
            ], 403);
        }

        try {
            $query = Bpom::select('t_bpom.*')
                ->leftJoin('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
                ->leftJoin('m_customer', 'm_customer.id', '=', 'm_brand.customer_id');
            
            $query = $this->applyCompanyFilter($query);
            
            $bpom = $query->findOrFail($id);
            
            DB::beginTransaction();
            
            $bpom->delete();
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'BPOM berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /** GET /portal/marketing/bpom-product-nettos?search=xxx&formula_id=yyy */
    public function searchBpomProducts(Request $request)
    {
        $search    = $request->get('search', '');
        $formulaId = $request->get('formula_id');

        $products = \App\Models\BpomProduct::with(['nettos.uom', 'bpom.brand'])
            ->whereHas('nettos')
            ->when($formulaId, fn($q) => $q->where('formula_id', $formulaId))
            ->when(!$formulaId && $search, function($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhereHas('bpom.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$search}%"));
            })
            ->limit(30)
            ->get()
            ->map(function($p) {
                return [
                    'id'           => $p->id,
                    'label'        => ($p->bpom->brand->brand_name ?? '') . ' ' . $p->product_name,
                    'product_name' => $p->product_name,
                    'nettos'       => $p->nettos->map(fn($n) => [
                        'netto_value' => rtrim(rtrim(number_format($n->netto_value, 2, '.', ''), '0'), '.'),
                        'uom_id'      => $n->uom_id,
                        'uom_name'    => $n->uom->name ?? '',
                        'uom_symbol'  => $n->uom->symbol ?? '',
                    ]),
                ];
            });

        return response()->json(['success' => true, 'data' => $products]);
    }

    private function applyCompanyFilter($query)
    {
        $user = Auth::user();
        $activeCompanyId = session('active_company_id');

        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        if ($isExcludedRole) {
            return $query;
        }

        if ($activeCompanyId === 'all') {
            $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
            if (!empty($userCompanies)) {
                $query->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                    ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                    ->whereIn('m_employee.company_id', $userCompanies);
            }
        } elseif ($activeCompanyId) {
            $query->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId);
        }

        return $query;
    }
}
