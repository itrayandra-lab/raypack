<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\SampleRequest;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\IngredientMaster;
use App\Models\IngredientFunction;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FormulaController extends Controller
{
    private function checkRnDAccess()
    {
        $user = Auth::user();
        
        if (method_exists($user, 'hasRole') && $user->hasRole('admin')) {
            return true;
        }
        
        if (!$user->employee || !$user->employee->division || $user->employee->division->code_div !== 'RND') {
            abort(403, 'Akses ditolak: Halaman ini khusus untuk divisi Research & Development.');
        }
        
        return true;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view formulas'), 403);
        
        if ($request->ajax()) {
            $query = Formula::with([
                'sampleRequest', 'customer', 'formulator', 'operator', 'creator'
            ])->orderBy('created_at', 'desc');
            
            $formulas = $query->get();
            
            return DataTables::of($formulas)
                ->addIndexColumn()
                ->addColumn('formula_no_link', function($row) {
                    return '<a href="'.route('formulas.show', $row->id).'" class="text-primary"><strong>'.$row->formula_no.'</strong></a>';
                })
                ->addColumn('sample_request_no', function($row) {
                    return $row->sampleRequest ? $row->sampleRequest->no_request : '-';
                })
                ->addColumn('product_info', function($row) {
                    $customer = $row->customer ? $row->customer->nama_customer : '-';
                    return '<strong>' . $row->product_name . '</strong><br><small class="text-muted">' . $customer . '</small>';
                })
                ->addColumn('team_specs_info', function($row) {
                    $formulator = $row->formulator ? $row->formulator->name : '-';
                    $operator = $row->operator ? $row->operator->name : '-';
                    $percentage = $row->total_percentage == 100 ? 
                        '<span class="text-success"><strong>' . $row->total_percentage . '%</strong></span>' : 
                        '<span class="text-warning"><strong>' . $row->total_percentage . '%</strong></span>';
                    
                    return '<strong>F:</strong> ' . $formulator . '<br>' .
                           '<strong>O:</strong> ' . $operator . '<br>' .
                           '<strong>Netto:</strong> ' . $row->netto . ' ' . $row->unit . ' | ' . $percentage;
                })
                ->addColumn('trial_sequence_info', function($row) {
                    return "Trial {$row->trial_no}<br>Seq {$row->sequence_no}";
                })
                ->addColumn('status_badge', function($row) {
                    return '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                })
                ->addColumn('created_date', function($row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';
                    
                    if (auth()->user()->can('view formulas')) {
                        $actions .= '<li><a href="'.route('formulas.show', $row->id).'"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    }
                    
                    if ($row->status === 'draft' && auth()->user()->can('edit formulas')) {
                        $actions .= '<li><a href="#" class="delete-formula" data-id="'.$row->id.'"><i class="fa fa-trash text-danger"></i> Hapus</a></li>';
                    }
                    
                    $actions .= '</ul></div>';
                    
                    if (!auth()->user()->can('view formulas') && !auth()->user()->can('edit formulas')) {
                        $actions = '<span class="text-muted">Tidak ada aksi tersedia</span>';
                    }
                    
                    return $actions;
                })
                ->addColumn('trial_action', function($row) {
                    if (auth()->user()->can('create trial')) {
                        return '<a href="'.route('formulas.create-trial', $row->id).'" class="btn btn-success btn-xs" title="Buat Trial Baru">
                                    <i class="fa fa-plus"></i> Trial Baru
                                </a>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('edit_action', function($row) {
                    if (in_array($row->status, ['draft', 'in_progress']) && auth()->user()->can('edit formulas')) {
                        return '<a href="'.route('formulas.edit', $row->id).'" class="btn btn-warning btn-xs" title="Edit & Tambah Fase">
                                    <i class="fa fa-edit"></i> Edit/Fase
                                </a>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->rawColumns(['formula_no_link', 'sample_request_no', 'product_info', 'team_specs_info', 'trial_sequence_info', 'status_badge', 'action', 'trial_action', 'edit_action'])
                ->make(true);
        }

        $stats = [
            'total_count' => Formula::count(),
            'draft_count' => Formula::where('status', 'draft')->count(),
            'in_progress_count' => Formula::where('status', 'in_progress')->count(),
            'completed_count' => Formula::where('status', 'completed')->count(),
            'approved_count' => Formula::where('status', 'approved')->count(),
        ];

        $page = 'Formulasi Lab';
        return view('pages.admin.rnd.formula.index', compact('page', 'stats'));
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
            ->leftJoin('m_employee as sales', 'f.sales_id', '=', 'sales.id')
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
                'sales.name as sales_name',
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
        abort_unless(auth()->user()->can('view pending requests'), 403);
        
        if ($request->ajax()) {
            $query = SampleRequest::with(['customer', 'brand', 'category', 'creator'])
                ->where('status', 'release')
                ->whereDoesntHave('formulas')
                ->orderBy('updated_at', 'desc');
            
            $requests = $query->get();
            
            return DataTables::of($requests)
                ->addIndexColumn()
                ->addColumn('customer_name', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('brand_name', function($row) {
                    return $row->brand ? $row->brand->brand_name : '-';
                })
                ->addColumn('category_name', function($row) {
                    return $row->category ? $row->category->category_name : '-';
                })
                ->addColumn('approved_date', function($row) {
                    return $row->updated_at ? $row->updated_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('status_badge', function($row) {
                    return '<span class="badge badge-success">Disetujui - Belum Dikerjakan</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '';
                    
                    if (auth()->user()->can('create formulasi request')) {
                        $actions .= '<a href="'.route('formulas.create-from-request', $row->id).'" class="btn btn-primary btn-sm">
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
        abort_unless(auth()->user()->can('create formulasi request'), 403);
        
        $sampleRequest = SampleRequest::with(['customer', 'brand', 'category'])->findOrFail($sampleRequestId);
        
        if ($sampleRequest->status !== 'release') {
            return redirect()->route('formulas.pending-requests')
                ->with('error', 'Hanya sample request yang sudah disetujui yang bisa dibuat formulasi');
        }

        $page = 'Buat Formulasi dari Sample Request';
        $customers = Customer::all();
        $rndEmployees = Employee::whereHas('division', function($q) {
            $q->where('code_div', 'RND');
        })->get();
        $marketingEmployees = Employee::whereHas('division', function($q) {
            $q->where('code_div', 'MKT');
        })->get();
        $uoms = Uom::all();
        
        return view('pages.admin.rnd.formula.create_from_request', compact(
            'page', 'sampleRequest', 'customers', 'rndEmployees', 'marketingEmployees', 'uoms'
        ));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create formulas'), 403);

        $page = 'Buat Formulasi Baru';
        $approvedRequests = SampleRequest::where('status', 'release')->get();
        $customers = Customer::all();
        $rndEmployees = Employee::whereHas('division', function($q) {
            $q->where('code_div', 'RND');
        })->get();
        $marketingEmployees = Employee::whereHas('division', function($q) {
            $q->where('code_div', 'MKT');
        })->get();
        $uoms = Uom::all();
        
        return view('pages.admin.rnd.formula.create', compact(
            'page', 'approvedRequests', 'customers', 'rndEmployees', 'marketingEmployees', 'uoms'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create formulas'), 403);

        $user = Auth::user();
        $companyCode = $user->company_code ?? 'LRY';

        $request->validate([
            'sample_request_id' => 'required|exists:t_sample_request,id',
            'customer_id' => 'required|exists:m_customer,id',
            'product_name' => 'required|string|max:255',
            'trial_date' => 'required|date',
            'sales_id' => 'nullable|exists:m_employee,id',
            'formulator_id' => 'nullable|exists:m_employee,id',
            'operator_id' => 'nullable|exists:m_employee,id',
            'netto' => 'required|numeric|min:0.001',
            'unit' => 'required|string|max:10',
            'notes' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            $formulaNumbers = Formula::generateFormulaNumber($companyCode);
            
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
                'operator_id' => $request->operator_id,
                'netto' => $request->netto,
                'unit' => $request->unit,
                'status' => 'draft',
                'notes' => $request->notes,
                'created_by' => $user->id
            ]);

            DB::commit();
            
            return redirect()->route('formulas.edit', $formula->id)
                ->with('success', 'Formulasi berhasil dibuat. Silakan tambahkan komposisi bahan.');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Gagal membuat formulasi: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('view formulas'), 403);
        
        $formula = Formula::with([
            'sampleRequest', 'customer', 'sales', 'formulator', 'operator', 
            'creator', 'updater', 'details.ingredientMaster', 'details.function', 'procedures'
        ])->findOrFail($id);
        
        $page = 'Detail Formulasi';
        return view('pages.admin.rnd.formula.show', compact('page', 'formula'));
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit formulas'), 403);
        
        $formula = Formula::with(['details.ingredientMaster', 'details.function'])->findOrFail($id);
        
        if (!in_array($formula->status, ['draft', 'in_progress'])) {
            return redirect()->route('formulas.show', $id)
                ->with('error', 'Formulasi dengan status ' . $formula->status_label . ' tidak bisa diedit');
        }

        $page = 'Edit Formulasi';
        $customers = Customer::all();
        $rndEmployees = Employee::whereHas('division', function($q) {
            $q->where('code_div', 'RND');
        })->get();
        $marketingEmployees = Employee::whereHas('division', function($q) {
            $q->where('code_div', 'MKT');
        })->get();
        $ingredients = IngredientMaster::all();
        $functions = IngredientFunction::all();
        $uoms = Uom::all();
        
        return view('pages.admin.rnd.formula.edit', compact(
            'page', 'formula', 'customers', 'rndEmployees', 'marketingEmployees', 'ingredients', 'functions', 'uoms'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit formulas'), 403);
        
        $formula = Formula::findOrFail($id);
        
        if (!in_array($formula->status, ['draft', 'in_progress'])) {
            return back()->with('error', 'Formulasi dengan status ' . $formula->status_label . ' tidak bisa diedit');
        }

        $request->validate([
            'customer_id' => 'required|exists:m_customer,id',
            'product_name' => 'required|string|max:255',
            'trial_date' => 'required|date',
            'sales_id' => 'nullable|exists:m_employee,id',
            'formulator_id' => 'nullable|exists:m_employee,id',
            'operator_id' => 'nullable|exists:m_employee,id',
            'netto' => 'required|numeric|min:0.001',
            'unit' => 'required|string|max:10',
            'status' => 'required|in:draft,in_progress,completed',
            'notes' => 'nullable|string'
        ]);

        $formula->update([
            'customer_id' => $request->customer_id,
            'product_name' => $request->product_name,
            'trial_date' => $request->trial_date,
            'sales_id' => $request->sales_id,
            'formulator_id' => $request->formulator_id,
            'operator_id' => $request->operator_id,
            'netto' => $request->netto,
            'unit' => $request->unit,
            'status' => $request->status,
            'notes' => $request->notes,
            'updated_by' => Auth::id()
        ]);

        return redirect()->route('formulas.show', $formula->id)
            ->with('success', 'Formulasi berhasil diperbarui');
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('edit formulas'), 403);
        
        $formula = Formula::findOrFail($id);
        
        if ($formula->status !== 'draft') {
            return response()->json(['error' => 'Hanya formulasi dengan status Draft yang bisa dihapus'], 400);
        }

        $formula->delete();

        return response()->json(['message' => 'Formulasi berhasil dihapus']);
    }

    public function createTrial($id)
    {
        abort_unless(auth()->user()->can('create trial'), 403);
        
        $originalFormula = Formula::findOrFail($id);
        $user = Auth::user();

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

            DB::commit();
            
            return redirect()->route('formulas.edit', $newFormula->id)
                ->with('success', "Trial baru ({$trialNumbers['trial_no']}) berhasil dibuat dari formulasi sebelumnya");
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Gagal membuat trial baru: ' . $e->getMessage());
        }
    }
}