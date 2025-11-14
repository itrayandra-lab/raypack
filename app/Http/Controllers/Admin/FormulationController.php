<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Employee;
use App\Models\Supplier;
use App\Models\Formulation;
use App\Models\RawMaterial;
use Illuminate\Http\Request;
use App\Models\RequestSample;
use App\Models\FunctionMaterial;
use App\Models\RawMaterialDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\FormulationDetail;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;

class FormulationController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {

            DB::statement("SET lc_time_names = 'id_ID'");

            $query = RequestSample::with(['customer', 'brand'])
                ->where('status', 'release')
                ->orderBy('updated_at', 'desc')
                ->select([
                    'request_samples.id',
                    'request_samples.code',
                    'request_samples.customer_id',
                    'request_samples.brand_id',
                    'request_samples.product_name',
                    'request_samples.created_at',
                    DB::raw("DATE_FORMAT(request_samples.created_at, '%d %M %Y %H:%i') as created_at_text"),
                    
                    DB::raw("(
                        SELECT GROUP_CONCAT(formulations.code SEPARATOR ',') 
                        FROM formulations 
                        WHERE formulations.request_id = request_samples.id 
                        AND formulations.formulation_type = 'prod'
                    ) as formulation_codes"),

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

                ->addColumn('no_formulation', function($row) {
                    if (!$row->formulation_codes) {
                        return '<span class="text-muted">-</span>';
                    }
                    
                    $codes = explode(',', $row->formulation_codes);
                    return collect($codes)->map(fn($code) =>
                        '<span class="text-success font-weight-bold">' . e($code) . '</span>'
                    )->implode('<br>');
                })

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
                                    SELECT GROUP_CONCAT(formulations.code SEPARATOR " ") 
                                    FROM formulations 
                                    WHERE formulations.request_id = request_samples.id 
                                    AND formulations.formulation_type = "prod"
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

        return view('pages.admin.rnd.formulation.index')->with('page', 'Formulation');
    }

    
    public function create($id_request)
    {
        $requestSample = RequestSample::findOrFail($id_request);
        if ($requestSample->status !== 'release') {
            abort(404);
        }
        $user = Auth::user();
        $userSalesCode = $user->employee?->company_code ?? 'ID' . str_pad($user->id, 3, '0', STR_PAD_LEFT);

        $order = Formulation::count() + 1;
        $orderPadded = str_pad($order, 4, '0', STR_PAD_LEFT);
        $dateFormatted = now()->format('dmy');

        $data = [
            'requestSample' => $requestSample,
            'userSalesCode' => $userSalesCode, 
            'orderPadded'   => $orderPadded,
            'dateFormatted' => $dateFormatted, 
            'func'          => FunctionMaterial::orderBy('name', 'asc')->get(),
            'sales'         => Employee::where('divisi', 'Marketing')->get(),
            'analyst'       => Employee::where('divisi', 'RND Analyst')->get(),
            'formulator'    => Employee::where('divisi', 'RND Formulator')->get()
        ];

        return view('pages.admin.rnd.formulation.create', $data)->with('page', 'Formulation');
    }

    public function checkRawMaterialDetail(Request $request)
    {
        try {
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;

                $rawMaterials = RawMaterial::query()
                    ->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('code', 'LIKE', "%{$search}%")
                    ->orderBy('name')
                    ->limit(20)
                    ->get(['id', 'name'])
                    ->map(function ($item) {
                        return [
                            'id'   => $item->id,
                            'text' => $item->name
                        ];
                    });

                return response()->json([
                    'results' => $rawMaterials,
                    'pagination' => ['more' => false]
                ]);
            }

            if ($request->filled('raw_material_id') && !$request->filled('supplier_id')) {
                $supplierIds = RawMaterialDetail::where('raw_material_id', $request->raw_material_id)
                    ->pluck('supplier_id')
                    ->unique();

                $suppliers = Supplier::whereIn('id', $supplierIds)
                    ->orderBy('name')
                    ->get(['id', 'name', 'prefix'])
                    ->map(function ($s) {
                        return [
                            'id'   => $s->id,
                            'text' => ($s->prefix ? $s->prefix . ' ' : '') . $s->name
                        ];
                    });

                return response()->json([
                    'results' => $suppliers,
                    'pagination' => ['more' => false]
                ]);
            }

            if ($request->filled('raw_material_id') && $request->filled('supplier_id')) {
                $detail = RawMaterialDetail::where('raw_material_id', $request->raw_material_id)
                    ->where('supplier_id', $request->supplier_id)
                    ->first();

                if ($detail) {
                    return response()->json([
                        'status' => 'success',
                        'detail' => [
                            'raw_material_detail_id' => $detail->id,
                            'stock' => $detail->stock_quantity ?? 0,
                            'halal_status' => $detail->is_halal ? 'Halal' : 'Statusnya Belum Halal'
                        ]
                    ]);
                }
            }

            return response()->json(['status' => 'error'], 404);

        } catch (\Exception $e) {
            Log::error('checkRawMaterialDetail: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Server error'], 500);
        }
    }


    public function store(Request $request, $request_id)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string',
            'trial' => 'required|string',
            'order' => 'required|string', 
            'sales_id' => 'nullable|exists:employees,id',
            'analyst_id' => 'nullable|exists:employees,id',
            'formulator_id' => 'nullable|exists:employees,id',

            'raw_material_id'        => 'required|exists:raw_materials,id',
            'supplier_id'            => 'required|exists:suppliers,id',

            # Detail fields
            'raw_material_detail_id' => 'nullable|exists:raw_material_details,id',
            'weighing_qty' => 'nullable|numeric|min:0',
            'raw_material_percentage' => 'nullable|numeric|min:0',
            'phase' => 'required|string|max:1',
            'jumlah_timbang' => 'required|numeric|min:0',
            'netto' => 'required|numeric',
            'unit' => 'required|string|max:10',
        ], [
            'raw_material_id.required' => 'Bahan baku harus dipilih',
            'supplier_id.required'     => 'Supplier harus dipilih',
            'code.required' => 'Kode harus diisi',
            'trial.required' => 'Trial harus diisi',
            'order.required' => 'Order harus diisi',
            'sales_id.exists' => 'Sales tidak ditemukan',
            'analyst_id.exists' => 'Analis tidak ditemukan',
            'formulator_id.exists' => 'Formulator tidak ditemukan',
            'raw_material_detail_id.exists' => 'Detail bahan baku tidak ditemukan',
            'weighing_qty.numeric' => 'Quantity penimbangan harus berupa angka',
            'weighing_qty.min' => 'Quantity penimbangan minimal 0',
            'raw_material_percentage.numeric' => 'Persentase bahan baku harus berupa angka',
            'raw_material_percentage.min' => 'Persentase bahan baku minimal 0',
            'phase.required' => 'Phase harus diisi',
            'phase.max' => 'Phase maksimal 1 karakter',
            'jumlah_timbang.required' => 'Jumlah timbang harus diisi',
            'jumlah_timbang.numeric' => 'Jumlah timbang harus berupa angka',
            'jumlah_timbang.min' => 'Jumlah timbang minimal 0',
            'netto.required' => 'Netto harus diisi',
            'netto.numeric' => 'Netto harus berupa angka',
            'unit.required' => 'Unit harus diisi',
            'unit.max' => 'Unit maksimal 10 karakter'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $formulation = null;
            
            DB::transaction(function () use ($request, $request_id, &$formulation) {
                $formulation = Formulation::firstOrCreate(
                    [
                        'request_id' => $request_id,
                        'trial' => $request->trial,
                    ],
                    [
                        'code' => $request->code, 
                        'company_id' => User::find(Auth::id())->employee?->company?->id,
                        'order' => $request->order,
                        'sales_id' => $request->sales_id,
                        'analyst_id' => $request->analyst_id,
                        'formulator_id' => $request->formulator_id,
                        'formulation_type' => 'prod',
                    ]
                );

                FormulationDetail::create([
                    'formulations_id' => $formulation->id,
                    'phase' => $request->phase,
                    'raw_material_id'         => $request->raw_material_id,                   
                    'supplier_id'             => $request->supplier_id,                       
                    'function_materials_id'   => $request->function_materials_id,              
                    'raw_material_detail_id'  => $request->raw_material_detail_id ?? null,
                    'weighing_qty' => $request->weighing_qty,
                    'raw_material_percentage' => $request->raw_material_percentage,
                    'netto' => $request->netto,
                    'unit' => $request->unit,
                    'actual_weighing_qty' => $request->jumlah_timbang,
                ]);

                RequestSample::where('id', $request_id)->update([
                    'updated_at' => now()
                ]);
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Data detail formulasi berhasil disimpan.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in Formulation store: ' . $e->getMessage(), [
                'request' => $request->all(),
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getDetailsData($request_id)
    {
        $query = FormulationDetail::with([
            'rawMaterialDetail.rawMaterial',
            'rawMaterialDetail.supplier',
            'rawMaterialDetail.functionMaterial'
        ])
        ->join('formulations', 'formulations_details.formulations_id', '=', 'formulations.id')
        ->where('formulations.request_id', $request_id)
        ->select('formulations_details.*', 'formulations.code', 'formulations.trial'); 

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('code', function($row){ 
                return $row->code;
            })
            ->addColumn('trial', function($row){ 
                return $row->trial;
            })
            ->addColumn('fungsi', function ($row) {
                return $row->rawMaterialDetail?->functionMaterial?->name ?? 'N/A';
            })
            ->addColumn('bahan_baku', function ($row) {
                return $row->rawMaterialDetail?->rawMaterial?->name ?? 'N/A';
            })
            ->addColumn('supplier', function ($row) {
                $supplier = $row->rawMaterialDetail?->supplier;
                return $supplier ? $supplier->prefix . ' ' . $supplier->name : 'N/A';
            })
            ->addColumn('action', function ($row) {
                $editBtn = '<button class="btn btn-xs btn-primary edit-btn" data-id="' . $row->id . '">Edit</button>';
                $deleteBtn = '<button class="btn btn-xs btn-danger delete-btn" data-id="' . $row->id . '">Hapus</button>';
                return $editBtn . ' ' . $deleteBtn;
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    
    public function getDetail($detail_id)
    {
        $detail = FormulationDetail::with('rawMaterialDetail')->findOrFail($detail_id);
        
        $data = [
            'id' => $detail->id,
            'trial' => $detail->formulation->trial,
            'code_formulation' => $detail->formulation->code,
            'sales_id' => $detail->formulation->sales_id,
            'analyst_id' => $detail->formulation->analyst_id,
            'formulator_id' => $detail->formulation->formulator_id,
            'phase' => $detail->phase,
            'weighing_qty' => $detail->weighing_qty,
            'raw_material_percentage' => $detail->raw_material_percentage,
            'jumlah_timbang' => $detail->actual_weighing_qty,
            'raw_material_detail_id' => $detail->raw_material_detail_id,
            'function_id' => $detail->rawMaterialDetail?->function_materials_id,
            'bahan_baku_id' => $detail->rawMaterialDetail?->raw_material_id,
            'supplier_id' => $detail->rawMaterialDetail?->supplier_id,
        ];
        
        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function updateDetail(Request $request, $detail_id)
    {
        $validator = Validator::make($request->all(), [
            'raw_material_detail_id' => 'required|exists:raw_material_details,id',
            'weighing_qty' => 'required|numeric|min:0',
            'raw_material_percentage' => 'required|numeric|min:0',
            'phase' => 'required|string|max:1',
            'jumlah_timbang' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $detail = FormulationDetail::findOrFail($detail_id);
            $detail->update([
                'phase' => $request->phase,
                'raw_material_detail_id' => $request->raw_material_detail_id,
                'weighing_qty' => $request->weighing_qty,
                'raw_material_percentage' => $request->raw_material_percentage,
                'actual_weighing_qty' => $request->jumlah_timbang,
            ]);

            RequestSample::where('id', $detail?->formulation?->request_id)->update([
                'updated_at' => now()
            ]);

            return response()->json(['status' => 'success', 'message' => 'Detail berhasil diupdate.']);
        } catch (\Exception $e) {
            Log::error('Error updating detail: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Gagal update detail.'], 500);
        }
    }

    public function destroyDetail($detail_id)
    {
        try {
            $detail = FormulationDetail::findOrFail($detail_id);
            $detail->delete();
            return response()->json(['status' => 'success', 'message' => 'Detail berhasil dihapus.']);
        } catch (\Exception $e) {
            Log::error('Error deleting detail: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Gagal menghapus detail.'], 500);
        }
    }

    public function getDetailFormulation(Request $request)
    {
        try {
            $code = $request->input('no_formula');

            if (!$code) {
                return response()->json(['status' => 'error', 'message' => 'Kode formulasi tidak diberikan.'], 400);
            }

            $detail = Formulation::with(['request.customer', 'request']) 
                ->where('code', $code)
                ->first();

            if (!$detail) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Formulasi tidak ditemukan.'
                ], 404);
            }

            $customerName = $detail->request?->customer?->name ?? null;
            $productName  = $detail->request?->product_name ?? null;

            $responseData = $detail->toArray();
            $responseData['customer_name'] = $customerName;
            $responseData['product_name']  = $productName;

            return response()->json([
                'status' => 'success',
                'message' => 'Detail berhasil diambil.',
                'data' => [
                    'code' => $detail->code,
                    'customer_name' => $detail->request?->customer?->name,
                    'product_name'  => $detail->request?->product_name,
                    'formulation_type' => $detail->formulation_type,
                    'created_at' => $detail->updated_at->format('d M Y'),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting formulation detail: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Gagal mengambil detail.'], 500);
        }
    }
}

