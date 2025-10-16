<?php

namespace App\Http\Controllers\Admin;

use App\Models\Supplier;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class SupplierController extends Controller
{
    /**
     * Display a listing of suppliers.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Supplier::select(['id', 'supplier_type', 'name', 'type', 'phone', 'email', 'address', 'code', 'created_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->editColumn('supplier_type', fn ($row) => ucfirst(str_replace('_', ' ', $row->supplier_type)))
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit supplier')
                        ? '<button class="btn btn-xs btn-primary edit-supplier" 
                            data-id="' . $row->id . '" 
                            data-supplier_type="' . $row->supplier_type . '" 
                            data-name="' . $row->name . '" 
                            data-type="' . $row->type . '" 
                            data-phone="' . $row->phone . '" 
                            data-email="' . $row->email . '" 
                            data-address="' . $row->address . '" 
                            data-code="' . $row->code . '">
                            <i class="fa fa-edit"></i>
                          </button>'
                        : '';
                    $deleteButton = auth()->user()->hasPermissionTo('delete supplier')
                        ? '<form action="' . route('supplier.destroy', $row->id) . '" method="POST" class="delete-form d-inline">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="btn btn-xs btn-danger delete-supplier"><i class="fa fa-trash"></i></button>
                          </form>'
                        : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.suppliers.index')->with('page', 'Supplier');
    }

    /**
     * Store a newly created supplier in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'supplier_type' => 'required|in:raw_material,packaging',
            'name' => 'required|string|max:255',
            'type' => 'required|in:internal,external',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'code' => 'required|string|max:50|unique:suppliers,code',
        ]);

        $supplier = Supplier::create([
            'supplier_type' => $request->supplier_type,
            'name' => $request->name,
            'type' => $request->type,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'code' => $request->code,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Supplier berhasil dibuat',
        ]);
    }

    /**
     * Show the form for editing the specified supplier.
     */
    public function edit($id)
    {
        $supplier = Supplier::findOrFail($id);
        return response()->json($supplier);
    }

    /**
     * Update the specified supplier in storage.
     */
    public function update(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $request->validate([
            'supplier_type' => 'required|in:raw_material,packaging',
            'name' => 'required|string|max:255',
            'type' => 'required|in:internal,external',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'code' => 'required|string|max:50|unique:suppliers,code,' . $id,
        ]);

        $supplier->update([
            'supplier_type' => $request->supplier_type,
            'name' => $request->name,
            'type' => $request->type,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'code' => $request->code,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Supplier berhasil diperbarui',
        ]);
    }

    /**
     * Remove the specified supplier from storage.
     */
    public function destroy(Supplier $supplier)
    {
        $supplier->delete();
        return response()->json([
            'success' => true,
            'message' => 'Supplier berhasil dihapus',
        ]);
    }

    /**
     * Import suppliers from Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ]);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            // Skip header row
            unset($rows[0]);

            foreach ($rows as $row) {
                if (!empty($row[0]) && !empty($row[1]) && !empty($row[2]) && !empty($row[6])) {
                    // Validate enum values
                    $supplier_type = in_array($row[0], ['raw_material', 'packaging']) ? $row[0] : null;
                    $type = in_array($row[2], ['internal', 'external']) ? $row[2] : null;

                    if ($supplier_type && $type) {
                        Supplier::create([
                            'supplier_type' => $supplier_type,
                            'name' => trim($row[1]),
                            'type' => $type,
                            'phone' => !empty($row[3]) ? trim($row[3]) : null,
                            'email' => !empty($row[4]) ? trim($row[4]) : null,
                            'address' => !empty($row[5]) ? trim($row[5]) : null,
                            'code' => trim($row[6]),
                        ]);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Data supplier berhasil diimpor',
            ]);
        } catch (\Exception $e) {
            Log::error('Import error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengimpor: ' . $e->getMessage(),
            ], 500);
        }
    }
}