<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\FormulaSpecification;
use App\Models\GoodsReceipt;
use App\Models\IngredientsTechnical;
use App\Models\Notification;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\ProcurementOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Models\Supplier;
use App\Services\MaterialRequirementService;
use App\Services\StockService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class PpicMaterialCheckController extends Controller
{
    protected MaterialRequirementService $service;
    protected StockService $stockService;

    public function __construct(MaterialRequirementService $service, StockService $stockService)
    {
        $this->service = $service;
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);
        if ($request->ajax()) {
            $query = PurchaseOrderItem::with(['purchaseOrder.customer', 'product.brand', 'formula', 'uom', 'materialChecks.details.stockReserve', 'materialChecks.creator', 'materialChecks.uom'])
                ->whereHas('purchaseOrder.category', function ($q) {
                    $q->where('code', 'LIKE', '%FG%')->orWhere('name', 'LIKE', '%Finish Good%');
                })
                ->whereHas('purchaseOrder.statusOrder', function ($q) {
                    $q->whereIn('code', ['CONFIRMED_PO', 'CONFIRM_PO']);
                });
            $query->orderByRaw("CASE WHEN status_po_ingredient IN ('process', 'pending') THEN 0 ELSE 1 END");
            $orderDir = $request->input('sort_order') === 'terlama' ? 'asc' : 'desc';
            $query->orderBy(PurchaseOrder::select('po_date')->whereColumn('id', 't_purchase_orders_items.purchase_orders_id')->limit(1), $orderDir);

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
                        $q->whereRaw('(SELECT COALESCE(SUM(mc.qty_produksi), 0) FROM t_ppic_material_check mc WHERE mc.po_item_id = t_purchase_orders_items.id) < qty')->orWhereHas('materialChecks.details.stockReserve', function ($q2) {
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
                $query->where(function ($q) use ($searchValue) {
                    $q->whereHas('purchaseOrder', function ($po) use ($searchValue) {
                        $po->where('po_number', 'like', "%{$searchValue}%");
                    })
                        ->orWhereHas('purchaseOrder.customer', function ($cust) use ($searchValue) {
                            $cust->where('nama_customer', 'like', "%{$searchValue}%");
                        })
                        ->orWhereHas('product', function ($prod) use ($searchValue) {
                            $prod->where('name', 'like', "%{$searchValue}%");
                        })
                        ->orWhereHas('product.brand', function ($brand) use ($searchValue) {
                            $brand->where('brand_name', 'like', "%{$searchValue}%");
                        })
                        ->orWhereHas('formula', function ($f) use ($searchValue) {
                            $f->where('formula_no', 'like', "%{$searchValue}%");
                        });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->setRowClass(function ($item) {
                    return $item->status_po_ingredient === 'finish' ? 'row-finish' : '';
                })
                ->addColumn('informasi_po', function ($item) {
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
                    $nettoFormatted = $netto == floor($netto) ? number_format($netto, 0, ',', '.') : rtrim(number_format($netto, 3, ',', '.'), '0');
                    $satuan = $item->uom ? $item->uom->symbol : '';

                    $produkHtml = '<i class="fa fa-cube" style="color:#999;"></i> <strong>' . e($display) . '</strong>';

                    $statusIcon = match ($item->status_po_ingredient) {
                        'pending' => '<i class="fa fa-clock-o" style="color:#6c757d;"></i> Pending',
                        'process' => '<i class="fa fa-refresh" style="color:#f0ad4e;"></i> Proses',
                        'finish' => '<i class="fa fa-check-circle" style="color:#28a745;"></i> Selesai',
                        'cancel' => '<i class="fa fa-times-circle" style="color:#d9534f;"></i> Batal',
                        default => '<i class="fa fa-clock-o" style="color:#6c757d;"></i> Pending',
                    };

                    return '<div style="background:' . $bgColor . ';padding:3px 6px;border-radius:3px;margin-bottom:4px;font-size:11px;color:#555;">' . '<i class="fa fa-file-text-o"></i> ' . e($noPo) . ' · ' . $tglPo . '</div>' . '<div>' . $produkHtml . '</div>' . '<small class="text-muted"><i class="fa fa-balance-scale" style="color:#999;"></i> ' . $qty . ' pcs · ' . $nettoFormatted . ' ' . e($satuan) . '</small>' . '<div style="margin-top:4px;font-size:13px;font-weight:bold;">' . $statusIcon . '</div>';
                })
                ->addColumn('status_formulasi', function ($item) {
                    $formulaNo = $item->formula ? $item->formula->formula_no : '-';
                    $isVerified = $item->status_verif === 'VERIFIED_FORM';
                    $badge = $isVerified ? '<span class="label label-success">Terverifikasi</span>' : '<span class="label label-warning">Verifikasi RND</span>';
                    return '<small class="text-muted">' . e($formulaNo) . '</small><br>' . $badge;
                })
                ->addColumn('progress', function ($item) {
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
                ->addColumn('cek_bahan', function ($item) {
                    $checks = $item->materialChecks;
                    if ($checks && $checks->isNotEmpty()) {
                        $html = '<div style="line-height:1.7;">';
                        foreach ($checks as $i => $c) {
                            $details = $c->details;
                            $totalD = $details->count();
                            $booked = $details
                                ->filter(function ($d) {
                                    return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                                })
                                ->count();
                            $pct = $totalD > 0 ? round(($booked / $totalD) * 100) : 0;
                            $kurang = $details->where('status_ketersediaan', 'KURANG')->count();
                            $status = $c->booking_status;

                            $badge = match ($status) {
                                'Selesai' => '<span class="label label-success" style="font-size:10px;">Selesai</span>',
                                'Ada Booking Aktif' => '<span class="label label-warning" style="font-size:10px;">Booking Aktif</span>',
                                default => '<span class="label label-default" style="font-size:10px;background:#6c757d;color:#fff;">Hanya Cek</span>',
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
                                $shortText = $isLong ? e(implode(' ', array_slice($allWords, 0, 3))) . '&hellip;' : e($c->notes);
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
                ->addColumn('action', function ($item) {
                    $isVerified = $item->status_verif === 'VERIFIED_FORM';
                    $isFinish = $item->status_po_ingredient === 'finish';
                    $btn = '<div style="display:flex;flex-direction:column;gap:3px;">';
                    if (!$isVerified && !$isFinish) {
                        $btn .=
                            '<button type="button" class="btn btn-warning btn-xs" onclick="ingatkanRnd(' .
                            $item->id .
                            ')" title="Ingatkan RND" style="width:100%;">
                                    <i class="fa fa-bell"></i> Ingatkan RND
                                </button>';
                    }
                    if (!$isFinish) {
                        $btn .=
                            '<a href="' .
                            route('ppic.material-check.create', ['po_item_id' => $item->id]) .
                            '" class="btn btn-primary btn-xs" style="width:100%;">
                                    <i class="fa fa-search"></i> Cek Kebutuhan
                                </a>';
                    }
                    if (auth()->user()->can('ppic.material-check.update-status-po')) {
                        $statusIngredient = $item->status_po_ingredient ?? 'pending';
                        $notes = e($item->notes ?? '');
                        $btn .=
                            '<button type="button" class="btn btn-info btn-xs" style="width:100%;" onclick="openStatusModal(' .
                            $item->id .
                            ', \'' .
                            $statusIngredient .
                            '\', \'' .
                            $notes .
                            '\')">
                                    <i class="fa fa-flag"></i> Ubah Status
                                </button>';
                    }
                    $btn .= '</div>';
                    return $btn;
                })
                ->filterColumn('informasi_po', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereHas('purchaseOrder', function ($po) use ($keyword) {
                            $po->where('po_number', 'like', "%{$keyword}%");
                        })
                            ->orWhereHas('purchaseOrder.customer', function ($cust) use ($keyword) {
                                $cust->where('nama_customer', 'like', "%{$keyword}%");
                            })
                            ->orWhereHas('product', function ($prod) use ($keyword) {
                                $prod->where('name', 'like', "%{$keyword}%");
                            })
                            ->orWhereHas('product.brand', function ($brand) use ($keyword) {
                                $brand->where('brand_name', 'like', "%{$keyword}%");
                            });
                    });
                })
                ->rawColumns(['informasi_po', 'status_formulasi', 'progress', 'cek_bahan', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        $baseQuery = PurchaseOrderItem::whereHas('purchaseOrder.category', function ($q) {
            $q->where('code', 'LIKE', '%FG%')->orWhere('name', 'LIKE', '%Finish Good%');
        })->whereHas('purchaseOrder.statusOrder', function ($q) {
            $q->whereIn('code', ['CONFIRMED_PO', 'CONFIRM_PO']);
        });

        $countAll = (clone $baseQuery)->count();
        $countLca = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 9))->count();
        $countDia = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 10))->count();
        $countLainnya = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->whereNotIn('supplier_id', [9, 10]))->count();

        return view('pages.admin.ppic.material_check.index', compact('page', 'countAll', 'countLca', 'countDia', 'countLainnya'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.create'), 403);
        $poItemId = $request->query('po_item_id');

        if (!$poItemId) {
            return redirect()->route('ppic.material-check.index')->with('error', 'Item PO tidak ditemukan.');
        }

        $poItem = PurchaseOrderItem::with(['purchaseOrder.customer', 'product.brand', 'formula.details.ingredientMaster', 'formula.details.supplier', 'uom'])->findOrFail($poItemId);

        $po = $poItem->purchaseOrder;
        $formula = $poItem->formula;

        $existingChecks = PpicMaterialCheck::with(['creator', 'details', 'uom'])
            ->where('po_item_id', $poItemId)
            ->orderByDesc('created_at')
            ->get();

        $page = 'PPIC - Cek Kebutuhan Bahan Baku';

        return view('pages.admin.ppic.material_check.create', compact('po', 'poItem', 'formula', 'page', 'existingChecks'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.create'), 403);

        $validated = $request->validate([
            'po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi' => 'required|numeric|min:0.001',
            'overhead_type' => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validated['overhead_type'] === 'Persentase' && ($validated['overhead_value'] < 0 || $validated['overhead_value'] > 100)) {
            return redirect()->back()->withInput()->with('error', 'Nilai overhead persentase harus antara 0 dan 100.');
        }

        try {
            $poItem = PurchaseOrderItem::findOrFail($validated['po_item_id']);

            if (!$poItem->formula || $poItem->formula->status !== 'release') {
                return redirect()->back()->withInput()->with('error', 'Formulasi belum release.');
            }

            $netto = (float) $poItem->netto;
            $qty = (float) $validated['qty_produksi'];
            $overheadType = $validated['overhead_type'] ?? 'None';
            $overheadValue = $overheadType === 'None' ? 0 : (float) ($validated['overhead_value'] ?? 0);

            $base = $qty * $netto;
            if ($overheadType === 'Persentase') {
                $totalProduksi = $base * (1 + $overheadValue / 100);
            } elseif ($overheadType === 'Nominal') {
                $totalProduksi = $base + $overheadValue;
            } else {
                $totalProduksi = $base;
            }

            $check = PpicMaterialCheck::create([
                'po_id' => $poItem->purchase_orders_id,
                'po_item_id' => $poItem->id,
                'formula_id' => $poItem->formula_id,
                'qty_produksi' => $qty,
                'netto_produk' => $netto,
                'overhead_type' => $overheadType,
                'overhead_value' => $overheadValue,
                'total_produksi' => $totalProduksi,
                'uom_id' => 3,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            return redirect()->route('ppic.material-check.show', $check->id)->with('success', 'Pengecekan kebutuhan bahan baku berhasil disimpan.');
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show($check)
    {
        $data = PpicMaterialCheck::with(['poItem.purchaseOrder.customer', 'poItem.product.brand', 'poItem.formula.details.ingredientMaster', 'poItem.formula.details.supplier', 'poItem.uom', 'purchaseOrder', 'creator'])->findOrFail($check);

        $poItem = $data->poItem;
        $po = $data->purchaseOrder;
        $formula = $poItem->formula;
        $page = 'PPIC - Detail Pengecekan Bahan Baku';

        return view('pages.admin.ppic.material_check.show', compact('data', 'po', 'poItem', 'formula', 'page'));
    }

    public function getFormulaSpec($formulaId)
    {
        abort_unless(auth()->user()->can('ppic.material-check.create'), 403);

        $spec = FormulaSpecification::with('packagingType')->where('formula_id', $formulaId)->first();

        $formula = Formula::with(['formulator', 'sales', 'operator', 'customer'])->findOrFail($formulaId);

        $specData = null;
        if ($spec) {
            $specData = $spec->toArray();
            $specData['status_label'] = $spec->status_label;
            $specData['status_color'] = $spec->status_color;
        }

        return response()->json([
            'success' => true,
            'specification' => $specData,
            'formula' => $formula,
        ]);
    }

    public function update(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'qty_produksi' => 'required|numeric|min:0.001',
            'overhead_type' => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'total_produksi' => 'required|numeric|min:0',
            'netto_produk' => 'required|numeric|min:0',
        ]);

        if ($request->overhead_type === 'Persentase' && ($request->overhead_value < 0 || $request->overhead_value > 100)) {
            return response()->json(['success' => false, 'message' => 'Nilai overhead persentase harus antara 0 dan 100.'], 422);
        }

        $data = PpicMaterialCheck::findOrFail($check);
        $data->update([
            'qty_produksi' => $request->qty_produksi,
            'netto_produk' => $request->netto_produk,
            'overhead_type' => $request->overhead_type,
            'overhead_value' => $request->overhead_type === 'None' ? 0 : $request->overhead_value,
            'total_produksi' => $request->total_produksi,
        ]);

        return response()->json(['success' => true, 'message' => 'Data berhasil diperbarui.']);
    }

    public function createPurchaseRequest(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'detail_id' => 'required|integer|exists:t_formula_detail,id',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'qty' => 'required|numeric|min:0.001',
            'required_date' => 'required|date',
            'submission_type' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $formulaDetail = FormulaDetail::with('ingredientMaster')->findOrFail($request->detail_id);
            $checkData = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product.brand'])->findOrFail($check);

            if (!$formulaDetail->ingredientMaster) {
                return response()->json(['success' => false, 'message' => 'Bahan baku tidak ditemukan.'], 404);
            }

            $detail = PpicMaterialCheckDetail::firstOrNew([
                'check_id' => $checkData->id,
                'formula_detail_id' => $formulaDetail->id,
            ]);
            if (!$detail->exists) {
                $detail
                    ->fill([
                        'ingredient_master_id' => $formulaDetail->ingredient_master_id,
                        'original_ingredient_master_id' => $formulaDetail->ingredient_master_id,
                        'supplier_id' => $formulaDetail->supplier_id,
                        'percentage' => $formulaDetail->percentage,
                        'qty_kebutuhan' => $request->qty,
                        'selisih_kekurangan' => $request->qty,
                        'status_ketersediaan' => 'KURANG',
                    ])
                    ->save();
            }

            if ($detail->pr_item_id) {
                return response()->json(['success' => false, 'message' => 'Bahan ini sudah diajukan.'], 422);
            }

            $prodName = $checkData->poItem?->product?->name ?? '-';
            $brandName = $checkData->poItem?->product?->brand?->brand_name;
            $prodDisplay = $prodName . ($brandName ? ' (' . $brandName . ')' : '');

            DB::transaction(function () use ($request, $formulaDetail, $detail, &$prItem, &$prNumber) {
                $prefix = 'PR/' . date('Y/m');
                $last = PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                    ->orderBy('id', 'desc')
                    ->first();
                $seq = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                $pr = PurchaseRequest::create([
                    'request_number' => $prNumber,
                    'request_date' => now()->toDateString(),
                    'requester_id' => Auth::id(),
                    'note' => $request->notes ?? 'Pengajuan dari PPIC Material Check',
                    'stage' => 'purchasing',
                ]);

                $ingTechId = null;
                if ($formulaDetail->ingredientMaster) {
                    $ingTech = $formulaDetail->ingredientMaster->technicalIngredients()
                        ->when($formulaDetail->supplier_id, fn($q) => $q->where('supplier_id', $formulaDetail->supplier_id))
                        ->first();
                    $ingTechId = $ingTech?->id ?? $formulaDetail->ingredient_master_id;
                }

                $prItem = $pr->items()->create([
                    'item_type'      => 'INGREDIENT',
                    'item_model'     => 'IngredientsTechnical',
                    'item_id'        => $ingTechId,
                    'item_name'      => $formulaDetail->ingredientMaster?->name ?? '-',
                    'supplier_id'    => $request->supplier_id,
                    'quantity'       => $request->qty,
                    'uom_id'         => 1,
                    'required_date'  => $request->required_date,
                    'note'           => $request->notes,
                    'warehouse_status' => 'Skipped',
                ]);

                $detail->update(['pr_item_id' => $prItem->id]);
            });

            // Notify divisi terkait
            $notifTitle = 'PR Baru dari PPIC — Perlu Review Purchasing';
            $notifMsg = Auth::user()->name . ' mengajukan pembelian <strong>' . ($formulaDetail->ingredientMaster?->name ?? '-') . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $checkData->purchaseOrder->po_number . ', No. PR: ' . ($prNumber ?? '-') . '). Silakan proses pembelian.';
            $targetDivs = Division::whereIn('code_div', ['PUR', 'BLS'])->get();
            foreach ($targetDivs as $targetDiv) {
                Notification::create([
                    'title' => $notifTitle,
                    'message' => $notifMsg,
                    'type' => 'info',
                    'redirect_url' => route('purchase-requests.index'),
                    'from_user_id' => Auth::id(),
                    'to_division_id' => $targetDiv->id,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Purchase Request berhasil diajukan.']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function getSuppliers(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $ingredientId = $request->ingredient_master_id;
        $suppliers = collect();

        if ($ingredientId) {
            $technical = IngredientsTechnical::with('supplier')->where('ingredient_master_id', $ingredientId)->get();

            $suppliers = $technical
                ->map(function ($t) {
                    return ['id' => $t->supplier_id, 'text' => $t->supplier->full_name ?? '-'];
                })
                ->unique('id')
                ->values();
        }

        if ($suppliers->isEmpty()) {
            $suppliers = Supplier::orderBy('supplier_name')
                ->get()
                ->map(function ($s) {
                    return ['id' => $s->id, 'text' => $s->full_name];
                });
        }

        return response()->json(['suppliers' => $suppliers]);
    }

    public function destroy($check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $data = PpicMaterialCheck::findOrFail($check);
        $data->delete();

        return redirect()->route('ppic.material-check.index')->with('success', 'Pengecekan berhasil dihapus.');
    }

    public function updateNotes(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate(['notes' => 'nullable|string|max:500']);

        $data = PpicMaterialCheck::findOrFail($check);
        $data->update(['notes' => $request->notes]);

        return response()->json(['success' => true, 'message' => 'Catatan berhasil disimpan.']);
    }

    public function getBatches(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $ingredientMasterId = $request->ingredient_master_id;
        $search = $request->search ?? '';
        $page = $request->page ?? 1;
        $perPage = 20;
        $selectedId = $request->selected_stock_id;
        $nextAfterId = $request->next_after;

        if (!$ingredientMasterId) {
            return response()->json(['results' => [], 'pagination' => ['more' => false]]);
        }

        $today = Carbon::today()->toDateString();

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
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereHas('ingredientTechnical', function ($q) use ($ingredientMasterId) {
                $q->where('ingredient_master_id', $ingredientMasterId);
            })
            ->with(['item', 'supplier', 'originalUom', 'convertedUom']);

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
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('ingredientTechnical', function($itemQ) use ($search) {
                      $itemQ->where('ingredient_name', 'like', "%{$search}%");
                  });
            });
        }
        $query->orderBy('qty_available', 'asc')
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('date_in', 'asc')
            ->orderBy('id', 'asc');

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
            'pagination' => ['more' => $stocks->hasMorePages()]
        ]);
    }

    public function getBatchesForCascade(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $ingredientMasterId = $request->ingredient_master_id;
        if (!$ingredientMasterId) {
            return response()->json(['batches' => []]);
        }

        $today = Carbon::today()->toDateString();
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

    public function bookingMulti(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'formula_detail_id'  => 'required|integer|exists:t_formula_detail,id',
            'batches'            => 'required|array|min:1',
            'batches.*.stock_id' => 'required|exists:t_stock,id',
            'batches.*.qty'      => 'required|numeric|min:0.001',
            'keterangan'         => 'nullable|string',
        ]);

        try {
            $checkData = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product'])->findOrFail($check);
            $formulaDetail = FormulaDetail::with('ingredientMaster')->findOrFail($request->formula_detail_id);
            $userId = Auth::id();
            $keterangan = $request->keterangan ?? '';

            $reserveIds = [];
            $batchNumbers = [];

            DB::transaction(function () use ($request, $checkData, $formulaDetail, $userId, $keterangan, &$reserveIds, &$batchNumbers) {
                foreach ($request->batches as $batchData) {
                    $stock = Stock::findOrFail($batchData['stock_id']);
                    $qty = (float) $batchData['qty'];
                    if ($qty <= 0) continue;

                    $reserve = $this->stockService->bookStock(
                        $stock,
                        $qty,
                        $checkData->purchaseOrder->po_number,
                        $keterangan,
                        $userId
                    );

                    $reserve->update([
                        'referensi_product'     => $checkData->poItem?->product?->name ?? '-',
                        'product_id'            => $checkData->poItem?->product_id,
                        'ppic_material_check_id' => $checkData->id,
                    ]);

                    $reserveIds[] = $reserve->id;
                    $batchNumbers[] = $stock->batch_number;
                }
            });

            $whsDiv = Division::where('code_div', 'WHS')->first();
            $totalQty = collect($request->batches)->sum('qty');
            $productName = $checkData->poItem?->product?->name ?? '-';

            if ($whsDiv) {
                Notification::create([
                    'title'          => 'Booking Bahan Baku oleh PPIC',
                    'message'        => Auth::user()->name . ' melakukan booking bahan baku <strong>' . ($formulaDetail->ingredientMaster?->name ?? '-') . '</strong> untuk PO ' . $checkData->purchaseOrder->po_number . ' (Produk: ' . $productName . ', Qty: ' . number_format($totalQty, 2) . ', Batch: ' . implode(', ', $batchNumbers) . '). Silakan lakukan penurunan stok.',
                    'type'           => 'info',
                    'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Booking dari <strong>' . count($batchNumbers) . ' batch</strong> (' . implode(', ', $batchNumbers) . ') berhasil.',
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function cancelBooking(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'formula_detail_id' => 'required|integer|exists:t_formula_detail,id',
        ]);

        try {
            $checkData = PpicMaterialCheck::with('purchaseOrder')->findOrFail($check);
            $formulaDetail = FormulaDetail::findOrFail($request->formula_detail_id);
            $userId = Auth::id();

            $reserves = StockReserve::where('reference_no', $checkData->purchaseOrder->po_number)
                ->where('status', 'Pending')
                ->where('requester_id', $checkData->created_by)
                ->where('ppic_material_check_id', $checkData->id)
                ->whereHas('stock.ingredientTechnical', function ($q) use ($formulaDetail) {
                    $q->where('ingredient_master_id', $formulaDetail->ingredient_master_id);
                })
                ->get();

            if ($reserves->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Tidak ada booking aktif untuk bahan ini.'], 404);
            }

            $batchNumbers = [];
            $totalQty = 0;

            DB::transaction(function () use ($reserves, $userId, &$batchNumbers, &$totalQty) {
                foreach ($reserves as $reserve) {
                    $batchNumbers[] = $reserve->stock->batch_number ?? '-';
                    $totalQty += (float) $reserve->qty_number;

                    $locked = Stock::lockForUpdate()->findOrFail($reserve->stock_id);
                    $locked->qty_reserved  -= $reserve->qty_number;
                    $locked->qty_available += $reserve->qty_number;
                    $locked->last_updated   = now();
                    $locked->save();

                    $reserve->delete();
                }
            });

            $whsDiv = Division::where('code_div', 'WHS')->first();
            if ($whsDiv) {
                Notification::create([
                    'title'          => 'Pembatalan Booking Bahan Baku oleh PPIC',
                    'message'        => Auth::user()->name . ' membatalkan booking bahan baku <strong>' . ($formulaDetail->ingredientMaster?->name ?? '-') . '</strong> untuk PO ' . $checkData->purchaseOrder->po_number . ' (Batch: ' . implode(', ', $batchNumbers) . ', Qty: ' . number_format($totalQty, 2) . '). Stok dikembalikan ke gudang.',
                    'type'           => 'warning',
                    'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Booking berhasil dibatalkan. Stok dikembalikan ke gudang.']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function calculatePreview(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.create'), 403);

        $request->validate([
            'po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi' => 'required|numeric|min:0.001',
            'overhead_type' => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'check_id' => 'nullable|exists:t_ppic_material_check,id',
        ]);

        $poItem = PurchaseOrderItem::with(['formula.details.ingredientMaster', 'formula.details.supplier'])->findOrFail($request->po_item_id);

        if (!$poItem->formula || $poItem->formula->status !== 'release') {
            return response()->json(['success' => false, 'message' => 'Formula belum release.'], 422);
        }

        $existingDetails = collect();
        $bookedIngredientIds = collect();
        $consumedIngredientIds = collect();
        $bookedPendingDetails = collect();
        $bookedConsumedDetails = collect();
        $poNumber = null;
        if ($request->check_id) {
            $existingDetails = PpicMaterialCheckDetail::with('prItem.procurementOrderItems.procurementOrder')
                ->where('check_id', $request->check_id)
                ->whereNotNull('pr_item_id')
                ->get()
                ->keyBy('formula_detail_id');

            $check = PpicMaterialCheck::find($request->check_id);
            if ($check && $check->purchaseOrder) {
                $poNumber = $check->purchaseOrder->po_number;
                $reserves = StockReserve::where('reference_no', $poNumber)
                    ->whereIn('status', ['Pending', 'Consumed'])
                    ->where('ppic_material_check_id', $request->check_id)
                    ->whereHas('stock.ingredientTechnical')
                    ->with('stock.ingredientTechnical')
                    ->get();

                $pendingReserves = $reserves->where('status', 'Pending');
                $consumedReserves = $reserves->where('status', 'Consumed');

                $bookedIngredientIds = $pendingReserves
                    ->groupBy(fn($r) => $r->stock->ingredientTechnical->ingredient_master_id)
                    ->map->sum('qty_number');

                $consumedIngredientIds = $consumedReserves
                    ->groupBy(fn($r) => $r->stock->ingredientTechnical->ingredient_master_id)
                    ->map->sum('qty_number');

                $bookedPendingDetails = $pendingReserves
                    ->groupBy(fn($r) => $r->stock->ingredientTechnical->ingredient_master_id)
                    ->map(function ($group) {
                        return $group->map(fn($r) => [
                            'batch_number'   => $r->stock->batch_number ?? '-',
                            'qty'            => (float) $r->qty_number,
                        ]);
                    });

                $bookedConsumedDetails = $consumedReserves
                    ->groupBy(fn($r) => $r->stock->ingredientTechnical->ingredient_master_id)
                    ->map(function ($group) {
                        return $group->map(fn($r) => [
                            'batch_number'   => $r->stock->batch_number ?? '-',
                            'qty'            => (float) $r->qty_number,
                        ]);
                    });
            }
        }

        $nettoProduk = (float) $poItem->netto;
        $qtyProduksi = (float) $request->qty_produksi;
        $overheadType = $request->overhead_type ?? 'None';
        $overheadValue = (float) ($request->overhead_value ?? 0);

        $totalProduksi = $this->service->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);
        $materialNeeds = $this->service->checkStockAvailability($this->service->calculateMaterialNeeds($poItem->formula->details, $totalProduksi));

        $unlimitedIds = IngredientsTechnical::whereIn('ingredient_master_id', $materialNeeds->pluck('ingredient_master_id'))
            ->where('is_unlimited', true)
            ->pluck('ingredient_master_id')
            ->unique()
            ->toArray();

        $today = Carbon::today()->toDateString();

        $details = $materialNeeds->map(function ($need) use ($poItem, $existingDetails, $unlimitedIds, $bookedIngredientIds, $consumedIngredientIds, $bookedPendingDetails, $bookedConsumedDetails, $today) {
            $formulaDetail = $poItem->formula->details->firstWhere('id', $need['formula_detail_id']);
            $existing = $existingDetails->get($need['formula_detail_id']);
            $poSent = false;
            if ($existing) {
                $poItemRel = $existing->prItem?->procurementOrderItems->first();
                $poSent = $poItemRel && $poItemRel->procurementOrder && in_array($poItemRel->procurementOrder->status, ['Sent', 'InDelivery', 'Completed']);
            }

            $isUnlimited = in_array($need['ingredient_master_id'], $unlimitedIds);
            $status = $isUnlimited ? 'CUKUP' : $need['status_ketersediaan'];
            $kekurangan = $isUnlimited ? 0 : round($need['selisih_kekurangan'], 3);
            $stok = $isUnlimited ? null : round($need['stok_gudang'], 3);

            $pendingQty = (float) ($bookedIngredientIds->get($need['ingredient_master_id']) ?? 0);
            $consumedQty = (float) ($consumedIngredientIds->get($need['ingredient_master_id']) ?? 0);
            $totalBooked = $pendingQty + $consumedQty;
            $isBooked = $totalBooked >= round($need['qty_kebutuhan'], 3);
            if ($isBooked) {
                $status = 'CUKUP';
                $kekurangan = 0;
            }

            $pendingDetails = $bookedPendingDetails ? $bookedPendingDetails->get($need['ingredient_master_id']) : collect();
            $consumedDetails = $bookedConsumedDetails ? $bookedConsumedDetails->get($need['ingredient_master_id']) : collect();

            return [
                'id' => $need['formula_detail_id'],
                'ingredient_master_id' => $need['ingredient_master_id'],
                'nama_bahan' => optional($formulaDetail->ingredientMaster)->name ?? '-',
                'supplier' => optional($formulaDetail->supplier)->full_name ?? '-',
                'percentage' => (float) $need['percentage'],
                'qty_kebutuhan' => round($need['qty_kebutuhan'], 3),
                'stok_gudang' => $isUnlimited ? null : round($need['stok_gudang'], 3),
                'status_ketersediaan' => $status,
                'selisih_kekurangan' => $kekurangan,
                'is_unlimited' => $isUnlimited,
                'pr_submitted' => !is_null($existing),
                'pr_item_id' => $existing?->pr_item_id,
                'po_sent' => $poSent,
                'is_booked' => $isBooked,
                'booked_pending_qty' => $pendingQty,
                'booked_consumed_qty' => $consumedQty,
                'booked_pending_details' => $pendingDetails?->toArray() ?? [],
                'booked_consumed_details' => $consumedDetails?->toArray() ?? [],
            ];
        });

        return response()->json([
            'success' => true,
            'total_produksi' => round($totalProduksi, 3),
            'netto' => $nettoProduk,
            'details' => $details,
            'uom' => 'gr',
        ]);
    }

    public function cancelPurchaseRequest(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'detail_id' => 'required|integer|exists:t_formula_detail,id',
        ]);

        try {
            $formulaDetail = FormulaDetail::findOrFail($request->detail_id);

            $detail = PpicMaterialCheckDetail::where('check_id', $check)->where('formula_detail_id', $formulaDetail->id)->whereNotNull('pr_item_id')->first();

            if (!$detail) {
                return response()->json(['success' => false, 'message' => 'Tidak ada pengajuan yang bisa dibatalkan.'], 422);
            }

            $prNumber = null;
            DB::transaction(function () use ($detail, &$prNumber) {
                $prItem = PurchaseRequestItem::find($detail->pr_item_id);
                if ($prItem) {
                    $pr = PurchaseRequest::find($prItem->purchase_request_id);
                    $prNumber = $pr?->request_number;
                    $prItem->delete();
                    if ($pr && $pr->items()->count() === 0) {
                        $pr->delete();
                    }
                }
                $detail->update(['pr_item_id' => null]);
            });

            $targetDivs = Division::whereIn('code_div', ['PUR', 'BLS'])->get();
            foreach ($targetDivs as $targetDiv) {
                Notification::create([
                    'title' => 'PR Dibatalkan — ' . ($prNumber ?? '-'),
                    'message' => Auth::user()->name . ' membatalkan pengajuan pembelian <strong>' . ($formulaDetail->ingredientMaster?->name ?? '-') . '</strong>. PR ' . ($prNumber ?? '-') . ' telah dihapus.',
                    'type' => 'warning',
                    'redirect_url' => route('purchase-requests.index'),
                    'from_user_id' => Auth::id(),
                    'to_division_id' => $targetDiv->id,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Pengajuan berhasil dibatalkan.']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function getPrProgress(Request $request)
    {
        $prItemId = $request->pr_item_id;

        if (!$prItemId) {
            return response()->json(['error' => 'PR Item ID diperlukan'], 400);
        }

        $prItem = PurchaseRequestItem::with([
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

        $fmt = fn($val) => rtrim(rtrim(number_format((float)$val, 3, ',', '.'), '0'), ',');

        $statusLabel = [
            'Pending'  => 'Menunggu Review',
            'Approved' => 'Disetujui',
            'Partial'  => 'Disetujui Sebagian',
            'Rejected' => 'Ditolak',
            'Hold'     => 'Ditahan',
        ];

        $qcLabel = [
            'Check QC'  => 'Sedang Diperiksa QC',
            'Release'   => 'Lulus QC',
            'Tolak'     => 'Ditolak QC',
            'Karantina' => 'Karantina',
        ];

        $step1 = [
            'title'    => 'Permintaan Pembelian (PR) Dibuat',
            'subtitle' => $pr->request_number . ' &nbsp;·&nbsp; ' . $pr->request_date->format('d/m/Y'),
            'detail'   => 'Dibuat oleh: <strong>' . ($pr->requester->name ?? '-') . '</strong>',
            'status'   => 'done',
            'icon'     => 'fa-file-text-o',
        ];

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

        $poItems = $prItem->procurementOrderItems;
        if ($poItems->isNotEmpty()) {
            $poItem    = $poItems->first();
            $po        = $poItem->procurementOrder;
            $poUom     = $poItem->uom->symbol ?? '';
            $poQty     = $fmt($poItem->quantity);
            $poQtyRcv  = $fmt($poItem->qty_received ?? 0);
            $poStatus  = ProcurementOrder::$statusMap[$po->status]['label'] ?? $po->status;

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

        $step4 = [
            'title'    => 'Penerimaan Gudang',
            'subtitle' => 'Belum diterima',
            'detail'   => 'Barang belum diterima di gudang',
            'status'   => 'pending',
            'icon'     => 'fa-truck',
        ];

        if ($poItems->isNotEmpty()) {
            $po            = $poItems->first()->procurementOrder;
            $goodsReceipts = GoodsReceipt::where('procurement_order_id', $po->id)->get();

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
                }
            }
        }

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

            $stocks = Stock::where('po_reference', $po->po_number)
                ->where(function($q) use ($poItem, $prItem) {
                    if ($poItem->item_id) {
                        $q->where('item_id', $poItem->item_id);
                    } elseif ($prItem->item_id) {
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

            $stocks = Stock::where('po_reference', $po->po_number)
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

    public function bulkCreatePurchaseRequest(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.detail_id'  => 'required|integer|exists:t_formula_detail,id',
            'items.*.qty'        => 'required|numeric|min:0.001',
            'items.*.supplier_id' => 'nullable|exists:m_supplier,id',
            'required_date'      => 'required|date',
            'notes'              => 'nullable|string|max:500',
        ]);

        try {
            $checkData = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product.brand'])->findOrFail($check);
            $prodName = $checkData->poItem?->product?->name ?? '-';
            $brandName = $checkData->poItem?->product?->brand?->brand_name;
            $prodDisplay = $prodName . ($brandName ? ' (' . $brandName . ')' : '');

            $created = 0;
            $errors = [];

            DB::transaction(function () use ($request, $checkData, &$created, &$errors) {
                foreach ($request->items as $item) {
                    $formulaDetail = FormulaDetail::with('ingredientMaster')->find($item['detail_id']);
                    if (!$formulaDetail || !$formulaDetail->ingredientMaster) {
                        $errors[] = 'Detail #' . $item['detail_id'] . ' tidak valid.';
                        continue;
                    }

                    $detail = PpicMaterialCheckDetail::firstOrNew([
                        'check_id' => $checkData->id,
                        'formula_detail_id' => $formulaDetail->id,
                    ]);
                    if (!$detail->exists) {
                        $detail->fill([
                            'ingredient_master_id' => $formulaDetail->ingredient_master_id,
                            'original_ingredient_master_id' => $formulaDetail->ingredient_master_id,
                            'supplier_id' => $formulaDetail->supplier_id,
                            'percentage' => $formulaDetail->percentage,
                            'qty_kebutuhan' => $item['qty'],
                            'selisih_kekurangan' => $item['qty'],
                            'status_ketersediaan' => 'KURANG',
                        ])->save();
                    }

                    if ($detail->pr_item_id) {
                        $errors[] = ($formulaDetail->ingredientMaster->name ?? '-') . ' sudah diajukan.';
                        continue;
                    }

                    $prefix = 'PR/' . date('Y/m');
                    $last = PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                        ->orderBy('id', 'desc')
                        ->first();
                    $seq = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                    $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                    $pr = PurchaseRequest::create([
                        'request_number' => $prNumber,
                        'request_date' => now()->toDateString(),
                        'requester_id' => Auth::id(),
                        'note' => $request->notes ?? 'Pengajuan massal dari PPIC Material Check',
                        'stage' => 'purchasing',
                    ]);

                    $ingTechId = $formulaDetail->ingredient_master_id;
                    if ($formulaDetail->ingredientMaster) {
                        $ingTech = $formulaDetail->ingredientMaster->technicalIngredients()
                            ->when($formulaDetail->supplier_id, fn($q) => $q->where('supplier_id', $formulaDetail->supplier_id))
                            ->first();
                        $ingTechId = $ingTech?->id ?? $formulaDetail->ingredient_master_id;
                    }

                    $prItem = $pr->items()->create([
                        'item_type'      => 'INGREDIENT',
                        'item_model'     => 'IngredientsTechnical',
                        'item_id'        => $ingTechId,
                        'item_name'      => $formulaDetail->ingredientMaster->name ?? '-',
                        'supplier_id'    => $item['supplier_id'] ?? null,
                        'quantity'       => $item['qty'],
                        'uom_id'         => 1,
                        'required_date'  => $request->required_date,
                        'note'           => $request->notes,
                        'warehouse_status' => 'Skipped',
                    ]);

                    $detail->update(['pr_item_id' => $prItem->id]);
                    $created++;
                }
            });

            if ($created > 0) {
                $notifTitle = 'PR Massal dari PPIC — Perlu Review Purchasing';
                $notifMsg = Auth::user()->name . ' mengajukan <strong>' . $created . ' item</strong> pembelian untuk Produk ' . $prodDisplay . ' (PO: ' . $checkData->purchaseOrder->po_number . '). Silakan proses pembelian.';
                $targetDivs = Division::whereIn('code_div', ['PUR', 'BLS'])->get();
                foreach ($targetDivs as $targetDiv) {
                    Notification::create([
                        'title' => $notifTitle,
                        'message' => $notifMsg,
                        'type' => 'info',
                        'redirect_url' => route('purchase-requests.index'),
                        'from_user_id' => Auth::id(),
                        'to_division_id' => $targetDiv->id,
                    ]);
                }
            }

            $msg = 'Berhasil mengajukan <strong>' . $created . '</strong> item pembelian.';
            if (!empty($errors)) {
                $msg .= ' Gagal: ' . implode(', ', $errors);
            }

            return response()->json(['success' => true, 'message' => $msg, 'created' => $created]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function bulkBooking(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'items'                       => 'required|array|min:1',
            'items.*.formula_detail_id'   => 'required|integer|exists:t_formula_detail,id',
            'items.*.batches'             => 'required|array|min:1',
            'items.*.batches.*.stock_id'  => 'required|exists:t_stock,id',
            'items.*.batches.*.qty'       => 'required|numeric|min:0.001',
            'keterangan'                  => 'nullable|string',
        ]);

        try {
            $checkData = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product'])->findOrFail($check);
            $userId = Auth::id();
            $keterangan = $request->keterangan ?? 'Booking massal dari PPIC';

            $totalBatches = 0;
            $allBatchNumbers = [];
            $errors = [];

            DB::transaction(function () use ($request, $checkData, $userId, $keterangan, &$totalBatches, &$allBatchNumbers, &$errors) {
                foreach ($request->items as $itemIdx => $itemData) {
                    $formulaDetail = FormulaDetail::with('ingredientMaster')->find($itemData['formula_detail_id']);
                    if (!$formulaDetail || !$formulaDetail->ingredientMaster) {
                        $errors[] = 'Item #' . ($itemIdx + 1) . ' tidak valid.';
                        continue;
                    }

                    $batchNumbers = [];
                    foreach ($itemData['batches'] as $batchData) {
                        $stock = Stock::find($batchData['stock_id']);
                        if (!$stock) continue;

                        $qty = (float) $batchData['qty'];
                        if ($qty <= 0) continue;

                        $reserve = $this->stockService->bookStock(
                            $stock,
                            $qty,
                            $checkData->purchaseOrder->po_number,
                            $keterangan,
                            $userId
                        );

                        $reserve->update([
                            'referensi_product'     => $checkData->poItem?->product?->name ?? '-',
                            'product_id'            => $checkData->poItem?->product_id,
                            'ppic_material_check_id' => $checkData->id,
                        ]);

                        $batchNumbers[] = $stock->batch_number;
                    }

                    $totalBatches += count($batchNumbers);
                    $allBatchNumbers = array_merge($allBatchNumbers, $batchNumbers);
                }
            });

            if ($totalBatches > 0) {
                $whsDiv = Division::where('code_div', 'WHS')->first();
                $productName = $checkData->poItem?->product?->name ?? '-';
                if ($whsDiv) {
                    Notification::create([
                        'title'          => 'Booking Massal Bahan Baku oleh PPIC',
                        'message'        => Auth::user()->name . ' melakukan booking massal untuk PO ' . $checkData->purchaseOrder->po_number . ' (Produk: ' . $productName . ', ' . $totalBatches . ' batch). Silakan lakukan penurunan stok.',
                        'type'           => 'info',
                        'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $whsDiv->id,
                    ]);
                }
            }

            $msg = 'Berhasil booking <strong>' . $totalBatches . ' batch</strong>.';
            if (!empty($errors)) {
                $msg .= ' Gagal: ' . implode(', ', $errors);
            }

            return response()->json(['success' => true, 'message' => $msg]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function bulkCancelPurchaseRequest(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'detail_ids' => 'required|array|min:1',
            'detail_ids.*' => 'required|integer|exists:t_formula_detail,id',
        ]);

        try {
            $checkData = PpicMaterialCheck::with('purchaseOrder')->findOrFail($check);
            $cancelled = 0;
            $errors = [];

            foreach ($request->detail_ids as $detailId) {
                try {
                    $formulaDetail = FormulaDetail::find($detailId);
                    if (!$formulaDetail) { $errors[] = 'Detail #' . $detailId . ' tidak ditemukan.'; continue; }

                    $detail = PpicMaterialCheckDetail::where('check_id', $check)->where('formula_detail_id', $formulaDetail->id)->whereNotNull('pr_item_id')->first();
                    if (!$detail) { $errors[] = ($formulaDetail->ingredientMaster->name ?? '-') . ' tidak memiliki pengajuan aktif.'; continue; }

                    $prNumber = null;
                    DB::transaction(function () use ($detail, &$prNumber) {
                        $prItem = PurchaseRequestItem::find($detail->pr_item_id);
                        if ($prItem) {
                            $pr = PurchaseRequest::find($prItem->purchase_request_id);
                            $prNumber = $pr?->request_number;
                            $prItem->delete();
                            if ($pr && $pr->items()->count() === 0) {
                                $pr->delete();
                            }
                        }
                        $detail->update(['pr_item_id' => null]);
                    });

                    $cancelled++;
                } catch (Exception $e) {
                    $errors[] = 'Detail #' . $detailId . ': ' . $e->getMessage();
                }
            }

            if ($cancelled > 0) {
                $notifTitle = 'Beberapa PR Dibatalkan oleh PPIC';
                $notifMsg = Auth::user()->name . ' membatalkan <strong>' . $cancelled . ' pengajuan</strong> pembelian untuk PO ' . $checkData->purchaseOrder->po_number . '.';
                $targetDivs = Division::whereIn('code_div', ['PUR', 'BLS'])->get();
                foreach ($targetDivs as $targetDiv) {
                    Notification::create([
                        'title' => $notifTitle,
                        'message' => $notifMsg,
                        'type' => 'warning',
                        'redirect_url' => route('purchase-requests.index'),
                        'from_user_id' => Auth::id(),
                        'to_division_id' => $targetDiv->id,
                    ]);
                }
            }

            $msg = 'Berhasil membatalkan <strong>' . $cancelled . '</strong> pengajuan.';
            if (!empty($errors)) $msg .= ' Gagal: ' . implode(', ', $errors);
            return response()->json(['success' => true, 'message' => $msg]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function bulkCancelBooking(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'detail_ids' => 'required|array|min:1',
            'detail_ids.*' => 'required|integer|exists:t_formula_detail,id',
        ]);

        try {
            $checkData = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product'])->findOrFail($check);
            $userId = Auth::id();
            $cancelled = 0;
            $errors = [];

            foreach ($request->detail_ids as $detailId) {
                try {
                    $formulaDetail = FormulaDetail::with('ingredientMaster')->find($detailId);
                    if (!$formulaDetail) { $errors[] = 'Detail #' . $detailId . ' tidak ditemukan.'; continue; }

                    $reserves = StockReserve::where('reference_no', $checkData->purchaseOrder->po_number)
                        ->where('status', 'Pending')
                        ->where('requester_id', $checkData->created_by)
                        ->where('ppic_material_check_id', $checkData->id)
                        ->whereHas('stock.ingredientTechnical', function ($q) use ($formulaDetail) {
                            $q->where('ingredient_master_id', $formulaDetail->ingredient_master_id);
                        })
                        ->get();

                    if ($reserves->isEmpty()) {
                        $errors[] = ($formulaDetail->ingredientMaster->name ?? '-') . ' tidak memiliki booking aktif.';
                        continue;
                    }

                    DB::transaction(function () use ($reserves, $userId) {
                        foreach ($reserves as $reserve) {
                            $locked = Stock::lockForUpdate()->findOrFail($reserve->stock_id);
                            $locked->qty_reserved  -= $reserve->qty_number;
                            $locked->qty_available += $reserve->qty_number;
                            $locked->last_updated   = now();
                            $locked->save();
                            $reserve->delete();
                        }
                    });

                    $cancelled++;
                } catch (Exception $e) {
                    $errors[] = 'Detail #' . $detailId . ': ' . $e->getMessage();
                }
            }

            if ($cancelled > 0) {
                $whsDiv = Division::where('code_div', 'WHS')->first();
                if ($whsDiv) {
                    Notification::create([
                        'title'          => 'Pembatalan Booking Massal oleh PPIC',
                        'message'        => Auth::user()->name . ' membatalkan booking <strong>' . $cancelled . ' item</strong> untuk PO ' . $checkData->purchaseOrder->po_number . '. Stok dikembalikan ke gudang.',
                        'type'           => 'warning',
                        'redirect_url'   => route('warehouse.gudang-bb.booking-releases'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $whsDiv->id,
                    ]);
                }
            }

            $msg = 'Berhasil membatalkan booking <strong>' . $cancelled . '</strong> item.';
            if (!empty($errors)) $msg .= ' Gagal: ' . implode(', ', $errors);
            return response()->json(['success' => true, 'message' => $msg]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }
}
