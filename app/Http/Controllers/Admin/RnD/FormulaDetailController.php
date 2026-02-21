<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FormulaDetailController extends Controller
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

    private function canEditFormulaStatus($status)
    {
        if ($status === 'draft') {
            return Auth::user()->can('edit formulas draft');
        } elseif ($status === 'checking') {
            return Auth::user()->can('edit formulas checking');
        } elseif ($status === 'release') {
            return Auth::user()->can('edit formulas checking');
        }
        return false;
    }

    public function store(Request $request)
    {
        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'phase' => 'nullable|string|max:10',
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'function_id' => 'nullable|exists:m_ingredient_function,id',
            'percentage' => 'required|numeric|min:0.001|max:100',
            'note_change' => 'nullable|string'
        ]);

        $formula = Formula::findOrFail($request->formula_id);
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        $quantityWeighted = ($request->percentage / 100) * $formula->netto;

        $detail = FormulaDetail::create([
            'formula_id' => $request->formula_id,
            'phase' => $request->phase ?? '-',
            'ingredient_master_id' => $request->ingredient_master_id,
            'supplier_id' => $request->supplier_id,
            'function_id' => $request->function_id,
            'percentage' => $request->percentage,
            'quantity_weighted' => $quantityWeighted,
            'note_change' => $request->note_change,
            'logged_at' => now()
        ]);

        $detail->load(['ingredientMaster', 'supplier', 'function']);

        return response()->json([
            'message' => 'Bahan berhasil ditambahkan',
            'detail' => $detail,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function update(Request $request, $id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        $request->validate([
            'phase' => 'nullable|string|max:10',
            'ingredient_master_id' => 'required|exists:m_ingredient_master,id',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'function_id' => 'nullable|exists:m_ingredient_function,id',
            'percentage' => 'required|numeric|min:0.001|max:100',
            'note_change' => 'nullable|string'
        ]);

        $quantityWeighted = ($request->percentage / 100) * $formula->netto;

        $detail->update([
            'phase' => $request->phase ?? '-',
            'ingredient_master_id' => $request->ingredient_master_id,
            'supplier_id' => $request->supplier_id,
            'function_id' => $request->function_id,
            'percentage' => $request->percentage,
            'quantity_weighted' => $quantityWeighted,
            'note_change' => $request->note_change,
            'logged_at' => now()
        ]);

        return response()->json([
            'message' => 'Bahan berhasil diperbarui',
            'detail' => $detail,
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function destroy($id)
    {
        $detail = FormulaDetail::findOrFail($id);
        $formula = $detail->formula;
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk menghapus komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        $detail->delete();

        return response()->json([
            'message' => 'Bahan berhasil dihapus',
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function recalculate($formulaId)
    {
        $formula = Formula::findOrFail($formulaId);
        
        if (!$this->canEditFormulaStatus($formula->status)) {
            return response()->json(['error' => 'Anda tidak memiliki akses untuk mengedit komposisi formulasi dengan status ' . $formula->status_label . '.'], 403);
        }

        foreach ($formula->details as $detail) {
            $quantityWeighted = ($detail->percentage / 100) * $formula->netto;
            $detail->update(['quantity_weighted' => $quantityWeighted]);
        }

        return response()->json([
            'message' => 'Kalkulasi berhasil diperbarui',
            'total_percentage' => $formula->fresh()->total_percentage,
            'netto' => $formula->netto
        ]);
    }

    public function getSuppliersByIngredient($ingredientId)
    {
        $this->checkRnDAccess();

        $suppliers = Supplier::whereHas('rawMaterials', function ($query) use ($ingredientId) {
            $query->where('ingredient_master_id', $ingredientId);
        })
        ->select('id', 'supplier_name', 'prefix')
        ->get()
        ->map(function ($supplier) {
            return [
                'id' => $supplier->id,
                'supplier_name' => $supplier->supplier_name,
                'prefix' => $supplier->prefix,
                'full_name' => $supplier->full_name, // accessor otomatis
            ];
        });

        return response()->json($suppliers);
    }
}