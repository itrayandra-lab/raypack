<?php

namespace App\Http\Controllers\Admin;

use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\MaterialMix;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

use function Illuminate\Log\log;

class RawMaterialController extends Controller
{

    private function getKeterangan(RawMaterial $material)
    {
        $mixes = MaterialMix::where('parent_material_id', $material->id)->get();

        if ($mixes->isEmpty()) {
            return '<span class="label label-success">Bahan Baku Murni</span>';
        }

        $list = $mixes->map(function ($mix) {
            return "-". $mix->childMaterial->name . ' (' . $mix->percentage . '%)';
        })->implode('<br>');

        return '<small>' . $list . '</small>';
    }

   
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = RawMaterial::select(['id', 'name', 'code', 'percentage', 'created_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('percentage', fn ($row) => $row->percentage . '%')
                ->addColumn('keterangan', function ($row) {
                    return $this->getKeterangan($row);
                })
                ->rawColumns(['keterangan', 'action'])
                ->addColumn('action', function ($row) {
                    $mixBtn = auth()->user()->hasPermissionTo('edit material')
                        ? '<a href="'.route('material.mix', $row->id).'" 
                            class="btn btn-xs btn-success mix-raw-material" 
                            title="Mix Formulasi">
                                <i class="fa fa-flask"></i>
                        </a>'
                        : '';

                    $editBtn = auth()->user()->hasPermissionTo('edit material')
                        ? '<button class="btn btn-xs btn-primary edit-raw-material" 
                                data-id="'.$row->id.'" 
                                data-name="'.$row->name.'" 
                                data-code="'.$row->code.'"
                                data-percentage="'.$row->percentage.'">
                                <i class="fa fa-edit"></i>
                        </button>'
                        : '';

                    $deleteBtn = auth()->user()->hasPermissionTo('delete material')
                        ? '<form action="'.route('material.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-raw-material">
                                    <i class="fa fa-trash"></i>
                                </button>
                        </form>'
                        : '';

                    return '<div class="action-buttons text-center">
                                '.$mixBtn.' '.$editBtn.' '.$deleteBtn.'
                            </div>';
                })
                ->make(true);
        }

        return view('pages.admin.master_data.raw_materials.index', ['page' => 'Material']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'percentage' => 'required|integer|min:1|max:100',
        ]);

        $last = RawMaterial::orderByDesc('id')->first();
        $nextNumber = $last ? (int)substr($last->code, 1) + 1 : 1;
        $code = 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        RawMaterial::create([
            'name'       => $request->name,
            'code'       => $code,
            'percentage' => $request->percentage,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Bahan baku berhasil dibuat dengan kode $code",
        ]);
    }

    public function update(Request $request, $id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);

        $request->validate([
            'name'       => 'required|string|max:255',
            'percentage' => 'required|integer|min:1|max:100',
        ]);

        $rawMaterial->update([
            'name'       => $request->name,
            'percentage' => $request->percentage,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil diperbarui',
        ]);
    }


    public function mix($id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);
        
        $mixMaterials = MaterialMix::where('parent_material_id', $id)
            ->with('childMaterial')
            ->get();

        $availableMaterials = RawMaterial::where('id', '!=', $id)
            ->orderBy('name')
            ->get();

        return view('pages.admin.master_data.raw_materials.mix', compact(
            'rawMaterial',
            'mixMaterials',
            'availableMaterials'
        ))->with('page', 'Material');
    }

    public function mixStore(Request $request, $id)
    {
        $request->validate([
            'mix.*.child_material_id' => 'required|exists:raw_materials,id',
            'mix.*.percentage'       => 'required|numeric|min:0|max:100',
        ]);

        MaterialMix::where('parent_material_id', $id)->delete();

        foreach ($request->mix as $item) {
            MaterialMix::create([
                'parent_material_id' => $id,
                'child_material_id'  => $item['child_material_id'],
                'percentage'         => $item['percentage'],
            ]);
        }

        return redirect()->back()->with('success', 'Formulasi mix berhasil disimpan!');
    }

    public function search(Request $request)
    {
        $query = RawMaterial::query();

        if ($request->has('exclude')) {
            $query->where('id', '!=', $request->exclude);
        }

        if ($request->has('id')) {
            $material = RawMaterial::find($request->id);
            return response()->json([
                'item' => $material ? [
                    'id' => $material->id,
                    'name' => $material->name,
                    'code' => $material->code
                ] : null
            ]);
        }

        if ($request->has('q')) {
            $search = $request->q;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                ->orWhere('code', 'LIKE', "%{$search}%");
            });
        }

        $perPage = 10;
        $page = $request->get('page', 1);
        $materials = $query->orderBy('name')->paginate($perPage);

        return response()->json([
            'items' => $materials->items(),
            'current_page' => $materials->currentPage(),
            'last_page' => $materials->lastPage(),
        ]);
    }
    
    
    public function destroy(Request $request, $id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);
        $rawMaterial->delete();
        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil dihapus',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ]);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet       = $spreadsheet->getActiveSheet();
            $rows        = $sheet->toArray();

            unset($rows[0]); 

            foreach ($rows as $index => $row) {
                $name       = trim($row[0] ?? '');
                $percentage = isset($row[1]) && is_numeric($row[1]) ? (int)$row[1] : 100;

                if ($name === '') {
                    continue;
                }

                $last = RawMaterial::orderByDesc('id')->first();
                $nextNumber = $last ? (int)substr($last->code, 1) + 1 : 1;
                $code = 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

                RawMaterial::create([
                    'name'       => $name,
                    'code'       => $code,
                    'percentage' => max(1, min(100, $percentage)),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data bahan baku berhasil diimpor',
            ]);
        } catch (\Exception $e) {
            Log::error('Import raw material error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengimpor: ' . $e->getMessage(),
            ], 500);
        }
    }
}