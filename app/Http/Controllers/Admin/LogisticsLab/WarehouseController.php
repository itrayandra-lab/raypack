<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $warehouses = Warehouse::all();
            
            return DataTables::of($warehouses)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit warehouses')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-warehouse" 
                                data-id="'.$row->id.'" 
                                data-wh_name="'.$row->wh_name.'" 
                                data-code_wh="'.$row->code_wh.'" 
                                data-type="'.$row->type.'" 
                                data-location="'.$row->location.'" 
                                data-description="'.($row->description ?? '').'" 
                                data-status="'.$row->status.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete warehouses')) {
                        $actions .= '
                            <form action="'.route('warehouses.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-warehouse">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit warehouses') && !auth()->user()->can('delete warehouses')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->editColumn('status', function($row) {
                    $badge = $row->status == 'Active' ? 'success' : 'danger';
                    return '<span class="badge badge-'.$badge.'">'.$row->status.'</span>';
                })
                ->rawColumns(['action', 'status'])
                ->make(true);
        }

        $page = 'Gudang';
        return view('pages.admin.logistics_lab.warehouse.index', compact('page'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'wh_name' => 'required|string|max:255',
            'code_wh' => 'required|string|max:255|unique:m_warehouse,code_wh',
            'type' => 'required|in:Raw Material,Finished Goods,Packaging,Work In Process',
            'location' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:Active,Inactive'
        ]);

        Warehouse::create($request->all());

        return response()->json(['message' => 'Gudang berhasil ditambahkan']);
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        if (!auth()->user()->can('edit warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'wh_name' => 'required|string|max:255',
            'code_wh' => 'required|string|max:255|unique:m_warehouse,code_wh,' . $warehouse->id,
            'type' => 'required|in:Raw Material,Finished Goods,Packaging,Work In Process',
            'location' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:Active,Inactive'
        ]);

        $warehouse->update($request->all());

        return response()->json(['message' => 'Gudang berhasil diperbarui']);
    }

    public function destroy(Warehouse $warehouse)
    {
        if (!auth()->user()->can('delete warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        $warehouse->delete();

        return response()->json(['message' => 'Gudang berhasil dihapus']);
    }
}
