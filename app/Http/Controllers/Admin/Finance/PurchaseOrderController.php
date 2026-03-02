<?php

namespace App\Http\Controllers\Admin\Finance;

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
        
        $viewPermission = 'view purchase orders ' . $mode;
        $hasViewPermission = $user->can($viewPermission);
        
        $companyId = $user->employee ? $user->employee->company_id : null;
        $isPPIC = $user->hasRole('PPIC');

        if ($request->ajax()) {
            $data = PurchaseOrder::with(['customer', 'category', 'statusOrder', 'activeRequest.statusAttribute', 'activeRequest.typeAttribute'])
                ->where('po_type_id', $type->id)
                ->orderBy('id', 'desc');

            if ($isPPIC) {
                $data->where(function($q) {
                    $q->whereHas('statusOrder', function ($sq) {
                        $sq->whereIn('code', ['PENDING_SO', 'CONFIRM_SO', 'PROCESS_SO', 'SENT_SO', 'DONE_SO']);
                    });
                });
                
                // Exclude PO with "PO-LEGAL" in po_number for PPIC
                $data->where('po_number', 'NOT LIKE', '%PO-LEGAL%');
            }

            $activeCompanyId = session('active_company_id');
            if (!$activeCompanyId) {
                $activeCompanyId = $user->getActiveCompanyId();
            }
            
            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
            
            if ($activeCompanyId === 'all') {
                if (!$isExcludedRole) {
                    $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                    if (!empty($userCompanies)) {
                        $data->whereIn('po_source', $userCompanies);
                    }
                }
            } elseif ($activeCompanyId) {
                $data->where('po_source', $activeCompanyId);
            }

            if ($filter = $request->get('filter')) {
                switch ($filter) {
                    case 'draft':
                        if (!$isPPIC) {
                            $data->whereHas('statusOrder', function ($q) {
                                $q->where('code', 'DRAFT_SO');
                            })->whereNull('active_request_id');
                        }
                        break;
                    case 'request':
                        if (!$isPPIC) {
                            $data->whereNotNull('active_request_id');
                        }
                        break;
                    case 'pending':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'PENDING_SO');
                        })->whereNull('active_request_id');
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
                    case 'kirim':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'SENT_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'cancel':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->whereIn('code', ['CANCELED_SO', 'CANCEL_SO']);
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
                $actions = '<div class="btn-group">
                                <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                    <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-right">';

                $user = Auth::user();
                
                // Determine permission based on mode
                $viewPermission = 'view purchase orders ' . $mode;
                $editPermission = 'edit purchase orders ' . $mode;
                $deletePermission = 'delete purchase orders ' . $mode;

                $isApprovedEdit = $row->activeRequest && $row->activeRequest->typeAttribute && $row->activeRequest->typeAttribute->code == 'REQ_TYPE_EDIT' && $row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_APPROVED';
                $hasActiveRequest = $row->activeRequest !== null;
                $hasPendingRequest = $row->activeRequest && $row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_PENDING';
                $isDraft = $row->statusOrder && $row->statusOrder->code == 'DRAFT_SO';
                $isConfirmed = $row->statusOrder && $row->statusOrder->code == 'CONFIRM_SO';

                if ($user->can($viewPermission)) {
                    $actions .= '<li><a href="' . route('purchase-orders.' . $mode . '.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                }

                if (!$isConfirmed && $user->can($editPermission)) {
                    $canEdit = $isApprovedEdit || !$hasPendingRequest;
                    if ($canEdit) {
                        $actions .= '<li><a href="' . route('purchase-orders.' . $mode . '.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                }

                if (!$isDraft && $user->can('request purchase orders ' . $mode) && !$hasActiveRequest) {
                    $actions .= '<li><a href="#" class="btn-ajukan" data-id="' . $row->id . '" data-type="edit"><i class="fa fa-pencil-square-o"></i> Ajukan Edit</a></li>';
                }

                if (!$isDraft && $user->can('request purchase orders ' . $mode) && (!$hasPendingRequest && (!$hasActiveRequest || $isApprovedEdit))) {
                    $actions .= '<li><a href="#" class="btn-ajukan" data-id="' . $row->id . '" data-type="cancel"><i class="fa fa-ban"></i> Ajukan Cancel</a></li>';
                }

                if (!$isConfirmed && $user->can($deletePermission) && !$hasPendingRequest) {
                    $actions .= '<li class="divider"></li>';
                    $actions .= '<li><a href="#" onclick="deleteData(' . $row->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                }

                $actions .= '</ul></div>';

                return $actions;
            })
                ->addColumn('date', function ($row) {
                return $row->po_date ? $row->po_date->format('d-m-Y') : '';
            })
                ->addColumn('customer_name', function ($row) {
                return $row->customer ? $row->customer->full_name : '-';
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
        
        if ($isPPIC) {
            $baseQuery->where(function($q) {
                $q->whereHas('statusOrder', function ($sq) {
                    $sq->whereIn('code', ['PENDING_SO', 'CONFIRM_SO', 'PROCESS_SO', 'SENT_SO', 'DONE_SO']);
                });
            });
            
            $baseQuery->where('po_number', 'NOT LIKE', '%PO-LEGAL%');
        }
        
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $baseQuery->whereIn('po_source', $userCompanies);
                }
            }
        } elseif ($activeCompanyId) {
            $baseQuery->where('po_source', $activeCompanyId);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => $isPPIC ? 0 : (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'DRAFT_SO');
        })->whereNull('active_request_id')->count(),
            'request' => $isPPIC ? 0 : (clone $baseQuery)->whereNotNull('active_request_id')->count(),
            'pending' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'PENDING_SO');
        })->whereNull('active_request_id')->count(),
            'confirmed' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'CONFIRM_SO');
        })->whereNull('active_request_id')->count(),
            'proses' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'PROCESS_SO');
        })->whereNull('active_request_id')->count(),
            'send' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'SENT_SO');
        })->whereNull('active_request_id')->count(),
            'cancel' => $isPPIC ? 0 : (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->whereIn('code', ['CANCELED_SO', 'CANCEL_SO']);
        })->count(),
            'finish' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
            $q->where('code', 'DONE_SO');
        })->count()
        ];

        $page = 'Purchase Order ' . $type->name;
        return view($this->getViewPath($request) . '.index', compact('page', 'counts', 'isPPIC'));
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

    public function getProducts(Request $request)
    {
        $brandId = $request->get('brand_id');
        
        $products = Product::with(['brand', 'variants.uom', 'formulation'])
            ->when($brandId, function($q) use ($brandId) {
                return $q->where('brand_id', $brandId);
            })
            ->get();

        $productsData = $products->map(function($prod) {
            return [
                'id' => $prod->id,
                'text' => ($prod->brand->brand_name ?? 'No Brand') . ' ' . $prod->name . ' ' . ($prod->no_bpom ?? '-'),
                'brand_id' => $prod->brand_id,
                'variants' => $prod->variants->map(function($v) {
                    return [
                        'id' => $v->id,
                        'netto' => $v->netto,
                        'uom_id' => $v->uom_id,
                        'uom_symbol' => $v->uom->symbol ?? ''
                    ];
                }),
                'formula_id' => $prod->formulation->id ?? null
            ];
        });

        return response()->json($productsData);
    }

    public function create(Request $request)
    {
        $type = $this->getOrderType($request);
        $page = 'Purchase Order ' . $type->name;
        $user = Auth::user();
        $companyCode = $user->company_code;

        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        $customersQuery = Customer::query();
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $customersQuery->whereHas('salesPic.employee', function ($q) use ($userCompanies) {
                        $q->whereIn('company_id', $userCompanies);
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $customersQuery->whereHas('salesPic.employee', function ($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }
        
        $customers = $customersQuery->get();

        $products = Product::with(['brand', 'variants.uom', 'formulation'])->get();
        $uoms = Uom::all();
        $formulas = Formula::all();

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

        $defaultCurrency = null;
        if ($request->routeIs('purchase-orders.internal.*')) {
            $defaultCurrency = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'CURRENCY');
            })->where('code', 'IDR')->first();

            if (!$defaultCurrency) {
                throw new \Exception('IDR currency not found in CURRENCY attribute group. Please run seeders.');
            }
        }

        $brandsQuery = Brand::with('customer');
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $brandsQuery->whereHas('customer.salesPic.employee', function ($q) use ($userCompanies) {
                        $q->whereIn('company_id', $userCompanies);
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $brandsQuery->whereHas('customer.salesPic.employee', function ($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }
        
        $brands = $brandsQuery->get();

        $suppliers = Supplier::all();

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

            $poNumber = sprintf('%s/PO-%s/%s-%s/%s/%s', $orderNumber, $catCode, $companyCode, $brandCode, $monthRoman, $year);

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
        if (!Auth::user()->can('approve purchase order requests')) {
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
                'is_locked' => false, 
                'active_request_id' => null
            ];

            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_EDIT') {
                $statusDraft = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'DRAFT_SO')->first();

                if ($statusDraft) {
                    $updateData['status_order_id'] = $statusDraft->id;
                }
            }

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
        if (!Auth::user()->can('approve purchase order requests')) {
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
                'is_locked' => false,
                'active_request_id' => null
            ]);

            return redirect()->back()->with('success', 'Request ditolak. Status PO tetap di status sebelumnya.');
        }

        return redirect()->back()->with('error', 'Tidak ada request aktif untuk ditolak.');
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

    public function setPending($id)
    {
        abort_unless(auth()->user()->can('set pending purchase orders'), 403);
        
        $po = PurchaseOrder::findOrFail($id);

        if ($po->is_locked) {
            return redirect()->back()->with('error', 'Purchase Order is locked.');
        }

        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PENDING_SO')->first();

        if ($statusPending) {
            $po->update(['status_order_id' => $statusPending->id]);
        }

        return redirect()->back()->with('success', 'Purchase Order set to Pending.');
    }

    public function send($id)
    {
        abort_unless(auth()->user()->can('send purchase orders'), 403);
        
        $po = PurchaseOrder::findOrFail($id);

        if ($po->is_locked) {
            return redirect()->back()->with('error', 'Purchase Order is locked.');
        }

        $currentStatus = $po->statusOrder ? $po->statusOrder->code : null;
        if ($currentStatus !== 'DONE_SO') {
            return redirect()->back()->with('error', 'Purchase Order harus berstatus Finish sebelum bisa dikirim.');
        }

        $statusSent = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'SENT_SO')->first();

        if ($statusSent) {
            $po->update(['status_order_id' => $statusSent->id]);
        }

        return redirect()->back()->with('success', 'Purchase Order telah dikirim.');
    }

    public function reject($id)
    {
        $po = PurchaseOrder::findOrFail($id);

        if ($po->is_locked) {
            return redirect()->back()->with('error', 'Purchase Order is locked.');
        }

        $statusCancelled = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CANCELED_SO')->first();

        if (!$statusCancelled) {
            return redirect()->back()->with('error', 'Status CANCELED_SO not found. Please run seeders.');
        }

        $po->update(['status_order_id' => $statusCancelled->id]);

        return redirect()->back()->with('success', 'Purchase Order ditolak dan dibatalkan.');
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

        if (!Auth::user()->can('edit purchase orders internal') && !Auth::user()->can('edit purchase orders external') && !$this->isRequestApproved($id, 'edit')) {
            return redirect()->back()->with('error', 'Editing this PO requires approval from Finance. Please submit an "Ajukan Edit" request first.');
        }

        $type = $this->getOrderType($request);
        $page = 'Edit Purchase Order ' . $type->name;
        $user = Auth::user();
        $companyCode = $purchaseOrder->creator->company_code ?? $user->company_code;

        // Get activeCompanyId from session (topbar dropdown)
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }

        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        // Filter customers based on activeCompanyId
        $customersQuery = Customer::query();
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $customersQuery->whereHas('salesPic.employee', function ($q) use ($userCompanies) {
                        $q->whereIn('company_id', $userCompanies);
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $customersQuery->whereHas('salesPic.employee', function ($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }
        
        $customers = $customersQuery->get();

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

        // Filter brands based on activeCompanyId
        $brandsQuery = Brand::with('customer');
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $brandsQuery->whereHas('customer.salesPic.employee', function ($q) use ($userCompanies) {
                        $q->whereIn('company_id', $userCompanies);
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $brandsQuery->whereHas('customer.salesPic.employee', function ($q) use ($activeCompanyId) {
                $q->where('company_id', $activeCompanyId);
            });
        }
        
        $brands = $brandsQuery->get();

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
        $isAdminFinance = Auth::user()->can('edit purchase orders internal') || Auth::user()->can('edit purchase orders external');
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
        if (!Auth::user()->can('edit purchase orders internal') && !Auth::user()->can('edit purchase orders external') && !$this->isRequestApproved($id, 'cancel')) {
            return response()->json(['error' => 'Canceling this PO requires approval from Finance.'], 403);
        }

        $po = PurchaseOrder::findOrFail($id);
        $po->items()->delete();
        $po->delete();
        return response()->json(['success' => 'Purchase Order deleted successfully.']);
    }

    public function storeRequest(Request $request)
    {
        $request->validate([
            'purchase_order_id' => 'required|exists:t_purchase_orders,id',
            'type' => 'required|in:edit,cancel',
            'reason' => 'required|string',
        ]);

        $po = PurchaseOrder::findOrFail($request->purchase_order_id);

        if ($po->activeRequest) {
            return response()->json(['error' => 'Purchase Order already has an active request.'], 400);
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

    private function getRomanMonth($month)
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $roman[$month - 1] ?? 'I';
    }

    public function searchFormulas(Request $request)
    {
        $search = $request->get('q', '');
        $id = $request->get('id');

        // If searching by ID (for edit mode)
        if ($id) {
            $formula = Formula::find($id);
            if ($formula) {
                return response()->json([
                    'results' => [[
                        'id' => $formula->id,
                        'text' => $formula->formula_no . ' - ' . ($formula->product_name ?? ''),
                        'formula_no' => $formula->formula_no,
                        'product_name' => $formula->product_name ?? ''
                    ]]
                ]);
            }
            return response()->json(['results' => []]);
        }

        // Search formulas
        $query = Formula::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('formula_no', 'like', "%{$search}%")
                  ->orWhere('product_name', 'like', "%{$search}%");
            });
        }

        $formulas = $query->orderBy('created_at', 'desc')
                          ->limit(20)
                          ->get();

        $results = [];
        foreach ($formulas as $formula) {
            $results[] = [
                'id' => $formula->id,
                'text' => $formula->formula_no . ' - ' . ($formula->product_name ?? ''),
                'formula_no' => $formula->formula_no,
                'product_name' => $formula->product_name ?? ''
            ];
        }

        return response()->json(['results' => $results]);
    }
}
