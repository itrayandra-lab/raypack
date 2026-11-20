<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Filling;
use App\Models\FillingHandover;
use App\Models\FillingReject;
use App\Models\FillingQc;
use App\Models\FillingSampling;
use App\Models\OperationActivity;
use App\Models\ProductionItem;
use App\Models\Stock;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FillingController extends Controller
{
    protected StockService $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $statusFilter = $request->get('status', 'semua');

        if ($request->ajax()) {
            $query = ProductionItem::query()->setEagerLoads([])
                ->select([
                    'pi.*',
                    'p.production_no',
                    'p.netto as production_netto',
                    'p.qty_production as production_qty_production',
                    'p.total_production as production_total_production',
                    'p.total_lot as production_total_lot',
                    'p.product_id',
                    'p.formula_id as production_formula_id',
                    'p.uom_id as production_uom_id',
                    'prod.name as product_name',
                    'b.brand_name',
                    'u.symbol as uom_symbol',
                    'm.id as mixing_id',
                    'm.status as mixing_status',
                    'qcrec.status as qc_status',
                    'qcrec.qc_no',
                    'qcrec.checked_by as qc_checked_by',
                    'qcrec.checked_at as qc_checked_at',
                    'checker.name as checker_name',
                    'fl.id as filling_id',
                    'fl.status as filling_status',
                    'fl.filling_output_qty',
                    \DB::raw('(select coalesce(sum(qty),0) from t_filling_handovers where filling_id = fl.id and status = "diterima") as handover_diterima'),
                    \DB::raw('(select id from t_stock where batch_number = pi.batch_no and warehouses_category = "Gudang Ruahan" limit 1) as stock_ruahan_id'),
                    'flqc.status as latest_qc_status',
                ])
                ->from('t_production_items as pi')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->join('t_mixing as m', 'm.production_item_id', '=', 'pi.id')
                ->join('t_quality_check as qcrec', fn ($j) => $j->on('qcrec.context_id', '=', 'm.id')->where('qcrec.type', '=', 'MIXING'))
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('m_uom as u', 'p.uom_id', '=', 'u.id')
                ->leftJoin('users as checker', 'qcrec.checked_by', '=', 'checker.id')
                ->leftJoin('t_filling as fl', 'fl.production_item_id', '=', 'pi.id')
                ->leftJoin('t_filling_qc as flqc', function ($join) {
                    $join->on('flqc.filling_id', '=', 'fl.id')
                         ->whereRaw('flqc.id = (select max(id) from t_filling_qc where filling_id = fl.id)');
                })
                ->where('m.status', 'diterima')
                ->where('qcrec.status', 'diterima')
                ->when($statusFilter === 'draft', function ($q) {
                    $q->where(function ($qq) {
                        $qq->whereNull('fl.id')
                           ->orWhere('fl.status', 'draft');
                    });
                })
                ->when(in_array($statusFilter, ['proses', 'pending', 'selesai']), fn($q) => $q->where('fl.status', $statusFilter))
                ->orderByDesc('pi.created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('no_batch', function ($pi) {
                    $isAvailable = !is_null($pi->stock_ruahan_id ?? null);
                    $badge = $isAvailable
                        ? '<span class="label label-success" style="margin-left:4px;">Tersedia</span>'
                        : '<span class="label label-danger" style="margin-left:4px;">Belum Tersedia</span>';
                    return '<strong>' . ($pi->batch_no ?? '-') . '</strong> ' . $badge;
                })
                ->addColumn('produk', function ($pi) {
                    $name = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    if ($pi->production_netto) {
                        $fmt = function ($v) {
                            $v = (float) $v;
                            if ($v == (int) $v) return number_format($v, 0, ',', '.');
                            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
                        };
                        $name .= ' ' . $fmt($pi->production_netto) . ($pi->uom_symbol ?? '');
                    }
                    return '<strong>' . $name . '</strong>';
                })
                ->addColumn('total_filling', function ($pi) {
                    $hasilFilling = (float) ($pi->filling_output_qty ?? 0);
                    $hasilFillingStr = $hasilFilling ? number_format($hasilFilling, 0, ',', '.') . ' pcs' : '-';
                    $totalDiterima = (float) ($pi->handover_diterima ?? 0);
                    $diterimaStr = $totalDiterima ? number_format($totalDiterima, 0, ',', '.') . ' pcs' : '-';
                    return '<div style="line-height:1.6">'
                        . '<strong>Hasil Filling:</strong> ' . $hasilFillingStr . '<br>'
                        . '<strong>Diterima Sekunder:</strong> ' . $diterimaStr
                        . '</div>';
                })
                ->addColumn('qc_status', function ($pi) {
                    if ($pi->latest_qc_status) {
                        $labels = [
                            'diterima' => ['label' => 'Diterima', 'class' => 'label-success'],
                            'revisi'   => ['label' => 'Revisi',   'class' => 'label-warning'],
                            'ditolak'  => ['label' => 'Ditolak',  'class' => 'label-danger'],
                        ];
                        $s = $labels[$pi->latest_qc_status] ?? ['label' => strtoupper($pi->latest_qc_status), 'class' => 'label-default'];
                        return '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                    }
                    return '<span class="label label-default">-</span>';
                })
                ->addColumn('status_filling', function ($pi) {
                    $status = $pi->filling_status ?? null;
                    $labels = [
                        'draft'    => ['label' => 'Draft',   'class' => 'label-default'],
                        'proses'   => ['label' => 'Diproses','class' => 'label-warning'],
                        'pending'  => ['label' => 'Ditunda', 'class' => 'label-info'],
                        'revisi'   => ['label' => 'Revisi',  'class' => 'label-warning'],
                        'selesai'  => ['label' => 'Selesai', 'class' => 'label-success'],
                    ];
                    if (!$status) {
                        return '<span class="label label-default">Belum Mulai</span>';
                    }
                    $s = $labels[$status] ?? ['label' => $status, 'class' => 'label-default'];
                    return '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                })
                ->addColumn('action', function ($pi) {
                    $fillingId = $pi->filling_id;
                    $fillingStatus = $pi->filling_status;

                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    if (!$fillingStatus || $fillingStatus === 'draft') {
                        $btn .= '<li>';
                        $btn .= '<a href="' . route('ppic.filling.process', $pi->id) . '">';
                        $btn .= '<i class="fa fa-play"></i> Mulai Filling';
                        $btn .= '</a>';
                        $btn .= '</li>';
                        $btn .= '<li class="divider"></li>';
                    } elseif ($fillingStatus === 'proses') {
                        $btn .= '<li>';
                        $btn .= '<a href="' . route('ppic.filling.process', $pi->id) . '">';
                        $btn .= '<i class="fa fa-play"></i> Lanjut Filling';
                        $btn .= '</a>';
                        $btn .= '</li>';
                        $btn .= '<li class="divider"></li>';
                    } elseif ($fillingStatus === 'pending') {
                        $btn .= '<li>';
                        $btn .= '<form method="POST" action="' . route('ppic.filling.lanjut-proses', $pi->id) . '" style="margin:0;">' . csrf_field();
                        $btn .= '<button type="submit" style="display:block;width:100%;text-align:left;padding:3px 20px;border:none;background:none;white-space:nowrap;color:#333;">';
                        $btn .= '<i class="fa fa-play"></i> Lanjut Filling';
                        $btn .= '</button>';
                        $btn .= '</form>';
                        $btn .= '</li>';
                        $btn .= '<li class="divider"></li>';
                    } elseif (in_array($fillingStatus, ['selesai', 'revisi'])) {
                        $btn .= '<li>';
                        $btn .= '<a href="' . route('ppic.filling.edit', $pi->id) . '">';
                        $btn .= '<i class="fa fa-pencil"></i> Edit';
                        $btn .= '</a>';
                        $btn .= '</li>';
                        $btn .= '<li class="divider"></li>';
                    }
                    $btn .= '<li>';
                    $btn .= '<a href="' . route('ppic.filling.detail', $pi->id) . '">';
                    $btn .= '<i class="fa fa-eye"></i> Detail';
                    $btn .= '</a>';
                    $btn .= '</li>';
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['no_batch', 'produk', 'total_filling', 'qc_status', 'status_filling', 'action'])
                ->make(true);
        }

        $allQuery = ProductionItem::whereHas('mixing', fn($q) => $q->where('status', 'diterima'))
            ->whereHas('mixing.qc', fn($q) => $q->where('status', 'diterima'));

        $statusCounts = [
            'semua'   => (clone $allQuery)->count(),
            'draft'   => (clone $allQuery)->where(function ($q) {
                $q->whereDoesntHave('filling')
                  ->orWhereHas('filling', fn($sq) => $sq->where('status', 'draft'));
            })->count(),
            'proses'  => (clone $allQuery)->whereHas('filling', fn($q) => $q->where('status', 'proses'))->count(),
            'pending' => (clone $allQuery)->whereHas('filling', fn($q) => $q->where('status', 'pending'))->count(),
            'selesai' => (clone $allQuery)->whereHas('filling', fn($q) => $q->where('status', 'selesai'))->count(),
        ];

        $pageTitle = 'Filling';
        $page = 'PPIC - Filling';
        return view('pages.admin.ppic.filling.index', compact('pageTitle', 'page', 'statusCounts', 'statusFilter'));
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'mixing.operator',
            'mixing.qc.checker',
            'mixing.qc.items',
            'filling.rejects',
            'filling.qc.checker',
            'filling.samples',
            'filling.activities',
            'filling.handovers',
            'filling.kemasanItems.stock.packagingType',
        ])->findOrFail($id);

        if (!$item->mixing || $item->mixing->status !== 'diterima') {
            abort(404, 'Data tidak ditemukan');
        }

        $filling = $item->filling;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $avgFill = $filling && $filling->samples->count() ? $filling->samples->avg('netto_aktual') : null;
        $minFill = $filling && $filling->samples->count() ? $filling->samples->min('netto_aktual') : null;
        $maxFill = $filling && $filling->samples->count() ? $filling->samples->max('netto_aktual') : null;

        $pendingCount = 0;
        $effectiveSeconds = 0;
        if ($filling && $filling->activities->count()) {
            $startTime = null;
            $totalPendingSecs = 0;
            $pendingAt = null;
            $finishTime = null;
            foreach ($filling->activities->sortBy('started_at') as $act) {
                if ($act->activity === 'START') {
                    $startTime = $act->started_at;
                } elseif ($act->activity === 'PENDING') {
                    $pendingAt = $act->started_at;
                    $pendingCount++;
                } elseif ($act->activity === 'RESUME' && $pendingAt) {
                    $totalPendingSecs += $act->started_at->diffInSeconds($pendingAt, true);
                    $pendingAt = null;
                } elseif ($act->activity === 'FINISH') {
                    $finishTime = $act->started_at;
                }
            }
            if ($startTime) {
                $finish = $finishTime ?? now();
                $totalSecs = $finish->diffInSeconds($startTime, true);
                $effectiveSeconds = max(0, $totalSecs - $totalPendingSecs);
            }
        }

        $pageTitle = 'Proses Filling - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Filling';

        return view('pages.admin.ppic.filling.detail_readonly', compact(
            'pageTitle', 'page', 'item', 'filling', 'fmt',
            'avgFill', 'minFill', 'maxFill',
            'pendingCount', 'effectiveSeconds'
        ));
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'mixing.operator',
            'mixing.qc.checker',
            'mixing.qc.items',
            'filling.rejects',
            'filling.qc.checker',
            'filling.samples',
            'filling.activities',
            'filling.handovers',
            'filling.kemasanItems.stock.packagingType',
        ])->findOrFail($id);

        if (!$item->mixing || $item->mixing->status !== 'diterima') {
            abort(404, 'Data tidak ditemukan');
        }

        $filling = $item->filling;

        if (!$filling) {
            $filling = Filling::create([
                'production_item_id' => $item->id,
                'status' => 'draft',
                'step' => 1,
                'created_by' => Auth::id(),
            ]);
            $item->load('filling.rejects', 'filling.qc.checker', 'filling.samples', 'filling.activities', 'filling.handovers', 'filling.kemasanItems.stock.packagingType');
            $filling = $item->filling;
        }

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $mixingQcStatus = null;
        if ($filling->batch_ruahan) {
            $batchItem = ProductionItem::where('batch_no', $filling->batch_ruahan)
                ->whereHas('mixing.qc')
                ->with('mixing.qc')
                ->first();
            if ($batchItem && $batchItem->mixing && $batchItem->mixing->qc) {
                $mixingQcStatus = $batchItem->mixing->qc->status;
            }
        }

        $totalPendingTime = 0;
        $pendingCount = 0;
        $elapsedSeconds = 0;
        $activeActivity = null;

        if ($filling->activities->count()) {
            $activities = $filling->activities->sortBy('started_at');
            $lastStart = null;
            foreach ($activities as $act) {
                if ($act->activity === 'START') {
                    $lastStart = $act->started_at;
                } elseif ($act->activity === 'PENDING' && $lastStart) {
                    $totalPendingTime += $act->started_at->diffInSeconds($lastStart, true);
                    $lastStart = null;
                    $pendingCount++;
                } elseif ($act->activity === 'RESUME') {
                    $lastStart = $act->started_at;
                } elseif ($act->activity === 'FINISH' && $lastStart) {
                    $totalPendingTime += $act->started_at->diffInSeconds($lastStart, true);
                    $lastStart = null;
                }
            }
            if ($lastStart && in_array($filling->status, ['proses', 'draft'])) {
                $elapsedSeconds = (int) now()->diffInSeconds($lastStart, true);
            }
            $activeActivity = $activities->last();
        }

        $pageTitle = 'Edit Filling - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Filling';

        $batchRuahanLabel = null;
        if ($filling->batch_ruahan) {
            $batchStock = Stock::where('batch_number', $filling->batch_ruahan)
                ->where('warehouses_category', 'Gudang Ruahan')
                ->first();
            $batchRuahanLabel = $batchStock?->produk_label_no_netto;
        }

        return view('pages.admin.ppic.filling.edit', compact(
            'pageTitle', 'page', 'item', 'filling', 'fmt',
            'totalPendingTime', 'pendingCount', 'elapsedSeconds', 'activeActivity',
            'mixingQcStatus', 'batchRuahanLabel'
        ));
    }

    public function setupStore(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->step !== 1, 404);

        $beratRuahan = $this->parseIndonesianNumber($request->berat_ruahan);
        $nettoTarget = $this->parseIndonesianNumber($request->netto_target);
        $toleransi = $this->parseIndonesianNumber($request->toleransi);

        $request->merge([
            'berat_ruahan' => $beratRuahan,
            'netto_target' => $nettoTarget,
            'toleransi' => $toleransi,
        ]);

        $request->validate([
            'mesin_filling' => 'required|string|max:255',
            'metode_transfer' => 'required|in:box,conveyor',
            'batch_ruahan' => 'nullable|string|max:255',
            'berat_ruahan' => 'nullable|numeric|min:0',
            'tanggal_terima' => 'nullable|date',
            'netto_target' => 'nullable|numeric|min:0',
            'toleransi' => 'nullable|numeric|min:0',
            'metode_ukur' => 'nullable|in:ml,gr',
            'operators_text' => 'nullable|string|max:500',
            'kemasan_items' => 'nullable|array',
            'kemasan_items.*.stock_id' => 'nullable|integer|exists:t_stock,id',
            'kemasan_items.*.kemasan_name' => 'nullable|string|max:255',
            'kemasan_items.*.qty' => 'nullable|integer|min:1',
        ]);

        $filling->update([
            'mesin_filling' => $request->mesin_filling,
            'metode_transfer' => $request->metode_transfer,
            'batch_ruahan' => $request->batch_ruahan,
            'berat_ruahan' => $request->berat_ruahan,
            'tanggal_terima' => $request->tanggal_terima ?: now(),
            'netto_label' => $item->production?->netto,
            'netto_target' => $request->netto_target,
            'toleransi' => $request->toleransi,
            'metode_ukur' => $request->metode_ukur,
            'operators_text' => $request->operators_text,
            'updated_by' => Auth::id(),
        ]);

        if ($request->kemasan_items) {
            $filling->kemasanItems()->delete();
            foreach ($request->kemasan_items as $itemKemasan) {
                if (!empty($itemKemasan['qty'])) {
                    $filling->kemasanItems()->create([
                        'stock_id' => $itemKemasan['stock_id'] ?? null,
                        'kemasan_name' => $itemKemasan['kemasan_name'] ?? '',
                        'batch_no' => $itemKemasan['batch_no'] ?? '',
                        'tanggal_terima' => $itemKemasan['tanggal_terima'] ?? now()->format('Y-m-d'),
                        'qty' => $itemKemasan['qty'],
                    ]);
                }
            }
        }

        $totalKemasanMasuk = $filling->kemasanItems()->sum('qty');
        $filling->update(['kemasan_masuk' => $totalKemasanMasuk]);

        return redirect()->route('ppic.filling.process', $item->id)
            ->with('success', 'Data setup produksi filling berhasil disimpan.');
    }

    public function mulaiFilling($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->step !== 1 || $filling->status !== 'draft', 404);

        if (!$filling->mesin_filling || !$filling->metode_transfer) {
            return redirect()->route('ppic.filling.show', $item->id)
                ->with('info', 'Lengkapi setup produksi filling terlebih dahulu.');
        }

        $now = now();
        $filling->update([
            'step' => 2,
            'status' => 'proses',
            'started_at' => $now,
            'updated_by' => Auth::id(),
        ]);

        OperationActivity::create([
            'context_type' => Filling::class,
            'context_id' => $filling->id,
            'activity' => 'START',
            'note' => 'Mulai Proses',
            'created_by' => Auth::id(),
            'started_at' => $now,
        ]);

        if (request()->ajax()) {
            return response()->json(['message' => 'Proses filling dimulai.']);
        }

        return redirect()->route('ppic.filling.show', $item->id)
            ->with('success', 'Proses filling dimulai.');
    }

    public function pending($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || !in_array($filling->status, ['proses']), 404);

        $request = request();
        $request->validate(['note' => 'nullable|string|max:500']);

        $now = now();
        $filling->update([
            'status' => 'pending',
            'updated_by' => Auth::id(),
        ]);

        OperationActivity::create([
            'context_type' => Filling::class,
            'context_id' => $filling->id,
            'activity' => 'PENDING',
            'note' => $request->note ?? 'Ditunda',
            'created_by' => Auth::id(),
            'started_at' => $now,
        ]);

        return redirect()->route('ppic.filling.index')
            ->with('success', 'Proses filling di-pending.');
    }

    public function lanjutProses($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->status !== 'pending', 404);

        $now = now();
        $filling->update([
            'status' => 'proses',
            'updated_by' => Auth::id(),
        ]);

        OperationActivity::create([
            'context_type' => Filling::class,
            'context_id' => $filling->id,
            'activity' => 'RESUME',
            'note' => 'Lanjutkan Proses',
            'created_by' => Auth::id(),
            'started_at' => $now,
        ]);

        return redirect()->route('ppic.filling.process', $item->id)
            ->with('success', 'Proses filling dilanjutkan.');
    }

    public function handoverStore(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->status !== 'proses' || $filling->step !== 2, 404);

        $rules = [
            'qty' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:500',
        ];

        if ($filling->metode_transfer === 'box') {
            $rules['box_no'] = 'required|string|max:100';
        } else {
            $rules['jam_kirim'] = 'required|date_format:H:i';
        }

        $request->validate($rules);

        $handover = $filling->handovers()->create([
            'box_no' => $filling->metode_transfer === 'box' ? $request->box_no : null,
            'jam_kirim' => $filling->metode_transfer === 'conveyor' ? $request->jam_kirim : null,
            'qty' => $request->qty,
            'status' => 'menunggu_sekunder',
            'catatan' => $request->catatan,
            'created_by' => Auth::id(),
        ]);

        if ($request->ajax()) {
            return response()->json(['message' => 'Penyerahan ke sekunder berhasil dicatat.']);
        }

        return redirect()->route('ppic.filling.show', $item->id)
            ->with('success', 'Penyerahan ke sekunder berhasil dicatat.');
    }

    public function handoverUpdate(Request $request, $id, $handoverId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling, 404);

        $handover = FillingHandover::where('filling_id', $filling->id)
            ->where('id', $handoverId)
            ->firstOrFail();

        $status = $request->input('status');
        if (!in_array($status, ['diterima', 'menunggu_sekunder'])) {
            $status = $handover->status === 'menunggu_sekunder' ? 'diterima' : 'menunggu_sekunder';
        }

        $handover->update([
            'status' => $status,
            'updated_by' => Auth::id(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status penyerahan diubah.',
                'handover_id' => $handover->id,
                'status' => $status,
            ]);
        }

        return redirect()->back()
            ->with('success', 'Status penyerahan diubah.');
    }

    public function handoverDestroy($id, $handoverId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->step !== 2, 404);

        $handover = FillingHandover::where('filling_id', $filling->id)
            ->where('id', $handoverId)
            ->firstOrFail();

        abort_if($handover->status === 'diterima', 403, 'Box yang sudah diterima sekunder tidak dapat dihapus.');

        $handover->delete();

        return redirect()->route('ppic.filling.show', $item->id)
            ->with('success', 'Data penyerahan berhasil dihapus.');
    }

    public function handoverEdit(Request $request, $id, $handoverId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->status !== 'proses' || $filling->step !== 2, 404);

        $handover = FillingHandover::where('filling_id', $filling->id)
            ->where('id', $handoverId)
            ->where('status', 'menunggu_sekunder')
            ->firstOrFail();

        $rules = [
            'qty' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:500',
        ];

        if ($filling->metode_transfer === 'box') {
            $rules['box_no'] = 'required|string|max:100';
        } else {
            $rules['jam_kirim'] = 'required|date_format:H:i';
        }

        $request->validate($rules);

        $handover->update([
            'box_no' => $filling->metode_transfer === 'box' ? $request->box_no : null,
            'jam_kirim' => $filling->metode_transfer === 'conveyor' ? $request->jam_kirim : null,
            'qty' => $request->qty,
            'catatan' => $request->catatan,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('ppic.filling.show', $item->id)
            ->with('success', 'Data penyerahan berhasil diupdate.');
    }

    public function advanceStep(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || !in_array($filling->status, ['proses', 'pending', 'revisi']), 404);

        $request->validate(['step' => 'required|integer|in:1,2,3']);

        $filling->update([
            'step' => (int) $request->step,
            'updated_by' => Auth::id(),
        ]);

        if ((int) $request->step === 3) {
            return redirect()->route('ppic.filling.index')
                ->with('success', 'Proses filling selesai.');
        }

        return redirect()->route('ppic.filling.show', $item->id)
            ->with('success', 'Berpindah ke step ' . $request->step . '.');
    }

    public function step3Store(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->step !== 3, 404);

        $request->merge([
            'sisa_ruahan' => $this->parseIndonesianNumber($request->sisa_ruahan),
            'reject_ruahan' => $this->parseIndonesianNumber($request->reject_ruahan),
            'filling_output_qty' => $this->parseIndonesianNumber($request->filling_output_qty),
        ]);

        $request->validate([
            'sisa_ruahan' => 'nullable|numeric|min:0',
            'reject_ruahan' => 'nullable|numeric|min:0',
            'filling_output_qty' => 'nullable|numeric|min:0',
            'keterangan_ruahan' => 'nullable|string|max:500',
            'operators_text' => 'nullable|string|max:500',
            'catatan' => 'nullable|string',
            'packaging_sisa' => 'nullable|array',
            'packaging_sisa.*' => 'nullable|integer|min:0',
            'packaging_reject' => 'nullable|array',
            'packaging_reject.*' => 'nullable|integer|min:0',
            'packaging_keterangan' => 'nullable|array',
            'packaging_keterangan.*' => 'nullable|string|max:500',
        ]);

        $beratRuahan = (float) ($filling->berat_ruahan ?? 0);
        $nettoPengisian = (float) ($filling->netto_target ?? 0);
        $fillingOutputQty = (float) ($request->filling_output_qty ?? 0);
        $digunakanRuahan = $nettoPengisian * $fillingOutputQty;
        $sisaRuahan = (float) ($request->sisa_ruahan ?? 0);
        $rejectRuahan = (float) ($request->reject_ruahan ?? 0);
        $losses = max(0, $beratRuahan - $digunakanRuahan - $sisaRuahan - $rejectRuahan);

        // Save per-packaging sisa, reject & keterangan
        $totalSisaKemasan = 0;
        $totalFillingQty = 0;
        $filling->rejects()->delete();
        if ($request->packaging_sisa) {
            $totalDiserahkanKemasan = (int) $filling->handovers->sum('qty');
            foreach ($request->packaging_sisa as $kmId => $sisa) {
                $km = $filling->kemasanItems()->find($kmId);
                if (!$km) continue;
                $rejectQty = (int) ($request->packaging_reject[$kmId] ?? 0);
                $keterangan = $request->packaging_keterangan[$kmId] ?? null;
                $sisaVal = (int) ($sisa ?: 0);
                $maxRemain = max(0, (int) $km->qty - $totalDiserahkanKemasan);
                if ($sisaVal + $rejectQty > $maxRemain) {
                    return back()
                        ->withInput()
                        ->withErrors(['packaging_sisa' => 'Sisa/Reject kemasan ' . ($km->batch_no ?? $km->kemasan_name) . ' melebihi data. Maksimal sisa + reject: ' . $maxRemain . ' pcs.']);
                }
                $km->update([
                    'sisa_qty' => $sisaVal,
                    'reject_qty' => $rejectQty,
                    'keterangan' => $keterangan,
                ]);
                $totalSisaKemasan += $sisaVal;
                $totalFillingQty += (int) ($km->qty ?? 0) - $sisaVal;

                if ($rejectQty > 0) {
                    $filling->rejects()->create([
                        'kemasan_name' => $km->kemasan_name,
                        'qty' => $rejectQty,
                        'notes' => $keterangan ?: 'Reject ' . $km->batch_no,
                    ]);
                }
            }
        }

        $filling->update([
            'filling_output_qty' => $request->filling_output_qty !== null ? (float) $request->filling_output_qty : $filling->handovers->sum('qty'),
            'sisa_ruahan' => (float) ($request->sisa_ruahan ?? 0),
            'reject_ruahan' => (float) ($request->reject_ruahan ?? 0),
            'keterangan_ruahan' => $request->keterangan_ruahan,
            'sisa_kemasan' => $totalSisaKemasan,
            'losses' => $losses,
            'catatan' => $request->catatan,
            'updated_by' => Auth::id(),
        ]);

        if ($request->_selesai_filling === '1') {
            $now = now();

            $activities = $filling->activities()->orderBy('started_at')->get();
            $durasiMenit = $this->hitungDurasiFilling($activities);
            $startActivity = $activities->where('activity', 'START')->first();

            $filling->update([
                'status' => 'selesai',
                'completed_at' => $now,
                'durasi_menit' => $durasiMenit,
                'updated_by' => Auth::id(),
            ]);

            OperationActivity::create([
                'context_type' => Filling::class,
                'context_id' => $filling->id,
                'activity' => 'FINISH',
                'note' => 'Selesaikan Proses',
                'created_by' => Auth::id(),
                'started_at' => $startActivity?->started_at ?? $filling->started_at ?? $now,
                'ended_at' => $now,
            ]);

            $this->prosesStockOutFilling($filling, $item);

            return redirect()->route('ppic.filling.index')
                ->with('success', 'Data laporan disimpan dan proses filling diselesaikan.');
        }

        return redirect()->route('ppic.filling.show', $item->id)
            ->with('success', 'Data laporan produksi filling berhasil disimpan.');
    }

    public function selesai($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || !in_array($filling->status, ['proses', 'revisi']) || $filling->step < 3, 404);

        $now = now();

        $activities = $filling->activities()->orderBy('started_at')->get();
        $durasiMenit = $this->hitungDurasiFilling($activities);

        $filling->update([
            'status' => 'selesai',
            'completed_at' => $now,
            'durasi_menit' => $durasiMenit,
            'updated_by' => Auth::id(),
        ]);

        $startActivity = $activities->where('activity', 'START')->first();

        OperationActivity::create([
            'context_type' => Filling::class,
            'context_id' => $filling->id,
            'activity' => 'FINISH',
            'note' => 'Selesaikan Proses',
            'created_by' => Auth::id(),
            'started_at' => $startActivity?->started_at ?? $filling->started_at ?? $now,
            'ended_at' => $now,
        ]);

        $this->prosesStockOutFilling($filling, $item);

        return redirect()->route('ppic.filling.detail', $item->id)
            ->with('success', 'Proses filling selesai.');
    }

    private function prosesStockOutFilling(Filling $filling, ProductionItem $item): void
    {
        // Cegah double process
        $ref = 'FILLING-' . $item->id;
        $sudahDiproses = \App\Models\StockMovement::where('reference_no', $ref)
            ->where('movement_type', 'Keluar')->exists();
        if ($sudahDiproses) return;

        DB::transaction(function () use ($filling, $item, $ref) {
            $nettoTarget = (float) ($filling->netto_target ?? 0);
            $fillingOutputQty = (float) ($filling->filling_output_qty ?? 0);
            $digunakanRuahan = $fillingOutputQty * $nettoTarget;

            // 1. Ruahan stock out: qty keluar = Digunakan + Reject + Losses = Diterima - Sisa
            if ($filling->batch_ruahan) {
                $stockRuahan = Stock::where('batch_number', $filling->batch_ruahan)
                    ->where('warehouses_category', 'Gudang Ruahan')
                    ->first();
                if ($stockRuahan) {
                    $diterima = (float) ($filling->berat_ruahan ?? 0);
                    $sisa = (float) ($filling->sisa_ruahan ?? 0);
                    $reject = (float) ($filling->reject_ruahan ?? 0);
                    $losses = max(0, $diterima - $digunakanRuahan - $sisa - $reject);
                    $qtyKeluar = $diterima - $sisa; // Digunakan + Reject + Losses
                    $qtyKeluar = max(0, $qtyKeluar);
                    if ($qtyKeluar > 0) {
                        try {
                            $this->stockService->directRelease(
                                $stockRuahan,
                                $qtyKeluar,
                                $ref,
                                Auth::id(),
                                'Pemakaian ruahan filling batch ' . $item->batch_no
                            );
                        } catch (\Exception $e) {
                            \Log::warning('Gagal stock out ruahan filling: ' . $e->getMessage());
                        }
                    }
                }
            }

            // 2. Kemasan stock out per batch: qty keluar = Digunakan + Reject = Diterima - Sisa
            foreach ($filling->kemasanItems as $km) {
                if (!$km->stock_id || !$km->qty) continue;
                $diterima = (int) $km->qty;
                $sisa = (int) ($km->sisa_qty ?? 0);
                $qtyKeluar = $diterima - $sisa; // Digunakan + Reject
                if ($qtyKeluar <= 0) continue;
                $stockKemasan = Stock::find($km->stock_id);
                if (!$stockKemasan) continue;
                try {
                    $this->stockService->directRelease(
                        $stockKemasan,
                        $qtyKeluar,
                        $ref,
                        Auth::id(),
                        'Pemakaian kemasan filling ' . ($km->kemasan_name ?? '') . ' batch ' . ($km->batch_no ?? '')
                    );
                } catch (\Exception $e) {
                    \Log::warning('Gagal stock out kemasan filling: ' . $e->getMessage());
                }
            }
        });
    }

    private function hitungDurasiFilling($activities)
    {
        $start = null;
        $totalPendingSeconds = 0;
        $pendingTime = null;

        foreach ($activities as $act) {
            if ($act->activity === 'START') {
                $start = $act->started_at;
            } elseif ($act->activity === 'PENDING') {
                $pendingTime = $act->started_at;
            } elseif ($act->activity === 'RESUME' && $pendingTime) {
                $totalPendingSeconds += $act->started_at->diffInSeconds($pendingTime, true);
                $pendingTime = null;
            } elseif ($act->activity === 'FINISH') {
                $finish = $act->started_at;
            }
        }

        if (!$start) return 0;

        $finish = $activities->where('activity', 'FINISH')->first()?->started_at ?? now();
        $totalSeconds = $finish->diffInSeconds($start, true) - $totalPendingSeconds;

        return max(0, (int) round($totalSeconds / 60));
    }

    public static function formatDurasi($totalMenit)
    {
        $totalMenit = (int) $totalMenit;
        if ($totalMenit <= 0) return '-';

        $hari = intdiv($totalMenit, 1440);
        $sisaMenit = $totalMenit % 1440;
        $jam = intdiv($sisaMenit, 60);
        $menit = $sisaMenit % 60;

        $parts = [];
        if ($hari > 0) $parts[] = "{$hari} hari";
        $parts[] = "{$jam} jam";
        $parts[] = "{$menit} menit";

        return implode(' ', $parts);
    }

    public function qcShow($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'mixing.operator',
            'filling.rejects',
            'filling.qc.checker',
            'filling.samples',
            'filling.kemasanItems.stock.packagingType',
        ])->findOrFail($id);

        $filling = $item->filling;
        abort_if(!$filling || $filling->status !== 'selesai', 404);

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $avgFill = $filling->samples->avg('netto_aktual');
        $minFill = $filling->samples->min('netto_aktual');
        $maxFill = $filling->samples->max('netto_aktual');

        $pageTitle = 'QC Filling - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Filling';

        return view('pages.admin.ppic.filling.qc_show', compact(
            'pageTitle', 'page', 'item', 'filling', 'fmt',
            'avgFill', 'minFill', 'maxFill'
        ));
    }

    public function qcStore(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling || $filling->status !== 'selesai', 404);

        $request->validate([
            'status' => 'required|in:sesuai,tidak_sesuai',
            'catatan' => 'nullable|string',
        ]);

        $qc = $filling->qc ?: new FillingQc(['filling_id' => $filling->id]);
        $qc->status = $request->status;
        $qc->catatan = $request->catatan;
        $qc->checked_by = Auth::id();
        $qc->checked_at = now();
        $qc->save();

        if ($request->status === 'sesuai') {
            $filling->update(['status' => 'selesai']);
            return redirect()->route('ppic.filling.detail', $item->id)
                ->with('success', 'QC Filling: Hasil sesuai. Proses filling selesai.');
        } else {
            $filling->update(['status' => 'revisi']);
            return redirect()->route('ppic.filling.show', $item->id)
                ->with('info', 'QC Filling: Hasil tidak sesuai. Silakan lakukan revisi.');
        }
    }

    public function apiBatchRuahan(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $query = Stock::with('item.production.product.brand')
            ->where('warehouses_category', 'Gudang Ruahan')
            ->whereNotNull('batch_number')
            ->orderBy('batch_number');

        if ($search = $request->q) {
            $query->where('batch_number', 'like', '%' . $search . '%');
        }

        $batches = $query->limit(50)
            ->get()
            ->map(function ($stock) {
                return [
                    'id' => $stock->id,
                    'batch_no' => $stock->batch_number,
                    'qty_available' => (float) $stock->qty_available,
                    'product_name' => $stock->produk_label_no_netto,
                ];
            });

        return response()->json($batches);
    }

    public function apiKemasanStock(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $query = Stock::where('item_type', 'PackagingType')
            ->where('warehouses_category', 'Gudang Bahan Pengemas')
            ->where('status_qc', 'Release')
            ->where('qty_available', '>', 0)
            ->with('packagingType.product.brand', 'packagingType.uom');

        if ($search = $request->q) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', '%' . $search . '%')
                  ->orWhereHas('packagingType', function ($pq) use ($search) {
                      $pq->where('package_name', 'like', '%' . $search . '%');
                  });
            });
        }

        $stocks = $query->orderBy('batch_number')
            ->limit(50)
            ->get()
            ->map(function ($s) {
                $pt = $s->packagingType;
                $labelParts = [];
                if ($pt) {
                    $labelParts[] = ucwords(mb_strtolower($pt->package_name));
                    if ($pt->item) $labelParts[] = ucwords(mb_strtolower($pt->item));
                    if ($pt->product && $pt->product->brand)
                        $labelParts[] = ucwords(mb_strtolower($pt->product->brand->brand_name));
                    if ($pt->product)
                        $labelParts[] = ucwords(mb_strtolower($pt->product->name));
                    if ($pt->netto && $pt->uom) {
                        $netto = $pt->netto;
                        if (floor($netto) == $netto) $netto = (int)$netto;
                        $labelParts[] = $netto . ' ' . $pt->uom->symbol;
                    }
                }
                return [
                    'id' => $s->id,
                    'batch_no' => $s->batch_number,
                    'kemasan_name' => $pt?->package_name ?? 'Unknown',
                    'kemasan_label' => implode(' ', $labelParts),
                    'qty_available' => (int) $s->qty_available,
                ];
            });

        return response()->json($stocks);
    }

    public function apiChecklistToggle(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling, 404);

        $request->validate([
            'key' => 'required|string|in:line_clearance,cek_bahan_pengemas,cek_peralatan_kemas,cek_produk_ruahan,isi_dan_timbang,tutup_kemasan,hitung_jumlah_produk,hitung_bahan_pengemas_pakai,hitung_bahan_pengemas_rusak,berat_rata_rata,hitung_produk_ruahan_sisa,kembalikan_sisa_bahan_pengemas',
            'checked' => 'required|boolean',
        ]);

        $col = 'cl_' . $request->key;

        $filling->update([
            $col => $request->checked ? 'sudah_cek' : 'belum_cek',
            'cl_checked_at' => now(),
            'cl_checked_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'checked' => $request->checked]);
    }

    private function parseIndonesianNumber($value)
    {
        if (is_null($value) || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return $value;
        }
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
        return $value;
    }

    public function detail($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'mixing.operator',
            'mixing.qc.checker',
            'mixing.qc.items',
            'filling.rejects',
            'filling.qc.checker',
            'filling.samples',
            'filling.activities',
            'filling.handovers',
        ])->findOrFail($id);

        if (!$item->mixing || $item->mixing->status !== 'diterima') {
            abort(404, 'Data tidak ditemukan');
        }

        $filling = $item->filling;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $avgFill = $filling && $filling->samples->count() ? $filling->samples->avg('netto_aktual') : null;
        $minFill = $filling && $filling->samples->count() ? $filling->samples->min('netto_aktual') : null;
        $maxFill = $filling && $filling->samples->count() ? $filling->samples->max('netto_aktual') : null;

        $pendingCount = 0;
        $effectiveSeconds = 0;
        if ($filling && $filling->activities->count()) {
            $startTime = null;
            $totalPendingSecs = 0;
            $pendingAt = null;
            $finishTime = null;
            foreach ($filling->activities->sortBy('started_at') as $act) {
                if ($act->activity === 'START') {
                    $startTime = $act->started_at;
                } elseif ($act->activity === 'PENDING') {
                    $pendingAt = $act->started_at;
                    $pendingCount++;
                } elseif ($act->activity === 'RESUME' && $pendingAt) {
                    $totalPendingSecs += $act->started_at->diffInSeconds($pendingAt, true);
                    $pendingAt = null;
                } elseif ($act->activity === 'FINISH') {
                    $finishTime = $act->started_at;
                }
            }
            if ($startTime) {
                $finish = $finishTime ?? now();
                $totalSecs = $finish->diffInSeconds($startTime, true);
                $effectiveSeconds = max(0, $totalSecs - $totalPendingSecs);
            }
        }

        $pageTitle = 'Detail Filling - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Filling';

        return view('pages.admin.ppic.filling.detail_readonly', compact(
            'pageTitle', 'page', 'item', 'filling', 'fmt',
            'avgFill', 'minFill', 'maxFill',
            'pendingCount', 'effectiveSeconds'
        ));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($id);
        $filling = $item->filling;
        abort_if(!$filling, 404);

        $request->validate([
            'operators_text' => 'nullable|string|max:500',
            'batch_ruahan' => 'nullable|string|max:100',
            'berat_ruahan' => 'nullable|string',
            'tanggal_terima' => 'nullable|date',
            'metode_transfer' => 'nullable|string|in:box,conveyor',
            'mesin_filling' => 'nullable|string|max:200',
            'netto_target' => 'nullable|string',
            'toleransi' => 'nullable|string',
            'metode_ukur' => 'nullable|string|max:50',
            'catatan' => 'nullable|string|max:500',
            'kemasan_items' => 'nullable|array',
            'kemasan_items.*.stock_id' => 'nullable|integer|exists:t_stock,id',
            'kemasan_items.*.kemasan_name' => 'nullable|string|max:255',
            'kemasan_items.*.qty' => 'nullable|integer|min:1',
        ]);

        $data = [];
        foreach (['operators_text', 'batch_ruahan', 'metode_transfer', 'mesin_filling', 'catatan'] as $field) {
            if ($request->has($field)) {
                $data[$field] = $request->input($field);
            }
        }

        $data['toleransi'] = null;
        $data['metode_ukur'] = null;

        foreach (['berat_ruahan', 'netto_target'] as $field) {
            if ($request->has($field) && $request->input($field) !== '') {
                $data[$field] = (float) str_replace(['.', ','], ['', '.'], $request->input($field));
            }
        }

        if ($request->has('tanggal_terima') && $request->input('tanggal_terima')) {
            $data['tanggal_terima'] = $request->input('tanggal_terima');
        }

        $checklistKeys = ['line_clearance', 'cek_bahan_pengemas', 'cek_peralatan_kemas', 'cek_produk_ruahan', 'isi_dan_timbang'];
        foreach ($checklistKeys as $key) {
            if ($request->has('cl_' . $key)) {
                $data['cl_' . $key] = $request->input('cl_' . $key);
            }
        }

        $filling->update($data);

        if ($request->kemasan_items) {
            $filling->kemasanItems()->delete();
            foreach ($request->kemasan_items as $itemKemasan) {
                if (!empty($itemKemasan['qty'])) {
                    $filling->kemasanItems()->create([
                        'stock_id' => $itemKemasan['stock_id'] ?? null,
                        'kemasan_name' => $itemKemasan['kemasan_name'] ?? '',
                        'batch_no' => $itemKemasan['batch_no'] ?? '',
                        'tanggal_terima' => $itemKemasan['tanggal_terima'] ?? now()->format('Y-m-d'),
                        'qty' => $itemKemasan['qty'],
                    ]);
                }
            }
        }

        $totalKemasanMasuk = $filling->kemasanItems()->sum('qty');
        $filling->update(['kemasan_masuk' => $totalKemasanMasuk]);

        return redirect()->route('ppic.filling.process', $item->id)
            ->with('success', 'Data filling berhasil diperbarui.');
    }
}
