<?php

namespace App\Http\Controllers\Admin\MasterData;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Division;
use App\Models\Company;
use App\Models\BankAccount;
use App\Services\EmployeeImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            $employees = Employee::with(['division', 'company'])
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
                        $actions .= '
                            <a href="'.route('employees.edit', $row->id).'" class="btn btn-warning btn-xs" title="Edit">
                                <i class="fa fa-edit"></i>
                            </a>';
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
                ->editColumn('end_date', function($row) {
                    if (!$row->end_date) {
                        return '-';
                    }
                    $formatted = $row->end_date->format('d/m/Y');
                    $daysLeft = $row->end_date->diffInDays(\Carbon\Carbon::today(), false);

                    if ($daysLeft < 0 && $row->status === 'Active') {
                        return $formatted . ' <span class="label label-danger">Terlambat ' . abs($daysLeft) . ' hari</span>';
                    }

                    if ($daysLeft <= 7 && $row->status === 'Active') {
                        return $formatted . ' <span class="label label-danger">' . $daysLeft . ' hari lagi</span>';
                    }

                    if ($daysLeft <= 30 && $row->status === 'Active') {
                        return $formatted . ' <span class="label label-warning">' . $daysLeft . ' hari lagi</span>';
                    }

                    return $formatted;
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
                ->rawColumns(['action', 'status', 'end_date'])
                ->make(true);
        }

        $page = 'Karyawan';
        $divisions = Division::all();
        $companies = Company::all();
        return view('pages.admin.master_data.employee.index', compact('page', 'divisions', 'companies'));
    }

    public function create()
    {
        $page = 'Tambah Karyawan';
        $divisions = Division::all();
        $companies = Company::all();
        return view('pages.admin.master_data.employee.create', compact('page', 'divisions', 'companies'));
    }

    public function edit(Employee $employee)
    {
        $page = 'Edit Karyawan';
        $divisions = Division::all();
        $companies = Company::all();
        return view('pages.admin.master_data.employee.edit', compact('page', 'divisions', 'companies', 'employee'));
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
            'end_date' => 'nullable|date',
            'status' => 'required|in:Active,Resigned,Terminated',
            'no_ktp' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:255',
            'bpjs_tk' => 'nullable|string|max:255',
            'bpjs_kes' => 'nullable|string|max:255',
            'gender' => 'nullable|in:L,P',
            'religion' => 'nullable|string|max:255',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'education' => 'nullable|string|max:255',
            'signature' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
            'banks' => 'nullable|array',
            'banks.*.bank_id' => 'required|exists:m_bank,id',
            'banks.*.account_number' => 'required|string|max:50',
            'banks.*.account_name' => 'required|string|max:255',
            'banks.*.branch' => 'nullable|string|max:255',
            'banks.*.notes' => 'nullable|string'
        ]);

        $banks = collect($request->input('banks', []))
            ->filter(function ($b) {
                return !empty($b['bank_id']) || !empty($b['account_number']) || !empty($b['account_name']);
            })
            ->map(function ($b) {
                $b['is_primary'] = !empty($b['is_primary']) ? 1 : 0;
                return $b;
            })
            ->values()
            ->all();

        try {
            $employee = DB::transaction(function () use ($request, $banks) {
                $data = $request->except(['signature', 'banks']);
                if ($request->hasFile('signature')) {
                    $path = FileHelper::saveFile($request->file('signature'), 'signatures', 'signature_' . $request->employee_id);
                    $data['signature'] = 'storage/' . $path;
                }

                $employee = Employee::create($data);

                $primarySet = false;
                foreach ($banks as $bank) {
                    $isPrimary = !empty($bank['is_primary']) && !$primarySet;
                    if ($isPrimary) {
                        $primarySet = true;
                    }
                    BankAccount::create([
                        'bank_id'          => $bank['bank_id'],
                        'accountable_type' => Employee::class,
                        'accountable_id'   => $employee->id,
                        'account_number'   => $bank['account_number'],
                        'account_name'     => $bank['account_name'],
                        'branch'           => $bank['branch'] ?? null,
                        'is_primary'       => $isPrimary,
                        'notes'            => $bank['notes'] ?? null
                    ]);
                }

                return $employee;
            });
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal menyimpan data: ' . $e->getMessage()
            ], 422);
        }

        return response()->json([
            'message' => 'Karyawan berhasil ditambahkan',
            'redirect' => route('employees.index')
        ]);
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
            'end_date' => 'nullable|date',
            'status' => 'required|in:Active,Resigned,Terminated',
            'no_ktp' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:255',
            'bpjs_tk' => 'nullable|string|max:255',
            'bpjs_kes' => 'nullable|string|max:255',
            'gender' => 'nullable|in:L,P',
            'religion' => 'nullable|string|max:255',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'education' => 'nullable|string|max:255',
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

        return response()->json([
            'message' => 'Karyawan berhasil diperbarui',
            'redirect' => route('employees.index')
        ]);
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
