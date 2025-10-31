<?php

namespace App\Http\Controllers\Admin;

use App\Models\Pic;
use App\Models\Customer;
use App\Models\PicDetail;
use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Customer::select(['id','prefix', 'name', 'phone_number', 'email', 'address', 'city', 'note']);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('bank', function ($row) {
                    $banks = $row->bankAccounts()->get();
                    if ($banks->count() > 0) {
                        return $banks->map(function ($bank) use ($row) {
                            return '<a href="#" class="edit-bank" data-id="' . $bank->id . '" data-customer-id="' . $row->id . '" style="text-decoration: underline; font-style: italic; color: #007bff;">' . $bank->bank . ' <i class="fa fa-check-circle" style="color:green;"></i></a>';
                        })->implode(', ');
                    }
                    return '<a href="#" class="add-bank" data-customer-id="' . $row->id . '" style="text-decoration: underline; font-style: italic; color: #17a2b8;">Tambah Bank</a>';
                })
                ->editColumn('name', function ($row) {
                    return $row->prefix ? $row->prefix . ' ' . $row->name : $row->name;
                })
                ->addColumn('code', function ($row) {
                    return '<a href="#" class="show-customer text-primary font-weight-bold" data-id="'.$row->id.'">#'.$row->id.'</a>';
                })
                ->addColumn('pic', function ($row) {
                    $pics = $row->picDetails()
                            ->whereHas('pic', function ($q) {
                                $q->whereNull('deleted_at'); 
                            })
                            ->with('pic')
                            ->get();
                    if ($pics->count() > 0) {
                        return $pics->map(function ($detail) use ($row) {
                            return '<a href="#" class="edit-pic" data-customer-id="' . $row->id . '" style="text-decoration: underline; font-style: italic; color: #28a745;">'. $detail?->pic?->greeting . ' ' . $detail?->pic?->name . '</a>';
                        })->implode(', ');
                    }
                    return '<a href="#" class="add-pic" data-customer-id="' . $row->id . '" style="text-decoration: underline; font-style: italic; color: #ffc107;">Tambah PIC</a>';
                })
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit customer')
                        ? '<button class="btn btn-xs btn-primary edit-customer"
                            data-id="' . $row->id . '"
                            data-prefix="' . $row->prefix . '"
                            data-name="' . $row->name . '"
                            data-email="' . $row->email . '"
                            data-phone_number="' . $row->phone_number . '"
                            data-address="' . $row->address . '"
                            data-city="' . $row->city . '"
                            data-note="' . e($row->note) . '">
                            <i class="fa fa-edit"></i>
                          </button>'
                        : '';

                    $deleteButton = auth()->user()->hasPermissionTo('delete customer')
                        ? '<form action="' . route('customer.destroy', $row->id) . '" method="POST" class="delete-form d-inline">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="btn btn-xs btn-danger delete-customer">
                                <i class="fa fa-trash"></i>
                            </button>
                          </form>'
                        : '';

                    return '<div class="action-buttons">' . $editButton . ' ' . $deleteButton . '</div>';
                })
                ->rawColumns(['bank', 'pic','code', 'action'])
                ->make(true);
        }

        return view('pages.admin.master_data.customers.index')->with('page', 'Customer');
    }

    public function autocomplete(Request $request)
    {
        $term = strtoupper(trim(preg_replace('/\s+/', ' ', $request->input('term'))));
        $customers = Customer::where('name', 'LIKE', "%{$term}%")
            ->pluck('name')
            ->map(fn($name) => ['label' => $name, 'value' => $name])
            ->toArray();

        return response()->json($customers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:customers,name',
            'email' => 'nullable|email|max:255',
            'phone_number' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'note' => 'nullable|string',
            'prefix' => 'nullable|string',
        ]);

        Customer::create([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'email' => $request->email ? trim($request->email) : null,
            'phone_number' => $request->phone_number ? trim($request->phone_number) : null,
            'address' => $request->address ? trim($request->address) : null,
            'city' => $request->city ? trim($request->city) : null,
            'note' => $request->note ? trim($request->note) : null,
            'prefix' => $request->prefix ? trim($request->prefix) : null,
        ]);

        return response()->json(['success' => true, 'message' => 'Customer berhasil ditambahkan']);
    }

    public function edit($id)
    {
        $customer = Customer::findOrFail($id);
        return response()->json($customer);
    }

    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:customers,name,' . $id,
            'email' => 'nullable|email|max:255',
            'phone_number' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'note' => 'nullable|string',
            'prefix' => 'nullable|string',
        ]);

        $customer->update([
            'name' => strtoupper(trim(preg_replace('/\s+/', ' ', $request->name))),
            'email' => $request->email ? trim($request->email) : null,
            'phone_number' => $request->phone_number ? trim($request->phone_number) : null,
            'address' => $request->address ? trim($request->address) : null,
            'city' => $request->city ? trim($request->city) : null,
            'note' => $request->note ? trim($request->note) : null,
            'prefix' => $request->prefix ? trim($request->prefix) : null,
        ]);

        return response()->json(['success' => true, 'message' => 'Customer berhasil diperbarui']);
    }

    public function show($id)
    {
        $customer = Customer::with([
            'bankAccounts',
            'picDetails' => function ($q) {
                $q->whereHas('pic', function ($q2) {
                    $q2->whereNull('deleted_at'); 
                })->with('pic');
            }
        ])->findOrFail($id);

        return response()->json([
            'prefix' => $customer->prefix,
            'name' => $customer->name,
            'phone_number' => $customer->phone_number,
            'email' => $customer->email,
            'address' => $customer->address,
            'city' => $customer->city,
            'note' => $customer->note,
            'banks' => $customer->bankAccounts->map(function($b) {
                return [
                    'bank' => $b->bank,
                    'account_owner_name' => $b->account_owner_name,
                    'account_number' => $b->account_number
                ];
            }),
            'pics' => $customer->picDetails->map(function($p) {
                return [
                    'name' => $p?->pic?->greeting ? $p?->pic?->greeting . ' ' . $p?->pic?->name : $p?->pic?->name,
                    'email' => $p?->pic?->email
                ];
            }),
        ]);
    }

    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->delete();

        return response()->json(['success' => true, 'message' => 'Customer berhasil dihapus']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls|max:2048']);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            unset($rows[0]);

            foreach ($rows as $row) {
                if (!empty($row[0]) && !empty($row[1])) {
                    $existing = Customer::where('name', strtoupper(trim($row[1])))->first();
                    if ($existing) continue;

                    Customer::create([
                        'code' => strtoupper(trim($row[0])),
                        'name' => strtoupper(trim($row[1])),
                        'email' => !empty($row[2]) ? trim($row[2]) : null,
                        'phone_number' => !empty($row[3]) ? trim($row[3]) : null,
                        'address' => !empty($row[4]) ? trim($row[4]) : null,
                        'city' => !empty($row[5]) ? trim($row[5]) : null,
                        'note' => !empty($row[6]) ? trim($row[6]) : null,
                    ]);
                }
            }

            return response()->json(['success' => true, 'message' => 'Import berhasil']);
        } catch (\Exception $e) {
            Log::error('Import error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal import: ' . $e->getMessage()], 500);
        }
    }

    // === BANK ACCOUNT ===
    public function addBank($customerId)
    {
        return response()->json(['customer_id' => $customerId]);
    }

    public function storeBank(Request $request, $customerId)
    {
        $request->validate([
            'account_owner_name' => 'required|string|max:255',
            'bank' => 'required|string|max:255',
            'account_number' => 'required|string|max:50',
        ]);

        Customer::findOrFail($customerId)->bankAccounts()->create([
            'account_owner_name' => strtoupper(trim($request->account_owner_name)),
            'bank' => strtoupper(trim($request->bank)),
            'account_number' => trim($request->account_number),
        ]);

        return response()->json(['success' => true, 'message' => 'Bank berhasil ditambahkan']);
    }

    public function editBank($id)
    {
        return response()->json(BankAccount::findOrFail($id));
    }

    public function updateBank(Request $request, $id)
    {
        $bank = BankAccount::findOrFail($id);
        $request->validate([
            'account_owner_name' => 'required|string|max:255',
            'bank' => 'required|string|max:255',
            'account_number' => 'required|string|max:50',
        ]);

        $bank->update([
            'account_owner_name' => strtoupper(trim($request->account_owner_name)),
            'bank' => strtoupper(trim($request->bank)),
            'account_number' => trim($request->account_number),
        ]);

        return response()->json(['success' => true, 'message' => 'Bank berhasil diperbarui']);
    }

    // === PIC DETAIL ===
    public function addPic($customerId)
    {
        $pics = Pic::orderBy('name')->get(['id', 'name', 'greeting']);
        return response()->json(['customer_id' => $customerId, 'pics' => $pics]);
    }

    public function storePic(Request $request, $customerId)
    {
        $request->validate([
            'pic_id' => 'required|array',
            'pic_id.*' => 'exists:pics,id'
        ]);

        $customer = Customer::findOrFail($customerId);

        foreach ($request->pic_id as $picId) {
            $customer->picDetails()->firstOrCreate([
                'pic_id' => $picId,
                'supplier_id' => null
            ]);
        }

        return response()->json(['success' => true, 'message' => 'PIC berhasil ditambahkan']);
    }

    public function editPic($customerId)
    {
        $customer = Customer::findOrFail($customerId);
        
        $selected = $customer->picDetails()->pluck('pic_id')->toArray(); 
        $pics = Pic::orderBy('name')->get(['id', 'name', 'greeting']);

        return response()->json([
            'selected_pics' => $selected ?? [], 
            'pics' => $pics
        ]);
    }

    public function updatePic(Request $request, $customerId)
    {
        $request->validate([
            'pic_id' => 'required|array',
            'pic_id.*' => 'exists:pics,id'
        ]);

        $customer = Customer::findOrFail($customerId);

        $customer->picDetails()->delete();

        foreach ($request->pic_id as $picId) {
            $customer->picDetails()->create([
                'pic_id' => $picId,
                'supplier_id' => null
            ]);
        }

        return response()->json(['success' => true, 'message' => 'PIC berhasil diperbarui']);
    }
}