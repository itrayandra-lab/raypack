<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Formula;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use App\Models\SampleDelivery;
use App\Models\PurchaseOrder;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $user = auth()->user();
            
            $products = Product::with(['brand.customer', 'category', 'formulation.sampleRequest', 'formulation.bpomProducts', 'variants.uom'])
                ->select('m_products.*')
                ->orderBy('created_at', 'desc');

            if ($request->filter === 'trashed') {
                $products->onlyTrashed();
            } elseif ($request->filter !== 'all') {
                // default: only active (non-deleted)
            }
            
            $this->applyCompanyFilter($products, $user);

            return DataTables::of($products)
                ->addIndexColumn()
                ->addColumn('product_info', function ($row) {
                $displayName = $row->name ?: '-';

                $bpomName = null;
                if ($row->formulation) {
                    $bpomProduct = $row->formulation->bpomProducts->first();
                    if ($bpomProduct && $bpomProduct->product_name) {
                        $bpomName = $bpomProduct->product_name;
                    }
                }

                $badge = '';

                $sku = $row->sku_code ? '<span class="badge badge-secondary">' . $row->sku_code . '</span> ' : '';
                return '<a href="javascript:void(0)" class="view-product text-primary" 
                                data-id="' . $row->id . '" title="Lihat Detail">
                                <strong>' . $displayName . '</strong>' . $badge . '
                            </a><br>
                            ' . $sku . '<small class="text-muted"><i class="fa fa-tag"></i> ' . ($row->category->category_name ?? '-') . '</small>';
            })
                ->addColumn('brand_info', function ($row) {
                if (!$row->brand)
                    return '-';
                return '
                        <div>
                            <strong>' . $row->brand->brand_name . '</strong><br>
                            <small class="text-muted">' . ($row->brand->customer->nama_customer ?? '-') . '</small>
                        </div>
                    ';
            })
                ->addColumn('formulation_info', function ($row) {
                if (!$row->formulation)
                    return '-';
                return '
                        <div>
                            <strong>' . $row->formulation->formula_no . '</strong><br>
                            <small class="text-muted">' . $row->formulation->product_name . '</small>
                        </div>
                    ';
            })
                ->addColumn('bpom_info', function ($row) {
                $no_bpom = $row->no_bpom ?: '-';
                $pendaftar = $row->pendaftar_bpom ?: '-';
                $bpomName = null;
                if ($row->formulation) {
                    $bpomProduct = $row->formulation->bpomProducts->first();
                    if ($bpomProduct && $bpomProduct->product_name) {
                        $bpomName = $bpomProduct->product_name;
                    }
                }
                $bpomNameHtml = $bpomName ? '<br><small class="text-muted"><i>Nama BPOM: ' . $bpomName . '</i></small>' : '';
                return '
                        <div>
                            <strong>' . $no_bpom . '</strong>
                            ' . $bpomNameHtml . '<br>
                            <small class="text-muted">' . $pendaftar . '</small>
                        </div>
                    ';
            })
                ->addColumn('variants_display', function ($row) {
                if ($row->variants->count() > 0) {
                    $variants = $row->variants->take(3)->map(function ($variant) {
                                return '<span class="badge badge-info">' . $variant->display_name . '</span>';
                            }
                            )->implode(' ');

                            if ($row->variants->count() > 3) {
                                $variants .= ' <span class="badge badge-secondary">+' . ($row->variants->count() - 3) . '</span>';
                            }

                            return $variants;
                        }
                        return '<span class="text-muted">Belum ada varian</span>';
                    })
                ->addColumn('status_badge', function ($row) {
                return '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
            })
                ->addColumn('action', function ($row) {
                $actions = '<div style="display:inline-flex;gap:3px;">';

                if ($row->trashed()) {
                    $actions .= '
                            <button class="btn btn-success btn-xs restore-product" 
                                data-id="' . $row->id . '" title="Restore">
                                <i class="fa fa-undo"></i> Restore
                            </button>';
                } else {
                    $actions .= '
                            <a href="' . route('products.monitoring', $row->id) . '" class="btn btn-info btn-xs" title="Monitoring">
                                <i class="fa fa-line-chart"></i>
                            </a>';

                    $actions .= '
                            <button class="btn btn-warning btn-xs edit-product" 
                                data-id="' . $row->id . '" title="Edit">
                                <i class="fa fa-edit"></i>
                            </button>';

                    $actions .= '
                            <form action="' . route('products.destroy', $row->id) . '" method="POST" style="display: inline;">
                                ' . csrf_field() . '
                                ' . method_field('DELETE') . '
                                <button type="submit" class="btn btn-danger btn-xs delete-product" title="Hapus">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                }

                $actions .= '</div>';

                return $actions;
            })
                ->rawColumns(['product_info', 'brand_info', 'formulation_info', 'bpom_info', 'variants_display', 'status_badge', 'action'])
                ->make(true);
        }

        $page = 'Master Produk';
        return view('pages.admin.master_data.products.index', compact('page'));
    }

    public function create()
    {
        $page = 'Tambah Produk';

        $user = auth()->user();
        $companyId = $user->employee->company_id ?? null;
        
        $isSuperAdmin = $user->hasRole('Super Admin');
        if($isSuperAdmin) {
            $brands = Brand::with('customer')
                    ->orderBy('brand_name')
                    ->get();
        } else {
            // $brands = Brand::with('customer')
            //     ->when(!$isSuperAdmin && $companyId, function ($query) use ($companyId) {
            //         return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
            //             $q->where('company_id', $companyId);
            //         });
            //     })
            //     ->orderBy('brand_name')
            //     ->get();
            $brands = Brand::with('customer')->orderBy('brand_name')
                ->get();
        }

        $categories = ProductCategory::all();

        $receivedFormulaIds = DB::table('t_sample_delivery_item')
            ->where('status_item', 'received')
            ->pluck('formula_id')
            ->unique()
            ->toArray();
        if ($isSuperAdmin) {
            $formulations = Formula::whereIn('id', $receivedFormulaIds)
                ->orderBy('formula_no')
                ->get();
        } else {
            $formulations = Formula::whereIn('id', $receivedFormulaIds)
                ->when(!$isSuperAdmin && $companyId, function ($query) use ($companyId) {
                    return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
                        $q->where('company_id', $companyId);
                    });
                })
                ->orderBy('formula_no')
                ->get();
        }
        
            
        $uoms = Uom::all();

        $statuses = \Illuminate\Support\Facades\DB::table('m_attribute')
            ->join('m_attribute_group', 'm_attribute.group_id', '=', 'm_attribute_group.id')
            ->where('m_attribute_group.name', 'STS_PPRODUCT')
            ->where('m_attribute.is_active', true)
            ->select('m_attribute.name', 'm_attribute.code')
            ->get();

        $companies = Company::all();

        return view('pages.admin.master_data.products.create', compact('page', 'brands', 'categories', 'formulations', 'uoms', 'statuses', 'companies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand_id' => 'required|exists:m_brand,id',
            'category_id' => 'required|exists:m_product_category,id',
            'formulation_id' => [
                Rule::requiredIf(fn() => in_array($request->status, ['Draft', 'Proses BPOM'])),
                'nullable',
                'exists:t_formula,id'
            ],
            'sku_code' => 'nullable|string|max:255|unique:m_products,sku_code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'pendaftar_bpom' => [
                Rule::requiredIf(fn() => in_array($request->status, ['Draft', 'Proses BPOM'])),
                'nullable',
                'string',
                'max:255'
            ],
            'no_bpom' => [
                Rule::requiredIf($request->status === 'Selesai BPOM'),
                'nullable',
                'string',
                'max:255'
            ],
            'status' => 'required|string|max:255',
            'variants' => 'required|array|min:1',
            'variants.*.netto' => 'required|numeric|min:0',
            'variants.*.uom_id' => 'required|exists:m_uom,id'
        ]);

        if ($request->filled('no_bpom')) {
            $exists = Product::where('name', ucwords(strtolower($request->name)))
                ->where('no_bpom', $request->no_bpom)
                ->exists();

            if ($exists) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Validasi gagal',
                        'errors' => ['no_bpom' => ['Produk dengan nama dan nomor BPOM ini sudah ada.']]
                    ], 422);
                }
                return back()->withInput()->withErrors([
                    'no_bpom' => 'Produk dengan nama dan nomor BPOM ini sudah ada.',
                ]);
            }
        }

        $data = $request->only([
            'brand_id', 'category_id', 'formulation_id', 'sku_code', 'name', 'description', 'pendaftar_bpom', 'no_bpom', 'status'
        ]);

        $data['name'] = $request->name ? ucwords(strtolower($request->name)) : null;
        if (!empty($request->pendaftar_bpom)) {
            $data['pendaftar_bpom'] = strtoupper($request->pendaftar_bpom);
        }

        $product = Product::create($data);

        foreach ($request->variants as $variantData) {
            if (!empty($variantData['netto']) && !empty($variantData['uom_id'])) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'netto' => $variantData['netto'],
                    'uom_id' => $variantData['uom_id']
                ]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil ditambahkan',
                'redirect' => route('products.index'),
            ]);
        }

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan');
    }

    public function show($id)
    {
        $product = Product::with(['brand.customer', 'category', 'formulation.bpomProducts', 'variants.uom'])->findOrFail($id);

        $productName = '-';
        $bpomName = null;

        if ($product->formulation) {
            $bpomProduct = $product->formulation->bpomProducts->first();
            if ($bpomProduct && $bpomProduct->product_name) {
                $productName = $bpomProduct->product_name;
                $bpomName = $bpomProduct->product_name;
            } elseif ($product->formulation->product_name) {
                $productName = $product->formulation->product_name;
            }
        }

        if ($productName === '-' && $product->name) {
            $productName = $product->name;
        }

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $productName,
                'sku_code' => $product->sku_code,
                'description' => $product->description,
                'pendaftar_bpom' => $product->pendaftar_bpom,
                'no_bpom' => $product->no_bpom,
                'no_halal' => $product->no_halal,
                'no_kemenkes' => $product->no_kemenkes,
                'status' => $product->status,
                'status_label' => $product->status_label,
                'status_color' => $product->status_color,
                'created_at' => $product->created_at->format('d/m/Y H:i'),
                'updated_at' => $product->updated_at->format('d/m/Y H:i')
            ],
            'brand_info' => [
                'name' => $product->brand->brand_name,
                'code' => $product->brand->brand_code,
                'customer' => $product->brand->customer->nama_customer ?? '-'
            ],
            'category_info' => [
                'name' => $product->category->category_name ?? '-',
                'code' => $product->category->code_cat ?? '-'
            ],
            'formulation_info' => [
                'formula_no' => $product->formulation->formula_no ?? '-',
                'product_name' => $product->formulation->product_name ?? '-',
                'status' => $product->formulation->status ?? '-'
            ],
            'variants' => $product->variants->map(function ($variant) {
            return [
                    'id' => $variant->id,
                    'netto' => $variant->formatted_netto,
                    'uom_name' => $variant->uom->name ?? '-',
                    'uom_symbol' => $variant->uom->symbol ?? '-',
                    'display_name' => $variant->display_name
                ];
        }),
            'bpom_name' => $bpomName,
        ]);
    }

    public function edit($id)
    {
        $product = Product::with(['variants', 'formulation.bpomProducts'])->findOrFail($id);
        $page = 'Edit Produk';

        $bpomName = null;
        if ($product->formulation) {
            $bpomProduct = $product->formulation->bpomProducts->first();
            if ($bpomProduct && $bpomProduct->product_name) {
                $bpomName = $bpomProduct->product_name;
            }
        }

        $user = auth()->user();
        $companyId = $user->employee->company_id ?? null;

        $brands = Brand::with('customer')
            ->when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })
            ->get();
        $categories = ProductCategory::all();

        $receivedFormulaIds = DB::table('t_sample_delivery_item')
            ->where('status_item', 'received')
            ->pluck('formula_id')
            ->unique()
            ->toArray();

        $formulations = Formula::whereIn('id', $receivedFormulaIds)
            ->when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })
            ->get();
        $uoms = Uom::all();

        // Get statuses from attribute group STS_PPRODUCT
        $statuses = \Illuminate\Support\Facades\DB::table('m_attribute')
            ->join('m_attribute_group', 'm_attribute.group_id', '=', 'm_attribute_group.id')
            ->where('m_attribute_group.name', 'STS_PPRODUCT')
            ->where('m_attribute.is_active', true)
            ->select('m_attribute.name', 'm_attribute.code')
            ->get();

        $companies = Company::all();

        return view('pages.admin.master_data.products.edit', compact('page', 'product', 'brands', 'categories', 'formulations', 'uoms', 'statuses', 'companies', 'bpomName'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'brand_id' => 'required|exists:m_brand,id',
            'category_id' => 'required|exists:m_product_category,id',
            'formulation_id' => [
                Rule::requiredIf(fn() => in_array($request->status, ['Draft', 'Proses BPOM'])),
                'nullable',
                'exists:t_formula,id'
            ],
            'sku_code' => 'nullable|string|max:255|unique:m_products,sku_code,' . $id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'pendaftar_bpom' => [
                Rule::requiredIf(fn() => in_array($request->status, ['Draft', 'Proses BPOM'])),
                'nullable',
                'string',
                'max:255'
            ],
            'no_bpom' => [
                Rule::requiredIf($request->status === 'Selesai BPOM'),
                'nullable',
                'string',
                'max:255'
            ],
            'status' => 'required|string|max:255',
            'variants' => 'required|array|min:1',
            'variants.*.netto' => 'required|numeric|min:0',
            'variants.*.uom_id' => 'required|exists:m_uom,id'
        ]);

        $data = $request->only([
            'brand_id', 'category_id', 'formulation_id', 'sku_code', 'name', 'description', 'pendaftar_bpom', 'no_bpom', 'status'
        ]);

        $data['name'] = $request->name ? ucwords(strtolower($request->name)) : null;
        if (!empty($request->pendaftar_bpom)) {
            $data['pendaftar_bpom'] = strtoupper($request->pendaftar_bpom);
        }

        $product->update($data);

        DB::transaction(function () use ($product, $request) {
            $product->variants()->forceDelete();

            foreach ($request->variants as $variantData) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'netto' => $variantData['netto'],
                    'uom_id' => $variantData['uom_id']
                ]);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return response()->json(['message' => 'Produk berhasil dihapus']);
    }

    public function restore($id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        $product->variants()->onlyTrashed()->restore();

        return response()->json(['message' => 'Produk berhasil dipulihkan']);
    }

    public function searchFormulations(Request $request)
    {
        $search = $request->get('q', '');

        $receivedFormulaIds = DB::table('t_sample_delivery_item')
            ->where('status_item', 'received')
            ->pluck('formula_id')
            ->unique()
            ->toArray();

        $user = auth()->user();
        $companyId = $user->employee->company_id ?? null;
        
        $isSuperAdmin = $user->hasRole('Super Admin');

        $formulations = Formula::query()->with(['customer', 'sampleRequest.customer'])
            ->where(function ($query) use ($search) {
                $query->where('formula_no', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%");
            })
            // ->whereIn('id', $receivedFormulaIds)
            // ->when(!$isSuperAdmin && $companyId, function ($query) use ($companyId) {
            //     return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
            //         $q->where('company_id', $companyId);
            //     });
            // })
            ->limit(20)
            ->get();

        $results = [];
        foreach ($formulations as $formula) {
            $customerId = null;
            $customerName = '-';

            // Prioritas: customer langsung di formula
            if ($formula->customer) {
                $customerId = $formula->customer->id;
                $customerName = $formula->customer->nama_customer;
            }
            elseif ($formula->sampleRequest && $formula->sampleRequest->customer) {
                $customerId = $formula->sampleRequest->customer->id;
                $customerName = $formula->sampleRequest->customer->nama_customer;
            }

            $results[] = [
                'id'           => $formula->id,
                'text'         => $formula->formula_no . ' - ' . ($formula->product_name ?? 'No Name'),
                'formula_no'   => $formula->formula_no,
                'product_name' => $formula->product_name ?? '',
                'customer_name'=> $customerName,
                'customer_id'  => $customerId
            ];
        }
        return response()->json(['results' => $results]);
    }

    public function searchBrandsByCustomer(Request $request)
    {
        $customerId = $request->get('customer_id');
        $search = $request->get('q', '');

        $user = auth()->user();

        $query = Brand::query()->with('customer');

        if ($customerId && $customerId !== 'null') {
            // Cek pemilik utama (customer_id) ATAU via pivot m_brand_customer
            $query->where(function ($q) use ($customerId) {
                $q->where('customer_id', $customerId)
                  ->orWhereHas('customers', function ($sub) use ($customerId) {
                      $sub->where('m_customer.id', $customerId);
                  });
            });
        }

        if ($search) {
            $query->where('brand_name', 'like', "%{$search}%");
        }

        $brands = $query->limit(30)->get();

        $results = [];
        foreach ($brands as $brand) {
            $results[] = [
                'id'          => $brand->id,
                'text'        => $brand->brand_name,
                'brand_name'  => $brand->brand_name,
                'brand_code'  => $brand->brand_code,
                'customer_id' => $brand->customer_id
            ];
        }

        return response()->json(['results' => $results]);
    }

    public function searchCategories(Request $request)
    {
        $search = $request->get('q', '');

        $query = ProductCategory::query();

        if ($search) {
            $query->where('category_name', 'like', "%{$search}%")
                ->orWhere('code_cat', 'like', "%{$search}%");
        }

        $categories = $query->limit(20)->get();

        $results = [];
        foreach ($categories as $category) {
            $results[] = [
                'id' => $category->id,
                'text' => $category->category_name,
                'category_name' => $category->category_name,
                'code_cat' => $category->code_cat
            ];
        }

        return response()->json(['results' => $results]);
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'category_name' => 'required|string|max:255',
            'code_cat' => 'required|string|max:255|unique:m_product_category,code_cat'
        ]);

        $category = ProductCategory::create([
            'category_name' => $request->category_name,
            'code_cat' => strtoupper($request->code_cat)
        ]);

        return response()->json([
            'success' => true,
            'category' => [
                'id' => $category->id,
                'text' => $category->category_name,
                'category_name' => $category->category_name,
                'code_cat' => $category->code_cat
            ]
        ]);
    }


    // Create new Brand
    public function storeBrand(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_name' => 'required|string|max:255',
            'brand_code' => 'required|string|max:255|unique:m_brand,brand_code',
            'haki_number' => 'nullable|string|max:255'
        ]);

        $brand = Brand::create([
            'customer_id' => $request->customer_id,
            'brand_name' => ucwords(strtolower($request->brand_name)),
            'brand_code' => strtoupper($request->brand_code),
            'haki_number' => $request->haki_number
        ]);

        return response()->json([
            'success' => true,
            'brand' => [
                'id' => $brand->id,
                'text' => $brand->brand_name,
                'brand_name' => $brand->brand_name,
                'brand_code' => $brand->brand_code
            ]
        ]);
    }



    // Search UoM for Select2
    public function searchUoms(Request $request)
    {
        $search = $request->get('q', '');
        $id = $request->get('id');

        $query = UoM::query();

        if ($id) {
            $uom = UoM::find($id);
            if ($uom) {
                return response()->json([
                    'results' => [[
                            'id' => $uom->id,
                            'text' => $uom->name . ' (' . $uom->symbol . ')',
                            'name' => $uom->name,
                            'symbol' => $uom->symbol
                        ]]
                ]);
            }
            return response()->json(['results' => []]);
        }

        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('symbol', 'like', "%{$search}%");
        }

        $uoms = $query->limit(20)->get();

        $results = [];
        foreach ($uoms as $uom) {
            $results[] = [
                'id' => $uom->id,
                'text' => $uom->name . ' (' . $uom->symbol . ')',
                'name' => $uom->name,
                'symbol' => $uom->symbol
            ];
        }

        return response()->json(['results' => $results]);
    }

    // Create new UoM
    public function storeUom(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'symbol' => 'required|string|max:10',
            'description' => 'nullable|string'
        ]);

        $uom = UoM::create($request->all());

        return response()->json([
            'success' => true,
            'uom' => [
                'id' => $uom->id,
                'text' => $uom->name . ' (' . $uom->symbol . ')',
                'name' => $uom->name,
                'symbol' => $uom->symbol
            ]
        ]);
    }

    private function applyCompanyFilter($query, $user = null)
    {
        if (!$user) {
            $user = auth()->user();
        }
        
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        $isMarketing = $user->hasRole('MARKETING');
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->get();
                $companyCodes = $userCompanies->pluck('code')->filter()->toArray();
                
                if (!empty($companyCodes)) {
                    $query->where(function($q) use ($companyCodes, $isMarketing) {
                        $q->where(function($subQ) use ($companyCodes) {
                            $subQ->whereHas('formulation.sampleRequest', function($srQuery) use ($companyCodes) {
                                $srQuery->where(function($codeQuery) use ($companyCodes) {
                                    foreach ($companyCodes as $code) {
                                        $codeQuery->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                                    }
                                });
                            })->orWhereHas('brand.customer.salesPic.employee', function($empQuery) use ($companyCodes) {
                                $empQuery->whereIn('company_id', function($companyQuery) use ($companyCodes) {
                                    $companyQuery->select('id')
                                        ->from('m_company')
                                        ->whereIn('code', $companyCodes);
                                });
                            });
                        });
                        
                        if (!$isMarketing) {
                            $q->orWhereHas('formulation.sampleRequest', function($srQuery) {
                                $srQuery->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
                            });
                        }
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = \App\Models\Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company, $isMarketing) {
                    $q->where(function($subQ) use ($company) {
                        $subQ->whereHas('formulation.sampleRequest', function($srQuery) use ($company) {
                            $srQuery->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
                        })->orWhereHas('brand.customer.salesPic.employee', function($empQuery) use ($company) {
                            $empQuery->where('company_id', $company->id);
                        });
                    });
                    
                    if (!$isMarketing) {
                        $q->orWhereHas('formulation.sampleRequest', function($srQuery) {
                            $srQuery->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
                        });
                    }
                });
            }
        }
        
        return $query;
    }

    public function monitoring($id)
    {
        $product = Product::with([
            'brand.customer',
            'category',
            'formulation.sampleRequest.brand',
            'formulation.specification',
            'formulation.procedures',
            'formulation.productApproval.signoffs',
            'formulation.productApproval.attachments',
            'formulation.bpomProducts.bpom.brand',
            'formulation.bpomProducts.nettos.uom',
            'formulation.bpomProducts.packagingTypes',
            'formulation.deliveryItems.delivery',
            'formulation.purchaseOrderItems.purchaseOrder',
            'formulation.details.ingredientMaster',
            'formulation.details.function',
            'formulation.details.supplier',
            'formulation.formulator',
            'formulation.operator',
            'formulation.creator',
            'variants.uom',
        ])->findOrFail($id);

        $page = 'Monitoring Produk - ' . $product->name;
        return view('pages.admin.master_data.products.monitoring', compact('product', 'page'));
    }

    public function monitoringDetail(Request $request, $id, $step)
    {
        $product = Product::with([
            'formulation.sampleRequest.brand',
            'formulation.sampleRequest.customer',
            'formulation.sampleRequest.category',
            'formulation.sampleRequest.nettoUom',
            'formulation.sampleRequest.appMech',
            'formulation.sampleRequest.creator',
            'formulation.sampleRequest.updater',
            'formulation.specification',
            'formulation.procedures',
            'formulation.productApproval.signoffs.signedBy',
            'formulation.productApproval.attachments',
            'formulation.productApproval.creator',
            'formulation.productApproval.updater',
            'formulation.bpomProducts.bpom.brand',
            'formulation.bpomProducts.bpom.creator',
            'formulation.bpomProducts.nettos.uom',
            'formulation.bpomProducts.packagingTypes',
            'formulation.deliveryItems.delivery.customer',
            'formulation.deliveryItems.delivery.sender',
            'formulation.deliveryItems.formula',
            'formulation.purchaseOrderItems.purchaseOrder.customer',
            'formulation.purchaseOrderItems.purchaseOrder.statusOrder',
            'formulation.purchaseOrderItems.purchaseOrder.creator',
            'formulation.purchaseOrderItems.purchaseOrder.invoices.paymentLogs',
            'formulation.details.ingredientMaster.inciMaps.ingredientFunction',
            'formulation.details.function',
            'formulation.details.supplier',
            'formulation.formulator',
            'formulation.operator',
            'formulation.creator',
            'formulation.updater',
        ])->findOrFail($id);

        $formula = $product->formulation;
        $html = '';

        switch ($step) {
            case 'sample-request':
                $data = $formula ? $formula->sampleRequest : null;
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;

            case 'formulation':
                $data = $formula;
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;

            case 'specification':
                $data = $formula ? $formula->specification : null;
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;

            case 'procedures':
                $data = $formula ? $formula->procedures : collect();
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;

            case 'product-approval':
                $data = $formula ? $formula->productApproval : null;
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;

            case 'bpom':
                $data = $formula ? $formula->bpomProducts : collect();
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;

            case 'delivery':
                $data = $formula ? $formula->deliveryItems : collect();
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;

            case 'purchase-order':
                $data = $formula ? $formula->purchaseOrderItems : collect();
                $html = view('pages.admin.master_data.products.partials.monitoring-detail', ['step' => $step, 'data' => $data])->render();
                break;
        }

        return response()->json(['html' => $html]);
    }

    public function getBpomByFormula(Request $request)
    {
        $formulaId = $request->get('formula_id');

        $bpomProduct = DB::table('t_bpom_product')
            ->join('t_bpom', 't_bpom_product.bpom_id', '=', 't_bpom.id')
            ->join('m_brand', 't_bpom.brand_id', '=', 'm_brand.id')
            ->where('t_bpom_product.formula_id', $formulaId)
            ->select('t_bpom_product.product_name', 'm_brand.brand_name')
            ->first();

        return response()->json($bpomProduct);
    }

    public function searchExisting(Request $request)
    {
        $name = trim($request->get('name', ''));
        $brandId = $request->get('brand_id');

        if (!$name) {
            return response()->json([]);
        }

        $query = Product::where(function ($q) use ($name) {
            $q->where('name', 'like', "%{$name}%")
              ->orWhereRaw('SOUNDEX(name) = SOUNDEX(?)', [$name]);
        });

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        $products = $query->limit(10)->get(['id', 'name', 'brand_id']);

        $results = $products->map(function ($p) {
            return [
                'id'         => $p->id,
                'name'       => $p->name,
                'brand_name' => $p->brand->brand_name ?? '-',
            ];
        });

        return response()->json($results);
    }

    public function quickStore(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'brand_id'        => 'required|exists:m_brand,id',
            'category_id'     => 'required|exists:m_product_category,id',
            'netto'           => 'required|numeric|min:0',
            'uom_id'          => 'required|exists:m_uom,id',
            'formulation_id'  => 'nullable|exists:t_formula,id',
        ]);

        $product = Product::create([
            'brand_id'       => $request->brand_id,
            'category_id'    => $request->category_id,
            'formulation_id' => $request->formulation_id,
            'name'           => ucwords(strtolower($request->name)),
            'status'         => 'active',
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'netto'      => $request->netto,
            'uom_id'     => $request->uom_id,
        ]);

        return response()->json([
            'success' => true,
            'product' => [
                'id'   => $product->id,
                'text' => $product->name,
            ]
        ]);
    }
}