<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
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
            $formulas = Formula::with(['procedures' => function($query) {
                $query->orderBy('step_no');
            }, 'customer', 'sampleRequest'])
            ->whereHas('procedures')
            ->get();
            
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
                    $count = $row->procedures->count();
                    return '<span class="badge badge-info">' . $count . ' Step</span>';
                })
                ->addColumn('last_updated', function($row) {
                    $lastProcedure = $row->procedures->sortByDesc('logged_at')->first();
                    return $lastProcedure ? $lastProcedure->logged_at->format('d/m/Y H:i') : '-';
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
                ->rawColumns(['formula_info', 'procedure_count', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'Prosedur Pembuatan';
        return view('pages.admin.rnd.procedure.index', compact('page'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create procedures'), 403);
        
        $formulas = Formula::with(['customer', 'specification', 'details.ingredientMaster', 'details.function'])->get();
        
        $page = 'Buat Prosedur Pembuatan';
        return view('pages.admin.rnd.procedure.create', compact('page', 'formulas'));
    }

    public function print($formulaId)
    {
        abort_unless(auth()->user()->can('view procedures'), 403);

        $formula = Formula::with([
            'customer', 'formulator', 'operator', 'sales',
            'procedures',
        ])->findOrFail($formulaId);

        $primaryBlue = [17, 85, 204];
        $lightBlue   = [238, 243, 252];
        $fullWidth   = 204;

        $getNbLines = function ($w, $txt) {
            if ($w <= 0) return 1;
            $lines = 0;
            foreach (explode("\n", $txt) as $paragraph) {
                $lineText = '';
                foreach (explode(' ', $paragraph) as $word) {
                    $test = $lineText === '' ? $word : $lineText . ' ' . $word;
                    if (\Fpdf::GetStringWidth($test) > ($w - 1)) {
                        $lines++;
                        $lineText = $word;
                    } else {
                        $lineText = $test;
                    }
                }
                $lines++;
            }
            return max(1, $lines);
        };

        \Fpdf::AddPage('P', 'A4');
        \Fpdf::SetMargins(3, 3, 3);
        \Fpdf::SetAutoPageBreak(true, 3);

        // ── HEADER ────────────────────────────────────────────────────────────
        \Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        \Fpdf::Rect(3, 3, $fullWidth, 12, 'F');

        $logoPath = public_path('assets/Asset 1@3x.png');
        if (file_exists($logoPath)) \Fpdf::Image($logoPath, 177, 4, 25);

        \Fpdf::SetFont('Arial', 'B', 10);
        \Fpdf::SetTextColor(255, 255, 255);
        \Fpdf::SetXY(6, 8);
        \Fpdf::Cell(100, 5, 'Research & Development', 0, 1, 'L');
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetY(18);

        // ── KETERANGAN ────────────────────────────────────────────────────────
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        \Fpdf::SetTextColor(255, 255, 255);
        \Fpdf::Cell($fullWidth, 4, ' KETERANGAN', 0, 1, 'L', true);
        \Fpdf::Ln(0.3);
        \Fpdf::SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::Cell($fullWidth, 20, '', 1, 1, 'L', true);
        \Fpdf::Ln(2);

        // ── INFORMASI FORMULASI ───────────────────────────────────────────────
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        \Fpdf::SetTextColor(255, 255, 255);
        \Fpdf::Cell($fullWidth, 4, ' INFORMASI FORMULASI', 0, 1, 'L', true);
        \Fpdf::Ln(0.3);

        $colLabel = 35;
        $colValue = 67;

        $drawInfoRow = function ($l1, $v1, $l2, $v2) use ($colLabel, $colValue, $primaryBlue, $lightBlue, $getNbLines) {
            $lines1 = $getNbLines($colValue - 2, $v1);
            $lines2 = $getNbLines($colValue - 2, $v2);
            $rowH   = max(max($lines1, $lines2) * 3, 4);
            $currY  = \Fpdf::GetY();

            \Fpdf::SetFont('Arial', 'B', 6);
            \Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
            \Fpdf::SetTextColor(255, 255, 255);
            \Fpdf::Cell($colLabel, $rowH, ' ' . $l1, 0, 0, 'L', true);

            \Fpdf::SetFont('Arial', '', 6);
            \Fpdf::SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
            \Fpdf::SetTextColor(0, 0, 0);
            $vx = \Fpdf::GetX(); $vy = \Fpdf::GetY();
            \Fpdf::Cell($colValue, $rowH, '', 0, 0, 'L', true);
            \Fpdf::SetXY($vx + 0.5, $vy + ($rowH - $lines1 * 3) / 2);
            \Fpdf::MultiCell($colValue - 1, 3, $v1, 0, 'L');

            \Fpdf::SetXY(\Fpdf::GetX() + $colLabel + $colValue - \Fpdf::GetX() + 3 + $colLabel + $colValue, $currY);
            // right pair
            \Fpdf::SetXY(3 + $colLabel + $colValue, $currY);
            \Fpdf::SetFont('Arial', 'B', 6);
            \Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
            \Fpdf::SetTextColor(255, 255, 255);
            \Fpdf::Cell($colLabel, $rowH, ' ' . $l2, 0, 0, 'L', true);

            \Fpdf::SetFont('Arial', '', 6);
            \Fpdf::SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
            \Fpdf::SetTextColor(0, 0, 0);
            $vx2 = \Fpdf::GetX(); $vy2 = \Fpdf::GetY();
            \Fpdf::Cell($colValue, $rowH, '', 0, 1, 'L', true);
            \Fpdf::SetXY($vx2 + 0.5, $vy2 + ($rowH - $lines2 * 3) / 2);
            \Fpdf::MultiCell($colValue - 1, 3, $v2, 0, 'L');

            \Fpdf::SetY($currY + $rowH + 0.2);
        };

        $netto = rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit;
        $drawInfoRow('No Formulasi',  $formula->formula_no,              'Tanggal Trial', $formula->trial_date ? $formula->trial_date->format('d/m/Y') : '-');
        $drawInfoRow('Customer',      $formula->customer->full_name ?? '-', 'Analyst',    $formula->operator->name ?? '-');
        $drawInfoRow('Produk',        $formula->product_name,            'Formulator',    $formula->formulator->name ?? '-');
        $drawInfoRow('Netto',         $netto,                            'Sales',         $formula->sales->nama ?? '-');

        \Fpdf::Ln(1);

        // ── PROSEDUR PEMBUATAN ────────────────────────────────────────────────
        \Fpdf::SetFont('Arial', 'B', 7);
        \Fpdf::SetFillColor($primaryBlue[0], $primaryBlue[1], $primaryBlue[2]);
        \Fpdf::SetTextColor(255, 255, 255);
        \Fpdf::Cell($fullWidth, 4, ' PROSEDUR PEMBUATAN', 0, 1, 'L', true);
        \Fpdf::Ln(0.3);

        $colStep = 24;
        $colProc = $fullWidth - $colStep;

        \Fpdf::SetFont('Arial', 'B', 6);
        \Fpdf::Cell($colStep, 6, 'Step', 1, 0, 'C', true);
        \Fpdf::Cell($colProc, 6, 'Prosedur', 1, 1, 'C', true);

        \Fpdf::SetTextColor(0, 0, 0);
        \Fpdf::SetFont('Arial', '', 6);

        foreach ($formula->procedures->sortBy('step_no') as $proc) {
            $nb = $getNbLines($colProc, $proc->description);
            $h  = max($nb * 3, 7);

            if (\Fpdf::GetY() + $h > 287) {
                \Fpdf::AddPage();
            }

            $currY = \Fpdf::GetY();
            \Fpdf::Cell($colStep, $h, $proc->phase . ' - ' . $proc->step_no, 1, 0, 'C');

            $x = \Fpdf::GetX(); $y = \Fpdf::GetY();
            \Fpdf::Cell($colProc, $h, '', 1, 0);
            \Fpdf::SetXY($x, $y + ($h - $nb * 3) / 2);
            \Fpdf::MultiCell($colProc, 3, $proc->description, 0, 'L');
            \Fpdf::SetY($currY + $h);
        }

        // 3 baris kosong untuk catatan manual
        for ($i = 0; $i < 3; $i++) {
            if (\Fpdf::GetY() + 7 > 287) \Fpdf::AddPage();
            \Fpdf::Cell($colStep, 7, '', 1, 0, 'C');
            \Fpdf::Cell($colProc, 7, '', 1, 1, 'L');
        }

        $filename = 'Prosedur_' . str_replace('/', '_', $formula->formula_no) . '.pdf';
        return response(\Fpdf::Output('S', $filename))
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
            'total_percentage' => rtrim(rtrim(number_format($formula->total_percentage, 3), '0'), '.'),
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