<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Formula;
use App\Models\Supplier;
use App\Models\FormulaSpecification;
use App\Models\Notification;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Services\MaterialRequirementService;
use App\Services\StockService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class BackupPpicMaterialCheckController extends Controller
{
    protected MaterialRequirementService $service;
    protected StockService $stockService;

    public function __construct(MaterialRequirementService $service, StockService $stockService)
    {
        $this->service = $service;
        $this->stockService = $stockService;
    }

    /**
     * 5.1: Display list of Finish Good POs with pagination and filters.
     *
     * Requirements: 1.1, 1.2, 1.4, 11.1
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);
        if ($request->ajax()) {
            $query = \App\Models\PurchaseOrderItem::with([
                'purchaseOrder.customer',
                'product.brand',
                'formula',
                'uom',
                'materialChecks.details.stockReserve',
                'materialChecks.creator',
                'materialChecks.uom',
            ])
            ->whereHas('purchaseOrder.category', function ($q) {
                $q->where('code', 'LIKE', '%FG%')
                  ->orWhere('name', 'LIKE', '%Finish Good%');
            })
            ->whereHas('purchaseOrder.statusOrder', function ($q) {
                $q->whereIn('code', ['CONFIRMED_PO', 'CONFIRM_PO']);
            });
            $query->orderByRaw("CASE WHEN status_po_ingredient IN ('process', 'pending') THEN 0 ELSE 1 END");
            $orderDir = $request->input('sort_order') === 'terlama' ? 'asc' : 'desc';
            $query->orderBy(
                \App\Models\PurchaseOrder::select('po_date')
                    ->whereColumn('id', 't_purchase_orders_items.purchase_orders_id')
                    ->limit(1),
                $orderDir
            );

            if ($request->filled('date_from')) {
                $query->whereHas('purchaseOrder', function ($q) use ($request) {
                    $q->whereDate('po_date', '>=', $request->input('date_from'));
                });
            }
            if ($request->filled('date_to')) {
                $query->whereHas('purchaseOrder', function ($q) use ($request) {
                    $q->whereDate('po_date', '<=', $request->input('date_to'));
                });
            }

            if ($request->filled('supplier_filter') && $request->input('supplier_filter') !== 'all') {
                $sf = $request->input('supplier_filter');
                if ($sf === 'lca') {
                    $query->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 9));
                } elseif ($sf === 'dia') {
                    $query->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 10));
                } elseif ($sf === 'lainnya') {
                    $query->whereHas('purchaseOrder', fn($q) => $q->whereNotIn('supplier_id', [9, 10]));
                }
            }

            if ($request->filled('status_filter') && $request->input('status_filter') !== 'all') {
                $sf = $request->input('status_filter');
                if ($sf === 'belum_selesai') {
                    $query->where(function ($q) {
                        $q->whereRaw('(SELECT COALESCE(SUM(mc.qty_produksi), 0) FROM t_ppic_material_check mc WHERE mc.po_item_id = t_purchase_orders_items.id) < qty')
                          ->orWhereHas('materialChecks.details.stockReserve', function ($q2) {
                              $q2->where('status', 'Pending');
                          });
                    });
                } elseif ($sf === 'baru_dicek') {
                    $query->whereHas('materialChecks', function ($q) {
                        $q->whereDoesntHave('details', function ($q2) {
                            $q2->whereNotNull('stock_reserve_id');
                        });
                    });
                } elseif ($sf === 'selesai') {
                    $query->whereRaw('(SELECT COALESCE(SUM(mc.qty_produksi), 0) FROM t_ppic_material_check mc WHERE mc.po_item_id = t_purchase_orders_items.id) >= qty');
                }
            }

            if ($request->filled('progress_filter') && $request->input('progress_filter') !== 'all') {
                $pf = $request->input('progress_filter');
                $comp = $pf === 'sisa' ? '<' : ($pf === 'pas' ? '=' : '>');
                $query->whereRaw('(SELECT COALESCE(SUM(mc.qty_produksi), 0) FROM t_ppic_material_check mc WHERE mc.po_item_id = t_purchase_orders_items.id) ' . $comp . ' qty');
            }

            if ($request->filled('search') && $request->search['value'] != '') {
                $searchValue = $request->search['value'];
                $query->where(function($q) use ($searchValue) {
                    $q->whereHas('purchaseOrder', function($po) use ($searchValue) {
                        $po->where('po_number', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('purchaseOrder.customer', function($cust) use ($searchValue) {
                        $cust->where('nama_customer', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('product', function($prod) use ($searchValue) {
                        $prod->where('name', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('product.brand', function($brand) use ($searchValue) {
                        $brand->where('brand_name', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('formula', function($f) use ($searchValue) {
                        $f->where('formula_no', 'like', "%{$searchValue}%");
                    });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->setRowClass(function($item) {
                    return $item->status_po_ingredient === 'finish' ? 'row-finish' : '';
                })
                ->addColumn('informasi_po', function($item) {
                    static $lastPoId = null;
                    static $poColors = ['#f0f8ff', '#fff8f0', '#f0fff0', '#fff0f8', '#f8f0ff', '#fffff0'];
                    static $colorIdx = 0;

                    $po = $item->purchaseOrder;
                    $poId = $po ? $po->id : null;
                    $noPo = $po ? $po->po_number : '-';
                    $tglPo = $po && $po->po_date ? \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') : '-';

                    if ($poId !== $lastPoId) {
                        $lastPoId = $poId;
                        $colorIdx = ($colorIdx + 1) % count($poColors);
                    }
                    $bgColor = $poColors[$colorIdx];

                    $brandName = $item->product && $item->product->brand ? $item->product->brand->brand_name : null;
                    $productName = $item->product ? $item->product->name : '-';
                    $display = $brandName ? $brandName . ' ' . $productName : $productName;

                    $qty = number_format($item->qty, 0, ',', '.');
                    $netto = (float) $item->netto;
                    $nettoFormatted = $netto == floor($netto)
                        ? number_format($netto, 0, ',', '.')
                        : rtrim(number_format($netto, 3, ',', '.'), '0');
                    $satuan = $item->uom ? $item->uom->symbol : '';

                    $produkHtml = '<i class="fa fa-cube" style="color:#999;"></i> <strong>' . e($display) . '</strong>';

                    $statusIcon = match ($item->status_po_ingredient) {
                        'pending' => '<i class="fa fa-clock-o" style="color:#6c757d;"></i> Pending',
                        'process' => '<i class="fa fa-refresh" style="color:#f0ad4e;"></i> Proses',
                        'finish' => '<i class="fa fa-check-circle" style="color:#28a745;"></i> Selesai',
                        'cancel' => '<i class="fa fa-times-circle" style="color:#d9534f;"></i> Batal',
                        default => '<i class="fa fa-clock-o" style="color:#6c757d;"></i> Pending',
                    };

                    return '<div style="background:' . $bgColor . ';padding:3px 6px;border-radius:3px;margin-bottom:4px;font-size:11px;color:#555;">'
                        . '<i class="fa fa-file-text-o"></i> ' . e($noPo) . ' · ' . $tglPo . '</div>'
                        . '<div>' . $produkHtml . '</div>'
                        . '<small class="text-muted"><i class="fa fa-balance-scale" style="color:#999;"></i> ' . $qty . ' pcs · ' . $nettoFormatted . ' ' . e($satuan) . '</small>'
                        . '<div style="margin-top:4px;font-size:13px;font-weight:bold;">' . $statusIcon . '</div>';
                })
                ->addColumn('status_formulasi', function($item) {
                    $formulaNo = $item->formula ? $item->formula->formula_no : '-';
                    $isVerified = $item->status_verif === 'VERIFIED_FORM';
                    $badge = $isVerified
                        ? '<span class="label label-success">Terverifikasi</span>'
                        : '<span class="label label-warning">Verifikasi RND</span>';
                    return '<small class="text-muted">' . e($formulaNo) . '</small><br>' . $badge;
                })
                ->addColumn('progress', function($item) {
                    $checks = $item->materialChecks;
                    $poQty = (float) $item->qty;
                    $checked = $checks ? (float) $checks->sum('qty_produksi') : 0;
                    $selisih = $poQty - $checked;

                    if ($selisih > 0) {
                        return '<span style="color:#856404;">Sisa ' . number_format($selisih, 0, ',', '.') . ' gr</span>';
                    } elseif ($selisih == 0) {
                        return '<span style="color:#28a745;">Pas</span>';
                    } else {
                        return '<span style="color:#d9534f;">Lebih ' . number_format(abs($selisih), 0, ',', '.') . ' gr</span>';
                    }
                })
                ->addColumn('cek_bahan', function($item) {
                    $checks = $item->materialChecks;
                    if ($checks && $checks->isNotEmpty()) {
                        $html = '<div style="line-height:1.7;">';
                        foreach ($checks as $i => $c) {
                            $details = $c->details;
                            $totalD = $details->count();
                            $booked = $details->filter(function($d) {
                                return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                            })->count();
                            $pct = $totalD > 0 ? round(($booked / $totalD) * 100) : 0;
                            $kurang = $details->where('status_ketersediaan', 'KURANG')->count();
                            $status = $c->booking_status;

                            $badge = match ($status) {
                                'Selesai'          => '<span class="label label-success" style="font-size:10px;">Selesai</span>',
                                'Ada Booking Aktif' => '<span class="label label-warning" style="font-size:10px;">Booking Aktif</span>',
                                default             => '<span class="label label-default" style="font-size:10px;background:#6c757d;color:#fff;">Hanya Cek</span>',
                            };

                            $qtyFormatted = $c->qty_produksi ? number_format((float) $c->qty_produksi, 0, ',', '.') : '0';
                            $satuan = $c->uom ? $c->uom->symbol : 'gr';

                            $tglSesi = $c->created_at ? \Carbon\Carbon::parse($c->created_at)->format('d/m/Y H:i') : '';
                            $detailUrl = route('ppic.material-check.show', $c->id);
                            $html .= '<a href="' . $detailUrl . '" style="color:inherit;text-decoration:none;display:flex;align-items:center;gap:8px;flex-wrap:wrap;border-bottom:' . ($i + 1 < $checks->count() ? '1px dashed #e0e0e0' : 'none') . ';padding:4px 0;border-radius:3px;font-style:normal !important;" onmouseover="this.style.background=\'#eef6ff\';this.style.textDecoration=\'underline\'" onmouseout="this.style.background=\'transparent\';this.style.textDecoration=\'none\'">';
                            $html .= '<i class="fa fa-external-link" style="font-size:10px;color:#337ab7;min-width:14px;"></i> <strong style="font-size:11px;min-width:38px;">Check ' . ($i + 1) . '</strong>';
                            $html .= '<span style="font-size:11px;color:#999;">' . $tglSesi . '</span>';
                            $html .= '<span style="font-size:11px;color:#666;min-width:70px;">' . $qtyFormatted . ' ' . e($satuan) . '</span>';
                            $html .= $badge;
                            $html .= '<small style="font-size:11px;color:#888;">' . $booked . '/' . $totalD . ' dibooking' . ($kurang > 0 ? ' &middot; <span style="color:#d9534f;">' . $kurang . ' kurang</span>' : '') . '</small>';
                            $html .= '</a>';
                            if ($c->notes) {
                                $allWords = preg_split('/\s+/', trim($c->notes));
                                $isLong = count($allWords) > 3;
                                $shortText = $isLong
                                    ? e(implode(' ', array_slice($allWords, 0, 3))) . '&hellip;'
                                    : e($c->notes);
                                $html .= '<div class="notes-inline" data-fullnotes="' . e($c->notes) . '" style="font-size:11px;color:#888;padding:2px 0 2px 10px;border-left:2px solid #ddd;margin:2px 0 8px 6px;"><i class="fa fa-comment-o" style="color:#f0ad4e;margin-right:4px;"></i> ' . $shortText;
                                if ($isLong) {
                                    $html .= ' <span class="notes-toggle" style="color:#337ab7;cursor:pointer;text-decoration:none;">lagi</span>';
                            }
                            $html .= '</div>';
                            }
                        }
                        $html .= '</div>';
                        return $html;
                    }

                    return '<span class="text-muted" style="font-size:11px;">—</span>';
                })
                ->addColumn('action', function($item) {
                    $isVerified = $item->status_verif === 'VERIFIED_FORM';
                    $isFinish = $item->status_po_ingredient === 'finish';
                    $btn = '<div style="display:flex;flex-direction:column;gap:3px;">';
                    if (!$isVerified && !$isFinish) {
                        $btn .= '<button type="button" class="btn btn-warning btn-xs" onclick="ingatkanRnd(' . $item->id . ')" title="Ingatkan RND" style="width:100%;">
                                    <i class="fa fa-bell"></i> Ingatkan RND
                                </button>';
                    }
                    if (!$isFinish) {
                        $btn .= '<a href="' . route('ppic.material-check.create', ['po_item_id' => $item->id]) . '" class="btn btn-primary btn-xs" style="width:100%;">
                                    <i class="fa fa-search"></i> Cek Kebutuhan
                                </a>';
                    }
                    if (auth()->user()->can('ppic.material-check.update-status-po')) {
                        $statusIngredient = $item->status_po_ingredient ?? 'pending';
                        $notes = e($item->notes ?? '');
                        $btn .= '<button type="button" class="btn btn-info btn-xs" style="width:100%;" onclick="openStatusModal(' . $item->id . ', \'' . $statusIngredient . '\', \'' . $notes . '\')">
                                    <i class="fa fa-flag"></i> Ubah Status
                                </button>';
                    }
                    $btn .= '</div>';
                    return $btn;
                })
                ->filterColumn('informasi_po', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereHas('purchaseOrder', function($po) use ($keyword) {
                            $po->where('po_number', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('purchaseOrder.customer', function($cust) use ($keyword) {
                            $cust->where('nama_customer', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('product', function($prod) use ($keyword) {
                            $prod->where('name', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('product.brand', function($brand) use ($keyword) {
                            $brand->where('brand_name', 'like', "%{$keyword}%");
                        });
                    });
                })
                ->rawColumns(['informasi_po', 'status_formulasi', 'progress', 'cek_bahan', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        $baseQuery = \App\Models\PurchaseOrderItem::whereHas('purchaseOrder.category', function ($q) {
            $q->where('code', 'LIKE', '%FG%')->orWhere('name', 'LIKE', '%Finish Good%');
        })->whereHas('purchaseOrder.statusOrder', function ($q) {
            $q->whereIn('code', ['CONFIRMED_PO', 'CONFIRM_PO']);
        });

        $countAll    = (clone $baseQuery)->count();
        $countLca    = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 9))->count();
        $countDia    = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 10))->count();
        $countLainnya = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->whereNotIn('supplier_id', [9, 10]))->count();

        return view('pages.admin.ppic.material_check.index', compact(
            'page', 'countAll', 'countLca', 'countDia', 'countLainnya'
        ));
    }

    /**
     * 5.2: Display form to input qty produksi and overhead for a selected PO item.
     *
     * Query param: po_item_id
     * Requirements: 1.3, 1.5, 1.6, 2.1, 2.2
     */
    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.create'), 403);
        $poItemId = $request->query('po_item_id');

        if (!$poItemId) {
            return redirect()->route('ppic.material-check.index')
                ->with('error', 'Item PO tidak ditemukan.');
        }

        $poItem = \App\Models\PurchaseOrderItem::with([
            'purchaseOrder.customer',
            'product.brand',
            'formula.details.ingredientMaster',
            'uom',
        ])->findOrFail($poItemId);

        $po      = $poItem->purchaseOrder;
        $formula = $poItem->formula;

        // Ambil sesi cek yang sudah ada untuk item PO ini (untuk peringatan duplikasi)
        $existingChecks = PpicMaterialCheck::with(['creator', 'details', 'uom'])
            ->where('po_item_id', $poItemId)
            ->orderByDesc('created_at')
            ->get();

        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        return view('pages.admin.ppic.material_check.create', compact('po', 'poItem', 'formula', 'page', 'existingChecks'));
    }

    public function getFormulaSpec($formulaId)
    {
        abort_unless(auth()->user()->can('ppic.material-check.create'), 403);

        $spec = FormulaSpecification::with('packagingType')
            ->where('formula_id', $formulaId)
            ->first();

        $formula = Formula::with(['formulator', 'sales', 'operator', 'customer'])
            ->findOrFail($formulaId);

        $specData = null;
        if ($spec) {
            $specData = $spec->toArray();
            $specData['status_label'] = $spec->status_label;
            $specData['status_color'] = $spec->status_color;
        }

        return response()->json([
            'success' => true,
            'specification' => $specData,
            'formula' => $formula
        ]);
    }

    public function remindRnd(Request $request)
    {
        $request->validate(['po_item_id' => 'required|exists:t_purchase_orders_items,id']);

        $poItem = \App\Models\PurchaseOrderItem::with('purchaseOrder')->findOrFail($request->po_item_id);
        $rndDiv = Division::where('code_div', 'RND')->first();

        if (!$rndDiv) {
            return response()->json(['success' => false, 'message' => 'Divisi RND tidak ditemukan.'], 404);
        }

        Notification::create([
            'title'          => "Pengingat Verifikasi Formulasi",
            'message'        => "PPIC mengingatkan untuk segera menyelesaikan verifikasi formulasi PO #{$poItem->purchaseOrder->po_number}",
            'type'           => 'warning',
            'redirect_url'   => route('formulation-verification.show', $poItem->id),
            'from_user_id'   => Auth::id(),
            'to_division_id' => $rndDiv->id,
        ]);

        return response()->json(['success' => true, 'message' => 'Notifikasi berhasil dikirim ke RND.']);
    }

    public function updateStatusPo(Request $request)
    {
        $request->validate([
            'po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'status_po_ingredient' => 'nullable|in:pending,process,finish,cancel',
            'status_po_packaging' => 'nullable|in:pending,process,finish,cancel',
            'notes' => 'nullable|string|max:500',
        ]);

        $item = PurchaseOrderItem::findOrFail($request->po_item_id);
        if ($request->has('status_po_ingredient')) {
            $item->status_po_ingredient = $request->status_po_ingredient;
        }
        if ($request->has('status_po_packaging')) {
            $item->status_po_packaging = $request->status_po_packaging;
        }
        if ($request->filled('notes')) {
            $item->notes = $request->notes;
        }
        $item->save();

        return response()->json(['success' => true, 'message' => 'Status berhasil diperbarui.']);
    }

    /**
     * 5.3: Validate input and run material requirement check.
     *
     * Requirements: 2.3, 2.4, 2.6, 2.7, 2.8, 2.9, 3.6, 9.1
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.create'), 403);
        // Validate input
        $validated = $request->validate([
            'po_item_id'     => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi'   => 'required|numeric|min:0.001',
            'overhead_type'  => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'notes'          => 'nullable|string|max:500',
        ], [
            'qty_produksi.min' => 'Qty produksi harus lebih dari 0.',
            'overhead_value.min' => 'Nilai overhead tidak boleh negatif.',
        ]);

        // Conditional validation: if overhead_type = Persentase, overhead_value must be 0-100
        if ($validated['overhead_type'] === 'Persentase') {
            if ($validated['overhead_value'] < 0 || $validated['overhead_value'] > 100) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Nilai overhead persentase harus antara 0 dan 100.');
            }
        }

        try {
            $poItem = PurchaseOrderItem::findOrFail($validated['po_item_id']);

            $userId = Auth::id();

            $check = $this->service->runCheck(
                $poItem,
                (float) $validated['qty_produksi'],
                $validated['overhead_type'] ?? 'None',
                (float) ($validated['overhead_value'] ?? 0),
                $userId,
                $validated['notes'] ?? null
            );

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Pengecekan kebutuhan bahan baku berhasil dilakukan.');
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Update ingredient/supplier for a detail.
     * - Ganti supplier saja: langsung, tidak perlu R&D
     * - Ganti bahan baku: kirim notifikasi ke R&D untuk buat trial baru, PPIC perlu cek ulang setelah formula baru di-release
     */
    public function updateIngredient(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        $request->validate([
            'detail_id'           => 'required|exists:t_ppic_material_check_detail,id',
            'ingredient_master_id'=> 'required|exists:m_ingredient_master,id',
            'supplier_id'         => 'nullable|exists:m_supplier,id',
        ]);

        $detail = \App\Models\PpicMaterialCheckDetail::with('ingredientMaster')->findOrFail($request->detail_id);
        $isIngredientChanged = $detail->ingredient_master_id != $request->ingredient_master_id;

        if ($isIngredientChanged) {
            $originalId = $detail->original_ingredient_master_id ?? $detail->ingredient_master_id;
            $oldIngredient = \App\Models\IngredientMaster::find($originalId);
            $newIngredient = \App\Models\IngredientMaster::find($request->ingredient_master_id);
            $oldSuppId = $detail->supplier_id;

$detail->update([
                 'original_ingredient_master_id' => $originalId,
                 'ingredient_master_id'          => $request->ingredient_master_id,
                 'supplier_id'                   => $request->supplier_id,
                 'rnd_approval_status'           => 'pending',
                 'rnd_approval_note'             => null,
                 'rnd_approved_by'               => null,
                 'rnd_approved_at'               => null,
                 'status_ketersediaan'           => 'KURANG',
                 'selisih_kekurangan'            => $detail->qty_kebutuhan,
             ]);

            $this->logDetailHistory(
                $check->id, $detail->id, $request->ingredient_master_id,
                'ganti_bahan', 'ingredient_master_id',
                ['ingredient_master_id' => $originalId, 'supplier_id' => $oldSuppId],
                ['ingredient_master_id' => $request->ingredient_master_id, 'supplier_id' => $request->supplier_id]
            );

            // Kirim notifikasi ke divisi R&D
            $rndDiv = \App\Models\Division::where('code_div', 'RND')->first();
            if ($rndDiv) {
                \App\Models\Notification::create([
                    'title'         => 'Permintaan Revisi Formulasi dari PPIC',
                    'message'       => Auth::user()->name . ' meminta penggantian bahan baku pada formulasi PO ' .
                        $check->purchaseOrder->po_number . ': ' .
                        ($oldIngredient ? $oldIngredient->name : '-') . ' → ' .
                        ($newIngredient ? $newIngredient->name : '-') .
                        '. Mohon buat trial baru dengan bahan baku pengganti.',
                    'type'          => 'warning',
                    'redirect_url'  => route('formulas.show', $check->formula_id),
                    'from_user_id'  => Auth::id(),
                    'to_division_id'=> $rndDiv->id,
                ]);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('warning',
                    'Permintaan penggantian bahan baku <strong>' . ($oldIngredient ? $oldIngredient->name : '-') .
                    '</strong> → <strong>' . ($newIngredient ? $newIngredient->name : '-') .
                    '</strong> telah dikirim ke R&D. ' .
                    'Setelah R&D membuat trial baru dan formulasi di-release, buat sesi cek baru dengan formulasi tersebut.'
                );
        } else {
            $oldSuppId = $detail->supplier_id;
            $oldStatus = $detail->status_ketersediaan;
            $oldSelisih = $detail->selisih_kekurangan;

            $detail->update(['supplier_id' => $request->supplier_id]);

            $today = \Carbon\Carbon::today()->toDateString();
$stokGudang = Stock::where('status_qc', 'Release')
                 ->where('item_type', 'IngredientsTechnical')
                 ->where(function ($q) use ($today) {
                     $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                 })
                 ->whereHas('ingredientTechnical', function ($q) use ($request) {
                     $q->where('ingredient_master_id', $request->ingredient_master_id);
                 })
                 ->sum('qty_available');

             $stokGudang   = (float) $stokGudang;
             $qtyKebutuhan = (float) $detail->qty_kebutuhan;
             $statusBaru   = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
             $selisihBaru  = max(0.0, $qtyKebutuhan - $stokGudang);

             $detail->update([
                 'status_ketersediaan' => $statusBaru,
                 'selisih_kekurangan'  => $selisihBaru,
             ]);

            $this->logDetailHistory(
                $check->id, $detail->id, $detail->ingredient_master_id,
                'ganti_supplier', 'supplier_id',
                ['supplier_id' => $oldSuppId, 'status_ketersediaan' => $oldStatus, 'selisih_kekurangan' => $oldSelisih],
                ['supplier_id' => $request->supplier_id, 'status_ketersediaan' => $statusBaru, 'selisih_kekurangan' => $selisihBaru]
            );

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Supplier berhasil diubah. Data stok diperbarui.');
        }
    }

    /**
     * API: Get PR progress tree untuk detail yang sudah diajukan.
     */
    public function getPrProgress(Request $request)
    {
        $prItemId = $request->pr_item_id;

        if (!$prItemId) {
            return response()->json(['error' => 'PR Item ID diperlukan'], 400);
        }

        $prItem = \App\Models\PurchaseRequestItem::with([
            'purchaseRequest.requester',
            'uom',
            'supplier',
            'approvedBy',
            'procurementOrderItems.procurementOrder.supplier',
        ])->find($prItemId);

        if (!$prItem) {
            return response()->json(['error' => 'Item PR tidak ditemukan'], 404);
        }

        $pr = $prItem->purchaseRequest;

        // Helper format angka
        $fmt = fn($val) => rtrim(rtrim(number_format((float)$val, 3, ',', '.'), '0'), ',');

        // Label status PR item dalam bahasa Indonesia
        $statusLabel = [
            'Pending'  => 'Menunggu Review',
            'Approved' => 'Disetujui',
            'Partial'  => 'Disetujui Sebagian',
            'Rejected' => 'Ditolak',
            'Hold'     => 'Ditahan',
        ];

        // Label status QC dalam bahasa Indonesia
        $qcLabel = [
            'Check QC'  => 'Sedang Diperiksa QC',
            'Release'   => 'Lulus QC',
            'Tolak'     => 'Ditolak QC',
            'Karantina' => 'Karantina',
        ];

        // ── Step 1: Purchase Request ──────────────────────────────────────────
        $step1 = [
            'title'    => 'Permintaan Pembelian (PR) Dibuat',
            'subtitle' => $pr->request_number . ' &nbsp;·&nbsp; ' . $pr->request_date->format('d/m/Y'),
            'detail'   => 'Dibuat oleh: <strong>' . ($pr->requester->name ?? '-') . '</strong>',
            'status'   => 'done',
            'icon'     => 'fa-file-text-o',
        ];

        // ── Step 2: Review Purchasing ─────────────────────────────────────────
        $itemStatus  = $prItem->item_status ?? 'Pending';
        $uomSymbol   = $prItem->uom->symbol ?? '';
        $qtyReq      = $fmt($prItem->quantity);
        $qtyApproved = $fmt($prItem->qty_approved ?? $prItem->quantity);

        $step2Detail = match($itemStatus) {
            'Approved' => 'Qty disetujui: <strong>' . $qtyApproved . ' ' . $uomSymbol . '</strong>' .
                          ($prItem->approvedBy ? ' &nbsp;·&nbsp; Oleh: <strong>' . $prItem->approvedBy->name . '</strong>' : '') .
                          ($prItem->approved_at ? ' &nbsp;·&nbsp; ' . $prItem->approved_at->format('d/m/Y') : ''),
            'Partial'  => 'Disetujui sebagian: <strong>' . $qtyApproved . ' ' . $uomSymbol . '</strong> dari ' . $qtyReq . ' ' . $uomSymbol .
                          ($prItem->approvedBy ? ' &nbsp;·&nbsp; Oleh: ' . $prItem->approvedBy->name : ''),
            'Rejected' => 'Alasan: ' . ($prItem->approval_note ?? '-'),
            'Hold'     => 'Catatan: ' . ($prItem->approval_note ?? '-'),
            default    => 'Qty diminta: <strong>' . $qtyReq . ' ' . $uomSymbol . '</strong> &nbsp;·&nbsp; Menunggu review dari Purchasing',
        };

        $step2 = [
            'title'    => 'Review Purchasing',
            'subtitle' => $statusLabel[$itemStatus] ?? $itemStatus,
            'detail'   => $step2Detail,
            'status'   => match($itemStatus) {
                'Approved', 'Partial' => 'done',
                'Rejected'            => 'rejected',
                'Hold'                => 'warning',
                default               => 'pending',
            },
            'icon'     => 'fa-check-circle',
        ];

        // ── Step 3: Procurement Order ─────────────────────────────────────────
        $poItems = $prItem->procurementOrderItems;
        if ($poItems->isNotEmpty()) {
            $poItem    = $poItems->first();
            $po        = $poItem->procurementOrder;
            $poUom     = $poItem->uom->symbol ?? '';
            $poQty     = $fmt($poItem->quantity);
            $poQtyRcv  = $fmt($poItem->qty_received ?? 0);
            $poStatus  = \App\Models\ProcurementOrder::$statusMap[$po->status]['label'] ?? $po->status;

            $step3 = [
                'title'    => 'Surat Pesanan (PO) Dibuat',
                'subtitle' => $po->po_number . ' &nbsp;·&nbsp; ' . $po->po_date->format('d/m/Y'),
                'detail'   => 'Supplier: <strong>' . ($po->supplier->supplier_name ?? '-') . '</strong>' .
                              ' &nbsp;·&nbsp; Qty pesan: <strong>' . $poQty . ' ' . $poUom . '</strong>' .
                              ' &nbsp;·&nbsp; Diterima: <strong>' . $poQtyRcv . ' ' . $poUom . '</strong>' .
                              ' &nbsp;·&nbsp; Status: <strong>' . $poStatus . '</strong>',
                'status'   => 'done',
                'icon'     => 'fa-shopping-cart',
            ];
        } else {
            $step3 = [
                'title'    => 'Surat Pesanan (PO)',
                'subtitle' => 'Belum dibuat',
                'detail'   => 'Purchasing belum membuat PO untuk item ini',
                'status'   => 'pending',
                'icon'     => 'fa-shopping-cart',
            ];
        }

        // ── Step 3.5: Sedang Dikirim oleh Supplier ─────────────────────────────
        $step35 = [
            'title'    => 'Sedang Dikirim oleh Supplier',
            'subtitle' => 'Belum dikirim',
            'detail'   => 'Supplier belum mengirimkan barang',
            'status'   => 'pending',
            'icon'     => 'fa-paper-plane',
        ];

        if ($poItems->isNotEmpty()) {
            $poItem = $poItems->first();
            $po     = $poItem->procurementOrder;

            if ($po->status === 'InDelivery' || $po->sent_date) {
                $sentDate = $po->sent_date ? $po->sent_date->format('d/m/Y') : '-';
                $sender   = $po->sender_name ?? '-';
                $note     = $po->delivery_note ?: '-';

                $detail = 'Tanggal kirim: <strong>' . $sentDate . '</strong>' .
                          ' &nbsp;·&nbsp; Pengirim: <strong>' . $sender . '</strong>';

                if ($po->delivery_attachment) {
                    $detail .= ' &nbsp;·&nbsp; <a href="' . asset('storage/' . $po->delivery_attachment) . '" target="_blank" class="text-primary"><i class="fa fa-paperclip"></i> Lampiran</a>';
                }

                $step35 = [
                    'title'    => 'Sedang Dikirim oleh Supplier',
                    'subtitle' => 'Sedang dalam perjalanan',
                    'detail'   => $detail,
                    'status'   => 'done',
                    'icon'     => 'fa-paper-plane',
                ];
            }
        }

        // ── Step 4: Penerimaan Gudang ─────────────────────────────────────────
        $step4 = [
            'title'    => 'Penerimaan Gudang',
            'subtitle' => 'Belum diterima',
            'detail'   => 'Barang belum diterima di gudang',
            'status'   => 'pending',
            'icon'     => 'fa-truck',
        ];

        if ($poItems->isNotEmpty()) {
            $po            = $poItems->first()->procurementOrder;
            $goodsReceipts = \App\Models\GoodsReceipt::where('procurement_order_id', $po->id)->get();

            if ($goodsReceipts->isNotEmpty()) {
                $gr        = $goodsReceipts->first();
                $poItem    = $poItems->first();
                $poUom     = $poItem->uom->symbol ?? '';
                $qtyRcvRaw = (float)($poItem->qty_received ?? 0);
                $qtyRcv    = $fmt($qtyRcvRaw);

                if ($qtyRcvRaw > 0) {
                    $grStatusLabel = $gr->status === 'confirmed' ? 'Dikonfirmasi' : 'Draft';
                    $step4 = [
                        'title'    => 'Penerimaan Gudang',
                        'subtitle' => $gr->receipt_number . ' &nbsp;·&nbsp; ' . $gr->received_date->format('d/m/Y'),
                        'detail'   => 'Qty diterima: <strong>' . $qtyRcv . ' ' . $poUom . '</strong>' .
                                      ' &nbsp;·&nbsp; Tujuan: <strong>' . ($gr->destination ?? '-') . '</strong>' .
                                      ' &nbsp;·&nbsp; Status: <strong>' . $grStatusLabel . '</strong>',
                        'status'   => $gr->status === 'confirmed' ? 'done' : 'warning',
                        'icon'     => 'fa-truck',
                    ];
                } else {
                    $step4 = [
                        'title'    => 'Penerimaan Gudang',
                        'subtitle' => 'Masih dalam perjalanan',
                        'detail'   => 'GR sudah dibuat (' . $gr->receipt_number . ') namun barang belum diterima (qty = 0)',
                        'status'   => 'pending',
                        'icon'     => 'fa-truck',
                    ];
                }
            }
        }

        // ── Step 5: QC ───────────────────────────────────────────────────────
        $step5 = [
            'title'    => 'Pemeriksaan Kualitas (QC)',
            'subtitle' => 'Belum ada data stok',
            'detail'   => 'Stok belum masuk atau belum diperiksa QC',
            'status'   => 'pending',
            'icon'     => 'fa-flask',
        ];

        if ($poItems->isNotEmpty()) {
            $po     = $poItems->first()->procurementOrder;
            $poItem = $poItems->first();

            // Filter stok berdasarkan po_reference DAN item_id yang spesifik
            // agar tidak mengambil stok bahan baku lain dari PO yang sama
            $stocks = \App\Models\Stock::where('po_reference', $po->po_number)
                ->where(function($q) use ($poItem, $prItem) {
                    // Coba filter by item_id dari procurement order item
                    if ($poItem->item_id) {
                        $q->where('item_id', $poItem->item_id);
                    }
                    // Fallback: filter by item_id dari PR item
                    elseif ($prItem->item_id) {
                        $q->where('item_id', $prItem->item_id);
                    }
                })
                ->with(['uom', 'originalUom'])
                ->get();

            if ($stocks->isNotEmpty()) {
                $stock    = $stocks->first();
                $qcStatus = $stock->status_qc;
                $qcDisp   = $qcLabel[$qcStatus] ?? $qcStatus;
                $uomSym   = $stock->originalUom->symbol ?? $stock->uom->symbol ?? '';
                $qtyDisp  = $fmt($stock->qty_total);

                $step5 = [
                    'title'    => 'Pemeriksaan Kualitas (QC)',
                    'subtitle' => $qcDisp,
                    'detail'   => 'Batch: <strong>' . $stock->batch_number . '</strong>' .
                                  ' &nbsp;·&nbsp; Qty: <strong>' . $qtyDisp . ' ' . $uomSym . '</strong>' .
                                  ($stock->expiry_date ? ' &nbsp;·&nbsp; Kadaluarsa: <strong>' . $stock->expiry_date->format('d/m/Y') . '</strong>' : ''),
                    'status'   => match($qcStatus) {
                        'Release'   => 'done',
                        'Tolak'     => 'rejected',
                        'Karantina' => 'warning',
                        default     => 'pending',
                    },
                    'icon'     => 'fa-flask',
                    'batches'  => $stocks->map(fn($s) => [
                        'batch'   => $s->batch_number,
                        'status'  => $s->status_qc,
                        'label'   => $qcLabel[$s->status_qc] ?? $s->status_qc,
                        'qty'     => $fmt($s->qty_total) . ' ' . ($s->originalUom->symbol ?? $s->uom->symbol ?? ''),
                        'expiry'  => $s->expiry_date ? $s->expiry_date->format('d/m/Y') : '-',
                    ])->toArray(),
                ];
            }
        }

        // ── Step 6: Stok Tersedia ─────────────────────────────────────────────
        $step6 = [
            'title'    => 'Stok Tersedia di Gudang',
            'subtitle' => 'Belum tersedia',
            'detail'   => 'Stok belum di-release oleh QC',
            'status'   => 'pending',
            'icon'     => 'fa-cubes',
        ];

        if ($poItems->isNotEmpty()) {
            $po     = $poItems->first()->procurementOrder;
            $poItem = $poItems->first();

            $stocks = \App\Models\Stock::where('po_reference', $po->po_number)
                ->where(function($q) use ($poItem, $prItem) {
                    if ($poItem->item_id) {
                        $q->where('item_id', $poItem->item_id);
                    } elseif ($prItem->item_id) {
                        $q->where('item_id', $prItem->item_id);
                    }
                })
                ->where('status_qc', 'Release')
                ->with(['uom', 'originalUom'])
                ->get();

            if ($stocks->isNotEmpty()) {
                $totalAvail = $stocks->sum('qty_available');
                $uomSym     = $stocks->first()->originalUom->symbol ?? $stocks->first()->uom->symbol ?? '';
                $step6 = [
                    'title'    => 'Stok Tersedia di Gudang',
                    'subtitle' => 'Sudah tersedia',
                    'detail'   => 'Total tersedia: <strong>' . $fmt($totalAvail) . ' ' . $uomSym . '</strong>' .
                                  ' dari <strong>' . $stocks->count() . ' batch</strong>',
                    'status'   => 'done',
                    'icon'     => 'fa-cubes',
                ];
            }
        }

        return response()->json([
            'success'   => true,
            'pr_number' => $pr->request_number,
            'item_name' => $prItem->item_name,
            'steps'     => [$step1, $step2, $step3, $step35, $step4, $step5, $step6],
        ]);
    }

    /**
     * API: Get suppliers by ingredient master ID.
     */
    public function getSuppliers(Request $request)
    {
        $masterId = $request->ingredient_master_id;
        $techs = \App\Models\IngredientsTechnical::with('supplier')
            ->where('ingredient_master_id', $masterId)
            ->whereNotNull('supplier_id')
            ->get();

        $suppliers = $techs->map(fn($t) => [
            'id'   => $t->supplier->id,
            'name' => $t->supplier->full_name,
        ])->unique('id')->values();

        return response()->json($suppliers);
    }

    public function getDetailHistory(PpicMaterialCheck $check)
    {
        $history = \App\Models\PpicMaterialCheckDetailHistory::with('creator', 'ingredientMaster')
            ->where('check_id', $check->id)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($h) {
                $userName = $h->creator ? $h->creator->name : 'Sistem';
                $ingName  = $h->ingredientMaster ? $h->ingredientMaster->name : '-';
                $old = $h->old_value ? json_decode($h->old_value, true) : null;
                $new = $h->new_value ? json_decode($h->new_value, true) : null;

                $oldIngName = $old && isset($old['ingredient_master_id']) ? \App\Models\IngredientMaster::find($old['ingredient_master_id'])?->name ?? '-' : '-';
                $isOldFormat = $h->field_changed === 'semua';
                $desc = match ($h->action) {
                    'tambah_bahan'  => "<strong>{$ingName}</strong> ditambahkan ke formula",
                    'hapus_bahan'   => "<strong>{$ingName}</strong> dihapus dari formula",
                    'ubah_persen'   => "<strong>{$ingName}</strong> persentase: {$old['percentage']}% → {$new['percentage']}%",
                    'sync_formula'  => match (true) {
                        $h->field_changed === 'dihapus'     => "<strong>{$ingName}</strong> dihapus (sync)",
                        $h->field_changed === 'ditambahkan' => "<strong>{$ingName}</strong> ditambahkan (sync)",
                        $isOldFormat                         => "<strong>{$ingName}</strong> disesuaikan",
                        $old && $new                         => "<strong>{$ingName}</strong> " . collect(explode(',', $h->field_changed))->map(fn($f) => $f . ': ' . ($old[$f] ?? '') . ' → ' . ($new[$f] ?? ''))->implode(', '),
                        default                              => "<strong>{$ingName}</strong> disesuaikan",
                    },
                    'ganti_bahan'   => "<strong>{$oldIngName}</strong> diganti menjadi <strong>{$ingName}</strong>",
                    'ganti_supplier'=> "<strong>{$ingName}</strong> - supplier diubah",
                    'booking'       => "<strong>{$ingName}</strong> booking batch " . ($new['batch'] ?? '-') . ' qty ' . ($new['qty'] ?? '-'),
                    'cancel_booking'=> "<strong>{$ingName}</strong> booking dibatalkan",
                    'create_pr'     => "<strong>{$ingName}</strong> PR diajukan: " . ($new['pr_number'] ?? '-'),
                    'cancel_pr'     => "<strong>{$ingName}</strong> PR dibatalkan",
                    default         => $h->action,
                };

                return [
                    'id'         => $h->id,
                    'action'     => $h->action,
                    'deskripsi'  => $desc,
                    'user'       => $userName,
                    'waktu'      => $h->created_at->format('d/m/Y H:i'),
                ];
            });

        return response()->json($history);
    }

    /**
     * API: Get UOM options from selected stock batch.
     */
    public function getStockUom(Request $request)
    {
        $stockId = $request->stock_id;
        
        if (!$stockId) {
            return response()->json(['error' => 'Stock ID required'], 400);
        }

        $stock = Stock::with(['originalUom', 'convertedUom'])->find($stockId);
        
        if (!$stock) {
            return response()->json(['error' => 'Stock not found'], 404);
        }

        $uoms = [];
        
        // Add original UOM if exists
        if ($stock->original_uom_id && $stock->originalUom) {
            $uoms[] = [
                'id' => $stock->original_uom_id,
                'symbol' => $stock->originalUom->symbol,
                'name' => $stock->originalUom->name,
                'type' => 'original',
                'qty' => $stock->original_qty,
            ];
        }
        
        // Add converted UOM if exists
        if ($stock->converted_uom_id && $stock->convertedUom) {
            $uoms[] = [
                'id' => $stock->converted_uom_id,
                'symbol' => $stock->convertedUom->symbol,
                'name' => $stock->convertedUom->name,
                'type' => 'converted',
                'qty' => $stock->converted_qty,
            ];
        }
        
        // If no conversion data, use main UOM
        if (empty($uoms) && $stock->uom_id && $stock->uom) {
            $uoms[] = [
                'id' => $stock->uom_id,
                'symbol' => $stock->uom->symbol,
                'name' => $stock->uom->name,
                'type' => 'main',
                'qty' => $stock->qty_available,
            ];
        }

        return response()->json([
            'success' => true,
            'uoms' => $uoms,
            'stock' => [
                'batch_number' => $stock->batch_number,
                'qty_available' => $stock->qty_available,
            ]
        ]);
    }

    /**
     * API: Get available batches for a material with pagination (for Select2 AJAX)
     */
    public function getBatches(Request $request)
    {
        $ingredientMasterId = $request->ingredient_master_id;
        $search = $request->search ?? '';
        $page = $request->page ?? 1;
        $perPage = 20;
        $selectedId = $request->selected_stock_id;
        $nextAfterId = $request->next_after;

        if (!$ingredientMasterId) {
            return response()->json(['results' => [], 'pagination' => ['more' => false]]);
        }

        $today = \Carbon\Carbon::today()->toDateString();

        $mapStock = function($stock) {
            $itemName = $stock->item ? $stock->item->name : '';
            $expiry = $stock->expiry_date ? $stock->expiry_date->format('d/m/Y') : '';
            $isEmpty = $stock->qty_available <= 0;

            $qtyDisplay = rtrim(rtrim(number_format($stock->qty_available, 3), '0'), '.');

            if ($stock->original_uom_id && $stock->converted_uom_id && $stock->originalUom && $stock->convertedUom) {
                $convertedQty = rtrim(rtrim(number_format($stock->converted_qty ?? $stock->qty_available, 3), '0'), '.');
                $originalQty = rtrim(rtrim(number_format($stock->original_qty ?? 0, 3), '0'), '.');
                if ($stock->originalUom->symbol !== $stock->convertedUom->symbol) {
                    $qtyDisplay = "{$convertedQty} {$stock->convertedUom->symbol} ({$originalQty} {$stock->originalUom->symbol})";
                } else {
                    $qtyDisplay .= ' ' . $stock->convertedUom->symbol;
                }
            } elseif ($stock->uom) {
                $qtyDisplay .= ' ' . $stock->uom->symbol;
            }

            $prefix = $stock->batch_number;
            if ($itemName) {
                $prefix .= ' — ' . $itemName;
            }
            if ($isEmpty) {
                $text = $prefix . ' — ⚠ Stok Habis';
            } else {
                $text = $prefix . ' — Avail: ' . $qtyDisplay;
                if ($expiry) {
                    $text .= ', Exp: ' . $expiry;
                }
            }

            return [
                'id'            => $stock->id,
                'text'          => $text,
                'batch_number'  => $stock->batch_number,
                'item_name'     => $itemName,
                'qty_available' => $stock->qty_available,
                'expiry_date'   => $expiry,
                'is_empty'      => $isEmpty,
            ];
        };

        $selected = null;
        if ($selectedId && !$search && $page <= 1) {
            $selected = Stock::where('id', $selectedId)
                ->where('status_qc', 'Release')
                ->where('item_type', 'IngredientsTechnical')
                ->with(['item', 'supplier', 'originalUom', 'convertedUom'])
                ->first();
        }

        $baseQuery = Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', $today);
            })
            ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                $q->where('ingredient_master_id', $ingredientMasterId);
            })
            ->with(['item', 'supplier', 'originalUom', 'convertedUom']);

        // Handle next_after: return single next FEFO batch
        if ($nextAfterId && !$search) {
            $cursor = Stock::find($nextAfterId);
            if (!$cursor) {
                return response()->json(['result' => null]);
            }

            $cursorExpiry = $cursor->expiry_date;
            $cursorDateIn = $cursor->date_in;

            if (!$cursorExpiry) {
                return response()->json(['result' => null]);
            }

            $nextBatch = (clone $baseQuery)
                ->where('qty_available', '>', 0)
                ->where(function ($q) use ($cursorExpiry, $cursorDateIn, $nextAfterId) {
                    $q->where('expiry_date', '>', $cursorExpiry)
                      ->orWhere(function ($q2) use ($cursorExpiry, $cursorDateIn, $nextAfterId) {
                          $q2->where('expiry_date', $cursorExpiry)
                             ->where('date_in', '>', $cursorDateIn);
                      })
                      ->orWhere(function ($q3) use ($cursorExpiry, $cursorDateIn, $nextAfterId) {
                          $q3->where('expiry_date', $cursorExpiry)
                             ->where('date_in', $cursorDateIn)
                             ->where('id', '>', $nextAfterId);
                      });
                })
                ->orderBy('expiry_date', 'asc')
                ->orderBy('date_in', 'asc')
                ->orderBy('id', 'asc')
                ->first();

            return response()->json(['result' => $nextBatch ? $mapStock($nextBatch) : null]);
        }

        $query = clone $baseQuery;
        
        if ($selected) {
            $query->where('id', '!=', $selected->id);
        }
        
        // Search by batch number or item name
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('ingredientTechnical', function($itemQ) use ($search) {
                      $itemQ->where('ingredient_name', 'like', "%{$search}%");
                  });
            });
        }
        
        // Order: smallest qty first, then nearest expiry first (FEFO)
        $query->orderBy('qty_available', 'asc')
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('date_in', 'asc')
            ->orderBy('id', 'asc');
        
        // Paginate
        $stocks = $query->paginate($perPage, ['*'], 'page', $page);
        
        $results = collect([]);
        if ($selected) {
            $results->push($mapStock($selected));
        }
        foreach ($stocks as $s) {
            $results->push($mapStock($s));
        }
        
        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => $stocks->hasMorePages()
            ]
        ]);
    }

    /**
     * API: Get all batches for cascade (plain <select>, no pagination, no Select2)
     */
    public function getBatchesForCascade(Request $request)
    {
        $ingredientMasterId = $request->ingredient_master_id;

        if (!$ingredientMasterId) {
            return response()->json(['batches' => []]);
        }

        $today = \Carbon\Carbon::today()->toDateString();

        $stocks = Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where('qty_available', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                $q->where('ingredient_master_id', $ingredientMasterId);
            })
            ->orderBy('qty_available', 'asc')
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('date_in', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $fmt = fn($val) => rtrim(rtrim(number_format((float)$val, 3, ',', '.'), '0'), ',');

        return response()->json([
            'batches' => $stocks->map(fn($s) => [
                'id'            => $s->id,
                'text'          => $s->batch_number . ' — Avail: ' . $fmt($s->qty_available) . ($s->expiry_date ? ', Exp: ' . $s->expiry_date->format('d/m/Y') : ''),
                'qty_available' => $s->qty_available,
            ]),
        ]);
    }

    /**
     * Create a Purchase Request for a KURANG material.
     */
    public function createPurchaseRequest(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        $request->validate([
            'detail_id'       => 'required|exists:t_ppic_material_check_detail,id',
            'detail_id'       => 'required|exists:t_ppic_material_check_detail,id',
            'quantity'        => 'required|numeric|min:0.001',
            'required_date'   => 'required|date',
            'supplier_id'     => 'nullable|exists:m_supplier,id',
            'note'            => 'nullable|string',
            'submission_type' => 'required|in:warehouse,purchasing',
        ]);

        $stage = $request->submission_type === 'purchasing' ? 'purchasing' : 'warehouse';

        try {
            $detail = \App\Models\PpicMaterialCheckDetail::with('ingredientMaster')->findOrFail($request->detail_id);
            $im     = $detail->ingredientMaster;

            // Find the IngredientsTechnical for this master (first one)
            $technical = \App\Models\IngredientsTechnical::where('ingredient_master_id', $im->id)->first();

            // Get UOM from the check or technical
            $uomId = $check->uom_id ?? ($technical ? $technical->uom_id ?? null : null);
            if (!$uomId) {
                $uomId = \App\Models\Uom::where('symbol', 'gr')->orWhere('name', 'gram')->first()?->id;
            }
            
            // Determine supplier_id: prioritas dari request, fallback ke detail, fallback ke technical
            $supplierId = $request->supplier_id 
                ?? $detail->supplier_id 
                ?? ($technical ? $technical->supplier_id : null);

            $prNumber = null;
            
            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check, $detail, $im, $technical, $uomId, $supplierId, $stage, &$prNumber) {
                // Generate PR number
                $prefix = 'PR/' . date('Y/m');
                $last   = \App\Models\PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                    ->orderBy('id', 'desc')->first();
                $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                $pr = \App\Models\PurchaseRequest::create([
                    'request_number' => $prNumber,
                    'request_date'   => now()->toDateString(),
                    'requester_id'   => Auth::id(),
                    'note'           => $request->note ?? 'Request dari PPIC untuk ' . ($check->poItem?->product?->name ?? $check->purchaseOrder->po_number),
                    'stage'          => $stage,
                ]);

                $prItem = $pr->items()->create([
                    'item_type'        => 'INGREDIENT',
                    'item_model'       => 'IngredientsTechnical',
                    'item_id'          => $technical?->id,
                    'item_name'        => $im->name,
                    'quantity'         => $request->quantity,
                    'uom_id'           => $uomId,
                    'supplier_id'      => $supplierId,
                    'required_date'    => $request->required_date,
                    'note'             => 'PPIC Check #' . $check->id . ' | ' . ($check->poItem?->product?->name ?? $check->purchaseOrder->po_number),
                    'warehouse_status' => $stage === 'purchasing' ? 'Skipped' : 'Pending',
                ]);

                $detail->update(['pr_item_id' => $prItem->id]);
            });

            $this->logDetailHistory(
                $check->id, $detail->id, $detail->ingredient_master_id,
                'create_pr', 'pr_item_id',
                null,
                ['pr_item_id' => $prItem->id, 'pr_number' => $prNumber]
            );

            // Notify divisi tujuan
            $prodName  = $check->poItem?->product?->name ?? '-';
            $brandName = $check->poItem?->product?->brand?->brand_name;
            $prodDisplay = $prodName . ($brandName ? ' (' . $brandName . ')' : '');
            $notifTitle = $stage === 'warehouse' ? 'PR Baru dari PPIC — Perlu Cek Gudang' : 'PR Baru dari PPIC — Perlu Review';
            $notifMsg   = Auth::user()->name . ' mengajukan pembelian <strong>' . ($detail->ingredientMaster?->name ?? '-') . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $check->purchaseOrder->po_number . ', No. PR: ' . ($prNumber ?? '-') . '). ' . ($stage === 'warehouse' ? 'Silakan cek ketersediaan barang.' : 'Silakan proses pembelian.');
            $targetDivs = $stage === 'warehouse'
                ? [\App\Models\Division::where('code_div', 'WHS')->first()]
                : [
                    \App\Models\Division::where('code_div', 'PUR')->first(),
                    \App\Models\Division::where('code_div', 'BLS')->first(),
                ];
            foreach (array_filter($targetDivs) as $div) {
                \App\Models\Notification::create([
                    'title'          => $notifTitle,
                    'message'        => $notifMsg,
                    'type'           => 'info',
                    'redirect_url'   => route('purchase-requests.index'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $div->id,
                ]);
            }

            // Return JSON response untuk AJAX
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Purchase Request ' . $prNumber . ' untuk ' . $im->name . ' berhasil dibuat.',
                    'pr_number' => $prNumber,
                    'redirect' => route('ppic.material-check.show', $check->id)
                ]);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Purchase Request ' . $prNumber . ' untuk ' . $im->name . ' berhasil dibuat. Silakan cek di menu Purchasing.');
        } catch (\Exception $e) {
            // Return JSON error untuk AJAX
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membuat Purchase Request: ' . $e->getMessage()
                ], 422);
            }
            
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Gagal membuat Purchase Request: ' . $e->getMessage());
        }
    }

    /**
     * Bulk Create Purchase Request untuk semua detail KURANG yang belum diajukan.
     */
    public function bulkCreatePurchaseRequest(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        $request->validate([
            'detail_ids'      => 'required|array|min:1',
            'detail_ids.*'    => 'required|exists:t_ppic_material_check_detail,id',
            'required_date'   => 'required|date',
            'note'            => 'nullable|string',
            'submission_type' => 'required|in:warehouse,purchasing',
        ]);

        $stage = $request->submission_type === 'purchasing' ? 'purchasing' : 'warehouse';

        try {
            $details = \App\Models\PpicMaterialCheckDetail::with('ingredientMaster')
                ->whereIn('id', $request->detail_ids)
                ->where('check_id', $check->id)
                ->where('status_ketersediaan', 'KURANG')
                ->whereNull('pr_item_id')
                ->get();

            if ($details->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada item yang valid untuk diajukan.'
                ], 422);
            }

            // Get UOM from check
            $uomId = $check->uom_id;
            if (!$uomId) {
                $uomId = \App\Models\Uom::where('symbol', 'gr')->orWhere('name', 'gram')->first()?->id;
            }

            $prNumber = null;
            $createdCount = 0;

            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check, $details, $uomId, $stage, &$prNumber, &$createdCount) {
                // Generate PR number
                $prefix   = 'PR/' . date('Y/m');
                $last     = \App\Models\PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                    ->orderBy('id', 'desc')->first();
                $seq      = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                // Buat 1 PR header untuk semua item
                $pr = \App\Models\PurchaseRequest::create([
                    'request_number' => $prNumber,
                    'request_date'   => now()->toDateString(),
                    'requester_id'   => Auth::id(),
                    'note'           => $request->note ?? 'Pengajuan massal dari PPIC untuk ' . ($check->poItem?->product?->name ?? $check->purchaseOrder->po_number),
                    'stage'          => $stage,
                ]);

                foreach ($details as $detail) {
                    $im        = $detail->ingredientMaster;
                    $technical = \App\Models\IngredientsTechnical::where('ingredient_master_id', $im->id)->first();

                    // UOM per item: fallback ke technical jika check tidak punya
                    $itemUomId = $uomId ?? ($technical ? $technical->uom_id : null);
                    if (!$itemUomId) {
                        $itemUomId = \App\Models\Uom::where('symbol', 'gr')->orWhere('name', 'gram')->first()?->id;
                    }

                    // Supplier: dari detail, fallback ke technical
                    $supplierId = $detail->supplier_id ?? ($technical ? $technical->supplier_id : null);

                    $prItem = $pr->items()->create([
                        'item_type'        => 'INGREDIENT',
                        'item_model'       => 'IngredientsTechnical',
                        'item_id'          => $technical?->id,
                        'item_name'        => $im->name,
                        'quantity'         => $detail->selisih_kekurangan,
                        'uom_id'           => $itemUomId,
                        'supplier_id'      => $supplierId,
                        'required_date'    => $request->required_date,
                        'note'             => 'PPIC Check #' . $check->id . ' | ' . ($check->poItem?->product?->name ?? $check->purchaseOrder->po_number),
                        'warehouse_status' => $stage === 'purchasing' ? 'Skipped' : 'Pending',
                    ]);

                    // Update detail dengan pr_item_id
                    $detail->update(['pr_item_id' => $prItem->id]);
                    $createdCount++;
                }
            });

            // Notify divisi tujuan
            $prodName  = $check->poItem?->product?->name ?? '-';
            $brandName = $check->poItem?->product?->brand?->brand_name;
            $prodDisplay = $prodName . ($brandName ? ' (' . $brandName . ')' : '');
            $itemNames = $details->pluck('ingredientMaster.name')->filter()->implode(', ');
            $notifTitle = $stage === 'warehouse' ? 'PR Baru (Massal) dari PPIC — Perlu Cek Gudang' : 'PR Baru (Massal) dari PPIC — Perlu Review';
            $notifMsg   = Auth::user()->name . ' mengajukan pembelian massal <strong>' . $createdCount . ' item</strong> (' . $itemNames . ') untuk Produk ' . $prodDisplay . ' (PO: ' . $check->purchaseOrder->po_number . ', No. PR: ' . ($prNumber ?? '-') . '). ' . ($stage === 'warehouse' ? 'Silakan cek ketersediaan barang.' : 'Silakan proses pembelian.');
            $targetDivs = $stage === 'warehouse'
                ? [\App\Models\Division::where('code_div', 'WHS')->first()]
                : [
                    \App\Models\Division::where('code_div', 'PUR')->first(),
                    \App\Models\Division::where('code_div', 'BLS')->first(),
                ];
            foreach (array_filter($targetDivs) as $div) {
                \App\Models\Notification::create([
                    'title'          => $notifTitle,
                    'message'        => $notifMsg,
                    'type'           => 'info',
                    'redirect_url'   => route('purchase-requests.index'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $div->id,
                ]);
            }

            return response()->json([
                'success'       => true,
                'message'       => 'Purchase Request <strong>' . $prNumber . '</strong> berhasil dibuat dengan <strong>' . $createdCount . ' item</strong>.',
                'pr_number'     => $prNumber,
                'created_count' => $createdCount,
                'redirect'      => route('ppic.material-check.show', $check->id)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat Purchase Request: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Re-check stock availability for an existing check session.
     */
    public function refreshStock(PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        try {
            $this->syncFormula($check, true);

            $details = $check->details()->with(['ingredientMaster', 'stockReserve'])->get();
            $today   = \Carbon\Carbon::today()->toDateString();

            foreach ($details as $detail) {
                // Hitung stok gudang terbaru dari t_stock
                $stokGudang = (float) Stock::where('status_qc', 'Release')
                    ->where('item_type', 'IngredientsTechnical')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                    })
                    ->whereHas('ingredientTechnical', function ($q) use ($detail) {
                        $q->where('ingredient_master_id', $detail->ingredient_master_id);
                    })
                    ->sum('qty_available');

                if ($detail->stock_reserve_id && $detail->stockReserve && $detail->stockReserve->status === 'Pending') {
                    $stokGudang += (float) $detail->stockReserve->qty_number;
                }

                $qtyKebutuhan      = (float) $detail->qty_kebutuhan;
                $selisihKekurangan = max(0.0, $qtyKebutuhan - $stokGudang);
                $statusBaru        = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';

                $detail->update([
                    'status_ketersediaan' => $statusBaru,
                    'selisih_kekurangan'  => $selisihKekurangan,
                ]);
            }

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success'  => true,
                    'message'  => 'Formula diselaraskan dan data stok berhasil diperbarui.',
                    'redirect' => route('ppic.material-check.show', $check->id),
                ]);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Formula diselaraskan dan data stok berhasil diperbarui.');
        } catch (Exception $e) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal refresh stok: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Gagal refresh stok: ' . $e->getMessage());
        }
    }

    private function logDetailHistory($checkId, $detailId, $ingredientMasterId, $action, $fieldChanged, $oldValue, $newValue)
    {
        PpicMaterialCheckDetailHistory::create([
            'check_id'             => $checkId,
            'check_detail_id'      => $detailId,
            'ingredient_master_id' => $ingredientMasterId,
            'action'               => $action,
            'field_changed'        => $fieldChanged,
            'old_value'            => $oldValue !== null ? (is_string($oldValue) ? $oldValue : json_encode($oldValue)) : null,
            'new_value'            => $newValue !== null ? (is_string($newValue) ? $newValue : json_encode($newValue)) : null,
            'created_by'           => Auth::id(),
        ]);
    }

    public function syncFormula(PpicMaterialCheck $check, bool $silent = false)
    {
        if (!$silent) {
            abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        }
        try {
            $check->load('formula.details.ingredientMaster', 'details');

            if (!$check->formula || !$check->formula->details->count()) {
                throw new \Exception('Formula tidak memiliki detail bahan baku.');
            }

            $totalProduksi = (float) $check->total_produksi;
            $formulaDetails = $check->formula->details;
            $existingDetails = $check->details->keyBy('ingredient_master_id');

            $newIngredientIds = $formulaDetails->pluck('ingredient_master_id')->toArray();
            $today = \Carbon\Carbon::today()->toDateString();

            foreach ($formulaDetails as $fd) {
                $percentage = (float) $fd->percentage;
                $qtyKebutuhan = $totalProduksi * $percentage / 100;

                $stokGudang = (float) Stock::where('status_qc', 'Release')
                    ->where('item_type', 'IngredientsTechnical')
                    ->where(function ($q) use ($today) {
                        $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                    })
                    ->whereHas('ingredientTechnical', fn($q) => $q->where('ingredient_master_id', $fd->ingredient_master_id))
                    ->sum('qty_available');

                $selisihKekurangan = max(0.0, $qtyKebutuhan - $stokGudang);
                $status = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';

                if ($existingDetail = $existingDetails->get($fd->ingredient_master_id)) {
                    if ($existingDetail->stock_reserve_id || $existingDetail->pr_item_id) continue;
                    $changes = [];
                    if ((float) $existingDetail->percentage !== $percentage) {
                        $changes['percentage'] = [$existingDetail->percentage, $percentage];
                    }
                    if ((float) $existingDetail->qty_kebutuhan !== $qtyKebutuhan) {
                        $changes['qty_kebutuhan'] = [$existingDetail->qty_kebutuhan, $qtyKebutuhan];
                    }
                    if ($existingDetail->status_ketersediaan !== $status) {
                        $changes['status_ketersediaan'] = [$existingDetail->status_ketersediaan, $status];
                    }
                    if ((float) $existingDetail->selisih_kekurangan !== $selisihKekurangan) {
                        $changes['selisih_kekurangan'] = [$existingDetail->selisih_kekurangan, $selisihKekurangan];
                    }
                    $existingDetail->update([
                        'percentage'           => $percentage,
                        'qty_kebutuhan'        => $qtyKebutuhan,
                        'status_ketersediaan'  => $status,
                        'selisih_kekurangan'   => $selisihKekurangan,
                    ]);
                    if (!empty($changes)) {
                        $oldVals = collect($changes)->map(fn($v) => $v[0])->toArray();
                        $newVals = collect($changes)->map(fn($v) => $v[1])->toArray();
                        $this->logDetailHistory(
                            $check->id, $existingDetail->id, $fd->ingredient_master_id,
                            'sync_formula', implode(',', array_keys($changes)),
                            $oldVals,
                            $newVals
                        );
                    }
                } else {
                    $newDetail = PpicMaterialCheckDetail::create([
                        'check_id'             => $check->id,
                        'ingredient_master_id' => $fd->ingredient_master_id,
                        'formula_detail_id'    => $fd->id,
                        'percentage'           => $percentage,
                        'qty_kebutuhan'        => $qtyKebutuhan,
                        'status_ketersediaan'  => $status,
                        'selisih_kekurangan'   => $selisihKekurangan,
                    ]);
                    $this->logDetailHistory(
                        $check->id, $newDetail->id, $fd->ingredient_master_id,
                        'sync_formula', 'ditambahkan',
                        null,
                        ['percentage' => $percentage, 'qty_kebutuhan' => $qtyKebutuhan, 'status_ketersediaan' => $status, 'selisih_kekurangan' => $selisihKekurangan]
                    );
                }
            }

            foreach ($check->details as $detail) {
                if (!in_array($detail->ingredient_master_id, $newIngredientIds)) {
                    if ($detail->stock_reserve_id || $detail->pr_item_id) continue;
                    $ingId = $detail->ingredient_master_id;
                    $detail->delete();
                    $this->logDetailHistory(
                        $check->id, $detail->id, $ingId,
                        'sync_formula', 'dihapus',
                        ['ingredient_master_id' => $ingId],
                        null
                    );
                }
            }

            if ($silent) return;

            return response()->json([
                'success'  => true,
                'message'  => 'Detail bahan baku disesuaikan dengan formula terbaru.',
                'redirect' => route('ppic.material-check.show', $check->id),
            ]);
        } catch (\Exception $e) {
            if ($silent) throw $e;

            return response()->json([
                'success' => false,
                'message' => 'Gagal sinkronisasi: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * 5.4: Display material check result with available batches for booking.
     *
     * Requirements: 6.5, 6.6, 6.7, 7.1, 7.2, 7.3, 9.5
     */
    public function show(PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);
        // Load relations — hanya yang benar-benar dipakai di view
        $check->load([
            'details.ingredientMaster',
            'details.originalIngredientMaster',
            'details.supplier',
            'details.stockReserve.stock',
            'details.prItem',
            'purchaseOrder.customer',
            'poItem.product.brand',
            'poItem.uom',
            'formula',
            'uom',
            'formulaRevisions',
        ]);

        // ── Suppliers per detail: 1 query batch, bukan N query ──────────────
        $ingredientMasterIds = $check->details->pluck('ingredient_master_id')->unique()->filter()->values();

        $techByMaster = \App\Models\IngredientsTechnical::with('supplier')
            ->whereIn('ingredient_master_id', $ingredientMasterIds)
            ->whereNotNull('supplier_id')
            ->get()
            ->groupBy('ingredient_master_id');

        $suppliersByDetail = [];
        foreach ($check->details as $detail) {
            $techs = $techByMaster->get($detail->ingredient_master_id, collect());
            $suppliersByDetail[$detail->id] = $techs
                ->pluck('supplier')
                ->filter()
                ->unique('id')
                ->values();
        }

        // ── Sisa stok per ingredient master: 1 query batch, bukan N query ───
        $today = \Carbon\Carbon::today()->toDateString();

        $stokRows = Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterIds) {
                $q->whereIn('ingredient_master_id', $ingredientMasterIds);
            })
            ->join('m_ingredients_technical as it', 'it.id', '=', 't_stock.item_id')
            ->selectRaw('it.ingredient_master_id, SUM(t_stock.qty_available) as total_available')
            ->groupBy('it.ingredient_master_id')
            ->pluck('total_available', 'ingredient_master_id');

        $sisaStokByDetail = [];
        foreach ($check->details as $detail) {
            $sisaStokByDetail[$detail->id] = (float) ($stokRows[$detail->ingredient_master_id] ?? 0);
        }

        // ── Batch info per allocated detail ─────────────────────────────
        $batchInfoByDetail = [];
        $allocated = $check->details->filter(function ($d) {
            return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
        });
        if ($allocated->isNotEmpty()) {
            $allocReserveIds = $allocated->pluck('stock_reserve_id')->toArray();
            $refNos = StockReserve::whereIn('id', $allocReserveIds)
                ->pluck('reference_no')->filter()->unique()->toArray();
            $allReserves = collect([]);
            if (count($refNos) > 0) {
                $allReserves = StockReserve::whereIn('reference_no', $refNos)
                    ->whereNotIn('id', $allocReserveIds)
                    ->with('stock.item.ingredientMaster')
                    ->get()
                    ->groupBy(fn($r) => $r->stock?->item?->ingredientMaster?->id ?? 0);
            }
            foreach ($allocated as $detail) {
                $batches = collect([]);
                if ($detail->stockReserve?->stock) {
                    $batches->push($detail->stockReserve->stock->batch_number);
                }
                $ingId = $detail->ingredient_master_id;
                if ($ingId && $allReserves->has($ingId)) {
                    foreach ($allReserves->get($ingId) as $r) {
                        if ($r->stock) $batches->push($r->stock->batch_number);
                    }
                }
                $batchInfoByDetail[$detail->id] = $batches->unique()->values()->implode(', ');
            }
        }

        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        // ── Info revisi formulasi ──────────────────────────────────────
        $revisions = $check->formulaRevisions;

        return view('pages.admin.ppic.material_check.show', compact('check', 'page', 'suppliersByDetail', 'sisaStokByDetail', 'batchInfoByDetail', 'revisions'));
    }

    /**
     * 5.5: Display history of material check sessions with filters.
     *
     * Requirements: 9.3, 9.4, 9.6, 11.3, 11.4
     */
    public function history(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);
        if ($request->ajax()) {
            $query = PpicMaterialCheck::with([
                'purchaseOrder.customer',
                'poItem.product.brand',
                'formula',
                'creator',
                'details',
                'formulaRevisions',
            ]);

            $user = Auth::user();
            if (!$user->can('ppic.packaging-check.view-all')) {
                $query->where('created_by', $user->id);
            }

            // Support filters
            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->input('date_from'));
            }

            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->input('date_to'));
            }

            if ($request->filled('po_number')) {
                $query->whereHas('purchaseOrder', function ($q) use ($request) {
                    $q->where('po_number', 'like', '%' . $request->input('po_number') . '%');
                });
            }

            if ($request->filled('product_name')) {
                $searchProd = $request->input('product_name');
                $query->where(function($q) use ($searchProd) {
                    $q->whereHas('poItem.product', function($prod) use ($searchProd) {
                        $prod->where('name', 'like', "%{$searchProd}%");
                    })
                    ->orWhereHas('poItem.product.brand', function($brand) use ($searchProd) {
                        $brand->where('brand_name', 'like', "%{$searchProd}%");
                    });
                });
            }

            if ($request->filled('search') && $request->search['value'] != '') {
                $searchValue = $request->search['value'];
                $query->where(function($q) use ($searchValue) {
                    $q->whereHas('purchaseOrder', function($po) use ($searchValue) {
                        $po->where('po_number', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('poItem.product', function($prod) use ($searchValue) {
                        $prod->where('name', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('poItem.product.brand', function($brand) use ($searchValue) {
                        $brand->where('brand_name', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('creator', function($user) use ($searchValue) {
                        $user->where('name', 'like', "%{$searchValue}%");
                    });
                });
            }

            if ($request->filled('status_filter') && $request->input('status_filter') !== 'all') {
                $sf = $request->input('status_filter');
                if ($sf === 'selesai') {
                    $query->whereHas('details', function ($q) {
                        $q->whereNotNull('stock_reserve_id');
                    })->whereDoesntHave('details.stockReserve', function ($q) {
                        $q->where('status', 'Pending');
                    });
                } elseif ($sf === 'ada_booking') {
                    $query->whereHas('details.stockReserve', function ($q) {
                        $q->where('status', 'Pending');
                    });
                } elseif ($sf === 'hanya_cek') {
                    $query->whereDoesntHave('details', function ($q) {
                        $q->whereNotNull('stock_reserve_id');
                    });
                }
            }

            $query->orderByDesc('created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_produk', function($check) {
                    $po = $check->purchaseOrder;
                    $noPo = $po ? $po->po_number : '-';
                    $tglPo = $po && $po->po_date ? \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') : '-';

                    $item = $check->poItem;
                    if ($item && $item->product) {
                        $brandName = $item->product->brand ? $item->product->brand->brand_name : null;
                        $productName = $item->product->name;
                        $display = $brandName ? $brandName . ' ' . $productName : $productName;
                    } else {
                        $display = '-';
                    }

                    $formulaNo = $check->formula ? $check->formula->formula_no : '-';

                    return '<div><i class="fa fa-cube" style="color:#999;"></i> <strong style="font-size:13px;">' . e($display) . '</strong></div>'
                        . '<div style="font-size:11px;color:#888;"><i class="fa fa-file-text-o"></i> ' . e($noPo) . ' · ' . $tglPo . '</div>'
                        . '<small class="text-muted" style="font-size:10px;">No Formulasi: ' . e($formulaNo) . '</small>';
                })
                ->addColumn('qty_produksi', function($check) {
                    $qty = rtrim(rtrim(number_format($check->qty_produksi, 3), '0'), '.');
                    $text = $qty . ' gr';
                    if ($check->overhead_type !== 'None') {
                        $over = $check->overhead_type === 'Persentase'
                            ? number_format($check->overhead_value, 2) . '%'
                            : 'Rp ' . number_format($check->overhead_value, 0, ',', '.');
                        $text .= ' (Over ' . $over . ')';
                    }
                    return $text;
                })
                ->addColumn('status_summary', function($check) {
                    $cukup = $check->details->where('status_ketersediaan', 'CUKUP')->count();
                    $kurang = $check->details->where('status_ketersediaan', 'KURANG')->count();

                    $html = '<div style="line-height:1.7;">';
                    $html .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" style="vertical-align:-2px;"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" fill="#4caf50"/></svg> ';
                    $html .= '<strong style="color:#4caf50;font-size:13px;">' . $cukup . '</strong> Cukup';
                    if ($kurang > 0) {
                        $html .= '<br>';
                        $html .= '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" style="vertical-align:-2px;"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" fill="#f44336"/></svg> ';
                        $html .= '<strong style="color:#f44336;font-size:13px;">' . $kurang . '</strong> Kurang';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('progress_booking', function($check) {
                    $total = $check->details->count();
                    $terbooking = $check->details->filter(function($d) {
                        return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                    })->count();
                    $pct = $total > 0 ? round(($terbooking / $total) * 100) : 0;
                    $warna = $pct >= 100 ? '#4caf50' : ($pct > 0 ? '#f0ad4e' : '#999');
                    $qtyKurang = $check->details->where('status_ketersediaan', 'KURANG')->count();

                    $pending = $check->details->filter(function($d) {
                        return $d->stockReserve && $d->stockReserve->status === 'Pending';
                    })->count();
                    $consumed = $terbooking - $pending;

                    $txt = $terbooking . '/' . $total . ' dibooking';
                    if ($pending > 0 && $consumed > 0) {
                        $txt .= ' (' . $pending . ' booking, ' . $consumed . ' turun)';
                    } elseif ($pending > 0) {
                        $txt .= ' (' . $pending . ' booking)';
                    } elseif ($consumed > 0) {
                        $txt .= ' (' . $consumed . ' turun)';
                    }
                    if ($qtyKurang > 0) $txt .= ' · ' . $qtyKurang . ' kurang';
                    return '<div style="font-size:12px;white-space:nowrap;">'
                        . '<div class="progress" style="height:6px;margin-bottom:4px;background:#eee;border-radius:3px;">'
                        . '<div class="progress-bar" style="width:' . $pct . '%;background:' . $warna . ';border-radius:3px;"></div>'
                        . '</div>'
                        . '<span style="color:' . $warna . ';font-size:11px;">' . $txt . '</span>'
                        . '</div>';
                })
                ->addColumn('status_pengecekan', function($check) {
                    return match ($check->booking_status) {
                        'Selesai'          => '<span class="label label-success" style="font-size:11px;">Selesai</span>',
                        'Ada Booking Aktif' => '<span class="label label-warning" style="font-size:11px;">Booking Aktif</span>',
                        default             => '<span class="label label-default" style="font-size:11px;background:#6c757d;color:#fff;">Hanya Cek</span>',
                    };
                })
                ->addColumn('revision_info', function($check) {
                    $count = $check->formulaRevisions->count();
                    if ($count === 0) return '<span class="text-muted">—</span>';
                    $latestRev = $check->formulaRevisions->sortByDesc('id')->first();
                    $url = route('ppic.formula-revision.show', $latestRev->id);
                    return '<a href="' . $url . '" class="label label-warning" style="cursor:pointer;text-decoration:none;" target="_blank"><i class="fa fa-exchange"></i> ' . $count . ' Revisi</a>';
                })
                ->addColumn('created_info', function($check) {
                    $date = $check->created_at->format('d/m/Y H:i');
                    $user = $check->creator ? $check->creator->name : '-';
                    return '<strong>' . $date . '</strong><br><small class="text-muted">' . $user . '</small>';
                })
                ->addColumn('action', function($check) {
                    $bookingCount = $check->details->filter(function($d) {
                        return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                    })->count();
                    $hasBooking = $bookingCount > 0;

                    $btn = '<a href="' . route('ppic.material-check.show', $check->id) . '" class="btn btn-info btn-xs">
                                <i class="fa fa-eye"></i> Detail
                            </a>';
                    $btn .= ' <button type="button" class="btn btn-warning btn-xs btn-edit-check"
                                data-check-id="' . $check->id . '"
                                data-edit-url="' . route('ppic.material-check.edit', $check->id) . '"
                                data-booking-count="' . $bookingCount . '"
                                data-has-booking="' . ($hasBooking ? '1' : '0') . '"
                                title="' . ($hasBooking ? $bookingCount . ' bahan sudah dibooking' : 'Edit sesi cek') . '">
                                <i class="fa fa-edit"></i>
                            </button>';
                    $btn .= ' <button type="button" class="btn btn-danger btn-xs btn-delete-check"
                                data-check-id="' . $check->id . '"
                                data-delete-url="' . route('ppic.material-check.destroy', $check->id) . '"
                                data-booking-count="' . $bookingCount . '"
                                data-has-booking="' . ($hasBooking ? '1' : '0') . '"
                                title="' . ($hasBooking ? $bookingCount . ' bahan sudah dibooking' : 'Hapus sesi cek') . '">
                                <i class="fa fa-trash"></i>
                            </button>';
                    return $btn;
                })
                ->filterColumn('po_produk', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->whereHas('purchaseOrder', function($po) use ($keyword) {
                            $po->where('po_number', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('poItem.product', function($prod) use ($keyword) {
                            $prod->where('name', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('poItem.product.brand', function($brand) use ($keyword) {
                            $brand->where('brand_name', 'like', "%{$keyword}%");
                        });
                    });
                })
                ->filterColumn('created_info', function($query, $keyword) {
                    // Support pencarian tanggal atau nama user
                    $query->where(function($q) use ($keyword) {
                        $q->whereDate('created_at', 'like', "%{$keyword}%")
                          ->orWhereHas('creator', function($user) use ($keyword) {
                              $user->where('name', 'like', "%{$keyword}%");
                          });
                        
                        // Jika format dd/mm/yyyy, convert ke yyyy-mm-dd
                        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $keyword, $matches)) {
                            $dbDate = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                            $q->orWhereDate('created_at', $dbDate);
                        }
                    });
                })
                ->rawColumns(['po_produk', 'status_summary', 'progress_booking', 'status_pengecekan', 'revision_info', 'created_info', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Riwayat Cek';
        return view('pages.admin.ppic.material_check.history', compact('page'));
    }

    /**
     * Show edit form for a material check (only if no bookings exist).
     */
    public function edit(PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $check->load([
            'details.ingredientMaster',
            'details.stockReserve',
            'purchaseOrder.customer',
            'poItem.product.brand',
            'poItem.uom',
            'formula',
            'uom',
        ]);

        $hasPending = $check->details->contains(function ($detail) {
            return optional($detail->stockReserve)->status === 'Pending';
        });
        if ($hasPending) {
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Tidak dapat mengedit sesi yang masih memiliki booking aktif. Batalkan booking terlebih dahulu.');
        }

        // Ambil sesi cek lain untuk PO yang sama (untuk accordion existing checks)
        $existingChecks = PpicMaterialCheck::with(['details', 'creator'])
            ->where('po_id', $check->po_id)
            ->where('id', '!=', $check->id)
            ->orderByDesc('created_at')
            ->get();

        $po      = $check->purchaseOrder;
        $poItem  = $check->poItem;
        $formula = $check->formula;

        $page = 'PPIC - Edit Cek Kebutuhan Bahan Baku';
        return view('pages.admin.ppic.material_check.edit', compact('check', 'page', 'po', 'poItem', 'formula', 'existingChecks'));
    }

    /**
     * Update a material check (re-run calculation, only if no bookings exist).
     */
    public function update(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $check->load('details.stockReserve');

        $hasPending = $check->details->contains(function ($detail) {
            return optional($detail->stockReserve)->status === 'Pending';
        });
        if ($hasPending) {
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Tidak dapat mengedit sesi yang masih memiliki booking aktif. Batalkan booking terlebih dahulu.');
        }

        $validated = $request->validate([
            'qty_produksi'   => 'required|numeric|min:0.001',
            'overhead_type'  => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'notes'          => 'nullable|string|max:1000',
        ]);

        if ($validated['overhead_type'] === 'Persentase') {
            if ($validated['overhead_value'] < 0 || $validated['overhead_value'] > 100) {
                return redirect()->back()->withInput()->with('error', 'Nilai overhead persentase harus antara 0 dan 100.');
            }
        }

        try {
            $poItem = $check->poItem;
            if (!$poItem) {
                throw new \RuntimeException('PO Item tidak ditemukan.');
            }

            $nettoProduk   = (float) $poItem->netto;
            $totalProduksi = $this->service->calculateTotalProduksi(
                (float) $validated['qty_produksi'],
                $nettoProduk,
                $validated['overhead_type'] ?? 'None',
                (float) ($validated['overhead_value'] ?? 0)
            );

            $formula = $this->service->fetchFormula((int) $poItem->formula_id);
            $materialNeeds = $this->service->calculateMaterialNeeds($formula->details, $totalProduksi);
            $materialNeeds = $this->service->checkStockAvailability($materialNeeds);

            DB::transaction(function () use ($check, $validated, $totalProduksi, $materialNeeds, $nettoProduk) {
                $check->update([
                    'qty_produksi'   => (float) $validated['qty_produksi'],
                    'netto_produk'   => $nettoProduk,
                    'overhead_type'  => $validated['overhead_type'] ?? 'None',
                    'overhead_value' => (float) ($validated['overhead_value'] ?? 0),
                    'total_produksi' => $totalProduksi,
                    'notes'          => $validated['notes'] ?? null,
                ]);

                $check->details()->delete();

                foreach ($materialNeeds as $need) {
                    PpicMaterialCheckDetail::create([
                        'check_id'             => $check->id,
                        'ingredient_master_id' => $need['ingredient_master_id'],
                        'formula_detail_id'    => $need['formula_detail_id'],
                        'percentage'           => $need['percentage'],
                        'qty_kebutuhan'        => $need['qty_kebutuhan'],
                        'status_ketersediaan'  => $need['status_ketersediaan'],
                        'selisih_kekurangan'   => $need['selisih_kekurangan'],
                    ]);
                }
            });

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Data pengecekan berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Delete a material check (only if no bookings exist).
     */
    public function destroy(PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $check->load('details.stockReserve');
        $hasPending = $check->details->contains(function ($detail) {
            return optional($detail->stockReserve)->status === 'Pending';
        });

        if ($hasPending) {
            $bookingCount = $check->details->filter(function ($detail) {
                return optional($detail->stockReserve)->status === 'Pending';
            })->count();

            $msg = "Tidak dapat menghapus sesi yang masih memiliki {$bookingCount} booking aktif. Batalkan booking terlebih dahulu.";

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', $msg);
        }

        try {
            DB::transaction(function () use ($check) {
                $check->details()->delete();
                $check->formulaRevisions()->delete();
                $check->delete();
            });

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'Sesi pengecekan berhasil dihapus.']);
            }

            return redirect()->route('ppic.material-check.history')
                ->with('success', 'Sesi pengecekan berhasil dihapus.');
        } catch (\Exception $e) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus sesi: ' . $e->getMessage()], 422);
            }

            return redirect()->route('ppic.material-check.history')
                ->with('error', 'Gagal menghapus sesi: ' . $e->getMessage());
        }
    }

    public function updateNotes(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $check->update(['notes' => $validated['notes'] ?? null]);

        return response()->json(['success' => true]);
    }

    /**
     * Book multiple stock batches for a single material check detail.
     * Digunakan ketika kebutuhan melebihi qty satu batch.
     */
    public function bookingMulti(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        $request->validate([
            'detail_id'          => 'required|exists:t_ppic_material_check_detail,id',
            'batches'            => 'required|array|min:1',
            'batches.*.stock_id' => 'required|exists:t_stock,id',
            'batches.*.qty'      => 'required|numeric|min:0.001',
            'keterangan'         => 'nullable|string',
        ]);

        try {
            $detail  = PpicMaterialCheckDetail::findOrFail($request->detail_id);
            $userId  = Auth::id();
            $keterangan = $request->keterangan ?? '';

            // Hitung total qty dari semua batch
            $totalQty = collect($request->batches)->sum('qty');

            $reserveIds = [];
            $batchNumbers = [];


            DB::transaction(function () use ($request, $check, $detail, $userId, $keterangan, &$reserveIds, &$batchNumbers) {
                foreach ($request->batches as $batchData) {
                    $stock = Stock::findOrFail($batchData['stock_id']);
                    $qty   = (float) $batchData['qty'];

                    if ($qty <= 0) continue;

                    $reserve = $this->stockService->bookStock(
                        $stock,
                        $qty,
                        $check->purchaseOrder->po_number,
                        $keterangan,
                        $userId
                    );
                    
                

                    if ($check->poItem && $check->poItem->product) {
                        $reserve->update([
                            'referensi_product' => $check->poItem->product->name,
                            'product_id'        => $check->poItem->product->id,
                        ]);
                    }

                    $reserveIds[]    = $reserve->id;
                    $batchNumbers[]  = $stock->batch_number;
                }

                // Simpan reserve pertama ke detail (untuk backward compat)
                // Reserve lainnya tetap tersimpan di t_stock_reserve
                if (!empty($reserveIds)) {
                    $detail->update([
                        'stock_reserve_id'    => $reserveIds[0],
                        'status_ketersediaan' => 'CUKUP',
                        'selisih_kekurangan'  => 0,
                    ]);

                    $totalQty = collect($request->batches)->sum('qty');
                }

                $this->logDetailHistory(
                    $check->id, $detail->id, $detail->ingredient_master_id,
                    'booking', 'stock_reserve_id',
                    null,
                    ['stock_reserve_id' => $reserveIds[0] ?? null, 'batch' => implode(',', $batchNumbers), 'qty' => $totalQty]
                );

                // Notify Warehouse division
                $whsDiv = Division::where('code_div', 'WHS')->first();
                    if ($whsDiv) {
                        $productName = $check->poItem?->product?->name ?? $detail->ingredientMaster?->name ?? '-';
                        Notification::create([
                            'title'          => 'Booking Bahan Baku oleh PPIC',
                            'message'        => Auth::user()->name . ' melakukan booking bahan baku <strong>' . ($detail->ingredientMaster?->name ?? '-') . '</strong> untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . $productName . ', Qty: ' . number_format($totalQty, 2) . ', Batch: ' . implode(', ', $batchNumbers) . '). Silakan lakukan penurunan stok.',
                            'type'           => 'info',
                            'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                            'from_user_id'   => Auth::id(),
                            'to_division_id' => $whsDiv->id,
                        ]);
                    }
                });

                if ($request->expectsJson() || $request->ajax()) {
                 // Reload detail terbaru untuk dikirim ke frontend
                 $detail->refresh();

                 // Hitung sisa stok di gudang untuk ingredient ini
                 $today = \Carbon\Carbon::today()->toDateString();
                 $qtyAvailable = (float) Stock::where('status_qc', 'Release')
                     ->where('item_type', 'IngredientsTechnical')
                     ->where(function ($q) use ($today) {
                         $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                     })
                     ->whereHas('ingredientTechnical', function ($q) use ($detail) {
                         $q->where('ingredient_master_id', $detail->ingredient_master_id);
                     })
                     ->sum('qty_available');

                 // Sisa stok = qty_available (sudah otomatis berkurang setelah booking)
                  $sisaStok = $qtyAvailable;

                return response()->json([
                    'success'     => true,
                    'message'     => 'Alokasi dari <strong>' . count($batchNumbers) . ' batch</strong> (' . implode(', ', $batchNumbers) . ') berhasil dilakukan.',
                    'detail_id'   => $detail->id,
                    'stok_gudang' => (float) $sisaStok,
                    'status'      => $detail->status_ketersediaan,
                    'batch_info'  => implode(', ', $batchNumbers),
                ]);
             }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Alokasi multi-batch berhasil.');

        } catch (Exception $e) {
            // if ($request->expectsJson() || $request->ajax()) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => $e->getMessage(),
            //     ], 422);
            // }
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function bulkBooking(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        $request->validate([
            'bookings'                => 'required|array|min:1',
            'bookings.*.detail_id'    => 'required|exists:t_ppic_material_check_detail,id',
            'bookings.*.batches'      => 'required|array|min:1',
            'bookings.*.batches.*.stock_id' => 'required|exists:t_stock,id',
            'bookings.*.batches.*.qty'      => 'required|numeric|min:0.001',
            'keterangan'              => 'nullable|string',
        ]);

        try {
            $userId = Auth::id();
            $keterangan = $request->keterangan ?? '';
            $successCount = 0;
            $errors = [];
            $bookedItems = [];

            foreach ($request->bookings as $bookingData) {
                try {
                    $detail = PpicMaterialCheckDetail::findOrFail($bookingData['detail_id']);

                    if ($detail->check_id !== $check->id) {
                        $errors[] = "Detail ID {$detail->id} tidak ditemukan pada sesi ini.";
                        continue;
                    }

                    if ($detail->stock_reserve_id) {
                        $errors[] = "{$detail->ingredientMaster?->name} sudah dibooking.";
                        continue;
                    }

                    if ($detail->status_ketersediaan !== 'CUKUP') {
                        $errors[] = "{$detail->ingredientMaster?->name} statusnya bukan CUKUP.";
                        continue;
                    }

                    $reserveIds = [];
                    $batchNumbers = [];

                    DB::transaction(function () use ($bookingData, $check, $detail, $userId, $keterangan, &$reserveIds, &$batchNumbers) {
                        foreach ($bookingData['batches'] as $batchData) {
                            $stock = Stock::findOrFail($batchData['stock_id']);
                            $qty = (float) $batchData['qty'];
                            if ($qty <= 0) continue;

                            $reserve = $this->stockService->bookStock(
                                $stock,
                                $qty,
                                $check->purchaseOrder->po_number,
                                $keterangan,
                                $userId
                            );

                            if ($check->poItem && $check->poItem->product) {
                                $reserve->update([
                                    'referensi_product' => $check->poItem->product->name,
                                    'product_id'        => $check->poItem->product->id,
                                ]);
                            }

                            $reserveIds[] = $reserve->id;
                            $batchNumbers[] = $stock->batch_number;
                        }

                        if (!empty($reserveIds)) {
                            $detail->update([
                                'stock_reserve_id'    => $reserveIds[0],
                                'status_ketersediaan' => 'CUKUP',
                                'selisih_kekurangan'  => 0,
                            ]);
                        }
                    });

                    $this->logDetailHistory(
                        $check->id, $detail->id, $detail->ingredient_master_id,
                        'booking', 'stock_reserve_id',
                        null,
                        ['stock_reserve_id' => $reserveIds[0] ?? null, 'batch' => implode(',', $batchNumbers), 'qty' => collect($bookingData['batches'])->sum('qty')]
                    );

                    $bookedItems[] = $detail->ingredientMaster?->name ?? 'Unknown';
                    $successCount++;
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                }
            }

            if ($successCount > 0) {
                $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
                if ($whsDiv) {
                    $productName = $check->poItem?->product?->name ?? '-';
                    \App\Models\Notification::create([
                        'title'          => 'Booking Bahan Baku oleh PPIC',
                        'message'        => Auth::user()->name . ' melakukan booking bahan baku untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . $productName . ', ' . $successCount . ' item: ' . implode(', ', $bookedItems) . '). Silakan lakukan penurunan stok.',
                        'type'           => 'info',
                        'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $whsDiv->id,
                    ]);
                }
            }

            $message = "Berhasil booking {$successCount} bahan.";
            if (!empty($errors)) {
                $message .= ' Dengan error: ' . implode('; ', array_slice($errors, 0, 3));
            }

            return response()->json([
                'success' => $successCount > 0,
                'message' => $message,
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 5.6: Book stock for a material check detail.
     *
     * Requirements: 7.2, 7.4, 7.5, 7.6, 7.7, 7.8, 7.9, 7.10, 7.12, 7.13
     */
    public function booking(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        $validated = $request->validate([
            'detail_id'  => 'required|exists:t_ppic_material_check_detail,id',
            'stock_id'   => 'required|exists:t_stock,id',
            'qty'        => 'required|numeric|min:0.001',
            'keterangan' => 'nullable|string',
        ]);

        try {
            $detail = PpicMaterialCheckDetail::findOrFail($validated['detail_id']);
            $stock  = Stock::findOrFail($validated['stock_id']);
            $userId = Auth::id();

            $reserve = $this->stockService->bookStock(
                $stock,
                (float) $validated['qty'],
                $check->purchaseOrder->po_number,
                $validated['keterangan'] ?? '',
                $userId
            );

            if ($check->poItem && $check->poItem->product) {
                $reserve->update([
                    'referensi_product' => $check->poItem->product->name,
                    'product_id'        => $check->poItem->product->id,
                ]);
            }

             $detail->update([
                 'stock_reserve_id'    => $reserve->id,
                 'status_ketersediaan' => 'CUKUP',
                 'selisih_kekurangan'  => 0,
             ]);

             $this->logDetailHistory(
                 $check->id, $detail->id, $detail->ingredient_master_id,
                 'booking', 'stock_reserve_id',
                 null,
                 ['stock_reserve_id' => $reserve->id, 'batch' => $stock->batch_number, 'qty' => (float) $validated['qty']]
             );

             $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
             if ($whsDiv) {
                 $productName = $check->poItem?->product?->name ?? $detail->ingredientMaster?->name ?? '-';
                 \App\Models\Notification::create([
                     'title'          => 'Booking Bahan Baku oleh PPIC',
                     'message'        => Auth::user()->name . ' melakukan booking bahan baku <strong>' . ($detail->ingredientMaster?->name ?? '-') . '</strong> untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . $productName . ', Qty: ' . number_format((float) $validated['qty'], 2) . ', Batch: ' . $stock->batch_number . '). Silakan lakukan penurunan stok.',
                     'type'           => 'info',
                     'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                     'from_user_id'   => Auth::id(),
                     'to_division_id' => $whsDiv->id,
                 ]);
             }

             if ($request->expectsJson() || $request->ajax()) {
                 $detail->refresh();
                 return response()->json([
                     'success'     => true,
                     'message'     => 'Alokasi stok batch <strong>' . $stock->batch_number . '</strong> berhasil dilakukan.',
                     'detail_id'   => $detail->id,
                     'status'      => $detail->status_ketersediaan,
                     'batch_info'  => $stock->batch_number,
                 ]);
             }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Booking stok berhasil dilakukan.');

        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan saat booking: ' . $e->getMessage());
        }
    }

    /**
     * 5.7: Cancel ALL bookings for a material check detail (supports multi-batch).
     *
     * Saat alokasi multi-batch, setiap batch membuat 1 record di t_stock_reserve.
     * Hanya reserve pertama yang disimpan di stock_reserve_id detail (backward compat),
     * sisanya hanya ada di t_stock_reserve dengan reference_no = po_number.
     * Method ini membatalkan SEMUA reserve Pending milik detail ini.
     *
     * Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6
     */
    public function cancelBooking(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.cancel-booking'), 403);
        $validated = $request->validate([
            'detail_id' => 'required|exists:t_ppic_material_check_detail,id',
        ]);

        try {
            $detail = PpicMaterialCheckDetail::with('stockReserve')->findOrFail($validated['detail_id']);

            // Pastikan detail milik check ini
            if ($detail->check_id !== $check->id) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Detail tidak ditemukan pada sesi ini.'], 403);
                }
                abort(403, 'Detail tidak ditemukan pada sesi ini.');
            }

            $user = Auth::user();
            if ($check->created_by !== $user->id && !$user->hasRole('Admin')) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk membatalkan alokasi ini.'], 403);
                }
                abort(403, 'Unauthorized to cancel this booking.');
            }

            if (!$detail->stock_reserve_id) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Tidak ada alokasi yang aktif untuk bahan baku ini.'], 404);
                }
                return redirect()->route('ppic.material-check.show', $check->id)
                    ->with('error', 'Tidak ada alokasi yang aktif.');
            }

            // ── Temukan SEMUA reserve Pending milik detail ini ──────────────────
            // Reserve dibuat dengan reference_no = po_number, requester = pembuat sesi,
            // dan stock yang ingredient master-nya sesuai dengan detail ini.
            $poNumber           = $check->purchaseOrder->po_number;
            $ingredientMasterId = $detail->ingredient_master_id;

            $allReserves = \App\Models\StockReserve::where('reference_no', $poNumber)
                ->where('status', 'Pending')
                ->where('requester_id', $check->created_by)
                ->whereHas('stock', function ($q) use ($ingredientMasterId) {
                    $q->whereHas('ingredientTechnical', function ($q2) use ($ingredientMasterId) {
                        $q2->where('ingredient_master_id', $ingredientMasterId);
                    });
                })
                ->get();

            // Fallback: jika query di atas tidak menemukan hasil,
            // cancel hanya reserve yang tersimpan di stock_reserve_id
            if ($allReserves->isEmpty()) {
                if ($detail->stockReserve && $detail->stockReserve->status === 'Pending') {
                    $allReserves = collect([$detail->stockReserve]);
                } else {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan atau sudah dibatalkan.'], 404);
                    }
                    return redirect()->route('ppic.material-check.show', $check->id)
                        ->with('error', 'Booking tidak ditemukan atau sudah dibatalkan.');
                }
            }

            // ── Cancel semua reserve dalam satu transaksi ───────────────────────
            $cancelledBatches  = [];
            $totalQtyCancelled = 0.0;

            \Illuminate\Support\Facades\DB::transaction(function () use ($allReserves, $user, &$cancelledBatches, &$totalQtyCancelled) {
                foreach ($allReserves as $reserve) {
                    $cancelledBatches[] = $reserve->stock->batch_number ?? '-';
                    $totalQtyCancelled += (float) $reserve->qty_number;
                    $this->stockService->cancelBooking($reserve, $user->id);
                }
            });

            // Notify Warehouse division
            $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
            if ($whsDiv) {
                $productName = $check->poItem?->product?->name ?? $detail->ingredientMaster?->name ?? '-';
                \App\Models\Notification::create([
                    'title'          => 'Pembatalan Booking Bahan Baku oleh PPIC',
                    'message'        => Auth::user()->name . ' membatalkan booking bahan baku <strong>' . ($detail->ingredientMaster?->name ?? '-') . '</strong> untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . $productName . ', Qty: ' . number_format($totalQtyCancelled, 2) . ', Batch: ' . implode(', ', $cancelledBatches) . '). Stok dikembalikan ke gudang.',
                    'type'           => 'warning',
                    'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }

            // ── Hitung ulang stok gudang setelah semua reserve dibatalkan ───────
            $today      = \Carbon\Carbon::today()->toDateString();
            $stokGudang = (float) Stock::where('status_qc', 'Release')
                ->where('item_type', 'IngredientsTechnical')
                ->where(function ($q) use ($today) {
                    $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                })
                ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                    $q->where('ingredient_master_id', $ingredientMasterId);
                })
                ->sum('qty_available');

            $qtyKebutuhan = (float) $detail->qty_kebutuhan;
            $statusBaru   = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
            $selisihBaru  = max(0.0, $qtyKebutuhan - $stokGudang);

            $detail->update([
                'stock_reserve_id'    => null,
                'status_ketersediaan' => $statusBaru,
                'selisih_kekurangan'  => $selisihBaru,
            ]);

            $this->logDetailHistory(
                $check->id, $detail->id, $detail->ingredient_master_id,
                'cancel_booking', 'stock_reserve_id',
                ['stock_reserve_id' => $detail->getOriginal('stock_reserve_id'), 'status_ketersediaan' => 'CUKUP', 'selisih_kekurangan' => 0],
                ['stock_reserve_id' => null, 'status_ketersediaan' => $statusBaru, 'selisih_kekurangan' => $selisihBaru]
            );

            $batchCount = count($cancelledBatches);
            if ($batchCount === 1) {
                $message = 'Alokasi batch <strong>' . $cancelledBatches[0] . '</strong> berhasil dibatalkan. Stok dikembalikan.';
            } else {
                $message = 'Alokasi dari <strong>' . $batchCount . ' batch</strong> (' . implode(', ', $cancelledBatches) . ') berhasil dibatalkan. Stok dikembalikan.';
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'  => true,
                    'message'  => $message,
                    'redirect' => route('ppic.material-check.show', $check->id),
                ]);
            }

            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('success', 'Pembatalan alokasi berhasil dilakukan.');

        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.material-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan saat pembatalan: ' . $e->getMessage());
        }
    }

    public function bulkCancelBooking(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.cancel-booking'), 403);

        try {
            $user = Auth::user();
            if ($check->created_by !== $user->id && !$user->hasRole('Admin')) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk membatalkan booking ini.'], 403);
            }

            $details = $check->details()->with('stockReserve')
                ->whereNotNull('stock_reserve_id')
                ->get()
                ->filter(function ($d) {
                    return $d->stockReserve && $d->stockReserve->status === 'Pending';
                });

            if ($details->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Tidak ada booking yang dapat dibatalkan.'], 404);
            }

            $totalCancelled = 0;
            $poNumber = $check->purchaseOrder->po_number;

            \Illuminate\Support\Facades\DB::transaction(function () use ($details, $user, $check, $poNumber, &$totalCancelled) {
                foreach ($details as $detail) {
                    $ingredientMasterId = $detail->ingredient_master_id;

                    $allReserves = \App\Models\StockReserve::where('reference_no', $poNumber)
                        ->where('status', 'Pending')
                        ->where('requester_id', $check->created_by)
                        ->whereHas('stock', function ($q) use ($ingredientMasterId) {
                            $q->whereHas('ingredientTechnical', function ($q2) use ($ingredientMasterId) {
                                $q2->where('ingredient_master_id', $ingredientMasterId);
                            });
                        })
                        ->get();

                    if ($allReserves->isEmpty() && $detail->stockReserve && $detail->stockReserve->status === 'Pending') {
                        $allReserves = collect([$detail->stockReserve]);
                    }

                    foreach ($allReserves as $reserve) {
                        $totalCancelled += (float) $reserve->qty_number;
                        $this->stockService->cancelBooking($reserve, $user->id);
                    }

                    $today = \Carbon\Carbon::today()->toDateString();
                    $stokGudang = (float) Stock::where('status_qc', 'Release')
                        ->where('item_type', 'IngredientsTechnical')
                        ->where(function ($q) use ($today) {
                            $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                        })
                        ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                            $q->where('ingredient_master_id', $ingredientMasterId);
                        })
                        ->sum('qty_available');

                    $qtyKebutuhan = (float) $detail->qty_kebutuhan;
                    $statusBaru = $stokGudang >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
                    $selisihBaru = max(0.0, $qtyKebutuhan - $stokGudang);

                    $detail->update([
                        'stock_reserve_id' => null,
                        'status_ketersediaan' => $statusBaru,
                        'selisih_kekurangan' => $selisihBaru,
                    ]);
                }
            });

            $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
            if ($whsDiv) {
                $productName = $check->poItem?->product?->name ?? '-';
                \App\Models\Notification::create([
                    'title' => 'Pembatalan Booking Massal oleh PPIC',
                    'message' => Auth::user()->name . ' membatalkan ' . $details->count() . ' booking bahan baku untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . $productName . '). Stok dikembalikan ke gudang.',
                    'type' => 'warning',
                    'redirect_url' => route('warehouse.gudang-bb.booking-releases'),
                    'from_user_id' => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => $details->count() . ' booking berhasil dibatalkan. Stok dikembalikan ke gudang.',
                'redirect' => route('ppic.material-check.show', $check->id),
            ]);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function cancelPurchaseRequest(Request $request, PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);
        $request->validate(['detail_id' => 'required|exists:t_ppic_material_check_detail,id']);

        try {
            $detail = $check->details()->where('id', $request->detail_id)->firstOrFail();

            if (!$detail->pr_item_id) {
                return response()->json(['success' => false, 'message' => 'Item ini belum diajukan.'], 422);
            }

            $prItem = \App\Models\PurchaseRequestItem::find($detail->pr_item_id);
            $pr = $prItem?->purchaseRequest;

            $prStage = $pr?->stage;
            $oldPrItemId = $detail->pr_item_id;

            \Illuminate\Support\Facades\DB::transaction(function () use ($detail, $prItem, $pr) {
                $detail->update(['pr_item_id' => null]);

                if ($prItem) {
                    $prItem->delete();
                }

                if ($pr && $pr->items()->count() === 0) {
                    $pr->delete();
                }
            });

            $this->logDetailHistory(
                $check->id, $detail->id, $detail->ingredient_master_id,
                'cancel_pr', 'pr_item_id',
                ['pr_item_id' => $oldPrItemId],
                null
            );

            // Notify divisi tujuan bahwa PR dibatalkan
            $prodName  = $check->poItem?->product?->name ?? '-';
            $brandName = $check->poItem?->product?->brand?->brand_name;
            $prodDisplay = $prodName . ($brandName ? ' (' . $brandName . ')' : '');
            $itemName = $detail->ingredientMaster?->name ?? '-';
            $notifTitle = 'PR Dibatalkan oleh PPIC';
            $notifMsg   = Auth::user()->name . ' membatalkan pengajuan <strong>' . $itemName . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $check->purchaseOrder->po_number . ', No. PR: ' . ($pr->request_number ?? '-') . ').';
            $targetDivs = $prStage === 'warehouse'
                ? [\App\Models\Division::where('code_div', 'WHS')->first()]
                : [
                    \App\Models\Division::where('code_div', 'PUR')->first(),
                    \App\Models\Division::where('code_div', 'BLS')->first(),
                ];
            foreach (array_filter($targetDivs) as $div) {
                \App\Models\Notification::create([
                    'title'          => $notifTitle,
                    'message'        => $notifMsg,
                    'type'           => 'warning',
                    'redirect_url'   => route('purchase-requests.index'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $div->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan berhasil dibatalkan.',
                'redirect' => route('ppic.material-check.show', $check->id),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal membatalkan: ' . $e->getMessage()], 422);
        }
    }

    public function getIngredientMasters(Request $request)
    {
        $search = $request->search ?? '';
        $page = $request->page ?? 1;
        $perPage = 10;
        $excludeId = $request->exclude_id;

        $query = \App\Models\IngredientMaster::query();

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $query->orderBy('name');

        $total = $query->count();
        $items = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        $results = $items->map(fn($im) => [
            'id'   => $im->id,
            'text' => $im->name,
        ]);

        return response()->json([
            'results'    => $results,
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
    }

    public function searchIngredientUsage(Request $request)
    {
        $ingredientId = $request->input('ingredient_id');
        $statusBooking = $request->input('status_booking');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = \App\Models\PpicMaterialCheckDetail::with([
            'check.purchaseOrder',
            'check.poItem.product.brand',
            'check.creator',
            'ingredientMaster',
            'stockReserve.stock',
        ])->where('ingredient_master_id', $ingredientId);

        // Jangan tampilkan yang sudah dialokasikan (consumed)
        $query->where(function ($q) {
            $q->whereNull('stock_reserve_id')
              ->orWhereHas('stockReserve', function ($q2) {
                  $q2->where('status', '!=', 'Consumed');
              });
        });

        if ($dateFrom) {
            $query->whereHas('check', function ($q) use ($dateFrom) {
                $q->whereDate('created_at', '>=', $dateFrom);
            });
        }
        if ($dateTo) {
            $query->whereHas('check', function ($q) use ($dateTo) {
                $q->whereDate('created_at', '<=', $dateTo);
            });
        }

        if ($statusBooking === 'booked') {
            $query->whereNotNull('stock_reserve_id');
        } elseif ($statusBooking === 'unbooked') {
            $query->whereNull('stock_reserve_id');
        }

        $details = $query->orderByDesc('id')->get();

        $data = $details->map(function ($d) {
            $check = $d->check;
            $po = $check?->purchaseOrder;
            $item = $check?->poItem;
            $productName = '-';
            if ($item && $item->product) {
                $brand = $item->product->brand ? $item->product->brand->brand_name : null;
                $productName = $brand ? $brand . ' ' . $item->product->name : $item->product->name;
            }

            $reserve = $d->stockReserve;
            if ($reserve && $reserve->status === 'Pending') {
                $status = 'Sudah Dibooking';
            } elseif ($reserve && $reserve->status === 'Consumed') {
                $status = 'Sudah Dialokasikan';
            } elseif ($reserve && $reserve->status === 'Cancelled') {
                $status = 'Dibatalkan';
            } else {
                $status = 'Belum Dibooking';
            }

            $batchNumbers = [];
            if ($reserve && $reserve->stock) {
                $batchNumbers[] = $reserve->stock->batch_number;
            }

            return [
                'tanggal'        => $check ? $check->created_at->format('d/m/Y') : '-',
                'po_produk'      => '<div><strong style="font-size:13px;">' . e($productName) . '</strong></div>'
                                  . '<div style="font-size:11px;color:#888;"><i class="fa fa-file-text-o"></i> ' . e($po ? $po->po_number : '-') . '</div>',
                'ingredient'     => $d->ingredientMaster?->name ?? '-',
                'qty_kebutuhan'  => (float) $d->qty_kebutuhan,
                'batch_numbers'  => implode(', ', $batchNumbers) ?: '-',
                'status_booking' => $status,
                'dibooking_oleh' => $reserve && $reserve->requester ? $reserve->requester->name : '-',
                'check_url'      => $check ? route('ppic.material-check.show', $check->id) : '#',
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
            'total'   => $data->count(),
        ]);
    }

    public function getHistoryStatusCounts(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);

        $user = Auth::user();

        $baseQuery = PpicMaterialCheck::query();
        if (!$user->can('ppic.packaging-check.view-all')) {
            $baseQuery->where('created_by', $user->id);
        }

        if ($request->filled('date_from')) {
            $baseQuery->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $baseQuery->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->filled('po_number')) {
            $baseQuery->whereHas('purchaseOrder', function ($q) use ($request) {
                $q->where('po_number', 'like', '%' . $request->input('po_number') . '%');
            });
        }
        if ($request->filled('product_name')) {
            $baseQuery->where(function($q) use ($request) {
                $q->whereHas('poItem.product', function($prod) use ($request) {
                    $prod->where('name', 'like', '%' . $request->input('product_name') . '%');
                })->orWhereHas('poItem.product.brand', function($brand) use ($request) {
                    $brand->where('brand_name', 'like', '%' . $request->input('product_name') . '%');
                });
            });
        }

        $total = (clone $baseQuery)->count();

        $hanyaCek = (clone $baseQuery)->whereDoesntHave('details', function ($q) {
            $q->whereNotNull('stock_reserve_id');
        })->count();

        $adaBooking = (clone $baseQuery)->whereHas('details.stockReserve', function ($q) {
            $q->where('status', 'Pending');
        })->count();

        $selesai = (clone $baseQuery)->whereHas('details', function ($q) {
            $q->whereNotNull('stock_reserve_id');
        })->whereDoesntHave('details.stockReserve', function ($q) {
            $q->where('status', 'Pending');
        })->count();

        return response()->json([
            'total'       => $total,
            'hanya_cek'   => $hanyaCek,
            'ada_booking' => $adaBooking,
            'selesai'     => $selesai,
        ]);
    }
}
