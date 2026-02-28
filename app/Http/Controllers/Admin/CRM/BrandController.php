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

            $activeCompanyId = session('active_company_id');
            if (!$activeCompanyId) {
                $activeCompanyId = $user->getActiveCompanyId();
            }

            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

            if ($activeCompanyId === 'all') {
                if (!$isExcludedRole) {
                    $userCompanyIds = $user->companies()->pluck('m_company.id')->toArray();
                    
                    if (!empty($userCompanyIds)) {
                        $query->whereHas('customer.salesPic.employee', function ($q) use ($userCompanyIds) {
                            $q->whereIn('company_id', $userCompanyIds);
                        });
                    }
                }
            } elseif ($activeCompanyId) {
                $query->whereHas('customer.salesPic.employee', function ($q) use ($activeCompanyId) {
                    $q->where('company_id', $activeCompanyId);
                });
            }

            $brands = $query->get();

            return DataTables::of($brands)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                $actions = '';

                if (auth()->user()->can('edit brands')) {
                    $actions .= '<button type="button" class="btn btn-warning btn-xs edit-brand" 
                                    data-id="' . $row->id . '" 
                                    data-customer_id="' . $row->customer_id . '" 
                                    data-brand_name="' . $row->brand_name . '" 
                                    data-brand_code="' . $row->brand_code . '" 
                                    data-haki_number="' . $row->haki_number . '">
                                    <i class="fa fa-edit"></i>
                                </button> ';
                }

                if (auth()->user()->can('delete brands')) {
                    $actions .= '<form action="' . route('brands.destroy', $row->id) . '" method="POST" class="delete-brand-form" style="display:inline-block;">
                                    ' . csrf_field() . '
                                    ' . method_field('DELETE') . '
                                    <button type="button" class="btn btn-danger btn-xs delete-brand-btn">
                                        <i class="fa fa-trash"></i> 
                                    </button>
                                </form>';
                }

                if (!auth()->user()->can('edit brands') && !auth()->user()->can('delete brands')) {
                    $actions = '<span class="text-muted">Tidak ada aksi</span>';
                }

                return $actions;
            })
                ->editColumn('customer_id', function ($row) {
                return $row->customer ? $row->customer->full_name : '-';
            })
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Brand';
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
                    $customersQuery->whereHas('salesPic.employee', function ($q) use ($userCompanyIds) {
                        $q->whereIn('company_id', $userCompanyIds);
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $customersQuery->whereHas('salesPic.employee', function ($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }

        $customers = $customersQuery->get();

        return view('pages.admin.crm.brand.index', compact('page', 'customers'));
    }

    public function store(Request $request)
    {   
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_name' => 'required|string|max:255',
            'brand_code' => 'required|string|max:255|unique:m_brand,brand_code',
            'haki_number' => 'nullable|string|max:255'
        ]);

        $data = $request->all();
        $data['brand_name'] = ucwords(strtolower($request->brand_name));
        $data['brand_code'] = strtoupper($request->brand_code);

        Brand::create($data);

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

        $data = $request->all();
        $data['brand_name'] = ucwords(strtolower($request->brand_name));
        $data['brand_code'] = strtoupper($request->brand_code);

        $brand->update($data);

        return response()->json(['message' => 'Brand berhasil diperbarui']);
    }

    public function destroy($id)
    {
        $brand = Brand::findOrFail($id);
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
        }
        else {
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