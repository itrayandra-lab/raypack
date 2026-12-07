<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Customer;
use App\Services\BrandImportService;
use App\Support\BrandCodeGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class BrandController extends Controller
{
    protected $importService;

    public function __construct(BrandImportService $importService)
    {
        $this->importService = $importService;
    }
    public function create()
    {
        abort(404);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $user = auth()->user();
            $query = Brand::with([
                'customer.salesPic.employee.company',
                'customers'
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

            return DataTables::of($query)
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
                    $actions .= '<button type="button" class="btn btn-info btn-xs manage-customers" 
                                    data-id="' . $row->id . '" title="Kelola Customer">
                                    <i class="fa fa-users"></i>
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
                ->editColumn('brand_name', function ($row) {
                return strtoupper($row->brand_name);
            })
                ->addColumn('assigned_customers', function ($row) {
                $others = $row->customers->filter(fn($c) => $c->id !== $row->customer_id);
                if ($others->isEmpty()) return '-';
                return $others->map(fn($c) => '<span class="label label-info" style="margin:1px;display:inline-block">' . e($c->full_name) . '</span>')->implode(' ');
            })
                ->rawColumns(['action', 'assigned_customers'])
                ->make(true);
        }

        $page = 'Brand';
        $user = auth()->user();

        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $customersQuery = Customer::query();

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

        $customers = $customersQuery->select('id', 'greeting', 'nama_customer')->orderBy('nama_customer')->get();

        return view('pages.admin.crm.brand.index', compact('page', 'customers'));
    }

    public function getCustomers(Brand $brand)
    {
        $brand->load(['customer', 'customers']);
        $allCustomers = Customer::select('id', 'greeting', 'nama_customer')->orderBy('nama_customer')->get();

        return response()->json([
            'brand'        => $brand->only('id', 'brand_name'),
            'owner_id'     => $brand->customer_id,
            'assigned_ids' => $brand->customers->pluck('id'),
            'all_customers'=> $allCustomers->map(fn($c) => ['id' => $c->id, 'name' => $c->full_name]),
        ]);
    }

    public function syncCustomers(Request $request, Brand $brand)
    {
        $request->validate([
            'customer_ids'   => 'nullable|array',
            'customer_ids.*' => 'exists:m_customer,id',
        ]);

        $brand->customers()->sync($request->customer_ids ?? []);

        return response()->json(['message' => 'Customer berhasil diperbarui.']);
    }

    /** Pilih kandidat kode pertama yang belum dipakai; satu query untuk semua kandidat. */
    private function generateBrandCode(string $name): string
    {
        $candidates = BrandCodeGenerator::candidates($name);
        if ($candidates === []) {
            throw ValidationException::withMessages(['brand_name' => 'Nama brand tidak valid']);
        }

        $taken = Brand::whereIn('brand_code', $candidates)->pluck('brand_code')->all();
        foreach ($candidates as $code) {
            if (! in_array($code, $taken, true)) {
                return $code;
            }
        }

        throw ValidationException::withMessages(['brand_code' => 'Semua kemungkinan kode untuk nama brand ini sudah dipakai.']);
    }

    /** Nama brand tidak boleh sama (tanpa membedakan huruf besar/kecil dan spasi di ujung). */
    private function ensureNameIsUnique(string $name, ?int $ignoreId = null): void
    {
        $exists = Brand::query()
            ->whereRaw('UPPER(TRIM(brand_name)) = ?', [mb_strtoupper(trim($name), 'UTF-8')])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['brand_name' => 'Nama brand sudah digunakan.']);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_name' => 'required|string|max:255',
            'brand_code' => 'nullable|string|max:255|unique:m_brand,brand_code',
            'haki_number' => 'nullable|string|max:255',
            'hki_start_date' => 'nullable|date',
            'hki_expired_date' => 'nullable|date|after_or_equal:hki_start_date',
            'hki_attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ]);
        $this->ensureNameIsUnique($request->brand_name);

        $data = $request->only([
            'customer_id',
            'brand_name',
            'haki_number',
            'hki_start_date',
            'hki_expired_date',
        ]);
        $data['brand_name'] = mb_strtoupper(trim($request->brand_name), 'UTF-8');
        // Kode brand dibuat otomatis dari nama; isian manual hanya dipakai bila diisi.
        $manualCode = trim((string) $request->input('brand_code', ''));
        $data['brand_code'] = $manualCode !== ''
            ? mb_strtoupper($manualCode, 'UTF-8')
            : $this->generateBrandCode($request->brand_name);
        $data['hki_start_date'] = $request->input('hki_start_date') ?: null;
        $data['hki_expired_date'] = $request->input('hki_expired_date') ?: null;

        $attachmentPath = null;
        if ($request->hasFile('hki_attachment')) {
            $attachmentPath = FileHelper::saveFile(
                $request->file('hki_attachment'),
                'brands/hki',
                'hki_attachment'
            );
            $data['hki_attachment'] = $attachmentPath;
        }

        try {
            try {
                $brand = Brand::create($data);
            } catch (QueryException $e) {
                // Dua user menyimpan bersamaan dan mendapat kode yang sama: buat kode ulang sekali.
                if ($manualCode !== '' || (int) ($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }

                $data['brand_code'] = $this->generateBrandCode($request->brand_name);
                $brand = Brand::create($data);
            }
        } catch (\Throwable $e) {
            if ($attachmentPath) {
                FileHelper::deleteFile($attachmentPath);
            }

            throw $e;
        }

        return response()->json([
            'message' => 'Brand berhasil ditambahkan',
            'brand' => $brand->only('id', 'brand_name'),
        ]);
    }

    public function update(Request $request, Brand $brand)
    {
        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'brand_name' => 'required|string|max:255',
            'brand_code' => 'required|string|max:255|unique:m_brand,brand_code,' . $brand->id,
            'haki_number' => 'nullable|string|max:255',
            'hki_start_date' => 'nullable|date',
            'hki_expired_date' => 'nullable|date|after_or_equal:hki_start_date',
            'hki_attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ], [
            'brand_code.unique' => 'Kode brand sudah dipakai brand lain. Silakan ubah kode.',
        ]);
        $this->ensureNameIsUnique($request->brand_name, $brand->id);

        $data = $request->only([
            'customer_id',
            'brand_name',
            'haki_number',
            'hki_start_date',
            'hki_expired_date',
        ]);
        $data['brand_name'] = mb_strtoupper(trim($request->brand_name), 'UTF-8');
        $data['brand_code'] = mb_strtoupper(trim($request->brand_code), 'UTF-8');
        if ($request->exists('hki_start_date')) {
            $data['hki_start_date'] = $request->input('hki_start_date') ?: null;
        }
        if ($request->exists('hki_expired_date')) {
            $data['hki_expired_date'] = $request->input('hki_expired_date') ?: null;
        }

        $oldAttachment = $brand->hki_attachment;
        $newAttachment = null;

        if ($request->hasFile('hki_attachment')) {
            $newAttachment = FileHelper::saveFile(
                $request->file('hki_attachment'),
                'brands/hki',
                'hki_attachment'
            );
            $data['hki_attachment'] = $newAttachment;
        }

        try {
            $brand->update($data);
        } catch (\Throwable $e) {
            if ($newAttachment) {
                FileHelper::deleteFile($newAttachment);
            }

            throw $e;
        }

        if ($newAttachment && $oldAttachment) {
            FileHelper::deleteFile($oldAttachment);
        }

        return response()->json(['message' => 'Brand berhasil diperbarui']);
    }

    public function destroy($id)
    {
        $brand = Brand::findOrFail($id);
        $attachment = $brand->hki_attachment;
        $brand->delete();

        if ($attachment) {
            FileHelper::deleteFile($attachment);
        }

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