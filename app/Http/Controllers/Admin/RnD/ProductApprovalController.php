<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Models\BpomProduct;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Formula;
use App\Models\ProductApproval;
use App\Models\ProductApprovalAttachment;
use App\Models\ProductApprovalSignoff;
use App\Models\SampleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProductApprovalController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view product approvals')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $user = auth()->user();

        if ($request->ajax()) {
            $approvals = ProductApproval::with(['formula.sampleRequest', 'formula.customer', 'manufacture', 'creator', 'formula.bpomProducts.bpom.brand'])
                ->select('t_product_approval.*')
                ->leftJoin('t_formula', 't_formula.id', '=', 't_product_approval.formula_id')
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_formula.customer_id')
                ->leftJoin('m_company as mfr', 'mfr.id', '=', 't_product_approval.manufacture_id')
                ->leftJoin('t_bpom_product', 't_bpom_product.formula_id', '=', 't_formula.id')
                ->leftJoin('t_bpom', 't_bpom.id', '=', 't_bpom_product.bpom_id')
                ->leftJoin('m_brand', 'm_brand.id', '=', 't_bpom.brand_id')
                ->orderBy('t_product_approval.created_at', 'desc');
            
            $approvals = $this->applyCompanyFilter($approvals, $user);
            
            return DataTables::of($approvals)
                ->addIndexColumn()
                ->addColumn('approval_info', function($row) {
                    return '<strong class="text-primary">' . $row->approval_no . '</strong><br>' .
                           '<small class="text-muted">' . ($row->approval_date ? $row->approval_date->format('d/m/Y') : '-') . '</small>';
                })
                ->addColumn('formula_info', function($row) {
                    return '<strong>' . ($row->formula->formula_no ?? '-') . '</strong><br>' .
                           '<small>' . ($row->formula->product_name ?? '-') . '</small>';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->formula->customer->full_name ?? '<span class="text-muted">-</span>';
                })
                ->addColumn('manufacture_info', function($row) {
                    return $row->manufacture->nama ?? '-';
                })
                ->addColumn('bpom_product_info', function($row) {
                    $bpomProduct = $row->formula->bpomProducts->first();
                    if (!$bpomProduct) {
                        return '<span class="text-muted">-</span>';
                    }
                    $brandName = optional(optional($bpomProduct->bpom)->brand)->brand_name;
                    $productName = $bpomProduct->product_name;
                    if ($brandName) {
                        return '<strong>' . e($brandName) . '</strong><br><small>' . e($productName) . '</small>';
                    }
                    return e($productName);
                })
                ->filterColumn('formula_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('t_formula.product_name', 'like', "%{$keyword}%")
                          ->orWhere('t_formula.formula_no', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('customer_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('m_customer.nama_customer', 'like', "%{$keyword}%")
                          ->orWhere('m_customer.greeting', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('manufacture_info', function($query, $keyword) {
                    $query->where('mfr.nama', 'like', "%{$keyword}%");
                })
                ->filterColumn('bpom_product_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('m_brand.brand_name', 'like', "%{$keyword}%")
                          ->orWhere('t_bpom_product.product_name', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('status_badge', function($row) {
                    $colors = [
                        'draft' => 'default',
                        'waiting_signoff' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'cancelled' => 'dark'
                    ];
                    $labels = [
                        'draft' => 'Draft',
                        'waiting_signoff' => 'Waiting Signoff',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'cancelled' => 'Cancelled'
                    ];
                    $badge = '<span class="badge badge-' . ($colors[$row->status] ?? 'default') . '">' . 
                             ($labels[$row->status] ?? $row->status) . '</span>';

                    if ($row->rnd_note) {
                        $note = e($row->rnd_note);
                        $maxLen = 80;
                        if (mb_strlen($row->rnd_note) > $maxLen) {
                            $short = e(mb_substr($row->rnd_note, 0, $maxLen));
                            $badge .= '<div class="rnd-note-text" style="margin-top:4px;font-size:11px;color:#555;line-height:1.4;max-width:220px;word-wrap:break-word;white-space:normal;">'
                                . '<span class="note-short">' . $short . '... <a href="javascript:void(0)" class="read-more-link" style="color:#337ab7;">Read more</a></span>'
                                . '<span class="note-full" style="display:none;">' . $note . ' <a href="javascript:void(0)" class="read-less-link" style="color:#337ab7;">Less</a></span>'
                                . '</div>';
                        } else {
                            $badge .= '<div style="margin-top:4px;font-size:11px;color:#555;line-height:1.4;max-width:220px;word-wrap:break-word;white-space:normal;">' . $note . '</div>';
                        }
                    }

                    return $badge;
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';
                    
                    $actions .= '<li><a href="' . route('product-approvals.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    
                    if (auth()->user()->can('write rnd note product approvals')) {
                        $actions .= '<li><a href="javascript:void(0);" class="btn-rnd-note" data-id="' . $row->id . '" data-note="' . e($row->rnd_note ?? '') . '"><i class="fa fa-sticky-note text-info"></i> Catatan RnD</a></li>';
                    }
                    
                    if (auth()->user()->can('edit product approvals') && $row->status !== 'approved') {
                        $actions .= '<li><a href="' . route('product-approvals.edit', $row->id) . '"><i class="fa fa-edit text-warning"></i> Edit</a></li>';
                    }
                    
                    if (auth()->user()->can('delete product approvals') && $row->status !== 'approved') {
                        $actions .= '<li><a href="javascript:void(0);" class="delete-approval" data-id="' . $row->id . '"><i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                    }
                    
                    $actions .= '</ul></div>';
                    
                    return $actions;
                })
                ->rawColumns(['approval_info', 'formula_info', 'customer_info', 'bpom_product_info', 'status_badge', 'action'])
                ->make(true);
        }
        
        $page = 'Product Approval';
        return view('pages.admin.rnd.product_approval.index', compact('page'));
    }

    public function create()
    {
        if (!auth()->user()->can('create product approvals')) {
            abort(403);
        }

        $page = 'Buat Product Approval';
        $user = auth()->user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $sampleRequestsQuery = SampleRequest::whereHas('formulas', function($query) {
            $query->whereIn('status', ['release', 'approved'])
                  ->whereDoesntHave('productApproval');
        });

        if (!$isExcludedRole) {
            $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
            if ($activeCompanyId && $activeCompanyId !== 'all') {
                $company = Company::find($activeCompanyId);
                if ($company && $company->code) {
                    $sampleRequestsQuery->where('no_request', 'like', $company->code . '%');
                }
            } elseif ($activeCompanyId === 'all') {
                $userCompanies = $user->companies()->pluck('code')->filter()->toArray();
                if (!empty($userCompanies)) {
                    $sampleRequestsQuery->where(function($q) use ($userCompanies) {
                        foreach ($userCompanies as $code) {
                            $q->orWhere('no_request', 'like', $code . '%');
                        }
                    });
                }
            }
        }

        $sampleRequests = $sampleRequestsQuery->orderBy('no_request', 'desc')->get();
        
        $companies = Company::orderBy('nama')->get();
        
        return view('pages.admin.rnd.product_approval.create', compact('page', 'sampleRequests', 'companies'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create product approvals')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk membuat product approval.');
        }

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id|unique:t_product_approval,formula_id',
            'manufacture_id' => 'nullable|exists:m_company,id',
            'approval_date' => 'required|date',
            'application' => 'nullable|string',
            'other_notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $approval = ProductApproval::create([
                'approval_no' => ProductApproval::generateApprovalNo(),
                'approval_date' => $request->approval_date,
                'formula_id' => $request->formula_id,
                'manufacture_id' => $request->manufacture_id,
                'application' => $request->application,
                'other_notes' => $request->other_notes,
                'status' => 'waiting_signoff',
                'created_by' => auth()->id(),
            ]);

            $roles = ['rnd', 'marketing', 'customer'];
            foreach ($roles as $index => $role) {
                ProductApprovalSignoff::create([
                    'product_approval_id' => $approval->id,
                    'role' => $role,
                    'sign_status' => 'pending',
                    'order' => $index + 1,
                ]);
            }

            DB::commit();
            return redirect()->route('product-approvals.show', $approval->id)
                ->with('success', 'Product Approval berhasil dibuat');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        if (!auth()->user()->can('edit product approvals')) {
            abort(403);
        }

        $user = auth()->user();
        $accessQuery = ProductApproval::where('id', $id);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            abort(403, 'Anda tidak memiliki akses ke data ini');
        }

        $approval = ProductApproval::with(['formula.sampleRequest', 'manufacture'])->findOrFail($id);
        
        if ($approval->status === 'approved') {
            return redirect()->route('product-approvals.show', $id)
                ->with('error', 'Product Approval yang sudah approved tidak dapat diedit');
        }

        $page = 'Edit Product Approval';
        $companies = Company::orderBy('nama')->get();
        
        return view('pages.admin.rnd.product_approval.edit', compact('page', 'approval', 'companies'));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit product approvals')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit product approval.');
        }

        $user = auth()->user();
        $accessQuery = ProductApproval::where('id', $id);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            return back()->with('error', 'Anda tidak memiliki akses ke data ini.');
        }

        $approval = ProductApproval::findOrFail($id);

        if ($approval->status === 'approved') {
            return back()->with('error', 'Product Approval yang sudah approved tidak dapat diedit');
        }

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id|unique:t_product_approval,formula_id,' . $id,
            'manufacture_id' => 'nullable|exists:m_company,id',
            'approval_date' => 'required|date',
            'application' => 'nullable|string',
            'other_notes' => 'nullable|string',
            'status' => 'required|in:draft,waiting_signoff,approved,rejected,cancelled',
        ]);

        DB::beginTransaction();
        try {
            $approval->update([
                'approval_date' => $request->approval_date,
                'formula_id' => $request->formula_id,
                'manufacture_id' => $request->manufacture_id,
                'application' => $request->application,
                'other_notes' => $request->other_notes,
                'status' => $request->status,
                'updated_by' => auth()->id(),
            ]);

            DB::commit();
            return redirect()->route('product-approvals.show', $approval->id)
                ->with('success', 'Product Approval berhasil diupdate');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('delete product approvals')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk menghapus product approval.'
            ], 403);
        }

        $user = auth()->user();
        $accessQuery = ProductApproval::where('id', $id);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke data ini.'
            ], 403);
        }

        try {
            $approval = ProductApproval::findOrFail($id);
            
            if ($approval->status === 'approved') {
                return response()->json([
                    'success' => false,
                    'message' => 'Product Approval yang sudah approved tidak dapat dihapus'
                ], 400);
            }

            DB::beginTransaction();
            $approval->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Product Approval berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function uploadAttachment(Request $request, $approvalId)
    {
        $request->validate([
            'type' => 'required|in:product_bulk,primary_packaging,secondary_packaging,mockup,other',
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'meta' => 'nullable|array',
        ]);

        $user = auth()->user();
        $accessQuery = ProductApproval::where('id', $approvalId);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $approval = ProductApproval::findOrFail($approvalId);
        
        $file = $request->file('file');
        $type = $request->input('type');
        
        $folder = "product_approvals/{$approvalId}/{$type}";
        $nameFile = "attachment_{$type}";
        
        $filePath = FileHelper::saveFile($file, $folder, $nameFile);
        
        $attachment = ProductApprovalAttachment::create([
            'product_approval_id' => $approvalId,
            'type' => $type,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'file_path' => $filePath,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'meta' => $request->input('meta'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'File berhasil diupload',
            'data' => $attachment->load('productApproval')
        ], 201);
    }

    public function deleteAttachment($approvalId, $attachmentId)
    {
        $user = auth()->user();
        $accessQuery = ProductApproval::where('id', $approvalId);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $approval = ProductApproval::findOrFail($approvalId);
        
        $attachment = ProductApprovalAttachment::where('product_approval_id', $approvalId)
            ->where('id', $attachmentId)
            ->firstOrFail();

        FileHelper::deleteFile($attachment->file_path);
        
        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'File berhasil dihapus'
        ]);
    }

    public function show($id)
    {
        $user = auth()->user();

        $accessQuery = ProductApproval::where('id', $id);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            abort(403, 'Anda tidak memiliki akses ke data ini');
        }

        $approval = ProductApproval::with([
            'formula' => function($query) {
                $query->with(['specification', 'sampleRequest']);
            },
            'manufacture',
            'creator',
            'updater',
            'signoffs' => function($query) {
                $query->with('signedBy')->orderBy('order');
            },
            'attachments' => function($query) {
                $query->orderBy('type')->orderBy('order');
            }
        ])->findOrFail($id);

        $attachmentsByType = $approval->attachments->groupBy('type');
        $page = 'Detail Product Approval';

        return view('pages.admin.rnd.product_approval.show', compact('approval', 'attachmentsByType', 'page'));
    }

    public function getFormulaSpecification($formulaId)
    {
        $formula = Formula::with(['specification', 'sampleRequest.brand'])->findOrFail($formulaId);
        
        $bpomProduct = BpomProduct::where('formula_id', $formulaId)
            ->with('bpom.brand')
            ->first();
        
        $productNotifName = null;
        if ($bpomProduct && $bpomProduct->bpom && $bpomProduct->bpom->brand) {
            $brandName = $bpomProduct->bpom->brand->brand_name;
            $productNotifName = $brandName . ' ' . $bpomProduct->product_name;
        }
        
        return response()->json([
            'success' => true,
            'specification' => $formula->specification,
            'bpom_product' => $bpomProduct,
            'product_notif_name' => $productNotifName
        ]);
    }

    public function getFormulasBySampleRequest($sampleRequestId)
    {
        $formulas = Formula::where('sample_request_id', $sampleRequestId)
            ->whereIn('status', ['release', 'approved'])
            ->whereDoesntHave('productApproval')
            ->with('specification')
            ->orderBy('formula_no', 'desc')
            ->get();
        
        return response()->json([
            'success' => true,
            'formulas' => $formulas
        ]);
    }

    public function signApproval(Request $request, $approvalId, $signoffId)
    {
        try {
            $approval = ProductApproval::findOrFail($approvalId);
            $signoff = ProductApprovalSignoff::where('product_approval_id', $approvalId)
                ->where('id', $signoffId)
                ->firstOrFail();

            if ($signoff->sign_status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Signoff sudah diproses sebelumnya'
                ], 400);
            }

            $action = $request->input('action');
            $note = $request->input('note');

            if ($action === 'approve') {
                if ($signoff->role === 'customer') {
                    $customerName = $request->input('customer_name');
                    if (!$customerName) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Nama customer harus diisi'
                        ], 400);
                    }
                    $result = $signoff->signAsCustomer(auth()->id(), $customerName, $note);
                } else {
                    $result = $signoff->sign(auth()->id(), $note);
                }

                if (!$result) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki izin untuk menandatangani signoff ini'
                    ], 403);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Berhasil menandatangani approval',
                    'verification_code' => $signoff->verification_code,
                    'qr_data_uri' => qr_generate_data_uri(
                        route('verification.verify', $signoff->verification_code),
                        ['size' => 440, 'ecc' => 'M', 'logo_ratio' => 0.2]
                    ),
                ]);
            } elseif ($action === 'reject') {
                if (!$note) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Catatan penolakan harus diisi'
                    ], 400);
                }

                $result = $signoff->reject(auth()->id(), $note);

                if (!$result) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki izin untuk menolak signoff ini'
                    ], 403);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Approval berhasil ditolak'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Action tidak valid'
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getCompanyFilterArgs()
    {
        $user = auth()->user();
        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        return [$user, $activeCompanyId, $isExcludedRole];
    }

    // API endpoints for cascade selection
    public function getCustomersWithApprovedSamples()
    {
        [$user, $activeCompanyId, $isExcludedRole] = $this->getCompanyFilterArgs();

        $customersQuery = Customer::orderBy('nama_customer');

        if (!$isExcludedRole && $activeCompanyId && $activeCompanyId !== 'all') {
            $customersQuery->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId)
                ->select('m_customer.*');
        }

        $customers = $customersQuery->get();

        return response()->json([
            'success' => true,
            'customers' => $customers->map(fn($c) => ['id' => $c->id, 'full_name' => $c->full_name])
        ]);
    }

    public function getSampleRequestsByCustomer($customerId)
    {
        [$user, $activeCompanyId, $isExcludedRole] = $this->getCompanyFilterArgs();

        $sampleRequestIds = Formula::where('customer_id', $customerId)
            ->where('status', 'release')
            ->whereNotNull('sample_request_id')
            ->pluck('sample_request_id')
            ->unique();

        $sampleRequestsQuery = SampleRequest::whereIn('id', $sampleRequestIds);

        if (!$isExcludedRole && $activeCompanyId && $activeCompanyId !== 'all') {
            $company = Company::find($activeCompanyId);
            if ($company && $company->code) {
                $sampleRequestsQuery->where('no_request', 'like', $company->code . '%');
            }
        }

        $sampleRequests = $sampleRequestsQuery->orderBy('no_request')->get();

        return response()->json([
            'success' => true,
            'sampleRequests' => $sampleRequests->map(fn($sr) => [
                'id' => $sr->id,
                'no_request' => $sr->no_request,
                'product_name' => $sr->product_name
            ])
        ]);
    }

    public function getFormulasByCustomer($customerId)
    {
        [$user, $activeCompanyId, $isExcludedRole] = $this->getCompanyFilterArgs();

        $formulasQuery = Formula::where('customer_id', $customerId)
            ->where('status', 'release');

        if (!$isExcludedRole && $activeCompanyId && $activeCompanyId !== 'all') {
            $company = Company::find($activeCompanyId);
            if ($company && $company->code) {
                $formulasQuery->whereHas('sampleRequest', function($q) use ($company) {
                    $q->where(function($sub) use ($company) {
                        $sub->where('no_request', 'like', $company->code . '%')
                            ->orWhere('no_request', 'like', 'RND%');
                    });
                });
            }
        }

        $formulas = $formulasQuery->orderBy('formula_no')->get();

        return response()->json([
            'success' => true,
            'formulas' => $formulas->map(fn($f) => [
                'id' => $f->id,
                'formula_no' => $f->formula_no,
                'product_name' => $f->product_name
            ])
        ]);
    }

    public function getBrandsWithApprovedSamples($customerId)
    {
        [$user, $activeCompanyId, $isExcludedRole] = $this->getCompanyFilterArgs();

        $brandsQuery = Brand::where('m_brand.customer_id', $customerId);

        if (!$isExcludedRole && $activeCompanyId && $activeCompanyId !== 'all') {
            $brandsQuery->join('m_customer', 'm_brand.customer_id', '=', 'm_customer.id')
                ->join('users', 'm_customer.sales_pic_id', '=', 'users.id')
                ->join('m_employee', 'users.employee_id', '=', 'm_employee.id')
                ->where('m_employee.company_id', $activeCompanyId)
                ->select('m_brand.*');
        }

        $brands = $brandsQuery->get();

        // Cek apakah customer punya formula release tanpa brand (langsung via customer_id)
        $hasNoBrandFormulas = \App\Models\Formula::where('customer_id', $customerId)
            ->where('status', 'release')
            ->whereDoesntHave('sampleRequest', function($q) {
                $q->whereNotNull('brand_id');
            })
            ->exists();

        return response()->json([
            'success' => true,
            'brands' => $brands->map(function($brand) {
                return [
                    'id' => $brand->id,
                    'brand_name' => $brand->brand_name
                ];
            }),
            'has_no_brand_formulas' => $hasNoBrandFormulas
        ]);
    }

    public function getSampleRequestsWithReceivedFormulas($brandId)
    {
        $currentFormulaId = request()->query('current_formula_id');
        $customerId = request()->query('customer_id');

        // Jika brandId = 0 atau 'none', ambil sample request langsung dari customer
        [$user, $activeCompanyId, $isExcludedRole] = $this->getCompanyFilterArgs();

        $sampleRequestsQuery = SampleRequest::query();

        if (!$brandId || $brandId == 0 || $brandId === 'none') {
            if (!$customerId) {
                return response()->json(['success' => false, 'sampleRequests' => []]);
            }
            $sampleRequestsQuery->where('customer_id', $customerId);
        } else {
            $brand = Brand::find($brandId);
            if (!$brand) {
                return response()->json(['success' => false, 'message' => 'Brand not found', 'sampleRequests' => []]);
            }
            $sampleRequestsQuery->where('brand_id', $brandId);
        }

        $sampleRequestsQuery->whereHas('formulas', fn($q) => $q->where('status', 'release'));

        if (!$isExcludedRole && $activeCompanyId && $activeCompanyId !== 'all') {
            $company = Company::find($activeCompanyId);
            if ($company && $company->code) {
                $sampleRequestsQuery->where('no_request', 'like', $company->code . '%');
            }
        }

        $sampleRequests = $sampleRequestsQuery->get();

        return response()->json([
            'success' => true,
            'sampleRequests' => $sampleRequests->map(function($sr) {
                return [
                    'id' => $sr->id,
                    'no_request' => $sr->no_request,
                    'product_name' => $sr->product_name
                ];
            })
        ]);
    }

    public function getFormulasReceived($sampleRequestId)
    {
        $formulas = Formula::where('sample_request_id', $sampleRequestId)
            ->where('status', 'release')
            ->get();

        return response()->json([
            'success' => true,
            'formulas' => $formulas->map(fn($f) => [
                'id' => $f->id,
                'formula_no' => $f->formula_no,
                'product_name' => $f->product_name
            ])
        ]);
    }

    // Public customer sign methods
    public function customerSignPage($approvalId, $token)
    {
        $approval = ProductApproval::with([
            'formula.specification',
            'manufacture',
            'signoffs' => function($query) {
                $query->where('role', 'customer')->orderBy('order');
            }
        ])->findOrFail($approvalId);

        // Verify token
        $signoff = $approval->signoffs->first();
        if (!$signoff || $signoff->verification_code !== $token) {
            return view('pages.public.product_approval_expired', compact('approval'));
        }

        // Check if already signed
        if ($signoff->sign_status !== 'pending') {
            return view('pages.public.product_approval_already_signed', compact('approval', 'signoff'));
        }

        $page = 'Customer Approval - ' . $approval->approval_no;
        return view('pages.public.product_approval_customer_sign', compact('approval', 'signoff', 'token', 'page'));
    }

    public function customerSignSubmit(Request $request, $approvalId, $token)
    {
        try {
            $approval = ProductApproval::findOrFail($approvalId);
            
            $signoff = ProductApprovalSignoff::where('product_approval_id', $approvalId)
                ->where('role', 'customer')
                ->where('verification_code', $token)
                ->firstOrFail();

            if ($signoff->sign_status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Approval sudah ditandatangani sebelumnya'
                ], 400);
            }

            $request->validate([
                'action' => 'required|in:approve,reject',
                'customer_name' => 'required_if:action,approve|string|max:255',
                'note' => 'nullable|string|max:1000'
            ]);

            if ($request->action === 'approve') {
                $result = $signoff->signAsCustomer(null, $request->customer_name, $request->note);
                
                if (!$result) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal menandatangani approval'
                    ], 400);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Berhasil menandatangani approval',
                    'verification_code' => $signoff->verification_code
                ]);
            } elseif ($request->action === 'reject') {
                if (!$request->note) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Catatan penolakan harus diisi'
                    ], 400);
                }

                $result = $signoff->reject(null, $request->note);

                if (!$result) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal menolak approval'
                    ], 400);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Approval berhasil ditolak'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Action tidak valid'
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function generateCustomerSignLink($approvalId)
    {
        $user = auth()->user();
        $accessQuery = ProductApproval::where('id', $approvalId);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $approval = ProductApproval::with('signoffs')->findOrFail($approvalId);
        
        $customerSignoff = $approval->signoffs->where('role', 'customer')->first();
        
        if (!$customerSignoff) {
            return response()->json([
                'success' => false,
                'message' => 'Customer signoff not found'
            ], 404);
        }

        // Generate token if not exists
        if (!$customerSignoff->verification_code) {
            $customerSignoff->verification_code = \Illuminate\Support\Str::random(32);
            $customerSignoff->save();
        }

        $link = route('public.product-approval.customer-sign', [
            'approval' => $approvalId,
            'token' => $customerSignoff->verification_code
        ]);

        return response()->json([
            'success' => true,
            'link' => $link,
            'token' => $customerSignoff->verification_code
        ]);
    }

    public function updateRndNote(Request $request, $approvalId)
    {
        if (!auth()->user()->can('write rnd note product approvals')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $request->validate(['rnd_note' => 'nullable|string']);

        $user = auth()->user();
        $accessQuery = ProductApproval::where('id', $approvalId);
        $accessQuery = $this->applyCompanyFilter($accessQuery, $user);
        if (!$accessQuery->exists()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $approval = ProductApproval::findOrFail($approvalId);
        $approval->update([
            'rnd_note'   => $request->rnd_note,
            'updated_by' => auth()->id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Catatan RnD berhasil disimpan.']);
    }
    
    private function applyCompanyFilter($query, $user = null)
    {
        if (!$user) {
            $user = \Illuminate\Support\Facades\Auth::user();
        }

        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        // ❌ Super admin & IT tidak difilter
        if ($isExcludedRole) {
            return $query;
        }

        // 🔥 MODE ALL COMPANY
        if ($activeCompanyId === 'all') {

            $userCompanies = $user->companies()->get(['m_company.id', 'm_company.code']);

            if ($userCompanies->isEmpty()) {
                // Tetap tampilkan data yang dibuat oleh user ini
                return $query->where('t_product_approval.created_by', $user->id);
            }

            $userCompanyIds   = $userCompanies->pluck('id')->toArray();
            $userCompanyCodes = $userCompanies->pluck('code')->map(fn($c) => strtoupper($c))->toArray();
            $nonRndCodes      = array_values(array_filter($userCompanyCodes, fn($c) => $c !== 'RND'));

            $query->where(function ($q) use ($userCompanyIds, $nonRndCodes, $user) {

                // ✅ Data yang dibuat oleh user ini
                $q->orWhere('t_product_approval.created_by', $user->id);

                // ✅ Cocokkan formula.sales_id dengan company id user
                $q->orWhereHas('formula', function ($fq) use ($userCompanyIds) {
                    $fq->whereIn('sales_id', $userCompanyIds);
                });

                // ✅ NON RND → prefix no_request
                foreach ($nonRndCodes as $code) {
                    $q->orWhereHas('formula.sampleRequest', function ($srq) use ($code) {
                        $srq->where('no_request', 'like', $code . '%');
                    });
                }
            });

        }

        // 🔥 MODE SINGLE COMPANY
        elseif ($activeCompanyId) {

            $company = \App\Models\Company::find($activeCompanyId);

            if (!$company) {
                return $query->where('t_product_approval.created_by', $user->id);
            }

            $query->where(function ($q) use ($company, $user) {

                // ✅ Data yang dibuat oleh user ini
                $q->orWhere('t_product_approval.created_by', $user->id);

                if (strtoupper($company->code) === 'RND') {

                    $userCompanyIds = $user->companies()->pluck('m_company.id')->toArray();

                    $q->orWhereHas('formula', function ($fq) use ($userCompanyIds) {
                        $fq->whereIn('sales_id', $userCompanyIds);
                    });

                } else {

                    $q->orWhereHas('formula', function ($fq) use ($company) {
                        $fq->where('sales_id', $company->id);
                    });
                    $q->orWhereHas('formula.sampleRequest', function ($srq) use ($company) {
                        $srq->where('no_request', 'like', $company->code . '%');
                    });
                }
            });
        }

        return $query;
    }

}
