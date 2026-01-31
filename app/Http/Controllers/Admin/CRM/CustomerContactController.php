<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CustomerContact;
use App\Models\Customer;
use App\Services\CustomerContactImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CustomerContactController extends Controller
{
    protected $importService;

    public function __construct(CustomerContactImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $user = auth()->user();
            $query = CustomerContact::with([
                'customer.salesPic.employee.company'
            ]);

            // Filter berdasarkan company affiliation
            if ($user->hasRole(['Super Admin', 'IT Raycorp'])) {
                // Super Admin/IT Raycorp dapat filter manual berdasarkan company_id
                if ($request->has('company_id') && $request->company_id) {
                    $query->whereHas('customer.salesPic.employee', function($q) use ($request) {
                        $q->where('company_id', $request->company_id);
                    });
                }
            } else {
                // User biasa hanya melihat data dari company mereka
                if ($user->employee && $user->employee->division && $user->employee->division->code_div === 'MKT') {
                    $userCompanyId = $user->employee->company_id;
                    $query->whereHas('customer.salesPic.employee', function($q) use ($userCompanyId) {
                        $q->where('company_id', $userCompanyId);
                    });
                }
            }

            $contacts = $query->get();
            
            return DataTables::of($contacts)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit customer contacts')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-contact" 
                                data-id="'.$row->id.'" 
                                data-customer_id="'.$row->customer_id.'" 
                                data-salutation="'.$row->salutation.'" 
                                data-pic_name="'.$row->pic_name.'" 
                                data-position="'.$row->position.'" 
                                data-phone="'.$row->phone.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete customer contacts')) {
                        $actions .= '
                            <form action="'.route('customer-contacts.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-contact">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit customer contacts') && !auth()->user()->can('delete customer contacts')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->editColumn('customer_id', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'PIC';
        $user = auth()->user();
        
        // Filter customers berdasarkan company affiliation
        $customersQuery = Customer::with(['salesPic.employee.company']);

        if (!$user->hasRole(['Super Admin', 'IT Raycorp'])) {
            if ($user->employee && $user->employee->company_id) {
                $customersQuery->whereHas('salesPic.employee', function($q) use ($user) {
                    $q->where('company_id', $user->employee->company_id);
                });
            }
        }

        $customers = $customersQuery->get();

        // Companies untuk filter dropdown (hanya untuk Super Admin/IT Raycorp)
        $companies = [];
        if ($user->hasRole(['Super Admin', 'IT Raycorp'])) {
            $companies = \App\Models\Company::all();
        }

        return view('pages.admin.crm.customer_contact.index', compact('page', 'customers', 'companies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'salutation' => 'nullable|string|max:255',
            'pic_name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'phone' => 'required|string|max:20'
        ]);

        CustomerContact::create($request->all());

        return response()->json(['message' => 'Contact berhasil ditambahkan']);
    }

    public function update(Request $request, CustomerContact $customerContact)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'salutation' => 'nullable|string|max:255',
            'pic_name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'phone' => 'required|string|max:20'
        ]);

        $customerContact->update($request->all());

        return response()->json(['message' => 'Contact berhasil diperbarui']);
    }

    public function destroy(CustomerContact $customerContact)
    {
        $customerContact->delete();

        return response()->json(['message' => 'Contact berhasil dihapus']);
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
