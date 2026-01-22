<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\Uom;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UomController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $uoms = Uom::all();
            
            return DataTables::of($uoms)
                ->addIndexColumn()
                ->addColumn('display_name', function($row) {
                    return $row->name . ($row->symbol ? ' (' . $row->symbol . ')' : '');
                })
                ->addColumn('action', function($row) {
                    return '
                        <div class="btn-group">
                            <button class="btn btn-success btn-xs select-uom" 
                                data-id="'.$row->id.'" 
                                data-name="'.$row->name.'"
                                data-symbol="'.($row->symbol ?? '').'"
                                title="Pilih UOM Ini">
                                <i class="fa fa-check"></i> Pilih
                            </button>
                            <button class="btn btn-warning btn-xs edit-uom" 
                                data-id="'.$row->id.'" 
                                data-name="'.$row->name.'" 
                                data-symbol="'.($row->symbol ?? '').'" 
                                data-description="'.($row->description ?? '').'">
                                <i class="fa fa-edit"></i>
                            </button>
                            <button class="btn btn-danger btn-xs delete-uom" data-id="'.$row->id.'">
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
            'name' => 'required|string|max:255|unique:m_uom,name',
            'symbol' => 'nullable|string|max:10',
            'description' => 'nullable|string'
        ]);

        $uom = Uom::create($request->all());

        return response()->json([
            'message' => 'Satuan berhasil ditambahkan',
            'data' => $uom
        ]);
    }

    public function update(Request $request, Uom $uom)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:m_uom,name,'.$uom->id,
            'symbol' => 'nullable|string|max:10',
            'description' => 'nullable|string'
        ]);

        $uom->update($request->all());

        return response()->json([
            'message' => 'Satuan berhasil diperbarui',
            'data' => $uom
        ]);
    }

    public function destroy(Uom $uom)
    {
        $uom->delete();

        return response()->json(['message' => 'Satuan berhasil dihapus']);
    }

    public function list()
    {
        $uoms = Uom::orderBy('name')->get();
        return response()->json($uoms);
    }
}