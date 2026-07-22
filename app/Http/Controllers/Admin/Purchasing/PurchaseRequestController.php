<?php

namespace App\Http\Controllers\Admin\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PurchaseRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view purchase requests'), 403);

        if ($request->ajax()) {

            if ($request->has('get_counts')) {
                return response()->json($this->getItemStatusCounts());
            }

            // Query per ITEM, bukan per header PR
            $query = \App\Models\PurchaseRequestItem::with([
                    'purchaseRequest.requester',
                    'uom',
                    'approvedBy',
                    'warehouseChecker',
                    'supplier',
                    'packagingType.product.brand',
                    'packagingType.uom',
                    'packagingType.supplier',
                ])
                ->join('t_purchase_request', 't_purchase_request.id', '=', 't_purchase_request_item.purchase_request_id')
                ->select('t_purchase_request_item.*')
                ->orderBy('t_purchase_request_item.created_at', 'desc');

            // Filter visibility: view all vs milik sendiri + pernah di gudang
            if (!auth()->user()->can('view all purchase requests')) {
                if (auth()->user()->can('warehouse check purchase requests')) {
                    // Warehouse: lihat PR sendiri + semua item yg pernah/sedang di gudang
                    $query->where(function ($q) {
                        $q->where('t_purchase_request.requester_id', auth()->id())
                          ->orWhereNotNull('t_purchase_request_item.warehouse_status');
                    });
                } else {
                    // Non-warehouse tanpa view all: hanya PR sendiri
                    $query->where('t_purchase_request.requester_id', auth()->id());
                }
            }

            // Filter status item
            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('t_purchase_request_item.item_status', $request->status);
            }

            // Filter warehouse status
            if ($request->filled('warehouse_status') && $request->warehouse_status !== 'all') {
                $query->where('t_purchase_request_item.warehouse_status', $request->warehouse_status);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', function ($row) {
                    if ($row->item_status === 'Pending') {
                        return '<input type="checkbox" class="item-checkbox" value="' . $row->id . '">';
                    }
                    return '';
                })
                ->filter(function ($q) use ($request) {
                    if ($request->filled('search') && $request->search['value'] !== '') {
                        $s = $request->search['value'];
                        $sl = strtolower($s);

                        // Map label jenis ke nilai DB
                        $typeMap = [
                            'bahan baku'  => 'INGREDIENT',
                            'ingredient'  => 'INGREDIENT',
                            'kemasan'     => 'PACKAGING',
                            'packaging'   => 'PACKAGING',
                            'lainnya'     => 'OTHER',
                            'other'       => 'OTHER',
                        ];
                        $mappedType = $typeMap[$sl] ?? null;

                        // Map label status item ke nilai DB
                        $statusMap = [
                            'pending'    => 'Pending',
                            'disetujui'  => 'Approved',
                            'approved'   => 'Approved',
                            'sebagian'   => 'Partial',
                            'partial'    => 'Partial',
                            'ditolak'    => 'Rejected',
                            'rejected'   => 'Rejected',
                            'hold'       => 'Hold',
                            'tunda'      => 'Hold',
                        ];
                        $mappedStatus = $statusMap[$sl] ?? null;

                        // Map label status ke nilai DB
                        $statusMap = [
                            'pending'    => 'Pending',
                            'disetujui'  => 'Approved',
                            'approved'   => 'Approved',
                            'sebagian'   => 'Partial',
                            'partial'    => 'Partial',
                            'ditolak'    => 'Rejected',
                            'rejected'   => 'Rejected',
                            'hold'       => 'Hold',
                            'ditunda'    => 'Hold',
                        ];
                        $mappedStatus = $statusMap[$sl] ?? null;

                        // Coba parse tanggal dari input (format d/m/Y atau Y-m-d)
                        $dateSearch = null;
                        try {
                            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $s)) {
                                $dateSearch = \Carbon\Carbon::createFromFormat('d/m/Y', $s)->format('Y-m-d');
                            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
                                $dateSearch = $s;
                            }
                        } catch (\Exception $e) {}

                        // Cek apakah search mengandung kata "hari" → cari berdasarkan range required_date
                        $daysSearch = null;
                        if (preg_match('/(\d+)\s*hari/', $sl, $m)) {
                            $daysSearch = (int) $m[1];
                        }

                        $q->where(function ($sub) use ($s, $mappedType, $mappedStatus, $dateSearch, $daysSearch) {
                            $sub->where('t_purchase_request_item.item_name', 'like', "%{$s}%")
                                ->orWhere('t_purchase_request_item.note', 'like', "%{$s}%")
                                ->orWhereHas('purchaseRequest', fn($r) =>
                                    $r->where('request_number', 'like', "%{$s}%")
                                      ->orWhereHas('requester', fn($u) => $u->where('name', 'like', "%{$s}%"))
                                );

                            // Filter jenis barang
                            if ($mappedType) {
                                $sub->orWhere('t_purchase_request_item.item_type', $mappedType);
                            }

                            // Filter status item
                            if ($mappedStatus) {
                                $sub->orWhere('t_purchase_request_item.item_status', $mappedStatus);
                            }

                            // Filter tanggal dibutuhkan
                            if ($dateSearch) {
                                $sub->orWhereDate('t_purchase_request_item.required_date', $dateSearch);
                            }

                            // Filter "X hari lagi" → cari required_date dalam X hari ke depan
                            if ($daysSearch !== null) {
                                $from = now()->startOfDay();
                                $to   = now()->startOfDay()->addDays($daysSearch);
                                $sub->orWhereBetween('t_purchase_request_item.required_date', [$from, $to]);
                            }

                            // Filter "terlambat" → required_date sudah lewat
                            if (str_contains(strtolower($s), 'terlambat')) {
                                $sub->orWhere('t_purchase_request_item.required_date', '<', now()->startOfDay());
                            }

                            // Filter "hari ini"
                            if (str_contains(strtolower($s), 'hari ini')) {
                                $sub->orWhereDate('t_purchase_request_item.required_date', today());
                            }
                        });
                    }
                }, true)
                ->addColumn('pr_info', function ($row) {
                    $pr  = $row->purchaseRequest;
                    $req = $pr?->requester?->name ?? '-';
                    $html  = '<strong>' . ($pr?->request_number ?? '-') . '</strong>';
                    $html .= '<br><small class="text-muted"><i class="fa fa-user"></i> ' . e($req) . '</small>';
                    $html .= '<br><small class="text-muted"><i class="fa fa-calendar"></i> ' . ($pr?->request_date?->format('d/m/Y') ?? '-') . '</small>';
                    if (!empty($pr?->note)) {
                        $note = e($pr->note);
                        if (strlen($pr->note) > 60) {
                            $short = e(substr($pr->note, 0, 60));
                            $html .= '<br><small class="text-info" style="font-style:italic">'
                                . '<i class="fa fa-sticky-note-o"></i> '
                                . '<span class="note-short">' . $short . '... <a href="javascript:void(0)" class="toggle-note text-primary" style="font-style:normal">lihat</a></span>'
                                . '<span class="note-full" style="display:none">' . $note . ' <a href="javascript:void(0)" class="toggle-note text-primary" style="font-style:normal">tutup</a></span>'
                                . '</small>';
                        } else {
                            $html .= '<br><small class="text-info" style="font-style:italic"><i class="fa fa-sticky-note-o"></i> ' . $note . '</small>';
                        }
                    }
                    return $html;
                })
                ->addColumn('item_info', function ($row) {
                    $typeMap = ['INGREDIENT' => ['label' => 'Bahan Baku', 'color' => 'info'], 'PACKAGING' => ['label' => 'Kemasan', 'color' => 'primary'], 'OTHER' => ['label' => 'Lainnya', 'color' => 'default']];
                    $t    = $typeMap[$row->item_type] ?? ['label' => $row->item_type, 'color' => 'default'];
                    $html = '<span class="label label-' . $t['color'] . '">' . $t['label'] . '</span> ';
                    $displayName = $row->item_name;
                    if ($row->item_type === 'PACKAGING' && $row->packagingType) {
                        $displayName = \App\Models\PackagingType::formatDisplayName($row->packagingType);
                    }
                    $html .= '<strong>' . e($displayName ?? '-') . '</strong>';
                    
                    // Tampilkan supplier jika ada
                    if ($row->supplier) {
                        $supplierDisplay = $row->supplier->prefix 
                            ? e($row->supplier->prefix . ' ' . $row->supplier->supplier_name)
                            : e($row->supplier->supplier_name);
                        $html .= '<br><small class="text-primary"><i class="fa fa-truck"></i> <strong>Supplier:</strong> ' . $supplierDisplay . '</small>';
                    }
                    
                    if ($row->required_date) {
                        $diff = now()->startOfDay()->diffInDays($row->required_date, false);
                        if ($diff <= 3) {
                            $urgentLabel = $diff < 0 ? 'Terlambat ' . abs($diff) . ' hari' : ($diff === 0 ? 'Hari ini' : $diff . ' hari lagi');
                            $html .= '<br><small class="text-danger"><i class="fa fa-exclamation-circle"></i> ' . $urgentLabel . '</small>';
                        } else {
                            $html .= '<br><small class="text-muted"><i class="fa fa-calendar"></i> Dibutuhkan: ' . $row->required_date->format('d/m/Y') . '</small>';
                        }
                    }
                    return $html;
                })
                ->addColumn('qty_info', function ($row) {
                    $qty = rtrim(rtrim(number_format($row->quantity, 4, ',', '.'), '0'), ',');
                    $html = $qty . ' ' . ($row->uom?->symbol ?? '');
                    if ($row->qty_approved !== null) {
                        $qtyAcc = rtrim(rtrim(number_format($row->qty_approved, 4, ',', '.'), '0'), ',');
                        $html .= '<br><small class="text-success"><i class="fa fa-check"></i> Acc: ' . $qtyAcc . '</small>';
                    }
                    return $html;
                })
                ->addColumn('status_badge', function ($row) {
                    $map = [
                        'Pending'  => ['label' => 'Pending',   'color' => 'default'],
                        'Approved' => ['label' => 'Disetujui', 'color' => 'success'],
                        'Partial'  => ['label' => 'Sebagian',  'color' => 'warning'],
                        'Rejected' => ['label' => 'Ditolak',   'color' => 'danger'],
                        'Hold'     => ['label' => 'Hold',       'color' => 'info'],
                    ];
                    $s    = $map[$row->item_status ?? 'Pending'] ?? ['label' => 'Pending', 'color' => 'default'];
                    $html = '<span class="badge badge-' . $s['color'] . '">' . $s['label'] . '</span>';
                    // Catatan per item
                    if ($row->note) {
                        $note = e($row->note);
                        if (strlen($row->note) > 60) {
                            $short = e(substr($row->note, 0, 60));
                            $html .= '<br><small class="text-muted" style="font-style:italic">'
                                . '<i class="fa fa-comment-o"></i> '
                                . '<span class="note-short">' . $short . '... <a href="javascript:void(0)" class="toggle-note text-primary" style="font-style:normal">lihat</a></span>'
                                . '<span class="note-full" style="display:none">' . $note . ' <a href="javascript:void(0)" class="toggle-note text-primary" style="font-style:normal">tutup</a></span>'
                                . '</small>';
                        } else {
                            $html .= '<br><small class="text-muted" style="font-style:italic"><i class="fa fa-comment-o"></i> ' . $note . '</small>';
                        }
                    }
                    // Catatan approval
                    if ($row->approval_note) {
                        $note = e($row->approval_note);
                        if (strlen($row->approval_note) > 60) {
                            $short = e(substr($row->approval_note, 0, 60));
                            $html .= '<br><small class="text-warning">'
                                . '<i class="fa fa-check-square-o"></i> '
                                . '<span class="note-short">' . $short . '... <a href="javascript:void(0)" class="toggle-note text-primary" style="font-style:normal">lihat</a></span>'
                                . '<span class="note-full" style="display:none">' . $note . ' <a href="javascript:void(0)" class="toggle-note text-primary" style="font-style:normal">tutup</a></span>'
                                . '</small>';
                        } else {
                            $html .= '<br><small class="text-warning"><i class="fa fa-check-square-o"></i> ' . $note . '</small>';
                        }
                    }
                    return $html;
                })
                ->addColumn('warehouse_status_badge', function ($row) {
                    $map = [
                        'Pending'     => ['label' => 'Masih Di Cek Oleh Gudang', 'color' => 'default'],
                        'Available'   => ['label' => 'Tersedia',       'color' => 'success'],
                        'Unavailable' => ['label' => 'Tidak Tersedia', 'color' => 'danger'],
                        'Skipped'     => ['label' => 'Melewati Gudang', 'color' => 'info'],
                    ];
                    $s = $map[$row->warehouse_status ?? 'Pending'] ?? ['label' => 'Pending', 'color' => 'default'];
                    $html = '<span class="badge badge-' . $s['color'] . '">' . $s['label'] . '</span>';
                    if ($row->warehouse_note) {
                        $html .= '<br><small class="text-muted" style="font-style:italic"><i class="fa fa-comment-o"></i> ' . e($row->warehouse_note) . '</small>';
                    }
                    if ($row->warehouseChecker) {
                        $html .= '<br><small class="text-muted"><i class="fa fa-user"></i> ' . e($row->warehouseChecker->name) . '</small>';
                    }
                    return $html;
                })
                ->addColumn('action', function ($row) {
                    $user = auth()->user();
                    $btn  = '';

                    // Tombol Edit item (untuk pemohon)
                    if ($user->can('edit purchase requests') && $row->purchaseRequest?->stage === 'warehouse') {
                        $btn .= '<button type="button" class="btn btn-info btn-xs btn-edit-item"
                            data-id="' . $row->id . '"
                            data-name="' . e($row->item_name) . '"
                            data-type="' . $row->item_type . '"
                            data-item-id="' . ($row->item_id ?? '') . '"
                            data-supplier-id="' . ($row->supplier_id ?? '') . '"
                            data-supplier-name="' . e($row->supplier?->supplier_name ?? '') . '"
                            data-qty="' . rtrim(rtrim(number_format($row->quantity, 4, '.', ''), '0'), '.') . '"
                            data-uom-id="' . $row->uom_id . '"
                            data-required-date="' . ($row->required_date?->format('Y-m-d') ?? '') . '"
                            data-note="' . e($row->note ?? '') . '"
                            style="margin-right:2px">
                            <i class="fa fa-edit"></i>
                        </button>';
                    }

                    // Tombol Hapus item
                    if ($user->can('delete purchase requests') && $row->purchaseRequest?->stage === 'warehouse') {
                        $btn .= '<button type="button" class="btn btn-danger btn-xs btn-delete-item"
                            data-id="' . $row->id . '"
                            data-name="' . e($row->item_name) . '"
                            style="margin-right:2px">
                            <i class="fa fa-trash"></i>
                        </button>';
                    }

                    // Tombol Cek Gudang
                    if ($user->can('warehouse check purchase requests') && $row->warehouse_status === 'Pending' && $row->purchaseRequest?->stage === 'warehouse') {
                        $btn .= '<button type="button" class="btn btn-primary btn-xs btn-warehouse-check"
                            data-id="' . $row->id . '"
                            data-name="' . e($row->item_name) . '"
                            data-stage="' . $row->purchaseRequest->stage . '"
                            title="Cek ketersediaan di gudang">
                            <i class="fa fa-cubes"></i> Cek Gudang
                        </button>';
                    }

                    // Tombol Review (untuk purchasing) — item yg Unavailable atau langsung (Skipped)
                    if ($user->can('approve purchase requests') && in_array($row->warehouse_status, ['Unavailable', 'Skipped']) && $row->purchaseRequest?->stage === 'purchasing') {
                        $btn .= '<button type="button" class="btn btn-warning btn-xs btn-review"
                            data-id="' . $row->id . '"
                            data-name="' . e($row->item_name) . '"
                            data-status="' . ($row->item_status ?? 'Pending') . '"
                            data-qty="' . rtrim(rtrim(number_format($row->quantity, 4, '.', ''), '0'), '.') . '"
                            data-qty-approved="' . ($row->qty_approved !== null ? rtrim(rtrim(number_format($row->qty_approved, 4, '.', ''), '0'), '.') : '') . '"
                            data-note="' . e($row->approval_note ?? '') . '"
                            title="Klik untuk review item ini">
                            <i class="fa fa-check-square-o"></i> Review
                        </button>';
                    }

                    return $btn ?: '<span class="text-muted">-</span>';
                })
                ->rawColumns(['checkbox', 'pr_info', 'item_info', 'qty_info', 'status_badge', 'warehouse_status_badge', 'action'])
                ->make(true);
        }

        $base = $this->baseItemQuery();
        $whCounts = [
            'all'         => (clone $base)->count(),
            'Pending'     => (clone $base)->where('t_purchase_request_item.warehouse_status', 'Pending')->count(),
            'Unavailable' => (clone $base)->where('t_purchase_request_item.warehouse_status', 'Unavailable')->count(),
            'Available'   => (clone $base)->where('t_purchase_request_item.warehouse_status', 'Available')->count(),
            'Skipped'     => (clone $base)->where('t_purchase_request_item.warehouse_status', 'Skipped')->count(),
        ];

        return view('pages.admin.purchasing.purchase_request.index', [
            'page'         => 'Permintaan Pembelian',
            'statusCounts' => $this->getItemStatusCounts(),
            'totalCount'   => $this->baseItemQuery()->count(),
            'whCounts'     => $whCounts,
            'uoms'         => \App\Models\Uom::orderBy('name')->get(),
            'suppliers'    => \App\Models\Supplier::orderBy('supplier_name')->get(),
        ]);
    }

    private function getItemStatusCounts(): array
    {
        $base = $this->baseItemQuery();
        return [
            'Pending'  => (clone $base)->where('item_status', 'Pending')->count(),
            'Approved' => (clone $base)->where('item_status', 'Approved')->count(),
            'Partial'  => (clone $base)->where('item_status', 'Partial')->count(),
            'Rejected' => (clone $base)->where('item_status', 'Rejected')->count(),
            'Hold'     => (clone $base)->where('item_status', 'Hold')->count(),
        ];
    }

    private function baseItemQuery()
    {
        $q = \App\Models\PurchaseRequestItem::query()
            ->join('t_purchase_request', 't_purchase_request.id', '=', 't_purchase_request_item.purchase_request_id')
            ->select('t_purchase_request_item.*');
        $user = auth()->user();
        if (!$user->can('view all purchase requests')) {
            if ($user->can('warehouse check purchase requests')) {
                // Warehouse: lihat PR sendiri + semua item yg pernah/sedang di gudang
                $q->where(function ($q) {
                    $q->where('t_purchase_request.requester_id', auth()->id())
                      ->orWhereNotNull('t_purchase_request_item.warehouse_status');
                });
            } else {
                $q->where('t_purchase_request.requester_id', auth()->id());
            }
        }
        return $q;
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create purchase requests'), 403);

        $uoms = Uom::orderBy('name')->get();
        $suppliers = \App\Models\Supplier::orderBy('supplier_name')->get();
        return view('pages.admin.purchasing.purchase_request.create', [
            'page' => 'Buat Permintaan Pembelian',
            'uoms' => $uoms,
            'suppliers' => $suppliers,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create purchase requests'), 403);

        $request->validate([
            'request_date'         => 'required|date',
            'submission_type'      => 'required|in:warehouse,purchasing',
            'note'                 => 'nullable|string',
            'items'                => 'required|array|min:1',
            'items.*.item_type'    => 'required|string|max:50',
            'items.*.item_name'    => 'nullable|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.0001',
            'items.*.uom_id'       => 'required|exists:m_uom,id',
            'items.*.supplier_id'  => 'nullable|exists:m_supplier,id',
            'items.*.required_date'=> 'nullable|date',
            'items.*.note'         => 'nullable|string',
        ]);

        $stage = $request->submission_type === 'purchasing' ? 'purchasing' : 'warehouse';

        $pr = null;

        DB::transaction(function () use ($request, $stage, &$pr) {
            $pr = PurchaseRequest::create([
                'request_number' => $this->generateRequestNumber(),
                'request_date'   => $request->request_date,
                'requester_id'   => Auth::id(),
                'note'           => $request->note,
                'stage'          => $stage,
            ]);

            foreach ($request->items as $item) {
                $itemModel = match($item['item_type'] ?? '') {
                    'INGREDIENT' => 'IngredientsTechnical',
                    'PACKAGING'  => 'PackagingType',
                    default      => null,
                };
                $pr->items()->create([
                    'item_type'        => $item['item_type'],
                    'item_model'       => $itemModel,
                    'item_id'          => $item['item_id'] ?? null,
                    'item_name'        => $item['item_name'] ?? null,
                    'supplier_id'      => $item['supplier_id'] ?? null,
                    'quantity'         => $item['quantity'],
                    'uom_id'           => $item['uom_id'],
                    'required_date'    => $item['required_date'] ?? null,
                    'note'             => $item['note'] ?? null,
                    'warehouse_status' => $stage === 'purchasing' ? 'Skipped' : 'Pending',
                ]);
            }
        });

        if ($pr) {
            if ($stage === 'warehouse') {
                $whDiv = \App\Models\Division::where('code_div', 'WH')->orWhere('code_div', 'GDG')->first();
                if ($whDiv) {
                    $totalItems = count($request->items);
                    \App\Models\Notification::create([
                        'title'          => 'Purchase Request Baru — Perlu Cek Gudang',
                        'message'        => Auth::user()->name . ' membuat PR baru <strong>' . $pr->request_number . '</strong> dengan <strong>' . $totalItems . ' item</strong>. Silakan cek ketersediaan barang di gudang.',
                        'type'           => 'info',
                        'redirect_url'   => route('purchase-requests.index'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $whDiv->id,
                    ]);
                }
            } else {
                $purchasingDiv = \App\Models\Division::where('code_div', 'PCR')->orWhere('code_div', 'PCH')->first();
                if ($purchasingDiv) {
                    $totalItems = count($request->items);
                    \App\Models\Notification::create([
                        'title'          => 'Purchase Request Baru — Perlu Review',
                        'message'        => Auth::user()->name . ' membuat PR baru <strong>' . $pr->request_number . '</strong> dengan <strong>' . $totalItems . ' item</strong>. Silakan review.',
                        'type'           => 'info',
                        'redirect_url'   => route('purchase-requests.index'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $purchasingDiv->id,
                    ]);
                }
            }
        }

        return response()->json(['redirect' => route('purchase-requests.index')]);
    }

    public function show(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('view purchase requests'), 403);

        $purchaseRequest->load(['requester', 'items.uom', 'items.packagingType.product.brand', 'items.packagingType.uom', 'items.packagingType.supplier']);
        return view('pages.admin.purchasing.purchase_request.show', [
            'page'            => 'Detail Permintaan Pembelian',
            'purchaseRequest' => $purchaseRequest,
        ]);
    }

    public function edit(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('edit purchase requests'), 403);

        $uoms = Uom::orderBy('name')->get();
        $suppliers = \App\Models\Supplier::orderBy('supplier_name')->get();
        $purchaseRequest->load(['items.uom', 'items.supplier', 'items.packagingType.product.brand', 'items.packagingType.uom', 'items.packagingType.supplier']);

        $itemsData = $purchaseRequest->items->map(function ($i) {
            $name = $i->item_name;
            if ($i->item_type === 'PACKAGING' && $i->packagingType) {
                $name = \App\Models\PackagingType::formatDisplayName($i->packagingType);
            }
            return [
                'item_type'     => $i->item_type,
                'item_id'       => $i->item_id,
                'item_name'     => $name,
                'supplier_id'   => $i->supplier_id,
                'supplier_name' => $i->supplier?->supplier_name,
                'quantity'      => rtrim(rtrim(number_format($i->quantity, 4, '.', ''), '0'), '.'),
                'uom_id'        => $i->uom_id,
                'required_date' => $i->required_date ? $i->required_date->format('Y-m-d') : null,
                'note'          => $i->note,
            ];
        })->values()->toArray();

        return view('pages.admin.purchasing.purchase_request.edit', [
            'page'            => 'Edit Permintaan Pembelian',
            'purchaseRequest' => $purchaseRequest,
            'uoms'            => $uoms,
            'suppliers'       => $suppliers,
            'itemsData'       => $itemsData,
        ]);
    }

    public function update(Request $request, PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('edit purchase requests'), 403);

        $request->validate([
            'request_date'         => 'required|date',
            'submission_type'      => 'required|in:warehouse,purchasing',
            'note'                 => 'nullable|string',
            'items'                => 'required|array|min:1',
            'items.*.item_type'    => 'required|string|max:50',
            'items.*.item_name'    => 'nullable|string|max:255',
            'items.*.quantity'     => 'required|numeric|min:0.0001',
            'items.*.uom_id'       => 'required|exists:m_uom,id',
            'items.*.supplier_id'  => 'nullable|exists:m_supplier,id',
            'items.*.required_date'=> 'nullable|date',
            'items.*.note'         => 'nullable|string',
        ]);

        $stage = $request->submission_type === 'purchasing' ? 'purchasing' : 'warehouse';

        DB::transaction(function () use ($request, $stage, $purchaseRequest) {
            $purchaseRequest->update([
                'request_date' => $request->request_date,
                'note'         => $request->note,
                'stage'        => $stage,
            ]);

            $purchaseRequest->items()->delete();

            foreach ($request->items as $item) {
                $itemModel = match($item['item_type'] ?? '') {
                    'INGREDIENT' => 'IngredientsTechnical',
                    'PACKAGING'  => 'PackagingType',
                    default      => null,
                };
                $purchaseRequest->items()->create([
                    'item_type'        => $item['item_type'],
                    'item_model'       => $itemModel,
                    'item_id'          => $item['item_id'] ?? null,
                    'item_name'        => $item['item_name'] ?? null,
                    'supplier_id'      => $item['supplier_id'] ?? null,
                    'quantity'         => $item['quantity'],
                    'uom_id'           => $item['uom_id'],
                    'required_date'    => $item['required_date'] ?? null,
                    'note'             => $item['note'] ?? null,
                    'warehouse_status' => $stage === 'purchasing' ? 'Skipped' : 'Pending',
                ]);
            }
        });

        return response()->json(['redirect' => route('purchase-requests.show', $purchaseRequest->id)]);
    }

    public function destroy(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('delete purchase requests'), 403);
        $purchaseRequest->delete();
        return response()->json(['success' => true, 'message' => 'Permintaan Pembelian berhasil dihapus.']);
    }

    public function submit(PurchaseRequest $purchaseRequest)
    {
        return response()->json(['message' => 'Submit tidak diperlukan lagi.'], 410);
    }

    public function approve(PurchaseRequest $purchaseRequest)
    {
        return response()->json(['message' => 'Approve per header tidak diperlukan lagi.'], 410);
    }

    public function reject(Request $request, PurchaseRequest $purchaseRequest)
    {
        return response()->json(['message' => 'Reject per header tidak diperlukan lagi.'], 410);
    }

    public function destroyItem(\App\Models\PurchaseRequestItem $item)
    {
        abort_unless(auth()->user()->can('delete purchase requests'), 403);
        $item->delete();
        return response()->json(['success' => true, 'message' => 'Item berhasil dihapus.']);
    }

    public function updateItem(Request $request, \App\Models\PurchaseRequestItem $item)
    {
        abort_unless(auth()->user()->can('edit purchase requests'), 403);

        $request->validate([
            'item_name'     => 'required|string|max:255',
            'item_type'     => 'required|in:INGREDIENT,PACKAGING,OTHER',
            'quantity'      => 'required|numeric|min:0.0001',
            'uom_id'        => 'required|exists:m_uom,id',
            'supplier_id'   => 'nullable|exists:m_supplier,id',
            'required_date' => 'nullable|date',
            'note'          => 'nullable|string|max:500',
        ]);

        $item->update([
            'item_name'     => $request->item_name,
            'item_type'     => $request->item_type,
            'quantity'      => $request->quantity,
            'uom_id'        => $request->uom_id,
            'supplier_id'   => $request->supplier_id,
            'required_date' => $request->required_date,
            'note'          => $request->note,
        ]);

        return response()->json(['success' => true, 'message' => 'Item berhasil diupdate.']);
    }

    public function warehouseCheckItem(Request $request, \App\Models\PurchaseRequestItem $item)
    {
        abort_unless(auth()->user()->can('warehouse check purchase requests'), 403);

        $request->validate([
            'warehouse_status' => 'required|in:Available,Unavailable',
            'warehouse_note'   => 'nullable|string|max:500',
        ]);

        $pr = $item->purchaseRequest;

        DB::transaction(function () use ($request, $item, $pr) {
            $item->update([
                'warehouse_status'    => $request->warehouse_status,
                'warehouse_note'      => $request->warehouse_note,
                'warehouse_checked_by' => Auth::id(),
                'warehouse_checked_at' => now(),
            ]);

            // Cek apakah semua item sudah dicek gudang
            $pendingItems = $pr->items()->where('warehouse_status', 'Pending')->count();
            $allAvailable = $pr->items()->where('warehouse_status', 'Available')->count() === $pr->items()->count();

            if ($pendingItems === 0) {
                if ($allAvailable) {
                    // Semua tersedia → selesai
                    $pr->update(['stage' => 'completed']);
                } else {
                    // Ada yg tidak tersedia → lanjut ke purchasing
                    $pr->update(['stage' => 'purchasing']);
                }
            }
        });

        // Notifikasi
        if ($request->warehouse_status === 'Available') {
            $msg = 'Item <strong>' . ($item->item_name ?? '-') . '</strong> tersedia di gudang.';
        } else {
            $msg = 'Item <strong>' . ($item->item_name ?? '-') . '</strong> tidak tersedia, diteruskan ke Purchasing.';
            // Notif ke Purchasing
            $purDiv = \App\Models\Division::where('code_div', 'PCR')->orWhere('code_div', 'PCH')->first();
            if ($purDiv) {
                \App\Models\Notification::create([
                    'title'        => 'PR Diteruskan ke Purchasing',
                    'message'      => 'PR <strong>' . ($pr?->request_number ?? '-') . '</strong> diteruskan ke Purchasing karena ada item tidak tersedia di gudang.',
                    'type'         => 'info',
                    'redirect_url' => route('purchase-requests.index'),
                    'from_user_id' => Auth::id(),
                    'to_division_id' => $purDiv->id,
                ]);
            }
        }

        if ($pr && $pr->requester_id && $pr->requester_id !== auth()->id()) {
            \App\Models\Notification::create([
                'title'        => 'Item PR Dicek Gudang',
                'message'      => $msg,
                'type'         => 'info',
                'redirect_url' => route('purchase-requests.index'),
                'from_user_id' => Auth::id(),
                'to_user_id'   => $pr->requester_id,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Pengecekan gudang berhasil disimpan.']);
    }

    public function reviewSingleItem(Request $request, \App\Models\PurchaseRequestItem $item)
    {
        abort_unless(auth()->user()->can('approve purchase requests'), 403);

        $request->validate([
            'item_status'   => 'required|in:Approved,Partial,Rejected,Hold,Pending',
            'qty_approved'  => 'nullable|numeric|min:0',
            'approval_note' => 'nullable|string|max:500',
        ]);

        $item->update([
            'item_status'   => $request->item_status,
            'qty_approved'  => in_array($request->item_status, ['Approved', 'Partial'])
                                ? ($request->qty_approved ?? $item->quantity)
                                : null,
            'approval_note' => $request->approval_note,
            'approved_by'   => auth()->id(),
            'approved_at'   => now(),
        ]);

        // Notify PR requester
        $pr = $item->purchaseRequest;
        if ($pr && $pr->requester_id && $pr->requester_id !== auth()->id()) {
            \App\Models\Notification::create([
                'title'        => 'Item PR Telah Direview',
                'message'      => Auth::user()->name . ' mereview item <strong>' . ($item->item_name ?? '-') . '</strong> pada PR ' . $pr->request_number . ' dengan status <strong>' . $request->item_status . '</strong>.',
                'type'         => $request->item_status === 'Rejected' ? 'danger' : 'info',
                'redirect_url' => route('purchase-requests.index'),
                'from_user_id' => Auth::id(),
                'to_user_id'   => $pr->requester_id,
            ]);
        }

        // Jika semua item Unavailable/Skipped sudah direview, stage = completed
        if ($pr && $pr->stage === 'purchasing') {
            $unreviewed = $pr->items()->whereIn('warehouse_status', ['Unavailable', 'Skipped'])->where('item_status', 'Pending')->count();
            if ($unreviewed === 0) {
                $pr->update(['stage' => 'completed']);
            }
        }

        return response()->json(['success' => true, 'message' => 'Review item berhasil disimpan.']);
    }

    public function reviewItems(Request $request, PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('approve purchase requests'), 403);

        $request->validate([
            'items'                => 'required|array',
            'items.*.id'           => 'required|exists:t_purchase_request_item,id',
            'items.*.item_status'  => 'required|in:Approved,Partial,Rejected,Hold,Pending',
            'items.*.qty_approved' => 'nullable|numeric|min:0',
            'items.*.approval_note'=> 'nullable|string|max:500',
        ]);

        $reviewedItems = [];
        foreach ($request->items as $itemData) {
            $item = $purchaseRequest->items()->findOrFail($itemData['id']);
            $item->update([
                'item_status'   => $itemData['item_status'],
                'qty_approved'  => in_array($itemData['item_status'], ['Approved', 'Partial'])
                                    ? ($itemData['qty_approved'] ?? $item->quantity)
                                    : null,
                'approval_note' => $itemData['approval_note'] ?? null,
                'approved_by'   => auth()->id(),
                'approved_at'   => now(),
            ]);
            $reviewedItems[] = $item->item_name . ' (' . $itemData['item_status'] . ')';
        }

        // Notify PR requester
        if ($purchaseRequest->requester_id && $purchaseRequest->requester_id !== auth()->id()) {
            \App\Models\Notification::create([
                'title'        => 'PR Telah Direview',
                'message'      => Auth::user()->name . ' mereview <strong>' . count($request->items) . ' item</strong> pada PR ' . $purchaseRequest->request_number . ': ' . implode(', ', $reviewedItems) . '.',
                'type'         => 'info',
                'redirect_url' => route('purchase-requests.index'),
                'from_user_id' => Auth::id(),
                'to_user_id'   => $purchaseRequest->requester_id,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Review item berhasil disimpan.']);
    }

    public function itemsDetail(PurchaseRequest $purchaseRequest)
    {
        abort_unless(auth()->user()->can('view purchase requests'), 403);
        $purchaseRequest->load(['items.uom', 'items.packagingType.product.brand', 'items.packagingType.uom', 'items.packagingType.supplier']);

        $statusMap = [
            'Pending'  => ['label' => 'Pending',  'color' => 'default'],
            'Approved' => ['label' => 'Disetujui','color' => 'success'],
            'Partial'  => ['label' => 'Partial',  'color' => 'warning'],
            'Rejected' => ['label' => 'Ditolak',  'color' => 'danger'],
            'Hold'     => ['label' => 'Hold',      'color' => 'purple'],
        ];

        return view('pages.admin.purchasing.purchase_request._items_detail', compact('purchaseRequest', 'statusMap'));
    }

    public function searchItems(Request $request)
    {
        $type = $request->input('type');
        $q    = $request->input('q') ?? '';
 
        if ($type === 'INGREDIENT') {
            $items = \App\Models\IngredientsTechnical::with('supplier')
                ->where('ingredient_name', 'like', "%{$q}%")
                ->limit(30)
                ->get()
                ->map(fn($i) => [
                    'id'            => $i->id,
                    'text'          => $i->ingredient_name,
                    'supplier_name' => $i->supplier?->supplier_name ?? '',
                ]);
            return response()->json(['results' => $items]);
        }

        if ($type === 'PACKAGING') {
            $result = \App\Models\PackagingType::search($q, ['limit' => 30]);
            return response()->json($result);
        }

        return response()->json(['results' => []]);
    }

    public function reviewSelectedItems(Request $request)
    {
        abort_unless(auth()->user()->can('approve purchase requests'), 403);

        $request->validate([
            'items'              => 'required|array',
            'items.*.id'         => 'required|exists:t_purchase_request_item,id',
            'items.*.supplier_id' => 'nullable|exists:m_supplier,id',
            'items.*.quantity'   => 'nullable|numeric|min:0.0001',
            'item_status'        => 'required|in:Approved,Partial,Rejected,Hold,Pending',
            'qty_approved'       => 'nullable|numeric|min:0',
            'approval_note'      => 'nullable|string|max:500',
        ]);

        $canEdit = auth()->user()->can('edit purchase requests');
        $ids = collect($request->items)->pluck('id');
        $items = PurchaseRequestItem::with('purchaseRequest.requester')
            ->whereIn('id', $ids)
            ->get();

        foreach ($items as $item) {
            $itemData = collect($request->items)->firstWhere('id', (string) $item->id);

            $update = [
                'item_status'   => $request->item_status,
                'qty_approved'  => in_array($request->item_status, ['Approved', 'Partial'])
                                    ? ($request->qty_approved ?? $item->quantity)
                                    : null,
                'approval_note' => $request->approval_note,
                'approved_by'   => auth()->id(),
                'approved_at'   => now(),
            ];

            // Update supplier & quantity if user has edit permission and data provided
            if ($canEdit && $itemData) {
                if (!empty($itemData['supplier_id'])) {
                    $update['supplier_id'] = $itemData['supplier_id'];
                }
                if (!empty($itemData['quantity'])) {
                    $update['quantity'] = $itemData['quantity'];
                }
            }

            $item->update($update);

            // Notify each item's PR requester
            $pr = $item->purchaseRequest;
            if ($pr && $pr->requester_id && $pr->requester_id !== auth()->id()) {
                \App\Models\Notification::create([
                    'title'        => 'Item PR Telah Direview',
                    'message'      => Auth::user()->name . ' mereview item <strong>' . ($item->item_name ?? '-') . '</strong> pada PR ' . $pr->request_number . ' dengan status <strong>' . $request->item_status . '</strong>.',
                    'type'         => $request->item_status === 'Rejected' ? 'danger' : 'info',
                    'redirect_url' => route('purchase-requests.index'),
                    'from_user_id' => Auth::id(),
                    'to_user_id'   => $pr->requester_id,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => count($items) . ' item berhasil direview dengan status ' . $request->item_status . '.',
        ]);
    }

    public function getSelectedItemDetails(Request $request)
    {
        abort_unless(auth()->user()->can('approve purchase requests'), 403);

        $request->validate([
            'item_ids'   => 'required|array',
            'item_ids.*' => 'exists:t_purchase_request_item,id',
        ]);

        $items = PurchaseRequestItem::with(['uom', 'supplier', 'purchaseRequest.requester', 'packagingType.product.brand', 'packagingType.uom', 'packagingType.supplier'])
            ->whereIn('id', $request->item_ids)
            ->get()
            ->map(fn($item) => [
                'id'               => $item->id,
                'item_name'        => $item->item_type === 'PACKAGING' && $item->packagingType
                                        ? \App\Models\PackagingType::formatDisplayName($item->packagingType)
                                        : ($item->item_name ?? '-'),
                'item_type_label'  => match ($item->item_type) {
                    'INGREDIENT' => 'Bahan Baku',
                    'PACKAGING'  => 'Kemasan',
                    'OTHER'      => 'Lainnya',
                    default      => $item->item_type,
                },
                'supplier_name'    => $item->supplier
                    ? ($item->supplier->prefix
                        ? $item->supplier->prefix . ' ' . $item->supplier->supplier_name
                        : $item->supplier->supplier_name)
                    : '-',
                'supplier_id'      => $item->supplier_id,
                'quantity'         => rtrim(rtrim(number_format($item->quantity, 4, '.', ''), '0'), '.'),
                'uom_symbol'       => $item->uom?->symbol ?? '-',
                'required_date'    => $item->required_date ? $item->required_date->format('d/m/Y') : '-',
                'item_status'      => $item->item_status ?? 'Pending',
                'request_number'   => $item->purchaseRequest?->request_number ?? '-',
            ]);

        $suppliers = \App\Models\Supplier::orderBy('supplier_name')
            ->get(['id', 'prefix', 'supplier_name'])
            ->map(fn($s) => [
                'id'   => $s->id,
                'text' => $s->prefix ? $s->prefix . ' ' . $s->supplier_name : $s->supplier_name,
            ]);

        return response()->json(['items' => $items, 'suppliers' => $suppliers]);
    }

    public function getPendingItemIds()
    {
        abort_unless(auth()->user()->can('approve purchase requests'), 403);

        $ids = $this->baseItemQuery()
            ->where('item_status', 'Pending')
            ->pluck('t_purchase_request_item.id');

        return response()->json(['ids' => $ids]);
    }

    public function getStatusCounts()
    {
        return response()->json($this->getItemStatusCounts());
    }

    private function generateRequestNumber(): string
    {
        $prefix = 'PR/' . date('Y/m');
        $last   = PurchaseRequest::where('request_number', 'like', $prefix . '/%')
            ->orderBy('id', 'desc')->first();
        $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
        return $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
