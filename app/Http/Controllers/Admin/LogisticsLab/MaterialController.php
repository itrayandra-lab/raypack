<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class MaterialController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $materials = Material::query();
            
            return DataTables::of($materials)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    return '
                        <div class="btn-group">
                            <button class="btn btn-success btn-xs select-material" 
                                data-id="'.$row->id.'" 
                                data-name="'.$row->name.'"
                                title="Pilih Material Ini">
                                <i class="fa fa-check"></i> Pilih
                            </button>
                            <button class="btn btn-warning btn-xs edit-material" 
                                data-id="'.$row->id.'" 
                                data-name="'.$row->name.'" 
                                data-description="'.($row->description ?? '').'">
                                <i class="fa fa-edit"></i>
                            </button>
                            <button class="btn btn-danger btn-xs delete-material" data-id="'.$row->id.'">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    ';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return response()->json(['error' => 'Invalid request'], 400);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:m_material,name',
            'description' => 'nullable|string'
        ]);

        $material = Material::create($request->all());

        return response()->json([
            'message' => 'Material berhasil ditambahkan',
            'data' => $material
        ]);
    }

    public function update(Request $request, Material $material)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:m_material,name,'.$material->id,
            'description' => 'nullable|string'
        ]);

        $material->update($request->all());

        return response()->json([
            'message' => 'Material berhasil diperbarui',
            'data' => $material
        ]);
    }

    public function destroy(Material $material)
    {
        $material->delete();

        return response()->json(['message' => 'Material berhasil dihapus']);
    }

    public function list()
    {
        $materials = Material::orderBy('name')->get();
        return response()->json($materials);
    }
}