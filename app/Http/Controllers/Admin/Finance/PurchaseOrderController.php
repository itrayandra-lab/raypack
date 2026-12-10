<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Division;
use App\Models\Formula;
use App\Models\FormulaVerificationLog;
use App\Models\IngredientsTechnical;
use App\Models\MasterData\Attribute;
use App\Models\Notification;
use App\Models\PackagingType;
use App\Models\PoChangeRequest;
use App\Models\PoChangeRequestDetail;
use App\Models\PoSignoff;
use App\Models\PpicMaterialCheck;
use App\Models\Price;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockReserve;
use App\Models\Supplier;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderController extends Controller
{
    protected $type;
    protected $routePrefix;
    protected $viewPath;

    public function __construct()
    {
        $routeName = (string) Route::currentRouteName();
        if (str_contains($routeName, 'purchase-orders-in')) {
            $this->type = 'in';
            $this->routePrefix = 'purchase-orders-in';
            $this->viewPath = 'pages.admin.finance.purchase_orders.in'; // Folder khusus PO IN
        } else {
            $this->type = 'out';
            $this->routePrefix = 'purchase-orders-out';
            $this->viewPath = 'pages.admin.finance.purchase_orders.out'; // Folder khusus PO OUT
        }
    }

    private function getRomanMonth($month)
    {
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return $romans[$month - 1] ?? 'I';
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        
        if ($request->ajax()) {
            DB::statement('SET SESSION group_concat_max_len = 1000000');

            // Raw query: 1 query untuk PO + customer + supplier + status + agregat invoice & surat jalan
            $data = DB::table('t_purchase_orders')
                ->selectRaw("t_purchase_orders.id, t_purchase_orders.po_number, t_purchase_orders.po_date, t_purchase_orders.customer_id, t_purchase_orders.supplier_id, t_purchase_orders.brand_id, t_purchase_orders.po_source, t_purchase_orders.status_order_id, t_purchase_orders.po_category, t_purchase_orders.active_request_id, t_purchase_orders.grand_total, t_purchase_orders.created_at, m_customer.nama_customer, m_customer.greeting, CONCAT_WS(' ', NULLIF(m_supplier.prefix, ''), m_supplier.supplier_name) as supplier_name, status_attr.code as status_code, status_attr.name as status_name, cat_attr.code as category_code, cat_attr.name as category_name, EXISTS(SELECT 1 FROM t_po_change_requests cr WHERE cr.purchase_order_id = t_purchase_orders.id AND cr.status = 'pending') as has_pending_cr, (SELECT GROUP_CONCAT(CONCAT_WS('|||', inv.id, inv.invoice_no, inv.type, inv.grand_total, inv.total_paid, inv.unpaid_balance) ORDER BY inv.created_at DESC, inv.id DESC SEPARATOR ';;;') FROM t_invoices inv WHERE inv.po_id = t_purchase_orders.id) as invoices_agg, (SELECT GROUP_CONCAT(CONCAT_WS('|||', sj.id, sj.sj_no, sj.status) ORDER BY sj.id DESC SEPARATOR ';;;') FROM t_delivery_note sj WHERE sj.po_id = t_purchase_orders.id) as sj_agg")
                ->leftJoin('m_attribute as status_attr', 'status_attr.id', '=', 't_purchase_orders.status_order_id')
                ->leftJoin('m_attribute as cat_attr', 'cat_attr.id', '=', 't_purchase_orders.po_category')
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_purchase_orders.customer_id')
                ->leftJoin('m_supplier', 'm_supplier.id', '=', 't_purchase_orders.supplier_id')
                ->where('t_purchase_orders.type', $this->type)
                ->orderBy('t_purchase_orders.id', 'desc');

            $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();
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

            // PRD division only sees FG category POs
            if ($user->division_code === 'PRD') {
                $fgCategoryId = Attribute::where('code', 'FG')->value('id');
                $data->where('t_purchase_orders.po_category', $fgCategoryId);
            }

            // Advanced search filters
            if ($request->filled('po_number_filter')) {
                $data->where('t_purchase_orders.po_number', 'like', '%' . $request->po_number_filter . '%');
            }
            if ($request->filled('po_date_from')) {
                $data->whereDate('t_purchase_orders.po_date', '>=', $request->po_date_from);
            }
            if ($request->filled('po_date_to')) {
                $data->whereDate('t_purchase_orders.po_date', '<=', $request->po_date_to);
            }
            if ($request->filled('customer_filter') && $request->customer_filter !== 'all') {
                $data->where('t_purchase_orders.customer_id', $request->customer_filter);
            }
            if ($request->filled('po_category_filter') && $request->po_category_filter !== 'all') {
                $data->where('t_purchase_orders.po_category', $request->po_category_filter);
            }
            if ($request->filled('po_source_filter') && $request->po_source_filter !== 'all') {
                $data->where('t_purchase_orders.po_source', $request->po_source_filter);
            }
            if ($request->filled('brand_filter') && $request->brand_filter !== 'all') {
                $data->where('t_purchase_orders.brand_id', $request->brand_filter);
            }
            if ($request->filled('supplier_filter') && $request->supplier_filter !== 'all') {
                $data->where('t_purchase_orders.supplier_id', $request->supplier_filter);
            }
            if ($request->filled('created_at_from')) {
                $data->whereDate('t_purchase_orders.created_at', '>=', $request->created_at_from);
            }
            if ($request->filled('created_at_to')) {
                $data->whereDate('t_purchase_orders.created_at', '<=', $request->created_at_to);
            }

            // Filter status invoice terakhir (LUNAS / SEBAGIAN / BELUM BAYAR)
            if ($request->filled('invoice_status') && $request->invoice_status !== 'all') {
                $data->whereExists(function ($q) use ($request) {
                    $q->selectRaw('1')
                      ->from('t_invoices as inv')
                      ->whereColumn('inv.po_id', 't_purchase_orders.id')
                      ->whereRaw('inv.id = (SELECT i2.id FROM t_invoices i2 WHERE i2.po_id = t_purchase_orders.id ORDER BY CASE WHEN i2.type = \'FINAL\' THEN 0 ELSE 1 END, i2.created_at DESC, i2.id DESC LIMIT 1)')
                      ->where(function ($q2) use ($request) {
                          switch ($request->invoice_status) {
                              case 'LUNAS':
                                  $q2->where('inv.unpaid_balance', '<=', 0)->where('inv.grand_total', '>', 0);
                                  break;
                              case 'SEBAGIAN':
                                  $q2->where('inv.total_paid', '>', 0)->where('inv.unpaid_balance', '>', 0);
                                  break;
                              case 'BELUM_BAYAR':
                                  $q2->where('inv.total_paid', '<=', 0);
                                  break;
                          }
                      });
                });
            }

            if ($filter = $request->get('filter')) {
                switch ($filter) {
                    case 'draft':
                        $data->where('status_attr.code', 'DRAFT_PO')->whereNull('t_purchase_orders.active_request_id');
                        break;
                    case 'request':
                        $data->whereRaw("EXISTS(SELECT 1 FROM t_po_change_requests cr WHERE cr.purchase_order_id = t_purchase_orders.id AND cr.status = 'pending')");
                        break;
                    case 'pending':
                        $data->where('status_attr.code', 'PENDING_PO')->whereNull('t_purchase_orders.active_request_id');
                        break;
                    case 'confirmed':
                        $data->where('status_attr.code', 'CONFIRM_PO')->whereNull('t_purchase_orders.active_request_id');
                        break;
                    case 'proses':
                        $data->where('status_attr.code', 'PROCESS_PO')->whereNull('t_purchase_orders.active_request_id');
                        break;
                    // case 'kirim':
                    //     $data->where('status_attr.code', 'SENT_PO')->whereNull('t_purchase_orders.active_request_id');
                    //     break;
                    case 'cancel':
                        $data->whereIn('status_attr.code', ['CANCELED_PO', 'CANCEL_PO']);
                        break;
                    case 'selesai':
                        $data->where('status_attr.code', 'DONE_PO');
                        break;
                }
            }

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $user = Auth::user();
                    $viewPerm = "view purchase orders {$this->type}";
                    $editPerm = "edit purchase orders {$this->type}";
                    $deletePerm = "delete purchase orders {$this->type}";
                    $requestPerm = "request purchase orders {$this->type}";

                    $hasActiveRequest = !empty($row->active_request_id);
                    $hasPendingCR = !empty($row->has_pending_cr);
                    $isDraft = ($row->status_code ?? null) == 'DRAFT_PO';
                    $isPending = ($row->status_code ?? null) == 'PENDING_PO';
                    $isConfirmed = ($row->status_code ?? null) == 'CONFIRM_PO';
                    $isProcess = ($row->status_code ?? null) == 'PROCESS_PO';
                    $isDone = ($row->status_code ?? null) == 'DONE_PO';
                    $isCanceled = in_array($row->status_code ?? null, ['CANCELED_PO', 'CANCEL_PO']);
                    $canModify = ($isDraft || $isPending || $isConfirmed || $isCanceled) && !$hasPendingCR;
                    $canEdit   = $user->can($editPerm);

                    // PRD division: simplified actions
                    if ($user->division_code === 'PRD') {
                        $actions = '<div class="btn-group">
                                        <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                            <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right">';

                        if ($user->can($viewPerm)) {
                            $actions .= '<li><a href="' . route($this->routePrefix . '.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                        }

                        if ($isConfirmed) {
                            $actions .= '<li><a href="#" onclick="prosesVerifikasi(' . $row->id . ')"><i class="fa fa-check"></i> Proses Verifikasi</a></li>';
                        }

                        $actions .= '</ul></div>';
                        return $actions;
                    }

                    $actions = '<div class="btn-group">
                                    <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                        <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">';

                    if ($user->can($viewPerm)) {
                        $actions .= '<li><a href="' . route($this->routePrefix . '.show', $row->id) . '"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    }

                    if ($this->type == 'in' && $user->can($viewPerm)) {
                        $actions .= '<li><a href="' . route('purchase-orders-in.pdf', $row->id) . '" target="_blank"><i class="fa fa-file-pdf-o"></i> Export PDF</a></li>';
                        $actions .= '<li><a href="' . route('purchase-orders-in.pdf2', $row->id) . '" target="_blank"><i class="fa fa-file-pdf-o"></i> Export Supplier</a></li>';
                    }

                    if ($canEdit) {
                        $actions .= '<li><a href="' . route($this->routePrefix . '.edit', $row->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }

                    if (!$hasPendingCR) {
                        if ($canModify && !$isCanceled && $user->can($requestPerm)) {
                            $actions .= '<li><a href="#" onclick="cancelPO(' . $row->id . ')"><i class="fa fa-ban"></i> Cancel</a></li>';
                        }

                        if ($this->type == 'in' && $user->can('view purchase orders in') && $isConfirmed) {
                            $actions .= '<li><a href="#" class="btn-generate-invoice" data-id="' . $row->id . '" data-number="' . e($row->po_number ?? '-') . '"><i class="fa fa-file-presentation"></i> Generate Invoice</a></li>';
                        }

                        if ($canModify && $user->can($deletePerm)) {
                            $actions .= '<li class="divider"></li>';
                            $actions .= '<li><a href="#" onclick="deleteData(' . $row->id . ')" class="text-danger"><i class="fa fa-trash"></i> Hapus</a></li>';
                        }
                    }

                    $actions .= '</ul></div>';
                    return $actions;
                })
                ->addColumn('info_po', function ($row) {
                    $poNo = e($row->po_number ?? '-');
                    if (Auth::user()->can("view purchase orders {$this->type}")) {
                        $poNo = '<a href="' . route($this->routePrefix . '.show', $row->id) . '"><strong>' . $poNo . '</strong></a>';
                    } else {
                        $poNo = '<strong>' . $poNo . '</strong>';
                    }
                    $date = $row->po_date ? Carbon::parse($row->po_date)->format('d-m-Y') : '-';
                    $greet = trim(($row->greeting ? $row->greeting . ' ' : '') . ($row->nama_customer ?? ''));
                    $supplier = trim((string) ($row->supplier_name ?? ''));
                    $category = trim((string) ($row->category_name ?? ''));

                    $html = $poNo;
                    $html .= '<div class="text-muted small"><i class="fa fa-calendar"></i> ' . e($date) . ' / <i class="fa fa-hourglass"></i> ' . e($row->status_name ?? '-') . '</div>';
                    $html .= '<div class="text-muted small"><i class="fa fa-tags"></i> Kategori PO: ' . e($category !== '' ? $category : '-') . '</div>';
                    if (!empty($row->has_pending_cr)) {
                        $html .= '<div class="small"><span class="label label-warning"><i class="fa fa-clock-o"></i> Ada perubahan menunggu persetujuan</span></div>';
                    }
                    $html .= '<div class="text-muted small"><i class="fa fa-user"></i> ' . e($greet !== '' ? $greet : '-') . '</div>';
                    $html .= '<div class="text-muted small"><i class="fa fa-industry"></i> ' . e($supplier !== '' ? $supplier : '-') . '</div>';

                    return $html;
                })
                ->addColumn('info_invoice', function ($row) {
                    if (empty($row->invoices_agg)) {
                        return '<span class="text-muted">-</span>';
                    }
                    $canView = Auth::user()->can('view invoices');
                    $html = '';
                    foreach (explode(';;;', (string) $row->invoices_agg) as $chunk) {
                        $p = explode('|||', $chunk);
                        if (count($p) < 6) {
                            continue;
                        }
                        [$invId, $invNo, $invType, $grand, $paid, $unpaid] = $p;
                        $grand = (float) $grand;
                        $paid = (float) $paid;
                        $unpaid = (float) $unpaid;
                        if ($unpaid <= 0 && $grand > 0) {
                            $payClass = 'label-success';
                            $payText  = 'LUNAS';
                        } elseif ($paid > 0) {
                            $payClass = 'label-info';
                            $payText  = 'SEBAGIAN';
                        } else {
                            $payClass = 'label-danger';
                            $payText  = 'BELUM BAYAR';
                        }
                        $typeBadge = strtoupper(trim((string) $invType)) === 'PROFORMA'
                            ? ' <span class="label label-warning">PI</span>'
                            : ' <span class="label label-primary">INV</span>';
                        $no = $canView
                            ? '<a href="' . route('invoices.show', $invId) . '">' . e($invNo) . '</a>'
                            : e($invNo);
                        $html .= '<div class="small" style="margin-bottom:3px;">' . $no . $typeBadge . ' <span class="label ' . $payClass . '">' . $payText . '</span></div>';
                    }

                    return $html !== '' ? $html : '<span class="text-muted">-</span>';
                })
                ->addColumn('info_pengiriman', function ($row) {
                    if (empty($row->sj_agg)) {
                        return '<span class="text-muted">-</span>';
                    }
                    $canView = Auth::user()->can('view surat jalan');
                    $labels = \App\Models\DeliveryNote::statusLabels();
                    $badge = [
                        'draft' => 'label-default', 'warehouse' => 'label-warning',
                        'qc' => 'label-info', 'driver' => 'label-primary',
                        'received' => 'label-success', 'pending' => 'label-warning',
                        'cancelled' => 'label-danger',
                    ];
                    $html = '';
                    foreach (explode(';;;', (string) $row->sj_agg) as $chunk) {
                        $p = explode('|||', $chunk);
                        if (count($p) < 3) {
                            continue;
                        }
                        [$sjId, $sjNo, $sjStatus] = $p;
                        $label = $labels[$sjStatus] ?? $sjStatus;
                        $cls = $badge[$sjStatus] ?? 'label-default';
                        $no = $canView
                            ? '<a href="' . route('surat-jalan.show', $sjId) . '">' . e($sjNo) . '</a>'
                            : e($sjNo);
                        $html .= '<div class="small" style="margin-bottom:3px;">' . $no . ' - <span class="label ' . $cls . '">' . e($label) . '</span></div>';
                    }

                    return $html !== '' ? $html : '<span class="text-muted">-</span>';
                })
                ->filterColumn('info_po', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('t_purchase_orders.po_number', 'like', "%{$keyword}%")
                            ->orWhere('m_customer.nama_customer', 'like', "%{$keyword}%")
                            ->orWhere('cat_attr.name', 'like', "%{$keyword}%")
                            ->orWhere('m_supplier.supplier_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('info_invoice', function ($query, $keyword) {
                    $query->whereExists(function ($q) use ($keyword) {
                        $q->selectRaw('1')
                            ->from('t_invoices as inv')
                            ->whereColumn('inv.po_id', 't_purchase_orders.id')
                            ->where('inv.invoice_no', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('info_pengiriman', function ($query, $keyword) {
                    $query->whereExists(function ($q) use ($keyword) {
                        $q->selectRaw('1')
                            ->from('t_delivery_note as sj')
                            ->whereColumn('sj.po_id', 't_purchase_orders.id')
                            ->where('sj.sj_no', 'like', "%{$keyword}%");
                    });
                })
                ->setRowClass(function ($row) {
                    return !empty($row->has_pending_cr) ? 'warning' : '';
                })
                ->rawColumns(['action', 'info_po', 'info_invoice', 'info_pengiriman'])
                ->make(true);
        }

        $baseQuery = PurchaseOrder::where('type', $this->type);
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();
        
        if ($activeCompanyId !== 'all' && $activeCompanyId) {
            $baseQuery->where('po_source', $activeCompanyId);
        } elseif ($activeCompanyId === 'all' && !$user->hasRole(['Super Admin', 'IT Raycorp'])) {
            $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
            if (!empty($userCompanies)) $baseQuery->whereIn('po_source', $userCompanies);
        }

        // PRD division only sees FG category POs
        if ($user->division_code === 'PRD') {
            $fgCategoryId = Attribute::where('code', 'FG')->value('id');
            $baseQuery->where('po_category', $fgCategoryId);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->whereHas('statusOrder', fn($q) => $q->where('code', 'DRAFT_PO'))->whereNull('active_request_id')->count(),
            'request' => (clone $baseQuery)->whereHas('poChangeRequests', fn($q) => $q->where('status', 'pending'))->count(),
            'pending' => (clone $baseQuery)->whereHas('statusOrder', fn($q) => $q->where('code', 'PENDING_PO'))->whereNull('active_request_id')->count(),
            'confirmed' => (clone $baseQuery)->whereHas('statusOrder', fn($q) => $q->where('code', 'CONFIRM_PO'))->whereNull('active_request_id')->count(),
            'proses' => (clone $baseQuery)->whereHas('statusOrder', fn($q) => $q->where('code', 'PROCESS_PO'))->whereNull('active_request_id')->count(),
            // 'send' => (clone $baseQuery)->whereHas('statusOrder', fn($q) => $q->where('code', 'SENT_PO'))->whereNull('active_request_id')->count(),
            'cancel' => (clone $baseQuery)->whereHas('statusOrder', fn($q) => $q->whereIn('code', ['CANCELED_PO', 'CANCEL_PO']))->count(),
            'finish' => (clone $baseQuery)->whereHas('statusOrder', fn($q) => $q->where('code', 'DONE_PO'))->count()
        ];

        $bankAccounts = [];
        $taxes = [];
        $defaultTaxId = null;
        if ($this->type == 'in') {
            $bankAccounts = BankAccount::with('bank')->get();
            $taxes = Attribute::whereHas('group', fn($q) => $q->where('code', 'TAX'))->get();
            if ($taxes->isEmpty()) {
                $taxes = Attribute::where('name', 'like', '%PPN%')->get();
            }
            $defaultTaxId = $taxes->filter(fn($t) => str_contains(strtoupper($t->name), 'PPN'))->first()?->id;
        }

        $filterCustomers = Customer::orderBy('nama_customer')->get();
        $filterBrands = Brand::orderBy('brand_name')->get();
        $filterSuppliers = Supplier::orderBy('supplier_name')->get();
        $filterCompanies = Company::orderBy('nama')->get();
        $filterCategories = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'SLS_CATEGORY');
        })->where('is_active', 1)->orderBy('name')->get();

        return view($this->viewPath . '.index', [
            'page' => 'Purchase Order ' . ucfirst($this->type),
            'counts' => $counts,
            'type' => $this->type,
            'routePrefix' => $this->routePrefix,
            'bankAccounts' => $bankAccounts,
            'taxes' => $taxes,
            'defaultTaxId' => $defaultTaxId,
            'filterCustomers' => $filterCustomers,
            'filterBrands' => $filterBrands,
            'filterSuppliers' => $filterSuppliers,
            'filterCompanies' => $filterCompanies,
            'filterCategories' => $filterCategories,
        ]);
    }

    public function create(Request $request)
    {
        $page = 'Purchase Order ' . strtoupper($this->type);
        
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
        })->where('is_active', 1)->get();

        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->where('is_active', 1)->get();
        
        $defaultCurrency = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->where('code', 'IDR')->first();

        // $brandsQuery = Brand::with('customer');
        // if ($activeCompanyId === 'all') {
        //     if (!$isExcludedRole) {
        //         $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
        //         if (!empty($userCompanies)) {
        //             $brandsQuery->whereHas('customer.salesPic.employee', function ($q) use ($userCompanies) {
        //                 $q->whereIn('company_id', $userCompanies);
        //             });
        //         }
        //     }
        // } elseif ($activeCompanyId) {
        //     $brandsQuery->whereHas('customer.salesPic.employee', function ($q) use ($activeCompanyId) {
        //         $q->where('company_id', $activeCompanyId);
        //     });
        // }
        $brands = Brand::with(['customer', 'customers'])->get();
        
        $suppliers = Supplier::all();
        $productCategories = ProductCategory::all();

        $monthRoman = $this->getRomanMonth(date('n'));
        $year = date('Y');

        $lastOrder = PurchaseOrder::where('type', $this->type)
            ->whereYear('po_date', $year)
            ->whereMonth('po_date', date('m'))
            ->orderBy('order_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastOrder && $lastOrder->order_number) {
            $nextSequence = str_pad((int)$lastOrder->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        $docCode = ($this->type === 'out') ? 'PO-OUT' : 'PO-IN';
        $generatedNumber = sprintf('%s/%s/%s/%s/%s', $nextSequence, $docCode, $companyCode, $monthRoman, $year);

        $type = $this->type;
        $routePrefix = $this->routePrefix;

        return view($this->viewPath . '.create', compact(
            'customers', 'categories', 'page', 'brands', 'suppliers',
            'companyCode', 'nextSequence', 'generatedNumber', 'uoms', 'formulas', 
            'currencies', 'defaultCurrency', 'type', 'routePrefix',
            'productCategories'
        ));
    }  

    /**
     * Qty bisa dikirim dengan format Indonesia (contoh: 0,50) atau
     * format desimal biasa (contoh: 0.50).
     */
    private function normalizeQty($value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $value = trim((string) $value);

        if (str_contains($value, ',')) {
            // Format Indonesia: titik = pemisah ribuan, koma = desimal.
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }

        return (float) $value;
    }

    /**
     * Normalisasi seluruh input items[*][qty] sebelum validasi agar
     * "0,50" tetap lolos aturan numeric.
     */
    private function normalizeQtyInput(Request $request): void
    {
        $items = $request->input('items');

        if (! is_array($items)) {
            return;
        }

        foreach ($items as $index => $item) {
            if (is_array($item) && array_key_exists('qty', $item)) {
                $items[$index]['qty'] = $this->normalizeQty($item['qty']);
            }
        }

        $request->merge(['items' => $items]);
    }

    public function store(Request $request)
    {
        $this->normalizeQtyInput($request);

        $request->validate([
            'type' => 'required|in:in,out',
            'po_number' => 'required|string|unique:t_purchase_orders,po_number', 
            'po_date' => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'brand_id' => 'nullable|exists:m_brand,id',
            'supplier_id' => 'required|exists:m_supplier,id',
            'po_category' => 'required|exists:m_attribute,code',
            'currency_id' => 'required|exists:m_attribute,id',
            'items' => 'required|array|min:1',
            'items.*.brand_id' => 'nullable|exists:m_brand,id',
            'items.*.qty' => 'required|numeric|min:0.001',
            'items.*.price_per_qty' => 'required',
        ]);

        DB::beginTransaction();
        try {
           
            $parseNumber = function ($val) {
                if (empty($val)) return 0;
                if (is_numeric($val)) return (float)$val;
                $clean = str_replace('.', '', $val);
                $clean = str_replace(',', '.', $clean);
                return (float)$clean;
            };

            $user = Auth::user();
            $poSource = $user->employee ? $user->employee->company_id : null;

            $statusDraft = Attribute::whereHas('group', function ($q) {
                $q->where('code', 'STS_ORDER');
            })->where('code', 'DRAFT_PO')->first();

            $subtotal = 0;
            foreach ($request->items as $item) {
                $price = $parseNumber($item['price_per_qty']);
                $qty = (float)$item['qty'];
                $subtotal += ($qty * $price);
            }

            $taxAmount = 0;
            if ($request->tax_status === 'yes') {
                $taxAmount = $subtotal * 0.11;
            }
            
            if ($request->tax_status === 'no' && $request->has('tax')) {
                $taxAmount = $parseNumber($request->tax);
            }

            $grandTotal = $subtotal + $taxAmount;

            $categoryId = Attribute::where('code', $request->po_category)->value('id');

            $po = PurchaseOrder::create([
                'po_number' => $request->po_number,
                'order_number' => $request->order_number ?? substr($request->po_number, 0, 3), 
                'type' => $request->type,
                'po_date' => $request->po_date,
                'customer_id' => $request->customer_id,
                'po_source' => $poSource,
                'brand_id' => $request->filled('brand_id') ? (int) $request->brand_id : null,
                'supplier_id' => $request->supplier_id,
                'po_category' => $categoryId,
                'status_order_id' => $statusDraft->id ?? null,
                'is_locked' => 0,
                'subtotal' => $subtotal,
                'tax_status' => ($request->tax_status === 'yes' ? 1 : 0),
                'tax' => $taxAmount,
                'grand_total' => $grandTotal,
                'currency_id' => $request->currency_id,
                'created_by' => Auth::id(),
                'note' => $request->note,
            ]);

            foreach ($request->items as $item) {
                $itemType = $item['item_type'] ?? null;
                $itemId = $item['item_id'] ?? null;
                // Product item: gunakan product_id, item_type=null
                // INGREDIENT/PACKAGING: simpan item_type + item_id
                PurchaseOrderItem::create([
                    'purchase_orders_id' => $po->id, 
                    'product_id' => $itemType ? null : ($item['product_id'] ?? null),
                    'brand_id' => !empty($item['brand_id']) ? (int)$item['brand_id'] : ($request->brand_id ? (int)$request->brand_id : null),
                    'item_type' => $itemType,
                    'item_id' => $itemType ? $itemId : null,
                    'description' => $item['description'] ?? null,
                    'netto' => $parseNumber($item['netto'] ?? 0),
                    'uom_id' => $item['uom_id'] ?? null,
                    'formula_id' => $item['formula_id'] ?? null,
                    'qty' => (float)$item['qty'],
                    'price_per_qty' => $parseNumber($item['price_per_qty']),
                    'currency_rate' => $request->currency_rate ?? 1,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            $financeDiv = Division::where('code_div', 'FIN')->first();
            $poType = ($request->type === 'out') ? 'Eksternal' : 'Internal';

            if ($financeDiv) {
                Notification::create([
                    'title' => "PO {$poType} Baru Dibuat",
                    'message' => Auth::user()->name . " membuat Purchase Order {$poType} baru dengan nomor #{$request->po_number} untuk dikonfirmasi",
                    'type' => 'info',
                    'redirect_url' => route('purchase-orders-' . $request->type . '.show', $po->id),
                    'from_user_id' => Auth::id(),
                    'to_division_id' => $financeDiv->id,
                ]);
            }

            DB::commit();

            $msg = ($request->type === 'out') ? 'Sales Order' : 'Purchase Order Internal';

            // Prompt pengajuan BPOM hanya untuk PO IN kategori LEGAL/REG,
            // jika user punya izin dan ada item yang sudah memiliki formulasi.
            $bpomPrompt = false;
            $bpomUrl = null;

            if (
                $request->type === 'in'
                && in_array($request->po_category, ['LEGAL', 'REG'], true)
                && $request->filled('brand_id')
                && collect($request->items)->contains(fn ($item) => !empty($item['formula_id']))
                && Auth::user()->can('create bpom')
            ) {
                $bpomPrompt = true;
                $bpomUrl = route('marketing.bpom.create', ['po' => $po->id]);
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "$msg berhasil disimpan dengan nomor: " . $request->po_number,
                    'redirect' => route('purchase-orders-in.index'),
                    'purchase_order_id' => $po->id,
                    'bpom_prompt' => $bpomPrompt,
                    'bpom_url' => $bpomUrl,
                ]);
            }

            return redirect()->route('purchase-orders-in.index')->with('success', "$msg berhasil disimpan.");

        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ], 422);
            }
            
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id)
    {
        $isJsonRequest = request()->ajax() || request()->wantsJson();

        $with = [
            'items.product.brand',
            'items.product.formulation',
            'items.formula',
            'items.uom',
            'items.ingredient',
            'items.packaging',
            'items.brand',
            'customer',
            'supplier',
            'brand',
            'statusOrder',
            'currency',
            'creator',
            'signoffs.signedBy',
            'requests.requester',
            'requests.typeAttribute',
            'requests.statusAttribute',
            'activeRequest.typeAttribute',
            'activeRequest.statusAttribute',
            'invoices.items',
            'invoices.paymentLogs',
            'invoices.finalInvoice',
        ];

        // Relasi surat jalan hanya dipakai view HTML, jangan membengkakkan response JSON.
        if (! $isJsonRequest) {
            $with[] = 'items.deliveryNoteItems.deliveryNote';
        }

        $purchaseOrder = PurchaseOrder::with($with)->findOrFail($id);
        
        $purchaseOrder->load(['category' => function($query) {
            $query->select('id', 'name', 'code');
        }]);

        // Auto-create signoff records jika belum ada
        $userDivision = auth()->user()->division_name ?? 'Finance';
        PoSignoff::firstOrCreate(
            ['purchase_order_id' => $id, 'role' => $userDivision],
            ['sign_status' => 'pending', 'order' => 1]
        );
        PoSignoff::firstOrCreate(
            ['purchase_order_id' => $id, 'role' => 'customer'],
            ['sign_status' => 'pending', 'order' => 2]
        );

        // Reload signoffs setelah create
        $purchaseOrder->load('signoffs.signedBy');

        if ($isJsonRequest) {
            $purchaseOrder->items->each(function ($item) {
                if ($item->relationLoaded('packaging') && $item->packaging) {
                    $item->packaging->loadMissing(['product.brand', 'uom', 'supplier']);
                    $item->packaging->append('full_name');
                }
            });
            $json = $purchaseOrder->toArray();
            $json['proformas'] = \App\Models\Invoice::where('po_id', $purchaseOrder->id)
                ->where('type', 'PROFORMA')
                ->get(['id', 'invoice_no', 'grand_total', 'total_paid', 'unpaid_balance']);
            $json['total_dp_paid'] = \App\Models\PaymentLog::whereIn('invoice_id', \App\Models\Invoice::where('po_id', $purchaseOrder->id)->where('type', 'PROFORMA')->pluck('id'))
                ->whereNotNull('verified_at')->sum('amount_paid');
            return response()->json($json);
        }
        
        // Surat jalan dikelompokkan per item PO sekaligus untuk marker header.
        // Relasi sudah eager-loaded, jadi tidak ada query di dalam loop.
        $sjByPoItem = [];
        $sjDeliveryNotes = collect();

        foreach ($purchaseOrder->items as $item) {
            $notes = $item->deliveryNoteItems
                ->filter(fn ($deliveryNoteItem) => $deliveryNoteItem->deliveryNote)
                ->map(fn ($deliveryNoteItem) => $deliveryNoteItem->deliveryNote)
                ->unique('id')
                ->sortBy('id')
                ->values();

            $sjByPoItem[$item->id] = $notes;
            $sjDeliveryNotes = $sjDeliveryNotes->concat($notes);
        }

        $sjDeliveryNotes = $sjDeliveryNotes->unique('id')->sortBy('id')->values();

        $page = 'Purchase Order';
        $type = $this->type;
        $routePrefix = $this->routePrefix;

        return view($this->viewPath . '.show', compact(
            'purchaseOrder',
            'sjByPoItem',
            'sjDeliveryNotes',
            'page',
            'type',
            'routePrefix'
        ));
    }

    public function edit($id)
    {
        $purchaseOrder = PurchaseOrder::with(['items.product', 'items.uom', 'items.ingredient', 'items.packaging'])->findOrFail($id);
        $page = 'Edit Purchase Order';
        
        $user = Auth::user();
        $companyCode = $user->company_code;
        
        $currentSequence = $purchaseOrder->order_number ?? '001';
        
        $customers = Customer::all();
        $products = Product::with(['brand', 'variants.uom', 'formulation'])->get()->map(function($prod) {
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
        })->where('is_active', 1)->get();
        $currencies = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'CURRENCY');
        })->where('is_active', 1)->get();
        $brands = Brand::with(['customer', 'customers'])->get();
        $suppliers = Supplier::all();
        
        $type = $this->type;
        $routePrefix = $this->routePrefix;

        return view($this->viewPath . '.edit', compact(
            'purchaseOrder', 'page', 'customers', 'products', 'uoms', 'formulas',
            'categories', 'currencies', 'brands', 'suppliers', 'type', 'routePrefix', 
            'companyCode', 'currentSequence'
        ));
    }

    public function update(Request $request, $id)
    {
        $purchaseOrder = PurchaseOrder::with('items')->findOrFail($id);

        $this->normalizeQtyInput($request);

        $request->validate([
            'po_number'   => 'required|string|unique:t_purchase_orders,po_number,' . $id,
            'po_date'     => 'required|date',
            'customer_id' => 'required|exists:m_customer,id',
            'items'       => 'required|array|min:1',
            'items.*.brand_id' => 'nullable|exists:m_brand,id',
            'items.*.qty'      => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $parseCurrency = function ($val) {
                if (is_numeric($val)) return $val;
                return floatval(str_replace(['.', ','], ['', '.'], $val));
            };

            // ── Hitung subtotal/tax baru untuk diff ──────────────────────────
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += (float)$item['qty'] * $parseCurrency($item['price_per_qty']);
            }
            $taxAmount   = $request->tax_status == 'yes' ? $subtotal * 0.11 : 0;
            $grandTotal  = $subtotal + $taxAmount;

            // ── Diff header ──────────────────────────────────────────────────
            $headerFields = [
                'po_number'   => $request->po_number,
                'po_date'     => $request->po_date,
                'customer_id' => (int)$request->customer_id,
                'brand_id'    => $request->brand_id ? (int)$request->brand_id : null,
                'supplier_id' => $request->supplier_id ? (int)$request->supplier_id : null,
                'po_category' => Attribute::where('code', $request->po_category)->value('id'),
                'currency_id' => $request->currency_id ? (int)$request->currency_id : null,
                'subtotal'    => round((float)$subtotal, 2),
                'tax_status'  => $request->tax_status == 'yes' ? 1 : 0,
                'tax'         => round((float)$taxAmount, 2),
                'grand_total' => round((float)$grandTotal, 2),
                'note'        => $request->note,
            ];

            $headerDiff = [];
            foreach ($headerFields as $field => $newVal) {
                $oldVal = $purchaseOrder->$field;
                // Normalize untuk perbandingan
                if ($field === 'po_date') {
                    $oldNorm = $oldVal instanceof \Carbon\Carbon ? $oldVal->format('Y-m-d') : substr((string)$oldVal, 0, 10);
                    $newNorm = substr((string)$newVal, 0, 10);
                } elseif (in_array($field, ['subtotal', 'tax', 'grand_total'])) {
                    $oldNorm = round((float)$oldVal, 2);
                    $newNorm = round((float)$newVal, 2);
                } else {
                    $oldNorm = (string)$oldVal;
                    $newNorm = (string)$newVal;
                }
                if ($oldNorm !== $newNorm) {
                    $headerDiff[$field] = ['old' => $oldVal, 'new' => $newVal];
                }
            }

            // ── Diff items ───────────────────────────────────────────────────
            $category = Attribute::where('code', $request->po_category)->first();
            $catCode  = $category?->code ?? 'XXX';

            $existingItems = $purchaseOrder->items->keyBy('id');
            $itemDiffs = [];
            $processedItemIds = []; // Track item IDs yang masih ada di request

            foreach ($request->items as $itemInput) {
                $productId   = $itemInput['product_id'] ?? null;
                $description = $itemInput['description'] ?? null;
                $itemType    = $itemInput['item_type'] ?? null;
                $itemId      = $itemInput['item_id'] ?? null;

                $newItemData = [
                    'product_id'    => $itemType ? null : ($productId ? (int)$productId : null),
                    'brand_id'      => !empty($itemInput['brand_id']) ? (int)$itemInput['brand_id'] : null,
                    'item_type'     => $itemType ?: null,
                    'item_id'       => $itemType ? ($itemId ? (int)$itemId : null) : null,
                    'netto'         => ($itemInput['netto'] && (float)$itemInput['netto'] > 0) ? round((float)$itemInput['netto'], 3) : null,
                    'uom_id'        => $itemInput['uom_id'] ? (int)$itemInput['uom_id'] : null,
                    'formula_id'    => $itemInput['formula_id'] ? (int)$itemInput['formula_id'] : null,
                    'description'   => $description ?: null,
                    'qty'           => (float) $itemInput['qty'],
                    'price_per_qty' => round($parseCurrency($itemInput['price_per_qty']), 2),
                    'notes'         => $itemInput['notes'] ?? null,
                ];

                // Cari item existing berdasarkan urutan (index)
                $existingItem = isset($itemInput['_id']) ? $existingItems->get($itemInput['_id']) : null;

                if ($existingItem) {
                    $processedItemIds[] = $existingItem->id; // Tandai item ini masih ada
                    
                    $diff = [];
                    foreach ($newItemData as $field => $newVal) {
                        $oldVal = $existingItem->$field;
                        // Normalize
                        if ($field === 'netto') {
                            $oldNorm = ($oldVal && (float)$oldVal > 0) ? round((float)$oldVal, 3) : null;
                            $newNorm = $newVal;
                        } elseif ($field === 'price_per_qty') {
                            $oldNorm = round((float)$oldVal, 2);
                            $newNorm = round((float)$newVal, 2);
                        } elseif (in_array($field, ['product_id', 'brand_id', 'item_type', 'item_id', 'uom_id', 'formula_id', 'qty'])) {
                            $oldNorm = $oldVal ? (float)$oldVal : null;
                            $newNorm = $newVal ? (float)$newVal : null;
                        } else {
                            $oldNorm = $oldVal ?: null;
                            $newNorm = $newVal ?: null;
                        }
                        if ($oldNorm !== $newNorm) {
                            $diff[$field] = ['old' => $oldVal, 'new' => $newVal];
                        }
                    }
                    if (!empty($diff)) {
                        $itemDiffs[$existingItem->id] = $diff;
                    }
                } else {
                    // Item baru — tandai sebagai penambahan
                    $itemDiffs['new_' . uniqid()] = array_map(fn($v) => ['old' => null, 'new' => $v], $newItemData);
                }
            }

            // ── Deteksi item yang dihapus ────────────────────────────────────
            foreach ($existingItems as $itemId => $existingItem) {
                if (!in_array($itemId, $processedItemIds)) {
                    // Item ini dihapus — tandai dengan field '_deleted' => true
                    $itemDiffs[$itemId] = [
                        '_deleted' => ['old' => false, 'new' => true]
                    ];
                }
            }

            // Jika tidak ada perubahan sama sekali, langsung update biasa
            if (empty($headerDiff) && empty($itemDiffs)) {
                DB::rollBack();
                $msg = 'Tidak ada perubahan yang terdeteksi.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->with('info', $msg);
            }

            // ── Buat change request ──────────────────────────────────────────
            $scope = 'header';
            if (!empty($headerDiff) && !empty($itemDiffs)) $scope = 'mixed';
            elseif (!empty($itemDiffs)) $scope = 'item';

            $cr = PoChangeRequest::create([
                'purchase_order_id'  => $purchaseOrder->id,
                'scope'              => $scope,
                'status'             => 'pending',
                'status_before_lock' => $purchaseOrder->status_order_id,
                'requested_by'       => Auth::id(),
            ]);

            // Simpan detail header
            foreach ($headerDiff as $field => $vals) {
                PoChangeRequestDetail::create([
                    'change_request_id' => $cr->id,
                    'scope'             => 'header',
                    'field_name'        => $field,
                    'model_class'       => PurchaseOrder::class,
                    'old_value'         => $vals['old'],
                    'new_value'         => $vals['new'],
                ]);
            }

            // Simpan detail item
            foreach ($itemDiffs as $itemId => $fields) {
                $realItemId = is_numeric($itemId) ? $itemId : null;
                // Item baru memakai kunci grup (new_*) agar tidak tercampur saat apply.
                $groupKey = is_numeric($itemId) ? null : (string) $itemId;
                foreach ($fields as $field => $vals) {
                    PoChangeRequestDetail::create([
                        'change_request_id' => $cr->id,
                        'scope'             => 'item',
                        'item_id'           => $realItemId,
                        'group_key'         => $groupKey,
                        'field_name'        => $field,
                        'model_class'       => PurchaseOrderItem::class,
                        'old_value'         => $vals['old'],
                        'new_value'         => $vals['new'],
                    ]);
                }
            }

            // ── Notifikasi ke Finance ──────────────────────────────────────
            $financeDiv = Division::where('code_div', 'FIN')->first();
            if ($financeDiv) {
                $poType = $purchaseOrder->type === 'out' ? 'Eksternal' : 'Internal';
                Notification::create([
                    'title'          => "Perubahan PO {$poType} #{$purchaseOrder->po_number}",
                    'message'        => Auth::user()->name . " mengajukan perubahan pada PO {$poType} #{$purchaseOrder->po_number} — menunggu persetujuan",
                    'type'           => 'info',
                    'redirect_url'   => route('purchase-orders-' . $purchaseOrder->type . '.show', $purchaseOrder->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $financeDiv->id,
                ]);
            }

            DB::commit();

            $msg = 'Perubahan berhasil diajukan dan menunggu persetujuan.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'redirect' => route($this->routePrefix . '.show', $purchaseOrder->id),
                ]);
            }
            return redirect()->route($this->routePrefix . '.show', $purchaseOrder->id)
                ->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->with('error', 'Gagal: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        try {
            $salesOrder = PurchaseOrder::findOrFail($id);

            $materialCheckCount = PpicMaterialCheck::where('po_id', $salesOrder->id)->count();
            if ($materialCheckCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "PO tidak dapat dihapus karena sudah ada {$materialCheckCount} data pengecekan bahan baku (PPIC Material Check), konfirmasi PPIC untuk unbooking PO."
                ]);
            }

            $salesOrder->items()->delete();
            $salesOrder->delete();

            return response()->json(['success' => true, 'message' => 'Sales Order berhasil dihapus.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function updateNote(Request $request, $id)
    {
        try {
            $purchaseOrder = PurchaseOrder::findOrFail($id);
            $purchaseOrder->update(['note' => $request->note]);

            return response()->json([
                'success' => true,
                'message' => 'Keterangan berhasil diperbarui.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui keterangan: ' . $e->getMessage()
            ], 500);
        }
    }

    // -----------------------------------------------------------
    // ------------------static function-------------------------
    // -----------------------------------------------------------
    public function generateNumber(Request $request)
    {
        $poDate = $request->get('po_date');
        $poCategoryCode = $request->get('po_category');
        
        if (!$poDate || !$poCategoryCode) {
            return response()->json(['error' => 'Missing parameters'], 400);
        }

        $poCategory = Attribute::where('code', $poCategoryCode)->value('id');

        $date = Carbon::parse($poDate);
        $year = $date->year;
        $month = $date->month;

        $lastPo = PurchaseOrder::whereYear('po_date', $year)
            ->whereMonth('po_date', $month)
            ->where('po_category', $poCategory)
            ->orderBy('order_number', 'desc')
            ->first();

        $nextSequence = '001';
        if ($lastPo && $lastPo->order_number) {
            $nextSequence = str_pad((int)$lastPo->order_number + 1, 3, '0', STR_PAD_LEFT);
        }

        return response()->json(['po_number' => $nextSequence]);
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
                'text' => ($prod->brand->brand_name ?? 'No Brand') . ' ' . ($prod->name ?: '-'),
                'brand_id' => $prod->brand_id,
                'variants' => $prod->variants->map(function($v) {
                    return [
                        'id' => $v->id,
                        'netto' => $v->netto,
                        'uom_id' => $v->uom_id,
                        'uom_symbol' => $v->uom->symbol ?? ''
                    ];
                }),
                'formula_id' => $prod->formulation->id ?? null,
                'formula_text' => $prod->formulation ? ($prod->formulation->formula_no . ' - ' . $prod->formulation->product_name) : ''
            ];
        });

        return response()->json($productsData);
    }

    public function getProductsByCustomer(Request $request)
    {
        $customerId = $request->get('customer_id');

        $brandIds = Brand::where('customer_id', $customerId)
            ->orWhereHas('customers', fn($q) => $q->where('customer_id', $customerId))
            ->pluck('id');

        $products = Product::with(['brand', 'variants.uom', 'formulation'])
            ->whereIn('brand_id', $brandIds)
            ->get()
            ->map(function($prod) {
                return [
                    'id' => $prod->id,
                    'text' => ($prod->brand->brand_name ?? 'No Brand') . ' ' . ($prod->name ?: '-'),
                    'brand_id' => $prod->brand_id,
                    'variants' => $prod->variants->map(function($v) {
                        return [
                            'id' => $v->id,
                            'netto' => $v->netto,
                            'uom_id' => $v->uom_id,
                            'uom_symbol' => $v->uom->symbol ?? ''
                        ];
                    }),
                    'formula_id' => $prod->formulation->id ?? null,
                    'formula_text' => $prod->formulation ? ($prod->formulation->formula_no . ' - ' . $prod->formulation->product_name) : ''
                ];
            });

        return response()->json($products);
    }

    public function searchProducts(Request $request)
    {
        $search = $request->get('q', '');
        $category = $request->get('category', '');
        $customerId = $request->get('customer_id');
        $brandId = $request->get('brand_id');
        $page = $request->get('page', 1);
        $perPage = 20;

        if ($category === 'BB') {
            // === INGREDIENT (Bahan Baku) ===
            $query = IngredientsTechnical::with('supplier');
            if ($search) {
                $query->where('ingredient_name', 'like', "%{$search}%");
            }
            $total = $query->count();
            $items = $query->orderBy('ingredient_name')
                ->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get();

            $results = $items->map(fn($i) => [
                'id'            => $i->id,
                'text'          => $i->ingredient_name,
                'item_type'     => 'INGREDIENT',
                'brand_id'      => null,
                'variants'      => [],
                'formula_id'    => null,
                'formula_text'  => '',
            ]);
        } elseif (in_array($category, ['KMS', 'PACK'])) {
            // === PACKAGING ===
            $query = PackagingType::with(['supplier', 'product.brand', 'uom'])
                ->whereIn('type', ['Primary', 'Secondary', 'Tertiary', 'Packaging Features']);
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('package_name', 'like', "%{$search}%")
                      ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('supplier', fn($sq) => $sq->where('supplier_name', 'like', "%{$search}%"))
                      ->orWhereHas('product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$search}%"));
                });
            }
            $total = $query->count();
            $items = $query->orderBy('package_name')
                ->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get();

            $results = $items->map(fn($i) => [
                'id'            => $i->id,
                'text'          => PackagingType::formatDisplayName($i),
                'item_type'     => 'PACKAGING',
                'brand_id'      => null,
                'variants'      => [[
                    'netto'      => $i->netto,
                    'uom_id'     => $i->uom_id,
                    'uom_symbol' => $i->uom?->symbol ?? '',
                ]],
                'formula_id'    => null,
                'formula_text'  => '',
            ]);
        } else {
            // === PRODUCT (FG, ADMIN, HKI, etc) ===
            $query = Product::with(['brand', 'variants.uom', 'formulation']);

            if ($customerId && $brandId) {
                // Brand + Customer: produk dari brand ini DAN customer ini
                $query->where(function ($q) use ($brandId, $customerId) {
                    $q->where('brand_id', $brandId)
                      ->where(function ($sq) use ($customerId) {
                          $sq->whereHas('brand', fn($bq) => $bq->where('customer_id', $customerId))
                            ->orWhereHas('brand.customers', fn($cq) => $cq->where('customer_id', $customerId));
                      });
                });
            } elseif ($brandId) {
                // Hanya brand: semua produk dari brand ini
                $query->where('brand_id', $brandId);
            } elseif ($customerId) {
                // Hanya customer: semua produk dari brand yang dimiliki customer ini
                $brandIds = Brand::where('customer_id', $customerId)
                    ->orWhereHas('customers', fn($q) => $q->where('customer_id', $customerId))
                    ->pluck('id');
                $query->whereIn('brand_id', $brandIds);
            }

            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhereHas('brand', fn($b) => $b->where('brand_name', 'like', "%{$search}%"))
                      ->orWhereHas('formulation', fn($f) => $f->where('product_name', 'like', "%{$search}%")
                          ->orWhere('formula_no', 'like', "%{$search}%"));
                });
            }

            $total = $query->count();
            $products = $query->orderBy('name')
                ->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get();

            $results = $products->map(function($prod) {
                return [
                    'id'            => $prod->id,
                    'text'          => ($prod->brand->brand_name ?? 'No Brand') . ' ' . ($prod->name ?: '-'),
                    'item_type'     => 'PRODUCT',
                    'brand_id'      => $prod->brand_id,
                    'variants'      => $prod->variants->map(fn($v) => [
                        'id'         => $v->id,
                        'netto'      => $v->netto,
                        'uom_id'     => $v->uom_id,
                        'uom_symbol' => $v->uom->symbol ?? ''
                    ]),
                    'formula_id'    => $prod->formulation->id ?? null,
                    'formula_text'  => $prod->formulation ? ($prod->formulation->formula_no . ' - ' . $prod->formulation->product_name) : ''
                ];
            });
        }

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => ($page * $perPage) < $total]
        ]);
    }

    public function dataProductsPicker(Request $request)
    {
        $category = $request->get('category', '');
        $customerId = $request->get('customer_id');
        $brandId = $request->get('brand_id');
        $selectedType = $request->get('selected_type');
        $selectedId = $request->get('selected_id');

        if ($category === 'BB') {
            $query = IngredientsTechnical::with('supplier');
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('product_name', function ($i) {
                    return '<strong>' . e($i->ingredient_name) . '</strong>'
                        . ($i->supplier ? '<br><small class="text-muted"><i class="fa fa-building"></i> ' . e($i->supplier->supplier_name ?? '') . '</small>' : '');
                })
                ->addColumn('brand_name', fn() => '-')
                ->addColumn('variants_info', fn() => '-')
                ->addColumn('formula_info', fn() => '-')
                ->addColumn('action', function ($i) use ($selectedType, $selectedId) {
                    if ($selectedType === 'INGREDIENT' && (string)$i->id === (string)$selectedId) {
                        return '<span class="badge badge-success"><i class="fa fa-check"></i> Sudah Dipilih</span>';
                    }
                    return '<button type="button" class="btn btn-success btn-xs btn-pick-product"'
                        . ' data-id="' . $i->id . '"'
                        . ' data-text="' . e($i->ingredient_name) . '"'
                        . ' data-type="INGREDIENT"'
                        . ' data-brand-id=""'
                        . ' data-variants=""'
                        . ' data-formula-id=""'
                        . ' data-formula-text="">Pilih</button>';
                })
                ->filter(function ($query) use ($request) {
                    if ($keyword = $request->input('search.value')) {
                        $query->where('ingredient_name', 'like', "%{$keyword}%")
                            ->orWhereHas('supplier', fn($sq) => $sq->where('supplier_name', 'like', "%{$keyword}%"));
                    }
                })
                ->rawColumns(['product_name', 'action'])
                ->make(true);
        } elseif (in_array($category, ['KMS', 'PACK'])) {
            $query = PackagingType::with(['product.brand', 'uom'])
                ->whereIn('type', ['Primary', 'Secondary', 'Tertiary', 'Packaging Features']);
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('product_name', function ($p) {
                    return '<strong>' . e(PackagingType::formatDisplayName($p)) . '</strong>'
                        . ($p->product && $p->product->brand ? '<br><small class="text-muted"><i class="fa fa-tag"></i> ' . e($p->product->brand->brand_name) . '</small>' : '');
                })
                ->addColumn('brand_name', fn($p) => $p->product && $p->product->brand ? e($p->product->brand->brand_name) : '-')
                ->addColumn('variants_info', fn($p) => $p->netto ? number_format((float)$p->netto, 0, ',', '.') . ' ' . ($p->uom->symbol ?? '') : '-')
                ->addColumn('formula_info', fn() => '-')
                ->addColumn('action', function ($p) use ($selectedType, $selectedId) {
                    $variants = [[
                        'id' => $p->id,
                        'netto' => $p->netto,
                        'uom_id' => $p->uom_id,
                        'uom_symbol' => $p->uom->symbol ?? '',
                    ]];
                    if ($selectedType === 'PACKAGING' && (string)$p->id === (string)$selectedId) {
                        return '<span class="badge badge-success"><i class="fa fa-check"></i> Sudah Dipilih</span>';
                    }
                    return '<button type="button" class="btn btn-success btn-xs btn-pick-product"'
                        . ' data-id="' . $p->id . '"'
                        . ' data-text="' . e(PackagingType::formatDisplayName($p)) . '"'
                        . ' data-type="PACKAGING"'
                        . ' data-brand-id=""'
                        . ' data-variants="' . e(json_encode($variants)) . '"'
                        . ' data-formula-id=""'
                        . ' data-formula-text="">Pilih</button>';
                })
                ->filter(function ($query) use ($request) {
                    if ($keyword = $request->input('search.value')) {
                        $query->where('package_name', 'like', "%{$keyword}%")
                            ->orWhereHas('product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$keyword}%"));
                    }
                })
                ->rawColumns(['product_name', 'brand_name', 'variants_info', 'action'])
                ->make(true);
        }

        $query = Product::with(['brand.customer', 'category', 'formulation', 'variants.uom'])
            ->select('m_products.*');

        if ($customerId && $brandId) {
            $query->where(function ($q) use ($brandId, $customerId) {
                $q->where('brand_id', $brandId)
                  ->where(function ($sq) use ($customerId) {
                      $sq->whereHas('brand', fn($bq) => $bq->where('customer_id', $customerId))
                        ->orWhereHas('brand.customers', fn($cq) => $cq->where('customer_id', $customerId));
                  });
            });
        } elseif ($brandId) {
            $query->where('brand_id', $brandId);
        } elseif ($customerId) {
            $brandIds = Brand::where('customer_id', $customerId)
                ->orWhereHas('customers', fn($q) => $q->where('customer_id', $customerId))
                ->pluck('id');
            $query->whereIn('brand_id', $brandIds);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('product_name', function ($row) {
                return '<strong>' . e($row->name ?: '-') . '</strong>'
                    . ($row->sku_code ? '<br><span class="badge badge-secondary">' . e($row->sku_code) . '</span>' : '')
                    . ($row->category ? '<br><small class="text-muted">' . e($row->category->category_name ?? '') . '</small>' : '');
            })
            ->addColumn('brand_name', function ($row) {
                return $row->brand ? '<strong>' . e($row->brand->brand_name) . '</strong><br>'
                    . '<small class="text-muted">' . e($row->brand->customer->nama_customer ?? '-') . '</small>' : '-';
            })
            ->addColumn('variants_info', function ($row) {
                if ($row->variants->count() === 0) return '-';
                return $row->variants->take(3)->map(function ($v) {
                    return '<span class="badge badge-info">' . e($v->display_name) . '</span>';
                })->implode(' ');
            })
            ->addColumn('factory_info', function ($row) {
                return '<span class="text-muted"><i class="fa fa-industry"></i></span> '
                    . (e($row->pendaftar_bpom ?: '-'));
            })
            ->addColumn('notification_company', function ($row) {
                return e($row->notification_applicant_company ?: '-');
            })
            ->addColumn('formula_info', function ($row) {
                return $row->formulation ? '<strong>' . e($row->formulation->formula_no) . '</strong><br>'
                    . '<small class="text-muted">' . e($row->formulation->product_name) . '</small>' : '-';
            })
            ->addColumn('action', function ($row) use ($selectedType, $selectedId) {
                $variants = $row->variants->map(fn($v) => [
                    'id' => $v->id,
                    'netto' => $v->netto,
                    'uom_id' => $v->uom_id,
                    'uom_symbol' => $v->uom->symbol ?? '',
                ])->values();
                if ($selectedType === 'PRODUCT' && (string)$row->id === (string)$selectedId) {
                    return '<span class="badge badge-success"><i class="fa fa-check"></i> Sudah Dipilih</span>';
                }
                return '<button type="button" class="btn btn-success btn-xs btn-pick-product"'
                    . ' data-id="' . $row->id . '"'
                    . ' data-text="' . e(($row->brand->brand_name ?? '') . ' ' . ($row->name ?: '-')) . '"'
                    . ' data-type="PRODUCT"'
                    . ' data-brand-id="' . $row->brand_id . '"'
                    . ' data-variants="' . e(json_encode($variants)) . '"'
                    . ' data-formula-id="' . ($row->formulation->id ?? '') . '"'
                    . ' data-formula-text="' . e($row->formulation ? ($row->formulation->formula_no . ' - ' . $row->formulation->product_name) : '') . '">Pilih</button>';
            })
            ->filter(function ($query) use ($request) {
                if ($keyword = $request->input('search.value')) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('m_products.name', 'like', "%{$keyword}%")
                          ->orWhere('m_products.sku_code', 'like', "%{$keyword}%")
                          ->orWhereHas('brand', fn($bq) => $bq->where('brand_name', 'like', "%{$keyword}%"))
                          ->orWhereHas('formulation', fn($fq) => $fq->where('formula_no', 'like', "%{$keyword}%")
                              ->orWhere('product_name', 'like', "%{$keyword}%"));
                    });
                }
            })
            ->rawColumns(['product_name', 'brand_name', 'variants_info', 'factory_info', 'notification_company', 'formula_info', 'action'])
            ->make(true);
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
                'text' => $formula->formula_no . ' - ' . $formula->product_name . ' (  ' . ($formula->customer->full_name ?? '-') . ' )'
            ];
        });

        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => ($page * $perPage) < $total
            ]
        ]);
    }


    // -----------------------------------------------------------
    // ---------------------Status Proses ------------------------
    // -----------------------------------------------------------

    public function confirm($id)
    {
        $po = PurchaseOrder::findOrFail($id);
        
        $statusConfirm = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CONFIRM_PO')->first();

        if ($statusConfirm) {
            $po->update(['status_order_id' => $statusConfirm->id]);

            $poType      = $po->type == 'in' ? 'Internal' : 'Eksternal';
            $categoryCode = $po->category?->code;

            // Notify PO creator
            if ($po->created_by) {
                Notification::create([
                    'title'        => "PO {$poType} Dikonfirmasi",
                    'message'      => "Purchase Order {$poType} Anda #{$po->po_number} telah dikonfirmasi oleh " . Auth::user()->name,
                    'type'         => 'success',
                    'redirect_url' => route('purchase-orders-' . $po->type . '.show', $po->id),
                    'from_user_id' => Auth::id(),
                    'to_user_id'   => $po->created_by,
                ]);
            }

            // Notify division based on category
            if ($categoryCode === 'FG') {
                $prdDiv = Division::where('code_div', 'PRD')->first();
                if ($prdDiv) {
                    Notification::create([
                        'title'          => "PO {$poType} Dikonfirmasi",
                        'message'        => "Purchase Order {$poType} #{$po->po_number} telah dikonfirmasi dan perlu diproses",
                        'type'           => 'info',
                        'redirect_url'   => route('purchase-orders-' . $po->type . '.show', $po->id),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $prdDiv->id,
                    ]);
                }
                $admDiv = Division::where('code_div', 'ADM')->first();
                if ($admDiv) {
                    Notification::create([
                        'title'          => "PO {$poType} Dikonfirmasi",
                        'message'        => "Purchase Order {$poType} #{$po->po_number} telah dikonfirmasi dan siap diproses",
                        'type'           => 'info',
                        'redirect_url'   => route('purchase-orders-' . $po->type . '.show', $po->id),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $admDiv->id,
                    ]);
                }
            } elseif (in_array($categoryCode, ['ADMIN', 'HKI', 'UJI', 'HALAL', 'REG'])) {
                $regDiv = Division::where('code_div', 'REG')->first();
                if ($regDiv) {
                    Notification::create([
                        'title'          => "PO {$poType} Dikonfirmasi",
                        'message'        => "Purchase Order {$poType} #{$po->po_number} telah dikonfirmasi, mohon segera lakukan proses registrasi",
                        'type'           => 'info',
                        'redirect_url'   => route('purchase-orders-' . $po->type . '.show', $po->id),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $regDiv->id,
                    ]);
                }
            }

            // Auto-verify formulasi yang dipakai 3x berturut-turut pada produk sama
            $verifiedItems = $this->autoVerifyRepeatFormulas($po);

            if ($verifiedItems->isNotEmpty()) {
                $rndDiv = Division::where('code_div', 'RND')->first();
                if ($rndDiv) {
                    Notification::create([
                        'title'          => 'Verifikasi Formulasi Otomatis',
                        'message'        => "Purchase Order {$poType} #{$po->po_number} diverifikasi otomatis oleh system ({$verifiedItems->count()} item, formulasi sama 3x berturut-turut)",
                        'type'           => 'success',
                        'redirect_url'   => route('formulation-verification.show', $verifiedItems->first()->id),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $rndDiv->id,
                    ]);

                    Log::info('[AUTO_VERIFY] Notifikasi terkirim ke divisi RND', [
                        'po_id' => $po->id,
                        'po_number' => $po->po_number,
                        'jumlah_item' => $verifiedItems->count(),
                        'to_division_id' => $rndDiv->id,
                    ]);
                } else {
                    Log::warning('[AUTO_VERIFY] Divisi RND tidak ditemukan, notifikasi tidak terkirim', [
                        'po_id' => $po->id,
                        'po_number' => $po->po_number,
                    ]);
                }
            }

            return redirect()->back()->with('success', 'Purchase Order confirmed successfully.');
        }

        return redirect()->back()->with('error', 'Status CONFIRM_PO not found.');
    }

    private function autoVerifyRepeatFormulas(PurchaseOrder $po)
    {
        $statusCodes = ['CONFIRM_PO', 'CONFIRMED_PO', 'PROCESS_PO', 'PROCESSING_PO', 'DONE_PO'];
        $verifiedItems = collect();

        Log::info('[AUTO_VERIFY] Mulai cek repeat formula untuk PO', [
            'po_id' => $po->id,
            'po_number' => $po->po_number,
            'jumlah_item' => $po->items->count(),
            'user_id' => Auth::id(),
        ]);

        foreach ($po->items as $item) {
            if (empty($item->product_id)) {
                Log::info('[AUTO_VERIFY] Item dilewati: tanpa product_id', ['item_id' => $item->id]);
                continue;
            }

            if (!empty($item->status_verif) && !in_array($item->status_verif, ['', 'PENDING_FORM'])) {
                Log::info('[AUTO_VERIFY] Item dilewati: status_verif sudah diisi manual', [
                    'item_id' => $item->id,
                    'status_verif' => $item->status_verif,
                ]);
                continue;
            }

            $history = PurchaseOrderItem::query()
                ->where('product_id', $item->product_id)
                ->where('purchase_orders_id', '!=', $po->id)
                ->whereHas('purchaseOrder.statusOrder', function ($q) use ($statusCodes) {
                    $q->whereIn('code', $statusCodes);
                })
                ->orderBy(PurchaseOrder::select('po_date')->whereColumn('id', 't_purchase_orders_items.purchase_orders_id'), 'desc')
                ->orderBy('t_purchase_orders_items.id', 'desc')
                ->limit(3)
                ->get(['id', 'purchase_orders_id', 'product_id', 'formula_id']);

            Log::info('[AUTO_VERIFY] Riwayat 3 PO terakhir produk sama', [
                'item_id' => $item->id,
                'product_id' => $item->product_id,
                'riwayat' => $history->map(fn ($h) => ['item_id' => $h->id, 'po_id' => $h->purchase_orders_id, 'formula_id' => $h->formula_id])->all(),
            ]);

            if ($history->count() < 3) {
                Log::info('[AUTO_VERIFY] Item dilewati: riwayat kurang dari 3', [
                    'item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'riwayat_count' => $history->count(),
                ]);
                continue;
            }

            if ($history->contains(function ($h) {
                return empty($h->formula_id);
            })) {
                Log::info('[AUTO_VERIFY] Item dilewati: ada riwayat tanpa formulasi', [
                    'item_id' => $item->id,
                    'product_id' => $item->product_id,
                ]);
                continue;
            }

            $formulaIds = $history->pluck('formula_id')->unique();
            if ($formulaIds->count() !== 1) {
                Log::info('[AUTO_VERIFY] Item dilewati: formula riwayat tidak sama semua', [
                    'item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'formula_ids' => $formulaIds->all(),
                ]);
                continue;
            }

            $formulaId = (int) $formulaIds->first();

            if (!empty($item->formula_id) && (int) $item->formula_id !== $formulaId) {
                Log::info('[AUTO_VERIFY] Item dilewati: formula item berbeda dari streak riwayat', [
                    'item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'formula_item' => (int) $item->formula_id,
                    'formula_riwayat' => $formulaId,
                ]);
                continue;
            }

            $oldFormulaId = $item->formula_id;

            $item->status_verif = 'VERIFIED_FORM';
            if (empty($item->formula_id)) {
                $item->formula_id = $formulaId;
            }
            if (empty($item->notes)) {
                $item->notes = 'Diverifikasi Oleh System';
            }
            $item->save();

            Log::info('[AUTO_VERIFY] Item terverifikasi otomatis', [
                'item_id' => $item->id,
                'product_id' => $item->product_id,
                'formula_lama' => $oldFormulaId,
                'formula_dipakai' => $formulaId,
                'formula_diisi_system' => empty($oldFormulaId),
                'status_verif' => $item->status_verif,
            ]);

            FormulaVerificationLog::create([
                'purchase_order_item_id' => $item->id,
                'old_formula_id'         => $oldFormulaId,
                'new_formula_id'         => $formulaId,
                'product_id'             => $item->product_id,
                'action'                 => 'AUTO_VERIFY',
                'status_verif'           => 'VERIFIED_FORM',
                'notes'                  => 'Diverifikasi Oleh System',
                'changed_by'             => Auth::id(),
            ]);

            Log::info('[AUTO_VERIFY] Log audit t_formula_verification_log dibuat', [
                'item_id' => $item->id,
                'new_formula_id' => $formulaId,
            ]);

            $verifiedItems->push($item);
        }

        Log::info('[AUTO_VERIFY] Selesai', [
            'po_id' => $po->id,
            'po_number' => $po->po_number,
            'total_terverifikasi' => $verifiedItems->count(),
        ]);

        return $verifiedItems;
    }

    public function setPending(Request $request, $id)
    {
        $salesOrder = PurchaseOrder::findOrFail($id);

        $bookingCount = StockReserve::whereIn(
            'ppic_material_check_id',
            PpicMaterialCheck::where('po_id', $salesOrder->id)->select('id')
        )->where('status', '!=', 'Cancelled')->count();

        if ($bookingCount > 0) {
            $msg = "PO tidak dapat ditunda karena sudah ada {$bookingCount} booking stok (PPIC Material Check), konfirmasi PPIC untuk unbooking PO.";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'PENDING_PO')->first();

        if ($statusPending) {
            $salesOrder->update([
                'status_order_id' => $statusPending->id,
                'note'            => $request->input('note'),
            ]);

            $poType = $salesOrder->type == 'in' ? 'Internal' : 'Eksternal';
            if ($salesOrder->created_by) {
                Notification::create([
                    'title'        => "PO {$poType} Ditunda",
                    'message'      => "Purchase Order {$poType} Anda #{$salesOrder->po_number} telah ditunda oleh " . Auth::user()->name,
                    'type'         => 'warning',
                    'redirect_url' => route('purchase-orders-' . $salesOrder->type . '.show', $salesOrder->id),
                    'from_user_id' => Auth::id(),
                    'to_user_id'   => $salesOrder->created_by,
                ]);
            }

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Purchase Order berhasil di-set ke Pending.']);
            }

            return redirect()->back()->with('success', 'Sales Order set to pending.');
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Status PENDING_PO not found.'], 422);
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

            $poType = $salesOrder->type == 'in' ? 'Internal' : 'Eksternal';

            if ($salesOrder->created_by) {
                Notification::create([
                    'title'        => "PO {$poType} Diproses",
                    'message'      => "Purchase Order {$poType} Anda #{$salesOrder->po_number} sedang diproses oleh " . Auth::user()->name,
                    'type'         => 'info',
                    'redirect_url' => route('purchase-orders-' . $salesOrder->type . '.show', $salesOrder->id),
                    'from_user_id' => Auth::id(),
                    'to_user_id'   => $salesOrder->created_by,
                ]);
            }

            // Notify RND division for formulasi verification
            $rndDiv = Division::where('code_div', 'RND')->first();
            if ($rndDiv) {
                Notification::create([
                    'title'          => "PO {$poType} Memerlukan Verifikasi Formulasi",
                    'message'        => "Purchase Order {$poType} #{$salesOrder->po_number} sedang dalam proses verifikasi formulasi oleh " . Auth::user()->name,
                    'type'           => 'info',
                    'redirect_url'   => route('purchase-orders-' . $salesOrder->type . '.show', $salesOrder->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $rndDiv->id,
                ]);
            }

            return redirect()->back()->with('success', 'Sales Order is now in process.');
        }

        return redirect()->back()->with('error', 'Status PROCESS_SO not found.');
    }

    public function completeOrder(Request $request, $id)
    {
        $skipNotification = $request->boolean('skip_notification');
        
        $salesOrder = PurchaseOrder::findOrFail($id);
        
        $statusDone = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'DONE_PO')->first();

        if ($statusDone) {
            $salesOrder->update(['status_order_id' => $statusDone->id]);
            
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Purchase Order completed.']);
            }
            
            return redirect()->back()->with('success', 'Sales Order completed.');
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Status DONE_SO not found.'], 422);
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

            $poType       = $salesOrder->type == 'in' ? 'Internal' : 'Eksternal';
            $categoryCode = $salesOrder->category?->code;

            // Notify PO creator
            if ($salesOrder->created_by) {
                Notification::create([
                    'title'        => "PO {$poType} Ditolak",
                    'message'      => "Purchase Order {$poType} Anda #{$salesOrder->po_number} telah ditolak oleh " . Auth::user()->name,
                    'type'         => 'danger',
                    'redirect_url' => route('purchase-orders-' . $salesOrder->type . '.show', $salesOrder->id),
                    'from_user_id' => Auth::id(),
                    'to_user_id'   => $salesOrder->created_by,
                ]);
            }

            // Notify division based on category
            if ($categoryCode === 'FG') {
                $prdDiv = Division::where('code_div', 'PRD')->first();
                if ($prdDiv) {
                    Notification::create([
                        'title'          => "PO {$poType} Ditolak",
                        'message'        => "Purchase Order {$poType} #{$salesOrder->po_number} telah ditolak",
                        'type'           => 'danger',
                        'redirect_url'   => route('purchase-orders-' . $salesOrder->type . '.show', $salesOrder->id),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $prdDiv->id,
                    ]);
                }
                $admDiv = Division::where('code_div', 'ADM')->first();
                if ($admDiv) {
                    Notification::create([
                        'title'          => "PO {$poType} Ditolak",
                        'message'        => "Purchase Order {$poType} #{$salesOrder->po_number} telah ditolak",
                        'type'           => 'danger',
                        'redirect_url'   => route('purchase-orders-' . $salesOrder->type . '.show', $salesOrder->id),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $admDiv->id,
                    ]);
                }
            } elseif (in_array($categoryCode, ['ADMIN', 'HKI', 'UJI', 'HALAL', 'REG'])) {
                $regDiv = Division::where('code_div', 'REG')->first();
                if ($regDiv) {
                    Notification::create([
                        'title'          => "PO {$poType} Ditolak",
                        'message'        => "Purchase Order {$poType} #{$salesOrder->po_number} telah ditolak",
                        'type'           => 'danger',
                        'redirect_url'   => route('purchase-orders-' . $salesOrder->type . '.show', $salesOrder->id),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $regDiv->id,
                    ]);
                }
            }

            return redirect()->back()->with('success', 'Sales Order rejected/canceled.');
        }

        return redirect()->back()->with('error', 'Status CANCELED_SO not found.');
    }

    public function cancelPO(Request $request, $id)
    {
        $po = PurchaseOrder::findOrFail($id);

        $bookingCount = StockReserve::whereIn(
            'ppic_material_check_id',
            PpicMaterialCheck::where('po_id', $po->id)->select('id')
        )->where('status', '!=', 'Cancelled')->count();

        if ($bookingCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "PO tidak dapat di-cancel karena sudah ada {$bookingCount} booking stok (PPIC Material Check), konfirmasi PPIC untuk unbooking PO."
            ], 422);
        }

        $statusCanceled = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_ORDER');
        })->where('code', 'CANCELED_PO')->first();

        if (!$statusCanceled) {
            return response()->json(['success' => false, 'message' => 'Status CANCELED_PO tidak ditemukan.'], 422);
        }

        $po->update(['status_order_id' => $statusCanceled->id]);

        return response()->json(['success' => true, 'message' => 'Purchase Order berhasil di-cancel.']);
    }

    public function searchPo(Request $request)
    {
        $q = $request->get('q', '');
        $pos = PurchaseOrder::where('type', $this->type)
            ->where('po_number', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'po_number']);

        $results = $pos->map(fn($po) => [
            'id'   => $po->id,
            'text' => $po->po_number,
        ]);

        return response()->json(['results' => $results]);
    }

    public function searchCustomers(Request $request)
    {
        $q = $request->get('q', '');
        $customers = Customer::where('nama_customer', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'nama_customer', 'code_cust']);

        $results = $customers->map(fn($c) => [
            'id'   => $c->id,
            'text' => $c->nama_customer . ($c->code_cust ? ' [' . $c->code_cust . ']' : ''),
        ]);

        return response()->json(['results' => $results]);
    }

    public function exportExcel(Request $request)
    {
        $filterType  = $request->get('filter_type');
        $poDateFrom  = $request->get('po_date_from', date('Y-01-01'));
        $poDateTo    = $request->get('po_date_to', date('Y-12-31'));
        $poId        = $request->get('po_number_filter');
        $customerId  = $request->get('customer_filter');

        $from = \Carbon\Carbon::parse($poDateFrom);
        $to   = \Carbon\Carbon::parse($poDateTo);
        if ($from->diffInDays($to) > 365) {
            return back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
        }

        $user = Auth::user();
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();

        $pos = PurchaseOrder::with([
            'items.product',
            'items.uom',
            'customer',
            'brand',
            'category',
            'statusOrder',
        ])
        ->whereBetween('po_date', [$poDateFrom, $poDateTo])
        ->when($poId, fn($q) => $q->where('id', $poId))
        ->when($customerId, fn($q) => $q->where('customer_id', $customerId))
        ->when($activeCompanyId, function ($q) use ($activeCompanyId, $user) {
            if ($activeCompanyId === 'all') {
                if (!$user->hasRole(['Super Admin', 'IT Raycorp'])) {
                    $userCompanies = $user->companies()->pluck('m_company.id')->toArray();
                    if (!empty($userCompanies)) {
                        $q->whereIn('po_source', $userCompanies);
                    }
                }
            } else {
                $q->where('po_source', $activeCompanyId);
            }
        })
        ->orderBy('po_date', 'desc')
        ->get();

        if ($pos->isEmpty()) {
            return back()->with('error', 'Tidak ada data PO pada periode tersebut.');
        }

        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Purchase Order');

        $styles = [
            'header' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cell' => [
                'font' => ['size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellAlt' => [
                'font' => ['size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F7FB']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellRight' => [
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'currency' => ['numberFormat' => ['formatCode' => '#,##0']],
            'summary' => [
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'summaryLabel' => [
                'font' => ['bold' => true, 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'summaryNumber' => [
                'numberFormat' => ['formatCode' => '#,##0'],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ],
        ];

        $hdrCols = [
            'No', 'PO NUMBER', 'PRODUK / DESKRIPSI', 'PO DATE', 'CUSTOMER', 'BRAND',
            'CATEGORY', 'STATUS',
            'NETTO', 'UOM', 'QTY', 'PRICE', 'SUBTOTAL',
            'PPN STATUS', 'PPN', 'GRAND TOTAL',
        ];

        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($pos as $po) {
            $catName = optional($po->category)->name ?? '-';
            $statusName = optional($po->statusOrder)->name ?? '-';
            $custName = optional($po->customer)->nama_customer ?? '-';
            $brandName = optional($po->brand)->brand_name ?? '-';
            $poDate = $po->po_date ? $po->po_date->format('d/m/Y') : '-';

            foreach ($po->items as $i => $item) {
                $useAlt = ($row % 2 == 0);
                $prodName = optional($item->product)->name;
                $desc = $prodName ?? $item->description ?? '-';
                $uomName = optional($item->uom)->name ?? '-';

                $isFirstItem = ($i === 0);
                $ppnStatus   = $po->tax_status ? 'PKP (11%)' : 'Non PKP';
                $ppn         = (float) $po->tax;
                $grandTotal  = (float) $po->grand_total;

                $data = [
                    $isFirstItem ? $no++ : '',
                    $po->po_number ?? '-',
                    $desc,
                    $poDate,
                    $custName,
                    $brandName,
                    $catName,
                    $statusName,
                    (float) $item->netto,
                    $uomName,
                    (float) $item->qty,
                    (float) $item->price_per_qty,
                    (float) $item->price_per_qty * (float) $item->qty,
                    $isFirstItem ? $ppnStatus : '',
                    $isFirstItem ? $ppn : '',
                    $isFirstItem ? $grandTotal : '',
                ];

                foreach ($data as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $hs->setCellValue($cell, $val);
                    $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                }

                // Right-align numeric columns (netto, qty, price, subtotal, ppn, grand total)
                foreach ([9, 11, 12, 13, 15, 16] as $ci) {
                    $col = Coordinate::stringFromColumnIndex($ci);
                    $hs->getStyle($col . $row)->applyFromArray($styles['cellRight']);
                }

                $row++;
            }
        }

        // Auto-size
        foreach (range(1, count($hdrCols)) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $hs->setAutoFilter('A1:' . Coordinate::stringFromColumnIndex(count($hdrCols)) . '1');

        $writer = new Xlsx($spreadsheet);
        $filename = 'purchase_orders_' . date('Ymd') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function getPrice(Request $request)
    {
        $productId = $request->get('product_id');
        $netto = $request->get('netto');
        $qty = $request->get('qty', 1);

        if (!$productId || !$netto) {
            return response()->json(['price' => 0, 'debug' => 'missing params']);
        }

        $nettoFloat = (float) str_replace(',', '.', $netto);

        $variant = ProductVariant::where('product_id', $productId)
            ->whereRaw('ABS(netto - ?) < 0.001', [$nettoFloat])
            ->first();

        if (!$variant) {
            return response()->json(['price' => 0, 'debug' => 'variant not found', 'product_id' => $productId, 'netto' => $netto]);
        }

        $price = Price::where('context_type', ProductVariant::class)
            ->where('context_id', $variant->id)
            ->whereNull('parent_id')
            ->where('status', 'active')
            ->where(function ($q) use ($qty) {
                $q->where(function ($sq) use ($qty) {
                    // Range price: start_qty <= qty <= end_qty
                    $sq->where('start_qty', '<=', $qty)
                       ->where('end_qty', '>=', $qty);
                })->orWhere(function ($sq) {
                    // Default price: start_qty=0 AND end_qty=0 (no range)
                    $sq->where('start_qty', 0)->where('end_qty', 0);
                });
            })
            ->orderBy('start_qty', 'desc')
            ->first();

        return response()->json([
            'price' => $price ? $price->price : 0,
            'debug' => $price ? 'found' : 'no price range for qty ' . $qty,
        ]);
    }
}
