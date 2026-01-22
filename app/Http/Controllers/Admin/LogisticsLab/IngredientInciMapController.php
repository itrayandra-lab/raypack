<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\IngredientInciMap;
use App\Models\IngredientMaster;
use App\Models\Supplier;
use App\Models\IngredientFunction;
use App\Services\IngredientInciMapImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class IngredientInciMapController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $maps = IngredientInciMap::with(['ingredientMaster', 'supplier', 'ingredientFunction'])->get();
            
            return DataTables::of($maps)
                ->addIndexColumn()
                ->addColumn('ingredient_name', function($row) {
                    return $row->ingredientMaster ? $row->ingredientMaster->name : '-';
                })
                ->addColumn('supplier_name', function($row) {
                    return $row->supplier ? $row->supplier->full_name : '-';
                })
                ->addColumn('function_name', function($row) {
                    return $row->ingredientFunction ? $row->ingredientFunction->function_name : '-';
                })
                ->addColumn('percentage_display', function($row) {
                    return '<span class="badge badge-info">' . $row->percentage_breakdown . '%</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    $actions .= '
                        <button type="button" class="btn btn-info btn-xs view-map" data-id="'.$row->id.'" title="Detail">
                            <i class="fa fa-eye"></i>
                        </button>';
                    
                    if (auth()->user()->can('edit ingredient inci map')) {
                        $actions .= '
                            <button type="button" class="btn btn-warning btn-xs edit-map" data-id="'.$row->id.'" title="Edit">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete ingredient inci map')) {
                        $actions .= '
                            <form action="'.route('ingredient-inci-map.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-map" title="Hapus">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit ingredient inci map') && !auth()->user()->can('delete ingredient inci map')) {
                        $actions = '
                            <button type="button" class="btn btn-info btn-xs view-map" data-id="'.$row->id.'" title="Detail">
                                <i class="fa fa-eye"></i>
                            </button>';
                    }
                    
                    return $actions;
                })
                ->rawColumns(['percentage_display', 'action'])
                ->make(true);
        }

        $page = 'INCINAME';
        return view('pages.admin.logistics_lab.ingredient_inci_map.index', compact('page'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create ingredient inci map')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'inci_name' => 'required|string|max:255',
            'percentage_breakdown' => 'required|numeric|min:0|max:100',
            'function_id' => 'required|exists:m_ingredient_function,id'
        ]);

        IngredientInciMap::create($request->all());

        return response()->json(['message' => 'INCINAME berhasil ditambahkan']);
    }

    public function show($id)
    {
        $map = IngredientInciMap::with(['ingredientMaster', 'supplier', 'ingredientFunction'])->findOrFail($id);
        
        if (request()->ajax()) {
            return response()->json($map);
        }
        
        $page = 'Detail INCINAME';
        return view('pages.admin.logistics_lab.ingredient_inci_map.show', compact('page', 'map'));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit ingredient inci map')) {
            abort(403, 'Unauthorized action.');
        }

        $map = IngredientInciMap::findOrFail($id);
        
        $request->validate([
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'inci_name' => 'required|string|max:255',
            'percentage_breakdown' => 'required|numeric|min:0|max:100',
            'function_id' => 'required|exists:m_ingredient_function,id'
        ]);

        $map->update($request->all());

        return response()->json(['message' => 'INCINAME berhasil diperbarui']);
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('delete ingredient inci map')) {
            abort(403, 'Unauthorized action.');
        }

        $map = IngredientInciMap::findOrFail($id);
        $map->delete();

        return response()->json(['message' => 'INCINAME berhasil dihapus']);
    }

    public function downloadTemplate()
    {
        if (!auth()->user()->can('create ingredient inci map')) {
            abort(403, 'Unauthorized action.');
        }

        $service = new IngredientInciMapImportService();
        return $service->downloadTemplate();
    }

    public function import(Request $request)
    {
        if (!auth()->user()->can('create ingredient inci map')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $service = new IngredientInciMapImportService();
            $result = $service->import($request->file('import_file'));

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'success_count' => $result['success_count'],
                    'error_count' => $result['error_count']
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'errors' => $result['errors'],
                    'success_count' => $result['success_count'],
                    'error_count' => $result['error_count']
                ], 422);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses file: ' . $e->getMessage()
            ], 500);
        }
    }
}