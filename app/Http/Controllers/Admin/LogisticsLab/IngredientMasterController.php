<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\IngredientMaster;
use App\Models\IngredientInciMap;
use App\Models\IngredientFunction;
use App\Models\Supplier;
use App\Services\IngredientMasterImportService;
use App\Helpers\FileHelper;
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
                ->select('m_ingredient_master.id', 'm_ingredient_master.name', 'm_ingredient_master.cas_number', 'm_ingredient_master.usage_percentage', 'm_ingredient_master.dosage_form');
            
            return DataTables::of($ingredients)
                ->addIndexColumn()
                ->addColumn('name', function($row) {
                    $html = '<a href="'.route('ingredient-master.show', $row->id).'" class="text-primary" title="Lihat Detail">
                        <strong>'.$row->name.'</strong>
                    </a>';
                    if ($row->dosage_form) {
                        $html .= '<div style="font-size:12px;color:#666;margin-top:2px;">
                                    <i class="fa fa-flask"></i> '.e($row->dosage_form).'
                                  </div>';
                    }
                    return $html;
                })
                ->addColumn('inci_names', function($row) {
                    $count = $row->inciMaps->count();
                    
                    if ($count > 0) {
                        $names = $row->inciMaps->unique('inci_name');
                        $list = '<table class="inci-names-table">';
                        foreach ($names as $inci) {
                            $pct = $inci->percentage_breakdown;
                            $pctLabel = is_null($pct) ? '-' : rtrim(rtrim(number_format((float)$pct, 12, '.', ''), '0'), '.') . '%';
                            $list .= '<tr>';
                            $list .= '<td class="inci-name-cell">';
                            $list .= '<span class="inci-name">' . e($inci->inci_name) . '</span>';
                            $list .= '<a href="javascript:void(0)" class="copy-inci" data-inci="' . e($inci->inci_name) . '" title="Salin nama INCI">';
                            $list .= '<i class="fa fa-copy"></i>';
                            $list .= '</a>';
                            $list .= '</td>';
                            $list .= '<td class="text-right">' . $pctLabel . '</td>';
                            $list .= '</tr>';
                        }
                        $list .= '</table>';
                        $html = $list;
                        $html .= '<a href="'.route('ingredient-master.show', $row->id).'#inci-names" style="font-size:12px;"><i class="fa fa-edit"></i> <u>Edit INCI</u></a>';
                    } else {
                        $html = '<span class="text-muted">-</span> ';
                        $html .= '<a href="'.route('ingredient-master.show', $row->id).'#inci-names" style="font-size:12px;"><i class="fa fa-plus"></i> <u>Create INCI</u></a>';
                    }
                    
                    return $html;
                })
                ->addColumn('function_names', function($row) {
                    $functions = $row->functions->pluck('function_name')->unique();
                    if ($functions->isEmpty()) {
                        return '-';
                    }
                    $list = '<table class="func-names-table">';
                    foreach ($functions as $fn) {
                        $list .= '<tr><td class="func-name-cell">';
                        $list .= '<span class="func-name">' . e($fn) . '</span>';
                        $list .= '<a href="javascript:void(0)" class="copy-func" data-func="' . e($fn) . '" title="Salin fungsi">';
                        $list .= '<i class="fa fa-copy"></i>';
                        $list .= '</a>';
                        $list .= '</td></tr>';
                    }
                    $list .= '</table>';
                    return $list;
                })
                ->addColumn('usage_percentage', function($row) {
                    return $row->usage_percentage ? '<span class="badge badge-info">' . $row->usage_percentage . '</span>' : '-';
                })
                ->filterColumn('name', function($query, $keyword) {
                    $query->where('name', 'like', "%{$keyword}%");
                })
                ->filterColumn('inci_names', function($query, $keyword) {
                    $query->whereHas('inciMaps', function($q) use ($keyword) {
                        $q->where('inci_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('cas_number', function($query, $keyword) {
                    $query->where('cas_number', 'like', "%{$keyword}%");
                })
                ->filterColumn('function_names', function($query, $keyword) {
                    $query->whereHas('functions', function($q) use ($keyword) {
                        $q->where('function_name', 'like', "%{$keyword}%");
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
                ->rawColumns(['name', 'inci_names', 'function_names', 'usage_percentage', 'action'])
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
        
        $page = 'Tambah Master Bahan Global';
        return view('pages.admin.logistics_lab.ingredient_master.create', compact('page', 'functions'));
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
            $data['cir_file_path'] = FileHelper::saveFile(
                $request->file('cir_file'), 
                'ingredients/cir', 
                'cir_' . str_replace(' ', '_', $request->name)
            );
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

        $ingredient = IngredientMaster::with(['functions', 'inciMaps.ingredientFunction'])->findOrFail($id);
        
        if (request()->ajax()) {
            return response()->json($ingredient);
        }
        
        $functions = IngredientFunction::orderBy('function_name')->get();
        
        $page = 'Detail Master Bahan Global';
        return view('pages.admin.logistics_lab.ingredient_master.show', compact('page', 'ingredient', 'functions'));
    }

    public function edit($id)
    {
        if (!auth()->user()->can('edit ingredient master')) {
            abort(403);
        }

        $ingredient = IngredientMaster::with(['functions'])->findOrFail($id);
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
                FileHelper::deleteFile($ingredient->cir_file_path);
            }
            $data['cir_file_path'] = FileHelper::saveFile(
                $request->file('cir_file'), 
                'ingredients/cir', 
                'cir_' . str_replace(' ', '_', $request->name)
            );
        }

        $ingredient->update($data);
        
        if ($request->has('function_ids') && is_array($request->function_ids)) {
            $ingredient->functions()->sync($request->function_ids);
        }

        $ingredient->technicalIngredients()->update([
            'ingredient_name' => $request->name,
        ]);

        return response()->json(['message' => 'Master bahan berhasil diperbarui']);
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('delete ingredient master')) {
            return response()->json(['message' => 'Anda tidak memiliki izin untuk menghapus master bahan.'], 403);
        }

        $ingredient = IngredientMaster::findOrFail($id);

        $usages = $ingredient->usageList();
        if (!empty($usages)) {
            return response()->json([
                'success' => false,
                'message' => 'Master bahan tidak dapat dihapus karena masih digunakan di data lain.',
                'usages'  => $usages,
            ], 422);
        }

        if ($ingredient->cir_file_path) {
            FileHelper::deleteFile($ingredient->cir_file_path);
        }

        $ingredient->functions()->detach();
        $ingredient->delete();

        return response()->json(['message' => 'Master bahan berhasil dihapus']);
    }

    public function createInci(Request $request, $id)
    {
        $ingredient = IngredientMaster::findOrFail($id);

        $request->validate([
            'inci_name' => 'required|string|max:255',
            'percentage_breakdown' => 'required|numeric|min:0|max:100',
            'function_id' => 'required|exists:m_ingredient_function,id'
        ]);

        $inciMap = IngredientInciMap::create([
            'ingredient_master_id' => $id,
            'inci_name' => $request->inci_name,
            'percentage_breakdown' => $request->percentage_breakdown,
            'function_id' => $request->function_id
        ]);

        $inciMap->load(['ingredientFunction']);

        return response()->json([
            'message' => 'INCINAME berhasil ditambahkan',
            'inci_map' => [
                'id' => $inciMap->id,
                'inci_name' => $inciMap->inci_name,
                'percentage_breakdown' => $inciMap->percentage_breakdown,
                'function_name' => $inciMap->ingredientFunction ? $inciMap->ingredientFunction->function_name : '-'
            ]
        ]);
    }

    public function downloadTemplate()
    {
        $service = new IngredientMasterImportService();
        return $service->downloadTemplate();
    }

    public function importInci(Request $request)
    {
        if (!auth()->user()->can('create ingredient master')) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin.'], 403);
        }

        $request->validate([
            'inci_import_file' => 'required|file|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $import  = new \App\Imports\IngredientInciImport();
            $preview = $import->preview($request->file('inci_import_file'));

            // Simpan valid rows ke session untuk konfirmasi
            session(['inci_import_preview' => $preview['valid']]);

            return view('pages.admin.logistics_lab.ingredient_master.import_inci_preview', [
                'page'       => 'Preview Import INCI Name',
                'validRows'  => $preview['valid'],
                'dupRows'    => $preview['duplicate'],
                'errorRows'  => $preview['errors'],
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses file: ' . $e->getMessage());
        }
    }

    public function confirmInci(Request $request)
    {
        if (!auth()->user()->can('create ingredient master')) {
            abort(403);
        }

        $rows = session('inci_import_preview', []);

        if (empty($rows)) {
            return redirect()->route('ingredient-master.index')->with('error', 'Tidak ada data untuk disimpan. Silakan upload ulang.');
        }

        $import = new \App\Imports\IngredientInciImport();
        $saved  = $import->confirmSave($rows);

        session()->forget('inci_import_preview');

        return redirect()->route('ingredient-master.index')
            ->with('success', "{$saved} INCI name berhasil disimpan.");
    }

    public function downloadInciTemplate()
    {
        $service = new \App\Services\IngredientInciImportService();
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