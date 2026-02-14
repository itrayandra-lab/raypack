<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use App\Models\Supplier;
use App\Models\Brand;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderRequest;
use App\Models\PurchaseOrderItem;
use App\Models\Formula;
use App\Models\Uom;
use App\Models\Converter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderController extends Controller
{
    private function getOrderType(Request $request)
    {
        $group = AttributeGroup::where('code', 'TYP_ORDER')->first();
        if ($request->routeIs('purchase-orders.internal.*')) {
            return Attribute::where('group_id', $group->id)->where('code', 'INTERNAL')->first();
        }
        return Attribute::where('group_id', $group->id)->where('code', 'EKSTERNAL')->first();
    }

    private function getViewPath(Request $request)
    {
        return $request->routeIs('purchase-orders.internal.*') ? 'pages.admin.purchase_order.internal' : 'pages.admin.purchase_order.external';
    }

    private function getRouteMode(Request $request)
    {
        return $request->routeIs('purchase-orders.internal.*') ? 'internal' : 'external';
    }

    public function index(Request $request)
    {
        $type = $this->getOrderType($request);
        $mode = $this->getRouteMode($request);

        if ($request->ajax()) {
            $data = PurchaseOrder::with(['customer', 'category', 'statusAttribute'])
                ->where('po_type_id', $type->id);

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) use ($mode) {
                $viewUrl = route('purchase-orders.' . $mode . '.show', $row->id);
                $editUrl = route('purchase-orders.' . $mode . '.edit', $row->id);

                $isAdminFinance = Auth::user()->hasAnyRole(['admin', 'finance']);
                $canEdit = $isAdminFinance || $this->isRequestApproved($row->id, 'edit');
                $canCancel = $isAdminFinance || $this->isRequestApproved($row->id, 'cancel');

                $btn = '<div class="btn-group">';
                $btn .= '<button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                $btn .= 'Action <span class="caret"></span>';
                $btn .= '</button>';
                $btn .= '<ul class="dropdown-menu dropdown-menu-right">';

                // Lihat Detail
                $btn .= '<li><a href="' . $viewUrl . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';

                // Ajukan Edit logic
                if ($canEdit) {
                    $btn .= '<li><a href="' . $editUrl . '"><i class="fa fa-edit"></i> Ajukan Edit</a></li>';
                }
                else {
                    $editReq = $row->requests()->where('type', 'edit')->whereHas('statusAttribute', function ($q) {
                                $q->where('code', 'REQ_PENDING');
                            }
                            )->latest()->first();
                            if ($editReq) {
                                $btn .= '<li class="disabled"><a href="javascript:void(0)"><i class="fa fa-hourglass-half"></i> Edit Pending</a></li>';
                            }
                            else {
                                $btn .= '<li><a href="javascript:void(0)" class="btn-ajukan" data-id="' . $row->id . '" data-type="edit"><i class="fa fa-edit"></i> Ajukan Edit</a></li>';
                            }
                        }

                        // Ajukan Cancel logic
                        if ($canCancel) {
                            $btn .= '<li><a href="javascript:void(0)" onclick="deleteData(' . $row->id . ')"><i class="fa fa-trash"></i> Ajukan Cancel</a></li>';
                        }
                        else {
                            $cancelReq = $row->requests()->where('type', 'cancel')->whereHas('statusAttribute', function ($q) {
                                $q->where('code', 'REQ_PENDING');
                            }
                            )->latest()->first();
                            if ($cancelReq) {
                                $btn .= '<li class="disabled"><a href="javascript:void(0)"><i class="fa fa-hourglass-half"></i> Cancel Pending</a></li>';
                            }
                            else {
                                $btn .= '<li><a href="javascript:void(0)" class="btn-ajukan" data-id="' . $row->id . '" data-type="cancel"><i class="fa fa-times"></i> Ajukan Cancel</a></li>';
                            }
                        }

                        $btn .= '</ul>';
                        $btn .= '</div>';

                        return $btn;
                    })
                ->addColumn('date', function ($row) {
                return $row->po_date ? $row->po_date->format('d-m-Y') : '';
            })
                ->addColumn('customer_name', function ($row) {
                return $row->customer ? $row->customer->nama_customer : '-';
            })
                ->addColumn('status_label', function ($row) {
                $label = $row->statusAttribute ? $row->statusAttribute->name : '-';
                $lastReq = $row->requests()->latest()->first();
                if ($lastReq && $lastReq->statusAttribute->code == 'REQ_PENDING') {
                    $label .= ' <span class="label label-warning">Req ' . ucfirst($lastReq->type) . '</span>';
                }
                elseif ($lastReq && $lastReq->statusAttribute->code == 'REQ_APPROVED') {
                    $label .= ' <span class="label label-success">' . ucfirst($lastReq->type) . ' Approved</span>';
                }
                elseif ($lastReq && $lastReq->statusAttribute->code == 'REQ_REJECTED') {
                    $label .= ' <span class="label label-danger">' . ucfirst($lastReq->type) . ' Rejected</span>';
                }
                return $label;
            })
                ->rawColumns(['action', 'status_label'])
                ->make(true);
        }
        $page = 'Purchase Order ' . $type->name;
        return view($this->getViewPath($request) . '.index', compact('page'));
    }

    public function generateNumber(Request $request)
    {
        $poDate = $request->get('po_date', date('Y-m-d'));
        $categoryId = $request->get('po_category');
        $brandId = $request->get('brand_id');

        $user = Auth::user();
        $companyCode = $user->company_code;

        $date = Carbon::parse($poDate);
        $monthRoman = $this->getRomanMonth($date->month);
        $year = $date->year;

        // Sequence: Filtered by Category and Month
        $lastPo = PurchaseOrder::whereYear('po_date', $year)
            ->whereMonth('po_date', $date->month)
            ->when($categoryId, function ($q) use ($categoryId) {
            return $q->where('po_category', $categoryId);
        })
            ->orderBy('order_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastPo && $lastPo->order_number) {
            $nextSequence = str_pad((int)$lastPo->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        // Category Code
        $categoryCode = 'XXX';
        if ($categoryId) {
            $category = Attribute::find($categoryId);
            if ($category && $category->code) {
                $categoryCode = $category->code;
            }
        }

        $brandCode = 'XXX';
        if ($brandId) {
            $brand = Brand::find($brandId);
            if ($brand && $brand->brand_code) {
                $brandCode = $brand->brand_code;
            }
        }

        // Format: {no_urut}/PO-{category_code}/{company_code}-{brand_code}/{bulan_romawi}/{tahun}
        $generated = sprintf('%s/PO-%s/%s-%s/%s/%s', $nextSequence, $categoryCode, $companyCode, $brandCode, $monthRoman, $year);

        return response()->json([
            'po_number' => $generated,
            'next_sequence' => $nextSequence
        ]);
    }

    public function create(Request $request)
    {
        $type = $this->getOrderType($request);
        $page = 'Purchase Order ' . $type->name;
        $user = Auth::user();
        $companyId = $user->employee->company_id ?? null;
        $companyCode = $user->company_code;

        $customers = Customer::when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })->get();

        $products = Product::with(['brand', 'variants.uom', 'formulation'])->get();
        $uoms = Uom::all();
        $formulas = Formula::all();

        // Category: Use SLS_CATEGORY for Internal, PO_CATEGORY for External
        $categoryGroupCode = $request->routeIs('purchase-orders.internal.*') ? 'SLS_CATEGORY' : 'PO_CATEGORY';
        $categories = Attribute::whereHas('group', function ($q) use ($categoryGroupCode) {
            $q->where('code', $categoryGroupCode);
        })->get();

        $statuses = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->get();

        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();

        // Default currency for Internal: IDR
        $defaultCurrency = null;
        if ($request->routeIs('purchase-orders.internal.*')) {
            $defaultCurrency = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'CURRENCY');
            })->where('code', 'IDR')->first();

            if (!$defaultCurrency) {
                throw new \Exception('IDR currency not found in CURRENCY attribute group. Please run seeders.');
            }
        }

        $brands = Brand::with('customer')
            ->when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })->get();

        $suppliers = Supplier::all(); // Suppliers seem to be shared or need a different filter

        // Generate Pre-filled PO Number
        $monthRoman = $this->getRomanMonth(date('n'));
        $year = date('Y');

        $lastPo = PurchaseOrder::whereYear('po_date', $year)
            ->whereMonth('po_date', date('m'))
            ->orderBy('po_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastPo) {
            $lastSequence = (int)explode('/', $lastPo->po_number)[0];
            $nextSequence = str_pad($lastSequence + 1, 3, '0', STR_PAD_LEFT);
        }

        $generatedPoNumber = sprintf('%s/PO-XXX/%s-XXX/%s/%s', $nextSequence, $companyCode, $monthRoman, $year);

        return view($this->getViewPath($request) . '.create', compact(
            'customers', 'products', 'categories', 'statuses', 'page', 'brands', 'suppliers',
            'companyCode', 'nextSequence', 'generatedPoNumber', 'uoms', 'formulas', 'currencies',
            'type', 'defaultCurrency'
        ));
    }

    public function store(Request $request)
    {
        $type = $this->getOrderType($request);
        $mode = $this->getRouteMode($request);

        $request->validate([
            'po_number' => 'nullable|string|unique:t_purchase_orders',
            'po_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'po_category' => 'required|exists:m_attribute,id',
            'currency_id' => 'required|exists:m_attribute,id',
            'items' => 'required|array|min:1',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price_per_qty' => 'required',
            'items.*.product_or_description' => 'required|string',
            'items.*.netto' => 'nullable|numeric',
            'items.*.uom_id' => 'nullable|exists:m_uom,id',
            'items.*.formula_id' => 'nullable|exists:t_formula,id',
        ]);

        DB::beginTransaction();
        try {
            $parseCurrency = function ($val) {
                if (is_numeric($val))
                    return $val;
                return floatval(str_replace(['.', ','], ['', '.'], $val));
            };

            $user = Auth::user();
            $poSource = $user->employee ? $user->employee->company_id : null;
            $companyCode = $user->company_code;

            $category = Attribute::find($request->po_category);
            $brand = Brand::find($request->brand_id);
            $catCode = $category && $category->code ? $category->code : 'XXX';
            $brandCode = $brand && $brand->brand_code ? $brand->brand_code : 'XXX';

            $date = Carbon::parse($request->po_date);
            $monthRoman = $this->getRomanMonth($date->month);
            $year = $date->year;

            // Generate order_number filtered by category and month
            $lastPoByCategory = PurchaseOrder::whereYear('po_date', $year)
                ->whereMonth('po_date', $date->month)
                ->where('po_category', $request->po_category)
                ->orderBy('order_number', 'desc')
                ->lockForUpdate()
                ->first();

            $orderNumber = '001';
            if ($lastPoByCategory && $lastPoByCategory->order_number) {
                $lastOrderNum = (int)$lastPoByCategory->order_number;
                $orderNumber = str_pad($lastOrderNum + 1, 3, '0', STR_PAD_LEFT);
            }

            // PO Number uses the category-based order number as prefix
            $poNumber = sprintf('%s/PO-%s/%s-%s/%s/%s', $orderNumber, $catCode, $companyCode, $brandCode, $monthRoman, $year);

            $subtotal = 0;
            foreach ($request->items as $item) {
                $price = $parseCurrency($item['price_per_qty']);
                $subtotal += $item['qty'] * $price;
            }

            $taxAmount = 0;
            if ($request->tax_status == 'yes') {
                $taxRate = 11; // Default
                $taxAmount = $subtotal * ($taxRate / 100);
            }

            $grandTotal = $subtotal + $taxAmount;

            $statusDraft = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_ORDER');
            })->where('code', 'DRAFT_SO')->first();

            if (!$statusDraft) {
                throw new \Exception('DRAFT_SO status not found in STS_ORDER attribute group. Please run seeders.');
            }

            if (!$type) {
                throw new \Exception('PO Type not found. Please ensure TYP_ORDER attribute group exists.');
            }

            $po = PurchaseOrder::create([
                'po_number' => $poNumber,
                'order_number' => $orderNumber,
                'po_date' => $request->po_date,
                'po_type_id' => $type->id,
                'customer_id' => $request->customer_id,
                'po_source' => $poSource,
                'brand_id' => $request->brand_id,
                'supplier_id' => $request->supplier_id,
                'po_category' => $request->po_category,
                'currency_id' => $request->currency_id,
                'status' => $statusDraft->id,
                'subtotal' => $subtotal,
                'tax_status' => $request->tax_status == 'yes',
                'tax' => $taxAmount,
                'grand_total' => $grandTotal,
                'created_by' => Auth::id(),
            ]);

            foreach ($request->items as $item) {
                $productOrDesc = $item['product_or_description'] ?? null;
                $productId = null;
                $description = null;

                if ($productOrDesc) {
                    if (is_numeric($productOrDesc)) {
                        $product = Product::find($productOrDesc);
                        if ($product) {
                            $productId = $product->id;
                            $description = $product->name;
                        }
                        else {
                            $description = $productOrDesc;
                        }
                    }
                    else {
                        $description = $productOrDesc;
                    }
                }

                if (in_array($catCode, ['FG', 'BULK'])) {
                    $description = null;
                }

                PurchaseOrderItem::create([
                    'purchase_orders_id' => $po->id,
                    'product_id' => $productId,
                    'netto' => $item['netto'] ?? null,
                    'uom_id' => $item['uom_id'] ?? null,
                    'formula_id' => $item['formula_id'] ?? null,
                    'description' => $description,
                    'qty' => $item['qty'],
                    'price_per_qty' => $parseCurrency($item['price_per_qty']),
                    'currency_rate' => $request->currency_rate ?? 1,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('purchase-orders.' . $mode . '.index')->with('success', 'Purchase Order created successfully.');
        }
        catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error creating Purchase Order: ' . $e->getMessage())->withInput();
        }
    }

    public function show(Request $request, $id)
    {
        $purchaseOrder = PurchaseOrder::with(['items.product.brand', 'items.uom', 'customer', 'supplier', 'brand', 'category', 'statusAttribute', 'currency', 'source'])->findOrFail($id);
        if (Auth::user()->hasRole('finance') && $purchaseOrder->statusAttribute && $purchaseOrder->statusAttribute->code === 'DRAFT_SO') {
            $konfirmasiStatus = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_ORDER');
            })->where('code', 'KONFIRMASI_SO')->first();

            if ($konfirmasiStatus) {
                $purchaseOrder->update(['status' => $konfirmasiStatus->id]);
            }
        }

        $page = 'Purchase Order Detail';
        return view($this->getViewPath($request) . '.show', compact('purchaseOrder', 'page'));
    }

    public function edit(Request $request, $id)
    {
        $purchaseOrder = PurchaseOrder::with('items.product.variants')->findOrFail($id);
        $purchaseOrder = PurchaseOrder::findOrFail($id);

        // Check if user is not Finance/Admin and needs approval
        if (!Auth::user()->hasAnyRole(['admin', 'finance']) && !$this->isRequestApproved($id, 'edit')) {
            return redirect()->back()->with('error', 'Editing this PO requires approval from Finance. Please submit an "Ajukan Edit" request first.');
        }

        $type = $this->getOrderType($request);
        $page = 'Edit Purchase Order ' . $type->name;
        $user = Auth::user();
        $companyId = $user->employee->company_id ?? null;
        $companyCode = $purchaseOrder->creator->company_code ?? $user->company_code;

        $customers = Customer::when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })->get();

        $products = Product::with(['brand', 'variants.uom', 'formulation'])->get();
        $uoms = Uom::all();
        $formulas = Formula::all();

        // Category: Use SLS_CATEGORY for Internal, PO_CATEGORY for External
        $categoryGroupCode = $request->routeIs('purchase-orders.internal.*') ? 'SLS_CATEGORY' : 'PO_CATEGORY';
        $categories = Attribute::whereHas('group', function ($q) use ($categoryGroupCode) {
            $q->where('code', $categoryGroupCode);
        })->get();

        $statuses = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->get();

        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();

        $brands = Brand::with('customer')
            ->when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })->get();

        $suppliers = Supplier::all();

        $parts = explode('/', $purchaseOrder->po_number);
        $currentSequence = $parts[0] ?? '001';

        return view($this->getViewPath($request) . '.edit', compact(
            'purchaseOrder', 'customers', 'products', 'categories', 'statuses', 'page', 'brands', 'suppliers',
            'companyCode', 'currentSequence', 'uoms', 'formulas', 'currencies'
        ));
    }

    public function update(Request $request, $id)
    {
        // Check if user is not Finance/Admin and needs approval
        if (!Auth::user()->hasAnyRole(['admin', 'finance']) && !$this->isRequestApproved($id, 'edit')) {
            return redirect()->back()->with('error', 'Updating this PO requires approval from Finance.');
        }

        $mode = $this->getRouteMode($request);

        $request->validate([
            'po_number' => 'required|string|unique:t_purchase_orders,po_number,' . $id,
            'po_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'po_category' => 'required|exists:m_attribute,id',
            'currency_id' => 'required|exists:m_attribute,id',
            'items' => 'required|array|min:1',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price_per_qty' => 'required',
            'items.*.product_or_description' => 'required|string',
            'items.*.netto' => 'nullable|numeric',
            'items.*.uom_id' => 'nullable|exists:m_uom,id',
            'items.*.formula_id' => 'nullable|exists:t_formula,id',
        ]);

        DB::beginTransaction();
        try {
            $po = PurchaseOrder::findOrFail($id);
            $parseCurrency = function ($val) {
                if (is_numeric($val))
                    return $val;
                return floatval(str_replace(['.', ','], ['', '.'], $val));
            };

            $subtotal = 0;
            foreach ($request->items as $item) {
                $price = $parseCurrency($item['price_per_qty']);
                $subtotal += $item['qty'] * $price;
            }

            $taxAmount = 0;
            if ($request->tax_status == 'yes') {
                $taxRate = 11;
                $taxAmount = $subtotal * ($taxRate / 100);
            }

            $grandTotal = $subtotal + $taxAmount;

            $poNumber = $request->po_number;
            $orderNumber = explode('/', $poNumber)[0] ?? '001';

            $po->update([
                'po_number' => $poNumber,
                'order_number' => $orderNumber,
                'po_date' => $request->po_date,
                'customer_id' => $request->customer_id,
                'brand_id' => $request->brand_id,
                'supplier_id' => $request->supplier_id,
                'po_category' => $request->po_category,
                'currency_id' => $request->currency_id,
                'subtotal' => $subtotal,
                'tax_status' => $request->tax_status == 'yes',
                'tax' => $taxAmount,
                'grand_total' => $grandTotal,
            ]);

            $category = Attribute::find($request->po_category);
            $catCode = $category && $category->code ? $category->code : 'XXX';

            $po->items()->delete();
            foreach ($request->items as $item) {
                $productOrDesc = $item['product_or_description'] ?? null;
                $productId = null;
                $description = null;

                if ($productOrDesc) {
                    if (is_numeric($productOrDesc)) {
                        $product = Product::find($productOrDesc);
                        if ($product) {
                            $productId = $product->id;
                            $description = $product->name;
                        }
                        else {
                            $description = $productOrDesc;
                        }
                    }
                    else {
                        $description = $productOrDesc;
                    }
                }

                if (in_array($catCode, ['FG', 'BULK'])) {
                    $description = null;
                }

                PurchaseOrderItem::create([
                    'purchase_orders_id' => $po->id,
                    'product_id' => $productId,
                    'netto' => $item['netto'] ?? null,
                    'uom_id' => $item['uom_id'] ?? null,
                    'formula_id' => $item['formula_id'] ?? null,
                    'description' => $description,
                    'qty' => $item['qty'],
                    'price_per_qty' => $parseCurrency($item['price_per_qty']),
                    'currency_rate' => $request->currency_rate ?? 1,
                ]);
            }

            DB::commit();
            return redirect()->route('purchase-orders.' . $mode . '.index')->with('success', 'Purchase Order updated successfully.');
        }
        catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error updating Purchase Order: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        // Check if user is not Finance/Admin and needs approval
        if (!Auth::user()->hasAnyRole(['admin', 'finance']) && !$this->isRequestApproved($id, 'cancel')) {
            return response()->json(['error' => 'Canceling this PO requires approval from Finance.'], 403);
        }

        $po = PurchaseOrder::findOrFail($id);
        $statusBatal = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'BATAL_SO')->first();

        if ($statusBatal) {
            $po->update(['status' => $statusBatal->id]);
            return response()->json(['success' => 'Purchase Order cancelled successfully.']);
        }

        return response()->json(['error' => 'Cancellation status not found.'], 404);    }

    public function indexRequest(Request $request)
    {
        if (!Auth::user()->hasAnyRole(['admin', 'finance', 'ppic'])) {
            return redirect()->back()->with('error', 'You do not have permission to access requests.');
        }

        $page = 'Purchase Order Requests';
        if ($request->ajax()) {
            $data = PurchaseOrderRequest::with(['purchaseOrder', 'requester', 'statusAttribute'])->latest();
            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('type', function ($row) {
                return ucfirst($row->type);
            })
                ->addColumn('action', function ($row) {
                if ($row->statusAttribute->code == 'REQ_PENDING') {
                    return '<button class="btn btn-sm btn-success btn-approve" data-id="' . $row->id . '">Approve</button>
                                <button class="btn btn-sm btn-danger btn-reject" data-id="' . $row->id . '">Reject</button>';
                }
                return '-';
            })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('pages.admin.purchase_order.requests', compact('page'));
    }

    public function storeRequest(Request $request)
    {
        $request->validate([
            'purchase_order_id' => 'required|exists:t_purchase_orders,id',
            'type' => 'required|in:edit,cancel',
            'reason' => 'required|string',
        ]);

        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_PENDING')->first();

        PurchaseOrderRequest::create([
            'purchase_order_id' => $request->purchase_order_id,
            'type' => $request->type,
            'reason' => $request->reason,
            'status_id' => $statusPending->id,
            'requested_by' => Auth::id(),
        ]);

        return response()->json(['success' => 'Request submitted successfully.']);
    }

    public function approveRequest($id)
    {
        if (!Auth::user()->hasAnyRole(['admin', 'finance', 'ppic'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $req = PurchaseOrderRequest::findOrFail($id);
        $statusApproved = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'APPROVED_SR')->first();

        $req->update([
            'status_id' => $statusApproved->id,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        // Update PO status based on request type
        $po = $req->purchaseOrder;
        if ($req->type === 'cancel') {
            $batalStatus = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_ORDER');
            })->where('code', 'BATAL_SO')->first();
            if ($batalStatus) {
                $po->update(['status' => $batalStatus->id]);
            }
        }
        elseif ($req->type === 'edit') {
            $draftStatus = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_ORDER');
            })->where('code', 'DRAFT_SO')->first();
            if ($draftStatus) {
                $po->update(['status' => $draftStatus->id]);
            }
        }

        return response()->json(['success' => 'Request approved.']);
    }

    public function rejectRequest($id)
    {
        if (!Auth::user()->hasAnyRole(['admin', 'finance', 'ppic'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $req = PurchaseOrderRequest::findOrFail($id);
        $statusRejected = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REJECTED_SR')->first();

        $req->update([
            'status_id' => $statusRejected->id,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return response()->json(['success' => 'Request rejected.']);
    }

    public function processOrder(Request $request, $id)
    {
        if (!Auth::user()->hasAnyRole(['admin', 'ppic'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $po = PurchaseOrder::findOrFail($id);
        $statusProses = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PROSES_SO')->first();

        if ($statusProses) {
            $po->update(['status' => $statusProses->id]);
            return response()->json(['success' => 'Purchase Order processed.']);
        }

        return response()->json(['error' => 'Status not found.'], 404);
    }

    public function completeOrder(Request $request, $id)
    {
        if (!Auth::user()->hasAnyRole(['admin', 'ppic', 'finance'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $po = PurchaseOrder::findOrFail($id);
        $statusSelesai = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'SELESAI_SO')->first();

        if ($statusSelesai) {
            $po->update(['status' => $statusSelesai->id]);
            return response()->json(['success' => 'Purchase Order completed.']);
        }

        return response()->json(['error' => 'Status not found.'], 404);
    }

    private function isRequestApproved($poId, $type)
    {
        return PurchaseOrderRequest::where('purchase_order_id', $poId)
            ->where('type', $type)
            ->whereHas('statusAttribute', function ($q) {
            $q->where('code', 'REQ_APPROVED');
        })
            ->exists();
    }

    private function getRomanMonth($month)
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $roman[$month - 1] ?? 'I';
    }
}
