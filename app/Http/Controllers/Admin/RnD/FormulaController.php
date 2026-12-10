<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Fpdf\FormulaPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Feedback;
use App\Models\FeedbackRevision;
use App\Models\HppCalculation;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\FormulaDetailHistory;
use App\Models\IngredientFunction;
use App\Models\IngredientMaster;
use App\Models\IngredientsTechnical;
use App\Models\Notification;
use App\Models\PpicMaterialCheckDetailHistory;
use App\Models\ProductCategory;
use App\Models\SampleRequest;
use App\Models\Uom;
use App\Models\User;
use App\Services\FormulaIngredientHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class FormulaController extends Controller
{
    private FormulaIngredientHistoryService $history;

    public function __construct(FormulaIngredientHistoryService $history)
    {
        $this->history = $history;
    }

    private function checkRnDAccess()
    {
        $user = Auth::user();

        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }

        if (!$user->employee || !$user->employee->division || $user->employee->division->code_div !== 'RND') {
            abort(403, 'Akses ditolak: Halaman ini khusus untuk divisi Research & Development.');
        }

        return true;
    }

    public function index(Request $request)
    {
        abort_unless(Auth::user()->can('view formulas'), 403);

        $user = Auth::user();

        $allowedStatuses = [];
        if (Auth::user()->can('view formulas draft'))
            $allowedStatuses[] = 'draft';
        if (Auth::user()->can('view formulas checking'))
            $allowedStatuses[] = 'checking';
        if (Auth::user()->can('view formulas release'))
            $allowedStatuses[] = 'release';
        if (Auth::user()->can('view formulas all status'))
            $allowedStatuses = ['draft', 'checking', 'release', 'update'];

        if (empty($allowedStatuses)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat formulasi dengan status apapun.');
        }

        if ($request->ajax()) {
            $query = Formula::with([
                'sampleRequest.brand', 'customer', 'formulator', 'operator', 'creator'
            ])->where('is_customer_request_price', false)
                ->whereIn('status', $allowedStatuses)
                ->orderBy('created_at', 'desc');

            // $query = $this->applyCompanyFilterForFormulas($query, $user);

            if ($request->has('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->has('search') && $request->search['value'] != '') {
                        $searchValue = $request->search['value'];
                        
                        $query->where(function($q) use ($searchValue) {
                            $q->where('formula_no', 'like', "%{$searchValue}%")
                              ->orWhere('product_name', 'like', "%{$searchValue}%")
                              ->orWhereHas('sampleRequest', function($sampleRequestQuery) use ($searchValue) {
                                  $sampleRequestQuery->where('no_request', 'like', "%{$searchValue}%");
                              })
                              ->orWhereHas('customer', function($customerQuery) use ($searchValue) {
                                  $customerQuery->where('nama_customer', 'like', "%{$searchValue}%");
                              });

                            if (stripos($searchValue, 'inovasi') !== false || stripos($searchValue, 'innovation') !== false) {
                                $q->orWhere('is_innovation', true);
                            }
                        });
                    }
                })
                ->addColumn('formula_no_link', function ($row) {
                $badge = $row->is_innovation
                    ? '<br><span class="label label-success" style="font-size: 11px;"><i class="fa fa-lightbulb-o"></i> Produk Inovasi</span>'
                    : '';
                return '<a href="' . route('formulas.show', $row->id) . '" class="text-primary"><strong>' . $row->formula_no . '</strong></a>' . $badge;
            })
                ->addColumn('sample_request_no', function ($row) {
                return $row->sampleRequest ? $row->sampleRequest->no_request : '-';
            })
                ->addColumn('product_info', function ($row) {
                $customer = $row->customer ? $row->customer->full_name : '-';
                $brand = ($row->sampleRequest && $row->sampleRequest->brand) ? $row->sampleRequest->brand->brand_name : '';
                $brandLine = $brand ? '<small class="text-muted">' . $brand . '</small><br>' : '';
                return '<strong>' . $row->product_name . '</strong><br>' . $brandLine . '<small class="text-muted">' . $customer . '</small>';
            })
                ->addColumn('team_specs_info', function ($row) {
                $formulator = $row->formulator ? $row->formulator->name : '-';
                $operator = $row->operator ? $row->operator->name : '-';
                $percentage = $row->total_percentage == 100 ? 
                    '<span class="text-success"><strong>' . rtrim(rtrim(number_format($row->total_percentage, 4), '0'), '.') . '%</strong></span>' :
                    '<span class="text-warning"><strong>' . rtrim(rtrim(number_format($row->total_percentage, 4), '0'), '.') . '%</strong></span>';

                $netto = rtrim(rtrim(number_format($row->netto, 3), '0'), '.');

                return '<strong>F:</strong> ' . $formulator . '<br>' .
                    '<strong>O:</strong> ' . $operator . '<br>' .
                    '<strong>Netto:</strong> ' . $netto . ' ' . $row->unit . ' | ' . $percentage;
            })
                ->addColumn('trial_sequence_info', function ($row) {
                return "Trial {$row->trial_no}<br>Seq {$row->sequence_no}";
            })
                ->addColumn('status_badge', function ($row) {
                return '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
            })
                ->addColumn('created_date', function ($row) {
                $date = $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                if (!$row->creator) {
                    return $date . '<br><small class="text-muted">-</small>';
                }
                // Singkatkan nama panjang: 2 kata pertama + inisial kata berikutnya.
                $words = preg_split('/\s+/u', trim($row->creator->name));
                if (count($words) > 2) {
                    $initials = '';
                    foreach (array_slice($words, 2) as $word) {
                        $initials .= mb_substr($word, 0, 1);
                    }
                    $shortName = trim(implode(' ', array_slice($words, 0, 2)) . ' ' . $initials);
                } else {
                    $shortName = $row->creator->name;
                }
                $shortName = mb_substr($shortName, 0, 22);
                return $date . '<br><small class="text-muted" title="' . e($row->creator->name) . '">' . e($shortName) . '</small>';
            })
                ->addColumn('action', function ($row) {
                $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';

                $actions .= '<li><a href="' . route('formulas.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                $actions .= '<li><a href="' . route('formulas.print', $row->id) . '" target="_blank"><i class="fa fa-print text-primary"></i> Print PDF</a></li>';

                if (Auth::user()->can('create trial')) {
                    $actions .= '<li><button type="button" class="btn btn-link btn-create-trial" data-url="' . route('formulas.create-trial', $row->id) . '" data-is-crp="' . (int) $row->is_customer_request_price . '"><i class="fa fa-plus text-success"></i> Trial Baru</button></li>';
                }

                $canEdit = false;
                if ($row->status === 'draft' && Auth::user()->can('edit formulas draft')) {
                    $canEdit = true;
                }
                elseif ($row->status === 'checking' && Auth::user()->can('edit formulas checking')) {
                    $canEdit = true;
                }
                elseif ($row->status === 'release' && Auth::user()->can('edit formulas checking')) {
                    $canEdit = true;
                }

                if ($canEdit) {
                    $actions .= '<li><a href="' . route('formulas.edit', $row->id) . '"><i class="fa fa-edit text-warning"></i> Edit</a></li>';
                }

                if ($row->status !== 'release') {
                    $actions .= '<li><a href="#" class="delete-formula" data-id="' . $row->id . '"><i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                }

                $actions .= '</ul></div>';

                return $actions;
            })
                ->rawColumns(['formula_no_link', 'sample_request_no', 'product_info', 'team_specs_info', 'trial_sequence_info', 'status_badge', 'created_date', 'action'])
                ->make(true);
        }

        // Calculate stats based on allowed statuses
        $stats = [
            'total_count' => Formula::where('is_customer_request_price', false)->whereIn('status', $allowedStatuses)->count(),
            'draft_count' => in_array('draft', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'draft')->count() : 0,
            'checking_count' => in_array('checking', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'checking')->count() : 0,
            'release_count' => in_array('release', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'release')->count() : 0,
            'update_count' => in_array('update', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'update')->count() : 0,
        ];

        $statusCounts = [
            'draft' => $stats['draft_count'],
            'checking' => $stats['checking_count'],
            'release' => $stats['release_count'],
            'update' => $stats['update_count']
        ];

        $totalCount = $stats['total_count'];

        $page = 'Formulasi Lab';
        return view('pages.admin.rnd.formula.index', compact('page', 'stats', 'statusCounts', 'totalCount', 'allowedStatuses'));
    }

    public function getStatusCounts()
    {
        abort_unless(Auth::user()->can('view formulas'), 403);

        $allowedStatuses = [];
        if (Auth::user()->can('view formulas draft'))
            $allowedStatuses[] = 'draft';
        if (Auth::user()->can('view formulas checking'))
            $allowedStatuses[] = 'checking';
        if (Auth::user()->can('view formulas release'))
            $allowedStatuses[] = 'release';
        if (Auth::user()->can('view formulas all status'))
            $allowedStatuses = ['draft', 'checking', 'release', 'update'];

        $statusCounts = [
            'draft' => in_array('draft', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'draft')->count() : 0,
            'checking' => in_array('checking', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'checking')->count() : 0,
            'release' => in_array('release', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'release')->count() : 0,
            'update' => in_array('update', $allowedStatuses) ? Formula::where('is_customer_request_price', false)->where('status', 'update')->count() : 0
        ];

        $totalCount = Formula::where('is_customer_request_price', false)->whereIn('status', $allowedStatuses)->count();

        return response()->json([
            'counts' => $statusCounts,
            'total' => $totalCount
        ]);
    }

    public function getDetailedData(Request $request)
    {
        $this->checkRnDAccess();

        $details = DB::table('t_formula_detail as fd')
            ->join('t_formula as f', 'fd.formula_id', '=', 'f.id')
            ->leftJoin('m_customer as c', 'f.customer_id', '=', 'c.id')
            ->leftJoin('m_ingredient_master as im', 'fd.ingredient_master_id', '=', 'im.id')
            ->leftJoin('m_ingredient_function as if', 'fd.function_id', '=', 'if.id')
            ->leftJoin('m_supplier as s', 'fd.supplier_id', '=', 's.id')
            ->leftJoin('m_company as sales', 'f.sales_id', '=', 'sales.id')
            ->leftJoin('m_employee as formulator', 'f.formulator_id', '=', 'formulator.id')
            ->leftJoin('m_employee as operator', 'f.operator_id', '=', 'operator.id')
            ->leftJoin('t_sample_request as sr', 'f.sample_request_id', '=', 'sr.id')
            ->where('f.is_customer_request_price', false)
            ->select([
            'f.formula_no',
            'f.trial_date',
            'c.nama_customer as customer_name',
            'f.product_name',
            'im.name as ingredient_name',
            'fd.percentage',
            'fd.quantity_weighted',
            'if.function_name',
            DB::raw("CONCAT(COALESCE(s.prefix, ''), ' ', COALESCE(s.supplier_name, '')) as supplier_name"),
            'fd.note_change',
            'f.netto',
            'f.unit',
            'operator.name as operator_name',
            'sales.nama as sales_name',
            'sr.no_request as request_no',
            'formulator.name as formulator_name',
            'fd.phase',
            DB::raw("DATE_FORMAT(fd.logged_at, '%d/%m/%Y %H:%i:%s') as logged_at")
        ])
            ->orderBy('f.created_at', 'desc')
            ->orderBy('f.formula_no')
            ->orderBy('fd.phase')
            ->orderBy('fd.id')
            ->get();

        return response()->json($details);
    }

    public function pendingSampleRequests(Request $request)
    {
        abort_unless(Auth::user()->can('view pending requests'), 403);

        $user = Auth::user();

        if ($request->ajax()) {
            $query = SampleRequest::with(['customer', 'brand', 'category', 'creator'])
                ->where('status', 'release')
                ->whereDoesntHave('formulas')
                ->orderBy('updated_at', 'desc');

            $query = $this->applyCompanyFilterForRequests($query, $user);

            $requests = $query->get();

            return DataTables::of($requests)
                ->addIndexColumn()
                ->addColumn('customer_name', function ($row) {
                return $row->customer ? $row->customer->full_name : '-';
            })
                ->addColumn('brand_name', function ($row) {
                return $row->brand ? $row->brand->brand_name : '-';
            })
                ->addColumn('category_name', function ($row) {
                return $row->category ? $row->category->category_name : '-';
            })
                ->addColumn('sales_name', function ($row) {
                return $row->customer && $row->customer->salesPic ? $row->customer->salesPic->name : '-';
            })
                ->addColumn('approved_date', function ($row) {
                return $row->updated_at ? $row->updated_at->format('d/m/Y H:i') : '-';
            })
                ->addColumn('status_badge', function ($row) {
                return '<span class="badge badge-success">Disetujui - Belum Dikerjakan</span>';
            })
                ->addColumn('action', function ($row) {
                $actions = '';

                if (Auth::user()->can('create formulasi request')) {
                    $actions .= '<a href="' . route('formulas.create-from-request', $row->id) . '" class="btn btn-primary btn-sm">
                                        <i class="fa fa-flask"></i> Buat Formulasi
                                    </a>';
                }

                if (empty($actions)) {
                    $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                }

                return $actions;
            })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $page = 'Request Pending';
        return view('pages.admin.rnd.formula.pending_requests', compact('page'));
    }

    public function createFromRequest($sampleRequestId)
    {
        abort_unless(Auth::user()->can('create formulasi request'), 403);

        $sampleRequest = SampleRequest::with(['customer', 'brand', 'category', 'nettoUom', 'creator.employee.company'])->findOrFail($sampleRequestId);

        if ($sampleRequest->status !== 'release') {
            return redirect()->route('formulas.pending-requests')
                ->with('error', 'Hanya sample request yang sudah disetujui yang bisa dibuat formulasi');
        }

        $currentDate = date('dmy'); 

        $sequentialNo = Formula::nextMonthlySequence();

        $sequentialNoPadded = str_pad($sequentialNo, 4, '0', STR_PAD_LEFT);
        $trialNo = 1;
        $trialNoPadded = str_pad($trialNo, 3, '0', STR_PAD_LEFT);
        $generatedFormulaNo = "LCA/{$sequentialNoPadded}/{$trialNoPadded}/{$currentDate}";

        while (Formula::where('formula_no', $generatedFormulaNo)->exists()) {
            $trialNo++;
            $trialNoPadded = str_pad($trialNo, 3, '0', STR_PAD_LEFT);
            $generatedFormulaNo = "LCA/{$sequentialNoPadded}/{$trialNoPadded}/{$currentDate}";
        }

        $page = 'Buat Formulasi dari Sample Request';
        $customers = Customer::all();
        $rndEmployees = Employee::whereHas('division', function ($q) {
            $q->where('code_div', 'RND');
        })->get();
        $companies = Company::orderBy('nama', 'asc')->get();
        $uoms = Uom::all();

        return view('pages.admin.rnd.formula.create_from_request', compact(
            'page', 'sampleRequest', 'customers', 'rndEmployees', 'companies', 'uoms', 'generatedFormulaNo', 'sequentialNoPadded'
        ));
    }

    /**
     * Nomor request formulasi:
     * - biasa: RNDyy-Snnn
     * - Customer Request Price: CRPyy-nnn (reset per tahun)
     * - Customer Request Price + Untuk Marketing: kode company Sales (Marketing) + urutan terakhir company tersebut.
     */
    private function resolveRequestNumber(bool $isCrp, bool $forMarketing, ?int $salesId): string
    {
        if (! $isCrp) {
            return SampleRequest::generateInternalRequestNumber();
        }

        if (! $forMarketing) {
            return SampleRequest::generateCustomerRequestPriceNumber();
        }

        $company = $salesId ? Company::find($salesId) : null;
        if (! $company || blank($company->code)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'sales_id' => 'Pilih Sales (Marketing) yang memiliki kode company untuk request Untuk Marketing.',
            ]);
        }

        return SampleRequest::generateMarketingRequestNumber($company->code);
    }

    /** Pratinjau nomor request di form create (sesuai Customer Request Price / Untuk Marketing / Sales). */
    public function requestNumberPreview(Request $request)
    {
        $isCrp = $request->boolean('is_customer_request_price');
        abort_unless(
            $isCrp
                ? Auth::user()->can('create customer request price formulas')
                : Auth::user()->can('create formulas'),
            403
        );

        $forMarketing = $isCrp && $request->boolean('for_marketing');

        try {
            $number = $this->resolveRequestNumber($isCrp, $forMarketing, $request->filled('sales_id') ? (int) $request->input('sales_id') : null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['no_request' => null, 'message' => 'Pilih Sales (Marketing)']);
        }

        return response()->json(['no_request' => $number]);
    }

    /** Samakan nomor sample request formulasi (hanya request buatan R&D) dengan pengaturan terbaru. Mengembalikan nomor aktif. */
    private function syncRequestNumber(Formula $formula): ?string
    {
        $isCrp = (bool) $formula->is_customer_request_price;
        if ($formula->source_formula_id) {
            return $formula->sampleRequest?->no_request;
        }

        if (! $isCrp && $formula->for_marketing) {
            $formula->update(['for_marketing' => false]);
        }
        $forMarketing = $isCrp && (bool) $formula->for_marketing;

        $request = $formula->sampleRequest;
        if (! $request || $request->request_source !== 'rnd') {
            return $request?->no_request;
        }

        $current = (string) $request->no_request;
        $company = $formula->sales_id ? Company::find($formula->sales_id) : null;

        $alreadyMatches = match (true) {
            ! $isCrp => str_starts_with($current, 'RND'),
            ! $forMarketing => str_starts_with($current, 'CRP' . date('y') . '-'),
            default => $company && filled($company->code) && str_starts_with($current, $company->code . date('y') . '-S'),
        };
        if ($alreadyMatches) {
            return $current;
        }

        $request->update([
            'no_request' => $this->resolveRequestNumber($isCrp, $forMarketing, $formula->sales_id ? (int) $formula->sales_id : null),
            'updated_by' => Auth::id(),
        ]);

        return $request->no_request;
    }

    public function create(bool $isCrpWorkspace = false)
    {
        abort_unless(
            $isCrpWorkspace
                ? Auth::user()->can('create customer request price formulas')
                : Auth::user()->can('create formulas'),
            403
        );

        $page = $isCrpWorkspace ? 'Buat Formulasi CRP' : 'Buat Formulasi Inovasi';
        $customers = Customer::orderBy('nama_customer', 'asc')
            ->get();
        $categories = ProductCategory::orderBy('category_name', 'asc')->get();
        $rndEmployees = Employee::whereHas('division', function ($q) {
            $q->where('code_div', 'RND');
        })->get();
        $companies = Company::orderBy('nama', 'asc')->get();
        $uoms = Uom::all();

        return view('pages.admin.rnd.formula.create', compact(
            'page', 'customers', 'rndEmployees', 'companies', 'uoms', 'categories', 'isCrpWorkspace'
        ));
    }

    public function createCustomerRequestPrice()
    {
        return $this->create(true);
    }

    public function storeCustomerRequestPrice(Request $request)
    {
        $request->merge(['is_customer_request_price' => true]);

        return $this->store($request);
    }

    public function store(Request $request)
    {
        $isCrp = $request->boolean('is_customer_request_price');
        abort_unless(
            $isCrp
                ? Auth::user()->can('create customer request price formulas')
                : Auth::user()->can('create formulas'),
            403
        );

        $user = Auth::user();
        $companyCode = $user->company_code ?? 'LRY';

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'category_id' => 'required|exists:m_product_category,id', 
            'type_request' => 'required|string',
            'product_purpose' => 'required|string',
            'product_name' => 'required|string|max:255',
            'trial_no' => 'required|string|max:50|regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/',
            'trial_date' => 'required|date',
            'sales_id' => 'nullable|exists:m_company,id',
            'formulator_id' => 'nullable|exists:m_employee,id',
            'netto' => 'required|numeric|min:0.001',
            'unit' => 'required|string|max:10',
            'notes' => 'nullable|string',
            'is_customer_request_price' => 'nullable|boolean',
            'for_marketing' => 'nullable|boolean',
        ]);

        $forMarketing = $isCrp && $request->boolean('for_marketing');

        $uom = Uom::where('symbol', $request->unit)->first();
        $uomId = $uom ? $uom->id : null;

        DB::beginTransaction();
        try {
            // Formulasi CRP tidak membuat No Request (sample request).
            if (! $isCrp && $request->has('create_manual_request') && $request->create_manual_request == 1) {
                $newRequestNo = $this->resolveRequestNumber($isCrp, $forMarketing, $request->sales_id ? (int) $request->sales_id : null);

                $manualRequest = SampleRequest::create([
                    'no_request' => $newRequestNo,
                    'customer_id' => $request->customer_id,
                    'product_name' => ucwords(strtolower($request->product_name)),
                    'category_id' => $request->category_id,
                    'type_request' => $request->type_request,
                    'product_purpose' => $request->product_purpose,
                    'netto_value' => $request->netto,
                    'netto_uom_id' => $uomId,
                    // Request CRP tidak langsung release; masuk antrean Sample Request.
                    'status' => $isCrp ? 'new' : 'release',
                    'request_source' => 'rnd',
                    'is_innovation' => $request->boolean('is_innovation'),
                    'created_by' => $user->id,
                    'updated_by' => $user->id
                ]);

                $request->merge(['sample_request_id' => $manualRequest->id]);
            }


            $formulaCode = $isCrp ? 'CRP' : $companyCode;
            $formulaNumbers = Formula::generateFormulaNumber($formulaCode, $request->trial_no);

            $formula = Formula::create([
                'formula_no' => $formulaNumbers['formula_no'],
                'trial_no' => $isCrp ? Formula::formatTrialSegment($formulaNumbers['trial_no']) : $formulaNumbers['trial_no'],
                'sequence_no' => $formulaNumbers['sequence_no'],
                'trial_date' => $request->trial_date,
                'sample_request_id' => $isCrp ? null : $request->sample_request_id,
                'customer_id' => $request->customer_id,
                'product_name' => $request->product_name,
                'sales_id' => $request->sales_id,
                'formulator_id' => $request->formulator_id,
                'operator_id' => null, 
                'netto' => $request->netto,
                'unit' => $request->unit,
                'status' => 'draft',
                'notes' => $request->notes,
                'is_innovation' => $request->boolean('is_innovation'),
                'is_customer_request_price' => $isCrp,
                'for_marketing' => $forMarketing,
                'created_by' => $user->id
            ]);

            DB::commit();

            if ($request->sample_request_id) {
                $sr = SampleRequest::find($request->sample_request_id);
                if ($sr && $sr->created_by && $sr->created_by !== $user->id) {
                    Notification::create([
                        'title'          => 'Formulasi Mulai Dibuat',
                        'message'        => 'Formulasi ' . $formula->formula_no . ' telah dibuat oleh ' . $user->name .
                                             ' untuk Sample Request #' . $sr->id,
                        'type'           => 'success',
                        'redirect_url'   => route('marketing.sample-requests.show', $sr->id),
                        'from_user_id'   => $user->id,
                        'to_user_id'     => $sr->created_by,
                    ]);
                }
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Formulasi berhasil dibuat.',
                    'redirect_url' => route('formulas.edit', $formula->id),
                ]);
            }

            return redirect()->route('formulas.edit', $formula->id)
                ->with('success', 'Formulasi berhasil dibuat. Silakan tambahkan komposisi bahan.');

        }
        catch (\Exception $e) {
            DB::rollback();
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Gagal membuat formulasi: ' . $e->getMessage(),
                ], 500);
            }
            return back()->withInput()->with('error', 'Gagal membuat formulasi: ' . $e->getMessage());
        }
    }

    /** Detail formulasi Lab. Formulasi CRP diarahkan ke halaman detail CRP sendiri. */
    public function show($id)
    {
        $formula = Formula::select('id', 'is_customer_request_price')->findOrFail($id);
        if ($formula->is_customer_request_price) {
            return redirect()->route('formulas-crp.show', $formula->id);
        }

        $formula = Formula::with([
            'sampleRequest', 'customer', 'sales', 'formulator', 'operator',
            'creator', 'updater', 'details.ingredientMaster', 'details.function', 'procedures'
        ])->findOrFail($id);
        abort_unless(Auth::user()->can('view formulas'), 403);

        $page = 'Detail Formulasi';
        return view('pages.admin.rnd.formula.show', compact('page', 'formula'));
    }

    /** Detail formulasi CRP: data khusus CRP (formulasi asal, riwayat review RnD, HPP terkait). */
    public function showCustomerRequestPrice($id)
    {
        $formula = Formula::select('id', 'is_customer_request_price')->findOrFail($id);
        if (! $formula->is_customer_request_price) {
            return redirect()->route('formulas.show', $formula->id);
        }
        abort_unless(Auth::user()->can('view customer request price formulas'), 403);

        $formula = Formula::with([
            'sourceFormula:id,formula_no,unit,total_percentage', 'sourceFormula.details.ingredientMaster', 'sourceFormula.details.function', 'sourceFormula.details.supplier',
            'sampleRequest', 'customer.salesPic', 'creator', 'updater',
            'details.ingredientMaster', 'details.function', 'details.supplier',
        ])->findOrFail($id);

        // Semua pengajuan review formulasi ini, terbaru dulu. Yang pertama menentukan tombol Terima/Revisi.
        $reviews = Feedback::with(['requester:id,name', 'reviewer:id,name'])
            ->where('type', Feedback::TYPE_FORMULA_REVIEW)
            ->where('formula_id', $formula->id)
            ->latest('id')
            ->get();

        $hppCalculations = HppCalculation::with('customer:id,full_name')
            ->where('formula_id', $formula->id)
            ->latest('id')
            ->get();

        $page = 'Detail Formulasi CRP';
        return view('pages.admin.rnd.formula.crp.show', compact('page', 'formula', 'reviews', 'hppCalculations'));
    }

    public function ingredientHistory(Request $request, $id)
    {
        abort_unless(Auth::user()->can('view formula ingredient history'), 403);

        $formula = Formula::findOrFail($id);

        $rows = FormulaDetailHistory::with(['creator', 'ingredientMaster'])
            ->where('formula_id', $formula->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        // Riwayat lama yang per-field digabung jadi satu entri per kali edit.
        $grouped = $rows->groupBy(function ($row) {
            return implode('|', [
                $row->formula_detail_id ?? '0',
                $row->created_by ?? '0',
                $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '',
            ]);
        })->map(function ($group) {
            $first = $group->first();
            $ingredient = e($first->ingredientMaster?->name ?? '-');
            $fieldOrder = [
                'ingredient_master_id' => 1, 'phase' => 2, 'supplier_id' => 3,
                'function_id' => 4, 'percentage' => 5, 'quantity_weighted' => 6,
                'note_change' => 7,
            ];
            $parts = $group->sortBy(function ($row) use ($fieldOrder) {
                return $fieldOrder[$row->field_changed] ?? 99;
            })->map(function ($row) {
                return $this->formatHistoryPart($row);
            })->filter()->implode(', ');

            return [
                'id' => $first->id,
                'deskripsi' => 'Bahan <strong>'.$ingredient.'</strong> '.$parts,
                'user' => e($first->creator?->name ?? 'Sistem'),
                'waktu' => $first->created_at ? $first->created_at->format('d/m/Y H:i') : '-',
                'created_at' => $first->created_at ? $first->created_at->getTimestamp() : 0,
            ];
        })->values();

        return DataTables::of($grouped)
            ->addIndexColumn()
            ->addColumn('deskripsi', function ($row) {
                return $row['deskripsi'];
            })
            ->addColumn('user', function ($row) {
                return $row['user'];
            })
            ->addColumn('waktu', function ($row) {
                return $row['waktu'];
            })
            ->rawColumns(['deskripsi'])
            ->make(true);
    }

    private function formatHistoryPart(FormulaDetailHistory $history): string
    {
        $old = $history->old_value ?? [];
        $new = $history->new_value ?? [];

        return match ($history->action) {
            'tambah_bahan' => 'ditambahkan dengan persentase <strong>'.e($this->historyText($new, 'percentage'))."%</strong>",
            'ubah_bahan' => $this->formatIngredientChange($history->field_changed, $old, $new),
            'hapus_bahan' => 'dihapus dari komposisi',
            'hapus_massal' => 'dihapus dari komposisi (massal)',
            'import_komposisi' => $old
                ? 'diganti saat import komposisi'
                : 'ditambahkan saat import komposisi',
            default => e($history->action),
        };
    }

    private function formatIngredientChange(?string $fields, array $old, array $new): string
    {
        $changed = array_values(array_filter(array_map('trim', explode(',', (string) $fields))));
        if (empty($changed)) {
            return 'diubah';
        }

        $parts = [];
        foreach ($changed as $field) {
            $oldText = e($this->historyText($old, $field));
            $newText = e($this->historyText($new, $field));

            $parts[] = match ($field) {
                'ingredient_master_id' => 'bahan diganti dari <strong>'.$oldText.'</strong> menjadi <strong>'.$newText.'</strong>',
                'supplier_id' => 'supplier diubah dari <strong>'.$oldText.'</strong> menjadi <strong>'.$newText.'</strong>',
                'function_id' => 'fungsi diubah dari <strong>'.$oldText.'</strong> menjadi <strong>'.$newText.'</strong>',
                'phase' => 'fase diubah dari <strong>'.$oldText.'</strong> menjadi <strong>'.$newText.'</strong>',
                'percentage' => 'persentase diubah dari <strong>'.$oldText.'%</strong> menjadi <strong>'.$newText.'%</strong>',
                'quantity_weighted' => 'jumlah ditimbang diubah dari <strong>'.$oldText.'</strong> menjadi <strong>'.$newText.'</strong>',
                'note_change' => 'catatan diubah dari <strong>'.$oldText.'</strong> menjadi <strong>'.$newText.'</strong>',
                default => $field.' diubah',
            };
        }

        return implode(', ', $parts);
    }

    private function historyText(array $snapshot, string $field): string
    {
        $nameField = match ($field) {
            'ingredient_master_id' => 'ingredient_master_name',
            'supplier_id' => 'supplier_name',
            'function_id' => 'function_name',
            default => null,
        };

        if ($nameField !== null && array_key_exists($nameField, $snapshot)) {
            return $this->displayHistoryValue($snapshot[$nameField]);
        }
        if (array_key_exists('nama', $snapshot)) {
            return $this->displayHistoryValue($snapshot['nama']);
        }

        return $this->displayHistoryValue($snapshot[$field] ?? null);
    }

    private function displayHistoryValue($value): string
    {
        return ($value === null || $value === '') ? '-' : (string) $value;
    }

    public function materialCheckHistory(Request $request, $id)
    {
        abort_unless(Auth::user()->can('view formula ingredient history'), 403);

        $formula = Formula::findOrFail($id);

        $historyQuery = PpicMaterialCheckDetailHistory::whereHas('check', function ($q) use ($formula) {
            $q->where('formula_id', $formula->id);
        });

        // Ambil nama bahan lama dalam satu query agar tidak N+1.
        $oldIngredientIds = (clone $historyQuery)
            ->whereNotNull('old_value')
            ->pluck('old_value')
            ->map(function ($value) {
                $decoded = $this->decodeHistoryValue($value);

                return $decoded['ingredient_master_id'] ?? null;
            })
            ->filter()
            ->unique()
            ->all();
        $oldIngredientNames = IngredientMaster::whereIn('id', $oldIngredientIds)->pluck('name', 'id');

        $query = PpicMaterialCheckDetailHistory::with(['creator', 'ingredientMaster', 'check.purchaseOrder'])
            ->whereHas('check', function ($q) use ($formula) {
                $q->where('formula_id', $formula->id);
            })
            ->orderByDesc('id');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('check', function ($row) {
                $poNumber = $row->check?->purchaseOrder?->po_number;

                return e($poNumber ? 'PO '.$poNumber : 'Cek #'.($row->check_id ?? '-'));
            })
            ->addColumn('deskripsi', function ($row) use ($oldIngredientNames) {
                return $this->formatMaterialCheckHistory($row, $oldIngredientNames);
            })
            ->addColumn('user', function ($row) {
                return e($row->creator?->name ?? 'Sistem');
            })
            ->addColumn('waktu', function ($row) {
                return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
            })
            ->rawColumns(['deskripsi'])
            ->make(true);
    }

    private function decodeHistoryValue($value): array
    {
        if (empty($value)) {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function formatMaterialCheckHistory(PpicMaterialCheckDetailHistory $history, $oldIngredientNames): string
    {
        $old = $this->decodeHistoryValue($history->old_value);
        $new = $this->decodeHistoryValue($history->new_value);
        $name = e($history->ingredientMaster?->name ?? '-');
        $oldName = e($oldIngredientNames[$old['ingredient_master_id'] ?? null] ?? '-');

        return match ($history->action) {
            'tambah_bahan' => "<strong>{$name}</strong> ditambahkan ke formula",
            'hapus_bahan' => "<strong>{$name}</strong> dihapus dari formula",
            'ubah_persen' => "<strong>{$name}</strong> persentase diubah dari <strong>".e((string) ($old['percentage'] ?? '-'))."%</strong> menjadi <strong>".e((string) ($new['percentage'] ?? '-'))."%</strong>",
            'ganti_bahan' => "Bahan <strong>{$oldName}</strong> diganti menjadi <strong>{$name}</strong>",
            'ganti_supplier' => "<strong>{$name}</strong> - supplier diubah",
            'booking' => "<strong>{$name}</strong> booking batch ".e((string) ($new['batch'] ?? '-'))." qty ".e((string) ($new['qty'] ?? '-')),
            'cancel_booking' => "<strong>{$name}</strong> booking dibatalkan",
            'create_pr' => "<strong>{$name}</strong> PR diajukan: ".e((string) ($new['pr_number'] ?? '-')),
            'cancel_pr' => "<strong>{$name}</strong> PR dibatalkan",
            default => e($history->action),
        };
    }

    public function edit($id)
    {
        $formula = Formula::with(['details.ingredientMaster.technicalIngredients', 'details.function', 'sales', 'sampleRequest.nettoUom'])->findOrFail($id);
        if ($formula->is_customer_request_price) {
            abort_unless(
                Auth::user()->can('edit customer request price formulas') && $formula->status === 'draft' && ! $formula->isLockedByReview(),
                403
            );
        } else {
            abort_unless(Auth::user()->can('edit formulas'), 403);
        }

        if (! $formula->is_customer_request_price) {
            if ($formula->status === 'draft') {
                abort_unless(Auth::user()->can('edit formulas draft'), 403);
            } elseif ($formula->status === 'checking' || $formula->status === 'release') {
                abort_unless(Auth::user()->can('edit formulas checking'), 403);
            }
        }

        $page = 'Edit Formulasi';
        $customers = Customer::all();
        $rndEmployees = Employee::whereHas('division', function ($q) {
            $q->where('code_div', 'RND');
        })->get();
        $companies = Company::orderBy('nama', 'asc')->get();
        $nonSampleIngredientIds = IngredientsTechnical::whereNotNull('ingredient_master_id')
            ->where(function ($q) {
                $q->where('type_stock', '!=', 'sample')
                    ->orWhereNull('type_stock');
            })
            ->pluck('ingredient_master_id')
            ->unique()
            ->values()
            ->toArray();

        $sampleIngredientIds = IngredientsTechnical::where('type_stock', 'sample')
            ->whereNotNull('ingredient_master_id')
            ->whereNotIn('ingredient_master_id', $nonSampleIngredientIds)
            ->pluck('ingredient_master_id')
            ->unique()
            ->values()
            ->toArray();

        $ingredientStatuses = IngredientsTechnical::whereNotNull('ingredient_master_id')
            ->whereIn('status', ['Available', 'Depleted', 'Discontinued'])
            ->select('ingredient_master_id', 'status')
            ->get()
            ->groupBy('ingredient_master_id')
            ->map(function ($group) {
                $priority = ['Discontinued' => 3, 'Depleted' => 2, 'Available' => 1];
                return $group->sortByDesc(fn($item) => $priority[$item->status] ?? 0)->first()->status;
            })
            ->toArray();

        $typeStockMap = IngredientsTechnical::whereIn('ingredient_master_id', $formula->details->pluck('ingredient_master_id'))
            ->whereNotNull('supplier_id')
            ->get()
            ->mapWithKeys(function ($it) {
                return [$it->ingredient_master_id . ':' . $it->supplier_id => $it->type_stock];
            })
            ->toArray();

        $detailHalalMap = $formula->details->mapWithKeys(function ($detail) {
            $technicals = $detail->ingredientMaster?->technicalIngredients ?? collect();
            $technical = $technicals->firstWhere('supplier_id', $detail->supplier_id) ?: $technicals->first();

            return [$detail->id => $technical && $technical->halal_status === 'Halal'];
        })->all();

        $functions = IngredientFunction::all();
        $uoms = Uom::all();

        return view('pages.admin.rnd.formula.edit', compact(
            'page', 'formula', 'customers', 'rndEmployees', 'companies', 'sampleIngredientIds', 'ingredientStatuses', 'typeStockMap', 'detailHalalMap', 'functions', 'uoms'
        ));
    }

    public function searchIngredients(Request $request)
    {
        $search = $request->get('search', '');
        $page   = (int) $request->get('page', 1);
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $query = IngredientMaster::query()
            ->select('m_ingredient_master.*')
            ->selectRaw('IFNULL((SELECT GROUP_CONCAT(DISTINCT m_ingredients_technical.type_stock ORDER BY FIELD(m_ingredients_technical.type_stock, "gudang", "sample")) FROM m_ingredients_technical WHERE m_ingredients_technical.ingredient_master_id = m_ingredient_master.id), "") as type_stocks')
            ->selectRaw('(SELECT MAX(CASE status WHEN "Discontinued" THEN 3 WHEN "Depleted" THEN 2 WHEN "Available" THEN 1 ELSE 0 END) FROM m_ingredients_technical WHERE m_ingredients_technical.ingredient_master_id = m_ingredient_master.id AND status IS NOT NULL) as status_priority')
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('m_ingredients_technical')
                    ->whereColumn('m_ingredients_technical.ingredient_master_id', 'm_ingredient_master.id');
            })
            ->orderBy('name');

        if ($search) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $total   = $query->count();
        $results = $query->limit($limit)->offset($offset)->get();

        $halalStatusMap = IngredientsTechnical::whereIn('ingredient_master_id', $results->pluck('id'))
            ->select('ingredient_master_id', 'type_stock', 'halal_status')
            ->get()
            ->groupBy(fn($item) => $item->ingredient_master_id . '|' . ($item->type_stock ?: 'gudang'))
            ->map(fn($group) => $group->contains(fn($item) => $item->halal_status === 'Halal'))
            ->all();

        return response()->json([
            'results'    => $results->map(function ($im) use ($halalStatusMap) {
                $statusMap = [3 => 'Discontinued', 2 => 'Depleted', 1 => 'Available'];
                $status = $statusMap[(int) $im->status_priority] ?? null;

                $stocks = $im->type_stocks ? array_filter(array_map('trim', explode(',', $im->type_stocks))) : [];
                if (!$stocks) {
                    $stocks = ['gudang'];
                }
                $stocks = array_values(array_unique($stocks));

                return array_map(function ($stock) use ($im, $status, $halalStatusMap) {
                    return [
                        'id'         => $im->id . '|' . $stock,
                        'text'       => $im->name,
                        'type_stock' => $stock,
                        'is_sample'  => $stock === 'sample',
                        'status'     => $status,
                        'is_halal'   => $halalStatusMap[$im->id . '|' . $stock] ?? false,
                    ];
                }, $stocks);
            })->flatten(1),
            'pagination' => [
                'more' => ($offset + $limit) < $total,
            ],
        ]);
    }

    private function resolveFormulaNoForTrial(Formula $formula, $trialNo): array
    {
        $parts = explode('/', $formula->formula_no);
        $parts[2] = Formula::formatTrialSegment($trialNo);
        $candidate = implode('/', $parts);

        $taken = Formula::where('formula_no', $candidate)
            ->where('id', '!=', $formula->id)
            ->exists();

        if (!$taken) {
            return ['formula_no' => $candidate, 'sequence_no' => $formula->sequence_no];
        }

        $formulaCode = $parts[0] ?? null;
        $nextSeq = Formula::nextMonthlySequence($formulaCode === 'CRP' ? 'CRP' : null);
        do {
            $parts[1] = str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $candidate = implode('/', $parts);
            $nextSeq++;
        } while (Formula::where('formula_no', $candidate)
            ->where('id', '!=', $formula->id)
            ->exists());

        return ['formula_no' => $candidate, 'sequence_no' => $nextSeq - 1];
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $formula = Formula::findOrFail($id);
        if ($formula->is_customer_request_price) {
            abort_unless(
                Auth::user()->can('edit customer request price formulas') && $formula->status === 'draft' && ! $formula->isLockedByReview(),
                403
            );
        } else {
            abort_unless(Auth::user()->can('edit formulas'), 403);
        }

        $currentStatus = $formula->status;
        $newStatus = $request->status;

        if ($formula->is_customer_request_price && $newStatus !== null && $newStatus !== $currentStatus) {
            abort(403);
        }

        if ($currentStatus !== $newStatus) {
            if ($currentStatus === 'draft' && $newStatus === 'checking') {
                abort_unless(Auth::user()->can('change status draft to checking'), 403);
            }
            elseif ($currentStatus === 'checking' && $newStatus === 'release') {
                abort_unless(Auth::user()->can('change status checking to release'), 403);
            }
            elseif ($currentStatus === 'checking' && $newStatus === 'draft') {
                abort_unless(Auth::user()->can('change status checking to draft'), 403);
            }
        }

        if (! $formula->is_customer_request_price) {
            if ($currentStatus === 'draft') {
                abort_unless(Auth::user()->can('edit formulas draft'), 403);
            } elseif ($currentStatus === 'checking' || $currentStatus === 'release') {
                abort_unless(Auth::user()->can('edit formulas checking'), 403);
            }
        }

        if ($request->ajax()) {
            $field = array_keys($request->except(['_token', '_method']))[0];
            $value = $request->input($field);
            if ($formula->is_customer_request_price && $field === 'status') {
                abort(403);
            }
            if ($field === 'is_customer_request_price' && filter_var($value, FILTER_VALIDATE_BOOLEAN) !== (bool) $formula->is_customer_request_price) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'is_customer_request_price' => 'Jenis formulasi tidak dapat diubah setelah formulasi dibuat.',
                ]);
            }
            if ($formula->source_formula_id && $field === 'is_customer_request_price' && filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                abort(403);
            }
            if ($formula->source_formula_id && $field === 'for_marketing' && filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                abort(403);
            }

            $rules = [];
            switch ($field) {
                case 'customer_id':
                    $rules[$field] = 'required|exists:m_customer,id';
                    break;
                case 'product_name':
                    $rules[$field] = 'required|string|max:255';
                    break;
                case 'trial_date':
                    $rules[$field] = 'required|date';
                    break;
                case 'trial_no':
                    $rules[$field] = 'required|string|max:50|regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/';
                    break;
                case 'sales_id':
                    $rules[$field] = 'nullable|exists:m_company,id';
                    break;
                case 'formulator_id':
                case 'operator_id':
                    $rules[$field] = 'nullable|exists:m_employee,id';
                    break;
                case 'netto':
                    $rules[$field] = 'required|numeric|min:0.001';
                    break;
                case 'unit':
                    $rules[$field] = 'required|string|max:10';
                    break;
                case 'status':
                    $rules[$field] = 'required|in:draft,checking,release';
                    break;
                case 'notes':
                    $rules[$field] = 'nullable|string';
                    break;
                case 'is_innovation':
                case 'is_customer_request_price':
                case 'for_marketing':
                    $rules[$field] = 'required|in:0,1,true,false';
                    break;
            }

            if (!empty($rules)) {
                $request->validate($rules);
            }

            if ($field === 'for_marketing' && filter_var($value, FILTER_VALIDATE_BOOLEAN) && ! $formula->sales_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'for_marketing' => 'Pilih Sales (Marketing) terlebih dahulu untuk request Untuk Marketing.',
                ]);
            }

            if ($field === 'trial_no') {
                $resolved = $this->resolveFormulaNoForTrial($formula, $value);

                $formula->update([
                    'trial_no' => $value,
                    'formula_no' => $resolved['formula_no'],
                    'sequence_no' => $resolved['sequence_no'],
                    'updated_by' => Auth::id()
                ]);

                $resolvedFormulaNo = $resolved['formula_no'];
            }
            elseif ($field === 'status' && $value !== $formula->status) {
                $oldStatus = $formula->status;
                $formula->update(['status' => $value, 'updated_by' => Auth::id()]);
                $this->notifyFormulaStatusChange($formula, $oldStatus, $value, $user);
            }
            else {
                $formula->update([$field => $value, 'updated_by' => Auth::id()]);

                if ($field === 'is_innovation' && $formula->sample_request_id && ! $formula->source_formula_id) {
                    $formula->sampleRequest()->update(['is_innovation' => filter_var($value, FILTER_VALIDATE_BOOLEAN)]);
                }

                // Customer Request Price / Untuk Marketing / Sales berubah: nomor request R&D mengikuti aturan penomoran.
                if (in_array($field, ['is_customer_request_price', 'for_marketing', 'sales_id'], true)) {
                    $resolvedRequestNo = $this->syncRequestNumber($formula);
                }

                if ($field === 'netto') {
                    foreach ($formula->details as $detail) {
                        $detail->calculateQuantityWeighted();
                        $detail->save();
                    }
                }
            }

            $responseData = [
                'success' => true,
                'message' => 'Field berhasil diperbarui',
                'field' => $field,
                'value' => $value,
                'formula_no' => $resolvedFormulaNo ?? $formula->formula_no,
                'no_request' => $resolvedRequestNo ?? $formula->sampleRequest?->no_request,
                'for_marketing' => (bool) $formula->for_marketing,
            ];

            if ($field === 'status' && $value === 'release') {
                $responseData['redirect_url'] = route('formulas.index');
            }

            return response()->json($responseData);
        }

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'product_name' => 'required|string|max:255',
            'trial_no' => 'required|string|max:50|regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/',
            'trial_date' => 'required|date',
            'sales_id' => 'nullable|exists:m_company,id',
            'formulator_id' => 'nullable|exists:m_employee,id',
            'netto' => 'required|numeric|min:0.001',
            'unit' => 'required|string|max:10',
            'status' => 'required|in:draft,checking,release',
            'notes' => 'nullable|string'
        ]);

        // Formulasi CRP selalu Draft; perubahan status hanya berlaku untuk formulasi inovasi.
        $status = $formula->is_customer_request_price ? 'draft' : $request->status;

        if ($request->trial_no !== $formula->trial_no) {
            $resolved = $this->resolveFormulaNoForTrial($formula, $request->trial_no);
            $newFormulaNo = $resolved['formula_no'];
            $newSequenceNo = $resolved['sequence_no'];

            $formula->update([
                'customer_id' => $request->customer_id,
                'product_name' => $request->product_name,
                'trial_no' => $request->trial_no,
                'formula_no' => $newFormulaNo,
                'sequence_no' => $newSequenceNo,
                'trial_date' => $request->trial_date,
                'sales_id' => $request->sales_id,
                'formulator_id' => $request->formulator_id,
                'netto' => $request->netto,
                'unit' => $request->unit,
                'status' => $status,
                'notes' => $request->notes,
                'updated_by' => Auth::id()
            ]);

            foreach ($formula->details as $detail) {
                $detail->calculateQuantityWeighted();
                $detail->save();
            }
        }
        else {
            $formula->update([
                'customer_id' => $request->customer_id,
                'product_name' => $request->product_name,
                'trial_no' => $request->trial_no,
                'trial_date' => $request->trial_date,
                'sales_id' => $request->sales_id,
                'formulator_id' => $request->formulator_id,
                'netto' => $request->netto,
                'unit' => $request->unit,
                'status' => $status,
                'notes' => $request->notes,
                'updated_by' => Auth::id()
            ]);

            foreach ($formula->details as $detail) {
                $detail->calculateQuantityWeighted();
                $detail->save();
            }
        }

        $statusMessage = '';
        if ($currentStatus !== $newStatus) {
            $this->notifyFormulaStatusChange($formula, $currentStatus, $newStatus, $user);

            $statusLabels = [
                'draft' => 'Draft',
                'checking' => 'Checking',
                'release' => 'Release'
            ];
            $statusMessage = ' Status berhasil diubah dari ' . $statusLabels[$currentStatus] . ' ke ' . $statusLabels[$newStatus] . '.';
        }

        if ($newStatus === 'release') {
            return redirect()->route('formulas.index')
                ->with('success', 'Formulasi berhasil direlease.');
        }

        return redirect()->route('formulas.show', $formula->id)
            ->with('success', 'Formulasi berhasil diperbarui.' . $statusMessage);
    }

    private function notifyFormulaStatusChange($formula, $oldStatus, $newStatus, $user): void
    {
        $statusLabel = match($newStatus) {
            'checking' => 'Checking',
            'release'  => 'Release',
            'draft'    => 'Draft',
            default    => $newStatus
        };

        $oldLabel = match($oldStatus) {
            'draft'    => 'Draft',
            'checking' => 'Checking',
            'release'  => 'Release',
            default    => $oldStatus
        };

        if ($formula->sample_request_id) {
            $sr = SampleRequest::find($formula->sample_request_id);
            if ($sr && $sr->created_by && $sr->created_by !== $user->id) {
                Notification::create([
                    'title'          => "Formulasi {$statusLabel}",
                    'message'        => "Formulasi {$formula->formula_no} berubah dari {$oldLabel} ke {$statusLabel} oleh {$user->name}" .
                                         " untuk Sample Request #{$sr->id}",
                    'type'           => $newStatus === 'release' ? 'success' : 'info',
                    'redirect_url'   => route('marketing.sample-requests.show', $sr->id),
                    'from_user_id'   => $user->id,
                    'to_user_id'     => $sr->created_by,
                ]);
            }
        }

        $rndUsers = User::whereHas('employee.division', function ($q) {
            $q->whereIn('code_div', ['RND', 'R&D']);
        })->where('id', '!=', $user->id)->get();

        $contextLabel = $formula->sample_request_id
            ? " Sample Request #{$formula->sample_request_id}"
            : '';

        foreach ($rndUsers as $rndUser) {
            Notification::create([
                'title'          => "Formulasi {$statusLabel}",
                'message'        => "Formulasi {$formula->formula_no} berubah dari {$oldLabel} ke {$statusLabel} oleh {$user->name}" . $contextLabel,
                'type'           => $newStatus === 'release' ? 'success' : 'info',
                'redirect_url'   => route('formulas.edit', $formula->id),
                'from_user_id'   => $user->id,
                'to_user_id'     => $rndUser->id,
            ]);
        }
    }

    public function destroy($id)
    {
        abort_unless(Auth::user()->can('edit formulas'), 403);

        $formula = Formula::findOrFail($id);
        abort_unless(! $formula->is_customer_request_price, 403);

        if ($formula->status === 'release') {
            return response()->json(['error' => 'Formula yang sudah release tidak dapat dihapus'], 403);
        }

        $formula->delete();

        return response()->json(['message' => 'Formulasi berhasil dihapus']);
    }

    public function createTrial($id, Request $request)
    {
        abort_unless(Auth::user()->can('create trial'), 403);

        $originalFormula = Formula::with('sampleRequest')->findOrFail($id);

        // Trial RnD dari formulasi CRP: patokannya formulasi sebelumnya (LCA), jadi nomor trial lanjut dari LCA dan nomor urut mengikuti LCA.
        if ($originalFormula->is_customer_request_price && ! $request->boolean('is_customer_request_price')) {
            if (! $originalFormula->source_formula_id) {
                return response()->json(['message' => 'Formulasi CRP ini tidak punya formulasi sebelumnya, jadi trial RnD tidak bisa dibuat.'], 422);
            }
            $originalFormula = Formula::with('sampleRequest')->findOrFail($originalFormula->source_formula_id);
        }

        $user = Auth::user();
        $feedbackItemId = $request->get('feedback_item_id'); 

        DB::beginTransaction();
        try {
            $createAsCrp = $originalFormula->is_customer_request_price || $request->boolean('is_customer_request_price');
            // Trial CRP tidak membawa No Request dari formula asal.
            $sampleRequestId = $createAsCrp ? null : $originalFormula->sample_request_id;

            if ($createAsCrp && ! $originalFormula->is_customer_request_price) {
                // Trial CRP dari formula Lab: urutan = urutan CRP terakhir, trial = trial formula Lab asal (LCA/0024/003 -> CRP/0004/003).
                $lastCrpSequence = Formula::where('is_customer_request_price', true)->orderByDesc('id')->value('sequence_no');
                $sequenceNo = str_pad((string) ((int) ($lastCrpSequence ?: Formula::generateFormulaNumber('CRP', '001')['sequence_no'])), 4, '0', STR_PAD_LEFT);
                $trialNo = (string) $originalFormula->trial_no;
                $trialNumbers = [
                    'formula_no' => 'CRP/' . $sequenceNo . '/' . Formula::formatTrialSegment($trialNo) . '/' . now()->format('dmy'),
                    'trial_no' => $trialNo,
                    'sequence_no' => $sequenceNo,
                ];
                if (Formula::where('formula_no', $trialNumbers['formula_no'])->exists()) {
                    throw new \RuntimeException('Nomor formulasi CRP ' . $trialNumbers['formula_no'] . ' sudah ada.');
                }
            } else {
                $trialNumbers = $originalFormula->generateNextTrial();
            }

            $newFormula = $originalFormula->replicate();
            if ($createAsCrp && ! $originalFormula->is_customer_request_price) {
                // Import nanti melanjutkan trial dari formula LCA asal ini.
                $newFormula->source_formula_id = $originalFormula->id;
            }
            $newFormula->formula_no = $trialNumbers['formula_no'];
            $newFormula->trial_no = $createAsCrp
                ? Formula::formatTrialSegment($trialNumbers['trial_no'])
                : $trialNumbers['trial_no'];
            $newFormula->sequence_no = $trialNumbers['sequence_no'] ?? $originalFormula->sequence_no;
            $newFormula->sample_request_id = $sampleRequestId;
            $newFormula->is_customer_request_price = $createAsCrp;
            $newFormula->for_marketing = $createAsCrp && $originalFormula->is_customer_request_price
                ? $originalFormula->for_marketing
                : false;
            $newFormula->status = 'draft';
            $newFormula->total_percentage = 0;
            $newFormula->created_by = $user->id;
            $newFormula->updated_by = null;
            $newFormula->created_at = now();
            $newFormula->updated_at = now();
            
            if (empty($newFormula->sales_id)) {
                $newFormula->sales_id = null;
            }
            if (empty($newFormula->formulator_id)) {
                $newFormula->formulator_id = null;
            }
            if (empty($newFormula->operator_id)) {
                $newFormula->operator_id = null;
            }
            
            $newFormula->save();

            foreach ($originalFormula->details as $detail) {
                $newDetail = $detail->replicate();
                $newDetail->formula_id = $newFormula->id;
                $newDetail->logged_at = now();
                $newDetail->created_at = now();
                $newDetail->updated_at = now();
                $newDetail->save();
            }

            $newFormula->updateTotalPercentage();

            if ($feedbackItemId) {
                FeedbackRevision::create([
                    'feedback_item_id' => $feedbackItemId,
                    'original_formula_id' => $originalFormula->id,
                    'revision_formula_id' => $newFormula->id,
                    'created_by' => $user->id,
                ]);
            }

            DB::commit();

            $redirectUrl = $createAsCrp
                ? (Auth::user()->can('view customer request price formulas')
                    ? route('formulas.show', $newFormula->id)
                    : null)
                : route('formulas.edit', $newFormula->id);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Trial baru berhasil dibuat.',
                    'redirect_url' => $redirectUrl,
                ]);
            }

            return $redirectUrl
                ? redirect($redirectUrl)->with('success', "Trial baru ({$trialNumbers['trial_no']}) berhasil dibuat dari formulasi sebelumnya")
                : back()->with('success', "Trial baru ({$trialNumbers['trial_no']}) berhasil dibuat.");

        }
        catch (\Exception $e) {
            DB::rollback();
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Gagal membuat trial baru: ' . $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Gagal membuat trial baru: ' . $e->getMessage());
        }
    }

    public function print($id)
    {
        $formula = Formula::with([
            'customer', 'formulator', 'operator', 'sales',
            'details.ingredientMaster', 'details.function', 'details.supplier',
            'procedures', 'specification.packagingType'
        ])->findOrFail($id);
        abort_unless(
            $formula->is_customer_request_price
                ? Auth::user()->can('view customer request price formulas')
                : Auth::user()->can('view formulas'),
            403
        );

        $pdf = new FormulaPrintFpdf($formula);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }
    
    private function applyCompanyFilterForRequests($query, $user = null)
    {
        if (!$user) {
            $user = Auth::user();
        }
        
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        $isMarketing = $user->hasRole('MARKETING');
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->get();
                $companyCodes = $userCompanies->pluck('code')->filter()->toArray();
                
                if (!empty($companyCodes)) {
                    $query->where(function($q) use ($companyCodes, $isMarketing) {
                        $q->orWhereIn('t_sample_request.company_id', \App\Models\Company::whereIn('code', $companyCodes)->select('id'));
                        
                        if (!$isMarketing) {
                            $q->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                        }
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company, $isMarketing) {
                    $q->where('t_sample_request.company_id', $company->id);
                    
                    if (!$isMarketing) {
                        $q->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                    }
                });
            }
        }
        
        return $query;
    }
    
    private function applyCompanyFilterForFormulas($query, $user = null)
    {
        if (!$user) {
            $user = Auth::user();
        }
        
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        $isMarketing = $user->hasRole('MARKETING');
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->get();
                $companyCodes = $userCompanies->pluck('code')->filter()->toArray();
                
                if (!empty($companyCodes)) {
                    $query->where(function($q) use ($companyCodes, $isMarketing) {
                        $q->whereHas('sampleRequest', function($srQuery) use ($companyCodes) {
                            $srQuery->where(function($codeQuery) use ($companyCodes) {
                                $codeQuery->orWhereIn('t_sample_request.company_id', \App\Models\Company::whereIn('code', $companyCodes)->select('id'));
                            });
                        });
                        
                        if (!$isMarketing) {
                            $q->orWhereHas('sampleRequest', function($srQuery) {
                                $srQuery->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
                            });
                        }
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company, $isMarketing) {
                    $q->whereHas('sampleRequest', function($srQuery) use ($company) {
                        $srQuery->where('t_sample_request.company_id', $company->id);
                    });
                    
                    if (!$isMarketing) {
                        $q->orWhereHas('sampleRequest', function($srQuery) {
                            $srQuery->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
                        });
                    }
                });
            }
        }
        
        return $query;
    }
    
    public function getSampleRequestDetail($id)
    {
        $user = Auth::user();
        
        $sampleRequest = SampleRequest::with([
            'customer.salesPic',
            'brand',
            'category',
            'creator',
            'updater',
            'nettoUom'
        ])->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => [
                'no_request' => $sampleRequest->no_request,
                'customer_name' => $sampleRequest->customer ? $sampleRequest->customer->full_name : '-',
                'brand_name' => $sampleRequest->brand ? $sampleRequest->brand->brand_name : '-',
                'category_name' => $sampleRequest->category ? $sampleRequest->category->category_name : '-',
                'product_name' => $sampleRequest->product_name,
                'type_request' => $sampleRequest->type_request,
                'product_purpose' => $sampleRequest->product_purpose,
                'sales_pic' => $sampleRequest->customer && $sampleRequest->customer->salesPic ? $sampleRequest->customer->salesPic->name : '-',
                'benchmark' => $sampleRequest->benchmark,
                'target_price' => $sampleRequest->target_price ? 'Rp ' . number_format($sampleRequest->target_price, 0, ',', '.') : '-',
                'distribution_channel' => $sampleRequest->distribution_channel,
                'launching_schedule' => $sampleRequest->launching_schedule ? date('d/m/Y', strtotime($sampleRequest->launching_schedule)) : '-',
                'skin_type' => $sampleRequest->skin_type,
                'product_application' => $sampleRequest->product_application,
                'claim' => $sampleRequest->claim,
                'how_to_use' => $sampleRequest->how_to_use,
                'color' => $sampleRequest->color,
                'fragrance' => $sampleRequest->fragrance,
                'formulation' => $sampleRequest->formulation,
                'netto_value' => $sampleRequest->netto_value,
                'netto_uom' => $sampleRequest->nettoUom ? $sampleRequest->nettoUom->symbol : '-',
                'active_ingredients' => $sampleRequest->active_ingredients,
                'primary_pkg_id' => $sampleRequest->primary_pkg_id,
                'secondary_pkg_id' => $sampleRequest->secondary_pkg_id,
                'note_marketing' => $sampleRequest->note_marketing,
                'note_rnd' => $sampleRequest->note_rnd,
                'status' => $sampleRequest->status,
                'created_by' => $sampleRequest->creator ? $sampleRequest->creator->name : '-',
                'created_at' => $sampleRequest->created_at ? $sampleRequest->created_at->format('d/m/Y H:i') : '-',
                'updated_at' => $sampleRequest->updated_at ? $sampleRequest->updated_at->format('d/m/Y H:i') : '-'
            ]
        ]);
    }

    /**
     * Get formula details with composition for import feature
     */
    public function getFormulaDetails($id)
    {
        $formula = Formula::with([
            'details.ingredientMaster',
            'details.supplier',
            'details.function',
            'customer',
            'sampleRequest'
        ])->findOrFail($id);
        abort_unless(
            Auth::user()->can('view formulas') || Auth::user()->can('view customer request price formulas'),
            403
        );

        return response()->json([
            'id' => $formula->id,
            'formula_no' => $formula->formula_no,
            'product_name' => $formula->product_name,
            'customer' => $formula->customer ? $formula->customer->full_name : null,
            'netto' => $formula->netto,
            'unit' => $formula->unit,
            'total_percentage' => $formula->total_percentage,
            'details' => $formula->details->map(function($detail) {
                return [
                    'id' => $detail->id,
                    'phase' => $detail->phase,
                    'ingredient_master_id' => $detail->ingredient_master_id,
                    'ingredient_master' => $detail->ingredientMaster ? [
                        'id' => $detail->ingredientMaster->id,
                        'name' => $detail->ingredientMaster->name
                    ] : null,
                    'supplier_id' => $detail->supplier_id,
                    'supplier' => $detail->supplier ? [
                        'id' => $detail->supplier->id,
                        'full_name' => $detail->supplier->full_name
                    ] : null,
                    'function_id' => $detail->function_id,
                    'function' => $detail->function ? [
                        'id' => $detail->function->id,
                        'function_name' => $detail->function->function_name
                    ] : null,
                    'percentage' => $detail->percentage,
                    'quantity_weighted' => $detail->quantity_weighted,
                    'note_change' => $detail->note_change
                ];
            })
        ]);
    }

    /**
     * Import composition from another formula
     */
    /** Formulasi CRP boleh diimport jika RnD sudah ACC dan quotation-nya sudah di-ACC marketing. */
    private function crpImportable(int $formulaId): bool
    {
        return Feedback::where('type', Feedback::TYPE_FORMULA_REVIEW)
            ->where('formula_id', $formulaId)
            ->where('decision', Feedback::DECISION_ACCEPTED)
            ->exists()
            && DB::table('t_quotations as q')
                ->join('t_quotation_items as qi', 'qi.quotation_id', '=', 'q.id')
                ->join('t_hpp_calculations as h', 'h.id', '=', 'qi.hpp_calculation_id')
                ->where('q.status', 'approved')
                ->where('h.formula_id', $formulaId)
                ->exists();
    }

    public function importComposition(Request $request, $id)
    {
        abort_unless(Auth::user()->can('edit formulas'), 403);

        $request->validate([
            'source_formula_id' => 'required|exists:t_formula,id'
        ]);

        $targetFormula = Formula::findOrFail($id);
        $sourceFormula = Formula::with('details')->findOrFail($request->source_formula_id);

        // Formulasi CRP hanya bisa diimport setelah RnD ACC dan quotation-nya di-ACC marketing.
        if ($sourceFormula->is_customer_request_price && ! $this->crpImportable($sourceFormula->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Formulasi CRP ini belum bisa diimport (review RnD atau ACC marketing belum lengkap).'
            ], 422);
        }

        // Check if target formula can be edited
        if ($targetFormula->status === 'draft') {
            abort_unless(Auth::user()->can('edit formulas draft'), 403);
        } elseif ($targetFormula->status === 'checking') {
            abort_unless(Auth::user()->can('edit formulas checking'), 403);
        } elseif ($targetFormula->status === 'release') {
            abort_unless(Auth::user()->can('edit formulas checking'), 403);
        }

        if ($sourceFormula->details->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Formula sumber tidak memiliki komposisi'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Catat komposisi lama sebelum dihapus (hanya checking/release).
            $operationId = Str::uuid()->toString();
            $oldDetails = $targetFormula->details()
                ->with(['ingredientMaster', 'supplier', 'function'])
                ->get();
            foreach ($oldDetails as $oldDetail) {
                $this->history->recordDelete($targetFormula, $oldDetail, 'import_komposisi', $operationId);
            }

            // Hapus semua komposisi lama, replace dengan komposisi dari formula sumber
            $targetFormula->details()->delete();

            $importedCount = 0;
            
            foreach ($sourceFormula->details as $sourceDetail) {
                // Create new detail for target formula
                $newDetail = FormulaDetail::create([
                    'formula_id' => $targetFormula->id,
                    'phase' => $sourceDetail->phase,
                    'ingredient_master_id' => $sourceDetail->ingredient_master_id,
                    'supplier_id' => $sourceDetail->supplier_id,
                    'function_id' => $sourceDetail->function_id,
                    'percentage' => $sourceDetail->percentage,
                    'quantity_weighted' => ($sourceDetail->percentage / 100) * $targetFormula->netto,
                    'note_change' => $sourceDetail->note_change,
                    'logged_at' => now()
                ]);
                $this->history->recordCreate($targetFormula, $newDetail, 'import_komposisi', $operationId);

                $importedCount++;
            }

            // Recalculate total percentage
            $totalPercentage = $targetFormula->details()->sum('percentage');
            $targetFormula->update([
                'total_percentage' => $totalPercentage,
                'updated_by' => Auth::id()
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "{$importedCount} bahan berhasil direplace dari {$sourceFormula->formula_no}"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimport komposisi: ' . $e->getMessage()
            ], 500);
        }
    }
}
