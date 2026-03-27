<?php

namespace App\Http\Controllers\Admin\LogisticsLab;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\SupplierImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $suppliers = Supplier::with(['type', 'bankAccounts.bank:id,bank_name,bank_code'])->get();

            return DataTables::of($suppliers)
                ->addIndexColumn()
                ->addColumn('full_name', fn($row) => $row->getFullNameAttribute())
                ->addColumn('bank_preview', function($row) {
                    $accounts = $row->bankAccounts;
                    if ($accounts->isEmpty()) return '<span class="text-muted">-</span>';
                    $primary = $accounts->firstWhere('is_primary', true) ?? $accounts->first();
                    $bankName = $primary->bank ? $primary->bank->bank_code . ' - ' . $primary->bank->bank_name : '-';
                    $html = '<small><strong>' . e($bankName) . '</strong><br>' . e($primary->account_number) . '</small>';
                    $remaining = $accounts->count() - 1;
                    if ($remaining > 0) $html .= ' <span class="badge badge-default">+' . $remaining . '</span>';
                    return $html;
                })
                ->addColumn('action', function ($row) {
                $actions = '<div class="btn-group">';

                if (auth()->user()->can('edit suppliers')) {
                    $actions .= '
                            <button class="btn btn-warning btn-xs edit-supplier" 
                                data-id="' . $row->id . '" 
                                data-prefix="' . ($row->prefix ?? '') . '" 
                                data-supplier_name="' . $row->supplier_name . '" 
                                data-supplier_code="' . $row->supplier_code . '" 
                                data-supplier_type_id="' . $row->supplier_type_id . '" 
                                data-address="' . $row->address . '" 
                                data-phone="' . ($row->phone ?? '') . '" 
                                data-email="' . ($row->email ?? '') . '" 
                                data-contact_person="' . ($row->contact_person ?? '') . '" 
                                data-status="' . $row->status . '">
                                <i class="fa fa-edit"></i>
                            </button>';
                }

                if (auth()->user()->can('delete suppliers')) {
                    $actions .= '
                            <form action="' . route('suppliers.destroy', $row->id) . '" method="POST" style="display: inline;">
                                ' . csrf_field() . '
                                ' . method_field('DELETE') . '
                                <button type="submit" class="btn btn-danger btn-xs delete-supplier">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                }

                $actions .= '</div>';

                if (!auth()->user()->can('edit suppliers') && !auth()->user()->can('delete suppliers')) {
                    $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                }

                return $actions;
            })
                ->editColumn('supplier_type', function ($row) {
                return $row->type->name ?? '-';
            })
                ->editColumn('status', function ($row) {
                $badge = $row->status == 'Active' ? 'success' : 'danger';
                return '<span class="badge badge-' . $badge . '">' . $row->status . '</span>';
            })
                ->rawColumns(['action', 'status', 'bank_preview'])
                ->make(true);
        }

        $page = 'Supplier';
        $supplier_types = \App\Models\MasterData\Attribute::whereHas('group', function ($q) {
            $q->where('code', 'TYP_SUPPLIER');
        })->get();

        return view('pages.admin.logistics_lab.supplier.index', compact('page', 'supplier_types'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create suppliers')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'prefix' => 'nullable|string|max:10',
            'supplier_name' => 'required|string|max:255',
            'supplier_code' => 'required|string|max:255|unique:m_supplier,supplier_code',
            'supplier_type_id' => 'required|exists:m_attribute,id',
            'address' => 'required|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'contact_person' => 'nullable|string|max:255',
            'status' => 'required|in:Active,Inactive'
        ]);

        Supplier::create($request->all());

        return response()->json(['message' => 'Supplier berhasil ditambahkan']);
    }

    public function show(Supplier $supplier)
    {
        if (!auth()->user()->can('view suppliers')) {
            abort(403, 'Unauthorized action.');
        }

        return response()->json($supplier->load('type'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        if (!auth()->user()->can('edit suppliers')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'prefix' => 'nullable|string|max:10',
            'supplier_name' => 'required|string|max:255',
            'supplier_code' => 'required|string|max:255|unique:m_supplier,supplier_code,' . $supplier->id,
            'supplier_type_id' => 'required|exists:m_attribute,id',
            'address' => 'required|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'contact_person' => 'nullable|string|max:255',
            'status' => 'required|in:Active,Inactive'
        ]);

        $supplier->update($request->all());

        return response()->json(['message' => 'Supplier berhasil diperbarui']);
    }

    public function destroy(Supplier $supplier)
    {
        if (!auth()->user()->can('delete suppliers')) {
            abort(403, 'Unauthorized action.');
        }

        if ($supplier->rawMaterials()->count() > 0) {
            return response()->json(['message' => 'Tidak dapat menghapus supplier yang masih digunakan oleh bahan baku'], 422);
        }

        $supplier->delete();

        return response()->json(['message' => 'Supplier berhasil dihapus']);
    }

    public function downloadTemplate()
    {
        if (!auth()->user()->can('create suppliers')) {
            abort(403, 'Unauthorized action.');
        }

        $service = new SupplierImportService();
        return $service->downloadTemplate();
    }

    public function import(Request $request)
    {
        if (!auth()->user()->can('create suppliers')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $service = new SupplierImportService();
            $result = $service->import($request->file('import_file'));

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'success_count' => $result['success_count'],
                    'error_count' => $result['error_count']
                ]);
            }
            else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'errors' => $result['errors'],
                    'success_count' => $result['success_count'],
                    'error_count' => $result['error_count']
                ], 422);
            }
        }
        catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses file: ' . $e->getMessage()
            ], 500);
        }
    }
}