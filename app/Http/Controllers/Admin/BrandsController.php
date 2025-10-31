<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\Customer; // Tambahkan
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class BrandsController extends Controller
{
    /**
     * Display a listing of brands.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Brands::with('customer')
                ->select(['id', 'name', 'code', 'customer_id', 'created_at', 'updated_at', 'last_user_id']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->editColumn('customer_id', fn ($row) => $row->customer?->name 
                    ? $row->customer?->prefix . ' ' . $row->customer?->name 
                    : '-'
                )->filter(function($query) use ($request) {
                    if ($request->search['value']) {
                        $search = $request->search['value'];
                        $query->where(function($q) use ($search) {
                            $q->where('brands.name', 'like', "%{$search}%")
                            ->orWhere('brands.code', 'like', "%{$search}%")
                            ->orWhereHas('customer', function($c) use ($search) {
                                $c->where('name', 'like', "%{$search}%")
                                    ->orWhere('prefix', 'like', "%{$search}%");
                            });
                        });
                    }
                })

                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit brands')
                        ? '<button class="btn btn-xs btn-primary edit-brands" 
                            data-id="' . $row->id . '" 
                            data-name="' . $row->name . '"
                            data-code="' . $row->code . '"
                            data-customer-id="' . $row->customer_id . '"> 
                            <i class="fa fa-edit"></i>
                        </button>'
                        : '';
                    $deleteButton = auth()->user()->hasPermissionTo('delete brands')
                        ? '<form action="' . route('brands.destroy', $row->id) . '" method="POST" class="delete-form d-inline">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="btn btn-xs btn-danger delete-brands"><i class="fa fa-trash"></i></button>
                        </form>'
                        : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.brands.index')->with('page', 'Brands');
    }

    /**
     * Return brands names for autocomplete.
     */
    public function autocomplete(Request $request)
    {
        $term = strtoupper(trim(preg_replace('/\s+/', ' ', $request->input('term'))));
        $brands = Brands::where('name', 'LIKE', "%{$term}%")
            ->pluck('name')
            ->map(fn($name) => ['label' => $name, 'value' => $name])
            ->toArray();

        return response()->json($brands);
    }

    /**
     * Store a newly created brands in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:brands,name',
            'code' => 'required|string|max:20|unique:brands,code',
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        $brands = Brands::create([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'code' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->code))),
            'customer_id' => $request->customer_id,
            'last_user_id' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Brands berhasil dibuat',
        ]);
    }

    /**
     * Show the form for editing the specified brands.
     */
    public function edit($id)
    {
        $brands = Brands::findOrFail($id);
        return response()->json([
            'id' => $brands->id,
            'name' => $brands->name,
            'code' => $brands->code,
            'customer_id' => $brands->customer_id,
        ]);
    }

    /**
     * Update the specified brands in storage.
     */
    public function update(Request $request, $id)
    {
        $brands = Brands::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100|unique:brands,name,' . $id,
            'code' => 'required|string|max:20|unique:brands,code,' . $id,
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        $brands->update([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'code' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->code))),
            'customer_id' => $request->customer_id,
            'last_user_id' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Brands berhasil diperbarui',
        ]);
    }

    /**
     * Remove the specified brands from storage.
     */
    public function destroy(Brands $brands)
    {
        $brands->delete();
        return response()->json([
            'success' => true,
            'message' => 'Brands berhasil dihapus',
        ]);
    }

    /**
     * Import brands from Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ]);

        try {
            $file = $request->file('file');
            $sheet = IOFactory::load($file->getPathname())->getActiveSheet();
            $rows = $sheet->toArray();
            array_shift($rows); 

            foreach ($rows as $row) {
                $rawId = $row[0] ?? null;
                $rawName = $row[1] ?? null; 
                $rawCode = $row[2] ?? null; 
                $rawCustomerId = $row[3] ?? null; 

                if (empty($rawName) || empty($rawCode)) continue;

                $name = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $rawName)));
                $code = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $rawCode)));
                $customerId = !empty($rawCustomerId) ? (int) $rawCustomerId : null;
                $id = ($rawId === null || $rawId === '') ? null : (int) $rawId;

                if (!is_null($id)) {
                    Brands::updateOrCreate(
                        ['id' => $id],
                        [
                            'name' => $name,
                            'code' => $code,
                            'customer_id' => $customerId,
                            'last_user_id' => auth()->id(),
                        ]
                    );
                } else {
                    Brands::updateOrCreate(
                        ['code' => $code], 
                        [
                            'name' => $name,
                            'customer_id' => $customerId,
                            'last_user_id' => auth()->id(),
                        ]
                    );
                }
            }

            return response()->json(['success' => true, 'message' => 'Data brands berhasil diimpor']);
        } catch (\Throwable $e) {
            Log::error('Import error: '.$e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengimpor: '.$e->getMessage(),
            ], 500);
        }
    }

    public function customers(Request $request)
    {
        $term = $request->get('q', '');
        $customers = Customer::where('name', 'LIKE', "%{$term}%")
            ->select('id', 'name')
            ->limit(50)
            ->get()
            ->map(fn($c) => ['id' => $c->id, 'text' => $c->name]);

        return response()->json($customers);
    }

    public function getByCustomer($customer_id)
    {
        $brands = Brands::where('customer_id', $customer_id)
            ->select('id', DB::raw("CONCAT(IFNULL(code, ''), ' | ', name) AS full_name"))
            ->get()
            ->pluck('full_name', 'id')
            ->toArray();

        return response()->json($brands);
    }
}