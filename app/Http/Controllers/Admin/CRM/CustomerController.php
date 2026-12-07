<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\CustomerImportService;
use App\Support\CustomerCodeRules;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class CustomerController extends Controller
{
    protected $importService;

    public function __construct(CustomerImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $user = auth()->user();
            $query = Customer::with([
                'salesPic.employee.company',
                'salesPic.employee.division',
                'bankAccounts.bank:id,bank_name,bank_code'
            ])->select('m_customer.*');

            $activeCompanyId = session('active_company_id');
            if (!$activeCompanyId) {
                $activeCompanyId = $user->getActiveCompanyId();
            }

            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

            if ($activeCompanyId === 'all') {
                if (!$isExcludedRole) {
                    $userCompanyIds = $user->companies()->pluck('m_company.id')->toArray();
                    
                    if (!empty($userCompanyIds)) {
                        $query->whereHas('salesPic.employee', function($q) use ($userCompanyIds) {
                            $q->whereIn('company_id', $userCompanyIds);
                        });
                    }
                }
            } elseif ($activeCompanyId) {
                $query->whereHas('salesPic.employee', function($q) use ($activeCompanyId) {
                    $q->where('company_id', $activeCompanyId);
                });
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('full_name', function($row) {
                    return $row->full_name;
                })
                ->addColumn('sales_pic_name', function($row) {
                    return $row->salesPic ? $row->salesPic->name : '-';
                })
                ->addColumn('company_info', function($row) {
                    if ($row->salesPic && $row->salesPic->employee && $row->salesPic->employee->company) {
                        $company = $row->salesPic->employee->company;
                        return $company->nama . ' (' . $company->code . ')';
                    }
                    return '-';
                })
                ->addColumn('division_info', function($row) {
                    if ($row->salesPic && $row->salesPic->employee && $row->salesPic->employee->division) {
                        $division = $row->salesPic->employee->division;
                        return $division->division_name . ' (' . $division->code_div . ')';
                    }
                    return '-';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit customers')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-customer" 
                                data-id="'.$row->id.'" 
                                data-nama_customer="'.$row->nama_customer.'" 
                                data-code_cust="'.$row->code_cust.'" 
                                data-address="'.$row->address.'" 
                                data-phone="'.$row->phone.'"
                                data-sales_pic_id="'.$row->sales_pic_id.'"
                                data-greeting="'.$row->greeting.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete customers')) {
                        $actions .= '
                            <form action="'.route('customers.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-customer">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit customers') && !auth()->user()->can('delete customers')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->filterColumn('full_name', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('nama_customer', 'like', "%{$keyword}%")
                          ->orWhere('greeting', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('code_cust', function($query, $keyword) {
                    $query->where('code_cust', 'like', "%{$keyword}%");
                })
                ->filterColumn('address', function($query, $keyword) {
                    $query->where('address', 'like', "%{$keyword}%");
                })
                ->filterColumn('phone', function($query, $keyword) {
                    $query->where('phone', 'like', "%{$keyword}%");
                })
                ->filterColumn('sales_pic_name', function($query, $keyword) {
                    $query->whereHas('salesPic', function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('bank_preview', function($row) {
                    $accounts = $row->bankAccounts;
                    if ($accounts->isEmpty()) return '<span class="text-muted">-</span>';
                    $primary = $accounts->firstWhere('is_primary', true) ?? $accounts->first();
                    $bankName = $primary->bank ? $primary->bank->bank_code . ' - ' . $primary->bank->bank_name : '-';
                    $html = '<small><strong>' . e($bankName) . '</strong><br>' . e($primary->account_number) . '</small>';
                    $remaining = $accounts->count() - 1;
                    if ($remaining > 0) $html .= ' <span class="badge badge-default">+' . $remaining . '</span>';
                    return $html;
                })
                ->rawColumns(['action', 'bank_preview'])
                ->make(true);
        }

        $page = 'Customer';
        $user = auth()->user();
        
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $usersQuery = User::with(['employee.company', 'employee.division'])
            ->whereHas('employee.company');

        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanyIds = $user->companies()->pluck('m_company.id')->toArray();
                
                if (!empty($userCompanyIds)) {
                    $usersQuery->whereHas('employee', function($q) use ($userCompanyIds) {
                        $q->whereIn('company_id', $userCompanyIds);
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $usersQuery->whereHas('employee', function($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }

        $users = $usersQuery->get();

        $greetings = \greeting_prefixes();
        
        return view('pages.admin.crm.customer.index', compact('page', 'users', 'greetings'));
    }

    public function store(Request $request)
    {
        $this->normalizeCode($request);

        $request->validate([
            'nama_customer' => 'required|string|max:255',
            'greeting' => 'nullable|string|max:20',
            'code_cust' => ['required', 'regex:' . CustomerCodeRules::FORMAT_PATTERN, 'unique:m_customer,code_cust'],
            'address' => 'required|string',
            'phone' => 'nullable|string|max:20',
            'sales_pic_id' => 'required|exists:users,id'
        ], $this->codeMessages());
        $this->ensureNameIsUnique($request->nama_customer);

        $data = $request->all();
        $data['nama_customer'] = ucwords(strtolower($data['nama_customer']));

        try {
            Customer::create($data);
        } catch (QueryException $e) {
            // Kode yang sama baru saja disimpan user lain: unique index menolak, jangan ganti kode diam-diam.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages(['code_cust' => self::CODE_TAKEN_MESSAGE]);
            }

            throw $e;
        }

        return response()->json(['message' => 'Customer berhasil ditambahkan']);
    }

    public function update(Request $request, Customer $customer)
    {
        $this->normalizeCode($request);

        // Data lama boleh tetap dengan kode lama; aturan format dan unik hanya untuk kode yang diubah.
        $codeChanged = $request->input('code_cust') !== $customer->code_cust;

        $request->validate([
            'nama_customer' => 'required|string|max:255',
            'greeting' => 'nullable|string|max:20',
            'code_cust' => $codeChanged
                ? ['required', 'regex:' . CustomerCodeRules::FORMAT_PATTERN, 'unique:m_customer,code_cust,' . $customer->id]
                : ['required', 'string', 'max:255'],
            'address' => 'required|string',
            'phone' => 'nullable|string|max:20',
            'sales_pic_id' => 'required|exists:users,id'
        ], $this->codeMessages());
        $this->ensureNameIsUnique($request->nama_customer, $customer->id);

        $data = $request->all();
        $data['nama_customer'] = ucwords(strtolower($data['nama_customer']));

        try {
            $customer->update($data);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages(['code_cust' => self::CODE_TAKEN_MESSAGE]);
            }

            throw $e;
        }

        return response()->json(['message' => 'Customer berhasil diperbarui']);
    }

    /** Kode berikutnya dari nama (preview saat tambah dan tombol generate ulang saat edit). Tidak menyimpan apa pun. */
    public function codePreview(Request $request)
    {
        $candidates = CustomerCodeRules::candidates((string) $request->query('name', ''));
        if ($candidates === []) {
            return response()->json(['code' => null, 'message' => 'Isi nama customer terlebih dahulu.']);
        }

        $taken = Customer::query()
            ->whereIn('code_cust', $candidates)
            ->when($request->filled('customer_id'), fn ($query) => $query->where('id', '!=', (int) $request->query('customer_id')))
            ->pluck('code_cust')
            ->all();

        foreach ($candidates as $code) {
            if (! in_array($code, $taken, true)) {
                return response()->json(['code' => $code]);
            }
        }

        return response()->json([
            'code' => null,
            'message' => 'Semua kemungkinan kode untuk nama ini sudah dipakai. Isi kode secara manual.',
        ]);
    }

    private const CODE_TAKEN_MESSAGE = 'Kode customer sudah dipakai. Silakan generate ulang atau ubah kode.';

    private function normalizeCode(Request $request): void
    {
        $request->merge(['code_cust' => strtoupper(trim((string) $request->input('code_cust')))]);
    }

    /** @return array<string, string> */
    private function codeMessages(): array
    {
        return [
            'code_cust.regex' => 'Kode customer harus tepat 3 karakter huruf kapital atau angka.',
            'code_cust.unique' => self::CODE_TAKEN_MESSAGE,
        ];
    }

    /** Nama customer tidak boleh sama (tanpa membedakan huruf besar/kecil dan spasi di ujung). */
    private function ensureNameIsUnique(string $name, ?int $ignoreId = null): void
    {
        $exists = Customer::query()
            ->whereRaw('LOWER(TRIM(nama_customer)) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['nama_customer' => 'Nama customer sudah digunakan.']);
        }
    }

    public function destroy(Customer $customer)
    {
        // Cek semua relasi yang mencegah delete
        $checks = [
            'Sample Request'  => $customer->sampleRequests()->count(),
            'Formula'         => \App\Models\Formula::where('customer_id', $customer->id)->count(),
            'Purchase Order'  => \App\Models\PurchaseOrder::where('customer_id', $customer->id)->count(),
            'Delivery Note'   => \DB::table('t_sample_delivery')->where('customer_id', $customer->id)->count(),
            'Brand'           => $customer->brands()->count(),
            'Kontak'          => $customer->contacts()->count(),
        ];

        $blocked = array_filter($checks);
        if (!empty($blocked)) {
            $detail = implode(', ', array_map(
                fn($label, $count) => "$label ($count data)",
                array_keys($blocked), $blocked
            ));
            return response()->json([
                'success' => false,
                'message' => "Customer tidak dapat dihapus karena masih memiliki data terkait: $detail."
            ], 422);
        }

        try {
            $customer->delete();
            return response()->json(['success' => true, 'message' => 'Customer berhasil dihapus']);
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Customer tidak dapat dihapus karena masih memiliki data terkait di sistem.'
            ], 422);
        }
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

    /**
     * Get customers by company
     */
    public function getByCompany(Request $request)
    {
        $companyId = $request->get('company_id');
        
        $customers = Customer::with([
            'salesPic.employee.company',
            'salesPic.employee.division'
        ])
        ->whereHas('salesPic.employee', function($query) use ($companyId) {
            if ($companyId) {
                $query->where('company_id', $companyId);
            }
        })
        ->get();

        return response()->json([
            'customers' => $customers->map(function($customer) {
                return [
                    'id' => $customer->id,
                    'nama_customer' => $customer->full_name,
                    'code_cust' => $customer->code_cust,
                    'address' => $customer->address,
                    'sales_pic_name' => $customer->salesPic ? $customer->salesPic->name : '-',
                    'company_name' => $customer->salesPic && $customer->salesPic->employee && $customer->salesPic->employee->company 
                        ? $customer->salesPic->employee->company->name 
                        : '-',
                    'division_name' => $customer->salesPic && $customer->salesPic->employee && $customer->salesPic->employee->division 
                        ? $customer->salesPic->employee->division->division_name 
                        : '-'
                ];
            })
        ]);
    }
}
