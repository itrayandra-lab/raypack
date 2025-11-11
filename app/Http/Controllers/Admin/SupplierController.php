<?php

namespace App\Http\Controllers\Admin;

use App\Models\Supplier;
use App\Helpers\EmailHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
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
            $query = Supplier::select(['id','prefix', 'code', 'name', 'supplier_type', 'phone', 'email', 'address']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('code', function ($row) {
                    return '<a href="#" class="show-supplier text-primary font-weight-bold" data-id="'.$row->id.'">#'.$row->code.'</a>';
                })
                ->editColumn('name', function ($row) {
                    return $row->prefix ? $row->prefix . ' ' . $row->name : $row->name;
                })
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit supplier')
                        ? '<button class="btn btn-xs btn-primary edit-supplier" 
                            data-id="' . $row->id . '" 
                            data-code="' . $row->code . '"
                            data-supplier_type="' . $row->supplier_type . '" 
                            data-prefix="' . $row->prefix . '" 
                            data-name="' . $row->name . '" 
                            data-phone="' . $row->phone . '" 
                            data-email="' . $row->email . '" 
                            data-address="' . $row->address . '">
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
                ->rawColumns(['action', 'code'])
                ->make(true);
        }

        return view('pages.admin.master_data.suppliers.index')->with('page', 'Supplier');
    }

    /**
     * Return supplier names for autocomplete.
     */
    public function autocomplete(Request $request)
    {
        $term = strtoupper(trim(preg_replace('/\s+/', ' ', $request->input('term'))));
        $suppliers = Supplier::where('name', 'LIKE', "%{$term}%")
            ->pluck('name')
            ->map(fn($name) => ['label' => $name, 'value' => $name])
            ->toArray();

        return response()->json($suppliers);
    }

    /**
     * Store a newly created supplier in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:suppliers,code',
            'supplier_type' => 'required|in:raw_material,packaging,both',
            'name' => 'required|string|max:255|unique:suppliers,name',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        $supplier = Supplier::create([
            'prefix' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->prefix))),
            'code' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->code))),
            'supplier_type' => $request->supplier_type,
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'type' => 'external',
            'phone' => $request->phone ? trim(preg_replace('/\s+/', ' ', $request->phone)) : null,
            'email' => $request->email ? trim(preg_replace('/\s+/', ' ', $request->email)) : null,
            'address' => $request->address ? trim(preg_replace('/\s+/', ' ', $request->address)) : null,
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
            'code' => 'required|string|max:50|unique:suppliers,code,' . $id,
            'supplier_type' => 'required|in:raw_material,packaging,both',
            'name' => 'required|string|max:255|unique:suppliers,name,' . $id,
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        $supplier->update([
            'prefix' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->prefix))),
            'code' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->code))),
            'supplier_type' => $request->supplier_type,
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'type' => 'external',
            'phone' => $request->phone ? trim(preg_replace('/\s+/', ' ', $request->phone)) : null,
            'email' => $request->email ? trim(preg_replace('/\s+/', ' ', $request->email)) : null,
            'address' => $request->address ? trim(preg_replace('/\s+/', ' ', $request->address)) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Supplier berhasil diperbarui',
        ]);
    }

    public function show($id)
    {
        $supplier = Supplier::findOrFail($id);
        return response()->json([
            'id' => $supplier->id,
            'prefix' => $supplier->prefix,
            'code' => $supplier->code,
            'supplier_type' => $supplier->supplier_type,
            'name' => $supplier->name,
            'phone' => $supplier->phone,
            'email' => $supplier->email,
            'address' => $supplier->address,
            'type' => $supplier->type,
        ]);
    }

    /**
     * Remove the specified supplier from storage.
     */
    public function destroy($id)
    {
        $supplier = Supplier::find($id);
        $supplier->delete();
        return response()->json([
            'success' => true,
            'message' => 'Supplier berhasil dihapus',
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
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            if (!empty($rows)) {
                unset($rows[0]);
            }

            $imported = 0;
            $updated = 0;
            $skipped = 0;
            $errors = [];

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;

                if (empty(array_filter($row, fn($cell) => trim($cell) !== ''))) {
                    continue;
                }

                $supplierType = strtolower(trim($row[1] ?? ''));
                $prefix       = trim($row[2] ?? '');
                $name         = strtoupper(trim(preg_replace('/\s+/', ' ', $row[3] ?? '')));
                $type         = strtolower(trim($row[4] ?? 'external'));
                $rawPhone     = trim(preg_replace('/\s+/', ' ', $row[5] ?? ''));
                $email        = trim(strtolower($row[6] ?? ''));
                $address      = trim($row[7] ?? '');
                $code         = strtoupper(trim(preg_replace('/\s+/', ' ', $row[8] ?? '')));

                if (empty($supplierType) || empty($name) || empty($code)) {
                    $errors[] = "Baris $rowNumber: Kolom Supplier Type, Name, dan Code wajib diisi.";
                    $skipped++;
                    continue;
                }

                $validSupplierTypes = ['raw_material', 'packaging', 'both'];
                if (!in_array($supplierType, $validSupplierTypes)) {
                    $errors[] = "Baris $rowNumber: Supplier Type tidak valid (gunakan: raw_material, packaging, both).";
                    $skipped++;
                    continue;
                }

                $validTypes = ['internal', 'external'];
                if (!in_array($type, $validTypes)) {
                    $type = 'external';
                }

                $email = !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;

                $phone = !empty($rawPhone) ? preg_replace('/[+\-\s]+/', '', $rawPhone) : null;
                $phone = !empty($phone) ? substr($phone, 0, 20) : null;

                $existingByCode = Supplier::where('code', $code)->first();
                $existingByName = Supplier::where('name', $name)->first();

                if ($existingByCode) {
                    $existingByCode->update([
                        'supplier_type' => $supplierType,
                        'prefix'        => !empty($prefix) ? $prefix : null,
                        'name'          => $name,
                        'type'          => $type,
                        'phone'         => $phone,
                        'email'         => $email,
                        'address'       => !empty($address) ? $address : null,
                        'updated_at'    => now(),
                    ]);
                    $updated++;
                    continue;
                }

                if ($existingByName) {
                    $existingByName->update([
                        'supplier_type' => $supplierType,
                        'prefix'        => !empty($prefix) ? $prefix : null,
                        'name'          => $name,
                        'type'          => $type,
                        'code'          => $code,
                        'phone'         => $phone,
                        'email'         => $email,
                        'address'       => !empty($address) ? $address : null,
                        'updated_at'    => now(),
                    ]);
                    $updated++;
                    continue;
                }

                if (Supplier::where('code', $code)->exists()) {
                    $errors[] = "Baris $rowNumber: Code '$code' sudah ada (konflik).";
                    $skipped++;
                    continue;
                }

                Supplier::create([
                    'supplier_type' => $supplierType,
                    'prefix'        => !empty($prefix) ? $prefix : null,
                    'name'          => $name,
                    'type'          => $type,
                    'code'          => $code,
                    'phone'         => $phone,
                    'email'         => $email,
                    'address'       => !empty($address) ? $address : null,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                $imported++;
            }

            $message = "Import selesai: {$imported} ditambahkan, {$updated} diperbarui.";
            if ($skipped > 0) {
                $message .= " {$skipped} baris dilewati.";
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'errors'  => $errors,
            ]);

        } catch (\Exception $e) {
            Log::error('Import supplier gagal', [
                'file' => $request->file('file')->getClientOriginalName(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimpor: ' . $e->getMessage(),
            ], 500);
        }
    }
}