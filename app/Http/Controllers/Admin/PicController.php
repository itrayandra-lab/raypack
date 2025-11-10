<?php

namespace App\Http\Controllers\Admin;

use App\Models\Pic;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class PicController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Pic::select(['id', 'greeting', 'name', 'email']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('name', function ($row) {
                    return $row->greeting ? $row->greeting.' '.$row->name : $row->name;
                })
                ->filterColumn('name', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere(DB::raw("CONCAT(greeting, ' ', name)"), 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('action', function ($row) {
                    $editBtn = auth()->user()->hasPermissionTo('edit pic')
                        ? '<button class="btn btn-xs btn-primary edit-pic"
                                data-id="'.$row->id.'"
                                data-greeting="'.$row->greeting.'"
                                data-name="'.$row->name.'"
                                data-email="'.$row->email.'">
                                <i class="fa fa-edit"></i>
                        </button>'
                        : '';

                    $deleteBtn = auth()->user()->hasPermissionTo('delete pic')
                        ? '<form action="'.route('pic.destroy', $row->id).'" method="POST" class="delete-form d-inline">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger delete-pic">
                                    <i class="fa fa-trash"></i>
                                </button>
                        </form>'
                        : '';

                    return '<div class="action-buttons">'.$editBtn.' '.$deleteBtn.'</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('pages.admin.master_data.pic.index', ['page' => 'PIC']);
    }

    /** Autocomplete for name (duplicate check) */
    public function autocomplete(Request $request)
    {
        $term = strtoupper(trim(preg_replace('/\s+/', ' ', $request->input('term'))));
        $pics = Pic::where('name', 'LIKE', "%{$term}%")
            ->pluck('name')
            ->map(fn($name) => ['label' => $name, 'value' => $name])
            ->toArray();

        return response()->json($pics);
    }

    /** Store new PIC */
    public function store(Request $request)
    {   
        $request->validate([
            'greeting' => 'required|string|max:50',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pics', 'name')->whereNull('deleted_at'),
            ],
            'email' => 'nullable|email|max:255',
        ]);

        Pic::create([
            'greeting' => $request->greeting,
            'name'     => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'email'    => $request->email ? strtoupper(trim($request->email)) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'PIC created successfully'
        ]);
    }

    /** Return single PIC for edit modal */
    public function edit($id)
    {
        $pic = Pic::findOrFail($id);
        return response()->json([
            'id'       => $pic->id,
            'greeting' => $pic->greeting,
            'name'     => $pic->name,
            'email'    => $pic->email,
        ]);
    }

    /** Update PIC */
    public function update(Request $request, $id)
    {
        $pic = Pic::findOrFail($id);

        $request->validate([
            'greeting' => 'required|string|max:50',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pics', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'email' => 'nullable|email|max:255',
        ]);

        $pic->update([
            'greeting' => $request->greeting,
            'name'     => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'email'    => $request->email ? strtoupper(trim($request->email)) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'PIC updated successfully'
        ]);
    }

    /** Delete PIC */
    public function destroy($id)
    {
        $pic = Pic::findOrFail($id);
        $pic->delete();

        return response()->json(['success' => true, 'message' => 'PIC deleted successfully']);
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

                $name = strtoupper(trim(preg_replace('/\s+/', ' ', $row[1])));
                if (Pic::where('name', $name)->exists()) {
                    continue;
                }

                Pic::create([
                    'greeting' => $row[0],
                    'name'     => $name,
                    'email'    => !empty($row[2]) ? strtoupper(trim($row[2])) : null,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'PIC data imported successfully']);
        } catch (\Exception $e) {
            Log::error('Import error: '.$e->getMessage());
            return response()->json(['success' => false, 'message' => 'Import failed: '.$e->getMessage()], 500);
        }
    }
}