<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Hki;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class HkiController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Hki::query()
                ->select('t_hki.*')
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_hki.customer_id')
                ->leftJoin('m_brand', 'm_brand.id', '=', 't_hki.brand_id')
                ->with([
                    'customer:id,nama_customer,greeting',
                    'brand:id,brand_name',
                    'classes:id,hki_id,class_number',
                ]);

            $query = $this->applyCompanyFilter($query);

            $query->orderBy('t_hki.created_at', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('created_at_info', function ($row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('brand_info', function ($row) {
                    return '<div>
                                <strong>' . e($row->brand->brand_name ?? '-') . '</strong><br>
                                <span class="text-muted">' . e($row->customer->nama_customer ?? '-') . '</span>
                            </div>';
                })
                ->addColumn('contact_info', function ($row) {
                    return '<div>
                                <span><i class="fa fa-envelope-o"></i> ' . e($row->email) . '</span><br>
                                <span><i class="fa fa-phone"></i> ' . e($row->phone) . '</span>
                            </div>';
                })
                ->addColumn('class_info', function ($row) {
                    if ($row->classes->isEmpty()) {
                        return '-';
                    }

                    return $row->classes
                        ->sortBy('class_number')
                        ->map(function ($class) {
                            return '<span class="label label-primary">Kelas ' . (int) $class->class_number . '</span>';
                        })
                        ->implode(' ');
                })
                ->addColumn('action', function ($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';

                    $actions .= '<li><a href="' . route('registration.hki.show', $row->id) . '"><i class="fa fa-eye"></i> Detail</a></li>';

                    if (auth()->user()->can('edit hki')) {
                        $actions .= '<li><a href="' . route('registration.hki.edit', $row->id) . '"><i class="fa fa-edit text-warning"></i> Edit</a></li>';
                    }

                    if (auth()->user()->can('delete hki')) {
                        $actions .= '<li><a href="javascript:void(0);" class="delete-hki" data-id="' . $row->id . '"><i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                    }

                    $actions .= '</ul></div>';

                    return $actions;
                })
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $search = $request->search['value'];

                        $query->where(function ($q) use ($search) {
                            $q->where('m_customer.nama_customer', 'like', "%{$search}%")
                                ->orWhere('m_brand.brand_name', 'like', "%{$search}%")
                                ->orWhere('t_hki.email', 'like', "%{$search}%")
                                ->orWhere('t_hki.phone', 'like', "%{$search}%")
                                ->orWhereHas('classes', function ($class) use ($search) {
                                    $class->where('class_number', 'like', "%{$search}%");
                                });
                        });
                    }
                })
                ->rawColumns(['brand_info', 'contact_info', 'class_info', 'action'])
                ->make(true);
        }

        $page = 'Registrasi HKI';

        return view('pages.admin.registration.hki.index', compact('page'));
    }

    public function create()
    {
        $selectedCustomer = $this->applyCustomerCompanyFilter(Customer::query())
            ->find(old('customer_id'));

        $page = 'Pengajuan HKI';

        return view('pages.admin.registration.hki.create', compact('page', 'selectedCustomer'));
    }

    public function store(Request $request)
    {
        $request->validate($this->validationRules(), $this->validationMessages());

        if ($errorResponse = $this->ensureCustomerAndBrand($request)) {
            return $errorResponse;
        }

        $filePaths = [];
        foreach ($this->fileFields() as $field => $folder) {
            $filePaths[$field] = FileHelper::saveFile($request->file($field), $folder, $field);
        }

        DB::beginTransaction();
        try {
            $hki = Hki::create([
                'customer_id' => $request->customer_id,
                'brand_id' => $request->brand_id,
                'ktp_file' => $filePaths['ktp_file'],
                'email' => $request->email,
                'phone' => $request->phone,
                'mailing_address' => $request->mailing_address,
                'logo_file' => $filePaths['logo_file'],
                'signature_file' => $filePaths['signature_file'],
                'created_by' => Auth::id(),
            ]);

            $this->syncClasses($hki, $request->input('classes', []));

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pengajuan HKI berhasil disimpan.',
                    'redirect' => route('registration.hki.index'),
                ]);
            }

            return redirect()
                ->route('registration.hki.index')
                ->with('success', 'Pengajuan HKI berhasil disimpan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Storage::disk('public')->delete(array_values($filePaths));

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan pengajuan HKI: ' . $e->getMessage(),
                ], 500);
            }

            return back()
                ->with('error', 'Gagal menyimpan pengajuan HKI: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit($id)
    {
        $query = Hki::query()
            ->select('t_hki.*')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_hki.customer_id')
            ->with(['classes']);

        $hki = $this->applyCompanyFilter($query)->findOrFail($id);

        $selectedCustomer = $this->applyCustomerCompanyFilter(Customer::query())
            ->find(old('customer_id', $hki->customer_id));

        $page = 'Edit Registrasi HKI';

        return view('pages.admin.registration.hki.edit', compact('page', 'hki', 'selectedCustomer'));
    }

    public function update(Request $request, $id)
    {
        $query = Hki::query()
            ->select('t_hki.*')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_hki.customer_id');

        $hki = $this->applyCompanyFilter($query)->findOrFail($id);

        $request->validate($this->validationRules(true), $this->validationMessages());

        if ($errorResponse = $this->ensureCustomerAndBrand($request)) {
            return $errorResponse;
        }

        $newFilePaths = [];
        $oldFilePathsToDelete = [];

        foreach ($this->fileFields() as $field => $folder) {
            if ($request->hasFile($field)) {
                $newFilePaths[$field] = $request->file($field)->store($folder, 'public');
                $oldFilePathsToDelete[] = $hki->{$field};
            }
        }

        DB::beginTransaction();
        try {
            $hki->update(array_merge([
                'customer_id' => $request->customer_id,
                'brand_id' => $request->brand_id,
                'email' => $request->email,
                'phone' => $request->phone,
                'mailing_address' => $request->mailing_address,
            ], $newFilePaths));

            $this->syncClasses($hki, $request->input('classes', []));

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Storage::disk('public')->delete(array_values($newFilePaths));

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui pengajuan HKI: ' . $e->getMessage(),
                ], 500);
            }

            return back()
                ->with('error', 'Gagal memperbarui pengajuan HKI: ' . $e->getMessage())
                ->withInput();
        }

        if (!empty($oldFilePathsToDelete)) {
            Storage::disk('public')->delete($oldFilePathsToDelete);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan HKI berhasil diperbarui.',
                'redirect' => route('registration.hki.index'),
            ]);
        }

        return redirect()
            ->route('registration.hki.index')
            ->with('success', 'Pengajuan HKI berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $query = Hki::query()
            ->select('t_hki.*')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_hki.customer_id');

        $hki = $this->applyCompanyFilter($query)->findOrFail($id);

        $filePaths = [$hki->ktp_file, $hki->logo_file, $hki->signature_file];

        DB::beginTransaction();
        try {
            $hki->delete();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus pengajuan HKI: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Gagal menghapus pengajuan HKI: ' . $e->getMessage());
        }

        Storage::disk('public')->delete($filePaths);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan HKI berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('registration.hki.index')
            ->with('success', 'Pengajuan HKI berhasil dihapus.');
    }

    public function show($id)
    {
        $query = Hki::query()
            ->select('t_hki.*')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_hki.customer_id')
            ->with(['customer', 'brand', 'classes', 'creator']);

        $hki = $this->applyCompanyFilter($query)->findOrFail($id);

        $page = 'Detail Registrasi HKI';

        return view('pages.admin.registration.hki.show', compact('page', 'hki'));
    }

    public function brandsByCustomer(Request $request)
    {
        $customerId = $request->get('customer_id');

        if (!$customerId) {
            return response()->json(['brands' => []]);
        }

        $query = Brand::query()
            ->where(function ($q) use ($customerId) {
                $q->where('m_brand.customer_id', $customerId)
                    ->orWhereHas('customers', function ($customer) use ($customerId) {
                        $customer->where('m_brand_customer.customer_id', $customerId);
                    });
            });

        $user = Auth::user();
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();

        if (!$user->hasRole(['Super Admin', 'IT Raycorp'])) {
            if ($activeCompanyId === 'all') {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();

                if (!empty($userCompanies)) {
                    $query->join('m_customer', 'm_brand.customer_id', '=', 'm_customer.id')
                        ->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                        ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                        ->whereIn('m_employee.company_id', $userCompanies);
                }
            } elseif ($activeCompanyId) {
                $query->join('m_customer', 'm_brand.customer_id', '=', 'm_customer.id')
                    ->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                    ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                    ->where('m_employee.company_id', $activeCompanyId);
            }
        }

        $brands = $query->orderBy('m_brand.brand_name', 'asc')
            ->get(['m_brand.id', 'm_brand.brand_name']);

        return response()->json(['brands' => $brands]);
    }

    public function searchCustomers(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $query = $this->applyCustomerCompanyFilter(Customer::query());

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('m_customer.nama_customer', 'like', "%{$q}%")
                    ->orWhere('m_customer.code_cust', 'like', "%{$q}%");
            });
        }

        $customers = $query->orderBy('m_customer.nama_customer')
            ->paginate(20, ['m_customer.id', 'm_customer.nama_customer', 'm_customer.code_cust']);

        return response()->json([
            'results' => $customers->getCollection()->map(fn ($customer) => [
                'id' => $customer->id,
                'text' => $customer->nama_customer . ($customer->code_cust ? ' [' . $customer->code_cust . ']' : ''),
            ]),
            'pagination' => [
                'more' => $customers->hasMorePages(),
            ],
        ]);
    }

    private function validationRules(bool $isUpdate = false): array
    {
        $fileRule = $isUpdate ? 'nullable' : 'required';

        return [
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'required|exists:m_brand,id',
            'ktp_file' => $fileRule . '|file|mimes:pdf,jpg,jpeg,png,webp,docx|max:10240',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:30',
            'mailing_address' => 'required|string|max:2000',
            'logo_file' => $fileRule . '|file|mimes:jpg,jpeg|max:5120|dimensions:max_width=1024,max_height=1024',
            'signature_file' => $fileRule . '|file|mimes:jpg,jpeg|max:10240',
            'classes' => 'required|array|min:1',
            'classes.*.class_number' => 'required|integer|between:1,45|distinct',
        ];
    }

    private function validationMessages(): array
    {
        return [
            'customer_id.required' => 'Customer wajib dipilih.',
            'brand_id.required' => 'Brand wajib dipilih.',
            'ktp_file.required' => 'File KTP wajib diunggah.',
            'ktp_file.mimes' => 'File KTP harus berupa PDF, gambar (JPG/JPEG/PNG/WEBP), atau DOCX.',
            'ktp_file.max' => 'Ukuran file KTP maksimal 10 MB.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'No. HP wajib diisi.',
            'mailing_address.required' => 'Alamat surat menyurat wajib diisi.',
            'logo_file.required' => 'Logo wajib diunggah.',
            'logo_file.mimes' => 'Logo harus berupa gambar JPG/JPEG.',
            'logo_file.max' => 'Ukuran logo maksimal 5 MB.',
            'logo_file.dimensions' => 'Dimensi logo maksimal 1024 x 1024 pixel.',
            'signature_file.required' => 'TTD elektronik pemilik merek wajib diunggah.',
            'signature_file.mimes' => 'TTD elektronik harus berupa gambar JPG/JPEG.',
            'signature_file.max' => 'Ukuran TTD elektronik maksimal 10 MB.',
            'classes.required' => 'Kelas HKI wajib dipilih minimal 1.',
            'classes.min' => 'Kelas HKI wajib dipilih minimal 1.',
            'classes.*.class_number.required' => 'Kelas HKI wajib dipilih.',
            'classes.*.class_number.between' => 'Kelas HKI harus di antara 1 sampai 45.',
            'classes.*.class_number.distinct' => 'Kelas HKI tidak boleh sama.',
        ];
    }

    private function fileFields(): array
    {
        return [
            'ktp_file' => 'hki/ktp',
            'logo_file' => 'hki/logo',
            'signature_file' => 'hki/signature',
        ];
    }

    private function ensureCustomerAndBrand(Request $request)
    {
        $customerAllowed = $this->applyCustomerCompanyFilter(Customer::query())
            ->whereKey($request->customer_id)
            ->exists();

        if (!$customerAllowed) {
            $message = 'Customer tidak ditemukan atau tidak dapat diakses.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['customer_id' => [$message]],
                ], 422);
            }

            return back()
                ->withErrors(['customer_id' => $message])
                ->withInput();
        }

        $brandMatchesCustomer = Brand::query()
            ->whereKey($request->brand_id)
            ->where(function ($query) use ($request) {
                $query->where('m_brand.customer_id', $request->customer_id)
                    ->orWhereHas('customers', function ($customer) use ($request) {
                        $customer->where('m_brand_customer.customer_id', $request->customer_id);
                    });
            })
            ->exists();

        if (!$brandMatchesCustomer) {
            $message = 'Brand tidak sesuai dengan customer yang dipilih.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['brand_id' => [$message]],
                ], 422);
            }

            return back()
                ->withErrors(['brand_id' => $message])
                ->withInput();
        }

        return null;
    }

    private function syncClasses(Hki $hki, array $classes): void
    {
        $classNumbers = collect($classes)
            ->pluck('class_number')
            ->map(fn ($number) => (int) $number)
            ->unique()
            ->values();

        $hki->classes()->delete();

        foreach ($classNumbers as $classNumber) {
            $hki->classes()->create(['class_number' => $classNumber]);
        }
    }

    private function applyCustomerCompanyFilter($query)
    {
        $user = Auth::user();
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();

        if ($user->hasRole(['Super Admin', 'IT Raycorp'])) {
            return $query;
        }

        if ($activeCompanyId === 'all') {
            $userCompanies = $user->companies()->pluck('m_company.id')->toArray();

            if (!empty($userCompanies)) {
                $query->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                    ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                    ->whereIn('m_employee.company_id', $userCompanies)
                    ->select('m_customer.*');
            }
        } elseif ($activeCompanyId) {
            $query->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId)
                ->select('m_customer.*');
        }

        return $query;
    }

    private function applyCompanyFilter($query)
    {
        $user = Auth::user();
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();

        if ($user->hasRole(['Super Admin', 'IT Raycorp'])) {
            return $query;
        }

        if ($activeCompanyId === 'all') {
            $userCompanies = $user->companies()->pluck('m_company.id')->toArray();

            if (!empty($userCompanies)) {
                $query->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                    ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                    ->whereIn('m_employee.company_id', $userCompanies);
            }
        } elseif ($activeCompanyId) {
            $query->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId);
        }

        return $query;
    }
}
