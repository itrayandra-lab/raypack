<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Formula;
use App\Models\Notification;
use App\Models\SampleDelivery;
use App\Models\SampleDeliveryItem;
use App\Models\Uom;
use App\Fpdf\DeliveryNotePrintFpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class DeliveryNoteController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view delivery notes')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($request->ajax()) {
            if ($request->has('get_counts')) {
                return response()->json($this->getStatusCounts());
            }

            $query = SampleDelivery::with(['customer', 'sender', 'items.formula', 'items' => function($q) {
                    $q->with('formula');
                }])
                ->select('t_sample_delivery.*')
                ->orderBy('id', 'desc');

            if ($request->has('status') && $request->status !== 'all') {
                $query->where('status_delivery', $request->status);
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('sj_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('delivery-note.show', $row->id) . '" class="text-primary font-weight-bold">' . $row->sj_no . '</a><br>
                            <small class="text-muted">' . $row->delivery_date->format('d/m/Y') . '</small>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('sender_info', function($row) {
                    return $row->sender ? $row->sender->name : '-';
                })
                ->addColumn('products_info', function($row) {
                    $products = [];
                    foreach($row->items as $item) {
                        $productName = $item->formula->product_name ?? '-';
                        if (!in_array($productName, $products)) {
                            $products[] = $productName;
                        }
                    }
                    $shown = array_slice($products, 0, 3);
                    $html = '<div class="product-wrap">';
                    foreach ($shown as $p) {
                        $html .= '<div>' . e($p) . '</div>';
                    }
                    if (count($products) > 3) {
                        $html .= '<div class="text-muted">+' . (count($products) - 3) . ' lainnya</div>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->filterColumn('products_info', function($query, $keyword) {
                    $query->whereHas('items.formula', function($q) use ($keyword) {
                        $q->where('product_name', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('items_summary', function($row) {
                    $total = $row->items->count();
                    
                    $uniqueProducts = [];
                    foreach($row->items as $item) {
                        $productName = $item->formula->product_name ?? '-';
                        if (!in_array($productName, $uniqueProducts)) {
                            $uniqueProducts[] = $productName;
                        }
                    }
                    $uniqueCount = count($uniqueProducts);
                    
                    $pending = $row->items->where('status_item', 'pending')->count();
                    $received = $row->items->where('status_item', 'received')->count();
                    $revision = $row->items->where('status_item', 'revision')->count();
                    $cancelled = $row->items->where('status_item', 'cancelled')->count();
                    
                    $revisionWithTrial = 0;
                    foreach($row->items as $item) {
                        if ($item->status_item === 'revision' && $item->formula_id) {
                            $hasNewTrial = \App\Models\Formula::where('sample_request_id', $item->formula->sample_request_id)
                                ->where('sequence_no', $item->formula->sequence_no)
                                ->where('id', '!=', $item->formula_id)
                                ->where('status', 'draft')
                                ->exists();
                            
                            if ($hasNewTrial) {
                                $revisionWithTrial++;
                            }
                        }
                    }
                    
                    $parts = [];
                    if ($received > 0) $parts[] = $received . ' diterima';
                    
                    if ($revision > 0) {
                        if ($revisionWithTrial > 0) {
                            $parts[] = $revision . ' revisi dan sedang trial baru';
                        } else {
                            $parts[] = $revision . ' revisi';
                        }
                    }
                    
                    if ($cancelled > 0) $parts[] = $cancelled . ' ditolak';
                    if ($pending > 0) $parts[] = $pending . ' menunggu';
                    
                    $label = $uniqueCount > 1 ? 'formulasi' : 'item';
                    $summary = '<strong>' . $total . ' ' . $label . '</strong>';
                    if (!empty($parts)) {
                        $summary .= '<br><small class="text-muted">(' . implode(', ', $parts) . ')</small>';
                    }
                    return $summary;
                })
                ->addColumn('status_info', function($row) {
                    if (auth()->user()->can('edit delivery notes') && in_array($row->status_delivery, ['draft', 'sent'])) {
                        $statusOptions = [
                            'draft' => 'Draft',
                            'sent' => 'Terkirim'
                        ];
                        
                        $dropdown = '<select class="form-control form-control-sm status-dropdown" data-id="' . $row->id . '" style="width: 100px;">';
                        foreach ($statusOptions as $value => $labelOption) {
                            $selected = $row->status_delivery === $value ? 'selected' : '';
                            $dropdown .= '<option value="' . $value . '" ' . $selected . '>' . $labelOption . '</option>';
                        }
                        $dropdown .= '</select>';
                        
                        return $dropdown;
                    }
                    
                    $label = $row->status_delivery === 'draft' ? 'Draft' : 'Terkirim';
                    return '<span class="text-muted">' . $label . '</span>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';
                    
                    $actions .= '<li><a href="' . route('delivery-note.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    
                    if ($row->status_delivery === 'draft' && auth()->user()->can('edit delivery notes')) {
                        $actions .= '<li><a href="' . route('delivery-note.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                    
                    if (in_array($row->status_delivery, ['draft', 'sent']) && auth()->user()->can('print delivery notes')) {
                        $actions .= '<li><a href="' . route('delivery-note.print', $row->id) . '" target="_blank"><i class="fa fa-print"></i> Cetak SJS</a></li>';
                    }
                    
                    if ($row->status_delivery === 'draft' && auth()->user()->can('delete delivery notes')) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" class="delete-delivery text-danger" data-id="' . $row->id . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }
                    
                    $actions .= '</ul></div>';
                    
                    return $actions;
                })
                ->rawColumns(['sj_info', 'products_info', 'items_summary', 'status_info', 'action'])
                ->make(true);
        }
        
        $statusCountsResponse = $this->getStatusCounts();
        $statusCountsData = $statusCountsResponse->getData();
        $statusCounts = $statusCountsData->statusCounts;
        $totalCount = $statusCountsData->totalCount;
        
        $page = 'Surat Jalan Sampel';
        return view('pages.admin.delivery_note.index', compact('page', 'statusCounts', 'totalCount'));
    }

    public function getStatusCounts()
    {
        $statusCounts = [
            'draft' => SampleDelivery::where('status_delivery', 'draft')->count(),
            'sent' => SampleDelivery::where('status_delivery', 'sent')->count(),
        ];

        return response()->json([
            'statusCounts' => $statusCounts,
            'totalCount' => SampleDelivery::count()
        ]);
    }

    public function create()
    {
        if (!auth()->user()->can('create delivery notes')) {
            abort(403);
        }

        $customers = Customer::all();
        $employees = Employee::with('division')->where('status', 'Active')->get();
        $uoms = Uom::all();
        
        $currentUser = auth()->user();
        $currentEmployee = $currentUser->employee;
        
        $sjNo = SampleDelivery::generateSjNo();
        
        $page = 'Buat Surat Jalan Sampel';
        return view('pages.admin.delivery_note.create', compact('page', 'customers', 'employees', 'uoms', 'sjNo', 'currentEmployee'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->can('create delivery notes')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk membuat surat jalan.');
        }

        $filteredItems = [];
        if ($request->has('items')) {
            foreach ($request->items as $item) {
                if (!empty($item['formula_id'])) {
                    $filteredItems[] = $item;
                }
            }
        }

        $request->merge(['items' => $filteredItems]);

        $request->validate([
            'delivery_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'sender_id' => 'required|exists:m_employee,id',
            'receiver_name' => 'nullable|string|max:255',
            'delivery_address' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.formula_id' => 'required|exists:t_formula,id',
            'items.*.unit_id' => 'required|exists:m_uom,id',
            'items.*.date' => 'nullable|date',
            'items.*.netto_custom' => 'required|numeric|min:0.01',
            'items.*.qty_send' => 'required|integer|min:1',
            'items.*.remark_item' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            $delivery = SampleDelivery::create([
                'sj_no' => SampleDelivery::generateSjNo($request->delivery_date),
                'delivery_date' => $request->delivery_date,
                'customer_id' => $request->customer_id,
                'sender_id' => $request->sender_id,
                'receiver_name' => $request->receiver_name,
                'delivery_address' => $request->delivery_address,
                'status_delivery' => 'draft'
            ]);

            foreach ($request->items as $item) {
                SampleDeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'formula_id' => $item['formula_id'],
                    'unit_id' => $item['unit_id'],
                    'date' => $item['date'] ?? null,
                    'netto_custom' => $item['netto_custom'],
                    'qty_send' => $item['qty_send'],
                    'remark_item' => $item['remark_item']
                ]);
            }

            DB::commit();
            
            return redirect()->route('delivery-note.index')
                ->with('success', 'Surat Jalan Sampel berhasil dibuat dengan nomor: ' . $delivery->sj_no);
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $delivery = SampleDelivery::with(['customer', 'sender.division', 'items.formula.sampleRequest'])->findOrFail($id);
        
        $page = 'Detail Surat Jalan - ' . $delivery->sj_no;
        return view('pages.admin.delivery_note.show', compact('page', 'delivery'));
    }

    public function edit($id)
    {
        if (!auth()->user()->can('edit delivery notes')) {
            abort(403);
        }

        $delivery = SampleDelivery::with(['items.formula'])->findOrFail($id);
        
        if ($delivery->status_delivery !== 'draft') {
            return redirect()->route('delivery-note.index')
                ->with('error', 'Hanya surat jalan dengan status draft yang dapat diedit.');
        }
        
        $customers = Customer::all();
        $employees = Employee::with('division')->where('status', 'Active')->get();
        $uoms = Uom::all();
        
        $currentUser = auth()->user();
        $currentEmployee = $currentUser->employee;
        
        $page = 'Edit Surat Jalan - ' . $delivery->sj_no;
        return view('pages.admin.delivery_note.edit', compact('page', 'delivery', 'customers', 'employees', 'uoms', 'currentEmployee'));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('edit delivery notes')) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengedit surat jalan.');
        }

        $delivery = SampleDelivery::findOrFail($id);
        
        if ($delivery->status_delivery !== 'draft') {
            return redirect()->route('delivery-note.index')
                ->with('error', 'Hanya surat jalan dengan status draft yang dapat diedit.');
        }

        $request->validate([
            'delivery_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'sender_id' => 'required|exists:m_employee,id',
            'receiver_name' => 'nullable|string|max:255',
            'delivery_address' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.formula_id' => 'required|exists:t_formula,id',
            'items.*.unit_id' => 'required|exists:m_uom,id',
            'items.*.date' => 'nullable|date',
            'items.*.netto_custom' => 'required|numeric|min:0.01',
            'items.*.qty_send' => 'required|integer|min:1',
            'items.*.remark_item' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            $delivery->update([
                'delivery_date' => $request->delivery_date,
                'customer_id' => $request->customer_id,
                'sender_id' => $request->sender_id,
                'receiver_name' => $request->receiver_name,
                'delivery_address' => $request->delivery_address
            ]);

            $delivery->items()->delete();

            foreach ($request->items as $item) {
                SampleDeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'formula_id' => $item['formula_id'],
                    'unit_id' => $item['unit_id'],
                    'date' => $item['date'] ?? null,
                    'netto_custom' => $item['netto_custom'],
                    'qty_send' => $item['qty_send'],
                    'remark_item' => $item['remark_item']
                ]);
            }

            DB::commit();
            
            return redirect()->route('delivery-note.index')
                ->with('success', 'Surat Jalan Sampel berhasil diperbarui.');
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('delete delivery notes')) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk menghapus surat jalan.'
            ], 403);
        }

        try {
            $delivery = SampleDelivery::findOrFail($id);
            
            if ($delivery->status_delivery !== 'draft') {
                return response()->json([
                    'message' => 'Hanya surat jalan dengan status draft yang dapat dihapus.'
                ], 400);
            }
            
            $sjNo = $delivery->sj_no;
            $delivery->delete();
            
            return response()->json([
                'message' => 'Surat Jalan ' . $sjNo . ' berhasil dihapus'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function searchFormula(Request $request)
    {
        $search = $request->get('q');
        
        $formulas = Formula::with(['sampleRequest.customer'])
            ->where(function($query) use ($search) {
                $query->where('formula_no', 'like', "%{$search}%")
                      ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->where('status', '!=', 'draft')
            ->limit(10)
            ->get();
        
        $results = $formulas->map(function($formula) {
            $uom = Uom::where('name', $formula->unit)
                      ->orWhere('symbol', $formula->unit)
                      ->first();
            
            return [
                'id' => $formula->id,
                'text' => $formula->formula_no . ' - ' . $formula->product_name,
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name,
                'formula_date' => $formula->created_at->format('d/m/Y'), 
                'formula_date_formatted' => $formula->created_at->format('Y-m-d'), 
                'unit' => $uom ? ($uom->symbol ? $uom->symbol . ' - ' . $uom->name : $uom->name) : $formula->unit,
                'unit_id' => $uom ? $uom->id : null,
                'unit_name' => $uom ? $uom->name : $formula->unit,
                'unit_symbol' => $uom ? $uom->symbol : null
            ];
        });
        
        return response()->json(['results' => $results]);
    }

    public function print($id)
    {
        if (!auth()->user()->can('print delivery notes')) {
            abort(403);
        }

        $delivery = SampleDelivery::with(['customer', 'sender.division', 'items.formula.sampleRequest', 'items.unit'])->findOrFail($id);

        $pdf = new DeliveryNotePrintFpdf($delivery);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:draft,sent'
        ]);

        $delivery = SampleDelivery::with(['sender.user', 'items.formula.sampleRequest'])->findOrFail($id);
        $oldStatus = $delivery->status_delivery;
        $newStatus = $request->status;
        
        $delivery->update(['status_delivery' => $newStatus]);

        if ($oldStatus === 'draft' && $newStatus === 'sent') {
            $user = auth()->user();
            $baseNotif = [
                'title'        => 'Surat Jalan Baru Terkirim',
                'message'      => 'Surat jalan ' . $delivery->sj_no . ' telah dikirim oleh ' . $user->name,
                'type'         => 'info',
                'redirect_url' => route('delivery-note.feedback.show', $delivery->id),
                'from_user_id' => $user->id,
            ];

            $marketingDivision = Division::where('code_div','MKT')->first();
            if ($marketingDivision) {
                Notification::create($baseNotif + [
                    'message'        => $baseNotif['message'] . '. Silakan cek dan berikan feedback.',
                    'to_division_id' => $marketingDivision->id,
                ]);
            }

            if ($delivery->sender && $delivery->sender->user) {
                Notification::create($baseNotif + [
                    'message'    => $baseNotif['message'] . ' atas nama ' . ($delivery->sender->user->name ?? $delivery->sender->name),
                    'to_user_id' => $delivery->sender->user->id,
                ]);
            }

            $sampleRequestCreatorIds = [];
            foreach ($delivery->items as $item) {
                if ($item->formula && $item->formula->sampleRequest && $item->formula->sampleRequest->created_by) {
                    $sampleRequestCreatorIds[$item->formula->sampleRequest->created_by] = true;
                }
            }
            foreach (array_keys($sampleRequestCreatorIds) as $srCreatorId) {
                if ((int) $srCreatorId !== (int) $user->id) {
                    Notification::create($baseNotif + [
                        'message'    => $baseNotif['message'] . ' untuk Sample Request anda',
                        'to_user_id' => $srCreatorId,
                    ]);
                }
            }
        }

        return response()->json([
            'message' => 'Status surat jalan berhasil diperbarui'
        ]);
    }

    public function searchUom(Request $request)
    {
        $search = $request->get('q');
        
        $uoms = Uom::where(function($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('symbol', 'like', "%{$search}%");
        })
        ->limit(10)
        ->get();
        
        $results = $uoms->map(function($uom) {
            return [
                'id' => $uom->id,
                'text' => ($uom->symbol ? $uom->symbol . ' - ' : '') . $uom->name
            ];
        });
        
        return response()->json(['results' => $results]);
    }

    public function storeUom(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:m_uom,name',
            'symbol' => 'nullable|string|max:10|unique:m_uom,symbol'
        ]);

        $uom = Uom::create([
            'name' => $request->name,
            'symbol' => $request->symbol,
            'description' => 'Created from Sample Delivery'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'UOM berhasil ditambahkan',
            'uom' => [
                'id' => $uom->id,
                'name' => $uom->name,
                'symbol' => $uom->symbol,
                'text' => ($uom->symbol ? $uom->symbol . ' - ' : '') . $uom->name
            ]
        ]);
    }

    public function getCustomerData(Request $request)
    {
        $customerId = $request->get('customer_id');
        $customer = Customer::with('salesPic.employee')->find($customerId);
        
        if (!$customer) {
            return response()->json(['error' => 'Customer not found'], 404);
        }
        
        $salesEmployeeId = null;
        if ($customer->salesPic && $customer->salesPic->employee) {
            $salesEmployeeId = $customer->salesPic->employee->id;
        }
        
        return response()->json([
            'customer_name' => $customer->full_name,
            'customer_address' => $customer->address ?? '',
            'sales_employee_id' => $salesEmployeeId
        ]);
    }

    public function approve($id)
    {
        if (!auth()->user()->can('create trial')) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk menyetujui delivery note.'
            ], 403);
        }

        try {
            $delivery = SampleDelivery::findOrFail($id);
            
            if ($delivery->status_delivery !== 'revision') {
                return response()->json([
                    'message' => 'Hanya delivery note dengan status revision yang dapat disetujui.'
                ], 400);
            }
            
            $delivery->update(['is_approved' => true]);
            
            return response()->json([
                'message' => 'Delivery note berhasil disetujui untuk trial'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}