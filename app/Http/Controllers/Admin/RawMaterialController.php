<?php

namespace App\Http\Controllers\Admin;

use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class RawMaterialController extends Controller
{
    /**
     * Display a listing of raw materials.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = RawMaterial::select(['id', 'name', 'code', 'created_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit material')
                        ? '<button class="btn btn-xs btn-primary edit-raw-material" data-id="' . $row->id . '" data-name="' . $row->name . '" data-code="' . $row->code . '"><i class="fa fa-edit"></i></button>'
                        : '';
                    $deleteButton = auth()->user()->hasPermissionTo('delete material')
                        ? '<form action="' . route('material.destroy', $row->id) . '" method="POST" class="delete-form d-inline">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="btn btn-xs btn-danger delete-raw-material"><i class="fa fa-trash"></i></button>
                          </form>'
                        : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.raw_materials.index')->with('page', 'Material');
    }

    /**
     * Store a newly created raw material in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $lastRawMaterial = RawMaterial::orderBy('id', 'desc')->first();
        $nextNumber = $lastRawMaterial ? (int) substr($lastRawMaterial->code, 1) + 1 : 1;
        $code = 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        $rawMaterial = RawMaterial::create([
            'name' => $request->name,
            'code' => $code,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil dibuat dengan kode ' . $code,
        ]);
    }

    /**
     * Update the specified raw material in storage.
     */
    public function update(Request $request, $id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $rawMaterial->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil diperbarui',
        ]);
    }

    /**
     * Remove the specified raw material from storage.
     */
    public function destroy(Request $request, $id)
    {
        $rawMaterial = RawMaterial::findOrFail($id);
        $rawMaterial->delete();
        return response()->json([
            'success' => true,
            'message' => 'Bahan baku berhasil dihapus',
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

            unset($rows[0]);

            foreach ($rows as $row) {
                if (!empty($row[0])) {
                    $lastRawMaterial = RawMaterial::orderBy('id', 'desc')->first();
                    $nextNumber = $lastRawMaterial ? (int) substr($lastRawMaterial->code, 1) + 1 : 1;
                    $code = 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

                    RawMaterial::create([
                        'name' => trim($row[0]),
                        'code' => $code,
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Data bahan baku berhasil diimpor',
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