<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Customer;
use App\Services\BrandImportService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class BrandController extends Controller
{
    protected $importService;

    public function __construct(BrandImportService $importService)
    {
        $this->importService = $importService;
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $user = auth()->user();
            $query = Brand::with([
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

            $brands = $query->get();
            
            return DataTables::of($brands)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">';
                    
                    if (auth()->user()->can('edit brands')) {
                        $actions .= '
                            <button class="btn btn-warning btn-xs edit-brand" 
                                data-id="'.$row->id.'" 
                                data-customer_id="'.$row->customer_id.'" 
                                data-brand_name="'.$row->brand_name.'" 
                                data-brand_code="'.$row->brand_code.'" 
                                data-haki_number="'.$row->haki_number.'">
                                <i class="fa fa-edit"></i>
                            </button>';
                    }
                    
                    if (auth()->user()->can('delete brands')) {
                        $actions .= '
                            <form action="'.route('brands.destroy', $row->id).'" method="POST" style="display: inline;">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-danger btn-xs delete-brand">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit brands') && !auth()->user()->can('delete brands')) {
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

        $page = 'Brand';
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

        return view('pages.admin.crm.brand.index', compact('page', 'customers', 'companies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_name' => 'required|string|max:255',
            'brand_code' => 'required|string|max:255|unique:m_brand,brand_code',
            'haki_number' => 'nullable|string|max:255'
        ]);

        Brand::create($request->all());

        return response()->json(['message' => 'Brand berhasil ditambahkan']);
    }

    public function update(Request $request, Brand $brand)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_name' => 'required|string|max:255',
            'brand_code' => 'required|string|max:255|unique:m_brand,brand_code,' . $brand->id,
            'haki_number' => 'nullable|string|max:255'
        ]);

        $brand->update($request->all());

        return response()->json(['message' => 'Brand berhasil diperbarui']);
    }

    public function destroy(Brand $brand)
    {
        $brand->delete();

        return response()->json(['message' => 'Brand berhasil dihapus']);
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