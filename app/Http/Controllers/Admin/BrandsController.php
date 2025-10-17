<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brands;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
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
            $query = Brands::select(['id', 'name', 'created_at', 'updated_at', 'last_user_id']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit brands')
                        ? '<button class="btn btn-xs btn-primary edit-brands" 
                            data-id="' . $row->id . '" 
                            data-name="' . $row->name . '"> 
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

        return view('pages.admin.brands.index')->with('page', 'Brands');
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
        ]);

        $brands = Brands::create([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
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
        return response()->json($brands);
    }

    /**
     * Update the specified brands in storage.
     */
    public function update(Request $request, $id)
    {
        $brands = Brands::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100|unique:brands,name,' . $id,
        ]);

        $brands->update([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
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
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname())
                        ->getActiveSheet();
            $rows = $sheet->toArray();   // [ [id, name], ... ]
            array_shift($rows);          // drop header

            foreach ($rows as $row) {
                $rawId   = $row[0] ?? null;   // Excel col A: id (optional)
                $rawName = $row[1] ?? null;   // Excel col B: name (required)

                if (empty($rawName)) continue;

                $name = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $rawName)));
                $id   = ($rawId === null || $rawId === '') ? null : (int) $rawId;

                if (!is_null($id)) {
                    // If an ID is provided: upsert by ID
                    Brands::updateOrCreate(
                        ['id' => $id],
                        [
                            'name' => $name,
                            'last_user_id' => optional($request->user())->getAuthIdentifier(),
                        ]
                    );
                } else {
                    // No ID provided: create by unique name
                    Brands::firstOrCreate(
                        ['name' => $name],
                        ['last_user_id' => optional($request->user())->getAuthIdentifier()]
                    );
                }
            }

            return response()->json(['success' => true, 'message' => 'Data brands berhasil diimpor']);
        } catch (\Throwable $e) {
            \Log::error('Import error: '.$e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengimpor: '.$e->getMessage(),
            ], 500);
        }
    }

}