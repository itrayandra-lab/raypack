<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Company;
use App\Services\EmployeeImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class EmployeeController extends Controller
{
    protected $importService;

    public function __construct(EmployeeImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            if ($request->has('search') && !$request->has('columns')) {
                $user = auth()->user();
                $query = Employee::with(['division', 'company']);
                
                $activeCompanyId = session('active_company_id');
                if (!$activeCompanyId) {
                    $activeCompanyId = $user->getActiveCompanyId();
                }

                if ($activeCompanyId && $activeCompanyId !== 'all') {
                    $query->where('company_id', $activeCompanyId);
                }
                
                if ($request->search) {
                    $search = $request->search;
                    $query->where(function($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhere('employee_id', 'like', "%{$search}%");
                    });
                }
                
                if ($request->available_only) {
                    $query->whereDoesntHave('user');
                }
                
                $employees = $query->get();
                return response()->json(['data' => $employees]);
            }
            
            $user = auth()->user();
            $employees = Employee::with(['division', 'company', 'bankAccounts.bank:id,bank_name,bank_code'])
                ->select('m_employee.*');
            
            $activeCompanyId = session('active_company_id');
            if (!$activeCompanyId) {
                $activeCompanyId = $user->getActiveCompanyId();
            }

            if ($activeCompanyId && $activeCompanyId !== 'all') {
                $employees->where('company_id', $activeCompanyId);
            }
            
            return DataTables::of($employees)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit employees')) {
                        $signatureUrl = $row->signature ? getFile($row->signature) : '';
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-employee" 
                                data-id="'.$row->id.'" 
                                data-salutation="'.$row->salutation.'" 
                                data-employee_id="'.$row->employee_id.'" 
                                data-name="'.$row->name.'" 
                                data-division_id="'.$row->division_id.'" 
                                data-company_id="'.$row->company_id.'" 
                                data-phone="'.$row->phone.'" 
                                data-email="'.$row->email.'" 
                                data-join_date="'.($row->join_date ? $row->join_date->format('Y-m-d') : '').'" 
                                data-status="'.$row->status.'"
                                data-signature="'.$signatureUrl.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete employees')) {
                        $actions .= '
                            <form action="'.route('employees.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-employee">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit employees') && !auth()->user()->can('delete employees')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->editColumn('division_id', function($row) {
                    return $row->division ? $row->division->division_name : '-';
                })
                ->editColumn('company_id', function($row) {
                    return $row->company ? $row->company->nama : '-';
                })
                ->editColumn('join_date', function($row) {
                    return $row->join_date ? $row->join_date->format('d/m/Y') : '-';
                })
                ->editColumn('phone', function($row) {
                    return $row->phone ?? '-';
                })
                ->editColumn('email', function($row) {
                    return $row->email ?? '-';
                })
                ->addColumn('bank_preview', function($row) {
                    $accounts = $row->bankAccounts;
                    if ($accounts->isEmpty()) return '<span class="text-muted">-</span>';

                    $primary = $accounts->firstWhere('is_primary', true) ?? $accounts->first();
                    $bankName = $primary->bank ? $primary->bank->bank_code . ' - ' . $primary->bank->bank_name : '-';
                    $html = '<small><strong>' . e($bankName) . '</strong><br>' . e($primary->account_number) . '</small>';

                    $remaining = $accounts->count() - 1;
                    if ($remaining > 0) {
                        $html .= ' <span class="badge badge-default">+' . $remaining . '</span>';
                    }
                    return $html;
                })
                ->editColumn('status', function($row) {
                    $class = $row->status === 'Active' ? 'success' : ($row->status === 'Resigned' ? 'warning' : 'danger');
                    return '<span class="label label-'.$class.'">'.$row->status.'</span>';
                })
                ->filterColumn('employee_id', function($query, $keyword) {
                    $query->where('employee_id', 'like', "%{$keyword}%");
                })
                ->filterColumn('name', function($query, $keyword) {
                    $query->where('name', 'like', "%{$keyword}%");
                })
                ->filterColumn('division_id', function($query, $keyword) {
                    $query->whereHas('division', function($q) use ($keyword) {
                        $q->where('division_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('company_id', function($query, $keyword) {
                    $query->whereHas('company', function($q) use ($keyword) {
                        $q->where('nama', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['action', 'status', 'bank_preview'])
                ->make(true);
        }

        $page = 'Karyawan';
        $divisions = Division::all();
        $companies = Company::all();
        return view('pages.admin.master_data.employee.index', compact('page', 'divisions', 'companies'));
    }

    public function show(Employee $employee)
    {
        $employee->load(['division', 'company']);
        return response()->json($employee);
    }

    public function store(Request $request)
    {
        $request->validate([
            'salutation' => 'nullable|string|max:255',
            'employee_id' => 'required|string|max:255|unique:m_employee,employee_id',
            'name' => 'required|string|max:255',
            'division_id' => 'required|exists:m_division,id',
            'company_id' => 'required|exists:m_company,id',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'join_date' => 'nullable|date',
            'status' => 'required|in:Active,Resigned,Terminated',
            'signature' => 'nullable|image|mimes:jpeg,png,jpg|max:10240'
        ]);

        $data = $request->except('signature');
        if ($request->hasFile('signature')) {
            $path = FileHelper::saveFile($request->file('signature'), 'signatures', 'signature_' . $request->employee_id);
            $data['signature'] = 'storage/' . $path;
        }

        Employee::create($data);

        return response()->json(['message' => 'Karyawan berhasil ditambahkan']);
    }

    public function update(Request $request, Employee $employee)
    {
        $request->validate([
            'salutation' => 'nullable|string|max:255',
            'employee_id' => 'required|string|max:255|unique:m_employee,employee_id,' . $employee->id,
            'name' => 'required|string|max:255',
            'division_id' => 'required|exists:m_division,id',
            'company_id' => 'required|exists:m_company,id',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'join_date' => 'nullable|date',
            'status' => 'required|in:Active,Resigned,Terminated',
            'signature' => 'nullable|image|mimes:jpeg,png,jpg|max:10240'
        ]);

        $data = $request->except('signature');
        if ($request->hasFile('signature')) {
            if ($employee->signature) {
                FileHelper::deleteFile($employee->signature);
            }
            $path = FileHelper::saveFile($request->file('signature'), 'signatures', 'signature_' . $employee->employee_id);
            $data['signature'] = 'storage/' . $path;
        }

        $employee->update($data);

        return response()->json(['message' => 'Karyawan berhasil diperbarui']);
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();

        return response()->json(['message' => 'Karyawan berhasil dihapus']);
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
