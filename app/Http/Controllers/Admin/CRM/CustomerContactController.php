<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CustomerContact;
use App\Models\Customer;
use App\Models\Brand;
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
                'customer.salesPic.employee.company',
                'brands:id,brand_name'
            ]);

            $activeCompanyId = session('active_company_id');
            if (!$activeCompanyId) {
                $activeCompanyId = $user->getActiveCompanyId();
            }

            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

            if ($activeCompanyId === 'all') {
                if (!$isExcludedRole) {
                    $userCompanyIds = $user->companies()->pluck('m_company.id')->toArray();
                    
                    if (!empty($userCompanyIds)) {
                        $query->whereHas('customer.salesPic.employee', function($q) use ($userCompanyIds) {
                            $q->whereIn('company_id', $userCompanyIds);
                        });
                    }
                }
            } elseif ($activeCompanyId) {
                $query->whereHas('customer.salesPic.employee', function($q) use ($activeCompanyId) {
                    $q->where('company_id', $activeCompanyId);
                });
            }

            $contacts = $query->get();
            
            return DataTables::of($contacts)
                ->addIndexColumn()
                ->addColumn('full_name', function($row) {
                    return $row->full_name;
                })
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
                ->addColumn('brands_list', function($row) {
                    if ($row->brands->isEmpty()) return '<span class="text-muted">-</span>';
                    return $row->brands->map(fn($b) => '<span class="label label-info">' . e($b->brand_name) . '</span>')->implode(' ');
                })
                ->rawColumns(['action', 'brands_list'])
                ->make(true);
        }

        $page = 'PIC';
        $user = auth()->user();
        
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $customersQuery = Customer::with(['salesPic.employee.company']);

        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanyIds = $user->companies()->pluck('m_company.id')->toArray();
                
                if (!empty($userCompanyIds)) {
                    $customersQuery->whereHas('salesPic.employee', function($q) use ($userCompanyIds) {
                        $q->whereIn('company_id', $userCompanyIds);
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $customersQuery->whereHas('salesPic.employee', function($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }

        $customers = $customersQuery->get();
        $brands = \App\Models\Brand::orderBy('brand_name')->get(['id', 'brand_name']);

        return view('pages.admin.crm.customer_contact.index', compact('page', 'customers', 'brands'));    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'salutation' => 'nullable|string|max:255',
            'pic_name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'phone' => 'required|string|max:20'
        ]);

        $contact = CustomerContact::create($request->only(['customer_id','salutation','pic_name','position','phone']));

        if ($request->filled('brand_ids')) {
            $contact->brands()->sync($request->brand_ids);
        }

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

        $customerContact->update($request->only(['customer_id','salutation','pic_name','position','phone']));
        $customerContact->brands()->sync($request->brand_ids ?? []);

        return response()->json(['message' => 'Contact berhasil diperbarui']);
    }

    public function getBrandsByCustomer($customerId)
    {
        $brands = Brand::where('customer_id', $customerId)->orderBy('brand_name')->get(['id','brand_name']);
        return response()->json(['success' => true, 'brands' => $brands]);
    }

    public function getContactBrands($id)
    {
        $contact = CustomerContact::findOrFail($id);
        return response()->json(['success' => true, 'brand_ids' => $contact->brands()->pluck('m_brand.id')]);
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
