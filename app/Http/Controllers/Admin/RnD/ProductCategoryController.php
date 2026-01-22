<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Services\ProductCategoryImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ProductCategoryController extends Controller
{
    protected $importService;

    public function __construct(ProductCategoryImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view product categories'), 403);
        
        if ($request->ajax()) {
            $categories = ProductCategory::with('parent')->get();
            
            return DataTables::of($categories)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit product categories')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-category" 
                                data-id="'.$row->id.'" 
                                data-category_name="'.$row->category_name.'" 
                                data-parent_id="'.($row->parent_id ?? '').'" 
                                data-code_cat="'.$row->code_cat.'" 
                                data-bpom_category="'.($row->bpom_category ?? '').'" 
                                data-description="'.($row->description ?? '').'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete product categories')) {
                        $actions .= '
                            <form action="'.route('product-categories.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-category">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit product categories') && !auth()->user()->can('delete product categories')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->editColumn('parent_id', function($row) {
                    return $row->parent ? $row->parent->category_name : 'Kategori Utama';
                })
                ->editColumn('category_name', function($row) {
                    $indent = $row->parent ? '&nbsp;&nbsp;&nbsp;&nbsp;└─ ' : '';
                    return $indent . $row->category_name;
                })
                ->rawColumns(['action', 'category_name'])
                ->make(true);
        }

        $page = 'Kategori Produk';
        $mainCategories = ProductCategory::getMainCategories();
        return view('pages.admin.rnd.product_category.index', compact('page', 'mainCategories'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create product categories'), 403);
        
        $request->validate([
            'category_name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:m_product_category,id',
            'code_cat' => 'required|string|max:255|unique:m_product_category,code_cat',
            'bpom_category' => 'nullable|string|max:255',
            'description' => 'nullable|string'
        ]);

        ProductCategory::create($request->all());

        return response()->json(['message' => 'Kategori produk berhasil ditambahkan']);
    }

    public function update(Request $request, ProductCategory $productCategory)
    {
        abort_unless(auth()->user()->can('edit product categories'), 403);
        
        $request->validate([
            'category_name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:m_product_category,id',
            'code_cat' => 'required|string|max:255|unique:m_product_category,code_cat,' . $productCategory->id,
            'bpom_category' => 'nullable|string|max:255',
            'description' => 'nullable|string'
        ]);

        if ($request->parent_id == $productCategory->id) {
            return response()->json(['message' => 'Kategori tidak boleh menjadi parent dari dirinya sendiri'], 422);
        }

        $productCategory->update($request->all());

        return response()->json(['message' => 'Kategori produk berhasil diperbarui']);
    }

    public function destroy(ProductCategory $productCategory)
    {
        abort_unless(auth()->user()->can('delete product categories'), 403);
        
        if ($productCategory->children()->count() > 0) {
            return response()->json(['message' => 'Tidak dapat menghapus kategori yang memiliki sub-kategori'], 422);
        }

        $productCategory->delete();

        return response()->json(['message' => 'Kategori produk berhasil dihapus']);
    }

    public function getSubCategories(Request $request)
    {
        $parentId = $request->parent_id;
        $subCategories = ProductCategory::getSubCategories($parentId);
        
        return response()->json($subCategories);
    }

    public function downloadTemplate()
    {
        return $this->importService->downloadTemplate();
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:5120'
        ]);

        $validation = $this->importService->validateFile($request->file('import_file'));
        
        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'message' => $validation['message']
            ], 422);
        }

        $result = $this->importService->processImport($request->file('import_file'));

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => $result['data']
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $result['message']
            ], 422);
        }
    }

    public function getImportInstructions()
    {
        return response()->json([
            'instructions' => $this->importService->getImportInstructions()
        ]);
    }
}
