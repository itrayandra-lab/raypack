<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\PackagingMaster;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PackagingMasterController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $query = PackagingMaster::withCount('packagingTypes')->orderBy('name');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('usage_count', fn($m) => $m->packaging_types_count . ' item(s)')
                ->addColumn('action', function ($master) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit packaging types')) {
                        $actions .= '<a href="' . route('packaging-master.edit', $master->id) . '" class="btn btn-xs btn-warning"><i class="fa fa-edit"></i></a>';
                    }
                    
                    if (auth()->user()->can('delete packaging types')) {
                        $actions .= '<button class="btn btn-xs btn-danger btn-delete" data-id="' . $master->id . '"><i class="fa fa-trash"></i></button>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit packaging types') && !auth()->user()->can('delete packaging types')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Master Kemasan';
        return view('pages.admin.master_data.packaging_master.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $page = 'Tambah Master Kemasan';
        return view('pages.admin.master_data.packaging_master.create', compact('page'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name' => 'required|string|max:100|unique:m_packaging_master,name',
        ]);

        PackagingMaster::create($request->only('name'));

        return redirect()->route('packaging-master.index')
            ->with('success', 'Master kemasan berhasil ditambahkan');
    }

    public function edit(PackagingMaster $packagingMaster)
    {
        if (!auth()->user()->can('edit packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $page = 'Edit Master Kemasan';
        return view('pages.admin.master_data.packaging_master.edit', compact('page', 'packagingMaster'));
    }

    public function update(Request $request, PackagingMaster $packagingMaster)
    {
        if (!auth()->user()->can('edit packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name' => 'required|string|max:100|unique:m_packaging_master,name,' . $packagingMaster->id,
        ]);

        $packagingMaster->update($request->only('name'));

        return redirect()->route('packaging-master.index')
            ->with('success', 'Master kemasan berhasil diupdate');
    }

    public function destroy(PackagingMaster $packagingMaster)
    {
        if (!auth()->user()->can('delete packaging types')) {
            abort(403, 'Unauthorized action.');
        }

        // Cek apakah masih digunakan
        $usageCount = $packagingMaster->packagingTypes()->count();
        
        if ($usageCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Master kemasan tidak bisa dihapus karena masih digunakan oleh {$usageCount} kemasan"
            ], 422);
        }

        $packagingMaster->delete();

        return response()->json([
            'success' => true,
            'message' => 'Master kemasan berhasil dihapus'
        ]);
    }
}
