<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\FormulaDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class CustomerRequestPriceFormulaController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->can('view customer request price formulas'), 403);

        if ($request->ajax()) {
            $formulas = Formula::with(['sampleRequest', 'customer'])
                ->where('is_customer_request_price', true)
                ->latest();

            return DataTables::of($formulas)
                ->addIndexColumn()
                ->addColumn('formula_no_link', function (Formula $formula) {
                    return '<a href="' . route('formulas.show', $formula->id) . '"><strong>' . e($formula->formula_no) . '</strong></a>';
                })
                ->addColumn('request_no', fn (Formula $formula) => e($formula->sampleRequest?->no_request ?? '-'))
                ->addColumn('product_info', fn (Formula $formula) => '<strong>' . e($formula->product_name) . '</strong><br><small>' . e($formula->customer?->full_name ?? '-') . '</small>')
                ->addColumn('status_badge', fn (Formula $formula) => '<span class="badge ' . e($formula->status_color) . '">' . e($formula->status_label) . '</span>')
                ->addColumn('created_date', fn (Formula $formula) => $formula->created_at?->format('d/m/Y H:i') ?? '-')
                ->addColumn('action', function (Formula $formula) {
                    $actions = [];
                    if (Auth::user()->can('edit customer request price formulas') && $formula->status === 'draft') {
                        $actions[] = '<a class="btn btn-warning btn-xs" href="' . route('formulas.edit', $formula->id) . '"><i class="fa fa-edit"></i> Edit</a>';
                    }
                    if (Auth::user()->can('delete customer request price formulas') && $formula->status === 'draft') {
                        $actions[] = '<button type="button" class="btn btn-danger btn-xs btn-delete-crp" data-url="' . route('formulas-crp.destroy', $formula->id) . '"><i class="fa fa-trash"></i> Hapus</button>';
                    }
                    if (Auth::user()->can('create trial')) {
                        $actions[] = '<button type="button" class="btn btn-primary btn-xs btn-create-trial" data-url="' . route('formulas.create-trial', $formula->id) . '" data-is-crp="1"><i class="fa fa-plus"></i> Trial Baru</button>';
                    }

                    return implode(' ', $actions);
                })
                ->rawColumns(['formula_no_link', 'request_no', 'product_info', 'status_badge', 'action'])
                ->make(true);
        }

        return view('pages.admin.rnd.formula.crp.index', [
            'page' => 'Formulasi CRP',
        ]);
    }

    public function importIndex()
    {
        abort_unless(
            Auth::user()->can('view customer request price formulas')
                || Auth::user()->can('import customer request price formulas'),
            403
        );

        return view('pages.admin.rnd.formula.crp.import', [
            'page' => 'Import Formulasi CRP',
        ]);
    }

    public function importData(Request $request)
    {
        abort_unless(
            Auth::user()->can('view customer request price formulas')
                || Auth::user()->can('import customer request price formulas'),
            403
        );

        $formulas = Formula::with(['sampleRequest', 'customer'])
            ->where('is_customer_request_price', true)
            ->latest();

        return DataTables::of($formulas)
            ->addIndexColumn()
            ->addColumn('formula_no', fn (Formula $formula) => '<strong>' . e($formula->formula_no) . '</strong>')
            ->addColumn('product_info', fn (Formula $formula) => '<strong>' . e($formula->product_name) . '</strong><br><small>' . e($formula->customer?->full_name ?? '-') . '</small>')
            ->addColumn('request_no', fn (Formula $formula) => e($formula->sampleRequest?->no_request ?? '-'))
            ->addColumn('action', function (Formula $formula) {
                $actions = [];
                if (Auth::user()->can('import customer request price formulas')) {
                    $actions[] = '<button type="button" class="btn btn-primary btn-xs btn-import-crp" data-url="' . route('formulas-crp.import', $formula->id) . '"><i class="fa fa-download"></i> Import ke R&amp;D</button>';
                }
                if (Auth::user()->can('create trial')) {
                    $actions[] = '<button type="button" class="btn btn-default btn-xs btn-create-trial" data-url="' . route('formulas.create-trial', $formula->id) . '" data-is-crp="1"><i class="fa fa-plus"></i> Trial Baru</button>';
                }

                return implode(' ', $actions);
            })
            ->rawColumns(['formula_no', 'product_info', 'request_no', 'action'])
            ->make(true);
    }

    public function import(Request $request, Formula $formula)
    {
        abort_unless(Auth::user()->can('import customer request price formulas'), 403);
        abort_unless($formula->is_customer_request_price, 404);

        $newFormula = DB::transaction(function () use ($formula) {
            $formula->load('details');
            $numbers = Formula::generateFormulaNumber('LCA', '001');
            $now = now();

            $importedFormula = $formula->replicate();
            $importedFormula->formula_no = $numbers['formula_no'];
            $importedFormula->source_formula_id = $formula->id;
            $importedFormula->trial_no = $numbers['trial_no'];
            $importedFormula->sequence_no = $numbers['sequence_no'];
            $importedFormula->trial_date = $now->toDateString();
            $importedFormula->status = 'draft';
            $importedFormula->total_percentage = 0;
            $importedFormula->is_customer_request_price = false;
            $importedFormula->for_marketing = false;
            $importedFormula->created_by = Auth::id();
            $importedFormula->updated_by = null;
            $importedFormula->created_at = $now;
            $importedFormula->updated_at = $now;
            $importedFormula->save();

            foreach ($formula->details as $detail) {
                $importedDetail = $detail->replicate();
                $importedDetail->formula_id = $importedFormula->id;
                $importedDetail->logged_at = $now;
                $importedDetail->created_at = $now;
                $importedDetail->updated_at = $now;
                $importedDetail->save();
            }

            $importedFormula->updateTotalPercentage();

            return $importedFormula;
        });

        return response()->json([
            'success' => true,
            'message' => 'Formulasi CRP berhasil disalin menjadi formulasi LCA.',
            'redirect_url' => route('formulas.edit', $newFormula->id),
        ]);
    }

    public function destroy(Formula $formula)
    {
        abort_unless(Auth::user()->can('delete customer request price formulas'), 403);
        abort_unless($formula->is_customer_request_price, 404);

        if ($formula->status !== 'draft') {
            return response()->json(['message' => 'Formulasi CRP yang sudah Checking atau Release tidak dapat dihapus.'], 422);
        }

        // Formulasi yang sudah dipakai di tempat lain tidak dihapus, karena sebagian relasinya ikut terhapus (cascade).
        $usedIn = [
            'Produk' => DB::table('m_products')->where('formulation_id', $formula->id)->exists(),
            'Permintaan BPOM' => DB::table('t_sample_acc_bpom_request')->where('formula_id', $formula->id)->exists(),
            'Surat Jalan Sample' => DB::table('t_sample_delivery_item')->where('formula_id', $formula->id)->exists(),
            'HPP' => DB::table('t_hpp_calculations')->where('formula_id', $formula->id)->exists(),
        ];
        $blocked = array_keys(array_filter($usedIn));
        if ($blocked !== []) {
            return response()->json([
                'message' => 'Formulasi CRP tidak dapat dihapus karena sudah dipakai di: ' . implode(', ', $blocked) . '.',
            ], 422);
        }

        $formula->delete();

        return response()->json(['message' => 'Formulasi CRP berhasil dihapus.']);
    }
}
