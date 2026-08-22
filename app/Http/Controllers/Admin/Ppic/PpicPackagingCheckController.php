<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\PackagingType;
use App\Models\PpicFormulaRevision;
use App\Models\PpicPackagingCheck;
use App\Models\PpicPackagingCheckDetail;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Services\PackagingRequirementService;
use App\Services\StockService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PpicPackagingCheckController extends Controller
{
    protected PackagingRequirementService $service;
    protected StockService $stockService;

    public function __construct(PackagingRequirementService $service, StockService $stockService)
    {
        $this->service = $service;
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);
        if ($request->ajax()) {
            $query = PurchaseOrderItem::with(['purchaseOrder.customer', 'purchaseOrder.packagingChecks.details.stockReserve', 'purchaseOrder.packagingChecks.uom', 'product.brand', 'formula', 'uom'])
                ->whereHas('purchaseOrder.category', function ($q) {
                    $q->where('code', 'LIKE', '%FG%')->orWhere('name', 'LIKE', '%Finish Good%');
                })
                ->whereHas('purchaseOrder.statusOrder', function ($q) {
                    $q->whereIn('code', ['CONFIRMED_PO', 'CONFIRM_PO']);
                });

            $query->orderByRaw("CASE WHEN status_po_packaging IN ('process', 'pending') THEN 0 ELSE 1 END");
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
                        $q->whereRaw('(SELECT COALESCE(SUM(pc.qty_produksi), 0) FROM t_ppic_packaging_check pc WHERE pc.po_item_id = t_purchase_orders_items.id) < qty')->orWhereHas('purchaseOrder.packagingChecks.details.stockReserve', function ($q2) {
                            $q2->where('status', 'Pending');
                        });
                    });
                } elseif ($sf === 'baru_dicek') {
                    $query->whereHas('purchaseOrder.packagingChecks', function ($q) {
                        $q->whereColumn('po_item_id', 't_purchase_orders_items.id')->whereDoesntHave('details', function ($q2) {
                            $q2->whereNotNull('stock_reserve_id');
                        });
                    });
                } elseif ($sf === 'selesai') {
                    $query->whereRaw('(SELECT COALESCE(SUM(pc.qty_produksi), 0) FROM t_ppic_packaging_check pc WHERE pc.po_item_id = t_purchase_orders_items.id) >= qty');
                }
            }

            if ($request->filled('progress_filter') && $request->input('progress_filter') !== 'all') {
                $pf = $request->input('progress_filter');
                $comp = $pf === 'sisa' ? '<' : ($pf === 'pas' ? '=' : '>');
                $query->whereRaw('(SELECT COALESCE(SUM(pc.qty_produksi), 0) FROM t_ppic_packaging_check pc WHERE pc.po_item_id = t_purchase_orders_items.id) ' . $comp . ' qty');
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
                    return $item->status_po_packaging === 'finish' ? 'row-finish' : '';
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

                    $statusIcon = match ($item->status_po_packaging) {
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
                    $checks = $item->purchaseOrder->packagingChecks->where('po_item_id', $item->id);
                    $poQty = (float) $item->qty;
                    $checked = $checks ? (float) $checks->sum('qty_produksi') : 0;
                    $selisih = $poQty - $checked;

                    if ($selisih > 0) {
                        return '<span style="color:#856404;">Sisa ' . number_format($selisih, 0, ',', '.') . ' Unit</span>';
                    } elseif ($selisih == 0) {
                        return '<span style="color:#28a745;">Pas</span>';
                    } else {
                        return '<span style="color:#d9534f;">Lebih ' . number_format(abs($selisih), 0, ',', '.') . ' Unit</span>';
                    }
                })
                ->addColumn('cek_bahan', function ($item) {
                    $checks = $item->purchaseOrder->packagingChecks->where('po_item_id', $item->id);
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
                            $kurang = $details->where('status_ketersediaan', 'KURANG')->count();
                            $status = $c->booking_status;

                            $badge = match ($status) {
                                'Selesai' => '<span class="label label-success" style="font-size:10px;">Selesai</span>',
                                'Ada Booking Aktif' => '<span class="label label-warning" style="font-size:10px;">Booking Aktif</span>',
                                default => '<span class="label label-default" style="font-size:10px;background:#6c757d;color:#fff;">Hanya Cek</span>',
                            };

                            $qtyFormatted = $c->qty_produksi ? number_format((float) $c->qty_produksi, 0, ',', '.') : '0';
                            $satuan = $c->uom ? $c->uom->symbol : 'pcs';

                            $tglSesi = $c->created_at ? \Carbon\Carbon::parse($c->created_at)->format('d/m/Y H:i') : '';
                            $detailUrl = route('ppic.packaging-check.show', $c->id);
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
                    $isFinish = $item->status_po_packaging === 'finish';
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
                            route('ppic.packaging-check.create', ['po_id' => $item->purchase_orders_id, 'po_item_id' => $item->id]) .
                            '" class="btn btn-primary btn-xs" style="width:100%;">
                                    <i class="fa fa-search"></i> Cek Kebutuhan
                                </a>';
                    }
                    if (auth()->user()->can('ppic.material-check.update-status-po')) {
                        $statusPackaging = $item->status_po_packaging ?? 'pending';
                        $notes = e($item->notes ?? '');
                        $btn .=
                            '<button type="button" class="btn btn-info btn-xs" style="width:100%;" onclick="openStatusModal(' .
                            $item->id .
                            ', \'' .
                            $statusPackaging .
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

        $page = 'PPIC - Cek Kebutuhan Kemasan';

        $baseQuery = PurchaseOrderItem::whereHas('purchaseOrder.category', function ($q) {
            $q->where('code', 'LIKE', '%FG%')->orWhere('name', 'LIKE', '%Finish Good%');
        })->whereHas('purchaseOrder.statusOrder', function ($q) {
            $q->whereIn('code', ['CONFIRMED_PO', 'CONFIRM_PO']);
        });

        $countAll = (clone $baseQuery)->count();
        $countLca = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 9))->count();
        $countDia = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', 10))->count();
        $countLainnya = (clone $baseQuery)->whereHas('purchaseOrder', fn($q) => $q->whereNotIn('supplier_id', [9, 10]))->count();

        return view('pages.admin.ppic.packaging_check.index', compact('page', 'countAll', 'countLca', 'countDia', 'countLainnya'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.create'), 403);
        $poId = $request->query('po_id');
        $poItemId = $request->query('po_item_id');

        if (!$poId) {
            return redirect()->route('ppic.packaging-check.index')->with('error', 'PO tidak ditemukan.');
        }

        $po = PurchaseOrder::with(['items.product.brand', 'items.formula', 'items.uom', 'customer'])->findOrFail($poId);

        $poItem = $poItemId
            ? $po->items->firstWhere('id', $poItemId)
            : $po->items->first();
        if (!$poItem) {
            return redirect()->route('ppic.packaging-check.index')->with('error', 'Item PO tidak ditemukan.');
        }
        $formula = $poItem->formula;

        $existingChecks = PpicPackagingCheck::with(['creator', 'details', 'uom'])
            ->where('po_id', $poId)
            ->orderByDesc('created_at')
            ->get();

        $page = 'PPIC - Cek Kebutuhan Kemasan';

        return view('pages.admin.ppic.packaging_check.create', compact('po', 'poItem', 'formula', 'page', 'existingChecks'));
    }

    public function edit(PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $check->load([
            'details.packagingType',
            'details.stockReserve',
            'purchaseOrder.customer',
            'poItem.product.brand',
            'poItem.uom',
            'uom',
        ]);

        $hasConsumed = $check->details->whereNotNull('stock_reserve_id')->contains(function ($d) {
            return $d->stockReserve && $d->stockReserve->status === 'Consumed';
        });

        $existingChecks = PpicPackagingCheck::with(['details', 'creator', 'uom'])
            ->where('po_id', $check->po_id)
            ->where('id', '!=', $check->id)
            ->orderByDesc('created_at')
            ->get();

        $po      = $check->purchaseOrder;
        $poItem  = $check->poItem;

        $page = 'PPIC - Edit Cek Kebutuhan Kemasan';
        $readonly = $hasConsumed;
        return view('pages.admin.ppic.packaging_check.edit', compact('check', 'page', 'po', 'poItem', 'existingChecks', 'readonly'));
    }

    public function update(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $check->load('details.stockReserve');
        $hasConsumed = $check->details->whereNotNull('stock_reserve_id')->contains(function ($d) {
            return $d->stockReserve && $d->stockReserve->status === 'Consumed';
        });
        if ($hasConsumed) {
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Tidak dapat mengedit sesi yang sudah diturunkan.');
        }

        $validated = $request->validate([
            'qty_produksi'                      => 'required|numeric|min:0.001',
            'overhead_type'                     => 'in:Persentase,Nominal,None',
            'overhead_value'                    => 'numeric|min:0',
            'notes'                             => 'nullable|string|max:1000',
            'details'                           => 'required|array|min:1',
            'details.*.detail_id'               => 'nullable|exists:t_ppic_packaging_check_detail,id',
            'details.*.packaging_type_id'        => 'required|exists:m_packaging_type,id',
            'details.*.qty_kebutuhan'           => 'required|numeric|min:0.001',
        ]);

        if (($validated['overhead_type'] ?? 'None') === 'Persentase') {
            if ($validated['overhead_value'] < 0 || $validated['overhead_value'] > 100) {
                return redirect()->back()->withInput()->with('error', 'Nilai overhead persentase harus antara 0 dan 100.');
            }
        }

        try {
            $poItem = $check->poItem;
            if (!$poItem) {
                throw new \RuntimeException('PO Item tidak ditemukan.');
            }

            $nettoProduk    = (float) $poItem->netto;
            $totalProduksi  = $this->service->calculateTotalProduksi(
                (float) $validated['qty_produksi'],
                $nettoProduk,
                $validated['overhead_type'] ?? 'None',
                (float) ($validated['overhead_value'] ?? 0)
            );

            DB::transaction(function () use ($check, $validated, $totalProduksi, $nettoProduk) {
                $check->update([
                    'qty_produksi'   => (float) $validated['qty_produksi'],
                    'netto_produk'   => $nettoProduk,
                    'overhead_type'  => $validated['overhead_type'] ?? 'None',
                    'overhead_value' => (float) ($validated['overhead_value'] ?? 0),
                    'total_produksi' => $totalProduksi,
                    'notes'          => $validated['notes'] ?? null,
                ]);

                $submittedIds = collect($validated['details'])->pluck('detail_id')->filter()->toArray();
                $check->details()->whereNotIn('id', $submittedIds)->delete();

                foreach ($validated['details'] as $item) {
                    $qtyKebutuhan = (float) $item['qty_kebutuhan'];

                    // status_ketersediaan & selisih_kekurangan tidak disimpan ke DB
                    // — dihitung live saat ditampilkan (realtime dari stok)
                    if (!empty($item['detail_id'])) {
                        $existingDetail = $check->details()->where('id', $item['detail_id'])->first();
                        if ($existingDetail) {
                            $existingDetail->update([
                                'qty_kebutuhan' => $qtyKebutuhan,
                            ]);
                            continue;
                        }
                    }

                    $packagingType = \App\Models\PackagingType::find($item['packaging_type_id']);
                    PpicPackagingCheckDetail::create([
                        'check_id'          => $check->id,
                        'packaging_type_id' => $item['packaging_type_id'],
                        'supplier_id'       => $packagingType ? $packagingType->supplier_id : null,
                        'qty_kebutuhan'     => $qtyKebutuhan,
                    ]);
                }
            });

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Data pengecekan kemasan berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy(PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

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
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', $msg);
        }

        try {
            DB::transaction(function () use ($check) {
                $check->details()->delete();
                $check->delete();
            });

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'Sesi pengecekan kemasan berhasil dihapus.']);
            }

            return redirect()->route('ppic.packaging-check.history')
                ->with('success', 'Sesi pengecekan kemasan berhasil dihapus.');
        } catch (\Exception $e) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus sesi: ' . $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.history')
                ->with('error', 'Gagal menghapus sesi: ' . $e->getMessage());
        }
    }

    public function createPurchaseRequest(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $validated = $request->validate([
            'detail_id'     => 'required|exists:t_ppic_packaging_check_detail,id',
            'quantity'      => 'required|numeric|min:0.001',
            'supplier_id'   => 'nullable|exists:m_supplier,id',
            'required_date' => 'required|date',
            'note'          => 'nullable|string',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::with('packagingType')->findOrFail($validated['detail_id']);

            if ($detail->pr_item_id) {
                throw new Exception('Bahan ini sudah diajukan.');
            }

            $prodDisplay = $check->poItem && $check->poItem->product
                ? ($check->poItem->product->brand?->brand_name ?? '') . ' ' . $check->poItem->product->name
                : '-';

            $prNumber = null;

            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check, $detail, $validated, &$prNumber, $prodDisplay) {
                $prefix = 'PR/' . date('Y/m');
                $last   = \App\Models\PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                    ->orderBy('id', 'desc')->first();
                $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                $nettoProduk = (float) $check->netto_produk;
                $totalProduksi = $check->total_produksi;

                $pr = \App\Models\PurchaseRequest::create([
                    'request_number' => $prNumber,
                    'request_date'   => now()->toDateString(),
                    'requester_id'   => Auth::id(),
                    'note'           => $validated['note'] ?? 'Pengajuan dari PPIC untuk ' . $prodDisplay,
                    'stage'          => 'purchasing',
                ]);

                $uomId = $detail->packagingType?->uom_id ?? $check->uom_id;
                if (!$uomId) {
                    $uomId = \App\Models\Uom::where('symbol', 'pcs')->orWhere('name', 'PCS')->first()?->id;
                }

                $prItem = $pr->items()->create([
                    'item_type'        => 'PACKAGING',
                    'item_model'       => 'PackagingType',
                    'item_id'          => $detail->packaging_type_id,
                    'item_name'        => \App\Models\PackagingType::formatDisplayName($detail->packagingType),
                    'quantity'         => $validated['quantity'],
                    'uom_id'           => $uomId,
                    'required_date'    => $validated['required_date'],
                    'supplier_id'      => $validated['supplier_id'] ?? $detail->supplier_id,
                    'note'             => 'PPIC Packaging Check #' . $check->id . ' | PO: ' . $check->purchaseOrder->po_number,
                    'warehouse_status' => 'Skipped',
                ]);

                $detail->update(['pr_item_id' => $prItem->id]);
            });

            // Notify divisi terkait
            $notifTitle = 'PR Baru dari PPIC — Perlu Review Purchasing';
            $notifMsg = Auth::user()->name . ' mengajukan pembelian <strong>' . ($detail->packagingType?->package_name ?? '-') . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $check->purchaseOrder->po_number . ', No. PR: ' . ($prNumber ?? '-') . '). Silakan proses pembelian.';
            $targetDivs = \App\Models\Division::whereIn('code_div', ['PUR', 'BLS'])->get();
            foreach ($targetDivs as $targetDiv) {
                \App\Models\Notification::create([
                    'title'          => $notifTitle,
                    'message'        => $notifMsg,
                    'type'           => 'info',
                    'redirect_url'   => route('purchase-requests.index'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $targetDiv->id,
                ]);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Purchase Request berhasil diajukan.',
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Purchase Request berhasil diajukan.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function bulkCreatePurchaseRequest(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        if ($request->has('detail_ids')) {
            $request->validate([
                'detail_ids'    => 'required|array|min:1',
                'detail_ids.*'  => 'exists:t_ppic_packaging_check_detail,id',
                'required_date' => 'required|date',
                'note'          => 'nullable|string',
            ]);
        } else {
            $request->validate([
                'items'              => 'required|array|min:1',
                'items.*.detail_id'  => 'required|integer|exists:t_ppic_packaging_check_detail,id',
                'items.*.qty'        => 'required|numeric|min:0.001',
                'items.*.supplier_id' => 'nullable|exists:m_supplier,id',
                'required_date'      => 'required|date',
                'note'               => 'nullable|string',
            ]);
        }

        try {
            if ($request->has('detail_ids')) {
                $details = PpicPackagingCheckDetail::with('packagingType')
                    ->whereIn('id', $request->detail_ids)
                    ->whereNull('pr_item_id')
                    ->get();
            } else {
                $detailIds = collect($request->items)->pluck('detail_id');
                $details = PpicPackagingCheckDetail::with('packagingType')
                    ->whereIn('id', $detailIds)
                    ->whereNull('pr_item_id')
                    ->get()
                    ->keyBy('id');
            }

            if ($details->isEmpty() || ($details instanceof \Illuminate\Support\Collection && $details->filter()->isEmpty())) {
                throw new Exception('Tidak ada item yang bisa diajukan.');
            }

            $prodDisplay = $check->poItem && $check->poItem->product
                ? 'Brand ' . ($check->poItem->product->brand?->brand_name ?? '') . ' Produk ' . $check->poItem->product->name
                : '-';

            $prNumber = null;
            $created = 0;
            $errors = [];

            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $check, $details, &$prNumber, $prodDisplay, &$created, &$errors) {
                foreach ($request->has('detail_ids') ? $details : $request->items as $item) {
                    if ($request->has('detail_ids')) {
                        $detail = $item;
                        $qty = $detail->selisih_kekurangan;
                        $supplierId = $detail->supplier_id;
                    } else {
                        $detail = $details->get($item['detail_id']);
                        if (!$detail) {
                            $errors[] = 'Detail #' . $item['detail_id'] . ' tidak valid.';
                            continue;
                        }
                        $qty = $item['qty'];
                        $supplierId = $item['supplier_id'] ?? $detail->supplier_id;
                    }

                    if ($detail->pr_item_id) {
                        $errors[] = ($detail->packagingType?->package_name ?? '-') . ' sudah diajukan.';
                        continue;
                    }

                    $prefix = 'PR/' . date('Y/m');
                    $last   = \App\Models\PurchaseRequest::where('request_number', 'like', $prefix . '/%')
                        ->orderBy('id', 'desc')->first();
                    $seq    = $last ? ((int) substr($last->request_number, -4)) + 1 : 1;
                    $prNumber = $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                    $pr = \App\Models\PurchaseRequest::create([
                        'request_number' => $prNumber,
                        'request_date'   => now()->toDateString(),
                        'requester_id'   => Auth::id(),
                        'note'           => $request->note ?? 'Pengajuan massal dari PPIC untuk ' . $prodDisplay,
                        'stage'          => 'purchasing',
                    ]);

                    $uomId = $detail->packagingType?->uom_id ?? $check->uom_id;
                    if (!$uomId) {
                        $uomId = \App\Models\Uom::where('symbol', 'pcs')->orWhere('name', 'PCS')->first()?->id;
                    }

                    $prItem = $pr->items()->create([
                        'item_type'        => 'PACKAGING',
                        'item_model'       => 'PackagingType',
                        'item_id'          => $detail->packaging_type_id,
                        'item_name'        => \App\Models\PackagingType::formatDisplayName($detail->packagingType),
                        'quantity'         => $qty,
                        'uom_id'           => $uomId,
                        'required_date'    => $request->required_date,
                        'supplier_id'      => $supplierId,
                        'note'             => 'PPIC Packaging Check #' . $check->id . ' | PO: ' . $check->purchaseOrder->po_number,
                        'warehouse_status' => 'Skipped',
                    ]);

                    $detail->update(['pr_item_id' => $prItem->id]);
                    $created++;
                }
            });

            if ($created === 0) {
                throw new Exception(implode(', ', $errors) ?: 'Tidak ada item yang berhasil diajukan.');
            }

            // Notify divisi terkait
            $notifTitle = 'PR Baru dari PPIC — Perlu Review Purchasing';
            $itemNames = $details->pluck('packagingType.package_name')->filter()->implode(', ');
            $notifMsg = Auth::user()->name . ' mengajukan pembelian <strong>' . $itemNames . '</strong> untuk PO: ' . $check->purchaseOrder->po_number . ' (No. PR: ' . ($prNumber ?? '-') . '). Silakan proses pembelian.';
            $targetDivs = \App\Models\Division::whereIn('code_div', ['PUR', 'BLS'])->get();
            foreach ($targetDivs as $targetDiv) {
                \App\Models\Notification::create([
                    'title'          => $notifTitle,
                    'message'        => $notifMsg,
                    'type'           => 'info',
                    'redirect_url'   => route('purchase-requests.index'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $targetDiv->id,
                ]);
            }

            $msg = $created . ' item berhasil diajukan.';
            if (!empty($errors)) {
                $msg .= ' Gagal: ' . implode(', ', $errors);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function booking(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $validated = $request->validate([
            'detail_id'  => 'required|exists:t_ppic_packaging_check_detail,id',
            'stock_id'   => 'required|exists:t_stock,id',
            'qty'        => 'required|numeric|min:0.001',
            'keterangan' => 'nullable|string',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::findOrFail($validated['detail_id']);
            $stock  = Stock::findOrFail($validated['stock_id']);
            $userId = Auth::id();

            $reserve = $this->stockService->bookStock(
                $stock,
                (float) $validated['qty'],
                $check->purchaseOrder->po_number,
                $validated['keterangan'] ?? '',
                $userId
            );

            $reserve->update([
                'referensi_product'      => $check->poItem?->product?->name,
                'product_id'             => $check->poItem?->product?->id,
                'ppic_packaging_check_id' => $check->id,
            ]);

            $detail->update([
                'stock_reserve_id'    => $reserve->id,
                'status_ketersediaan' => 'CUKUP',
                'selisih_kekurangan'  => 0,
            ]);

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

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Booking stok kemasan berhasil dilakukan.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan saat booking: ' . $e->getMessage());
        }
    }

    public function bookingMulti(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);
        $validated = $request->validate([
            'detail_id'             => 'required|exists:t_ppic_packaging_check_detail,id',
            'batches'               => 'required|array|min:1',
            'batches.*.stock_id'    => 'required|exists:t_stock,id',
            'batches.*.qty'         => 'required|numeric|min:0.001',
            'keterangan'            => 'nullable|string',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::findOrFail($validated['detail_id']);
            $userId = Auth::id();
            $reserveIds = [];

            foreach ($validated['batches'] as $batch) {
                $stock = Stock::findOrFail($batch['stock_id']);

                $reserve = $this->stockService->bookStock(
                    $stock,
                    (float) $batch['qty'],
                    $check->purchaseOrder->po_number,
                    $validated['keterangan'] ?? '',
                    $userId
                );

                $reserve->update([
                    'referensi_product'            => $check->poItem?->product?->name,
                    'product_id'                   => $check->poItem?->product?->id,
                    'ppic_packaging_check_id'       => $check->id,
                ]);

                $reserveIds[] = $reserve->id;
            }

            $detail->update([
                'stock_reserve_id'    => $reserveIds[0],
                'status_ketersediaan' => 'CUKUP',
                'selisih_kekurangan'  => 0,
            ]);

            $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
            if ($whsDiv) {
                $batchNumbers = collect($validated['batches'])->map(fn($b) => optional(Stock::find($b['stock_id']))->batch_number)->filter()->values();
                $totalQty = collect($validated['batches'])->sum('qty');
                \App\Models\Notification::create([
                    'title'          => 'Booking Bahan Pengemas oleh PPIC',
                    'message'        => Auth::user()->name . ' melakukan booking bahan pengemas <strong>' . ($detail->packagingType?->package_name ?? '-') . '</strong> untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . ($check->poItem?->product?->name ?? '-') . ', Qty: ' . number_format($totalQty, 2) . ', Batch: ' . $batchNumbers->implode(', ') . '). Silakan lakukan penurunan stok.',
                    'type'           => 'info',
                    'redirect_url'   => route('warehouse.gudang-bk.booking-releases'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }

            if ($request->expectsJson() || $request->ajax()) {
                $detail->refresh();
                return response()->json([
                    'success'     => true,
                    'message'     => 'Alokasi multi-batch berhasil dilakukan.',
                    'detail_id'   => $detail->id,
                    'status'      => $detail->status_ketersediaan,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Booking multi-batch berhasil.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function cancelBooking(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.cancel-booking'), 403);
        $validated = $request->validate([
            'detail_id' => 'required|exists:t_ppic_packaging_check_detail,id',
            'reason'    => 'nullable|string|max:500',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::findOrFail($validated['detail_id']);

            $reserves = \App\Models\StockReserve::where('ppic_packaging_check_id', $check->id)
                ->where('status', 'Pending')
                ->whereHas('stock', fn($q) => $q->where('item_id', $detail->packaging_type_id)->where('item_type', 'PackagingType'))
                ->get();

            if ($reserves->isEmpty()) {
                throw new Exception('Tidak ada booking aktif untuk item ini.');
            }

            $batchNumbers = [];
            $totalQty = 0;

            \Illuminate\Support\Facades\DB::transaction(function () use ($reserves, &$batchNumbers, &$totalQty) {
                foreach ($reserves as $reserve) {
                    if ($reserve->status === 'Consumed') {
                        throw new Exception('Booking sudah dikonsumsi (status: Consumed), tidak dapat dibatalkan.');
                    }
                    $batchNumbers[] = $reserve->stock->batch_number ?? '-';
                    $totalQty += (float) $reserve->qty_number;

                    $this->stockService->cancelBooking($reserve, Auth::id());
                }
            });

            $detail->update([
                'stock_reserve_id'    => null,
                'status_ketersediaan' => 'CUKUP',
                'selisih_kekurangan'  => 0,
            ]);

            $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
            if ($whsDiv) {
                \App\Models\Notification::create([
                    'title'          => 'Pembatalan Booking Bahan Pengemas oleh PPIC',
                    'message'        => Auth::user()->name . ' membatalkan booking bahan pengemas <strong>' . ($detail->packagingType?->package_name ?? '-') . '</strong> untuk PO ' . $check->purchaseOrder->po_number . ' (Batch: ' . implode(', ', $batchNumbers) . ', Qty: ' . number_format($totalQty, 2) . '). Stok dikembalikan ke gudang.',
                    'type'           => 'warning',
                    'redirect_url'   => route('warehouse.gudang-bk.booking-releases'),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $whsDiv->id,
                ]);
            }

            if ($request->expectsJson() || $request->ajax()) {
                $detail->refresh();
                return response()->json([
                    'success'   => true,
                    'message'   => 'Booking dari ' . count($batchNumbers) . ' batch (' . implode(', ', $batchNumbers) . ') berhasil dibatalkan.',
                    'detail_id' => $detail->id,
                    'status'    => $detail->status_ketersediaan,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Booking dari ' . count($batchNumbers) . ' batch berhasil dibatalkan.');
        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', $e->getMessage());
        }
    }

    public function bulkBooking(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $validated = $request->validate([
            'bookings'                     => 'required|array|min:1',
            'bookings.*.detail_id'         => 'required|exists:t_ppic_packaging_check_detail,id',
            'bookings.*.batches'           => 'required|array|min:1',
            'bookings.*.batches.*.stock_id' => 'required|exists:t_stock,id',
            'bookings.*.batches.*.qty'      => 'required|numeric|min:0.001',
        ]);

        try {
            $userId = Auth::id();
            $successCount = 0;
            $errors = [];

            foreach ($validated['bookings'] as $booking) {
                $detail = PpicPackagingCheckDetail::where('id', $booking['detail_id'])
                    ->whereNull('stock_reserve_id')
                    ->first();

                if (!$detail) {
                    $errors[] = "Detail #{$booking['detail_id']}: sudah dibooking atau tidak ditemukan.";
                    continue;
                }

                $reserveIds = [];

                foreach ($booking['batches'] as $batch) {
                    $stock = Stock::findOrFail($batch['stock_id']);

                    $reserve = $this->stockService->bookStock(
                        $stock,
                        (float) $batch['qty'],
                        $check->purchaseOrder->po_number,
                        $validated['keterangan'] ?? '',
                        $userId
                    );

                    $reserve->update([
                        'referensi_product'            => $check->poItem?->product?->name,
                        'product_id'                   => $check->poItem?->product?->id,
                        'ppic_packaging_check_id'       => $check->id,
                    ]);

                    $reserveIds[] = $reserve->id;
                }

                $detail->update([
                    'stock_reserve_id'    => $reserveIds[0],
                    'status_ketersediaan' => 'CUKUP',
                    'selisih_kekurangan'  => 0,
                ]);
                $successCount++;
            }

            if ($successCount > 0) {
                $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
                if ($whsDiv) {
                    \App\Models\Notification::create([
                        'title'          => 'Booking Bahan Pengemas oleh PPIC',
                        'message'        => Auth::user()->name . ' melakukan booking ' . $successCount . ' item bahan pengemas untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . ($check->poItem?->product?->name ?? '-') . '). Silakan lakukan penurunan stok.',
                        'type'           => 'info',
                        'redirect_url'   => route('warehouse.gudang-bk.booking-releases'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $whsDiv->id,
                    ]);
                }
            }

            $msg = $successCount > 0
                ? $successCount . ' item berhasil dibooking.'
                : 'Tidak ada item yang berhasil dibooking.';

            if (!empty($errors)) {
                $msg .= ' ' . implode(' ', $errors);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => $successCount > 0,
                    'message' => $msg,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with($successCount > 0 ? 'success' : 'error', $msg);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function getBatches(Request $request)
    {
        $search  = $request->q;
        $page    = (int) ($request->p ?? 1);
        $ptId    = (int) ($request->ingredient_master_id ?? $request->packaging_type_id);
        $today   = \Carbon\Carbon::today()->toDateString();
        $selectedStockId = $request->selected_stock_id;
        $nextAfter = $request->next_after;

        $query = Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->where('item_id', $ptId);

        if ($nextAfter) {
            $query->where('id', '>', (int) $nextAfter)
                  ->orderBy('qty_available', 'asc')
                  ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                  ->orderBy('expiry_date', 'asc')
                  ->orderBy('date_in', 'asc')
                  ->orderBy('id', 'asc');
        } else {
            $query->orderBy('qty_available', 'asc')
                  ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                  ->orderBy('expiry_date', 'asc')
                  ->orderBy('date_in', 'asc')
                  ->orderBy('id', 'asc');
        }

        if ($search) {
            $query->where(function ($q) use ($search, $selectedStockId) {
                $q->where('batch_number', 'like', "%{$search}%");
                if ($selectedStockId) {
                    $q->orWhere('id', $selectedStockId);
                }
            });
        } elseif ($selectedStockId) {
            $query->orWhere('id', $selectedStockId);
        }

        $results = $nextAfter ? $query->get() : $query->paginate(10);

        $data = $results->map(function ($s) {
            $available = (float) $s->qty_available;
            return [
                'id'   => $s->id,
                'text' => $s->batch_number . ' — Tersedia: ' . (
                    $available == floor($available)
                        ? number_format($available, 0, ',', '.')
                        : rtrim(number_format($available, 3, ',', '.'), '0')
                ) . ' | Exp: ' . ($s->expiry_date ? \Carbon\Carbon::parse($s->expiry_date)->format('d/m/Y') : '-'),
                'qty_available' => $available,
            ];
        });

        if ($nextAfter) {
            return response()->json(['results' => $data]);
        }

        return response()->json([
            'results' => $data,
            'pagination' => [
                'more' => $results->hasMorePages(),
            ],
        ]);
    }

    public function getBatchesForCascade(Request $request)
    {
        $ptId = (int) ($request->ingredient_master_id ?? $request->packaging_type_id);
        if (!$ptId) {
            return response()->json(['batches' => []]);
        }

        $today = \Carbon\Carbon::today()->toDateString();

        $stocks = Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->where('item_id', $ptId)
            ->where('qty_available', '>', 0)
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
                'text'          => $s->batch_number . ' — Tersedia: ' . $fmt($s->qty_available) . ($s->expiry_date ? ', Exp: ' . $s->expiry_date->format('d/m/Y') : ''),
                'batch_number'  => $s->batch_number,
                'qty_available' => (float) $s->qty_available,
                'expiry_date'   => $s->expiry_date,
            ]),
        ]);
    }

    public function getSuppliers(Request $request)
    {
        $search = $request->q;
        $selectedId = $request->selected_id;
        $packagingTypeId = $request->packaging_type_id;

        $query = \App\Models\Supplier::query();

        if ($packagingTypeId) {
            $pt = \App\Models\PackagingType::with('supplier')->find($packagingTypeId);
            if ($pt && $pt->supplier) {
                $query->where('id', $pt->supplier_id);
            } else {
                return response()->json([]);
            }
        } elseif ($selectedId) {
            $query->where('id', $selectedId);
        } elseif ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'like', "%{$search}%")
                  ->orWhere('supplier_code', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->limit(20)->get();

        return response()->json(
            $suppliers->map(fn($s) => [
                'id'   => $s->id,
                'text' => $s->full_name ?? $s->supplier_name,
            ])
        );
    }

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

            $stocks = \App\Models\Stock::where('po_reference', $po->po_number)
                ->where('item_type', 'PackagingType')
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

            $stocks = \App\Models\Stock::where('po_reference', $po->po_number)
                ->where('item_type', 'PackagingType')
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
            'success'    => true,
            'pr_number'  => $pr->request_number,
            'item_name'  => $prItem->item_name,
            'steps'      => [$step1, $step2, $step3, $step35, $step4, $step5, $step6],
        ]);
    }

    public function updateNotes(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $check->update(['notes' => $validated['notes'] ?? null]);

        return response()->json(['success' => true]);
    }

    public function calculatePreview(Request $request)
    {
        $request->validate([
            'po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi' => 'required|numeric|min:0.001',
        ]);

        $poItem = PurchaseOrderItem::with(['formula', 'product.brand'])->findOrFail($request->po_item_id);
        $qtyProduksi = (float) $request->qty_produksi;
        $formula = $poItem->formula;
        $customQtys = $request->input('qty_kebutuhan', []);

        $packagingTypes = PackagingType::whereIn('id', $request->packaging_ids ?? [])->get();
        $details = [];

        foreach ($packagingTypes as $pt) {
            $qtyKebutuhan = isset($customQtys[$pt->id]) ? (float) $customQtys[$pt->id] : $qtyProduksi;
            $stokTersedia = Stock::where('item_type', 'PackagingType')->where('item_id', $pt->id)->where('status_qc', 'Release')->sum('qty_available');
            $cukup = $stokTersedia >= $qtyKebutuhan;
            $details[] = [
                'packaging_type_id' => $pt->id,
                'nama_kemasan' => $pt->package_name ?? ($pt->name ?? '-'),
                'supplier_name' => $pt->supplier?->full_name,
                'qty_kebutuhan' => $qtyKebutuhan,
                'stok_tersedia' => $stokTersedia,
                'status' => $cukup ? 'CUKUP' : 'KURANG',
                'kekurangan' => $cukup ? 0 : $qtyKebutuhan - $stokTersedia,
            ];
        }

        return response()->json(['success' => true, 'details' => $details]);
    }

    public function calculatorPrint(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);

        $request->validate([
            'po_item_id'    => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi'  => 'required|numeric|min:0.001',
            'packaging_ids' => 'required|array',
            'packaging_ids.*' => 'exists:m_packaging_type,id',
            'qty_kebutuhan' => 'nullable|array',
        ]);

        $poItem = PurchaseOrderItem::with([
            'purchaseOrder.customer',
            'product.brand',
            'formula',
            'uom',
        ])->findOrFail($request->po_item_id);

        $qtyProduksi = (float) $request->qty_produksi;
        $customQtys = $request->input('qty_kebutuhan', []);

        $packagingTypes = PackagingType::with(['product.brand', 'uom', 'supplier'])->whereIn('id', $request->packaging_ids)->get();
        $details = [];

        foreach ($packagingTypes as $pt) {
            $qtyKebutuhan = isset($customQtys[$pt->id]) ? (float) $customQtys[$pt->id] : $qtyProduksi;
            $stokTersedia = Stock::where('item_type', 'PackagingType')
                ->where('item_id', $pt->id)
                ->where('status_qc', 'Release')
                ->sum('qty_available');
            $cukup = $stokTersedia >= $qtyKebutuhan;
            $parts = [];
            if ($pt->product && $pt->product->brand) {
                $parts[] = $pt->product->brand->brand_name;
            }
            $parts[] = $pt->package_name;
            if ($pt->product) {
                $parts[] = $pt->product->name;
            }
            if ($pt->netto && $pt->uom) {
                $netto = $pt->netto;
                if (floor($netto) == $netto) $netto = (int) $netto;
                $parts[] = $netto . ' ' . $pt->uom->symbol;
            }
            $supplierName = $pt->supplier?->supplier_name;
            $details[] = [
                'packaging_type_id'    => $pt->id,
                'nama_kemasan'         => implode(' ', $parts),
                'supplier_name'        => $supplierName,
                'qty_kebutuhan'        => $qtyKebutuhan,
                'stok_gudang'          => $stokTersedia,
                'status_ketersediaan'  => $cukup ? 'CUKUP' : 'KURANG',
                'selisih_kekurangan'   => $cukup ? 0 : $qtyKebutuhan - $stokTersedia,
            ];
        }

        $fpdf = new \App\Fpdf\PackagingCheckCalculatorPrintFpdf(
            $poItem,
            $qtyProduksi,
            $details,
        );

        $content = $fpdf->build();

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fpdf->getFilename() . '"',
        ]);
    }

    public function calculateShowPreview(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);

        $request->validate([
            'check_id' => 'required|exists:t_ppic_packaging_check,id',
        ]);

        $check = PpicPackagingCheck::with([
            'details.packagingType.product.brand',
            'details.packagingType.uom',
            'details.packagingType.supplier',
            'details.stockReserve',
            'details.prItem',
            'purchaseOrder',
        ])->findOrFail($request->check_id);

        $today = \Carbon\Carbon::today()->toDateString();
        $poNumber = $check->purchaseOrder?->po_number;

        // Stok live per packaging type
        $packagingTypeIds = $check->details->pluck('packaging_type_id')->unique()->filter()->values();

        $stokRows = Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereIn('item_id', $packagingTypeIds)
            ->selectRaw('item_id, SUM(qty_available) as total_available')
            ->groupBy('item_id')
            ->pluck('total_available', 'item_id');

        // Stock reserve: Pending & Consumed untuk check ini
        $pendingQtyByPT    = collect();
        $consumedQtyByPT   = collect();
        $pendingDetailByPT = collect();
        $consumedDetailByPT = collect();

        if ($poNumber) {
            $reserves = StockReserve::where('reference_no', $poNumber)
                ->whereIn('status', ['Pending', 'Consumed'])
                ->where('ppic_packaging_check_id', $check->id)
                ->whereHas('stock', fn($q) => $q->where('item_type', 'PackagingType'))
                ->with('stock')
                ->get();

            $pendingReserves  = $reserves->where('status', 'Pending');
            $consumedReserves = $reserves->where('status', 'Consumed');

            $pendingQtyByPT  = $pendingReserves->groupBy(fn($r) => $r->stock?->item_id)->map->sum('qty_number');
            $consumedQtyByPT = $consumedReserves->groupBy(fn($r) => $r->stock?->item_id)->map->sum('qty_number');

            $pendingDetailByPT = $pendingReserves
                ->groupBy(fn($r) => $r->stock?->item_id)
                ->map(fn($group) => $group->map(fn($r) => [
                    'batch_number' => $r->stock?->batch_number ?? '-',
                    'qty'          => (float) $r->qty_number,
                ]));

            $consumedDetailByPT = $consumedReserves
                ->groupBy(fn($r) => $r->stock?->item_id)
                ->map(fn($group) => $group->map(fn($r) => [
                    'batch_number' => $r->stock?->batch_number ?? '-',
                    'qty'          => (float) $r->qty_number,
                ]));
        }

        $details = $check->details->map(function ($detail) use ($stokRows, $pendingQtyByPT, $consumedQtyByPT, $pendingDetailByPT, $consumedDetailByPT) {
            $pt = $detail->packagingType;
            $ptId = $detail->packaging_type_id;

            // Nama kemasan
            $parts = [];
            if ($pt) {
                if ($pt->product?->brand) $parts[] = $pt->product->brand->brand_name;
                $parts[] = $pt->package_name;
                if ($pt->product)          $parts[] = $pt->product->name;
                if ($pt->netto && $pt->uom) {
                    $n = (float) $pt->netto;
                    $parts[] = ($n == (int)$n ? (int)$n : $n) . ' ' . $pt->uom->symbol;
                }
            }
            $namaKemasan  = implode(' ', $parts) ?: '-';
            $supplierId   = $pt?->supplier_id ?? $detail->supplier_id;
            $supplierName = $pt?->supplier?->supplier_name ?? ($detail->supplier?->supplier_name ?? '-');

            $qtyKebutuhan  = (float) $detail->qty_kebutuhan;
            $stokGudang    = (float) ($stokRows[$ptId] ?? 0);
            $pendingQty    = (float) ($pendingQtyByPT->get($ptId) ?? 0);
            $consumedQty   = (float) ($consumedQtyByPT->get($ptId) ?? 0);
            $totalBooked   = $pendingQty + $consumedQty;

            $isBooked = $totalBooked >= $qtyKebutuhan;
            $totalStok = $stokGudang + $totalBooked;

            $isPartiallyBooked = !$isBooked && $totalBooked > 0;
            $sisaKebutuhan = $totalBooked > 0 ? round(max(0.0, $qtyKebutuhan - $totalBooked), 3) : null;

            $status  = ($isBooked || $totalStok >= $qtyKebutuhan) ? 'CUKUP' : 'KURANG';
            $selisih = $isBooked ? 0.0 : max(0.0, round($qtyKebutuhan - $totalStok, 3));

            if ($isBooked) {
                $status  = 'CUKUP';
                $selisih = 0.0;
            }

            $prSubmitted = !is_null($detail->pr_item_id);
            $reserveStatus = $detail->stockReserve?->status;
            $reserveConsumed = $reserveStatus && !in_array($reserveStatus, ['Pending', 'Cancelled']);

            return [
                'id'                     => $detail->id,
                'packaging_type_id'      => $ptId,
                'nama_kemasan'           => $namaKemasan,
                'supplier_id'            => $supplierId,
                'supplier_name'          => $supplierName,
                'qty_kebutuhan'          => round($qtyKebutuhan, 3),
                'stok_gudang'            => round($stokGudang, 3),
                'status_ketersediaan'    => $status,
                'selisih_kekurangan'     => $selisih,
                'is_booked'              => $isBooked,
                'is_partially_booked'    => $isPartiallyBooked,
                'sisa_kebutuhan'         => $sisaKebutuhan,
                'booked_pending_qty'     => round($pendingQty, 3),
                'booked_consumed_qty'    => round($consumedQty, 3),
                'booked_pending_details' => ($pendingDetailByPT->get($ptId) ?? collect())->values()->toArray(),
                'booked_consumed_details'=> ($consumedDetailByPT->get($ptId) ?? collect())->values()->toArray(),
                'reserve_status'         => $reserveStatus,
                'reserve_consumed'       => $reserveConsumed,
                'stock_reserve_id'       => $detail->stock_reserve_id,
                'pr_submitted'           => $prSubmitted,
                'pr_item_id'             => $detail->pr_item_id,
            ];
        });

        return response()->json([
            'success' => true,
            'details' => $details,
        ]);
    }

    public function show(PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);
        $check->load([
            'details.packagingType.product.brand',
            'details.packagingType.uom',
            'details.packagingType.supplier',
            'details.supplier',
            'details.stockReserve.stock',
            'details.prItem',
            'purchaseOrder.customer',
            'poItem.product.brand',
            'poItem.formula',
            'poItem.uom',
            'uom',
        ]);

        $packagingTypeIds = $check->details->pluck('packaging_type_id')->unique()->filter()->values();

        $today = \Carbon\Carbon::today()->toDateString();

        $stokRows = Stock::where('status_qc', 'Release')
            ->where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->whereIn('item_id', $packagingTypeIds)
            ->selectRaw('item_id, SUM(qty_available) as total_available')
            ->groupBy('item_id')
            ->pluck('total_available', 'item_id');

        $sisaStokByDetail = [];
        foreach ($check->details as $detail) {
            $sisaStokByDetail[$detail->id] = (float) ($stokRows[$detail->packaging_type_id] ?? 0);
        }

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
                    ->with('stock')
                    ->get()
                    ->groupBy(fn($r) => $r->stock?->item_id ?? 0);
            }
            foreach ($allocated as $detail) {
                $batches = collect([]);
                if ($detail->stockReserve?->stock) {
                    $batches->push($detail->stockReserve->stock->batch_number);
                }
                $ptId = $detail->packaging_type_id;
                if ($ptId && $allReserves->has($ptId)) {
                    foreach ($allReserves->get($ptId) as $r) {
                        if ($r->stock) $batches->push($r->stock->batch_number);
                    }
                }
                $batchInfoByDetail[$detail->id] = $batches->unique()->values()->implode(', ');
            }
        }

        $suppliersByDetail = [];
        foreach ($check->details as $detail) {
            $pt = $detail->packagingType;
            if ($pt && $pt->supplier) {
                $suppliersByDetail[$detail->id] = collect([$pt->supplier]);
            } else {
                $suppliersByDetail[$detail->id] = collect([]);
            }
        }

        $eligibleBulkBooking = $check->details->filter(function ($d) use ($sisaStokByDetail) {
            return is_null($d->stock_reserve_id)
                && ($sisaStokByDetail[$d->id] ?? 0) >= (float) $d->qty_kebutuhan;
        })->count();

        $page = 'PPIC - Cek Kebutuhan Kemasan';

        return view('pages.admin.ppic.packaging_check.show', compact('check', 'page', 'suppliersByDetail', 'sisaStokByDetail', 'batchInfoByDetail', 'eligibleBulkBooking'));
    }

    public function searchPackagingTypes(Request $request)
    {
        $page = (int) $request->get('page', 1);
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $search = $request->get('search', '');

        $query = PackagingType::query()
            ->leftJoin('t_stock', function ($join) {
                $join->on('m_packaging_type.id', '=', 't_stock.item_id')
                    ->where('t_stock.item_type', 'PackagingType')
                    ->where('t_stock.status_qc', 'Release');
            })
            ->leftJoin('m_supplier', 'm_packaging_type.supplier_id', '=', 'm_supplier.id')
            ->leftJoin('m_products', 'm_packaging_type.product_id', '=', 'm_products.id')
            ->leftJoin('m_brand', 'm_products.brand_id', '=', 'm_brand.id')
            ->leftJoin('m_uom', 'm_packaging_type.uom_id', '=', 'm_uom.id')
            ->where('m_packaging_type.is_active', 1)
            ->whereNotIn('m_packaging_type.type', ['Primary Master', 'Secondary Master'])
            ->select('m_packaging_type.id', 'm_packaging_type.package_name', 'm_packaging_type.type', 'm_packaging_type.supplier_id', 'm_supplier.supplier_name', 'm_brand.brand_name', 'm_products.name as product_name', 'm_packaging_type.netto', 'm_uom.symbol as uom_symbol', \DB::raw('COALESCE(SUM(t_stock.qty_available), 0) as total_stok'))
            ->groupBy('m_packaging_type.id', 'm_packaging_type.package_name', 'm_packaging_type.type', 'm_packaging_type.supplier_id', 'm_supplier.supplier_name', 'm_brand.brand_name', 'm_products.name', 'm_packaging_type.netto', 'm_uom.symbol');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('m_packaging_type.package_name', 'like', "%{$search}%")
                    ->orWhere('m_products.name', 'like', "%{$search}%")
                    ->orWhere('m_supplier.supplier_name', 'like', "%{$search}%")
                    ->orWhere('m_brand.brand_name', 'like', "%{$search}%")
                    ->orWhere('m_packaging_type.netto', 'like', "%{$search}%")
                    ->orWhere('m_uom.symbol', 'like', "%{$search}%")
                    ->orWhere('m_uom.name', 'like', "%{$search}%");
            });
        }

        $total = $query->get()->count();

        $items = $query->limit($limit)->offset($offset)->get();

        $results = $items->map(function ($item) {
            $parts = [];
            if ($item->brand_name) {
                $parts[] = strtolower($item->brand_name);
            }
            if ($item->package_name) {
                $parts[] = strtolower($item->package_name);
            }
            if ($item->product_name) {
                $parts[] = strtolower($item->product_name);
            }
            if ($item->netto && $item->uom_symbol) {
                $netto = $item->netto;
                if (floor($netto) == $netto) $netto = (int) $netto;
                $parts[] = $netto . ' ' . $item->uom_symbol;
            }
            if ($item->supplier_name) {
                $parts[] = strtolower($item->supplier_name);
            }
            $text = implode(' ', $parts);

            return [
                'id' => $item->id,
                'text' => $text,
                'supplier_id' => $item->supplier_id,
                'supplier_name' => $item->supplier_name,
                'total_stok' => (float) $item->total_stok,
            ];
        });

        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => $offset + $limit < $total,
            ],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.create'), 403);
        $validated = $request->validate([
            'po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'qty_produksi' => 'required|numeric|min:0.001',
            'overhead_type' => 'required|in:Persentase,Nominal,None',
            'overhead_value' => 'required|numeric|min:0',
            'packaging_types' => 'required|array|min:1',
            'packaging_types.*.packaging_type_id' => 'required|exists:m_packaging_type,id',
            'packaging_types.*.qty_kebutuhan' => 'required|numeric|min:0.001',
        ]);

        try {
            $poItem = PurchaseOrderItem::with('product.brand', 'formula', 'uom')->findOrFail($validated['po_item_id']);

            $nettoProduk = (float) $poItem->netto;
            $totalProduksi = $this->service->calculateTotalProduksi((float) $validated['qty_produksi'], $nettoProduk, $validated['overhead_type'], (float) $validated['overhead_value']);

            $check = DB::transaction(function () use ($poItem, $validated, $totalProduksi, $nettoProduk) {
                $check = PpicPackagingCheck::create([
                    'po_id' => $poItem->purchase_orders_id,
                    'po_item_id' => $poItem->id,
                    'qty_produksi' => (float) $validated['qty_produksi'],
                    'netto_produk' => $nettoProduk,
                    'overhead_type' => $validated['overhead_type'],
                    'overhead_value' => (float) $validated['overhead_value'],
                    'total_produksi' => $totalProduksi,
                    'uom_id' => $poItem->uom_id,
                    'created_by' => Auth::id(),
                ]);

                foreach ($validated['packaging_types'] as $ptData) {
                    $packagingType = PackagingType::find($ptData['packaging_type_id']);

                    $qtyKebutuhan = (float) $ptData['qty_kebutuhan'];

                    // status_ketersediaan & selisih_kekurangan tidak disimpan ke DB
                    // — dihitung live saat ditampilkan (realtime dari stok)
                    PpicPackagingCheckDetail::create([
                        'check_id'          => $check->id,
                        'packaging_type_id' => $packagingType->id,
                        'supplier_id'       => $packagingType->supplier_id,
                        'qty_kebutuhan'     => $qtyKebutuhan,
                    ]);
                }

                return $check;
            });

            return redirect()->route('ppic.packaging-check.show', $check->id)->with('success', 'Pengecekan kebutuhan kemasan berhasil dilakukan.');
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function history(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);
        if ($request->ajax()) {
            $query = PpicPackagingCheck::with(['purchaseOrder', 'poItem.product.brand', 'poItem.formula', 'creator', 'details', 'uom']);

            $user = Auth::user();
            if (!$user->can('ppic.packaging-check.view-all')) {
                $query->where('created_by', $user->id);
            }

            if ($request->filled('date_from')) {
                $query->whereDate('t_ppic_packaging_check.created_at', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('t_ppic_packaging_check.created_at', '<=', $request->date_to);
            }
            if ($request->filled('po_number')) {
                $query->whereHas('purchaseOrder', fn($q) => $q->where('po_number', 'like', "%{$request->po_number}%"));
            }
            if ($request->filled('product_name')) {
                $searchProd = $request->input('product_name');
                $query->where(function ($q) use ($searchProd) {
                    $q->whereHas('poItem.product', function ($prod) use ($searchProd) {
                        $prod->where('name', 'like', "%{$searchProd}%");
                    })->orWhereHas('poItem.product.brand', function ($brand) use ($searchProd) {
                        $brand->where('brand_name', 'like', "%{$searchProd}%");
                    });
                });
            }

            if ($request->filled('search') && !empty($request->search['value'])) {
                $searchValue = $request->search['value'];
                $query->where(function ($q) use ($searchValue) {
                    $q->whereHas('purchaseOrder', function ($po) use ($searchValue) {
                        $po->where('po_number', 'like', "%{$searchValue}%");
                    })
                        ->orWhereHas('poItem.product', function ($prod) use ($searchValue) {
                            $prod->where('name', 'like', "%{$searchValue}%");
                        })
                        ->orWhereHas('poItem.product.brand', function ($brand) use ($searchValue) {
                            $brand->where('brand_name', 'like', "%{$searchValue}%");
                        })
                        ->orWhereHas('creator', function ($user) use ($searchValue) {
                            $user->where('name', 'like', "%{$searchValue}%");
                        });
                });
            }

            if ($request->filled('status_filter') && $request->input('status_filter') !== 'all') {
                $sf = $request->input('status_filter');
                if ($sf === 'selesai') {
                    $query
                        ->whereHas('details', function ($q) {
                            $q->whereNotNull('stock_reserve_id');
                        })
                        ->whereDoesntHave('details.stockReserve', function ($q) {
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

            $query->orderByDesc('t_ppic_packaging_check.created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_produk', function ($c) {
                    $po = $c->purchaseOrder;
                    $noPo = $po ? $po->po_number : '-';
                    $tglPo = $po && $po->po_date ? \Carbon\Carbon::parse($po->po_date)->format('d/m/Y') : '-';

                    $item = $c->poItem;
                    if ($item && $item->product) {
                        $brandName = $item->product->brand ? $item->product->brand->brand_name : null;
                        $productName = $item->product->name;
                        $display = $brandName ? $brandName . ' ' . $productName : $productName;
                    } else {
                        $display = '-';
                    }

                    $formulaNo = $item && $item->formula ? $item->formula->formula_no : '-';

                    return '<div><i class="fa fa-cube" style="color:#999;"></i> <strong style="font-size:13px;">' . e($display) . '</strong></div>' . '<div style="font-size:11px;color:#888;"><i class="fa fa-file-text-o"></i> ' . e($noPo) . ' · ' . $tglPo . '</div>' . '<small class="text-muted" style="font-size:10px;">No Formulasi: ' . e($formulaNo) . '</small>';
                })
                ->addColumn('qty_produksi', function ($c) {
                    $qty = rtrim(rtrim(number_format($c->qty_produksi, 3), '0'), '.');
                    $satuan = $c->uom ? $c->uom->symbol : 'Unit';
                    $html = $qty . ' ' . e($satuan);
                    if ($c->overhead_type !== 'None') {
                        $over = $c->overhead_type === 'Persentase' ? number_format($c->overhead_value, 2) . '%' : 'Rp ' . number_format($c->overhead_value, 0, ',', '.');
                        $html .= '<br><small style="color:#888;">Over ' . $over . '</small>';
                    }
                    return $html;
                })
                ->addColumn('status_summary', function ($c) {
                    $cukup = $c->details->where('status_ketersediaan', 'CUKUP')->count();
                    $kurang = $c->details->where('status_ketersediaan', 'KURANG')->count();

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
                ->addColumn('progress_booking', function ($c) {
                    $total = $c->details->count();
                    $terbooking = $c->details
                        ->filter(function ($d) {
                            return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                        })
                        ->count();
                    $pct = $total > 0 ? round(($terbooking / $total) * 100) : 0;
                    $warna = $pct >= 100 ? '#4caf50' : ($pct > 0 ? '#f0ad4e' : '#999');
                    $qtyKurang = $c->details->where('status_ketersediaan', 'KURANG')->count();

                    $pending = $c->details
                        ->filter(function ($d) {
                            return $d->stockReserve && $d->stockReserve->status === 'Pending';
                        })
                        ->count();
                    $consumed = $terbooking - $pending;

                    $txt = $terbooking . '/' . $total . ' dibooking';
                    if ($pending > 0 && $consumed > 0) {
                        $txt .= ' (' . $pending . ' booking, ' . $consumed . ' turun)';
                    } elseif ($pending > 0) {
                        $txt .= ' (' . $pending . ' booking)';
                    } elseif ($consumed > 0) {
                        $txt .= ' (' . $consumed . ' turun)';
                    }
                    if ($qtyKurang > 0) {
                        $txt .= ' · ' . $qtyKurang . ' kurang';
                    }
                    return '<div style="font-size:12px;white-space:nowrap;">' . '<div class="progress" style="height:6px;margin-bottom:4px;background:#eee;border-radius:3px;">' . '<div class="progress-bar" style="width:' . $pct . '%;background:' . $warna . ';border-radius:3px;"></div>' . '</div>' . '<span style="color:' . $warna . ';font-size:11px;">' . $txt . '</span>' . '</div>';
                })
                ->addColumn('status_pengecekan', function ($c) {
                    return match ($c->booking_status) {
                        'Selesai' => '<span class="label label-success" style="font-size:11px;">Selesai</span>',
                        'Ada Booking Aktif' => '<span class="label label-warning" style="font-size:11px;">Booking Aktif</span>',
                        default => '<span class="label label-default" style="font-size:11px;background:#6c757d;color:#fff;">Hanya Cek</span>',
                    };
                })
                ->addColumn('revision_info', function ($c) {
                    $count = $c->po_item_id ? PpicFormulaRevision::whereHas('check', fn($q) => $q->where('po_item_id', $c->po_item_id))->count() : 0;
                    if ($count === 0) {
                        return '<span class="text-muted">—</span>';
                    }
                    $latestRev = PpicFormulaRevision::whereHas('check', fn($q) => $q->where('po_item_id', $c->po_item_id))->latest('id')->first();
                    if ($latestRev) {
                        $url = route('ppic.formula-revision.show', $latestRev->id);
                        return '<a href="' . $url . '" class="label label-warning" style="cursor:pointer;text-decoration:none;" target="_blank"><i class="fa fa-exchange"></i> ' . $count . ' Revisi</a>';
                    }
                    return '<span class="label label-warning" style="cursor:default;"><i class="fa fa-exchange"></i> ' . $count . ' Revisi</span>';
                })
                ->addColumn('created_info', function ($c) {
                    $date = $c->created_at->format('d/m/Y H:i');
                    $user = $c->creator ? $c->creator->name : '-';
                    return '<strong>' . $date . '</strong><br><small class="text-muted">' . $user . '</small>';
                })
                ->addColumn('action', function ($c) {
                    $bookingCount = $c->details
                        ->filter(function ($d) {
                            return $d->stock_reserve_id && optional($d->stockReserve)->status !== 'Cancelled';
                        })
                        ->count();
                    $hasBooking = $bookingCount > 0;

                    $btn =
                        '<a href="' .
                        route('ppic.packaging-check.show', $c->id) .
                        '" class="btn btn-info btn-xs">
                                <i class="fa fa-eye"></i> Detail
                            </a>';
                    $btn .=
                        ' <button type="button" class="btn btn-warning btn-xs btn-edit-check"
                                data-check-id="' .
                        $c->id .
                        '"
                                data-edit-url="' .
                        route('ppic.packaging-check.edit', $c->id) .
                        '"
                                data-booking-count="' .
                        $bookingCount .
                        '"
                                data-has-booking="' .
                        ($hasBooking ? '1' : '0') .
                        '"
                                title="' .
                        ($hasBooking ? $bookingCount . ' kemasan sudah dibooking' : 'Edit sesi cek') .
                        '">
                                <i class="fa fa-edit"></i>
                            </button>';
                    $btn .=
                        ' <button type="button" class="btn btn-danger btn-xs btn-delete-check"
                                data-check-id="' .
                        $c->id .
                        '"
                                data-delete-url="' .
                        route('ppic.packaging-check.destroy', $c->id) .
                        '"
                                data-booking-count="' .
                        $bookingCount .
                        '"
                                data-has-booking="' .
                        ($hasBooking ? '1' : '0') .
                        '"
                                title="' .
                        ($hasBooking ? $bookingCount . ' kemasan sudah dibooking' : 'Hapus sesi cek') .
                        '">
                                <i class="fa fa-trash"></i>
                            </button>';
                    return $btn;
                })
                ->filterColumn('po_produk', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereHas('purchaseOrder', function ($po) use ($keyword) {
                            $po->where('po_number', 'like', "%{$keyword}%");
                        })
                            ->orWhereHas('poItem.product', function ($prod) use ($keyword) {
                                $prod->where('name', 'like', "%{$keyword}%");
                            })
                            ->orWhereHas('poItem.product.brand', function ($brand) use ($keyword) {
                                $brand->where('brand_name', 'like', "%{$keyword}%");
                            });
                    });
                })
                ->filterColumn('created_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereDate('created_at', 'like', "%{$keyword}%")->orWhereHas('creator', function ($user) use ($keyword) {
                            $user->where('name', 'like', "%{$keyword}%");
                        });

                        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $keyword, $matches)) {
                            $dbDate = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                            $q->orWhereDate('created_at', $dbDate);
                        }
                    });
                })
                ->rawColumns(['po_produk', 'status_summary', 'progress_booking', 'status_pengecekan', 'revision_info', 'created_info', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Riwayat Cek Kemasan';
        return view('pages.admin.ppic.packaging_check.history', compact('page'));
    }

    public function cancelPurchaseRequest(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $validated = $request->validate([
            'detail_id' => 'required|exists:t_ppic_packaging_check_detail,id',
        ]);

        try {
            $detail = PpicPackagingCheckDetail::with('prItem.purchaseRequest')->findOrFail($validated['detail_id']);

            if (!$detail->pr_item_id) {
                throw new \Exception('Bahan ini belum diajukan.');
            }

            $prItem = $detail->prItem;
            if (!$prItem) {
                $detail->update(['pr_item_id' => null]);
                return response()->json([
                    'success' => true,
                    'message' => 'Data PR tidak ditemukan, referensi dibersihkan.',
                ]);
            }

            $hasProcurementOrder = \App\Models\ProcurementOrderItem::where('purchase_request_item_id', $prItem->id)->exists();
            if ($hasProcurementOrder) {
                throw new \Exception('Tidak dapat membatalkan. PR item sudah memiliki Procurement Order.');
            }

            $pr = $prItem->purchaseRequest;

            \Illuminate\Support\Facades\DB::transaction(function () use ($detail, $prItem, $pr) {
                $prItem->delete();

                if ($pr && $pr->items()->count() === 0) {
                    $pr->delete();
                }

                $detail->update(['pr_item_id' => null]);
            });

            $prodDisplay = $check->poItem && $check->poItem->product
                ? ($check->poItem->product->brand?->brand_name ?? '') . ' ' . $check->poItem->product->name
                : '-';

            $notifTitle = 'PR Dibatalkan oleh PPIC';
            $notifMsg = Auth::user()->name . ' membatalkan pengajuan <strong>' . ($detail->packagingType?->package_name ?? '-') . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $check->purchaseOrder->po_number . ').';
            $targetDivs = \App\Models\Division::whereIn('code_div', ['PUR', 'BLS'])->get();
            foreach ($targetDivs as $targetDiv) {
                \App\Models\Notification::create([
                    'title'          => $notifTitle,
                    'message'        => $notifMsg,
                    'type'           => 'info',
                    'redirect_url'   => route('ppic.packaging-check.show', $check->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $targetDiv->id,
                ]);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pengajuan pembelian berhasil dibatalkan.',
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', 'Pengajuan pembelian berhasil dibatalkan.');
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function bulkCancelPurchaseRequest(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.manage'), 403);

        $validated = $request->validate([
            'detail_ids'   => 'required|array|min:1',
            'detail_ids.*' => 'exists:t_ppic_packaging_check_detail,id',
        ]);

        try {
            $details = PpicPackagingCheckDetail::with('prItem.purchaseRequest')
                ->whereIn('id', $validated['detail_ids'])
                ->whereNotNull('pr_item_id')
                ->get();

            if ($details->isEmpty()) {
                throw new \Exception('Tidak ada item yang bisa dibatalkan.');
            }

            $cancelledNames = [];
            $errors = [];

            foreach ($details as $detail) {
                $prItem = $detail->prItem;

                if (!$prItem) {
                    $detail->update(['pr_item_id' => null]);
                    $cancelledNames[] = $detail->packagingType?->package_name ?? '-';
                    continue;
                }

                $hasProcurementOrder = \App\Models\ProcurementOrderItem::where('purchase_request_item_id', $prItem->id)->exists();
                if ($hasProcurementOrder) {
                    $errors[] = ($detail->packagingType?->package_name ?? '-') . ' sudah memiliki PO';
                    continue;
                }

                $pr = $prItem->purchaseRequest;

                \Illuminate\Support\Facades\DB::transaction(function () use ($detail, $prItem, $pr) {
                    $prItem->delete();

                    if ($pr && $pr->items()->count() === 0) {
                        $pr->delete();
                    }

                    $detail->update(['pr_item_id' => null]);
                });

                $cancelledNames[] = $detail->packagingType?->package_name ?? '-';
            }

            $prodDisplay = $check->poItem && $check->poItem->product
                ? ($check->poItem->product->brand?->brand_name ?? '') . ' ' . $check->poItem->product->name
                : '-';

            $notifTitle = 'PR Dibatalkan oleh PPIC (Massal)';
            $notifMsg = Auth::user()->name . ' membatalkan pengajuan <strong>' . implode(', ', $cancelledNames) . '</strong> untuk Produk ' . $prodDisplay . ' (PO: ' . $check->purchaseOrder->po_number . ').';
            $targetDivs = \App\Models\Division::whereIn('code_div', ['PUR', 'BLS'])->get();
            foreach ($targetDivs as $targetDiv) {
                \App\Models\Notification::create([
                    'title'          => $notifTitle,
                    'message'        => $notifMsg,
                    'type'           => 'info',
                    'redirect_url'   => route('ppic.packaging-check.show', $check->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $targetDiv->id,
                ]);
            }

            $msg = count($cancelledNames) . ' pengajuan berhasil dibatalkan.';
            if (!empty($errors)) {
                $msg .= ' Gagal: ' . implode(', ', $errors);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('success', $msg);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function bulkCancelBooking(Request $request, PpicPackagingCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.cancel-booking'), 403);

        $validated = $request->validate([
            'detail_ids'   => 'required|array|min:1',
            'detail_ids.*' => 'exists:t_ppic_packaging_check_detail,id',
        ]);

        try {
            $details = PpicPackagingCheckDetail::whereIn('id', $validated['detail_ids'])
                ->whereNotNull('stock_reserve_id')
                ->get();

            if ($details->isEmpty()) {
                throw new \Exception('Tidak ada item dengan booking aktif.');
            }

            $successCount = 0;
            $errors = [];

            foreach ($details as $detail) {
                $reserves = \App\Models\StockReserve::where('ppic_packaging_check_id', $check->id)
                    ->where('status', 'Pending')
                    ->whereHas('stock', fn($q) => $q->where('item_id', $detail->packaging_type_id)->where('item_type', 'PackagingType'))
                    ->get();

                if ($reserves->isEmpty()) {
                    $errors[] = ($detail->packagingType?->package_name ?? '-') . ': tidak ada booking aktif.';
                    continue;
                }

                foreach ($reserves as $reserve) {
                    $this->stockService->cancelBooking($reserve, Auth::id());
                }

                $detail->update([
                    'stock_reserve_id'    => null,
                    'status_ketersediaan' => 'CUKUP',
                    'selisih_kekurangan'  => 0,
                ]);
                $successCount++;
            }

            if ($successCount > 0) {
                $whsDiv = \App\Models\Division::where('code_div', 'WHS')->first();
                if ($whsDiv) {
                    \App\Models\Notification::create([
                        'title'          => 'Pembatalan Booking Bahan Pengemas oleh PPIC',
                        'message'        => Auth::user()->name . ' membatalkan ' . $successCount . ' booking bahan pengemas untuk PO ' . $check->purchaseOrder->po_number . ' (Produk: ' . ($check->poItem?->product?->name ?? '-') . '). Stok dikembalikan ke gudang.',
                        'type'           => 'warning',
                        'redirect_url'   => route('warehouse.gudang-bk.booking-releases'),
                        'from_user_id'   => Auth::id(),
                        'to_division_id' => $whsDiv->id,
                    ]);
                }
            }

            $msg = $successCount > 0
                ? $successCount . ' booking berhasil dibatalkan.'
                : 'Tidak ada booking yang berhasil dibatalkan.';

            if (!empty($errors)) {
                $msg .= ' ' . implode(' ', $errors);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => $successCount > 0,
                    'message' => $msg,
                ]);
            }

            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with($successCount > 0 ? 'success' : 'error', $msg);
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->route('ppic.packaging-check.show', $check->id)
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function historyStatusCounts(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.packaging-check.view'), 403);

        $user = Auth::user();

        $baseQuery = PpicPackagingCheck::query();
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
            $baseQuery->where(function ($q) use ($request) {
                $q->whereHas('poItem.product', function ($prod) use ($request) {
                    $prod->where('name', 'like', '%' . $request->input('product_name') . '%');
                })->orWhereHas('poItem.product.brand', function ($brand) use ($request) {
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

    public function getPackagingMasters(Request $request)
    {
        $result = PackagingType::search($request->search ?? '', [
            'page'           => (int) ($request->page ?? 1),
            'limit'          => 10,
            'order_by'       => 'package_name',
            'load_relations' => false,
        ]);

        return response()->json($result);
    }

    public function searchPackagingUsage(Request $request)
    {
        $packagingTypeId = $request->input('packaging_type_id');
        $statusBooking = $request->input('status_booking');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = PpicPackagingCheckDetail::with([
            'check.purchaseOrder',
            'check.poItem.product.brand',
            'check.creator',
            'packagingType',
            'stockReserve.stock',
        ])->where('packaging_type_id', $packagingTypeId);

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
                'packaging_name' => $d->packagingType ? PackagingType::formatDisplayName($d->packagingType) : '-',
                'qty_kebutuhan'  => (float) $d->qty_kebutuhan,
                'batch_numbers'  => implode(', ', $batchNumbers) ?: '-',
                'status_booking' => $status,
                'dibooking_oleh' => $reserve && $reserve->requester ? $reserve->requester->name : '-',
                'check_url'      => $check ? route('ppic.packaging-check.show', $check->id) : '#',
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
            'total'   => $data->count(),
        ]);
    }
}
