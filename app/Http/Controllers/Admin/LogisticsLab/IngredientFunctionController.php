<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\IngredientFunction;
use App\Services\IngredientFunctionImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class IngredientFunctionController extends Controller
{
    protected $importService;

    public function __construct(IngredientFunctionImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        if (!auth()->user()->can('view ingredient functions')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($request->ajax()) {
            $functions = IngredientFunction::all();
            
            return DataTables::of($functions)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit ingredient functions')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-function" 
                                data-id="'.$row->id.'" 
                                data-function_name="'.$row->function_name.'" 
                                data-function_code="'.$row->function_code.'" 
                                data-description="'.($row->description ?? '').'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete ingredient functions')) {
                        $actions .= '
                            <form action="'.route('ingredient-functions.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-function">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit ingredient functions') && !auth()->user()->can('delete ingredient functions')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Fungsi Bahan';
        return view('pages.admin.logistics_lab.ingredient_function.index', compact('page'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create ingredient functions')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk membuat fungsi bahan.'], 403);
        }

        $request->validate([
            'function_name' => 'required|string|max:255',
            'function_code' => 'required|string|max:255|unique:m_ingredient_function,function_code',
            'description' => 'nullable|string'
        ]);

        IngredientFunction::create($request->all());

        return response()->json(['message' => 'Fungsi bahan berhasil ditambahkan']);
    }

    public function update(Request $request, IngredientFunction $ingredientFunction)
    {
        if (!auth()->user()->can('edit ingredient functions')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk mengedit fungsi bahan.'], 403);
        }

        $request->validate([
            'function_name' => 'required|string|max:255',
            'function_code' => 'required|string|max:255|unique:m_ingredient_function,function_code,' . $ingredientFunction->id,
            'description' => 'nullable|string'
        ]);

        $ingredientFunction->update($request->all());

        return response()->json(['message' => 'Fungsi bahan berhasil diperbarui']);
    }

    public function destroy($id)
    {

        $ingredientFunction = IngredientFunction::findOrFail($id);
        if (!auth()->user()->can('delete ingredient functions')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus fungsi bahan.'], 403);
        }

        if ($ingredientFunction->ingredientMasters()->count() > 0) {
            return response()->json(['message' => 'Tidak dapat menghapus fungsi yang masih digunakan oleh bahan baku'], 422);
        }

        $ingredientFunction->delete();

        return response()->json(['message' => 'Fungsi bahan berhasil dihapus']);
    }

    public function downloadTemplate()
    {
        return $this->importService->downloadTemplate();
    }

    public function import(Request $request)
    {
        if (!auth()->user()->can('create ingredient functions')) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengimpor fungsi bahan.'], 403);
        }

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