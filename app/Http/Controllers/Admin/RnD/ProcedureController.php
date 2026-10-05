<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Fpdf\ProcedurePrintFpdf;
use App\Models\Formula;
use App\Models\FormulaProcedure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProcedureController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view procedures'), 403);
        
        if ($request->ajax()) {
            $lastLoggedAtSub = FormulaProcedure::selectRaw('MAX(logged_at)')
                ->whereColumn('formula_id', 't_formula.id');

            $formulas = Formula::query()
                ->with(['customer'])
                ->select('t_formula.*')
                ->addSelect([
                    'last_logged_at' => $lastLoggedAtSub,
                ])
                ->whereHas('procedures')
                ->withCount('procedures');

            return DataTables::of($formulas)
                ->addIndexColumn()
                ->addColumn('formula_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('procedures.show', $row->id) . '" class="text-primary" style="text-decoration: none;">
                                <strong>' . $row->formula_no . '</strong>
                            </a><br>
                            <span class="text-muted">' . $row->product_name . '</span>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('procedure_count', function($row) {
                    $count = $row->procedures_count;
                    return '<span class="badge badge-info">' . $count . ' Step</span>';
                })
                ->addColumn('last_updated', function($row) {
                    return $row->last_logged_at ? \Carbon\Carbon::parse($row->last_logged_at)->format('d/m/Y H:i') : '-';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div style="display:flex;gap:4px;flex-wrap:wrap;">';
                    
                    $actions .= '<a href="' . route('procedures.print', $row->id) . '" class="btn btn-success btn-xs" title="Print PDF" target="_blank">
                                    <i class="fa fa-print"></i>
                                </a>';

                    if (auth()->user()->can('edit procedures')) {
                        $actions .= '<a href="' . route('procedures.edit', $row->id) . '" class="btn btn-warning btn-xs" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>';
                    }
                    
                    if (auth()->user()->can('delete procedures')) {
                        $actions .= '<button type="button" class="btn btn-danger btn-xs delete-procedures" data-id="'.$row->id.'" title="Hapus Semua">
                                        <i class="fa fa-trash"></i>
                                    </button>';
                    }
                    
                    $actions .= '</div>';
                    
                    if (!auth()->user()->can('edit procedures') && !auth()->user()->can('delete procedures')) {
                        $actions = '<a href="' . route('procedures.print', $row->id) . '" class="btn btn-success btn-xs" title="Print PDF" target="_blank">
                                        <i class="fa fa-print"></i>
                                    </a>';
                    }
                    
                    return $actions;
                })
                ->filterColumn('formula_info', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('formula_no', 'like', "%{$keyword}%")
                          ->orWhere('product_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('customer_info', function($query, $keyword) {
                    $query->whereHas('customer', function($q) use ($keyword) {
                        $q->where('nama_customer', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['formula_info', 'procedure_count', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'Prosedur Pembuatan';
        return view('pages.admin.rnd.procedure.index', compact('page'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create procedures'), 403);
        
        $page = 'Buat Prosedur Pembuatan';
        return view('pages.admin.rnd.procedure.create', compact('page'));
    }

    public function print($formulaId)
    {
        abort_unless(auth()->user()->can('view procedures'), 403);

        $formula = Formula::with([
            'customer', 'formulator', 'operator', 'sales',
            'procedures',
        ])->findOrFail($formulaId);

        $pdf = new ProcedurePrintFpdf($formula);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create procedures'), 403);
        
        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'procedures' => 'required|array|min:1',
            'procedures.*.phase' => 'required|string',
            'procedures.*.description' => 'required|string|min:10'
        ]);

        DB::beginTransaction();
        try {
            $formula = Formula::findOrFail($request->formula_id);
            
            $currentMaxStep = FormulaProcedure::where('formula_id', $request->formula_id)->max('step_no') ?? 0;
            
            foreach ($request->procedures as $index => $procedureData) {
                FormulaProcedure::create([
                    'formula_id' => $request->formula_id,
                    'phase' => strtoupper($procedureData['phase']),
                    'step_no' => $currentMaxStep + $index + 1,
                    'description' => $procedureData['description'],
                    'logged_at' => now()
                ]);
            }
            
            DB::commit();
            
            return redirect()->route('procedures.index')->with('success', 'Prosedur pembuatan berhasil ditambahkan untuk formulasi ' . $formula->formula_no);
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('view procedures'), 403);
        
        $formula = Formula::with(['procedures' => function($query) {
            $query->orderBy('step_no');
        }, 'customer', 'sampleRequest'])->findOrFail($id);
        
        $page = 'Detail Prosedur - ' . $formula->product_name;
        return view('pages.admin.rnd.procedure.show', compact('page', 'formula'));
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit procedures'), 403);
        
        $formula = Formula::with(['procedures' => function($query) {
            $query->orderBy('step_no');
        }, 'customer'])->findOrFail($id);
        
        $page = 'Edit Prosedur - ' . $formula->product_name;
        return view('pages.admin.rnd.procedure.edit', compact('page', 'formula'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit procedures'), 403);
        
        $request->validate([
            'procedures' => 'required|array|min:1',
            'procedures.*.phase' => 'required|string',
            'procedures.*.description' => 'required|string|min:10'
        ]);

        DB::beginTransaction();
        try {
            $formula = Formula::findOrFail($id);
            
            // Delete existing procedures
            FormulaProcedure::where('formula_id', $id)->delete();
            
            // Create new procedures
            foreach ($request->procedures as $index => $procedureData) {
                FormulaProcedure::create([
                    'formula_id' => $id,
                    'phase' => strtoupper($procedureData['phase']),
                    'step_no' => $index + 1,
                    'description' => $procedureData['description'],
                    'logged_at' => now()
                ]);
            }
            
            DB::commit();
            
            return redirect()->route('procedures.index')->with('success', 'Prosedur pembuatan berhasil diperbarui untuk formulasi ' . $formula->formula_no);
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('delete procedures'), 403);
        
        try {
            $formula = Formula::findOrFail($id);
            FormulaProcedure::where('formula_id', $id)->delete();
            
            return response()->json([
                'message' => 'Semua prosedur untuk formulasi ' . $formula->formula_no . ' berhasil dihapus'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getByFormula($id)
    {
        $formula = Formula::with('procedures')->findOrFail($id);

        return response()->json([
            'formula_no' => $formula->formula_no,
            'procedures' => $formula->procedures->map(fn($p) => [
                'phase'       => $p->phase,
                'description' => $p->description,
            ]),
        ]);
    }

    public function getFormulaInfo($id)
    {
        $formula = Formula::with([
            'customer', 
            'specification.packagingType',
            'details.ingredientMaster', 
            'details.function',
            'details.supplier'
        ])->findOrFail($id);
        
        $spec = $formula->specification;
        $viscosity = ($spec->range_standard ?? '-') . ' | ' . ($spec->range_result ?? '-');
        $ph = ($spec->ph_standard ?? '-') . ' | ' . ($spec->ph_result ?? '-');
        $viscosityTime = ($spec->viscosity_time_standard ?? '-') . ' | ' . ($spec->viscosity_time_result ?? '-');
        
        $ingredients = $formula->details->map(function($detail, $index) {
            return [
                'no' => $index + 1,
                'phase' => $detail->phase ?? '-',
                'name' => $detail->ingredientMaster ? $detail->ingredientMaster->name : '-',
                'percentage' => rtrim(rtrim(number_format($detail->percentage, 3), '0'), '.'),
                'function' => $detail->function ? $detail->function->function_name : '-',
                'supplier' => $detail->supplier ? $detail->supplier->full_name : '-'
            ];
        });
        
        return response()->json([
            'formula_no' => $formula->formula_no,
            'product_name' => $formula->product_name,
            'customer_name' => $formula->customer ? $formula->customer->full_name : '-',
            'trial_no' => $formula->trial_no,
            'status' => $formula->status_label,
            'netto' => rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit,
            'total_percentage' => rtrim(rtrim(number_format($formula->total_percentage, 4), '0'), '.'),
            'specification' => [
                'form' => $spec->form_types ?? '-',
                'color' => $spec->color ?? '-',
                'odor' => $spec->odor ?? '-',
                'viscosity' => $viscosity,
                'viscosity_time' => $viscosityTime,
                'ph' => $ph,
                'homogeneity' => $spec->homogeneity ?? '-',
                'packaging' => $spec && $spec->packagingType ? $spec->packagingType->package_name : '-'
            ],
            'ingredients' => $ingredients
        ]);
    }
}