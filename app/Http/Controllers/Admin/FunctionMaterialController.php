<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\FunctionMaterial;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class FunctionMaterialController extends Controller
{
    /**
     * Display a listing of function materials.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = FunctionMaterial::select(['id', 'name', 'created_at']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('created_at', fn ($row) => $row->created_at->translatedFormat('d F Y H:i'))
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit funcmaterial')
                        ? '<button class="btn btn-xs btn-primary edit-function-material" data-id="' . $row->id . '" data-name="' . $row->name . '"><i class="fa fa-edit"></i></button>'
                        : '';
                    $deleteButton = auth()->user()->hasPermissionTo('delete funcmaterial')
                        ? '<form action="' . route('funcmaterial.destroy', $row->id) . '" method="POST" class="delete-form d-inline">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="btn btn-xs btn-danger delete-function-material"><i class="fa fa-trash"></i></button>
                          </form>'
                        : '';
                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.function_materials.index')->with('page', 'Fungsi BB');
    }

    /**
     * Store a newly created function material in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $functionMaterial = FunctionMaterial::create([
            'name' => $request->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fungsi BB berhasil dibuat',
        ]);
    }

    /**
     * Update the specified function material in storage.
     */
    public function update(Request $request, $id)
    {
        $functionMaterial = FunctionMaterial::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $functionMaterial->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fungsi BB berhasil diperbarui',
        ]);
    }

    /**
     * Remove the specified function material from storage.
     */
    public function destroy($id)
    {
        $functionMaterial = FunctionMaterial::findOrFail($id);
        $functionMaterial->delete();
        return response()->json([
            'success' => true,
            'message' => 'Fungsi BB berhasil dihapus',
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
                    FunctionMaterial::create([
                        'name' => trim($row[0]),
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Data fungsi BB berhasil diimpor',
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