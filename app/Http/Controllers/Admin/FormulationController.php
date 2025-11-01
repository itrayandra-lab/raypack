<?php

namespace App\Http\Controllers\Admin;

use App\Models\RequestSample;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use App\Http\Controllers\Controller;

class FormulationController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {

            DB::statement("SET lc_time_names = 'id_ID'");

            $query = RequestSample::with(['customer', 'brand'])
                ->where('status', 'release')
                ->select([
                    'request_samples.id',
                    'request_samples.code',
                    'request_samples.customer_id',
                    'request_samples.brand_id',
                    'request_samples.product_name',
                    'request_samples.created_at',
                    DB::raw("DATE_FORMAT(request_samples.created_at, '%d %M %Y %H:%i') as created_at_text"),
                    DB::raw("(
                        SELECT code FROM formulations 
                        WHERE formulations.request_id = request_samples.id 
                        AND formulations.formulation_type = 'prod' 
                        ORDER BY id DESC LIMIT 1
                    ) as formulation_code"),
                    DB::raw("(
                        SELECT COUNT(*) FROM formulations 
                        WHERE formulations.request_id = request_samples.id 
                        AND formulations.formulation_type = 'prod'
                    ) > 0 as has_formulation")
                ]);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('code', fn($row) =>
                    '<a href="'.route('request-samples.show', $row->id).'" class="text-primary font-weight-bold">'.$row->code.'</a>'
                )
                ->addColumn('no_formulation', fn($row) =>
                    $row->formulation_code
                        ? '<span class="text-success font-weight-bold">'.$row->formulation_code.'</span>'
                        : '<span class="text-muted">-</span>'
                )
                ->editColumn('customer_id', fn($row) => $row->customer?->prefix.' '.$row->customer?->name ?? '-')
                ->editColumn('brand_id', fn($row) => $row->brand?->name ?? '-')
                ->editColumn('created_at_text', fn($row) => $row->created_at_text)
                ->addColumn('is_processed', fn($row) =>
                    $row->has_formulation
                        ? '<span class="badge badge-success">Sudah Dikerjakan</span>'
                        : '<span class="badge badge-danger">Belum Dikerjakan</span>'
                )
                ->addColumn('action', fn($row) =>
                    '<a href="'.route('formulation.create', $row->id).'" class="btn btn-sm btn-primary" title="Add Formulasi">
                        <i class="fa fa-plus"></i> Formulasi
                    </a>'
                )
                ->filter(function ($query) use ($request) {
                    if ($searchValue = $request->search['value']) {
                        $search = strtolower($searchValue);
                        $query->where(function ($q) use ($search) {
                            $q->whereRaw('LOWER(request_samples.code) LIKE ?', ["%{$search}%"])
                              ->orWhereRaw('LOWER(request_samples.product_name) LIKE ?', ["%{$search}%"])
                              ->orWhereRaw('LOWER(DATE_FORMAT(request_samples.created_at, "%d %M %Y %H:%i")) LIKE ?', ["%{$search}%"])
                              ->orWhereRaw('LOWER((
                                  SELECT code FROM formulations 
                                  WHERE formulations.request_id = request_samples.id 
                                  AND formulations.formulation_type = "prod" 
                                  ORDER BY id DESC LIMIT 1
                              )) LIKE ?', ["%{$search}%"])
                              ->orWhereRaw('(
                                  CASE WHEN (
                                      SELECT COUNT(*) FROM formulations 
                                      WHERE formulations.request_id = request_samples.id 
                                      AND formulations.formulation_type = "prod"
                                  ) > 0 THEN "sudah dikerjakan" ELSE "belum dikerjakan" END
                              ) LIKE ?', ["%{$search}%"])
                              ->orWhereHas('customer', fn($c) =>
                                  $c->whereRaw('LOWER(CONCAT(prefix, " ", name)) LIKE ?', ["%{$search}%"])
                              )
                              ->orWhereHas('brand', fn($b) =>
                                  $b->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                              );
                        });
                    }
                })
                ->rawColumns(['code', 'is_processed', 'no_formulation', 'action'])
                ->make(true);
        }

        return view('pages.admin.rnd.formulation.index')->with('page', 'Formulasi');
    }
}