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
use App\Models\SalesOrderItem;
use App\Models\Formula;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderController extends Controller
{
    private function getRomanMonth($month)
    {
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $romans[$month - 1] ?? 'I';
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        if ($request->ajax()) {
            $data = PurchaseOrder::with(['customer', 'statusOrder'])
                ->orderBy('id', 'desc');

            if ($filter = $request->get('filter')) {
                switch ($filter) {
                    case 'draft':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'DRAFT_SO');
                        });
                        break;
                    case 'confirmed':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'CONFIRM_SO');
                        });
                        break;
                    case 'done':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->where('code', 'DONE_SO');
                        });
                        break;
                    case 'cancel':
                        $data->whereHas('statusOrder', function ($q) {
                            $q->whereIn('code', ['CANCELED_SO', 'CANCEL_SO']);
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
                    
                    $viewPermission = 'view purchase orders';
                    $editPermission = 'edit purchase orders';
                    $deletePermission = 'delete purchase orders';

                    $isDraft = $row->statusOrder && $row->statusOrder->code == 'DRAFT_SO';
                    $isConfirmed = $row->statusOrder && $row->statusOrder->code == 'CONFIRM_SO';

                    if ($user->can($viewPermission)) {
                        $actions .= '<li><a href="' . route('purchase-orders.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    }

                    if ($isDraft && $user->can($editPermission)) {
                        $actions .= '<li><a href="' . route('purchase-orders.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }

                    if ($isDraft && $user->can($deletePermission)) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" onclick="deleteData(' . $row->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    $actions .= '</ul></div>';

                    return $actions;
                })
                ->addColumn('po_number_link', function ($row) {
                    $user = Auth::user();
                    if ($user->can('view purchase orders')) {
                        return '<a href="' . route('purchase-orders.show', $row->id) . '">' . $row->po_number . '</a>';
                    }
                    return $row->po_number;
                })
                ->addColumn('date', function ($row) {
                    return $row->po_date ? Carbon::parse($row->po_date)->format('d-m-Y') : '';
                })
                ->addColumn('customer_name', function ($row) {
                    return $row->customer ? $row->customer->full_name : '-';
                })
                ->addColumn('status_label', function ($row) {
                    $label = $row->statusOrder ? $row->statusOrder->name : '-';
                    return $label;
                })
                ->addColumn('grand_total', function ($row) {
                    return 'Rp ' . number_format($row->grand_total, 2, ',', '.');
                })
                ->rawColumns(['action', 'status_label', 'po_number_link'])
                ->make(true);
        }

        $baseQuery = PurchaseOrder::query();

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
                $q->where('code', 'DRAFT_SO');
            })->count(),
            'confirmed' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
                $q->where('code', 'CONFIRM_SO');
            })->count(),
            'done' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
                $q->where('code', 'DONE_SO');
            })->count(),
            'cancel' => (clone $baseQuery)->whereHas('statusOrder', function ($q) {
                $q->whereIn('code', ['CANCELED_SO', 'CANCEL_SO']);
            })->count(),
        ];

        $page = 'Purchase Order';
        return view('pages.admin.finance.purchase_order.index', compact('page', 'counts'));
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

    public function create()
    {
        $page = 'Purchase Order';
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

        $categories = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'SLS_CATEGORY');
        })->get();

        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->get();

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

        $lastSo = PurchaseOrder::whereYear('po_date', $year)
            ->whereMonth('po_date', date('m'))
            ->orderBy('order_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastSo && $lastSo->order_number) {
            $nextSequence = str_pad((int)$lastSo->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        // Get SERVICE category as default
        $serviceCategory = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'SLS_CATEGORY');
        })->where('code', 'SERVICE')->first();

        $generatedPoNumber = sprintf('%s/PO-XXX/%s-XXX/%s/%s', $nextSequence, $companyCode, $monthRoman, $year);

        return view('pages.admin.finance.purchase_order.create', compact(
            'customers', 'products', 'categories', 'page', 'brands', 'suppliers',
            'companyCode', 'nextSequence', 'generatedPoNumber', 'uoms', 'formulas', 'currencies', 'serviceCategory'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'po_number' => 'nullable|string|unique:t_sales_orders',
            'po_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'po_category' => 'required|exists:m_attribute,id',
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

            $category = Attribute::find($request->po_category);
            $brand = Brand::find($request->brand_id);
            $catCode = $category && $category->code ? $category->code : 'XXX';
            $brandCode = $brand && $brand->brand_code ? $brand->brand_code : 'XXX';

            $date = Carbon::parse($request->po_date);
            $monthRoman = $this->getRomanMonth($date->month);
            $year = $date->year;

            $lastSoByCategory = PurchaseOrder::whereYear('po_date', $year)
                ->whereMonth('po_date', $date->month)
                ->where('po_category', $request->po_category)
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
            })->where('code', 'DRAFT_PO')->first();

            $soTypeGroup = AttributeGroup::where('code', 'TYP_ORDER')->first();
            $soType = Attribute::where('group_id', $soTypeGroup->id)->first();

            $so = PurchaseOrder::create([
                'po_number' => $soNumber,
                'order_number' => $orderNumber,
                'po_date' => $request->po_date,
                'po_type_id' => $soType->id,
                'customer_id' => $request->customer_id,
                'po_source' => $soSource,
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
                    'redirect' => route('purchase-orders.index')
                ]);
            }
            
            return redirect()->route('purchase-orders.index')->with('success', 'Sales Order berhasil dibuat.');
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
        $salesOrder = PurchaseOrder::with([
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
        $salesOrder = PurchaseOrder::with(['items'])->findOrFail($id);
        $page = 'Edit Sales Order';
        
        $customers = Customer::all();
        $products = Product::with(['brand', 'variants.uom', 'formulation'])->get();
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
        $salesOrder = PurchaseOrder::findOrFail($id);

        $request->validate([
            'po_date' => 'required|date',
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

            $salesOrder->items()->delete();

            $category = Attribute::find($request->po_category);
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
                    'redirect' => route('purchase-orders.index')
                ]);
            }
            
            return redirect()->route('purchase-orders.index')->with('success', 'Sales Order berhasil diupdate.');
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
            $salesOrder = PurchaseOrder::findOrFail($id);
            $salesOrder->items()->delete();
            $salesOrder->delete();

            return response()->json(['success' => true, 'message' => 'Sales Order berhasil dihapus.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function confirm($id)
    {
        $salesOrder = PurchaseOrder::findOrFail($id);
        
        $statusConfirm = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CONFIRM_PO')->first();

        if ($statusConfirm) {
            $salesOrder->update(['status_order_id' => $statusConfirm->id]);
            return redirect()->back()->with('success', 'Sales Order confirmed successfully.');
        }

        return redirect()->back()->with('error', 'Status CONFIRM_SO not found.');
    }

    public function setPending($id)
    {
        $salesOrder = PurchaseOrder::findOrFail($id);
        
        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PENDING_PO')->first();

        if ($statusPending) {
            $salesOrder->update(['status_order_id' => $statusPending->id]);
            return redirect()->back()->with('success', 'Sales Order set to pending.');
        }

        return redirect()->back()->with('error', 'Status PENDING_SO not found.');
    }

    public function processOrder($id)
    {
        $salesOrder = PurchaseOrder::findOrFail($id);
        
        $statusProcess = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PROCESS_PO')->first();

        if ($statusProcess) {
            $salesOrder->update(['status_order_id' => $statusProcess->id]);
            return redirect()->back()->with('success', 'Sales Order is now in process.');
        }

        return redirect()->back()->with('error', 'Status PROCESS_SO not found.');
    }

    public function completeOrder($id)
    {
        $salesOrder = PurchaseOrder::findOrFail($id);
        
        $statusDone = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'DONE_PO')->first();

        if ($statusDone) {
            $salesOrder->update(['status_order_id' => $statusDone->id]);
            return redirect()->back()->with('success', 'Sales Order completed.');
        }

        return redirect()->back()->with('error', 'Status DONE_SO not found.');
    }

    public function send($id)
    {
        $salesOrder = PurchaseOrder::findOrFail($id);
        
        $statusSent = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'SENT_PO')->first();

        if ($statusSent) {
            $salesOrder->update(['status_order_id' => $statusSent->id]);
            return redirect()->back()->with('success', 'Sales Order sent.');
        }

        return redirect()->back()->with('error', 'Status SENT_SO not found.');
    }

    public function reject($id)
    {
        $salesOrder = PurchaseOrder::findOrFail($id);
        
        $statusCanceled = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CANCELED_PO')->first();

        if ($statusCanceled) {
            $salesOrder->update(['status_order_id' => $statusCanceled->id]);
            return redirect()->back()->with('success', 'Sales Order rejected/canceled.');
        }

        return redirect()->back()->with('error', 'Status CANCELED_SO not found.');
    }
}
