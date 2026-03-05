<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use App\Models\Supplier;
use App\Models\Brand;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderRequest;
use App\Models\SalesOrderItem;
use App\Models\Formula;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class SalesOrderController extends Controller
{
    private function getRomanMonth($month)
    {
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $romans[$month - 1] ?? 'I';
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->employee ? $user->employee->company_id : null;

        if ($request->ajax()) {
            $data = SalesOrder::with(['customer', 'status', 'activeRequest.typeAttribute', 'activeRequest.statusAttribute'])
                ->orderBy('id', 'desc');

            $activeCompanyId = session('active_company_id');
            if (!$activeCompanyId) {
                $activeCompanyId = $user->getActiveCompanyId();
            }
            
            $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
            
            if ($activeCompanyId === 'all') {
                if (!$isExcludedRole) {
                    $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                    if (!empty($userCompanies)) {
                        $data->whereIn('so_source', $userCompanies);
                    }
                }
            } elseif ($activeCompanyId) {
                $data->where('so_source', $activeCompanyId);
            }

            if ($filter = $request->get('filter')) {
                switch ($filter) {
                    case 'draft':
                        $data->whereHas('status', function ($q) {
                            $q->where('code', 'DRAFT_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'request':
                        $data->whereNotNull('active_request_id');
                        break;
                    case 'pending':
                        $data->whereHas('status', function ($q) {
                            $q->where('code', 'PENDING_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'confirmed':
                        $data->whereHas('status', function ($q) {
                            $q->where('code', 'CONFIRM_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'proses':
                        $data->whereHas('status', function ($q) {
                            $q->where('code', 'PROCESS_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'kirim':
                        $data->whereHas('status', function ($q) {
                            $q->where('code', 'SENT_SO');
                        })->whereNull('active_request_id');
                        break;
                    case 'cancel':
                        $data->whereHas('status', function ($q) {
                            $q->whereIn('code', ['CANCELED_SO', 'CANCEL_SO']);
                        });
                        break;
                    case 'selesai':
                        $data->whereHas('status', function ($q) {
                            $q->where('code', 'DONE_SO');
                        });
                        break;
                }
            }

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';

                    $user = Auth::user();
                    
                    $viewPermission = 'view sales orders';
                    $editPermission = 'edit sales orders';
                    $deletePermission = 'delete sales orders';
                    $requestPermission = 'request sales orders';

                    $isApprovedEdit = $row->activeRequest && $row->activeRequest->typeAttribute && $row->activeRequest->typeAttribute->code == 'REQ_TYPE_EDIT' && $row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_APPROVED';
                    $hasActiveRequest = $row->activeRequest !== null;
                    $hasPendingRequest = $row->activeRequest && $row->activeRequest->statusAttribute && $row->activeRequest->statusAttribute->code == 'REQ_PENDING';
                    $isDraft = $row->status && $row->status->code == 'DRAFT_SO';
                    $isConfirmed = $row->status && $row->status->code == 'CONFIRM_SO';

                    if ($user->can($viewPermission)) {
                        $actions .= '<li><a href="' . route('sales-orders.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    }

                    if (!$isConfirmed && $user->can($editPermission)) {
                        $canEdit = $isApprovedEdit || !$hasPendingRequest;
                        if ($canEdit) {
                            $actions .= '<li><a href="' . route('sales-orders.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                        }
                    }

                    if (!$isDraft && $user->can($requestPermission) && !$hasActiveRequest) {
                        $actions .= '<li><a href="#" class="btn-ajukan" data-id="' . $row->id . '" data-type="edit"><i class="fa fa-pencil-square-o"></i> Ajukan Edit</a></li>';
                    }

                    if (!$isDraft && $user->can($requestPermission) && (!$hasPendingRequest && (!$hasActiveRequest || $isApprovedEdit))) {
                        $actions .= '<li><a href="#" class="btn-ajukan" data-id="' . $row->id . '" data-type="cancel"><i class="fa fa-ban"></i> Ajukan Cancel</a></li>';
                    }

                    if (!$isConfirmed && $user->can($deletePermission) && !$hasPendingRequest) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" onclick="deleteData(' . $row->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    $actions .= '</ul></div>';

                    return $actions;
                })
                ->addColumn('so_number_link', function ($row) {
                    $user = Auth::user();
                    if ($user->can('view sales orders')) {
                        return '<a href="' . route('sales-orders.show', $row->id) . '">' . $row->so_number . '</a>';
                    }
                    return $row->so_number;
                })
                ->addColumn('date', function ($row) {
                    return $row->so_date ? Carbon::parse($row->so_date)->format('d-m-Y') : '';
                })
                ->addColumn('customer_name', function ($row) {
                    return $row->customer ? $row->customer->full_name : '-';
                })
                ->addColumn('status_label', function ($row) {
                    $label = $row->status ? $row->status->name : '-';

                    if ($row->activeRequest) {
                        $reqStatus = 'Pending';
                        $badgeClass = 'label-warning';
                        
                        $label .= ' <br><span class="label ' . $badgeClass . '">Request: ' . $reqStatus . '</span>';
                    }

                    return $label;
                })
                ->rawColumns(['action', 'status_label', 'so_number_link'])
                ->make(true);
        }

        $baseQuery = SalesOrder::query();
        
        $activeCompanyId = session('active_company_id');
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                if (!empty($userCompanies)) {
                    $baseQuery->whereIn('so_source', $userCompanies);
                }
            }
        } elseif ($activeCompanyId) {
            $baseQuery->where('so_source', $activeCompanyId);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->whereHas('status', function ($q) {
                $q->where('code', 'DRAFT_SO');
            })->whereNull('active_request_id')->count(),
            'request' => (clone $baseQuery)->whereNotNull('active_request_id')->count(),
            'pending' => (clone $baseQuery)->whereHas('status', function ($q) {
                $q->where('code', 'PENDING_SO');
            })->whereNull('active_request_id')->count(),
            'confirmed' => (clone $baseQuery)->whereHas('status', function ($q) {
                $q->where('code', 'CONFIRM_SO');
            })->whereNull('active_request_id')->count(),
            'proses' => (clone $baseQuery)->whereHas('status', function ($q) {
                $q->where('code', 'PROCESS_SO');
            })->whereNull('active_request_id')->count(),
            'send' => (clone $baseQuery)->whereHas('status', function ($q) {
                $q->where('code', 'SENT_SO');
            })->whereNull('active_request_id')->count(),
            'cancel' => (clone $baseQuery)->whereHas('status', function ($q) {
                $q->whereIn('code', ['CANCELED_SO', 'CANCEL_SO']);
            })->count(),
            'finish' => (clone $baseQuery)->whereHas('status', function ($q) {
                $q->where('code', 'DONE_SO');
            })->count()
        ];

        $page = 'Sales Order';
        return view('pages.admin.finance.sales_order.index', compact('page', 'counts'));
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
            // Jika status Proses BPOM dan name kosong, ambil dari product_name di formula
            $productName = $prod->name;
            if (($prod->status == 'Proses BPOM' || empty($productName)) && $prod->formulation) {
                $productName = $prod->formulation->product_name ?? $productName;
            }
            
            return [
                'id' => $prod->id,
                'text' => ($prod->brand->brand_name ?? 'No Brand') . ' ' . $productName . ' ' . ($prod->no_bpom ?? '-'),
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

    public function searchFormulas(Request $request)
    {
        $search = $request->get('q', '');
        $page = $request->get('page', 1);
        $perPage = 10;

        $query = Formula::with(['customer'])
            ->where(function($q) use ($search) {
                $q->where('formula_no', 'like', "%{$search}%")
                  ->orWhere('product_name', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc');

        $total = $query->count();
        $formulas = $query->skip(($page - 1) * $perPage)
                          ->take($perPage)
                          ->get();

        $results = $formulas->map(function($formula) {
            return [
                'id' => $formula->id,
                'text' => $formula->formula_no . ' - ' . $formula->product_name
            ];
        });

        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => ($page * $perPage) < $total
            ]
        ]);
    }

    public function generateNumber(Request $request)
    {
        $soDate = $request->get('so_date');
        $soCategory = $request->get('so_category');
        
        if (!$soDate || !$soCategory) {
            return response()->json(['error' => 'Missing parameters'], 400);
        }

        $date = Carbon::parse($soDate);
        $year = $date->year;
        $month = $date->month;

        $lastSo = SalesOrder::whereYear('so_date', $year)
            ->whereMonth('so_date', $month)
            ->where('so_category', $soCategory)
            ->orderBy('order_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastSo && $lastSo->order_number) {
            $nextSequence = str_pad((int)$lastSo->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        return response()->json(['so_number' => $nextSequence]);
    }

    public function create()
    {
        $page = 'Sales Order';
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
        $products = Product::with(['brand', 'variants.uom', 'formulation'])->get()->map(function($prod) {
            // Jika status Proses BPOM dan name kosong, ambil dari product_name di formula
            if (($prod->status == 'Proses BPOM' || empty($prod->name)) && $prod->formulation) {
                $prod->display_name = $prod->formulation->product_name ?? $prod->name;
            } else {
                $prod->display_name = $prod->name;
            }
            return $prod;
        });
        $uoms = Uom::all();
        $formulas = Formula::all();

        $categories = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'SLS_CATEGORY');
        })->where('code', '!=', 'SERVICE')->get();

        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();
        
        // Get default currency (IDR)
        $defaultCurrency = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->where('code', 'IDR')->first();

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

        $lastSo = SalesOrder::whereYear('so_date', $year)
            ->whereMonth('so_date', date('m'))
            ->orderBy('order_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastSo && $lastSo->order_number) {
            $nextSequence = str_pad((int)$lastSo->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        $generatedSoNumber = sprintf('%s/SO-XXX/%s-XXX/%s/%s', $nextSequence, $companyCode, $monthRoman, $year);

        return view('pages.admin.finance.sales_order.create', compact(
            'customers', 'products', 'categories', 'page', 'brands', 'suppliers',
            'companyCode', 'nextSequence', 'generatedSoNumber', 'uoms', 'formulas', 'currencies', 'defaultCurrency'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'so_number' => 'nullable|string|unique:t_sales_orders',
            'so_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'so_category' => 'required|exists:m_attribute,id',
            'currency_id' => 'required|exists:m_attribute,id',
            'items' => 'required|array|min:1',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price_per_qty' => 'required',
        ]);

        DB::beginTransaction();
        try {
            $parseCurrency = function ($val) {
                if (is_numeric($val)) return $val;
                return floatval(str_replace(['.', ','], ['', '.'], $val));
            };

            $user = Auth::user();
            $soSource = $user->employee ? $user->employee->company_id : null;
            $companyCode = $user->company_code;

            $category = Attribute::find($request->so_category);
            $brand = Brand::find($request->brand_id);
            $catCode = $category && $category->code ? $category->code : 'XXX';
            $brandCode = $brand && $brand->brand_code ? $brand->brand_code : 'XXX';

            $date = Carbon::parse($request->so_date);
            $monthRoman = $this->getRomanMonth($date->month);
            $year = $date->year;

            $lastSoByCategory = SalesOrder::whereYear('so_date', $year)
                ->whereMonth('so_date', $date->month)
                ->where('so_category', $request->so_category)
                ->orderBy('order_number', 'desc')
                ->lockForUpdate()
                ->first();

            $orderNumber = '001';
            if ($lastSoByCategory && $lastSoByCategory->order_number) {
                $lastOrderNum = (int)$lastSoByCategory->order_number;
                $orderNumber = str_pad($lastOrderNum + 1, 3, '0', STR_PAD_LEFT);
            }

            $soNumber = sprintf('%s/SO-%s/%s-%s/%s/%s', $orderNumber, $catCode, $companyCode, $brandCode, $monthRoman, $year);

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

            $soTypeGroup = AttributeGroup::where('code', 'TYP_ORDER')->first();
            $soType = Attribute::where('group_id', $soTypeGroup->id)->first();

            $so = SalesOrder::create([
                'so_number' => $soNumber,
                'order_number' => $orderNumber,
                'so_date' => $request->so_date,
                'so_type_id' => $soType->id,
                'customer_id' => $request->customer_id,
                'so_source' => $soSource,
                'brand_id' => $request->brand_id,
                'supplier_id' => $request->supplier_id,
                'so_category' => $request->so_category,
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
                        } else {
                            $description = $productOrDesc;
                        }
                    } else {
                        $description = $productOrDesc;
                    }
                }

                if (in_array($catCode, ['FG', 'BULK'])) {
                    $description = null;
                }

                SalesOrderItem::create([
                    'sales_order_id' => $so->id,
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
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sales Order created successfully.',
                    'redirect' => route('sales-orders.index')
                ]);
            }
            
            return redirect()->route('sales-orders.index')->with('success', 'Sales Order berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ], 422);
            }
            
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        $salesOrder = SalesOrder::with([
            'items.product.brand', 
            'items.uom', 
            'customer', 
            'supplier', 
            'brand', 
            'status', 
            'currency',
            'creator',
            'requests.requester'
        ])->findOrFail($id);
        
        $salesOrder->load(['category' => function($query) {
            $query->select('id', 'name', 'code');
        }]);
        
        $page = 'Sales Order';
        return view('pages.admin.finance.sales_order.show', compact('salesOrder', 'page'));
    }

    public function edit($id)
    {
        $salesOrder = SalesOrder::with(['items'])->findOrFail($id);
        $page = 'Edit Sales Order';
        
        $customers = Customer::all();
        $products = Product::with(['brand', 'variants.uom', 'formulation'])->get()->map(function($prod) {
            // Jika status Proses BPOM dan name kosong, ambil dari product_name di formula
            if (($prod->status == 'Proses BPOM' || empty($prod->name)) && $prod->formulation) {
                $prod->display_name = $prod->formulation->product_name ?? $prod->name;
            } else {
                $prod->display_name = $prod->name;
            }
            return $prod;
        });
        $uoms = Uom::all();
        $formulas = Formula::all();
        $categories = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'SLS_CATEGORY');
        })->get();
        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();
        $brands = Brand::all();
        $suppliers = Supplier::all();

        return view('pages.admin.finance.sales_order.edit', compact(
            'salesOrder', 'page', 'customers', 'products', 'uoms', 'formulas',
            'categories', 'currencies', 'brands', 'suppliers'
        ));
    }

    public function update(Request $request, $id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        $request->validate([
            'so_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'items' => 'required|array|min:1',
        ]);

        DB::beginTransaction();
        try {
            $parseCurrency = function ($val) {
                if (is_numeric($val)) return $val;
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

            $salesOrder->update([
                'so_date' => $request->so_date,
                'customer_id' => $request->customer_id,
                'brand_id' => $request->brand_id,
                'supplier_id' => $request->supplier_id,
                'so_category' => $request->so_category,
                'currency_id' => $request->currency_id,
                'subtotal' => $subtotal,
                'tax_status' => $request->tax_status == 'yes',
                'tax' => $taxAmount,
                'grand_total' => $grandTotal,
            ]);

            $salesOrder->items()->delete();

            $category = Attribute::find($request->so_category);
            $catCode = $category && $category->code ? $category->code : 'XXX';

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
                        } else {
                            $description = $productOrDesc;
                        }
                    } else {
                        $description = $productOrDesc;
                    }
                }

                if (in_array($catCode, ['FG', 'BULK'])) {
                    $description = null;
                }

                SalesOrderItem::create([
                    'sales_order_id' => $salesOrder->id,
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
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sales Order updated successfully.',
                    'redirect' => route('sales-orders.index')
                ]);
            }
            
            return redirect()->route('sales-orders.index')->with('success', 'Sales Order berhasil diupdate.');
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ], 422);
            }
            
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        try {
            $salesOrder = SalesOrder::findOrFail($id);
            $salesOrder->items()->delete();
            $salesOrder->delete();

            return response()->json(['success' => true, 'message' => 'Sales Order berhasil dihapus.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function confirm($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);
        
        $statusConfirm = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CONFIRM_SO')->first();

        if ($statusConfirm) {
            $salesOrder->update(['status_order_id' => $statusConfirm->id]);
            return redirect()->back()->with('success', 'Sales Order confirmed successfully.');
        }

        return redirect()->back()->with('error', 'Status CONFIRM_SO not found.');
    }

    public function setPending($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);
        
        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PENDING_SO')->first();

        if ($statusPending) {
            $salesOrder->update(['status_order_id' => $statusPending->id]);
            return redirect()->back()->with('success', 'Sales Order set to pending.');
        }

        return redirect()->back()->with('error', 'Status PENDING_SO not found.');
    }

    public function processOrder($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);
        
        $statusProcess = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PROCESS_SO')->first();

        if ($statusProcess) {
            $salesOrder->update(['status_order_id' => $statusProcess->id]);
            return redirect()->back()->with('success', 'Sales Order is now in process.');
        }

        return redirect()->back()->with('error', 'Status PROCESS_SO not found.');
    }

    public function completeOrder($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);
        
        $statusDone = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'DONE_SO')->first();

        if ($statusDone) {
            $salesOrder->update(['status_order_id' => $statusDone->id]);
            return redirect()->back()->with('success', 'Sales Order completed.');
        }

        return redirect()->back()->with('error', 'Status DONE_SO not found.');
    }

    public function send($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);
        
        $statusSent = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'SENT_SO')->first();

        if ($statusSent) {
            $salesOrder->update(['status_order_id' => $statusSent->id]);
            return redirect()->back()->with('success', 'Sales Order sent.');
        }

        return redirect()->back()->with('error', 'Status SENT_SO not found.');
    }

    public function reject($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);
        
        $statusCanceled = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CANCELED_SO')->first();

        if ($statusCanceled) {
            $salesOrder->update(['status_order_id' => $statusCanceled->id]);
            return redirect()->back()->with('success', 'Sales Order rejected/canceled.');
        }

        return redirect()->back()->with('error', 'Status CANCELED_SO not found.');
    }
}
