<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\DivisionImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DivisionController extends Controller
{
    protected $importService;

    public function __construct(DivisionImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $divisions = Division::select(['id', 'division_name', 'code_div']);
            
            return DataTables::of($divisions)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit divisions')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-division" 
                                data-id="'.$row->id.'" 
                                data-division_name="'.$row->division_name.'" 
                                data-code_div="'.$row->code_div.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete divisions')) {
                        $actions .= '
                            <form action="'.route('divisions.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-division">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit divisions') && !auth()->user()->can('delete divisions')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Divisi';
        return view('pages.admin.master_data.division.index', compact('page'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'division_name' => 'required|string|max:255',
            'code_div' => 'required|string|max:10|unique:m_division,code_div'
        ]);

        Division::create($request->only(['division_name', 'code_div']));

        return response()->json(['message' => 'Divisi berhasil ditambahkan']);
    }

    public function update(Request $request, Division $division)
    {
        $request->validate([
            'division_name' => 'required|string|max:255',
            'code_div' => 'required|string|max:10|unique:m_division,code_div,' . $division->id
        ]);

        $division->update($request->only(['division_name', 'code_div']));

        return response()->json(['message' => 'Divisi berhasil diperbarui']);
    }

    public function destroy(Division $division)
    {
        $division->delete();

        return response()->json(['message' => 'Divisi berhasil dihapus']);
    }

    public function downloadTemplate()
    {
        return $this->importService->downloadTemplate();
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls|max:5120'
        ]);

        $validation = $this->importService->validateFile($request->file('import_file'));
        
        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'message' => $validation['message']
            ], 422);
        }

        $result = $this->importService->processImport($request->file('import_file'));

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => $result['data']
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $result['message']
            ], 422);
        }
    }

    public function getImportInstructions()
    {
        return response()->json([
            'instructions' => $this->importService->getImportInstructions()
        ]);
    }
}
