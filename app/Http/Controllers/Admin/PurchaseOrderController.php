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
        $user = Auth::user();
        $isAdmin = $user->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance']);
        $companyId = $user->employee ? $user->employee->company_id : null;

        if ($request->ajax()) {
            $data = PurchaseOrder::with(['customer', 'category', 'statusOrder', 'activeRequest.statusAttribute', 'activeRequest.typeAttribute'])
                ->where('po_type_id', $type->id);

            if ($companyId && !$isAdmin) {
                $data->where('po_source', $companyId);
            }

            if ($filter = $request->get('filter')) {
                switch ($filter) {
                    case 'draft':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'DRAFT_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'request':
                        $data->whereNotNull('active_request_id');
                        break;
                    case 'confirmed':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'CONFIRM_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'proses':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'PROCESS_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'cancel':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'CANCELED_SO');
                        });
                        break;
                    case 'selesai':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'DONE_SO');
                        });
                        break;
                }
            }

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) use ($mode) {
                $btn = '<div class="btn-group">';
                $btn .= '<button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                $btn .= 'Action <span class="caret"></span>';
                $btn .= '</button>';
                $btn .= '<ul class="dropdown-menu dropdown-menu-right">';

                $user = Auth::user();
                $isMarketing = $user->hasAnyRole(['Marketing', 'MARKETING', 'marketing']);
                $isFinance = $user->hasAnyRole(['Finance', 'finance', 'FINANCE']);
                $isAdmin = $user->hasAnyRole(['Super Admin', 'admin', 'ADMIN', 'finance', 'Finance']); // Finance often seen as admin in previous logic

                $isApprovedEdit = $row->activeRequest && $row->activeRequest->typeAttribute && $row->activeRequest->typeAttribute->code == 'REQ_TYPE_EDIT' && $row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_APPROVED';
                $hasActiveRequest = $row->activeRequest !== null;
                $hasPendingRequest = $row->activeRequest && $row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_PENDING';

                // 1. View (All Roles)
                $btn .= '<li><a href="' . route('purchase-orders.' . $mode . '.show', $row->id) . '"><i class="fa fa-eye"></i> View</a></li>';

                // 2. Edit (Marketing only if Edit Request is Approved, or Admin always if not locked by pending)
                // Note: Super Admin/Admin can always edit if no pending request.
                $canAdminEdit = $user->hasAnyRole(['Super Admin', 'admin']) && !$hasPendingRequest;
                if (($isMarketing && $isApprovedEdit) || $canAdminEdit) {
                    $btn .= '<li><a href="' . route('purchase-orders.' . $mode . '.edit', $row->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                }

                // 3. Ajukan Edit (Marketing only, if NO active request)
                if ($isMarketing && !$hasActiveRequest) {
                    $btn .= '<li><a href="#" class="btn-ajukan" data-id="' . $row->id . '" data-type="edit"><i class="fa fa-pencil-square-o"></i> Ajukan Edit</a></li>';
                }

                $btn .= '<li role="separator" class="divider"></li>';

                // 4. Ajukan Cancel (Marketing only, if no pending request and (no active request OR is approved edit))
                if ($isMarketing && (!$hasPendingRequest && (!$hasActiveRequest || $isApprovedEdit))) {
                    $btn .= '<li><a href="#" class="btn-ajukan" data-id="' . $row->id . '" data-type="cancel"><i class="fa fa-ban"></i> Ajukan Cancel</a></li>';
                }

                // 5. Delete/Cancel (Admin only, if not locked by pending)
                if ($user->hasAnyRole(['Super Admin', 'admin']) && !$hasPendingRequest) {
                    $btn .= '<li><a href="#" onclick="deleteData(' . $row->id . ')"><i class="fa fa-trash"></i> Delete/Cancel</a></li>';
                }

                // Remove redundant locked messages to keep menu clean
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
                $label = $row->statusOrder ? $row->statusOrder->name : '-';

                if ($row->activeRequest) {
                    $reqType = $row->activeRequest->typeAttribute->name ?? 'Req';
                    $reqStatus = $row->activeRequest->statusAttribute->name ?? 'Pending';

                    $badgeClass = 'label-warning';
                    if ($row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_APPROVED') {
                        $badgeClass = 'label-success';
                        $reqStatus = 'Disetujui';
                    }
                    elseif ($row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_REJECTED') {
                        $badgeClass = 'label-danger';
                        $reqStatus = 'Ditolak';
                    }

                    $label .= ' <br><span class="label ' . $badgeClass . '">' . $reqType . ': ' . $reqStatus . '</span>';
                }

                return $label;
            })
                ->rawColumns(['action', 'status_label'])
                ->make(true);
        }

        $baseQuery = PurchaseOrder::where('po_type_id', $type->id);
        if ($companyId && !$isAdmin) {
            $baseQuery->where('po_source', $companyId);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'DRAFT_SO');
        })->whereNull('active_request_id')->count(),
            'request' => (clone $baseQuery)->whereNotNull('active_request_id')->count(),
            'confirmed' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'CONFIRM_SO');
        })->whereNull('active_request_id')->count(),
            'proses' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'PROCESS_SO');
        })->whereNull('active_request_id')->count(),
            'cancel' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'CANCELED_SO');
        })->count(),
            'finish' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'DONE_SO');
        })->count()
        ];

        $page = 'Purchase Order ' . $type->name;
        return view($this->getViewPath($request) . '.index', compact('page', 'counts'));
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
                'status_order_id' => $statusDraft->id,
                'active_request_id' => null,
                'is_locked' => false,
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
        $purchaseOrder = PurchaseOrder::with(['items.product.brand', 'items.uom', 'customer', 'supplier', 'brand', 'category', 'statusAttribute', 'currency', 'source', 'requests.statusAttribute', 'requests.requester'])->findOrFail($id);
        $page = 'Purchase Order Detail';
        return view($this->getViewPath($request) . '.show', compact('purchaseOrder', 'page'));
    }

    public function approveFinance($id)
    {
        if (!Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance'])) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $po = PurchaseOrder::findOrFail($id);

        if ($po->activeRequest) {
            $req = $po->activeRequest;
            $statusApproved = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_REQUEST');
            })->where('code', 'REQ_APPROVED')->first();

            $req->update([
                'request_status' => $statusApproved->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'approved_by_finance' => Auth::id(),
                'approved_at_finance' => now(),
            ]);

            $updateData = [
                'is_locked' => true, // Keep locked as per point 6 flow
                'active_request_id' => $req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_EDIT' ? $req->id : null
            ];

            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_CANCEL') {
                $statusCancelled = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'CANCELED_SO')->first();

                if ($statusCancelled) {
                    $updateData['status_order_id'] = $statusCancelled->id;
                }
            }

            $po->update($updateData);

            return redirect()->back()->with('success', 'Request approved successfully.');
        }

        // Default approval flow (e.g., Draft -> Confirm)
        $statusConfirm = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CONFIRM_SO')->first();

        if ($statusConfirm) {
            $po->update(['status_order_id' => $statusConfirm->id]);
            return redirect()->back()->with('success', 'Purchase Order confirmed.');
        }

        return redirect()->back()->with('error', 'Status CONFIRM_SO not found.');
    }

    public function rejectFinance($id)
    {
        if (!Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance'])) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $po = PurchaseOrder::findOrFail($id);

        if ($po->activeRequest) {
            $req = $po->activeRequest;
            $statusRejected = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_REQUEST');
            })->where('code', 'REQ_REJECTED')->first();

            $req->update([
                'request_status' => $statusRejected->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $po->update([
                'is_locked' => true,
                'active_request_id' => null
            ]);

            return redirect()->back()->with('success', 'Request rejected.');
        }

        // Default rejection flow -> Cancel PO?
        $statusCancelled = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CANCELLED_SO')->first();

        if ($statusCancelled) {
            $po->update(['status_order_id' => $statusCancelled->id]);
            return redirect()->back()->with('success', 'Purchase Order cancelled/rejected.');
        }

        return redirect()->back()->with('error', 'Status CANCELLED_SO not found.');
    }

    public function confirm($id)
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->is_locked) {
            return redirect()->back()->with('error', 'Purchase Order is locked.');
        }

        $statusConfirm = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CONFIRM_SO')->first();

        if (!$statusConfirm) {
            return redirect()->back()->with('error', 'Status CONFIRM_SO not found. Please run seeders.');
        }

        $po->update(['status_order_id' => $statusConfirm->id]);

        return redirect()->back()->with('success', 'Purchase Order confirmed successfully.');
    }

    public function processOrder($id)
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->is_locked) {
            return redirect()->back()->with('error', 'Purchase Order is locked.');
        }

        $statusProcess = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PROCESS_SO')->first();

        if ($statusProcess) {
            $po->update(['status_order_id' => $statusProcess->id]);
        }

        return redirect()->back()->with('success', 'Purchase Order processing started.');
    }

    public function completeOrder($id)
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->is_locked) {
            return redirect()->back()->with('error', 'Purchase Order is locked.');
        }

        $statusDone = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'DONE_SO')->first();

        if ($statusDone) {
            $po->update(['status_order_id' => $statusDone->id]);
        }

        return redirect()->back()->with('success', 'Purchase Order completed.');
    }

    private function isRequestApproved($poId, $type)
    {
        $typeCode = $type == 'edit' ? 'REQ_TYPE_EDIT' : 'REQ_TYPE_CANCEL';

        return PurchaseOrderRequest::where('purchase_order_id', $poId)
            ->whereHas('typeAttribute', function ($q) use ($typeCode) {
            $q->where('code', $typeCode);
        })
            ->whereHas('statusAttribute', function ($q) {
            $q->where('code', 'REQ_APPROVED');
        })
            ->exists();
    }

    public function edit(Request $request, $id)
    {
        $purchaseOrder = PurchaseOrder::with(['items.product.variants', 'statusOrder'])->findOrFail($id);

        // Check if user is not Finance/Admin and needs approval
        if (!Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance']) && !$this->isRequestApproved($id, 'edit')) {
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
        $isAdminFinance = Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance']);
        if (!$isAdminFinance && !$this->isRequestApproved($id, 'edit')) {
            return redirect()->back()->with('error', 'Using logic Updating this PO requires approval from Finance. Please submit an "Ajukan Edit" request first.');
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

            $updateData = [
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
            ];

            // Update status if provided (Admin only, usually)
            if ($request->has('status_order_id')) {
                $updateData['status_order_id'] = $request->status_order_id;
            }

            $po->update($updateData);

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
            if (!$isAdminFinance) {
                // Find active edit request that was approved (REQ_APPROVED)
                $editRequest = $po->requests()
                    ->whereHas('typeAttribute', function ($q) {
                    $q->where('code', 'REQ_TYPE_EDIT');
                })
                    ->whereHas('statusAttribute', function ($q) {
                    $q->where('code', 'REQ_APPROVED');
                })->latest()->first();

                if ($editRequest) {
                    $statusCompleted = Attribute::whereHas('group', function ($q) {
                        $q->where('code', 'STS_REQUEST');
                    })->where('code', 'REQ_COMPLETED')->first();

                    if ($statusCompleted) {
                        $editRequest->update([
                            'request_status' => $statusCompleted->id
                        ]);
                    }
                }

                // Unlock and clear active_request_id (User wants it NOT locked after edit)
                // And ensure it goes back to Confirmed status
                $statusConfirmed = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_PURCHASE_ORDER');
                })->where('code', 'CONFIRM_SO')->first();

                $updateData = [
                    'is_locked' => false,
                    'active_request_id' => null
                ];

                if ($statusConfirmed) {
                    $updateData['status_order_id'] = $statusConfirmed->id;
                }

                $po->update($updateData);
            }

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
        if (!Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance']) && !$this->isRequestApproved($id, 'cancel')) {
            return response()->json(['error' => 'Canceling this PO requires approval from Finance.'], 403);
        }

        $po = PurchaseOrder::findOrFail($id);
        $po->items()->delete();
        $po->delete();
        return response()->json(['success' => 'Purchase Order deleted successfully.']);
    }

    public function indexRequest(Request $request)
    {
        if (!Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance', 'ppic', 'PPIC'])) {
            return redirect()->back()->with('error', 'You do not have permission to access requests.');
        }

        $page = 'Purchase Order Requests';
        if ($request->ajax()) {
            $data = PurchaseOrderRequest::with(['purchaseOrder', 'requester', 'statusAttribute', 'typeAttribute'])->latest();
            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('type', function ($row) {
                return $row->typeAttribute->name ?? '-';
            })
                ->addColumn('action', function ($row) {
                if ($row->statusAttribute && $row->statusAttribute->code == 'REQ_PENDING') {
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

        $po = PurchaseOrder::findOrFail($request->purchase_order_id);

        if ($po->is_locked) {
            return response()->json(['error' => 'Purchase Order is already locked with an active request.'], 400);
        }

        $typeCode = $request->type == 'edit' ? 'REQ_TYPE_EDIT' : 'REQ_TYPE_CANCEL';
        $typeAttr = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'TYP_REQUEST');
        })->where('code', $typeCode)->first();

        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_PENDING')->first();

        DB::beginTransaction();
        try {
            $newRequest = PurchaseOrderRequest::create([
                'purchase_order_id' => $request->purchase_order_id,
                'request_type' => $typeAttr->id,
                'reason' => $request->reason,
                'request_status' => $statusPending->id,
                'requested_by' => Auth::id(),
            ]);

            $po->update([
                'is_locked' => true,
                'active_request_id' => $newRequest->id
            ]);

            DB::commit();
            return response()->json(['success' => 'Request submitted successfully.']);
        }
        catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error submitting request: ' . $e->getMessage()], 500);
        }
    }

    public function approveRequest($id)
    {
        if (!Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        DB::beginTransaction();
        try {
            $req = PurchaseOrderRequest::with('purchaseOrder')->findOrFail($id);
            $po = $req->purchaseOrder;

            $statusApproved = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_REQUEST');
            })->where('code', 'REQ_APPROVED')->first();

            $req->update([
                'request_status' => $statusApproved->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            // If it's a cancel request, update PO status
            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_CANCEL') {
                $statusCancelled = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'CANCELLED_SO')->first();

                if ($statusCancelled) {
                    $po->update(['status_order_id' => $statusCancelled->id]);
                }
            }

            // Unlock PO and reset active request
            $po->update([
                'is_locked' => false,
                'active_request_id' => null
            ]);

            DB::commit();
            return response()->json(['success' => 'Request approved.']);
        }
        catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function rejectRequest($id)
    {
        if (!Auth::user()->hasAnyRole(['Super Admin', 'admin', 'finance', 'Finance'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        DB::beginTransaction();
        try {
            $req = PurchaseOrderRequest::with('purchaseOrder')->findOrFail($id);
            $po = $req->purchaseOrder;

            $statusRejected = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_REQUEST');
            })->where('code', 'REQ_REJECTED')->first();

            $req->update([
                'request_status' => $statusRejected->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            // Unlock PO and reset active request
            $po->update([
                'is_locked' => false,
                'active_request_id' => null
            ]);

            DB::commit();
            return response()->json(['success' => 'Request rejected.']);
        }
        catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    private function getRomanMonth($month)
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $roman[$month - 1] ?? 'I';
    }
}
