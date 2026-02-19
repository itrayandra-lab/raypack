<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\IngredientMaster;
use App\Models\IngredientInciMap;
use App\Models\InciIngredient;
use App\Models\IngredientFunction;
use App\Services\IngredientMasterImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class IngredientMasterController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view ingredient master')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($request->ajax()) {
            $ingredients = IngredientMaster::with(['functions', 'inciMaps'])
                ->select('m_ingredient_master.*');
            
            return DataTables::of($ingredients)
                ->addIndexColumn()
                ->addColumn('name', function($row) {
                    return '<a href="'.route('ingredient-master.show', $row->id).'" class="text-primary" title="Lihat Detail">
                        <strong>'.$row->name.'</strong>
                    </a>';
                })
                ->addColumn('inci_names', function($row) {
                    if ($row->inciMaps->count() > 0) {
                        $inciLinks = $row->inciMaps->map(function($inci) use ($row) {
                            return '<a href="'.route('ingredient-master.show', $row->id).'#inci-names" class="badge badge-info" title="Lihat INCI Names">'.$inci->inci_name.'</a>';
                        })->implode(' ');
                        return $inciLinks;
                    } else {
                        return '<a href="'.route('ingredient-master.show', $row->id).'#inci-names" class="btn btn-success btn-xs" title="Tambah INCI Name">
                            <i class="fa fa-plus"></i> Tambah INCI
                        </a>';
                    }
                })
                ->addColumn('function_names', function($row) {
                    return $row->functions->pluck('function_name')->implode(', ') ?: '-';
                })
                ->addColumn('usage_percentage', function($row) {
                    return $row->usage_percentage ? '<span class="badge badge-info">' . $row->usage_percentage . '</span>' : '-';
                })
                ->filterColumn('name', function($query, $keyword) {
                    $query->where('name', 'like', "%{$keyword}%");
                })
                ->filterColumn('cas_number', function($query, $keyword) {
                    $query->where('cas_number', 'like', "%{$keyword}%");
                })
                ->filterColumn('function_names', function($query, $keyword) {
                    $query->whereHas('functions', function($q) use ($keyword) {
                        $q->where('function_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('inci_names', function($query, $keyword) {
                    $query->whereHas('inciMaps', function($q) use ($keyword) {
                        $q->where('inci_name', 'like', "%{$keyword}%");
                    });
                })
                ->orderColumn('name', function($query, $order) {
                    $query->orderBy('name', $order);
                })
                ->orderColumn('cas_number', function($query, $order) {
                    $query->orderBy('cas_number', $order);
                })
                ->orderColumn('usage_percentage', function($query, $order) {
                    $query->orderBy('usage_percentage', $order);
                })
                ->orderColumn('dosage_form', function($query, $order) {
                    $query->orderBy('dosage_form', $order);
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit ingredient master')) {
                        $actions .= '
                            <a href="'.route('ingredient-master.edit', $row->id).'" class="btn btn-warning btn-xs" title="Edit">
                                <i class="fa fa-edit"></i>
                            </a>';
                    }
                    
                    if (auth()->user()->can('delete ingredient master')) {
                        $actions .= '
                            <form action="'.route('ingredient-master.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-ingredient" title="Hapus">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit ingredient master') && !auth()->user()->can('delete ingredient master')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->rawColumns(['name', 'inci_names', 'usage_percentage', 'action'])
                ->make(true);
        }

        $page = 'Master Bahan Global';
        return view('pages.admin.logistics_lab.ingredient_master.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create ingredient master')) {
            abort(403);
        }

        $functions = IngredientFunction::all();
        $allInciMaps = IngredientInciMap::with('ingredientFunction', 'supplier')->get();
        
        $page = 'Tambah Master Bahan Global';
        return view('pages.admin.logistics_lab.ingredient_master.create', compact('page', 'functions', 'allInciMaps'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create ingredient master')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk membuat master bahan.'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'cas_number' => 'nullable|string|max:255',
            'usage_percentage' => 'nullable|string|max:255',
            'security_statement' => 'nullable|string',
            'dosage_form' => 'nullable|string|max:255',
            'function_ids' => 'nullable|array',
            'function_ids.*' => 'exists:m_ingredient_function,id',
            'cir_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240'
        ]);

        $data = $request->except(['cir_file', 'function_ids']);

        if ($request->hasFile('cir_file')) {
            $data['cir_file_path'] = $request->file('cir_file')->store('ingredients/cir', 'public');
        }

        $ingredient = IngredientMaster::create($data);
        
        // Sync functions only if provided
        if ($request->has('function_ids') && is_array($request->function_ids)) {
            $ingredient->functions()->sync($request->function_ids);
        }

        return response()->json([
            'message' => 'Master bahan berhasil ditambahkan',
            'ingredient_id' => $ingredient->id,
            'redirect_url' => route('ingredient-master.index')
        ]);
    }

    public function show($id)
    {
        if (!auth()->user()->can('view ingredient master')) {
            abort(403);
        }

        $ingredient = IngredientMaster::with(['functions', 'inciMaps.ingredientFunction', 'inciMaps.supplier'])->findOrFail($id);
        
        if (request()->ajax()) {
            return response()->json($ingredient);
        }
        
        $linkedInciMapIds = $ingredient->inciMaps->pluck('id')->toArray();
        $availableInciMaps = IngredientInciMap::with('ingredientFunction', 'supplier')
            ->whereNotIn('id', $linkedInciMapIds)
            ->get();
        
        $page = 'Detail Master Bahan Global';
        return view('pages.admin.logistics_lab.ingredient_master.show', compact('page', 'ingredient', 'availableInciMaps'));
    }

    public function edit($id)
    {
        if (!auth()->user()->can('edit ingredient master')) {
            abort(403);
        }

        $ingredient = IngredientMaster::with(['functions', 'inciMaps'])->findOrFail($id);
        $functions = IngredientFunction::all();
        
        $page = 'Edit Master Bahan Global';
        return view('pages.admin.logistics_lab.ingredient_master.edit', compact('page', 'ingredient', 'functions'));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit ingredient master')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk mengedit master bahan.'], 403);
        }

        $ingredient = IngredientMaster::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'cas_number' => 'nullable|string|max:255',
            'usage_percentage' => 'nullable|string|max:255',
            'security_statement' => 'nullable|string',
            'dosage_form' => 'nullable|string|max:255',
            'function_ids' => 'nullable|array',
            'function_ids.*' => 'exists:m_ingredient_function,id',
            'cir_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240'
        ]);

        $data = $request->except(['cir_file', 'function_ids']);

        if ($request->hasFile('cir_file')) {
            if ($ingredient->cir_file_path) {
                Storage::disk('public')->delete($ingredient->cir_file_path);
            }
            $data['cir_file_path'] = $request->file('cir_file')->store('ingredients/cir', 'public');
        }

        $ingredient->update($data);
        
        // Sync functions only if provided
        if ($request->has('function_ids') && is_array($request->function_ids)) {
            $ingredient->functions()->sync($request->function_ids);
        }

        return response()->json(['message' => 'Master bahan berhasil diperbarui']);
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('delete ingredient master')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus master bahan.'], 403);
        }

        $ingredient = IngredientMaster::findOrFail($id);
        
        if ($ingredient->cir_file_path) {
            Storage::disk('public')->delete($ingredient->cir_file_path);
        }

        $ingredient->functions()->detach();
        $ingredient->inciMaps()->detach();
        $ingredient->delete();

        return response()->json(['message' => 'Master bahan berhasil dihapus']);
    }

    public function linkInciMap(Request $request)
    {
        $request->validate([
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'inci_map_id' => 'required|exists:m_ingredient_inci_map,id'
        ]);

        $ingredient = IngredientMaster::findOrFail($request->ingredient_master_id);
        
        $exists = InciIngredient::where('id_m_ingredient_master', $request->ingredient_master_id)
            ->where('id_m_ingredient_inci_map', $request->inci_map_id)
            ->exists();
        
        if ($exists) {
            return response()->json(['message' => 'INCI sudah terhubung'], 422);
        }

        InciIngredient::create([
            'id_m_ingredient_master' => $request->ingredient_master_id,
            'id_m_ingredient_inci_map' => $request->inci_map_id
        ]);

        $inciMap = IngredientInciMap::with('ingredientFunction', 'supplier')->findOrFail($request->inci_map_id);

        return response()->json([
            'message' => 'INCI berhasil dihubungkan',
            'inci_map' => [
                'id' => $inciMap->id,
                'inci_name' => $inciMap->inci_name,
                'percentage_breakdown' => $inciMap->percentage_breakdown,
                'function_name' => $inciMap->ingredientFunction ? $inciMap->ingredientFunction->function_name : '-',
                'supplier_name' => $inciMap->supplier ? $inciMap->supplier->getFullNameAttribute() : '-'
            ]
        ]);
    }

    public function unlinkInciMap($ingredientId, $inciMapId)
    {
        $ingredient = IngredientMaster::findOrFail($ingredientId);
        
        $link = InciIngredient::where('id_m_ingredient_master', $ingredientId)
            ->where('id_m_ingredient_inci_map', $inciMapId)
            ->first();
        
        if (!$link) {
            return response()->json(['message' => 'Link tidak ditemukan'], 404);
        }

        $link->delete();

        return response()->json(['message' => 'INCI berhasil diputus hubungannya']);
    }

    public function downloadTemplate()
    {
        $service = new IngredientMasterImportService();
        return $service->downloadTemplate();
    }

    public function import(Request $request)
    {
        if (!auth()->user()->can('create ingredient master')) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengimpor master bahan.'], 403);
        }

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $service = new IngredientMasterImportService();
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