<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\SampleRequest;
use App\Models\Customer;
use App\Models\Company;
use App\Models\Employee;
use App\Models\IngredientMaster;
use App\Models\IngredientFunction;
use App\Models\Notification;
use App\Models\ProductCategory;
use App\Models\Uom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Codedge\Fpdf\Facades\Fpdf;

class FormulaController extends Controller
{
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
            ])->whereIn('status', $allowedStatuses)->orderBy('created_at', 'desc');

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
                              ->orWhereHas('customer', function($customerQuery) use ($searchValue) {
                                  $customerQuery->where('nama_customer', 'like', "%{$searchValue}%");
                              });
                        });
                    }
                })
                ->addColumn('formula_no_link', function ($row) {
                return '<a href="' . route('formulas.show', $row->id) . '" class="text-primary"><strong>' . $row->formula_no . '</strong></a>';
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
                    '<span class="text-success"><strong>' . rtrim(rtrim(number_format($row->total_percentage, 3), '0'), '.') . '%</strong></span>' :
                    '<span class="text-warning"><strong>' . rtrim(rtrim(number_format($row->total_percentage, 3), '0'), '.') . '%</strong></span>';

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
                return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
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
                    $actions .= '<li><a href="' . route('formulas.create-trial', $row->id) . '"><i class="fa fa-plus text-success"></i> Trial Baru</a></li>';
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
                ->rawColumns(['formula_no_link', 'sample_request_no', 'product_info', 'team_specs_info', 'trial_sequence_info', 'status_badge', 'action'])
                ->make(true);
        }

        // Calculate stats based on allowed statuses
        $stats = [
            'total_count' => Formula::whereIn('status', $allowedStatuses)->count(),
            'draft_count' => in_array('draft', $allowedStatuses) ?Formula::where('status', 'draft')->count() : 0,
            'checking_count' => in_array('checking', $allowedStatuses) ?Formula::where('status', 'checking')->count() : 0,
            'release_count' => in_array('release', $allowedStatuses) ?Formula::where('status', 'release')->count() : 0,
            'update_count' => in_array('update', $allowedStatuses) ?Formula::where('status', 'update')->count() : 0,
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
            'draft' => in_array('draft', $allowedStatuses) ?Formula::where('status', 'draft')->count() : 0,
            'checking' => in_array('checking', $allowedStatuses) ?Formula::where('status', 'checking')->count() : 0,
            'release' => in_array('release', $allowedStatuses) ?Formula::where('status', 'release')->count() : 0,
            'update' => in_array('update', $allowedStatuses) ?Formula::where('status', 'update')->count() : 0
        ];

        $totalCount = Formula::whereIn('status', $allowedStatuses)->count();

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

        $currentYear = date('Y');
        $currentDate = date('dmy'); 

        $lastFormula = Formula::whereYear('created_at', $currentYear)
            ->orderBy('id', 'desc')
            ->first();

        $sequentialNo = 1;
        if ($lastFormula && $lastFormula->formula_no) {
            // Extract sequential number from formula_no (format: LCA/####/###/ddmmyy)
            $parts = explode('/', $lastFormula->formula_no);
            if (count($parts) >= 2 && is_numeric($parts[1])) {
                $sequentialNo = intval($parts[1]) + 1;
            }
        }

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

    public function create()
    {
        abort_unless(Auth::user()->can('create formulas'), 403);

        $page = 'Buat Formulasi Inovasi';
        $customers = Customer::orderBy('nama_customer', 'asc')
            ->get();
        $categories = ProductCategory::orderBy('category_name', 'asc')->get();
        $rndEmployees = Employee::whereHas('division', function ($q) {
            $q->where('code_div', 'RND');
        })->get();
        $companies = Company::orderBy('nama', 'asc')->get();
        $uoms = Uom::all();

        return view('pages.admin.rnd.formula.create', compact(
            'page', 'customers', 'rndEmployees', 'companies', 'uoms', 'categories'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->can('create formulas'), 403);

        $user = Auth::user();
        $companyCode = $user->company_code ?? 'LRY';

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'category_id' => 'required|exists:m_product_category,id', 
            'type_request' => 'required|string',
            'product_purpose' => 'required|string',
            'product_name' => 'required|string|max:255',
            'trial_no' => 'required|string|max:50',
            'trial_date' => 'required|date',
            'sales_id' => 'nullable|exists:m_company,id',
            'formulator_id' => 'nullable|exists:m_employee,id',
            'netto' => 'required|numeric|min:0.001',
            'unit' => 'required|string|max:10',
            'notes' => 'nullable|string'
        ]);


        $uom = Uom::where('symbol', $request->unit)->first();
        $uomId = $uom ? $uom->id : null;

        DB::beginTransaction();
        try {
            if ($request->has('create_manual_request') && $request->create_manual_request == 1) {
                $newRequestNo = SampleRequest::generateInternalRequestNumber();

                $manualRequest = SampleRequest::create([
                    'no_request' => $newRequestNo,
                    'customer_id' => $request->customer_id,
                    'product_name' => ucwords(strtolower($request->product_name)),
                    'category_id' => $request->category_id,
                    'type_request' => $request->type_request,
                    'product_purpose' => $request->product_purpose,
                    'netto_value' => $request->netto,
                    'netto_uom_id' => $uomId,
                    'status' => 'release',
                    'request_source' => 'rnd',
                    'created_by' => $user->id,
                    'updated_by' => $user->id
                ]);

                $request->merge(['sample_request_id' => $manualRequest->id]);
            }


            $formulaNumbers = Formula::generateFormulaNumber($companyCode, $request->trial_no);

            $formula = Formula::create([
                'formula_no' => $formulaNumbers['formula_no'],
                'trial_no' => $formulaNumbers['trial_no'],
                'sequence_no' => $formulaNumbers['sequence_no'],
                'trial_date' => $request->trial_date,
                'sample_request_id' => $request->sample_request_id,
                'customer_id' => $request->customer_id,
                'product_name' => $request->product_name,
                'sales_id' => $request->sales_id,
                'formulator_id' => $request->formulator_id,
                'operator_id' => null, 
                'netto' => $request->netto,
                'unit' => $request->unit,
                'status' => 'draft',
                'notes' => $request->notes,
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

            return redirect()->route('formulas.edit', $formula->id)
                ->with('success', 'Formulasi berhasil dibuat. Silakan tambahkan komposisi bahan.');

        }
        catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Gagal membuat formulasi: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        abort_unless(Auth::user()->can('view formulas'), 403);

        $formula = Formula::with([
            'sampleRequest', 'customer', 'sales', 'formulator', 'operator',
            'creator', 'updater', 'details.ingredientMaster', 'details.function', 'procedures'
        ])->findOrFail($id);

        $page = 'Detail Formulasi';
        return view('pages.admin.rnd.formula.show', compact('page', 'formula'));
    }

    public function edit($id)
    {
        abort_unless(Auth::user()->can('edit formulas'), 403);

        $formula = Formula::with(['details.ingredientMaster', 'details.function', 'sales', 'sampleRequest.nettoUom'])->findOrFail($id);

        if ($formula->status === 'draft') {
            abort_unless(Auth::user()->can('edit formulas draft'), 403);
        }
        elseif ($formula->status === 'checking') {
            abort_unless(Auth::user()->can('edit formulas checking'), 403);
        }
        elseif ($formula->status === 'release') {
            abort_unless(Auth::user()->can('edit formulas checking'), 403);
        }

        $page = 'Edit Formulasi';
        $customers = Customer::all();
        $rndEmployees = Employee::whereHas('division', function ($q) {
            $q->where('code_div', 'RND');
        })->get();
        $companies = Company::orderBy('nama', 'asc')->get();
        $ingredients = IngredientMaster::all();
        $functions = IngredientFunction::all();
        $uoms = Uom::all();

        return view('pages.admin.rnd.formula.edit', compact(
            'page', 'formula', 'customers', 'rndEmployees', 'companies', 'ingredients', 'functions', 'uoms'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_unless(Auth::user()->can('edit formulas'), 403);

        $user = Auth::user();
        $formula = Formula::findOrFail($id);

        $currentStatus = $formula->status;
        $newStatus = $request->status;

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

        if ($currentStatus === 'draft') {
            abort_unless(Auth::user()->can('edit formulas draft'), 403);
        }
        elseif ($currentStatus === 'checking') {
            abort_unless(Auth::user()->can('edit formulas checking'), 403);
        }
        elseif ($currentStatus === 'release') {
            abort_unless(Auth::user()->can('edit formulas checking'), 403);
        }

        if ($request->ajax()) {
            $field = array_keys($request->except(['_token', '_method']))[0];
            $value = $request->input($field);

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
                    $rules[$field] = 'required|string|max:50';
                    break;
                case 'sales_id':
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
            }

            if (!empty($rules)) {
                $request->validate($rules);
            }

            if ($field === 'trial_no') {
                $currentFormulaNo = $formula->formula_no;
                $formulaNoparts = explode('/', $currentFormulaNo);
                $trialFormatted = str_pad($value, 3, '0', STR_PAD_LEFT);
                $formulaNoparts[2] = $trialFormatted;
                $newFormulaNo = implode('/', $formulaNoparts);

                $formula->update([
                    'trial_no' => $value,
                    'formula_no' => $newFormulaNo,
                    'updated_by' => Auth::id()
                ]);
            }
            elseif ($field === 'status' && $value !== $formula->status) {
                $oldStatus = $formula->status;
                $formula->update(['status' => $value, 'updated_by' => Auth::id()]);
                $this->notifyFormulaStatusChange($formula, $oldStatus, $value, $user);
            }
            else {
                $formula->update([$field => $value, 'updated_by' => Auth::id()]);
            }

            $responseData = [
                'success' => true,
                'message' => 'Field berhasil diperbarui',
                'field' => $field,
                'value' => $value
            ];

            if ($field === 'status' && $value === 'release') {
                $responseData['redirect_url'] = route('formulas.index');
            }

            return response()->json($responseData);
        }

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'product_name' => 'required|string|max:255',
            'trial_no' => 'required|string|max:50',
            'trial_date' => 'required|date',
            'sales_id' => 'nullable|exists:m_company,id',
            'formulator_id' => 'nullable|exists:m_employee,id',
            'netto' => 'required|numeric|min:0.001',
            'unit' => 'required|string|max:10',
            'status' => 'required|in:draft,checking,release',
            'notes' => 'nullable|string'
        ]);

        if ($request->trial_no !== $formula->trial_no) {
            $currentFormulaNo = $formula->formula_no;
            $formulaNoparts = explode('/', $currentFormulaNo);
            $trialFormatted = str_pad($request->trial_no, 3, '0', STR_PAD_LEFT);
            $formulaNoparts[2] = $trialFormatted;
            $newFormulaNo = implode('/', $formulaNoparts);

            $formula->update([
                'customer_id' => $request->customer_id,
                'product_name' => $request->product_name,
                'trial_no' => $request->trial_no,
                'formula_no' => $newFormulaNo,
                'trial_date' => $request->trial_date,
                'sales_id' => $request->sales_id,
                'formulator_id' => $request->formulator_id,
                'netto' => $request->netto,
                'unit' => $request->unit,
                'status' => $request->status,
                'notes' => $request->notes,
                'updated_by' => Auth::id()
            ]);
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
                'status' => $request->status,
                'notes' => $request->notes,
                'updated_by' => Auth::id()
            ]);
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

        if ($formula->status === 'release') {
            return response()->json(['error' => 'Formula yang sudah release tidak dapat dihapus'], 403);
        }

        $formula->delete();

        return response()->json(['message' => 'Formulasi berhasil dihapus']);
    }

    public function createTrial($id, Request $request)
    {
        abort_unless(Auth::user()->can('create trial'), 403);

        $originalFormula = Formula::findOrFail($id);
        $user = Auth::user();
        $feedbackItemId = $request->get('feedback_item_id'); // Ambil dari query parameter

        DB::beginTransaction();
        try {
            $trialNumbers = $originalFormula->generateNextTrial();

            $newFormula = $originalFormula->replicate();
            $newFormula->formula_no = $trialNumbers['formula_no'];
            $newFormula->trial_no = $trialNumbers['trial_no'];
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

            // Jika trial ini dibuat dari feedback revisi, rekam ke tabel t_feedback_revisions
            if ($feedbackItemId) {
                \App\Models\FeedbackRevision::create([
                    'feedback_item_id' => $feedbackItemId,
                    'original_formula_id' => $originalFormula->id,
                    'revision_formula_id' => $newFormula->id,
                    'created_by' => $user->id,
                ]);
            }

            DB::commit();

            return redirect()->route('formulas.edit', $newFormula->id)
                ->with('success', "Trial baru ({$trialNumbers['trial_no']}) berhasil dibuat dari formulasi sebelumnya");

        }
        catch (\Exception $e) {
            DB::rollback();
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

        $packagingName = $formula->specification && $formula->specification->packagingType
            ? $formula->specification->packagingType->package_name
            : '-';

        $salesName = $formula->sales ? $formula->sales->nama : '-';

        Fpdf::AddPage('P', 'A4');
        Fpdf::SetMargins(3, 3, 3);
        Fpdf::SetAutoPageBreak(true, 3);

        $fullWidth = 204;
        $primaryBlue = [17, 85, 204]; 
        $lightBlue = [238, 243, 252];

        $getNbLines = function ($w, $txt) {
            if ($w <= 0)
                return 1;
            $lines = 0;
            $paragraphs = explode("\n", $txt);
            foreach ($paragraphs as $paragraph) {
                $words = explode(' ', $paragraph);
                $lineText = '';
                foreach ($words as $word) {
                    $testLine = ($lineText === '') ? $word : $lineText . ' ' . $word;
                    $testWidth = Fpdf::GetStringWidth($testLine);
                    if ($testWidth > ($w - 1)) {
                        $lines++;
                        $lineText = $word;
                    }
                    else {
                        $lineText = $testLine;
                    }
                }
                $lines++; 
            }
            return max(1, $lines);
        };

        // --- HEADER ---
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        Fpdf::Rect(3, 3, $fullWidth, 12, 'F');

        $logoPath = public_path('assets/Asset 1@3x.png');
        if (file_exists($logoPath)) {
            Fpdf::Image($logoPath, 177, 4, 25);
        }

        Fpdf::SetFont('Arial', 'B', 10);
        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::SetXY(6, 8);
        Fpdf::Cell(100, 5, 'Research & Development', 0, 1, 'L');

        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::SetY(18);

        $colLabel = 35;
        $colValue = 67;

        // --- NOTES SECTION ---
        Fpdf::SetFont('Arial', 'B', 7);
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::Cell($fullWidth, 4, ' KETERANGAN', 0, 1, 'L', true);
        Fpdf::Ln(0.3);

        // Empty notes area with border
        Fpdf::SetFont('Arial', '', 6);
        Fpdf::SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::Cell($fullWidth, 20, '', 1, 1, 'L', true); // 20mm height for notes
        Fpdf::Ln(2);

        // --- SECTION 1: INFORMASI FORMULASI ---
        Fpdf::SetFont('Arial', 'B', 7);
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::Cell($fullWidth, 4, ' INFORMASI FORMULASI', 0, 1, 'L', true);
        Fpdf::Ln(0.3);

        $drawInfoRow = function ($label1, $value1, $label2, $value2) use ($colLabel, $colValue, $primaryBlue, $lightBlue, $getNbLines) {
            Fpdf::SetFont('Arial', '', 6);
            $lines1 = $getNbLines($colValue - 2, $value1);
            $lines2 = $getNbLines($colValue - 2, $value2);
            $maxLines = max($lines1, $lines2);
            $rowHeight = $maxLines * 3;
            if ($rowHeight < 4)
                $rowHeight = 4;

            $currX = Fpdf::GetX();
            $currY = Fpdf::GetY();

            // Left Pair
            Fpdf::SetFont('Arial', 'B', 6);
            Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
            Fpdf::SetTextColor(255, 255, 255);
            Fpdf::Cell($colLabel, $rowHeight, ' ' . $label1, 0, 0, 'L', true);

            Fpdf::SetFont('Arial', '', 6);
            Fpdf::SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
            Fpdf::SetTextColor(0, 0, 0);

            $valX = Fpdf::GetX();
            $valY = Fpdf::GetY();
            Fpdf::Cell($colValue, $rowHeight, '', 0, 0, 'L', true);
            Fpdf::SetXY($valX + 0.5, $valY + ($rowHeight - ($lines1 * 3)) / 2);
            Fpdf::MultiCell($colValue - 1, 3, $value1, 0, 'L');

            Fpdf::SetXY($currX + $colLabel + $colValue, $currY);

            // Right Pair
            Fpdf::SetFont('Arial', 'B', 6);
            Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
            Fpdf::SetTextColor(255, 255, 255);
            Fpdf::Cell($colLabel, $rowHeight, ' ' . $label2, 0, 0, 'L', true);

            Fpdf::SetFont('Arial', '', 6);
            Fpdf::SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
            Fpdf::SetTextColor(0, 0, 0);

            $valX2 = Fpdf::GetX();
            $valY2 = Fpdf::GetY();
            Fpdf::Cell($colValue, $rowHeight, '', 0, 1, 'L', true); 
            Fpdf::SetXY($valX2 + 0.5, $valY2 + ($rowHeight - ($lines2 * 3)) / 2); 
            Fpdf::MultiCell($colValue - 1, 3, $value2, 0, 'L');

            Fpdf::SetY($currY + $rowHeight + 0.2);
        };

        $devDate = $formula->specification && $formula->specification->dev_rnd_date
            ? $formula->specification->dev_rnd_date->format('d/m/Y') : '-';
        $netto = rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit;

        $drawInfoRow('No Formulasi', $formula->formula_no, 'Tanggal Develop', $devDate);
        $drawInfoRow('Customer', $formula->customer->full_name ?? '-', 'Kemasan', $packagingName);
        $drawInfoRow('Produk', $formula->product_name, 'Analyst', $formula->operator->name ?? '-');
        $drawInfoRow('Netto', $netto, 'Formulator', $formula->formulator->name ?? '-');

        Fpdf::Ln(1);

        // --- SECTION 2: SPESIFIKASI ---
        Fpdf::SetFont('Arial', 'B', 7);
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::Cell($fullWidth, 4, ' SPESIFIKASI', 0, 1, 'L', true);
        Fpdf::Ln(0.3);

        $spec = $formula->specification;
        $viscosity = ($spec->range_standard ?? '-') . ' | ' . ($spec->range_result ?? '-');
        $ph = ($spec->ph_standard ?? '-') . ' | ' . ($spec->ph_result ?? '-');

        $drawInfoRow('Bentuk', $spec->form_types ?? '-', 'Aroma', $spec->odor ?? '-');
        $drawInfoRow('Warna', $spec->color ?? '-', 'Viskositas', $viscosity);
        $drawInfoRow('pH', $ph, 'Homogenitas', $spec->homogeneity ?? '-');

        Fpdf::Ln(1);

        // --- SECTION 3: FORMULASI ---
        Fpdf::SetFont('Arial', 'B', 7);
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::Cell($fullWidth, 4, ' FORMULASI', 0, 1, 'L', true);
        Fpdf::Ln(0.3);

        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::SetFont('Arial', 'B', 6);
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);

        $colNo = 6;
        $colFase = 8;
        $colBahan = 62;
        $colPersen = 12;
        $colTimbang = 16;
        $colFungsi = 34;
        $colSupplier = 36;
        $colUpdate = 30;

        Fpdf::Cell($colNo, 6, 'No', 1, 0, 'C', true);
        Fpdf::Cell($colFase, 6, 'Fase', 1, 0, 'C', true);
        Fpdf::Cell($colBahan, 6, 'Nama Bahan Baku', 1, 0, 'C', true);
        Fpdf::Cell($colPersen, 6, '%', 1, 0, 'C', true);
        Fpdf::Cell($colTimbang, 6, 'Ditimbang', 1, 0, 'C', true);
        Fpdf::Cell($colFungsi, 6, 'Fungsi', 1, 0, 'C', true);
        Fpdf::Cell($colSupplier, 6, 'Supplier', 1, 0, 'C', true);
        Fpdf::Cell($colUpdate, 6, 'Penambahan', 1, 1, 'C', true);

        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::SetFont('Arial', '', 6);
        foreach ($formula->details as $index => $detail) {
            $bahan = $detail->ingredientMaster ? $detail->ingredientMaster->name : '-';
            $fungsi = $detail->function ? $detail->function->function_name : '-';
            $supplier = $detail->supplier ? $detail->supplier->full_name : '-';
            $update = $detail->note_change ?: '-';

            // Calc max height
            $nbBahan = $getNbLines($colBahan, $bahan);
            $nbFungsi = $getNbLines($colFungsi, $fungsi);
            $nbSupplier = $getNbLines($colSupplier, $supplier);
            $nbUpdate = $getNbLines($colUpdate, $update);
            $maxNb = max($nbBahan, $nbFungsi, $nbSupplier, $nbUpdate);
            $h = 3 * $maxNb;
            if ($h < 5)
                $h = 5;

            $currX = Fpdf::GetX();
            $currY = Fpdf::GetY();

            // Ensure no page break inside row
            if ($currY + $h > 287) {
                Fpdf::AddPage();
                $currY = Fpdf::GetY();
            }

            // Draw No & Fase (Fixed height h)
            Fpdf::Cell($colNo, $h, $index + 1, 1, 0, 'C');
            Fpdf::Cell($colFase, $h, $detail->phase, 1, 0, 'C');

            // Nama Bahan (Wrapped & Centered)
            $x = Fpdf::GetX();
            $y = Fpdf::GetY();
            Fpdf::Cell($colBahan, $h, '', 1, 0);
            $offsetBahan = ($h - ($nbBahan * 3)) / 2;
            Fpdf::SetXY($x + 0.5, $y + $offsetBahan);
            Fpdf::MultiCell($colBahan - 1, 3, $bahan, 0, 'L');
            Fpdf::SetXY($x + $colBahan, $y);

            // Persen & Timbang (Fixed height h, centered by FPDF)
            Fpdf::Cell($colPersen, $h, rtrim(rtrim(number_format($detail->percentage, 3), '0'), '.'), 1, 0, 'R');
            Fpdf::Cell($colTimbang, $h, rtrim(rtrim(number_format($detail->quantity_weighted, 3), '0'), '.'), 1, 0, 'R');

            // Fungsi (Wrapped & Centered)
            $x = Fpdf::GetX();
            $y = Fpdf::GetY();
            Fpdf::Cell($colFungsi, $h, '', 1, 0);
            $offsetFungsi = ($h - ($nbFungsi * 3)) / 2;
            Fpdf::SetXY($x + 0.5, $y + $offsetFungsi);
            Fpdf::MultiCell($colFungsi - 1, 3, $fungsi, 0, 'L');
            Fpdf::SetXY($x + $colFungsi, $y);

            // Supplier (Wrapped & Centered)
            $x = Fpdf::GetX();
            $y = Fpdf::GetY();
            Fpdf::Cell($colSupplier, $h, '', 1, 0);
            $offsetSupplier = ($h - ($nbSupplier * 3)) / 2;
            Fpdf::SetXY($x + 0.5, $y + $offsetSupplier);
            Fpdf::MultiCell($colSupplier - 1, 3, $supplier, 0, 'L');
            Fpdf::SetXY($x + $colSupplier, $y);

            // Penambahan (Wrapped & Centered)
            $x = Fpdf::GetX();
            $y = Fpdf::GetY();
            Fpdf::Cell($colUpdate, $h, '', 1, 0);
            $offsetUpdate = ($h - ($nbUpdate * 3)) / 2;
            Fpdf::SetXY($x + 0.5, $y + $offsetUpdate);
            Fpdf::MultiCell($colUpdate - 1, 3, $update, 0, 'L');

            Fpdf::SetY($currY + $h);
        }

        // Add 5 empty rows for manual phase additions
        for ($i = 1; $i <= 5; $i++) {
            $emptyRowHeight = 7; // Standard height for empty rows
            
            $currY = Fpdf::GetY();
            // Check if we need a new page
            if ($currY + $emptyRowHeight > 287) {
                Fpdf::AddPage();
                $currY = Fpdf::GetY();
            }
            
            Fpdf::SetFont('Arial', '', 6);
            Fpdf::SetTextColor(0, 0, 0);
            
            // Draw empty cells with borders
            Fpdf::Cell($colNo, $emptyRowHeight, '', 1, 0, 'C');           // No
            Fpdf::Cell($colFase, $emptyRowHeight, '', 1, 0, 'C');         // Fase
            Fpdf::Cell($colBahan, $emptyRowHeight, '', 1, 0, 'L');        // Nama Bahan Baku
            Fpdf::Cell($colPersen, $emptyRowHeight, '', 1, 0, 'R');       // %
            Fpdf::Cell($colTimbang, $emptyRowHeight, '', 1, 0, 'R');      // Ditimbang
            Fpdf::Cell($colFungsi, $emptyRowHeight, '', 1, 0, 'L');       // Fungsi
            Fpdf::Cell($colSupplier, $emptyRowHeight, '', 1, 0, 'L');     // Supplier
            Fpdf::Cell($colUpdate, $emptyRowHeight, '', 1, 1, 'L');       // Penambahan
        }

        Fpdf::SetFont('Arial', 'B', 6);
        Fpdf::Cell($colNo + $colFase + $colBahan, 6, 'TOTAL', 1, 0, 'R');
        Fpdf::Cell($colPersen, 6, rtrim(rtrim(number_format($formula->total_percentage, 3), '0'), '.') . '%', 1, 0, 'R');
        Fpdf::Cell($colTimbang, 6, rtrim(rtrim(number_format($formula->netto, 3), '0'), '.'), 1, 0, 'R');
        Fpdf::Cell($colFungsi + $colSupplier + $colUpdate, 6, '', 1, 1, 'C'); // Empty cells to fill width

        Fpdf::Ln(1);

        // --- SECTION 4: PROSEDUR ---
        Fpdf::SetFont('Arial', 'B', 7);
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::Cell($fullWidth, 4, ' PROSEDUR PEMBUATAN', 0, 1, 'L', true);
        Fpdf::Ln(0.3);

        Fpdf::SetTextColor(255, 255, 255);
        Fpdf::SetFont('Arial', 'B', 6);
        Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);

        $colStep = 24;
        $colProc = $fullWidth - $colStep;
        Fpdf::Cell($colStep, 6, 'Step', 1, 0, 'C', true);
        Fpdf::Cell($colProc, 6, 'Prosedur', 1, 1, 'C', true);

        Fpdf::SetTextColor(0, 0, 0);
        Fpdf::SetFont('Arial', '', 6);
        foreach ($formula->procedures as $proc) {
            $nb = $getNbLines($colProc, $proc->description);
            $h = 3 * $nb;
            if ($h < 7)
                $h = 7;

            $currX = Fpdf::GetX();
            $currY = Fpdf::GetY();
            if ($currY + $h > 287) {
                Fpdf::AddPage();
                $currY = Fpdf::GetY();
            }

            Fpdf::Cell($colStep, $h, $proc->phase, 1, 0, 'C');

            $x = Fpdf::GetX();
            $y = Fpdf::GetY();
            Fpdf::Cell($colProc, $h, '', 1, 0); // Border
            $offsetProc = ($h - ($nb * 3)) / 2;
            Fpdf::SetXY($x, $y + $offsetProc);
            Fpdf::MultiCell($colProc, 3, $proc->description, 0, 'L');

            Fpdf::SetY($currY + $h);
        }

        $filename = 'Formula_' . str_replace('/', '_', $formula->formula_no) . '.pdf';
        return response(Fpdf::Output('S', $filename))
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
                        foreach ($companyCodes as $code) {
                            $q->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                        }
                        
                        if (!$isMarketing) {
                            $q->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
                        }
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = \App\Models\Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company, $isMarketing) {
                    $q->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
                    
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
                                foreach ($companyCodes as $code) {
                                    $codeQuery->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                                }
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
            $company = \App\Models\Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company, $isMarketing) {
                    $q->whereHas('sampleRequest', function($srQuery) use ($company) {
                        $srQuery->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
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
        abort_unless(Auth::user()->can('view formulas'), 403);

        $formula = Formula::with([
            'details.ingredientMaster',
            'details.supplier',
            'details.function',
            'customer',
            'sampleRequest'
        ])->findOrFail($id);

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
    public function importComposition(Request $request, $id)
    {
        abort_unless(Auth::user()->can('edit formulas'), 403);

        $request->validate([
            'source_formula_id' => 'required|exists:t_formula,id'
        ]);

        $targetFormula = Formula::findOrFail($id);
        $sourceFormula = Formula::with('details')->findOrFail($request->source_formula_id);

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
            // Hapus semua komposisi lama, replace dengan komposisi dari formula sumber
            $targetFormula->details()->delete();

            $importedCount = 0;
            
            foreach ($sourceFormula->details as $sourceDetail) {
                // Create new detail for target formula
                \App\Models\FormulaDetail::create([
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
