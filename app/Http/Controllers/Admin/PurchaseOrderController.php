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
use App\Models\PurchaseOrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = PurchaseOrder::with(['customer', 'category', 'statusAttribute']);
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                $btn = '<a href="' . route('purchase-orders.show', $row->id) . '" class="edit btn btn-info btn-sm">View</a>';
                $btn .= ' <a href="' . route('purchase-orders.edit', $row->id) . '" class="edit btn btn-primary btn-sm">Edit</a>';
                $btn .= ' <button type="button" class="delete btn btn-danger btn-sm" onclick="deleteData(' . $row->id . ')">Delete</button>';
                return $btn;
            })
                ->addColumn('date', function ($row) {
                return $row->po_date ? $row->po_date->format('d-m-Y') : '';
            })
                ->addColumn('customer_name', function ($row) {
                return $row->customer ? $row->customer->nama_customer : '-';
            })
                ->addColumn('status_label', function ($row) {
                return $row->statusAttribute ? $row->statusAttribute->name : '-';
            })
                ->rawColumns(['action'])
                ->make(true);
        }
        $page = 'Purchase Order';
        return view('pages.admin.purchase_order.index', compact('page'));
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

        // Sequence
        $lastPo = PurchaseOrder::whereYear('po_date', $year)
            ->whereMonth('po_date', $date->month)
            ->orderBy('po_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastPo) {
            $lastSequence = (int)explode('/', $lastPo->po_number)[0];
            $nextSequence = str_pad($lastSequence + 1, 3, '0', STR_PAD_LEFT);
        }

        // Category Code
        $categoryCode = 'XXX';
        if ($categoryId) {
            $category = Attribute::find($categoryId);
            if ($category && $category->code) {
                $categoryCode = $category->code;
            }
        }

        // Brand Code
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

    public function create()
    {
        $page = 'Purchase Order';
        $user = Auth::user();
        $companyId = $user->employee->company_id ?? null;
        $companyCode = $user->company_code;

        $customers = Customer::when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })->get();
        $products = Product::all();

        $categoryGroup = AttributeGroup::where('code', 'SLS_CATEGORY')->first();
        $categories = $categoryGroup ? $categoryGroup->attributes : [];

        $statusGroup = AttributeGroup::where('code', 'STS_ORDER')->first();
        $statuses = $statusGroup ? $statusGroup->attributes : [];
        $defaultStatus = $statuses->where('name', 'Draft')->first();

        $brands = Brand::with('customer')
            ->when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })
            ->get();

        $suppliers = Supplier::all();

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

        return view('pages.admin.purchase_order.create', compact('customers', 'products', 'categories', 'statuses', 'page', 'brands', 'defaultStatus', 'suppliers', 'companyCode', 'nextSequence', 'generatedPoNumber'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'po_number' => 'nullable|string|unique:t_purchase_orders',
            'po_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'required|exists:m_brand,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'po_category' => 'required|exists:m_attribute,id',
            'status' => 'required|exists:m_attribute,id', // Hidden input, default Draft
            'items' => 'required|array|min:1',
            'items.*.qty' => 'required|integer|min:1',
            // 'items.*.price_per_qty' => 'required|numeric|min:0', // This validation will fail if "1.000,00" is sent.
            // We should sanitize input before validation or handle validation manually/looser.
            // Or easier: use prepareForValidation logic if possible, or just parse in code and relax validation.
            // Let's use 'string' for validation or better, manual parsing.
            'items.*.price_per_qty' => 'required',
        ]);

        DB::beginTransaction();
        try {
            // Helper to parse currency
            $parseCurrency = function ($val) {
                if (is_numeric($val))
                    return $val;
                return floatval(str_replace(['.', ','], ['', '.'], $val));
            };

            $user = Auth::user();
            $poSource = $user->employee ? $user->employee->company_id : null;
            $companyCode = $user->company_code;

            // Always Generate/Regenerate PO Number on Backend to ensure correctness and avoid race conditions
            $category = Attribute::find($request->po_category);
            $brand = Brand::find($request->brand_id);
            $catCode = $category && $category->code ? $category->code : 'XXX';
            $brandCode = $brand && $brand->brand_code ? $brand->brand_code : 'XXX';

            $date = Carbon::parse($request->po_date);
            $monthRoman = $this->getRomanMonth($date->month);
            $year = $date->year;

            // Lock the table or use a reliable way to get the latest sequence
            $lastPo = PurchaseOrder::whereYear('po_date', $year)
                ->whereMonth('po_date', $date->month)
                ->orderBy('po_number', 'desc')
                ->lockForUpdate()
                ->first();

            $nextSequence = '001';
            if ($lastPo) {
                $lastSequence = (int)explode('/', $lastPo->po_number)[0];
                $nextSequence = str_pad($lastSequence + 1, 3, '0', STR_PAD_LEFT);
            }

            // Format: {no_urut}/PO-{category_code}/{company_code}-{brand_code}/{bulan_romawi}/{tahun}
            $poNumber = sprintf('%s/PO-%s/%s-%s/%s/%s', $nextSequence, $catCode, $companyCode, $brandCode, $monthRoman, $year);

            // Calculate Totals and Tax
            $subtotal = 0;
            foreach ($request->items as $item) {
                $price = $parseCurrency($item['price_per_qty']);
                $subtotal += $item['qty'] * $price;
            }

            $taxAmount = 0;
            if ($request->tax_status == 'yes') {
                $taxGroup = AttributeGroup::where('code', 'TAX')->first();
                if ($taxGroup) {
                    $taxAttr = $taxGroup->attributes()->first();
                    if ($taxAttr) {
                        $taxRate = floatval($taxAttr->name);
                        $taxAmount = $subtotal * ($taxRate / 100);
                    }
                }
            }

            $grandTotal = $subtotal + $taxAmount;

            $po = PurchaseOrder::create([
                'po_number' => $poNumber,
                'po_date' => $request->po_date,
                'customer_id' => $request->customer_id,
                'po_source' => $poSource,
                'brand_id' => $request->brand_id,
                'supplier_id' => $request->supplier_id,
                'po_category' => $request->po_category,
                'status' => $request->status,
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
                    $product = null;
                    if (is_numeric($productOrDesc)) {
                        $product = Product::find($productOrDesc);
                    }

                    if ($product) {
                        $productId = $product->id;
                        $description = $product->name;
                    }
                    else {
                        $description = $productOrDesc;
                    }
                }

                PurchaseOrderItem::create([
                    'purchase_orders_id' => $po->id,
                    'product_id' => $productId,
                    'description' => $description,
                    'qty' => $item['qty'],
                    'price_per_qty' => $item['price_per_qty'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('purchase-orders.index')->with('success', 'Purchase Order created successfully.');
        }
        catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error creating Purchase Order: ' . $e->getMessage())->withInput();
        }
    }

    private function getRomanMonth($month)
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        return $map[$month] ?? 'I';
    }

    public function show($id)
    {
        $page = 'Purchase Order';
        $purchaseOrder = PurchaseOrder::with(['items.product', 'customer', 'category', 'statusAttribute', 'brand', 'supplier', 'source', 'creator'])->findOrFail($id);
        return view('pages.admin.purchase_order.show', compact('purchaseOrder', 'page'));
    }

    public function edit($id)
    {
        $page = 'Purchase Order';
        $purchaseOrder = PurchaseOrder::with('items')->findOrFail($id);
        $user = Auth::user();
        $companyId = $user->employee->company_id ?? null;

        $customers = Customer::when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })->get();
        $products = Product::all();

        $brands = Brand::with('customer')
            ->when($companyId, function ($query) use ($companyId) {
            return $query->whereHas('customer.salesPic.employee', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                }
                );
            })
            ->get();
        $suppliers = Supplier::all();

        $companyCode = $user->employee && $user->employee->company ? $user->employee->company->code : 'UNK';

        // We need the sequence for the MONTH of the PO, not necessarily today.
        $date = Carbon::parse($purchaseOrder->po_date);
        $count = PurchaseOrder::whereYear('po_date', $date->year)
            ->whereMonth('po_date', $date->month)
            ->count();
        $initialSequence = str_pad($count, 3, '0', STR_PAD_LEFT);
        // Note: For existing PO, we use its own sequence if possible, 
        // but here we just need a baseline for the month if they change something.
        // Actually, the PO already has a number. We should extract the sequence from it.
        $parts = explode('/', $purchaseOrder->po_number);
        $currentSequence = $parts[0] ?? '001';

        $categoryGroup = AttributeGroup::where('code', 'SLS_CATEGORY')->first();
        $categories = $categoryGroup ? $categoryGroup->attributes : [];

        $statusGroup = AttributeGroup::where('code', 'STS_ORDER')->first();
        $statuses = $statusGroup ? $statusGroup->attributes : [];

        return view('pages.admin.purchase_order.edit', compact('purchaseOrder', 'customers', 'products', 'categories', 'statuses', 'page', 'brands', 'suppliers', 'companyCode', 'currentSequence'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'po_number' => 'required|string|unique:t_purchase_orders,po_number,' . $id,
            'po_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'required|exists:m_brand,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'po_category' => 'required|exists:m_attribute,id',
            'status' => 'required|exists:m_attribute,id',
            'items' => 'required|array|min:1',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price_per_qty' => 'required', // Relaxed for currency format
        ]);

        DB::beginTransaction();
        try {
            $po = PurchaseOrder::findOrFail($id);

            // Helper to parse currency
            $parseCurrency = function ($val) {
                if (is_numeric($val))
                    return $val;
                return floatval(str_replace(['.', ','], ['', '.'], $val));
            };

            // Calculate Tax
            $subtotal = 0;
            foreach ($request->items as $item) {
                $price = $parseCurrency($item['price_per_qty']);
                $subtotal += $item['qty'] * $price;
            }

            $taxAmount = 0;
            if ($request->tax_status == 'yes') {
                // Fetch TAX attribute logic again (should separate this into helper)
                $taxGroup = AttributeGroup::where('code', 'TAX')->first();
                if ($taxGroup) {
                    $taxAttr = $taxGroup->attributes()->first();
                    if ($taxAttr) {
                        $taxRate = floatval($taxAttr->name);
                        $taxAmount = $subtotal * ($taxRate / 100);
                    }
                }
            }

            $grandTotal = $subtotal + $taxAmount;

            $user = Auth::user();
            $companyCode = $user->employee && $user->employee->company ? $user->employee->company->code : 'UNK';

            // Always Regenerate PO Number on Backend to ensure correctness
            $category = Attribute::find($request->po_category);
            $brand = Brand::find($request->brand_id);
            $catCode = $category && $category->code ? $category->code : 'XXX';
            $brandCode = $brand && $brand->brand_code ? $brand->brand_code : 'XXX';

            $poDate = Carbon::parse($request->po_date);
            $monthRoman = $this->getRomanMonth($poDate->month);
            $year = $poDate->year;

            // Extract original sequence from the existing PO number to keep it consistent
            $parts = explode('/', $po->po_number);
            $sequence = $parts[0] ?? '001';

            // Format: [Sequence]/PO-[CategoryCode]/[CompanyCode]-[BrandCode]/[MonthRoman]/[Year]
            $poNumber = sprintf('%s/PO-%s/%s-%s/%s/%s', $sequence, $catCode, $companyCode, $brandCode, $monthRoman, $year);

            $po->update([
                'po_number' => $poNumber,
                'po_date' => $request->po_date,
                'customer_id' => $request->customer_id,
                'brand_id' => $request->brand_id,
                'supplier_id' => $request->supplier_id,
                'po_category' => $request->po_category,
                'status' => $request->status,
                'subtotal' => $subtotal,
                'tax_status' => $request->tax_status == 'yes',
                'tax' => $taxAmount,
                'grand_total' => $grandTotal,
            ]);

            // Sync items (Delete all and re-create is easiest for now, or sophisticated sync)
            $po->items()->delete();
            foreach ($request->items as $item) {
                $productOrDesc = $item['product_or_description'] ?? null;
                $productId = null;
                $description = null;

                if ($productOrDesc) {
                    $product = null;
                    if (is_numeric($productOrDesc)) {
                        $product = Product::find($productOrDesc);
                    }

                    if ($product) {
                        $productId = $product->id;
                        $description = $product->name;
                    }
                    else {
                        $description = $productOrDesc;
                    }
                }

                PurchaseOrderItem::create([
                    'purchase_orders_id' => $po->id,
                    'product_id' => $productId,
                    'description' => $description,
                    'qty' => $item['qty'],
                    'price_per_qty' => $item['price_per_qty'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('purchase-orders.index')->with('success', 'Purchase Order updated successfully.');
        }
        catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error updating Purchase Order: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $po = PurchaseOrder::findOrFail($id);
        $po->items()->delete();
        $po->delete();
        return response()->json(['success' => 'Purchase Order deleted successfully.']);
    }
}
