<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class IngredientsPurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = PurchaseOrder::with(['supplier', 'status'])
                ->where('po_type', 'ingredients')
                ->orderBy('id', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';

                    $user = auth()->user();
                    
                    if ($user->can('view purchase orders')) {
                        $actions .= '<li><a href="' . route('purchasing.ingredients.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    }

                    if ($user->can('edit purchase orders')) {
                        $actions .= '<li><a href="' . route('purchasing.ingredients.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }

                    if ($user->can('delete purchase orders')) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" onclick="deleteData(' . $row->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    $actions .= '</ul></div>';

                    return $actions;
                })
                ->addColumn('po_number_link', function ($row) {
                    $user = auth()->user();
                    if ($user->can('view purchase orders')) {
                        return '<a href="' . route('purchasing.ingredients.show', $row->id) . '">' . $row->po_number . '</a>';
                    }
                    return $row->po_number;
                })
                ->addColumn('date', function ($row) {
                    return $row->po_date ? \Carbon\Carbon::parse($row->po_date)->format('d-m-Y') : '';
                })
                ->addColumn('supplier_name', function ($row) {
                    return $row->supplier ? $row->supplier->full_name : '-';
                })
                ->addColumn('status_label', function ($row) {
                    return $row->status ? $row->status->name : '-';
                })
                ->rawColumns(['action', 'status_label', 'po_number_link'])
                ->make(true);
        }

        $page = 'PO Bahan Baku';
        return view('pages.admin.purchasing.ingredients.index', compact('page'));
    }

    public function create()
    {
        $page = 'Buat PO Bahan Baku';
        // TODO: Implement create view
        return view('pages.admin.purchasing.ingredients.create', compact('page'));
    }

    public function store(Request $request)
    {
        // TODO: Implement store logic
    }

    public function show($id)
    {
        $purchaseOrder = PurchaseOrder::with(['items', 'supplier', 'status'])
            ->where('po_type', 'ingredients')
            ->findOrFail($id);
        
        $page = 'Detail PO Bahan Baku';
        return view('pages.admin.purchasing.ingredients.show', compact('purchaseOrder', 'page'));
    }

    public function edit($id)
    {
        $purchaseOrder = PurchaseOrder::where('po_type', 'ingredients')->findOrFail($id);
        $page = 'Edit PO Bahan Baku';
        
        // TODO: Implement edit view
        return view('pages.admin.purchasing.ingredients.edit', compact('purchaseOrder', 'page'));
    }

    public function update(Request $request, $id)
    {
        // TODO: Implement update logic
    }

    public function destroy($id)
    {
        // TODO: Implement delete logic
    }
}
