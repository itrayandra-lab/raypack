<?php

namespace App\Http\Controllers\Admin;

use App\Models\CategoryProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class CategoryProductController extends Controller
{
    /** List Categories */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = CategoryProduct::select(['id', 'name']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $editBtn = auth()->user()->hasPermissionTo('edit catproduct')
                        ? '<button class="btn btn-xs btn-primary edit-category"
                                data-id="'.$row->id.'"
                                data-name="'.$row->name.'">
                                <i class="fa fa-edit"></i>
                           </button>'
                        : '';

                    $deleteBtn = auth()->user()->hasPermissionTo('delete catproduct')
                        ? '<form action="'.route('catproduct.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-category">
                                    <i class="fa fa-trash"></i>
                                </button>
                           </form>'
                        : '';

                    return '<div class="action-buttons">'.$editBtn.' '.$deleteBtn.'</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.category_product.index', ['page' => 'Kategori Produk']);
    }

    /** Autocomplete for name (duplicate check) */
    public function autocomplete(Request $request)
    {
        $term = strtoupper(trim(preg_replace('/\s+/', ' ', $request->input('term'))));
        $categories = CategoryProduct::where('name', 'LIKE', "%{$term}%")
            ->pluck('name')
            ->map(fn($name) => ['label' => $name, 'value' => $name])
            ->toArray();

        return response()->json($categories);
    }

    /** Store new Category */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:category_product,name',
        ]);

        CategoryProduct::create([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
        ]);

        return response()->json(['success' => true, 'message' => 'Category created successfully']);
    }

    /** Return single Category for edit modal */
    public function edit($id)
    {
        $category = CategoryProduct::findOrFail($id);
        return response()->json([
            'id'   => $category->id,
            'name' => $category->name,
        ]);
    }

    /** Update Category */
    public function update(Request $request, $id)
    {
        $category = CategoryProduct::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:category_product,name,'.$id,
        ]);

        $category->update([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
        ]);

        return response()->json(['success' => true, 'message' => 'Category updated successfully']);
    }

    /** Delete Category */
    public function destroy($id)
    {
        $category = CategoryProduct::findOrFail($id);
        $category->delete();

        return response()->json(['success' => true, 'message' => 'Category deleted successfully']);
    }

    /** Import from Excel */
    public function import(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls|max:2048']);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $rows = $spreadsheet->getActiveSheet()->toArray();

            unset($rows[0]); 

            foreach ($rows as $row) {
                if (empty($row[0])) {
                    continue; 
                }

                $name = strtoupper(trim(preg_replace('/\s+/', ' ', $row[0])));
                if (CategoryProduct::where('name', $name)->exists()) {
                    continue; 
                }

                CategoryProduct::create([
                    'name' => $name,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Category data imported successfully']);
        } catch (\Exception $e) {
            Log::error('Import error: '.$e->getMessage());
            return response()->json(['success' => false, 'message' => 'Import failed: '.$e->getMessage()], 500);
        }
    }
}