<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Brands;
use App\Models\Customer;
use App\Models\Packagings;
use Illuminate\Http\Request;
use App\Models\RequestSample;
use App\Models\CategoryProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class RequestSampleController extends Controller
{
    /**
     * Display a listing of the request samples.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {

            DB::statement("SET lc_time_names = 'id_ID'");

            $query = RequestSample::with(['customer', 'brand'])
                ->select([
                    'id',
                    'code',
                    'customer_id',
                    'brand_id',
                    'product_name',
                    'status',
                    DB::raw("DATE_FORMAT(created_at, '%d %M %Y %H:%i') as created_at_text")
                ]);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('code', fn($row) =>
                    '<a href="'.route('request-samples.show',$row->id).'" class="text-primary font-weight-bold">'.$row->code.'</a>'
                )
                ->editColumn('customer_id', fn($row) => $row->customer?->prefix.' '.$row->customer?->name ?? '-')
                ->editColumn('brand_id', fn($row) => $row->brand?->name ?? '-')
                ->editColumn('created_at', fn($row) => $row->created_at_text)

                ->editColumn('status', function ($row) {
                    $statusMap = [
                        'new'     => ['New', 'badge badge-info'],
                        'pending' => ['Pending', 'badge badge-warning'],
                        'release' => ['Release', 'badge badge-success'],
                        'reject'  => ['Reject', 'badge badge-danger'],
                        'cancel'  => ['Cancel', 'badge badge-dark'],
                    ];
                    $map = $statusMap[$row->status] ?? [ucfirst($row->status), 'badge badge-secondary'];
                    return '<span class="'.$map[1].'">'.$map[0].'</span>';
                })

                ->filter(function ($query) use ($request) {
                    if ($request->search['value']) {
                        $search = $request->search['value'];

                        $query->where(function ($q) use ($search) {
                            $q->where('code', 'like', "%{$search}%")
                            ->orWhere('product_name', 'like', "%{$search}%")
                            ->orWhere('status', 'like', "%{$search}%")
                            ->orWhere(DB::raw("DATE_FORMAT(created_at, '%d %M %Y %H:%i')"), 'like', "%{$search}%")
                            ->orWhereHas('customer', fn($c) =>
                                $c->where('name', 'like', "%{$search}%")
                                ->orWhere('prefix', 'like', "%{$search}%")
                            )
                            ->orWhereHas('brand', fn($b) =>
                                $b->where('name', 'like', "%{$search}%")
                            );
                        });
                    }
                })

                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit request sample')
                        ? '<a href="'.route('request-samples.edit', $row->id).'" class="btn btn-xs btn-warning" title="Edit">
                                <i class="fa fa-edit"></i>
                        </a>'
                        : '';

                    $deleteButton = auth()->user()->hasPermissionTo('delete request sample')
                        ? '<form action="'.route('request-samples.destroy', $row->id).'" method="POST" class="d-inline delete-form">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger" title="Hapus">
                                    <i class="fa fa-trash"></i>
                                </button>
                        </form>'
                        : '';

                    return '<div style="display:flex; gap:4px; align-items:center;">'
                            . $editButton . ' ' . $deleteButton .
                        '</div>';
                })
                ->rawColumns(['code', 'status', 'action'])
                ->make(true);
        }

        return view('pages.admin.marketing.request_sample.index')->with('page', 'Request Sample');
    }


    /**
     * Show the form for creating a new request sample.
     */
    public function create()
    {
        $customers = Customer::orderBy('name')
            ->select('id', DB::raw("CONCAT(IFNULL(prefix, ''), ' ', name) AS full_name"))
            ->pluck('full_name', 'id');

        $brands = []; 
        $categories = CategoryProduct::orderBy('name')->pluck('name', 'id');
        $packPrimary = Packagings::orderBy('name')->where('type', 'primary')->pluck('name', 'id');
        $packSecondary = Packagings::orderBy('name')->where('type', 'secondary')->pluck('name', 'id');

        return view('pages.admin.marketing.request_sample.create', compact(
            'customers', 'brands', 'categories', 'packPrimary', 'packSecondary'
        ))->with('page', 'Request Sample');
    }

    /**
     * Store a newly created request sample in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'brand_id' => 'nullable|exists:brands,id',
            'product_name' => 'required|string|max:255',
            'type_of_product' => 'nullable|string|max:255',
            'product_purpose' => 'nullable|string',
            'product_application' => 'nullable|string',
            'category_id' => 'nullable|exists:category_product,id',
            'distribution_channel' => 'nullable|string|max:255',
            'launch_schedule' => 'nullable|date',
            'benchmark' => 'nullable|string|max:255',
            'target_price' => 'nullable|numeric|min:0',
            'claim' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'skin_type' => 'nullable|string|max:255',
            'formulation' => 'nullable|string|max:255',
            'active_ingredients' => 'nullable|string',
            'color' => 'nullable|string|max:255',
            'fragrance' => 'nullable|string|max:255',
            'netto' => 'nullable|string|max:100',
            'primary_packaging_id' => 'nullable|exists:packagings,id',
            'secondary_packaging_id' => 'nullable',
            'note' => 'nullable|string',
            'unit' => 'nullable|string|max:10',
        ]);

        $userSalesCode = User::find(Auth::id())->employee?->company_code ?? 'ID' . Auth::id();
        $validated['secondary_packaging_id'] = $request->secondary_packaging_id ? json_encode($request->secondary_packaging_id) : null;
        $validated['code'] = RequestSample::generateCode($userSalesCode);
        $validated['created_by'] = Auth::id();
        $validated['status'] = 'new';

        $sample = RequestSample::create($validated);

        return redirect()->back()
            ->with('success', "Request Sample berhasil dibuat dengan kode: <strong>{$sample->code}</strong>");
    }

    /**
     * Display the specified request sample.
     */
    public function show($id)
    {
        $requestSample = RequestSample::findOrFail($id);

        return view('pages.admin.marketing.request_sample.show', compact('requestSample'))
            ->with('page', 'Request Sample');
    }

    /**
     * Show the form for editing the specified request sample.
     */

    public function edit($id)
    {
        $requestSample = RequestSample::findOrFail($id);
        $customers = Customer::orderBy('name')
            ->select('id', DB::raw("CONCAT(IFNULL(prefix, ''), ' ', name) AS full_name"))
            ->pluck('full_name', 'id');

        $brands = []; 
        $categories = CategoryProduct::orderBy('name')->pluck('name', 'id');
        $packPrimary = Packagings::orderBy('name')->where('type', 'primary')->pluck('name', 'id');
        $packSecondary = Packagings::orderBy('name')->where('type', 'secondary')->pluck('name', 'id');

        return view('pages.admin.marketing.request_sample.edit', compact(
            'customers', 'brands', 'categories', 'packPrimary', 'packSecondary', 'requestSample'
        ))->with('page', 'Request Sample');
    }

    /**
     * Update the specified request sample in storage.
     */
    public function update(Request $request, $id)
    {
        $requestSample = RequestSample::findOrFail($id);
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'brand_id' => 'nullable|exists:brands,id',
            'product_name' => 'required|string|max:255',
            'type_of_product' => 'nullable|string|max:255',
            'product_purpose' => 'nullable|string',
            'product_application' => 'nullable|string',
            'category_id' => 'nullable|exists:category_product,id',
            'distribution_channel' => 'nullable|string|max:255',
            'launch_schedule' => 'nullable|date',
            'benchmark' => 'nullable|string|max:255',
            'target_price' => 'nullable|min:0',
            'claim' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'skin_type' => 'nullable|string|max:255',
            'formulation' => 'nullable|string|max:255',
            'active_ingredients' => 'nullable|string',
            'color' => 'nullable|string|max:255',
            'fragrance' => 'nullable|string|max:255',
            'netto' => 'nullable|string|max:100',
            'primary_packaging_id' => 'nullable|exists:packagings,id',
            'secondary_packaging_id' => 'nullable|exists:packagings,id',
            'note' => 'nullable|string',
            'unit' => 'nullable|string|max:10',
            'status' => 'sometimes|in:new,pending,release,reject,cancel',
        ]);

        if (isset($validated['target_price'])) {
            $validated['target_price'] = str_replace('.', '', $validated['target_price']);
        }
        $validated['secondary_packaging_id'] = $request->secondary_packaging_id ? json_encode($request->secondary_packaging_id) : $requestSample->secondary_packaging_id;
        $validated['updated_by'] = Auth::id();
        

        $requestSample->update($validated);

        return redirect()->back()
            ->with('success', 'Request Sample berhasil diperbarui.');
    }

    /**
     * Remove the specified request sample from storage.
     */
    public function destroy($id)
    {
        $requestSample = RequestSample::findOrFail($id);
        $requestSample->delete();
        return redirect()->route('request-samples.index')
            ->with('success', 'Request Sample berhasil dihapus.');
    }


    // ---------------------- RND ----------------------//
    public function listRnd(Request $request)
    {
        if ($request->ajax()) {

            DB::statement("SET lc_time_names = 'id_ID'");

            $query = RequestSample::with(['customer', 'brand'])
                ->select([
                    'id',
                    'code',
                    'customer_id',
                    'brand_id',
                    'product_name',
                    'status',
                    DB::raw("DATE_FORMAT(created_at, '%d %M %Y %H:%i') as created_at_text")
                ]);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('code', fn($row) =>
                    '<a href="'.route('request-samples.show',$row->id).'" class="text-primary font-weight-bold">'.$row->code.'</a>'
                )
                ->editColumn('customer_id', fn($row) => $row->customer?->prefix.' '.$row->customer?->name ?? '-')
                ->editColumn('brand_id', fn($row) => $row->brand?->name ?? '-')
                ->editColumn('created_at', fn($row) => $row->created_at_text)

                ->editColumn('status', function ($row) {
                    $statusMap = [
                        'new'     => ['New', 'badge badge-info'],
                        'pending' => ['Pending', 'badge badge-warning'],
                        'release' => ['Release', 'badge badge-success'],
                        'reject'  => ['Reject', 'badge badge-danger'],
                        'cancel'  => ['Cancel', 'badge badge-dark'],
                    ];
                    $map = $statusMap[$row->status] ?? [ucfirst($row->status), 'badge badge-secondary'];
                    return '<span class="'.$map[1].'">'.$map[0].'</span>';
                })

                ->filter(function ($query) use ($request) {
                    if ($request->search['value']) {
                        $search = $request->search['value'];

                        $query->where(function ($q) use ($search) {
                            $q->where('code', 'like', "%{$search}%")
                            ->orWhere('product_name', 'like', "%{$search}%")
                            ->orWhere('status', 'like', "%{$search}%")
                            ->orWhere(DB::raw("DATE_FORMAT(created_at, '%d %M %Y %H:%i')"), 'like', "%{$search}%")
                            ->orWhereHas('customer', fn($c) =>
                                $c->where('name', 'like', "%{$search}%")
                                ->orWhere('prefix', 'like', "%{$search}%")
                            )
                            ->orWhereHas('brand', fn($b) =>
                                $b->where('name', 'like', "%{$search}%")
                            );
                        });
                    }
                })

                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->hasPermissionTo('edit request sample')
                        ? '<a href="'.route('request-samples.edit', $row->id).'" class="btn btn-xs btn-warning" title="Edit">
                                <i class="fa fa-edit"></i>
                        </a>'
                        : '';

                    $deleteButton = auth()->user()->hasPermissionTo('delete request sample')
                        ? '<form action="'.route('request-samples.destroy', $row->id).'" method="POST" class="d-inline delete-form">
                                '.csrf_field().'
                                '.method_field('DELETE').'
                                <button type="submit" class="btn btn-xs btn-danger" title="Hapus">
                                    <i class="fa fa-trash"></i>
                                </button>
                        </form>'
                        : '';

                    $checkButton = auth()->user()->hasPermissionTo('check request sample')
                        ? '<a href="' . route('request-samples.check', $row->id) . '" class="btn btn-sm btn-info" title="Check">'
                            . '<i class="fa fa-check"></i> '
                            . ($row->status === 'new' ? 'Cek Request' : 'Cek Lagi')
                        . '</a>'
                        : '';


                    return '<div style="display:flex; gap:4px; align-items:center;">'
                            . $editButton . ' ' . $checkButton . ' ' . $deleteButton .
                        '</div>';
                })
                ->setRowClass(function ($row) {
                    return $row->status === 'new' ? 'table-danger' : '';
                })
                ->rawColumns(['code', 'status', 'action'])
                ->make(true);
        }

        return view('pages.admin.rnd.request_sample.index')->with('page', 'Request Sample');
    }

    public function check($id)
    {
        $requestSample = RequestSample::findOrFail($id);

        return view('pages.admin.rnd.request_sample.check', compact('requestSample'))
            ->with('page', 'Request Sample');
    }

    public function updateStatus(Request $request, $id) {
        $request->validate([
            'status'   => 'required',
            'note_rnd' => 'nullable|string',
            'updated_by' => 'nullable'
        ]);
        $requestSample = RequestSample::findOrFail($id);
        $request['updated_by'] = Auth::id();
        $requestSample->update($request->all());
        return response()->json([
            'status' => true,
            'message' => 'Update status berhasil dikirim'
        ], 201);
    }

    
}