<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\FormulaProcedure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class FormulaProcedureController extends Controller
{
    public function index(Request $request, $formulaId)
    {
        $formula = Formula::with(['sampleRequest', 'customer'])->findOrFail($formulaId);
        
        if ($request->ajax()) {
            $procedures = FormulaProcedure::where('formula_id', $formulaId)
                ->orderBy('step_no')
                ->get();
            
            return DataTables::of($procedures)
                ->addIndexColumn()
                ->addColumn('step_display', function($row) {
                    return '<span class="badge badge-primary">Step ' . $row->step_no . '</span>';
                })
                ->addColumn('description_preview', function($row) {
                    $preview = strlen($row->description) > 100 
                        ? substr($row->description, 0, 100) . '...' 
                        : $row->description;
                    return '<div class="text-wrap">' . nl2br(e($preview)) . '</div>';
                })
                ->addColumn('logged_time', function($row) {
                    return $row->logged_at->format('d/m/Y H:i:s');
                })
                ->addColumn('action', function($row) {
                    return '
                        <div class="btn-group">
                            <button type="button" class="btn btn-info btn-xs view-procedure" data-id="'.$row->id.'" title="Detail">
                                <i class="fa fa-eye"></i>
                            </button>
                            <button type="button" class="btn btn-warning btn-xs edit-procedure" data-id="'.$row->id.'" title="Edit">
                                <i class="fa fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-danger btn-xs delete-procedure" data-id="'.$row->id.'" title="Hapus">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    ';
                })
                ->rawColumns(['step_display', 'description_preview', 'action'])
                ->make(true);
        }
        
        $page = 'Prosedur Pembuatan - ' . $formula->product_name;
        return view('pages.admin.rnd.formula_procedure.index', compact('page', 'formula'));
    }

    public function store(Request $request, $formulaId)
    {
        $formula = Formula::findOrFail($formulaId);
        
        $request->validate([
            'description' => 'required|string|min:10'
        ]);

        // Get next step number
        $nextStepNo = FormulaProcedure::where('formula_id', $formulaId)->max('step_no') + 1;

        $procedure = FormulaProcedure::create([
            'formula_id' => $formulaId,
            'step_no' => $nextStepNo,
            'description' => $request->description,
            'logged_at' => now()
        ]);

        return response()->json([
            'message' => 'Prosedur berhasil ditambahkan',
            'procedure' => $procedure
        ]);
    }

    public function show($formulaId, $id)
    {
        $procedure = FormulaProcedure::where('formula_id', $formulaId)->findOrFail($id);
        return response()->json($procedure);
    }

    public function update(Request $request, $formulaId, $id)
    {
        $procedure = FormulaProcedure::where('formula_id', $formulaId)->findOrFail($id);
        
        $request->validate([
            'description' => 'required|string|min:10'
        ]);

        $procedure->update([
            'description' => $request->description,
            'logged_at' => now() // Update timestamp when edited
        ]);

        return response()->json([
            'message' => 'Prosedur berhasil diperbarui',
            'procedure' => $procedure
        ]);
    }

    public function destroy($formulaId, $id)
    {
        $procedure = FormulaProcedure::where('formula_id', $formulaId)->findOrFail($id);
        $stepNo = $procedure->step_no;
        
        $procedure->delete();

        // Reorder remaining steps
        FormulaProcedure::where('formula_id', $formulaId)
            ->where('step_no', '>', $stepNo)
            ->decrement('step_no');

        return response()->json(['message' => 'Prosedur berhasil dihapus']);
    }

    public function reorder(Request $request, $formulaId)
    {
        $request->validate([
            'procedures' => 'required|array',
            'procedures.*.id' => 'required|exists:t_formula_procedure,id',
            'procedures.*.step_no' => 'required|integer|min:1'
        ]);

        foreach ($request->procedures as $procedureData) {
            FormulaProcedure::where('id', $procedureData['id'])
                ->where('formula_id', $formulaId)
                ->update([
                    'step_no' => $procedureData['step_no'],
                    'logged_at' => now()
                ]);
        }

        return response()->json(['message' => 'Urutan prosedur berhasil diperbarui']);
    }
}