<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\CompanyImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class CompanyController extends Controller
{
    protected $importService;

    public function __construct(CompanyImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $companies = Company::select(['id', 'nama', 'code', 'address', 'npwp', 'phone', 'email', 'logo_path']);
            
            return DataTables::of($companies)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit companies')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-company" 
                                data-id="'.$row->id.'" 
                                data-nama="'.$row->nama.'" 
                                data-code="'.$row->code.'" 
                                data-address="'.$row->address.'" 
                                data-npwp="'.$row->npwp.'" 
                                data-phone="'.$row->phone.'" 
                                data-email="'.$row->email.'" 
                                data-logo="'.$row->logo_path.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete companies')) {
                        $actions .= '
                            <form action="'.route('companies.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-company">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit companies') && !auth()->user()->can('delete companies')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->editColumn('address', function($row) {
                    return Str::limit($row->address, 50);
                })
                ->editColumn('npwp', function($row) {
                    return $row->npwp ?? '-';
                })
                ->editColumn('phone', function($row) {
                    return $row->phone ?? '-';
                })
                ->editColumn('email', function($row) {
                    return $row->email ?? '-';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Perusahaan';
        return view('pages.admin.master_data.company.index', compact('page'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:m_company,code',
            'address' => 'required|string',
            'npwp' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $data = $request->only(['nama', 'code', 'address', 'npwp', 'phone', 'email']);

        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('logos', 'public');
            $data['logo_path'] = $logoPath;
        }

        Company::create($data);

        return response()->json(['message' => 'Perusahaan berhasil ditambahkan']);
    }

    public function update(Request $request, Company $company)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:m_company,code,' . $company->id,
            'address' => 'required|string',
            'npwp' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $data = $request->only(['nama', 'code', 'address', 'npwp', 'phone', 'email']);

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            
            $logoPath = $request->file('logo')->store('logos', 'public');
            $data['logo_path'] = $logoPath;
        }

        $company->update($data);

        return response()->json(['message' => 'Perusahaan berhasil diperbarui']);
    }

    public function destroy(Company $company)
    {
        if ($company->logo_path) {
            Storage::disk('public')->delete($company->logo_path);
        }

        $company->delete();

        return response()->json(['message' => 'Perusahaan berhasil dihapus']);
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
