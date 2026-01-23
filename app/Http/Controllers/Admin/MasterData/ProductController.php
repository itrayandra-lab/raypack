<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Brand;
use App\Models\ProductCategory;
use App\Models\Formula;
use App\Models\Uom;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::with(['brand.customer', 'category', 'formulation', 'variants.uom'])
                ->select('m_products.*');
            
            return DataTables::of($products)
                ->addIndexColumn()
                ->addColumn('product_name', function($row) {
                    return '<a href="javascript:void(0)" class="view-product text-primary" 
                            data-id="'.$row->id.'" title="Lihat Detail">
                            <strong>' . $row->name . '</strong>
                        </a>';
                })
                ->addColumn('brand_info', function($row) {
                    return '
                        <div>
                            <strong>' . $row->brand->brand_name . '</strong><br>
                            <small class="text-muted">' . ($row->brand->customer->nama_customer ?? '-') . '</small>
                        </div>
                    ';
                })
                ->addColumn('category_name', function($row) {
                    return $row->category->category_name ?? '-';
                })
                ->addColumn('formulation_info', function($row) {
                    return '
                        <div>
                            <strong>' . $row->formulation->formula_no . '</strong><br>
                            <small class="text-muted">' . $row->formulation->product_name . '</small>
                        </div>
                    ';
                })
                ->addColumn('variants_display', function($row) {
                    if ($row->variants->count() > 0) {
                        $variants = $row->variants->take(3)->map(function($variant) {
                            return '<span class="badge badge-info">' . $variant->display_name . '</span>';
                        })->implode(' ');
                        
                        if ($row->variants->count() > 3) {
                            $variants .= ' <span class="badge badge-secondary">+' . ($row->variants->count() - 3) . '</span>';
                        }
                        
                        return $variants;
                    }
                    return '<span class="text-muted">Belum ada varian</span>';
                })
                ->addColumn('status_badge', function($row) {
                    return '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    $actions .= '
                        <button class="btn btn-warning btn-xs edit-product" 
                            data-id="'.$row->id.'" title="Edit">
                            <i class="fa fa-edit"></i>
                        </button>';
                    
                    $actions .= '
                        <form action="'.route('products.destroy', $row->id).'" method="POST" style="display: inline;">
                            '.csrf_field().'
                            '.method_field('DELETE').'
                            <button type="submit" class="btn btn-danger btn-xs delete-product" title="Hapus">
                                <i class="fa fa-trash"></i>
                            </button>
                        </form>';
                    
                    $actions .= '</div>';
                    
                    return $actions;
                })
                ->rawColumns(['product_name', 'brand_info', 'formulation_info', 'variants_display', 'status_badge', 'action'])
                ->make(true);
        }

        $page = 'Master Produk';
        return view('pages.admin.master_data.products.index', compact('page'));
    }

    public function create()
    {
        $page = 'Tambah Produk';
        $brands = Brand::with('customer')->get();
        $categories = ProductCategory::all();
        $formulations = Formula::whereIn('status', ['completed', 'approved'])->get();
        $uoms = Uom::all();
        
        return view('pages.admin.master_data.products.create', compact('page', 'brands', 'categories', 'formulations', 'uoms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand_id' => 'required|exists:m_brand,id',
            'category_id' => 'required|exists:m_product_category,id',
            'formulation_id' => 'required|exists:t_formula,id',
            'sku_code' => 'nullable|string|max:255|unique:m_products,sku_code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive,discontinued,menunggu',
            'variants' => 'required|array|min:1',
            'variants.*.netto' => 'required|numeric|min:0',
            'variants.*.uom_id' => 'required|exists:m_uom,id'
        ]);

        $product = Product::create($request->only([
            'brand_id', 'category_id', 'formulation_id', 'sku_code', 'name', 'description', 'status'
        ]));

        foreach ($request->variants as $variantData) {
            if (!empty($variantData['netto']) && !empty($variantData['uom_id'])) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'netto' => $variantData['netto'],
                    'uom_id' => $variantData['uom_id']
                ]);
            }
        }

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan');
    }

    public function show($id)
    {
        $product = Product::with(['brand.customer', 'category', 'formulation', 'variants.uom'])->findOrFail($id);
        
        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku_code' => $product->sku_code,
                'description' => $product->description,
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
                'name' => $product->category->category_name,
                'code' => $product->category->code_cat
            ],
            'formulation_info' => [
                'formula_no' => $product->formulation->formula_no,
                'product_name' => $product->formulation->product_name,
                'status' => $product->formulation->status
            ],
            'variants' => $product->variants->map(function($variant) {
                return [
                    'id' => $variant->id,
                    'netto' => $variant->formatted_netto,
                    'uom_name' => $variant->uom->name,
                    'uom_symbol' => $variant->uom->symbol,
                    'display_name' => $variant->display_name
                ];
            })
        ]);
    }

    public function edit($id)
    {
        $product = Product::with('variants')->findOrFail($id);
        $page = 'Edit Produk';
        $brands = Brand::with('customer')->get();
        $categories = ProductCategory::all();
        $formulations = Formula::whereIn('status', ['completed', 'approved'])->get();
        $uoms = Uom::all();
        
        return view('pages.admin.master_data.products.edit', compact('page', 'product', 'brands', 'categories', 'formulations', 'uoms'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        
        $request->validate([
            'brand_id' => 'required|exists:m_brand,id',
            'category_id' => 'required|exists:m_product_category,id',
            'formulation_id' => 'required|exists:t_formula,id',
            'sku_code' => 'nullable|string|max:255|unique:m_products,sku_code,' . $id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive,discontinued,menunggu',
            'variants' => 'required|array|min:1',
            'variants.*.netto' => 'required|numeric|min:0',
            'variants.*.uom_id' => 'required|exists:m_uom,id'
        ]);

        $product->update($request->only([
            'brand_id', 'category_id', 'formulation_id', 'sku_code', 'name', 'description', 'status'
        ]));

        $product->variants()->delete();
        
        foreach ($request->variants as $variantData) {
            if (!empty($variantData['netto']) && !empty($variantData['uom_id'])) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'netto' => $variantData['netto'],
                    'uom_id' => $variantData['uom_id']
                ]);
            }
        }

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return response()->json(['message' => 'Produk berhasil dihapus']);
    }

    public function searchFormulations(Request $request)
    {
        $search = $request->get('q', '');
        
        if (strlen($search) < 2) {
            return response()->json(['results' => []]);
        }
        
        $formulations = Formula::with(['sampleRequest.customer'])
            ->where(function($query) use ($search) {
                $query->where('formula_no', 'like', "%{$search}%")
                      ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->whereIn('status', ['completed', 'approved'])
            ->limit(20)
            ->get();

        $results = [];
        foreach ($formulations as $formula) {
            $customerId = null;
            $customerName = '-';
            
            if ($formula->sampleRequest && $formula->sampleRequest->customer) {
                $customerId = $formula->sampleRequest->customer->id;
                $customerName = $formula->sampleRequest->customer->nama_customer;
            } elseif ($formula->customer) {
                $customerId = $formula->customer->id;
                $customerName = $formula->customer->nama_customer;
            }
            
            $results[] = [
                'id' => $formula->id,
                'text' => $formula->formula_no . ' - ' . ($formula->product_name ?? 'No Name'),
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name ?? '',
                'customer_name' => $customerName,
                'customer_id' => $customerId
            ];
        }
        
        return response()->json(['results' => $results]);
    }

    public function searchBrandsByCustomer(Request $request)
    {
        $customerId = $request->get('customer_id');
        $search = $request->get('q', '');
        
        if (!$customerId) {
            return response()->json(['results' => []]);
        }
        
        $query = Brand::where('customer_id', $customerId);
        
        if ($search) {
            $query->where('brand_name', 'like', "%{$search}%");
        }
        
        $brands = $query->limit(20)->get();

        $results = [];
        foreach ($brands as $brand) {
            $results[] = [
                'id' => $brand->id,
                'text' => $brand->brand_name,
                'brand_name' => $brand->brand_name,
                'brand_code' => $brand->brand_code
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

        $category = ProductCategory::create($request->only(['category_name', 'code_cat']));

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

    public function updateCategory(Request $request, $id)
    {
        $category = ProductCategory::findOrFail($id);
        
        $request->validate([
            'category_name' => 'required|string|max:255',
            'code_cat' => 'required|string|max:255|unique:m_product_category,code_cat,' . $id
        ]);

        $category->update($request->only(['category_name', 'code_cat']));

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

        $brand = Brand::create($request->all());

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

    // Update Brand
    public function updateBrand(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);
        
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_name' => 'required|string|max:255',
            'brand_code' => 'required|string|max:255|unique:m_brand,brand_code,' . $id,
            'haki_number' => 'nullable|string|max:255'
        ]);

        $brand->update($request->all());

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
            // If ID is provided, return specific UoM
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
}