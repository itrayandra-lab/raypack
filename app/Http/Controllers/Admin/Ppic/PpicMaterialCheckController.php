<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Division;
use App\Models\PenimbanganItem;
use App\Models\ProductionItem;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\FormulaSpecification;
use App\Models\GoodsReceipt;
use App\Models\IngredientBreakdown;
use App\Models\IngredientMaster;
use App\Models\IngredientsTechnical;
use App\Models\Notification;
use App\Models\PpicMaterialCheck;
use App\Models\PpicMaterialCheckDetail;
use App\Models\PpicMaterialCheckDetailHistory;
use App\Models\ProcurementOrder;
use App\Models\Product;
use App\Models\ProductHistory;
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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use App\Models\ChatActionRequest;
use App\Helpers\QuantityFormatter;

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
            $query = PurchaseOrderItem::with(['purchaseOrder.customer', 'product.brand', 'formula', 'uom', 'materialChecks.reserves.stock.ingredientTechnical', 'materialChecks.creator', 'materialChecks.uom'])
                ->whereHas('purchaseOrder.category', function ($q) {
                    $q->where('code', 'FG')->orWhere('name', 'Finish Good');
                })
                ->whereHas('purchaseOrder.statusOrder', function ($q) {
                    $q->whereIn('code', ['CONFIRMED_PO', 'CONFIRM_PO']);
                });
            $query->orderByRaw("
                CASE
                    WHEN ppic_material_pin = 1 THEN 0
                    WHEN status_po_ingredient IN ('process', 'pending')
                         AND NOT EXISTS (SELECT 1 FROM t_ppic_material_check mc WHERE mc.po_item_id = t_purchase_orders_items.id)
                    THEN 1
                    WHEN status_po_ingredient IN ('process', 'pending') THEN 2
                    ELSE 3
                END
            ");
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
                        $q->whereRaw('(SELECT COALESCE(SUM(mc.qty_produksi), 0) FROM t_ppic_material_check mc WHERE mc.po_item_id = t_purchase_orders_items.id) < qty')->orWhereHas('materialChecks.reserves', function ($q2) {
                            $q2->where('status', 'Pending');
                        });
                    });
                } elseif ($sf === 'baru_dicek') {
                    $query->whereHas('materialChecks', function ($q) {
                        $q->whereDoesntHave('reserves');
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

                    $pinClass = $item->ppic_material_pin ? 'btn-warning' : 'btn-default';
                    $pinSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>';

                    $produkHtml = '<i class="fa fa-cube" style="color:#999;"></i> <strong>' . e($display) . '</strong>'
                        . ' <button type="button" class="btn btn-default btn-xs btn-repeat-history" data-po-item="' . $item->id . '" title="Lihat Repeat Order" style="padding:1px 5px;font-size:11px;"><i class="fa fa-history" style="color:#8bc34a;"></i></button>'
                        . ' <button type="button" class="btn ' . $pinClass . ' btn-xs btn-toggle-pin" data-po-item="' . $item->id . '" title="Toggle PIN" style="padding:1px 5px;font-size:11px;">' . $pinSvg . '</button>';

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
                    $scaleUpBadge = !empty($item->is_scaleup) ? ' <span class="label label-info">Scale Up</span>' : '';
                    $noteHtml = !empty($item->notes)
                        ? '<div style="margin-top:4px;font-size:10px;font-style:italic;color:#3c763d;background:#f0f9ec;border-left:3px solid #5cb85c;padding:3px 8px;border-radius:0 3px 3px 0;"><i class="fa fa-quote-left" style="margin-right:4px;opacity:.6;"></i>' . e($item->notes) . '</div>'
                        : '';
                    return '<small class="text-muted">' . e($formulaNo) . '</small><br>' . $badge . $scaleUpBadge . $noteHtml;
                })
                ->addColumn('progress', function ($item) {
                    $checks = $item->materialChecks;
                    $poQty = (float) $item->qty;
                    $checked = $checks ? (float) $checks->sum('qty_produksi') : 0;
                    $selisih = $poQty - $checked;

                    if ($selisih > 0) {
                        return '<span style="color:#856404;">Sisa ' . number_format($selisih, 0, ',', '.') . ' pcs</span>';
                    } elseif ($selisih == 0) {
                        return '<span style="color:#28a745;">Pas</span>';
                    } else {
                        return '<span style="color:#d9534f;">Lebih ' . number_format(abs($selisih), 0, ',', '.') . ' pcs</span>';
                    }
                })
                ->addColumn('cek_bahan', function ($item) {
                    $checks = $item->materialChecks;
                    if ($checks && $checks->isNotEmpty()) {
                        $html = '<div style="line-height:1.7;">';
                        $formulaDetails = $item->formula?->details;
                        $ingredientIds = $formulaDetails ? $formulaDetails->pluck('ingredient_master_id')->unique()->filter() : collect();
                        $unlimitedIds = IngredientsTechnical::whereIn('ingredient_master_id', $ingredientIds)->where('is_unlimited', true)->pluck('ingredient_master_id')->unique();
                        $totalItems = $ingredientIds->count();
                        foreach ($checks as $i => $c) {
                            $reserves = $c->reserves->where('status', '!=', 'Cancelled');
                            $bookedItems = $reserves->pluck('stock.ingredientTechnical.ingredient_master_id')->unique()->filter()->merge($unlimitedIds)->unique()->intersect($ingredientIds)->count();
                            $consumedCount = $reserves->where('status', 'Consumed')->count();

                            $allBooked = $bookedItems >= $totalItems;
                            $badge = match (true) {
                                $allBooked && $consumedCount > 0 => '<span class="label label-success" style="font-size:10px;">Selesai</span>',
                                $allBooked => '<span class="label label-info" style="font-size:10px;">Lengkap</span>',
                                $c->booking_status === 'Ada Booking Aktif' => '<span class="label label-warning" style="font-size:10px;">Booking Aktif</span>',
                                default => '<span class="label label-default" style="font-size:10px;background:#6c757d;color:#fff;">Belum Booking</span>',
                            };

                            $qtyFormatted = $c->qty_produksi ? number_format((float) $c->qty_produksi, 0, ',', '.') : '0';
                            $satuan = in_array($c->uom?->symbol, ['kg', 'L']) ? $c->uom->symbol : 'pcs';

                            $tglSesi = $c->created_at ? \Carbon\Carbon::parse($c->created_at)->format('d/m/Y H:i') : '';
                            $detailUrl = route('ppic.material-check.show', $c->id);
                            $html .= '<a href="' . $detailUrl . '" style="color:inherit;text-decoration:none;display:flex;align-items:center;gap:8px;flex-wrap:wrap;border-bottom:' . ($i + 1 < $checks->count() ? '1px dashed #e0e0e0' : 'none') . ';padding:4px 0;border-radius:3px;font-style:normal !important;" onmouseover="this.style.background=\'#eef6ff\';this.style.textDecoration=\'underline\'" onmouseout="this.style.background=\'transparent\';this.style.textDecoration=\'none\'">';
                            $html .= '<i class="fa fa-external-link" style="font-size:10px;color:#337ab7;min-width:14px;"></i> <strong style="font-size:11px;min-width:38px;">Check ' . ($i + 1) . '</strong>';
                            $html .= '<span style="font-size:11px;color:#999;">' . $tglSesi . '</span>';
                            $html .= '<span style="font-size:11px;color:#666;min-width:70px;">' . $qtyFormatted . ' ' . e($satuan) . '</span>';
                            $html .= $badge;
                            $html .= '<small style="font-size:11px;color:#888;">' . $bookedItems . '/' . $totalItems . ' dibooking (' . $consumedCount . ' turun)</small>';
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
            $q->where('code', 'FG')->orWhere('name', 'Finish Good');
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

        $existingChecks = PpicMaterialCheck::with(['creator', 'reserves.stock', 'uom'])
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
            $uomId = $poItem->uom_id
                ?? $poItem->product?->variants()?->where('netto', $netto)?->value('uom_id')
                ?? $poItem->product?->variants()?->value('uom_id');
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
                'uom_id' => $uomId,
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

        $ingredientMasterIds = $formula->details->pluck('ingredient_master_id')->filter()->unique()->toArray();

        $breakdownMap = [];
        if (!empty($ingredientMasterIds)) {
            $technicals = \App\Models\IngredientsTechnical::with(['breakdowns.childIngredient.supplier', 'supplier'])
                ->whereIn('ingredient_master_id', $ingredientMasterIds)
                ->get();

            // Collect all child ingredient IDs for stock lookup
            $childTechIds = [];
            foreach ($technicals as $tech) {
                foreach ($tech->breakdowns as $bd) {
                    if ($bd->child_ingredient_id) {
                        $childTechIds[] = $bd->child_ingredient_id;
                    }
                }
            }
            $childTechIds = array_unique($childTechIds);

            // Query stock for all child ingredients
            $childStockMap = [];
            if (!empty($childTechIds)) {
                $childStocks = \App\Models\Stock::where('item_type', 'IngredientsTechnical')
                    ->where('status_qc', 'Release')
                    ->whereIn('item_id', $childTechIds)
                    ->where('qty_available', '>', 0)
                    ->selectRaw('item_id, SUM(qty_available) as total_available')
                    ->groupBy('item_id')
                    ->pluck('total_available', 'item_id')
                    ->toArray();
                $childStockMap = $childStocks;
            }

            // Also need parent kebutuhan to calculate child kebutuhan
            $totalProduksiGram = (float) ($data->total_produksi ?? 0);

            foreach ($technicals as $tech) {
                if ($tech->breakdowns->isNotEmpty()) {
                    $masterId = $tech->ingredient_master_id;
                    if (!isset($breakdownMap[$masterId])) {
                        $breakdownMap[$masterId] = [];
                    }

                    // Find parent formula detail for kebutuhan calculation
                    $parentFd = $formula->details->firstWhere('ingredient_master_id', $masterId);
                    $parentPercentage = $parentFd ? (float) $parentFd->percentage : 0;
                    $parentKebutuhan = round($totalProduksiGram * $parentPercentage / 100, 3);
                    $parentKebutuhanRounded = \App\Helpers\QuantityFormatter::roundToTwoDecimals($parentKebutuhan);

                    $breakdownMap[$masterId][] = [
                        'technical_id'     => $tech->id,
                        'technical_name' => $tech->ingredient_name,
                        'supplier_name' => optional($tech->supplier)->full_name ?? '-',
                        'parent_kebutuhan' => $parentKebutuhan,
                        'breakdowns' => $tech->breakdowns->map(function ($bd) use ($childStockMap, $parentKebutuhanRounded) {
                            $childTechId = $bd->child_ingredient_id;
                            $childStock = (float) ($childStockMap[$childTechId] ?? 0);
                            $childPercentage = (float) $bd->percentage;
                            $childKebutuhan = round($parentKebutuhanRounded * $childPercentage / 100, 2);
                            $status = $childStock >= $childKebutuhan ? 'CUKUP' : 'KURANG';
                            $kekurangan = max(0, round($childKebutuhan - $childStock, 3));

                            return [
                                'child_id'         => $childTechId,
                                'child_name'       => optional($bd->childIngredient)->ingredient_name ?? '-',
                                'child_supplier'   => optional(optional($bd->childIngredient)->supplier)->full_name ?? '-',
                                'percentage'       => $childPercentage,
                                'kebutuhan'        => $childKebutuhan,
                                'stok_tersedia'    => $childStock,
                                'status'           => $status,
                                'kekurangan'       => $kekurangan,
                                'pr_submitted'     => false,
                                'pr_item_id'       => null,
                                'po_sent'          => false,
                            ];
                        }),
                    ];
                }
            }
        }

        return view('pages.admin.ppic.material_check.show', compact('data', 'po', 'poItem', 'formula', 'page', 'breakdownMap'));
    }

    public function calculatorPrint(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);

        $request->validate([
            'po_item_id'      => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi'    => 'required|numeric|min:0.001',
            'overhead_type'   => 'in:Persentase,Nominal,None',
            'overhead_value'  => 'numeric|min:0',
        ]);

        $poItem = PurchaseOrderItem::with([
            'purchaseOrder.customer',
            'product.brand',
            'formula.details.ingredientMaster',
            'formula.details.supplier',
            'uom',
        ])->findOrFail($request->po_item_id);

        if (!$poItem->formula || $poItem->formula->status !== 'release') {
            abort(422, 'Formula belum release.');
        }

        $nettoProduk = (float) $poItem->netto;
        $qtyProduksi = (float) $request->qty_produksi;
        $overheadType = $request->overhead_type ?? 'None';
        $overheadValue = (float) ($request->overhead_value ?? 0);

        $totalProduksi = $this->service->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);
        $materialNeeds = $this->service->checkStockAvailability(
            $this->service->calculateMaterialNeeds($poItem->formula->details, $totalProduksi)
        );

        $unlimitedIds = \App\Models\IngredientsTechnical::whereIn('ingredient_master_id', $materialNeeds->pluck('ingredient_master_id'))
            ->where('is_unlimited', true)
            ->pluck('ingredient_master_id')
            ->unique()
            ->toArray();

        $uomSymbol = $poItem->uom ? $poItem->uom->symbol : 'gr';

        $details = $materialNeeds->map(function ($need) use ($poItem, $unlimitedIds) {
            $formulaDetail = $poItem->formula->details->firstWhere('id', $need['formula_detail_id']);
            $isUnlimited = in_array($need['ingredient_master_id'], $unlimitedIds);
            $status = $isUnlimited ? 'CUKUP' : $need['status_ketersediaan'];
            $kekurangan = $isUnlimited ? 0 : round($need['selisih_kekurangan'], 3);
            $stok = $isUnlimited ? null : round($need['stok_gudang'], 3);

            return [
                'nama_bahan'          => optional($formulaDetail->ingredientMaster)->name ?? '-',
                'supplier'            => optional($formulaDetail->supplier)->full_name ?? '-',
                'percentage'          => (float) $need['percentage'],
                'qty_kebutuhan'       => round($need['qty_kebutuhan'], 3),
                'stok_gudang'         => $stok,
                'status_ketersediaan' => $status,
                'selisih_kekurangan'  => $kekurangan,
                'is_unlimited'        => $isUnlimited,
            ];
        })->toArray();

        $fpdf = new \App\Fpdf\MaterialCheckCalculatorPrintFpdf(
            $poItem,
            $totalProduksi,
            $nettoProduk,
            $qtyProduksi,
            $overheadType,
            $overheadValue,
            $details,
            $uomSymbol
        );

        $content = $fpdf->build();

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fpdf->getFilename() . '"',
        ]);
    }

    public function getDetailHistory($check)
    {
        $check = PpicMaterialCheck::findOrFail($check);
        $history = PpicMaterialCheckDetailHistory::with('creator', 'ingredientMaster')
            ->where('check_id', $check->id)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($h) {
                $userName = $h->creator ? $h->creator->name : 'Sistem';
                $ingName  = $h->ingredientMaster ? $h->ingredientMaster->name : '-';
                $old = $h->old_value ? json_decode($h->old_value, true) : null;
                $new = $h->new_value ? json_decode($h->new_value, true) : null;

                $oldIngName = $old && isset($old['ingredient_master_id']) ? IngredientMaster::find($old['ingredient_master_id'])?->name ?? '-' : '-';
                $desc = match ($h->action) {
                    'tambah_bahan'  => "<strong>{$ingName}</strong> ditambahkan ke formula",
                    'hapus_bahan'   => "<strong>{$ingName}</strong> dihapus dari formula",
                    'ubah_persen'   => "<strong>{$ingName}</strong> persentase: {$old['percentage']}% -> {$new['percentage']}%",
                    'ganti_bahan'   => "<strong>{$oldIngName}</strong> diganti menjadi <strong>{$ingName}</strong>",
                    'ganti_supplier'=> "<strong>{$ingName}</strong> - supplier diubah",
                    'booking'       => "<strong>{$ingName}</strong> booking batch {$new['batch']} qty {$new['qty']}",
                    'cancel_booking'=> "<strong>{$ingName}</strong> booking dibatalkan",
                    'create_pr'     => "<strong>{$ingName}</strong> PR diajukan: {$new['pr_number']}",
                    'cancel_pr'     => "<strong>{$ingName}</strong> PR dibatalkan",
                    default         => $h->action,
                };

                return [
                    'id'         => $h->id,
                    'deskripsi'  => $desc,
                    'user'       => $userName,
                    'waktu'      => $h->created_at->format('d/m/Y H:i'),
                ];
            });

        return response()->json($history);
    }

    public function getRepeatOrders(Request $request)
    {
        $request->validate([
            'po_item_id' => 'required|integer',
        ]);

        $poItem = PurchaseOrderItem::with('purchaseOrder.category', 'purchaseOrder.statusOrder', 'purchaseOrder.customer')
            ->find($request->po_item_id);
        if (!$poItem) {
            return response()->json(['error' => 'PO item tidak ditemukan'], 404);
        }

        $statusCodes = ['CONFIRMED_PO', 'PROCESSING_PO', 'DONE_PO', 'CONFIRM_PO', 'PROCESS_PO'];
        $emptyResponse = [
            'match_by' => null,
            'match_label' => null,
            'pos' => [],
        ];

        if ($poItem->product?->name && trim($poItem->product->name) !== '') {
            $currentName = trim($poItem->product->name);
        } elseif ($poItem->description && trim($poItem->description) !== '') {
            $currentName = trim($poItem->description);
        } else {
            return response()->json($emptyResponse);
        }

        $matchBy = 'name';
        $matchLabel = 'nama produk sama';

        $maxRows = 1000;
        $otherItems = PurchaseOrderItem::query()
            ->select('t_purchase_orders_items.*')
            ->leftJoin('m_products', 'm_products.id', '=', 't_purchase_orders_items.product_id')
            ->whereRaw('LOWER(TRIM(COALESCE(m_products.name, t_purchase_orders_items.description))) = ?', [mb_strtolower($currentName)])
            ->whereHas('purchaseOrder.statusOrder', function ($q) use ($statusCodes) {
                $q->whereIn('code', $statusCodes);
            })
            ->orderBy(PurchaseOrder::select('po_date')->whereColumn('id', 't_purchase_orders_items.purchase_orders_id'), 'desc')
            ->with(['purchaseOrder.customer', 'purchaseOrder.statusOrder', 'purchaseOrder.category', 'product.brand', 'formula', 'uom'])
            ->limit($maxRows)
            ->get();

        $productIds = $otherItems->pluck('product_id')->filter()->unique()->values();
        if ($otherItems->isEmpty()) {
            return response()->json($emptyResponse + ['match_by' => $matchBy, 'match_label' => $matchLabel]);
        }
        $latestHistory = $productIds->isNotEmpty()
            ? ProductHistory::whereIn('product_id', $productIds)
                ->select('product_id', 'status', 'no_bpom', 'no_halal', 'no_kemenkes', 'created_at')
                ->orderBy('id')
                ->get()
                ->keyBy('product_id')
            : collect();

        $pos = $otherItems
            ->groupBy(fn ($i) => $i->purchase_orders_id)
            ->map(function ($items) use ($latestHistory, $poItem) {
                $first = $items->first();
                $po = $first->purchaseOrder;
                $prod = $first->product;
                $brandName = $prod && $prod->brand ? $prod->brand->brand_name : null;
                $productName = $prod ? $prod->name : ($first->description ?: '-');
                $produkDisplay = trim(($brandName ? $brandName . ' ' : '') . $productName);

                $hist = $first->product_id ? ($latestHistory[$first->product_id] ?? null) : null;
                $notifStatus = $hist?->status ?? $prod?->status;
                $notifNo = $hist?->no_bpom ?: ($prod?->no_bpom ?: ($prod?->no_halal ?: ($hist?->no_halal ?: $prod?->no_kemenkes)));

                return [
                    'purchase_order_id' => $po->id,
                    'is_current' => $po->id === (int) $poItem->purchase_orders_id,
                    'po_number' => $po->po_number,
                    'po_date_raw' => optional($po->po_date)->format('Y-m-d'),
                    'po_date' => optional($po->po_date)->format('d/m/Y'),
                    'customer' => $po->customer ? $po->customer->full_name : '-',
                    'qty' => (float) $items->sum('qty'),
                    'netto' => (float) $first->netto,
                    'uom' => optional($first->uom)->symbol,
                    'produk' => $produkDisplay,
                    'formula_no' => optional($first->formula)->formula_no,
                    'status_verif' => $first->status_verif,
                    'verif_note' => $first->notes,
                    'notif_status' => $notifStatus,
                    'notif_no' => $notifNo,
                    'notif_date' => optional($hist?->created_at)->format('d/m/Y'),
                    'kategori' => optional($po->category)->code ?: optional($po->category)->name,
                    'status' => $po->statusOrder ? $po->statusOrder->name : '-',
                    'url' => route('purchase-orders-in.show', $po->id),
                ];
            })
            ->values();

        return response()->json([
            'match_by' => $matchBy,
            'match_label' => $matchLabel,
            'pos' => $pos,
        ]);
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
            'child_ingredient_id' => 'nullable|integer',
            'supplier_id' => 'nullable|exists:m_supplier,id',
            'qty' => 'required|numeric|min:0.001',
            'required_date' => 'required|date',
            'submission_type' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $formulaDetail = FormulaDetail::with('ingredientMaster')->findOrFail($request->detail_id);
            $checkData = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product.brand'])->findOrFail($check);

            // Determine which ingredient to use (child or parent)
            $ingredientMaster = null;
            $ingredientName = '';
            $ingTechForPr = null;
            $childIngMasterId = null;
            if ($request->child_ingredient_id) {
                $childIngTech = IngredientsTechnical::with('ingredientMaster', 'supplier')
                    ->where('id', $request->child_ingredient_id)
                    ->first();
                if ($childIngTech) {
                    $ingredientName = $childIngTech->ingredient_name ?? '-';
                    $ingTechForPr = $childIngTech;
                    $ingredientMaster = $childIngTech->ingredientMaster;
                    $childIngMasterId = $childIngTech->ingredient_master_id;
                } else {
                    $ingredientMaster = $formulaDetail->ingredientMaster;
                    $ingredientName = $ingredientMaster?->name ?? '-';
                }
            } else {
                $ingredientMaster = $formulaDetail->ingredientMaster;
                $ingredientName = $ingredientMaster?->name ?? '-';
            }

            if (!$ingredientMaster) {
                return response()->json(['success' => false, 'message' => 'Bahan baku tidak ditemukan.'], 404);
            }

            $detail = PpicMaterialCheckDetail::firstOrNew([
                'check_id' => $checkData->id,
                'formula_detail_id' => $formulaDetail->id,
                'ingredient_master_id' => $childIngMasterId ?? $formulaDetail->ingredient_master_id,
            ]);
            if (!$detail->exists) {
                $detail
                    ->fill([
                        'ingredient_master_id' => $childIngMasterId ?? $formulaDetail->ingredient_master_id,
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

            DB::transaction(function () use ($request, $formulaDetail, $detail, $ingredientMaster, $ingredientName, $ingTechForPr, &$prItem, &$prNumber) {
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
                if ($ingTechForPr) {
                    $ingTechId = $ingTechForPr->id;
                } elseif ($ingredientMaster) {
                    $ingTech = $ingredientMaster->technicalIngredients()
                        ->when($formulaDetail->supplier_id, fn($q) => $q->where('supplier_id', $formulaDetail->supplier_id))
                        ->first();
                    $ingTechId = $ingTech?->id ?? $ingredientMaster->id;
                }

                $prItem = $pr->items()->create([
                    'item_type'      => 'INGREDIENT',
                    'item_model'     => 'IngredientsTechnical',
                    'item_id'        => $ingTechId,
                    'item_name'      => $ingredientName,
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
            $notifMsg = Auth::user()->name . ' mengajukan pembelian <strong>' . $ingredientName . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $checkData->purchaseOrder->po_number . ', No. PR: ' . ($prNumber ?? '-') . '). Silakan proses pembelian.';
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

            $reserves = StockReserve::where('status', 'Pending')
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
        if ($request->check_id) {
            $existingDetails = PpicMaterialCheckDetail::with('prItem.procurementOrderItems.procurementOrder')
                ->where('check_id', $request->check_id)
                ->whereNotNull('pr_item_id')
                ->get()
                ->keyBy('formula_detail_id');

            $check = PpicMaterialCheck::find($request->check_id);
            if ($check) {
                $reserves = StockReserve::whereIn('status', ['Pending', 'Consumed'])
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
                            'qty_formatted'  => QuantityFormatter::formatGoogleSheet($r->qty_number),
                        ]);
                    });

                $bookedConsumedDetails = $consumedReserves
                    ->groupBy(fn($r) => $r->stock->ingredientTechnical->ingredient_master_id)
                    ->map(function ($group) {
                        return $group->map(fn($r) => [
                            'batch_number'   => $r->stock->batch_number ?? '-',
                            'qty'            => (float) $r->qty_number,
                            'qty_formatted'  => QuantityFormatter::formatGoogleSheet($r->qty_number),
                        ]);
                    });
            }
        }

        $nettoProduk = (float) $poItem->netto;
        $qtyProduksi = (float) $request->qty_produksi;
        $overheadType = $request->overhead_type ?? 'None';
        $overheadValue = (float) ($request->overhead_value ?? 0);

        $totalProduksi = $this->service->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);
        $materialNeeds = $this->service->calculateMaterialNeeds($poItem->formula->details, $totalProduksi);

        // Alokasikan stok dan booking secara berurutan per ingredient agar
        // bahan yang muncul di lebih dari satu baris formula tidak mendapat
        // angka stok/booking yang sama berulang kali.
        $materialNeeds = $this->service->checkStockAvailabilityAllocated(
            $materialNeeds,
            $bookedIngredientIds->toArray(),
            $consumedIngredientIds->toArray()
        );

        // Pecah detail batch booking per baris formula sesuai alokasi di atas,
        // supaya baris kedua tidak menampilkan batch milik baris pertama.
        $pendingDetailsByDetail = $this->splitBookingDetailsByDetail(
            $materialNeeds,
            $bookedPendingDetails,
            'booked_pending_qty'
        );
        $consumedDetailsByDetail = $this->splitBookingDetailsByDetail(
            $materialNeeds,
            $bookedConsumedDetails,
            'booked_consumed_qty'
        );

        $unlimitedIds = IngredientsTechnical::whereIn('ingredient_master_id', $materialNeeds->pluck('ingredient_master_id'))
            ->where('is_unlimited', true)
            ->pluck('ingredient_master_id')
            ->unique()
            ->toArray();

        $sampleIds = IngredientsTechnical::whereIn('ingredient_master_id', $materialNeeds->pluck('ingredient_master_id'))
            ->where('type_stock', 'sample')
            ->pluck('ingredient_master_id')
            ->unique()
            ->toArray();

        // Load breakdown data for ingredients with children
        $ingredientMasterIds = $materialNeeds->pluck('ingredient_master_id')->unique()->toArray();

        // Get IngredientsTechnical IDs for these ingredient_master_ids
        $techRecords = IngredientsTechnical::whereIn('ingredient_master_id', $ingredientMasterIds)
            ->select('id', 'ingredient_master_id')
            ->get();
        $techIdsByMasterId = $techRecords->groupBy('ingredient_master_id')->map(fn($g) => $g->pluck('id')->toArray())->toArray();
        $allTechIds = $techRecords->pluck('id')->toArray();

        // Load breakdowns by parent_ingredient_id (= IngredientsTechnical.id)
        $breakdowns = IngredientBreakdown::whereIn('parent_ingredient_id', $allTechIds)
            ->with('childIngredient')
            ->get()
            ->groupBy('parent_ingredient_id');
        $childIngredientIds = $breakdowns->flatten()->pluck('child_ingredient_id')->unique()->toArray();

        // Query stock for child ingredients (Stock.item_id = IngredientsTechnical.id)
        $childStockMap = [];
        $today = Carbon::today()->toDateString();
        if (!empty($childIngredientIds)) {
            $childStocks = Stock::where('item_type', 'IngredientsTechnical')
                ->where('status_qc', 'Release')
                ->whereIn('item_id', $childIngredientIds)
                ->where(function ($q) use ($today) {
                    $q->whereNull('expiry_date')
                      ->orWhere('expiry_date', '>=', $today);
                })
                ->selectRaw('item_id, SUM(qty_available) as total_available')
                ->groupBy('item_id')
                ->pluck('total_available', 'item_id')
                ->toArray();
            $childStockMap = $childStocks;
        }

        // Unlimited child IDs
        $unlimitedChildIds = IngredientsTechnical::whereIn('id', $childIngredientIds)
            ->where('is_unlimited', true)
            ->pluck('id')
            ->unique()
            ->toArray();

        // Map: IngredientsTechnical.id → parent_ingredient_id breakdowns
        // We also need a map from ingredient_master_id → breakdowns
        $breakdownsByMasterId = [];
        foreach ($breakdowns as $techId => $bdList) {
            $techRec = $techRecords->firstWhere('id', $techId);
            if ($techRec) {
                $breakdownsByMasterId[$techRec->ingredient_master_id] = $bdList;
            }
        }

        $actionRequests = collect();
        if ($request->check_id) {
            $allActionRequests = ChatActionRequest::where('context_type', PpicMaterialCheck::class)
                ->where('context_id', $request->check_id)
                ->get();
            $actionRequests = $allActionRequests->groupBy(fn($a) => $a->payload['detail_id'] ?? null);
        }

        $details = $materialNeeds->map(function ($need) use ($poItem, $existingDetails, $unlimitedIds, $sampleIds, $pendingDetailsByDetail, $consumedDetailsByDetail, $actionRequests, $today, $breakdownsByMasterId, $childStockMap, $unlimitedChildIds) {
            $formulaDetail = $poItem->formula->details->firstWhere('id', $need['formula_detail_id']);
            $existing = $existingDetails->get($need['formula_detail_id']);
            $poSent = false;
            if ($existing) {
                $poItemRel = $existing->prItem?->procurementOrderItems->first();
                $poSent = $poItemRel && $poItemRel->procurementOrder && in_array($poItemRel->procurementOrder->status, ['Sent', 'InDelivery', 'Completed']);
            }

            $isUnlimited = in_array($need['ingredient_master_id'], $unlimitedIds);
            $isSample = in_array($need['ingredient_master_id'], $sampleIds);
            $status = $isUnlimited ? 'CUKUP' : $need['status_ketersediaan'];
            $kekurangan = $isUnlimited ? 0 : round($need['selisih_kekurangan'], 3);
            $stok = $isUnlimited ? null : round($need['stok_gudang'], 3);

            $pendingQty = (float) ($need['booked_pending_qty'] ?? 0);
            $consumedQty = (float) ($need['booked_consumed_qty'] ?? 0);
            $isBooked = (bool) ($need['is_booked'] ?? false);
            $isPartiallyBooked = !$isUnlimited && (bool) ($need['is_partially_booked'] ?? false);

            $pendingDetails = collect($pendingDetailsByDetail[$need['formula_detail_id']] ?? []);
            $consumedDetails = collect($consumedDetailsByDetail[$need['formula_detail_id']] ?? []);

            return [
                'id' => $need['formula_detail_id'],
                'ingredient_master_id' => $need['ingredient_master_id'],
                'nama_bahan' => optional($formulaDetail->ingredientMaster)->name ?? '-',
                'supplier' => optional($formulaDetail->supplier)->full_name ?? '-',
                'percentage' => (float) $need['percentage'],
                'qty_kebutuhan' => round($need['qty_kebutuhan'], 3),
                'qty_kebutuhan_formatted' => QuantityFormatter::formatGoogleSheet($need['qty_kebutuhan']),
                'stok_gudang' => $isUnlimited ? null : round($need['stok_gudang'], 3),
                'stok_gudang_formatted' => $isUnlimited ? null : QuantityFormatter::formatGoogleSheet($need['stok_gudang']),
                'status_ketersediaan' => $status,
                'selisih_kekurangan' => $kekurangan,
                'selisih_kekurangan_formatted' => QuantityFormatter::formatGoogleSheet($kekurangan),
                'sisa_kebutuhan' => $need['sisa_kebutuhan'] ?? null,
                'is_unlimited' => $isUnlimited,
                'is_sample' => $isSample,
                'pr_submitted' => !is_null($existing),
                'pr_item_id' => $existing?->pr_item_id,
                'po_sent' => $poSent,
                'is_booked' => $isBooked,
                'is_partially_booked' => $isPartiallyBooked,
                'booked_pending_qty' => $pendingQty,
                'booked_pending_qty_formatted' => QuantityFormatter::formatGoogleSheet($pendingQty),
                'booked_consumed_qty' => $consumedQty,
                'booked_consumed_qty_formatted' => QuantityFormatter::formatGoogleSheet($consumedQty),
                'booked_pending_details' => $pendingDetails?->toArray() ?? [],
                'booked_consumed_details' => $consumedDetails?->toArray() ?? [],
                'action_requests' => (function () use ($actionRequests, $need) {
                    $items = $actionRequests->get($need['formula_detail_id'], collect());
                    return ['total' => $items->count()];
                })(),
                'pr_count' => (function () use ($existing) {
                    if (!$existing) return 0;
                    return PurchaseRequestItem::where('id', $existing->pr_item_id)->count();
                })(),
                'breakdown' => (function () use ($breakdownsByMasterId, $childStockMap, $unlimitedChildIds, $need, $status, $kekurangan, $pendingQty, $consumedQty, $isBooked, $isPartiallyBooked, $existing, $poSent, $isUnlimited, $actionRequests) {
                    $ingredientBreakdowns = $breakdownsByMasterId[$need['ingredient_master_id']] ?? null;
                    if (!$ingredientBreakdowns || $ingredientBreakdowns->isEmpty()) {
                        return null;
                    }
                    return [
                        'parent' => [
                            'ingredient_master_id' => $need['ingredient_master_id'],
                            'qty_kebutuhan' => round($need['qty_kebutuhan'], 3),
                            'qty_kebutuhan_formatted' => QuantityFormatter::formatGoogleSheet($need['qty_kebutuhan']),
                            'stok_gudang' => $isUnlimited ? null : round($need['stok_gudang'], 3),
                            'stok_gudang_formatted' => $isUnlimited ? null : QuantityFormatter::formatGoogleSheet($need['stok_gudang']),
                            'status_ketersediaan' => $status,
                            'selisih_kekurangan' => $kekurangan,
                            'selisih_kekurangan_formatted' => QuantityFormatter::formatGoogleSheet($kekurangan),
                            'is_unlimited' => $isUnlimited,
                            'is_booked' => $isBooked,
                            'is_partially_booked' => $isPartiallyBooked,
                            'booked_pending_qty' => $pendingQty,
                            'booked_pending_qty_formatted' => QuantityFormatter::formatGoogleSheet($pendingQty),
                            'booked_consumed_qty' => $consumedQty,
                            'booked_consumed_qty_formatted' => QuantityFormatter::formatGoogleSheet($consumedQty),
                            'pr_submitted' => !is_null($existing),
                            'pr_item_id' => $existing?->pr_item_id,
                            'po_sent' => $poSent,
                        ],
                        'children' => $ingredientBreakdowns->map(function ($bd) use ($childStockMap, $unlimitedChildIds, $need, $actionRequests) {
                            $childIngId = $bd->child_ingredient_id;
                            $childStock = (float) ($childStockMap[$childIngId] ?? 0);
                            $isChildUnlimited = in_array($childIngId, $unlimitedChildIds);
                            $parentKebutuhanRounded = QuantityFormatter::roundToTwoDecimals($need['qty_kebutuhan']);
                            $childKebutuhan = round($parentKebutuhanRounded * $bd->percentage / 100, 2);
                            if ($isChildUnlimited) {
                                $childStatus = 'CUKUP';
                                $childKekurangan = 0;
                            } elseif ($childKebutuhan <= $childStock) {
                                $childStatus = 'CUKUP';
                                $childKekurangan = 0;
                            } else {
                                $childStatus = 'KURANG';
                                $childKekurangan = round($childKebutuhan - $childStock, 3);
                            }
                            $childActionRequests = $actionRequests->get(-$childIngId, collect());
                            return [
                                'child_ingredient_id' => $childIngId,
                                'child_name' => optional($bd->childIngredient)->ingredient_name ?? '-',
                                'child_supplier' => optional(optional($bd->childIngredient)->supplier)->full_name ?? '-',
                                'percentage' => $bd->percentage,
                                'kebutuhan' => $childKebutuhan,
                                'kebutuhan_formatted' => QuantityFormatter::formatGoogleSheet($childKebutuhan),
                                'stock' => $isChildUnlimited ? null : round($childStock, 3),
                                'stock_formatted' => $isChildUnlimited ? null : QuantityFormatter::formatGoogleSheet($childStock),
                                'status' => $childStatus,
                                'kekurangan' => $childKekurangan,
                                'kekurangan_formatted' => QuantityFormatter::formatGoogleSheet($childKekurangan),
                                'is_unlimited' => $isChildUnlimited,
                                'action_requests' => ['total' => $childActionRequests->count()],
                                'pr_count' => 0,
                                'pr_submitted' => false,
                                'pr_item_id' => null,
                                'po_sent' => false,
                            ];
                        }),
                    ];
                })(),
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

    /**
     * Split aggregated reserve batch details per formula detail row.
     *
     * StockReserve rows are linked to the ingredient, not to a formula detail.
     * checkStockAvailabilityAllocated() attributes the reserved quantities
     * sequentially in formula-detail order, so the batch list has to be split
     * with the same order. This keeps each row showing only the batches that
     * were allocated to it.
     *
     * @param  Collection  $detailsByIngredient  [ingredient_master_id => [['batch_number' => ..., 'qty' => ..., 'qty_formatted' => ...], ...]]
     * @param  string      $qtyKey               Service output key with the per-row allocated qty
     * @return array<int, array<int, array{batch_number: string, qty: float, qty_formatted: string}>>
     */
    private function splitBookingDetailsByDetail(
        Collection $materialNeeds,
        Collection $detailsByIngredient,
        string $qtyKey
    ): array {
        $result = [];
        $cursor = [];

        foreach ($materialNeeds->sortBy('formula_detail_id')->values() as $need) {
            $detailId = (int) $need['formula_detail_id'];
            $ingredientId = (int) $need['ingredient_master_id'];
            $qtyToApply = round((float) ($need[$qtyKey] ?? 0), 3);
            $parts = [];

            if ($qtyToApply > 0) {
                $batches = collect($detailsByIngredient->get($ingredientId, []))->values();

                if (!isset($cursor[$ingredientId])) {
                    $cursor[$ingredientId] = ['index' => 0, 'remaining' => null];
                }

                while ($qtyToApply > 0.0001 && $cursor[$ingredientId]['index'] < $batches->count()) {
                    $batch = $batches->get($cursor[$ingredientId]['index']);
                    $batchQty = (float) ($batch['qty'] ?? 0);

                    if ($cursor[$ingredientId]['remaining'] === null) {
                        $cursor[$ingredientId]['remaining'] = $batchQty;
                    }

                    if ($cursor[$ingredientId]['remaining'] <= 0.0001) {
                        $cursor[$ingredientId]['index']++;
                        $cursor[$ingredientId]['remaining'] = null;
                        continue;
                    }

                    $take = round(min($qtyToApply, $cursor[$ingredientId]['remaining']), 3);

                    $parts[] = [
                        'batch_number'  => $batch['batch_number'] ?? '-',
                        'qty'           => $take,
                        'qty_formatted' => QuantityFormatter::formatGoogleSheet($take),
                    ];

                    $qtyToApply = round($qtyToApply - $take, 3);
                    $cursor[$ingredientId]['remaining'] = round($cursor[$ingredientId]['remaining'] - $take, 3);

                    if ($cursor[$ingredientId]['remaining'] <= 0.0001) {
                        $cursor[$ingredientId]['index']++;
                        $cursor[$ingredientId]['remaining'] = null;
                    }
                }
            }

            $result[$detailId] = $parts;
        }

        return $result;
    }

    public function cancelPurchaseRequest(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $request->validate([
            'detail_id' => 'required|integer|exists:t_formula_detail,id',
            'child_ingredient_id' => 'nullable|integer',
        ]);

        try {
            $formulaDetail = FormulaDetail::findOrFail($request->detail_id);

            $ingMasterId = $formulaDetail->ingredient_master_id;
            if ($request->child_ingredient_id) {
                $childIngTech = IngredientsTechnical::where('id', $request->child_ingredient_id)->first();
                if ($childIngTech) {
                    $ingMasterId = $childIngTech->ingredient_master_id;
                }
            }

            $detail = PpicMaterialCheckDetail::where('check_id', $check)
                ->where('formula_detail_id', $formulaDetail->id)
                ->where('ingredient_master_id', $ingMasterId)
                ->whereNotNull('pr_item_id')
                ->first();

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
                    'message' => Auth::user()->name . ' membatalkan pengajuan pembelian <strong>' . ($detail->ingredientMaster?->name ?? '-') . '</strong>. PR ' . ($prNumber ?? '-') . ' telah dihapus.',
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

    public function searchIngredientUsage(Request $request)
    {
        $ingredientId = $request->input('ingredient_id');
        $stockId = $request->input('stock_id');
        $statusBooking = $request->input('status_booking');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // 1) Via PpicMaterialCheckDetail (old records)
        $detailQuery = PpicMaterialCheckDetail::with([
            'check.purchaseOrder',
            'check.poItem.product.brand',
            'check.creator',
            'ingredientMaster',
            'stockReserve.stock',
            'stockReserve.requester',
        ])->where('ingredient_master_id', $ingredientId);

        if ($stockId) {
            $detailQuery->whereHas('stockReserve', function ($q) use ($stockId) {
                $q->where('stock_id', $stockId);
            });
        }

        if ($dateFrom) {
            $detailQuery->whereHas('check', function ($q) use ($dateFrom) {
                $q->whereDate('created_at', '>=', $dateFrom);
            });
        }
        if ($dateTo) {
            $detailQuery->whereHas('check', function ($q) use ($dateTo) {
                $q->whereDate('created_at', '<=', $dateTo);
            });
        }

        // Skip old detail records if the same check already tracks this ingredient via StockReserve
        $detailQuery->whereDoesntHave('check.reserves', function ($q) use ($ingredientId) {
            $q->whereHas('stock.ingredientTechnical', function ($sq) use ($ingredientId) {
                $sq->where('ingredient_master_id', $ingredientId);
            });
        });

        $oldData = $detailQuery->get()->map(function ($d) {
            $check = $d->check;
            $po = $check?->purchaseOrder;
            $item = $check?->poItem;
            $productName = '-';
            if ($item && $item->product) {
                $brand = $item->product->brand ? $item->product->brand->brand_name : null;
                $productName = $brand ? $brand . ' ' . $item->product->name : $item->product->name;
            }

            $reserve = $d->stockReserve;
            $status = $this->getReserveStatusLabel($reserve);
            $batchNumbers = $reserve && $reserve->stock ? [$reserve->stock->batch_number] : [];

            return [
                'source'         => 'detail',
                'check_id'       => $check?->id,
                'reserve_id'     => $reserve?->id,
                'is_weighed'     => $reserve ? $this->isReserveWeighed($reserve) : false,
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

        // 2) Via StockReserve → PpicMaterialCheck (new records, no check_detail)
        $reserveQuery = PpicMaterialCheck::with([
            'purchaseOrder',
            'poItem.product.brand',
            'creator',
            'reserves' => function ($q) use ($ingredientId) {
                $q->whereHas('stock.ingredientTechnical', function ($sq) use ($ingredientId) {
                    $sq->where('ingredient_master_id', $ingredientId);
                })->with('stock.ingredientTechnical.ingredientMaster', 'requester');
            },
        ])->whereHas('reserves', function ($q) use ($ingredientId, $stockId) {
            $q->whereHas('stock.ingredientTechnical', function ($sq) use ($ingredientId) {
                $sq->where('ingredient_master_id', $ingredientId);
            })->when($stockId, function ($qq) use ($stockId) {
                $qq->where('stock_id', $stockId);
            });
        });

        if ($dateFrom) {
            $reserveQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $reserveQuery->whereDate('created_at', '<=', $dateTo);
        }

        if ($statusBooking === 'booked') {
            $reserveQuery->whereHas('reserves', function ($q) use ($ingredientId, $stockId) {
                $q->whereHas('stock.ingredientTechnical', function ($sq) use ($ingredientId) {
                    $sq->where('ingredient_master_id', $ingredientId);
                })->when($stockId, function ($qq) use ($stockId) {
                    $qq->where('stock_id', $stockId);
                })->where('status', '!=', 'Cancelled');
            });
        } elseif ($statusBooking === 'unbooked') {
            $reserveQuery->whereDoesntHave('reserves', function ($q) use ($ingredientId, $stockId) {
                $q->whereHas('stock.ingredientTechnical', function ($sq) use ($ingredientId) {
                    $sq->where('ingredient_master_id', $ingredientId);
                })->when($stockId, function ($qq) use ($stockId) {
                    $qq->where('stock_id', $stockId);
                })->where('status', '!=', 'Cancelled');
            });
        }

        $newData = $reserveQuery->orderByDesc('created_at')->get()->flatMap(function ($check) use ($ingredientId) {
            $po = $check->purchaseOrder;
            $item = $check->poItem;
            $productName = '-';
            if ($item && $item->product) {
                $brand = $item->product->brand ? $item->product->brand->brand_name : null;
                $productName = $brand ? $brand . ' ' . $item->product->name : $item->product->name;
            }

            $relevantReserves = $check->reserves->filter(function ($r) use ($ingredientId) {
                return $r->stock && $r->stock->ingredientTechnical
                    && $r->stock->ingredientTechnical->ingredient_master_id == $ingredientId;
            });

            if ($relevantReserves->isEmpty()) {
                $status = 'Belum Dibooking';
                $batchNums = [];
                $bookedBy = '-';
                return [collect([[
                    'source'         => 'reserve',
                    'check_id'       => $check->id,
                    'tanggal'        => $check->created_at->format('d/m/Y'),
                    'po_produk'      => '<div><strong style="font-size:13px;">' . e($productName) . '</strong></div>'
                              . '<div style="font-size:11px;color:#888;"><i class="fa fa-file-text-o"></i> ' . e($po ? $po->po_number : '-') . '</div>',
                    'ingredient'     => '-',
                    'qty_kebutuhan'  => 0,
                    'batch_numbers'  => '-',
                    'status_booking' => $status,
                    'dibooking_oleh' => $bookedBy,
                    'check_url'      => route('ppic.material-check.show', $check->id),
                ]])];
            }

            return $relevantReserves->map(function ($r) use ($check, $productName, $po) {
                $ingredientName = $r->stock->ingredientTechnical->ingredientMaster?->name ?? '-';
                $status = $this->getReserveStatusLabel($r);
                $batchNums = $r->stock ? [$r->stock->batch_number] : [];
                $bookedBy = $r->requester ? $r->requester->name : '-';

                return [
                    'source'         => 'reserve',
                    'check_id'       => $check->id,
                    'reserve_id'     => $r->id,
                    'is_weighed'     => $this->isReserveWeighed($r),
                    'tanggal'        => $check->created_at->format('d/m/Y'),
                    'po_produk'      => '<div><strong style="font-size:13px;">' . e($productName) . '</strong></div>'
                              . '<div style="font-size:11px;color:#888;"><i class="fa fa-file-text-o"></i> ' . e($po ? $po->po_number : '-') . '</div>',
                    'ingredient'     => $ingredientName,
                    'qty_kebutuhan'  => (float) $r->original_qty,
                    'batch_numbers'  => implode(', ', $batchNums) ?: '-',
                    'status_booking' => $status,
                    'dibooking_oleh' => $bookedBy,
                    'check_url'      => route('ppic.material-check.show', $check->id),
                ];
            });
        });

        // Merge & sort by tanggal desc
        $all = array_merge($oldData->toArray(), $newData->toArray());
        usort($all, function ($a, $b) {
            return strcmp($b['tanggal'], $a['tanggal']);
        });

        // Apply status filter for old-style detail records
        if ($statusBooking === 'booked') {
            $all = array_filter($all, fn ($i) => $i['status_booking'] !== 'Belum Dibooking');
        } elseif ($statusBooking === 'unbooked') {
            $all = array_filter($all, fn ($i) => $i['status_booking'] === 'Belum Dibooking');
        }
        $all = array_values($all);

        return response()->json([
            'success' => true,
            'data'    => $all,
            'total'   => count($all),
        ]);
    }

    private function getReserveStatusLabel($reserve)
    {
        if (!$reserve) return 'Belum Dibooking';
        return match ($reserve->status) {
            'Pending'   => 'Sudah Dibooking',
            'Consumed'  => 'Sudah Dialokasikan',
            'Cancelled' => 'Dibatalkan',
            default     => 'Belum Dibooking',
        };
    }

    /**
     * Cek apakah batch milik reserve ini sudah ditimbang pada penimbangan
     * (t_penimbangan_item status SudahDitimbang) untuk produksi terkait check.
     */
    private function isReserveWeighed(StockReserve $reserve): bool
    {
        $checkId = (int) $reserve->ppic_material_check_id;
        if (!$checkId) return false;

        $productionItemIds = ProductionItem::where(function ($q) use ($checkId) {
            $q->whereHas('production', function ($pq) use ($checkId) {
                $pq->where('check_id', $checkId);
            })->orWhereHas('production.poItems', function ($pq) use ($checkId) {
                $pq->where('check_id', $checkId);
            });
        })->pluck('id');

        if ($productionItemIds->isEmpty()) return false;

        return PenimbanganItem::where('status', 'SudahDitimbang')
            ->where('stock_id', $reserve->stock_id)
            ->whereIn('production_item_id', $productionItemIds)
            ->exists();
    }

    public function getIngredientMasters(Request $request)
    {
        $search = $request->search ?? '';
        $page = $request->page ?? 1;
        $perPage = 10;
        $excludeId = $request->exclude_id;

        $query = IngredientMaster::query();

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

                    $reserves = StockReserve::where('status', 'Pending')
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

    public function remindRnd(Request $request)
    {
        $request->validate(['po_item_id' => 'required|exists:t_purchase_orders_items,id']);

        $poItem = PurchaseOrderItem::with('purchaseOrder')->findOrFail($request->po_item_id);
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

    public function togglePin(Request $request, $item)
    {
        $item = PurchaseOrderItem::findOrFail($item);
        $pinned = $request->boolean('pinned');

        $item->ppic_material_pin = $pinned;
        $item->save();

        return response()->json([
            'success' => true,
            'message' => $pinned ? 'Ditandai PIN' : 'PIN dihapus',
            'pinned' => $pinned
        ]);
    }

    /**
     * Pencocokan produk sesuai teks yang ditampilkan di kolom "PO / Produk",
     * yaitu gabungan brand_name + spasi + name.
     *
     * Logika: istilah dipecah per kata (token). SETIAP kata harus cocok pada
     * nama produk ATAU brand ATAU gabungan brand+nama. Jadi pencarian
     * "Vitaderm Licorice" tetap cocok walaupun kata tidak bersambung.
     */
    private function matchProductDisplay($query, string $term): void
    {
        $tokens = preg_split('/\s+/', trim($term));
        $tokens = array_values(array_filter($tokens, function ($t) {
            return preg_match('/[a-zA-Z0-9]/', $t) === 1;
        }));

        if (empty($tokens)) {
            return;
        }

        $productTable = (new Product)->getTable();
        $brandTable = (new Brand)->getTable();
        $concatExpr = "CONCAT(COALESCE((SELECT `{$brandTable}`.`brand_name` FROM `{$brandTable}` WHERE `{$brandTable}`.`id` = `{$productTable}`.`brand_id`), ''), ' ', `{$productTable}`.`name`)";

        $query->orWhere(function ($q) use ($tokens, $concatExpr) {
            foreach ($tokens as $token) {
                $q->where(function ($sub) use ($token, $concatExpr) {
                    $sub->whereHas('poItem.product', function ($prod) use ($token, $concatExpr) {
                        $prod->where('name', 'like', "%{$token}%")
                            ->orWhereRaw("{$concatExpr} LIKE ?", ["%{$token}%"]);
                    })->orWhereHas('poItem.product.brand', function ($brand) use ($token) {
                        $brand->where('brand_name', 'like', "%{$token}%");
                    });
                });
            }
        });
    }

    public function history(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);
        if ($request->ajax()) {
            $query = PpicMaterialCheck::with([
                'purchaseOrder.customer',
                'poItem.product.brand',
                'poItem.formula.details',
                'formula',
                'creator',
                'reserves.stock.ingredientTechnical',
            ]);

            $user = Auth::user();
            if (!$user->can('ppic.packaging-check.view-all')) {
                $query->where('created_by', $user->id);
            }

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
                    $this->matchProductDisplay($q, $searchProd);
                });
            }
            if ($request->filled('search') && $request->search['value'] != '') {
                $searchValue = $request->search['value'];
                $query->where(function($q) use ($searchValue) {
                    $q->orWhereHas('purchaseOrder', function($po) use ($searchValue) {
                        $po->where('po_number', 'like', "%{$searchValue}%");
                    });
                    $this->matchProductDisplay($q, $searchValue);
                    $q->orWhereHas('creator', function($user) use ($searchValue) {
                        $user->where('name', 'like', "%{$searchValue}%");
                    });
                });
            }
            if ($request->filled('status_filter') && $request->input('status_filter') !== 'all') {
                $sf = $request->input('status_filter');
                if ($sf === 'selesai') {
                    $query->whereHas('reserves', function ($q) {
                        $q->where('status', 'Consumed');
                    })->whereDoesntHave('reserves', function ($q) {
                        $q->where('status', 'Pending');
                    });
                } elseif ($sf === 'ada_booking') {
                    $query->whereHas('reserves', function ($q) {
                        $q->where('status', 'Pending');
                    });
                } elseif ($sf === 'hanya_cek') {
                    $query->whereDoesntHave('reserves', function ($q) {
                        $q->where('status', '!=', 'Cancelled');
                    });
                }
            }

            $query->orderByDesc('created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_produk', function($check) {
                    $po = $check->purchaseOrder;
                    $noPo = $po ? $po->po_number : '-';
                    $tglPo = $po && $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-';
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
                    $formulaDetails = $check->poItem?->formula?->details ?? collect();
                    $total = $formulaDetails->count();
                    $allIds = $formulaDetails->pluck('ingredient_master_id')->unique()->filter();
                    $unlimitedIds = $allIds->isNotEmpty()
                        ? IngredientsTechnical::whereIn('ingredient_master_id', $allIds)->where('is_unlimited', true)->pluck('ingredient_master_id')->unique()
                        : collect();
                    $bookedIngredientIds = $check->reserves
                        ->where('status', '!=', 'Cancelled')
                        ->pluck('stock.ingredientTechnical.ingredient_master_id')
                        ->unique();
                    $terbooking = $bookedIngredientIds->filter()->merge($unlimitedIds)->unique()->intersect($allIds)->count();
                    $kurang = $total - $terbooking;
                    $cukup = $terbooking;

                    $html = '<div style="line-height:1.7;">';
                    $html .= '<strong style="color:#4caf50;font-size:13px;">' . $cukup . '</strong> Cukup';
                    if ($kurang > 0) {
                        $html .= '<br><strong style="color:#f44336;font-size:13px;">' . $kurang . '</strong> Kurang';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('progress_booking', function($check) {
                    $formulaDetails = $check->poItem?->formula?->details ?? collect();
                    $total = $formulaDetails->count();
                    $allIds = $formulaDetails->pluck('ingredient_master_id')->unique()->filter();
                    $unlimitedIds = $allIds->isNotEmpty()
                        ? IngredientsTechnical::whereIn('ingredient_master_id', $allIds)->where('is_unlimited', true)->pluck('ingredient_master_id')->unique()
                        : collect();
                    $activeReserves = $check->reserves->where('status', '!=', 'Cancelled');
                    $bookedIds = $activeReserves->pluck('stock.ingredientTechnical.ingredient_master_id')->unique();
                    $terbooking = $bookedIds->filter()->merge($unlimitedIds)->unique()->intersect($allIds)->count();
                    $pct = $total > 0 ? round(($terbooking / $total) * 100) : 0;
                    $warna = $pct >= 100 ? '#4caf50' : ($pct > 0 ? '#f0ad4e' : '#999');

                    $pending = $activeReserves->where('status', 'Pending')->count();
                    $consumed = $activeReserves->where('status', 'Consumed')->count();

                    $txt = $terbooking . '/' . $total . ' dibooking';
                    if ($pending > 0 && $consumed > 0) {
                        $txt .= ' (' . $pending . ' booking, ' . $consumed . ' turun)';
                    } elseif ($pending > 0) {
                        $txt .= ' (' . $pending . ' booking)';
                    } elseif ($consumed > 0) {
                        $txt .= ' (' . $consumed . ' turun)';
                    }
                    return '<div style="font-size:12px;white-space:nowrap;">'
                        . '<div class="progress" style="height:6px;margin-bottom:4px;background:#eee;border-radius:3px;">'
                        . '<div class="progress-bar" style="width:' . $pct . '%;background:' . $warna . ';border-radius:3px;"></div>'
                        . '</div>'
                        . '<span style="color:' . $warna . ';font-size:11px;">' . $txt . '</span>'
                        . '</div>';
                })
                ->addColumn('status_pengecekan', function($check) {
                    $formulaDetails = $check->poItem?->formula?->details ?? collect();
                    $allIds = $formulaDetails->pluck('ingredient_master_id')->unique()->filter();
                    $unlimitedIds = $allIds->isNotEmpty()
                        ? IngredientsTechnical::whereIn('ingredient_master_id', $allIds)->where('is_unlimited', true)->pluck('ingredient_master_id')->unique()
                        : collect();
                    $reserves = $check->reserves->where('status', '!=', 'Cancelled');
                    $bookedCount = $reserves->pluck('stock.ingredientTechnical.ingredient_master_id')->unique()->filter()->merge($unlimitedIds)->unique()->intersect($allIds)->count();
                    $totalCount = $allIds->count();
                    $consumedCount = $reserves->where('status', 'Consumed')->count();
                    $allBooked = $bookedCount >= $totalCount;

                    return match (true) {
                        $allBooked && $consumedCount > 0 => '<span class="label label-success" style="font-size:11px;">Selesai</span>',
                        $allBooked => '<span class="label label-info" style="font-size:11px;">Lengkap</span>',
                        $bookedCount > 0 => '<span class="label label-warning" style="font-size:11px;">Booking Aktif</span>',
                        default => '<span class="label label-default" style="font-size:11px;background:#6c757d;color:#fff;">Belum Booking</span>',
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
                    return '<a href="' . route('ppic.material-check.show', $check->id) . '" class="btn btn-info btn-xs">
                                <i class="fa fa-eye"></i> Detail
                            </a>';
                })
                ->rawColumns(['po_produk', 'status_summary', 'progress_booking', 'status_pengecekan', 'revision_info', 'created_info', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Riwayat Pengecekan Bahan Baku';
        return view('pages.admin.ppic.material_check.history', compact('page'));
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

        $hanyaCek = (clone $baseQuery)->whereDoesntHave('reserves', function ($q) {
            $q->where('status', '!=', 'Cancelled');
        })->count();

        $adaBooking = (clone $baseQuery)->whereHas('reserves', function ($q) {
            $q->where('status', 'Pending');
        })->count();

        $selesai = (clone $baseQuery)->whereHas('reserves', function ($q) {
            $q->where('status', 'Consumed');
        })->whereDoesntHave('reserves', function ($q) {
            $q->where('status', 'Pending');
        })->count();

        return response()->json([
            'total'       => $total,
            'hanya_cek'   => $hanyaCek,
            'ada_booking' => $adaBooking,
            'selesai'     => $selesai,
        ]);
    }

    public function syncStockData($checkId)
    {
        abort_unless(auth()->user()->can('ppic.material-check.view'), 403);

        $check = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product.brand', 'formula', 'uom'])->find($checkId);
        if (!$check) return response()->json(['error' => 'Material check tidak ditemukan'], 404);

        $poItem = $check->poItem;
        $formula = $poItem->formula ?? $check->formula;
        $formulaDetails = $formula ? $formula->details()->with('ingredientMaster')->get() : collect();
        $totalProduksi = (float) $check->total_produksi;
        $uomSymbol = $check->uom->symbol ?? 'gr';

        // Find production & batch number
        $production = \App\Models\Production::whereHas('poItems', function ($q) use ($check) {
            $q->where('po_item_id', $check->po_item_id);
        })->first();
        $batchNo = null;
        $prodTotal = 0;
        $splitRatio = 1;
        if ($production) {
            $prodItem = \App\Models\ProductionItem::where('production_id', $production->id)->orderBy('id')->first();
            $batchNo = $prodItem?->batch_no;
            $prodTotal = (float) $production->total_production;
            $splitRatio = $prodTotal > 0 ? $totalProduksi / $prodTotal : 1;
        }

        // Reserves for this check
        $reserves = StockReserve::whereIn('status', ['Pending', 'Consumed'])
            ->where('ppic_material_check_id', $checkId)
            ->with('stock.ingredientTechnical.ingredientMaster')
            ->get();

        $reserveByIng = [];
        foreach ($reserves as $r) {
            $master = $r->stock?->ingredientTechnical?->ingredientMaster;
            if ($master) {
                $reserveByIng[$master->id][] = [
                    'status'  => $r->status,
                    'qty'     => (float) $r->converted_qty,
                    'batch'   => $r->stock?->batch_number ?? '-',
                ];
            }
        }

        // Manual movements (Keluar, no reserve, reference = batch)
        $manualByIng = [];
        if ($batchNo) {
            $movements = \DB::table('t_stock_movement as m')
                ->join('t_stock as s', 's.id', '=', 'm.stock_id')
                ->leftJoin('m_ingredients_technical as it', 'it.id', '=', 's.item_id')
                ->leftJoin('m_ingredient_master as im', 'im.id', '=', 'it.ingredient_master_id')
                ->where('m.movement_type', 'Keluar')
                ->where('m.reference_no', $batchNo)
                ->whereNull('m.stock_reserve_id')
                ->whereNotNull('im.id')
                ->select(['im.id as ingredient_master_id', 'm.converted_qty as qty', 's.batch_number as batch'])
                ->get();

            foreach ($movements as $m) {
                $manualByIng[$m->ingredient_master_id][] = [
                    'qty'   => (float) $m->qty,
                    'batch' => $m->batch ?? '-',
                ];
            }
        }

        // Build rows
        $rows = [];
        $no = 0;
        foreach ($formulaDetails as $fd) {
            $no++;
            $mid = $fd->ingredient_master_id;
            $need = (float) $fd->percentage / 100 * $totalProduksi;

            $resArr = $reserveByIng[$mid] ?? [];
            $mnlArr = $manualByIng[$mid] ?? [];

            $consumedRes = array_filter($resArr, fn($r) => $r['status'] === 'Consumed');
            $pendingRes  = array_filter($resArr, fn($r) => $r['status'] === 'Pending');

            $releasedQty = 0;
            $infoParts = [];
            foreach ($consumedRes as $r) {
                $releasedQty += $r['qty'];
                $infoParts[] = 'B:' . $r['batch'];
            }
            foreach ($mnlArr as $m) {
                $releasedQty += $m['qty'] * $splitRatio;
                $infoParts[] = 'M:' . $m['batch'];
            }

            if (count($mnlArr) > 0) {
                $status = 'DITURUNKAN MANUAL';
            } elseif (count($consumedRes) > 0) {
                $status = 'DITURUNKAN';
            } elseif (count($pendingRes) > 0) {
                $status = 'DIBOOKING';
            } else {
                $status = 'BELUM';
            }

            $rows[] = [
                'no'           => $no,
                'bahan'        => $fd->ingredientMaster->name ?? '-',
                'pct'          => (float) $fd->percentage,
                'kebutuhan'    => $need,
                'status'       => $status,
                'turun'        => $releasedQty,
                'keterangan'   => implode('; ', $infoParts),
            ];
        }

        $po = $check->purchaseOrder;
        $product = $poItem->product ?? null;
        $brand = $product?->brand;
        $productName = trim(($brand->brand_name ?? '') . ' ' . ($product->name ?? '-'));

        return response()->json([
            'check_id'     => $check->id,
            'po_number'    => $po->po_number ?? '-',
            'product_name' => $productName,
            'qty_produksi' => $check->qty_produksi,
            'total_produksi' => $totalProduksi,
            'uom'          => $uomSymbol,
            'overhead'     => $check->overhead_type . ($check->overhead_value ? ' ' . $check->overhead_value . '%' : ''),
            'batch'        => $batchNo ?? '-',
            'merge'        => $prodTotal != $totalProduksi,
            'prod_total'   => $prodTotal,
            'split_ratio'  => round($splitRatio * 100, 0),
            'formula_no'   => $formula->formula_no ?? '-',
            'rows'         => $rows,
        ]);
    }

    /**
     * SYNC STOK — tentukan penurunan manual menjadi booking (Consumed reserve).
     *
     * Logika identik dengan skrip olahdata/link_stok_check_76.php:
     *  1. Ingredient yang punya movement manual (Keluar, reference_no=batch,
     *     stock_reserve_id NULL) dan belum punya reserve Consumed utk check ini,
     *     dibuatkan reserve 'Consumed' (qty alokasi = kebutuhan check, dipecah per
     *     batch sesuai rasio qty fisik × split ratio).
     *  2. Reserve dibuat lengkap spt booking normal (reference_no=PO,
     *     referensi_product, product_id, ppic_material_check_id, requester, keterangan).
     *  3. Movement manual di-LINK ke reserve (stock_reserve_id = reserve.id)
     *     sehingga halaman show menghitung status dari reserve (SUDAH DIBOOKING).
     *  Stok TIDAK diubah karena fisik sudah keluar duluan via movement manual.
     */
    public function syncStock(Request $request, $check)
    {
        abort_unless(auth()->user()->can('ppic.material-check.manage'), 403);

        $check = PpicMaterialCheck::with(['purchaseOrder', 'poItem.product', 'formula', 'uom'])->find($check);
        if (!$check) return response()->json(['success' => false, 'message' => 'Material check tidak ditemukan'], 404);

        $poItem = $check->poItem;
        $formula = $poItem->formula ?? $check->formula;
        $formulaDetails = $formula ? $formula->details()->with('ingredientMaster')->get() : collect();
        $totalProduksi = (float) $check->total_produksi;
        $checkId = $check->id;

        // Production & batch (sama spt syncStockData)
        $production = \App\Models\Production::whereHas('poItems', function ($q) use ($check) {
            $q->where('po_item_id', $check->po_item_id);
        })->first();
        $batchNo = null;
        $prodTotal = 0;
        if ($production) {
            $prodItem = \App\Models\ProductionItem::where('production_id', $production->id)->orderBy('id')->first();
            $batchNo = $prodItem?->batch_no;
            $prodTotal = (float) $production->total_production;
        }

        if (!$batchNo) {
            return response()->json(['success' => false, 'message' => 'Batch produksi tidak ditemukan, sync tidak bisa dilakukan.'], 422);
        }

        // Kebutuhan per ingredient = % x total_produksi
        $needByMid = [];
        foreach ($formulaDetails as $fd) {
            $needByMid[(int) $fd->ingredient_master_id] = round((float) $fd->percentage / 100 * $totalProduksi, 3);
        }

        // Movement manual masih tanpa reserve (Keluar, ref=batch)
        $movements = DB::table('t_stock_movement as m')
            ->join('t_stock as s', 's.id', '=', 'm.stock_id')
            ->leftJoin('m_ingredients_technical as it', 'it.id', '=', 's.item_id')
            ->where('m.movement_type', 'Keluar')
            ->where('m.reference_no', $batchNo)
            ->whereNull('m.stock_reserve_id')
            ->whereNotNull('it.ingredient_master_id')
            ->select('m.id as movement_id', 'm.stock_id', 'm.converted_qty', 'm.converted_uom_id',
                'it.ingredient_master_id as mid', 's.batch_number')
            ->orderBy('m.id')
            ->get();

        $byMid = [];
        foreach ($movements as $m) {
            $byMid[(int) $m->mid][] = $m;
        }

        if (!$byMid) {
            return response()->json(['success' => false, 'message' => 'Tidak ada penurunan manual (tanpa booking) yang perlu disinkron.'], 422);
        }

        $product = $poItem?->product;
        $productName = $product?->name ?? '-';
        $productFullName = trim(($product?->brand?->brand_name ?? '') . ' ' . $productName);
        $poNumber = $check->purchaseOrder?->po_number ?? '-';
        $requesterId = auth()->id();

        $created = [];
        $skipped = [];

        DB::transaction(function () use ($byMid, $needByMid, $checkId, $product, $productName, $productFullName, $poNumber, $requesterId, &$created, &$skipped) {
            foreach ($byMid as $mid => $rows) {
                $need = $needByMid[$mid] ?? null;
                if (!$need || $need <= 0) {
                    $skipped[] = $mid;
                    continue;
                }

                // Sudah ada reserve Consumed utk ingredient ini? -> skip
                $exists = StockReserve::query()
                    ->join('t_stock as s', 's.id', '=', 't_stock_reserve.stock_id')
                    ->join('m_ingredients_technical as it', 'it.id', '=', 's.item_id')
                    ->where('t_stock_reserve.ppic_material_check_id', $checkId)
                    ->where('t_stock_reserve.status', 'Consumed')
                    ->where('it.ingredient_master_id', $mid)
                    ->exists();
                if ($exists) {
                    $skipped[] = $mid;
                    continue;
                }

                $manualTotal = 0.0;
                foreach ($rows as $r) {
                    $manualTotal += (float) $r->converted_qty;
                }
                $allocated = 0.0;
                $count = count($rows);
                foreach ($rows as $i => $r) {
                    $qty = ($i === $count - 1)
                        ? round($need - $allocated, 3)
                        : round(((float) $r->converted_qty) / $manualTotal * $need, 3);
                    $allocated += $qty;
                    if ($qty <= 0) continue;

                    $reserve = StockReserve::create([
                        'stock_id'                => $r->stock_id,
                        'qty_number'              => $qty,
                        'original_uom_id'         => $r->converted_uom_id,
                        'converted_uom_id'        => $r->converted_uom_id,
                        'original_qty'            => $qty,
                        'converted_qty'           => $qty,
                        'requester_id'            => $requesterId,
                        'status'                  => 'Consumed',
                        'reference_no'            => $poNumber,
                        'referensi_product'       => $productName,
                        'product_id'              => $product?->id,
                        'ppic_material_check_id'  => $checkId,
                        'keterangan'              => 'Booking dari PPIC untuk ' . $productFullName,
                    ]);

                    // Link movement manual -> reserve
                    DB::table('t_stock_movement')
                        ->where('id', $r->movement_id)
                        ->update(['stock_reserve_id' => $reserve->id, 'updated_at' => now()]);

                    $created[] = [
                        'mid'        => $mid,
                        'reserve_id' => $reserve->id,
                        'stock_id'   => $r->stock_id,
                        'batch'      => $r->batch_number ?? '-',
                        'qty'        => $qty,
                        'movement_id'=> $r->movement_id,
                    ];
                }
            }
        });

        $countCreated = count($created);
        $countSkipped = count($skipped);
        $message = $countCreated > 0
            ? "<strong>{$countCreated} reserve</strong> dibuat dan di-link ke penurunan manual berhasil."
            : 'Tidak ada data baru yang disinkron.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'created' => $created,
            'skipped' => $skipped,
            'total_created' => $countCreated,
            'total_skipped' => $countSkipped,
        ]);
    }
}
