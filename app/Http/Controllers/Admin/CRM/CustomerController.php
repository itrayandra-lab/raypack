<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\CustomerImportService;
use Illuminate\Http\Request;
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
            $customers = Customer::with('salesPic')->get();
            
            return DataTables::of($customers)
                ->addIndexColumn()
                ->addColumn('sales_pic_name', function($row) {
                    return $row->salesPic ? $row->salesPic->name : '-';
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
                                data-sales_pic_id="'.$row->sales_pic_id.'">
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
                ->rawColumns(['action'])
                ->make(true);
        }

        $page = 'Customer';
        $users = User::all();
        return view('pages.admin.crm.customer.index', compact('page', 'users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_customer' => 'required|string|max:255',
            'code_cust' => 'required|string|max:255|unique:m_customer,code_cust',
            'address' => 'required|string',
            'sales_pic_id' => 'required|exists:users,id'
        ]);

        Customer::create($request->all());

        return response()->json(['message' => 'Customer berhasil ditambahkan']);
    }

    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'nama_customer' => 'required|string|max:255',
            'code_cust' => 'required|string|max:255|unique:m_customer,code_cust,' . $customer->id,
            'address' => 'required|string',
            'sales_pic_id' => 'required|exists:users,id'
        ]);

        $customer->update($request->all());

        return response()->json(['message' => 'Customer berhasil diperbarui']);
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return response()->json(['message' => 'Customer berhasil dihapus']);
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
