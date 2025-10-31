<?php

namespace App\Http\Controllers\Admin;

use App\Models\Packagings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class PackagingsController extends Controller
{
    /** List Packagings */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Packagings::select(['id', 'name', 'type', 'deleted_at'])->withTrashed();

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $buttons = '';

                    if (auth()->user()->hasPermissionTo('edit packagings')) {
                        $buttons .= '<button class="btn btn-xs btn-primary edit-packaging"
                                        data-id="'.$row->id.'"
                                        data-name="'.$row->name.'"
                                        data-type="'.$row->type.'">
                                        <i class="fa fa-edit"></i>
                                    </button> ';
                    }

                    if (auth()->user()->hasPermissionTo('delete packagings')) {
                        if ($row->deleted_at === null) {
                            $buttons .= '<form action="'.route('packagings.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                            '.csrf_field().'
                                            '.method_field('DELETE').'
                                            <button type="submit" class="btn btn-xs btn-danger delete-packaging">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>';
                        } else {
                            $buttons .= '<button class="btn btn-xs btn-success restore-packaging"
                                                data-id="'.$row->id.'">
                                                <i class="fa fa-undo"></i>
                                            </button>';
                        }
                    }

                    return '<div class="action-buttons">'.$buttons.'</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.packagings.index', ['page' => 'Kemasan Produk']);
    }


    /** Autocomplete for name (duplicate check) */
    public function autocomplete(Request $request)
    {
        $term = strtoupper(trim(preg_replace('/\s+/', ' ', $request->input('term'))));
        $packagings = Packagings::where('name', 'LIKE', "%{$term}%")
            ->pluck('name')
            ->map(fn($name) => ['label' => $name, 'value' => $name])
            ->toArray();

        return response()->json($packagings);
    }

    /** Store new Packaging */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:packagings,name',
            'type' => 'required|in:primary,secondary',
        ]);

        Packagings::create([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'type' => $request->type,
        ]);

        return response()->json(['success' => true, 'message' => 'Packaging created successfully']);
    }

    /** Return single Packaging for edit modal */
    public function edit($id)
    {
        $packaging = Packagings::withTrashed()->findOrFail($id);
        return response()->json([
            'id'   => $packaging->id,
            'name' => $packaging->name,
            'type' => $packaging->type,
        ]);
    }

    /** Update Packaging */
    public function update(Request $request, $id)
    {
        $packaging = Packagings::withTrashed()->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:packagings,name,'.$id,
            'type' => 'required|in:primary,secondary',
        ]);

        $packaging->update([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'type' => $request->type,
        ]);

        return response()->json(['success' => true, 'message' => 'Packaging updated successfully']);
    }

    /** Delete Packaging (Soft Delete) */
    public function destroy($id)
    {
        $packaging = Packagings::findOrFail($id);
        Log::info("Deleting packaging with ID: {$packaging}");
        $packaging->delete();

        return response()->json(['success' => true, 'message' => 'Packaging deleted successfully']);
    }

    /** Restore Packaging */
    public function restore($id)
    {
        $packaging = Packagings::withTrashed()->findOrFail($id);
        $packaging->restore();

        return response()->json(['success' => true, 'message' => 'Packaging restored successfully']);
    }

    /** Import from Excel */
    public function import(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls|max:2048']);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $rows = $spreadsheet->getActiveSheet()->toArray();

            unset($rows[0]); 

            foreach ($rows as $row) {
                if (empty($row[0]) || empty($row[1])) {
                    continue; 
                }

                $name = strtoupper(trim(preg_replace('/\s+/', ' ', $row[0])));
                $type = strtolower(trim($row[1]));
                if (!in_array($type, ['primary', 'secondary'])) {
                    continue; 
                }

                if (Packagings::where('name', $name)->exists()) {
                    continue; 
                }

                Packagings::create([
                    'name' => $name,
                    'type' => $type,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Packaging data imported successfully']);
        } catch (\Exception $e) {
            Log::error('Import error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Import failed: ' . $e->getMessage()], 500);
        }
    }
}