<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\FillingHandover;
use App\Models\OperationActivity;
use App\Models\ProductionItem;
use App\Models\SekunderBox;
use App\Models\SekunderJob;
use App\Models\StockMovement;
use App\Models\Uom;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class SekunderController extends Controller
{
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
                    'p.product_id',
                    'p.uom_id as production_uom_id',
                    'prod.name as product_name',
                    'b.brand_name',
                    'u.symbol as uom_symbol',
                    'fl.id as filling_id',
                    'fl.status as filling_status',
                    'fl.filling_output_qty',
                    'fl.mesin_filling',
                    'fl.metode_transfer',
                    'fl.started_at as filling_started_at',
                    'fl.completed_at as filling_completed_at',
                    'sk.id as sekunder_id',
                    'sk.status as sekunder_status',
                    'sk.jenis_dus',
                    'sk.qty_per_dus',
                    'sk.qty_dikerjakan',
                    'sk.qty_produk_packing',
                    'sk.tanggal_mulai',
                    'sk.tanggal_selesai',
                    'sk.operator',
                    'sk.sample_pertinggal',
                    'sk.keterangan',
                    \DB::raw('(SELECT COALESCE(SUM(qty), 0) FROM t_filling_handovers WHERE filling_id = fl.id) as handover_total_qty'),
                    \DB::raw('(SELECT COALESCE(SUM(qty), 0) FROM t_filling_handovers WHERE filling_id = fl.id AND status = "diterima") as handover_diterima_qty'),
                    \DB::raw('(SELECT COUNT(*) FROM t_filling_handovers WHERE filling_id = fl.id AND status = "diterima") as handover_box_count'),
                    \DB::raw('(SELECT COALESCE(SUM(b.total_units), 0) FROM t_sekunder_boxes b WHERE b.production_item_id = pi.id AND b.warehouse_status IN ("dikirim", "diterima", "dikeluarkan")) as gudang_jadi_qty'),
                    \DB::raw('(SELECT GROUP_CONCAT(b.total_units ORDER BY b.box_number SEPARATOR \',\') FROM t_sekunder_boxes b WHERE b.secondary_job_id = sk.id) as box_qty_list'),
                ])
                ->from('t_production_items as pi')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->join('t_mixing as m', 'm.production_item_id', '=', 'pi.id')
                ->join('t_filling as fl', 'fl.production_item_id', '=', 'pi.id')
                ->leftJoin('t_sekunder as sk', 'sk.production_item_id', '=', 'pi.id')
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('m_uom as u', 'p.uom_id', '=', 'u.id')
                ->where('m.status', 'diterima')
                ->where('fl.status', '!=', 'draft')
                ->when($statusFilter === 'draft', fn($q) => $q->where(function ($qq) {
                    $qq->whereNull('sk.id')
                        ->orWhere('sk.status', 'draft');
                }))
                ->when($statusFilter === 'pending', fn($q) => $q->where('sk.status', 'pending'))
                ->when($statusFilter === 'proses', fn($q) => $q->where('sk.status', 'proses'))
                ->when($statusFilter === 'selesai', fn($q) => $q->where('sk.status', 'selesai'))
                ->orderByDesc('fl.started_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('informasi_produk', function ($row) {
                    $name = ($row->brand_name ? $row->brand_name . ' ' : '') . ($row->product_name ?? '-');
                    if ($row->production_netto) {
                        $fmt = function ($v) {
                            $v = (float) $v;
                            if ($v == (int) $v) return number_format($v, 0, ',', '.');
                            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
                        };
                        $name .= ' ' . $fmt($row->production_netto) . ($row->uom_symbol ?? '');
                    }
                    return '<div style="line-height:1.6"><strong>' . $name . '</strong><br>'
                        . '<strong>' . ($row->batch_no ?? '-') . '</strong></div>';
                })
                ->addColumn('informasi_sekunder', function ($row) {
                    $dus = $row->jenis_dus ?? '-';
                    $qty = $row->qty_per_dus ? number_format($row->qty_per_dus, 0, ',', '.') : '-';
                    $diterima = number_format((float)$row->handover_diterima_qty, 0, ',', '.');
                    $total = number_format((float)$row->handover_total_qty, 0, ',', '.');
                    $boxCount = (int) $row->handover_box_count;
                    $fillingInfo = $diterima . ' pcs / ' . $total . ' pcs';
                    if ($row->metode_transfer === 'box' && $boxCount > 0) {
                        $fillingInfo .= ' (' . $boxCount . ' Box)';
                    }
                    return '<div style="line-height:1.6">'
                        . '<strong>Jenis Dus:</strong> ' . $dus . '<br>'
                        . '<strong>Qty/Dus:</strong> ' . $qty . '<br>'
                        . '<strong>Diterima:</strong> ' . $fillingInfo . '</div>';
                })
                ->addColumn('proses_sekunder', function ($row) {
                    $dikerjakan = $row->qty_dikerjakan ? number_format($row->qty_dikerjakan, 0, ',', '.') . ' pcs' : '-';
                    $sample = $row->sample_pertinggal ?? '-';
                    $operator = $row->operator ?? '-';
                    $packing = '-';
                    if ($row->box_qty_list) {
                        $qtys = explode(',', $row->box_qty_list);
                        $grouped = [];
                        foreach ($qtys as $q) {
                            $q = (float) $q;
                            $key = (string) $q;
                            $grouped[$key] = ($grouped[$key] ?? 0) + 1;
                        }
                        $parts = [];
                        foreach ($grouped as $qty => $count) {
                            $fmt = rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
                            $parts[] = $count . ' Dus @' . $fmt;
                        }
                        $packing = implode(', ', $parts);
                    }
                    return '<div style="line-height:1.6">'
                        . '<strong>Dikerjakan:</strong> ' . $dikerjakan . ' / Pertinggal: ' . $sample . '<br>'
                        . '<strong>Produk Packing:</strong> ' . $packing . '<br>'
                        . '<strong>Operator:</strong> ' . $operator . '</div>';
                })
                ->addColumn('waktu_proses', function ($row) {
                    $mulai = $row->tanggal_mulai ? date('d/m/Y H:i', strtotime($row->tanggal_mulai)) : '-';
                    $selesai = $row->tanggal_selesai ? date('d/m/Y H:i', strtotime($row->tanggal_selesai)) : '-';
                    $durasi = '-';
                    if ($row->tanggal_mulai) {
                        $end = $row->tanggal_selesai ? strtotime($row->tanggal_selesai) : time();
                        $diff = $end - strtotime($row->tanggal_mulai);
                        $jam = intdiv($diff, 3600);
                        $menit = intdiv($diff % 3600, 60);
                        $durasi = ($jam > 0 ? $jam . ' jam ' : '') . $menit . ' menit';
                    }
                    return '<div style="line-height:1.6">'
                        . '<strong>Mulai:</strong> ' . $mulai . '<br>'
                        . '<strong>Selesai:</strong> ' . $selesai . '<br>'
                        . '<strong>Durasi:</strong> ' . $durasi . '</div>';
                })
                ->addColumn('status_label', function ($row) {
                    $html = '';
                    if ($row->sekunder_id) {
                        $labels = [
                            'draft'  => ['label' => 'Draft',   'class' => 'label-default'],
                            'pending'=> ['label' => 'Ditunda','class' => 'label-info'],
                            'proses' => ['label' => 'Diproses','class' => 'label-warning'],
                            'selesai'=> ['label' => 'Selesai', 'class' => 'label-success'],
                        ];
                        $s = $labels[$row->sekunder_status] ?? ['label' => 'Draft', 'class' => 'label-default'];
                        $html .= '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                    } else {
                        $html .= '<span class="label label-default">Draft</span>';
                    }
                    $qty = (float) $row->gudang_jadi_qty;
                    if ($qty > 0) {
                        $fmt = number_format($qty, 0, ',', '.');
                        $html .= ' <span class="label label-success" style="font-size:11px;"><i class="fa fa-check"></i> Dikirim ' . $fmt . ' pcs</span>';
                    }
                    return $html;
                })
                ->addColumn('action', function ($row) {
                    $isDraft = !$row->sekunder_id || $row->sekunder_status === 'draft';
                    $isPending = $row->sekunder_status === 'pending';
                    $isProses = $row->sekunder_status === 'proses';
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    if ($isDraft) {
                        $btn .= '<li>';
                        $btn .= '<form method="POST" action="' . route('ppic.sekunder.mulai', $row->id) . '" style="display:inline;">';
                        $btn .= csrf_field();
                        $btn .= '<button type="submit" class="btn btn-link" style="display:block;width:100%;text-align:left;padding:3px 20px;">';
                        $btn .= '<i class="fa fa-play"></i> Mulai Proses</button>';
                        $btn .= '</form>';
                        $btn .= '</li>';
                    } elseif ($isPending) {
                        $btn .= '<li>';
                        $btn .= '<a href="' . route('ppic.sekunder.show', $row->id) . '" style="display:block;padding:3px 20px;">';
                        $btn .= '<i class="fa fa-play-circle"></i> Lanjut Proses';
                        $btn .= '</a>';
                        $btn .= '</li>';
                    } elseif ($isProses) {
                        $btn .= '<li>';
                        $btn .= '<a href="' . route('ppic.sekunder.show', $row->id) . '" style="display:block;padding:3px 20px;">';
                        $btn .= '<i class="fa fa-play-circle"></i> Lanjut Sekunder';
                        $btn .= '</a>';
                        $btn .= '</li>';
                    }
                    if ($row->sekunder_status === 'selesai') {
                        $btn .= '<li>';
                        $btn .= '<a href="' . route('ppic.sekunder.edit', $row->id) . '" style="display:block;padding:3px 20px;">';
                        $btn .= '<i class="fa fa-edit"></i> Edit';
                        $btn .= '</a>';
                        $btn .= '</li>';
                    }
                    if (in_array($row->sekunder_status, ['pending', 'proses', 'selesai'], true)) {
                        $btn .= '<li>';
                        $btn .= '<a href="' . route('ppic.sekunder.box', $row->id) . '" style="display:block;padding:3px 20px;">';
                        $btn .= '<i class="fa fa-tag"></i> Tambah Label Dus';
                        $btn .= '</a>';
                        $btn .= '</li>';
                    }
                    $btn .= '<li>';
                    $btn .= '<a href="#" class="print-label-btn" data-item-id="' . $row->id . '" data-produk="' . e(($row->brand_name ? $row->brand_name . ' ' : '') . ($row->product_name ?? '-')) . '" data-batch="' . e($row->batch_no ?? '-') . '">';
                    $btn .= '<i class="fa fa-print"></i> Print Label';
                    $btn .= '</a>';
                    $btn .= '</li>';
                    $btn .= '<li>';
                    $btn .= '<a href="' . route('ppic.sekunder.detail', $row->id) . '">';
                    $btn .= '<i class="fa fa-eye"></i> Detail';
                    $btn .= '</a>';
                    $btn .= '</li>';
                    if ($row->qty_dikerjakan > 0) {
                        $sampleVal = (int) preg_replace('/[^0-9]/', '', $row->sample_pertinggal ?? '0');
                        $maxTotal = $row->qty_dikerjakan - $sampleVal;
                        $alreadySent = (float) $row->gudang_jadi_qty;
                        $remaining = max(0, $maxTotal - $alreadySent);
                        $produk = ($row->brand_name ? $row->brand_name . ' ' : '') . ($row->product_name ?? '-');
                        if ($row->production_netto) {
                            $_fmt = function ($v) {
                                $v = (float) $v;
                                if ($v == (int) $v) return number_format($v, 0, ',', '.');
                                return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
                            };
                            $produk .= ' ' . $_fmt($row->production_netto) . ($row->uom_symbol ?? '');
                        }
                        $btn .= '<li class="divider"></li>';
                        if ($remaining > 0) {
                            $btn .= '<li>';
                            $btn .= '<a href="#" class="kirim-gudang-btn" data-item-id="' . $row->id . '" data-batch="' . e($row->batch_no ?? '-') . '" data-produk="' . e($produk) . '" data-suggested="' . $remaining . '" data-max="' . $remaining . '">';
                            $btn .= '<i class="fa fa-archive"></i> Kirim ke Gudang';
                            $btn .= '</a>';
                            $btn .= '</li>';
                        } else {
                            $btn .= '<li class="disabled"><a href="#" style="cursor:not-allowed;color:#ccc;"><i class="fa fa-check"></i> Stok terkirim semua</a></li>';
                        }
                    }
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['informasi_produk', 'informasi_sekunder', 'proses_sekunder', 'waktu_proses', 'status_label', 'action'])
                ->make(true);
        }

        $baseQuery = ProductionItem::whereHas('mixing', fn($q) => $q->where('status', 'diterima'))
            ->whereHas('filling', fn($q) => $q->where('status', '!=', 'draft'));

        $statusCounts = [
            'semua'  => (clone $baseQuery)->count(),
            'draft'  => (clone $baseQuery)->where(function ($q) {
                $q->whereDoesntHave('sekunderJob')
                  ->orWhereHas('sekunderJob', fn($qq) => $qq->where('status', 'draft'));
            })->count(),
            'pending' => (clone $baseQuery)->whereHas('sekunderJob', fn($q) => $q->where('status', 'pending'))->count(),
            'proses' => (clone $baseQuery)->whereHas('sekunderJob', fn($q) => $q->where('status', 'proses'))->count(),
            'selesai'=> (clone $baseQuery)->whereHas('sekunderJob', fn($q) => $q->where('status', 'selesai'))->count(),
        ];

        $pageTitle = 'Sekunder';
        $page = 'PPIC - Sekunder';
        return view('pages.admin.ppic.sekunder.index', compact('pageTitle', 'page', 'statusCounts', 'statusFilter'));
    }

    public function detail($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'filling',
            'filling.handovers.creator',
            'sekunderJob',
            'sekunderJob.creator',
            'sekunderJob.activities.creator',
            'sekunderJob.boxes.creator',
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $pageTitle = 'Detail Sekunder - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Sekunder';

        return view('pages.admin.ppic.sekunder.detail', compact(
            'pageTitle', 'page', 'item', 'sekunder', 'fmt'
        ));
    }

    public function show($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'filling',
            'filling.handovers.creator',
            'sekunderJob',
            'sekunderJob.creator',
            'sekunderJob.activities.creator',
            'sekunderJob.boxes.creator',
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;

        if (!$sekunder) {
            $sekunder = \App\Models\SekunderJob::create([
                'production_item_id' => $item->id,
                'filling_id' => $item->filling?->id,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
            $item->load('sekunderJob');
            $sekunder = $item->sekunderJob;
        }

        $totalPendingTime = 0;
        $pendingCount = 0;
        $elapsedSeconds = 0;
        $activeActivity = null;

        if ($sekunder && $sekunder->activities->count()) {
            $activities = $sekunder->activities->sortBy('started_at');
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
            if ($lastStart && in_array($sekunder->status, ['draft', 'proses'])) {
                $elapsedSeconds = (int) now()->diffInSeconds($lastStart, true);
            }
            $activeActivity = $activities->last();
        }

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $pageTitle = 'Detail Sekunder - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Sekunder';

        $labeledDus = $sekunder->boxes->count();
        $labeledQty = (float) $sekunder->boxes->sum('total_units');
        // Dihitung dari label dus (bukan stok GPJ) agar konsisten walau qty
        // stok gudang disesuaikan manual lewat halaman edit.
        $terkirimGudang = (float) $sekunder->boxes
            ->whereIn('warehouse_status', ['dikirim', 'diterima', 'dikeluarkan'])
            ->sum('total_units');

        return view('pages.admin.ppic.sekunder.show', compact(
            'pageTitle', 'page', 'item', 'sekunder', 'fmt',
            'totalPendingTime', 'pendingCount', 'elapsedSeconds', 'activeActivity',
            'labeledDus', 'labeledQty', 'terkirimGudang'
        ));
    }

    public function edit($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'sekunderJob',
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404);

        $prod = $item->production;
        $uomSymbol = $prod?->uom?->symbol ?? 'gr';
        $nettoLabel = $prod?->netto ?? 0;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $pageTitle = 'Edit Sekunder - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Sekunder';

        return view('pages.admin.ppic.sekunder.edit', compact(
            'pageTitle', 'page', 'item', 'sekunder', 'fmt', 'prod', 'uomSymbol', 'nettoLabel'
        ));
    }

    public function mulai($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($itemId);
        $sekunder = $item->sekunderJob;

        if (!$sekunder) {
            $sekunder = \App\Models\SekunderJob::create([
                'production_item_id' => $item->id,
                'filling_id' => $item->filling?->id,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
        }

        if (!in_array($sekunder->status, ['draft'])) {
            return redirect()->route('ppic.sekunder.show', $item->id)
                ->with('info', 'Proses sekunder sudah dimulai sebelumnya.');
        }

        $now = now();
        $sekunder->update([
            'status' => 'proses',
            'tanggal_mulai' => $now,
            'updated_by' => Auth::id(),
        ]);

        \App\Models\OperationActivity::create([
            'context_type' => \App\Models\SekunderJob::class,
            'context_id'   => $sekunder->id,
            'activity'     => 'START',
            'note'         => 'Mulai Proses Sekunder',
            'created_by'   => Auth::id(),
            'started_at'   => $now,
        ]);

        return redirect()->route('ppic.sekunder.show', $item->id)
            ->with('success', 'Proses sekunder dimulai.');
    }

    public function lanjutProses($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || !in_array($sekunder->status, ['draft', 'pending']), 404);

        $now = now();
        $sekunder->update([
            'status' => 'proses',
            'updated_by' => Auth::id(),
        ]);

        \App\Models\OperationActivity::create([
            'context_type' => \App\Models\SekunderJob::class,
            'context_id'   => $sekunder->id,
            'activity'     => 'RESUME',
            'note'         => 'Lanjutkan Proses Sekunder',
            'created_by'   => Auth::id(),
            'started_at'   => $now,
        ]);

        return redirect()->route('ppic.sekunder.show', $item->id)
            ->with('success', 'Proses sekunder dilanjutkan.');
    }

    public function update(Request $request, $itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404);

        $sanitize = function ($v) {
            if (is_null($v) || $v === '') return $v;
            return str_replace('.', '', $v);
        };

        $request->merge([
            'qty_per_dus' => $sanitize($request->qty_per_dus),
            'qty_dikerjakan' => $sanitize($request->qty_dikerjakan),
        ]);

        $request->validate([
            'jenis_dus' => 'nullable|in:Master Dus Besar,Master Dus Kecil',
            'qty_per_dus' => 'nullable|integer|min:0',
            'qty_dikerjakan' => 'nullable|integer|min:0',
            'qty_produk_packing' => 'nullable|string|max:255',
            'operator' => 'nullable|string|max:255',
            'sample_pertinggal' => 'nullable|string|max:500',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $sekunder->update([
            'jenis_dus' => $request->jenis_dus,
            'qty_per_dus' => $request->qty_per_dus,
            'qty_dikerjakan' => $request->qty_dikerjakan,
            'qty_produk_packing' => $request->qty_produk_packing,
            'operator' => $request->operator,
            'sample_pertinggal' => $request->sample_pertinggal,
            'keterangan' => $request->keterangan,
            'updated_by' => Auth::id(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Data sekunder berhasil disimpan.']);
        }

        return redirect()->route('ppic.sekunder.show', $item->id)
            ->with('success', 'Data sekunder berhasil disimpan.');
    }

    public function pending(Request $request, $itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || !in_array($sekunder->status, ['proses']), 404);

        $sanitize = function ($v) {
            if (is_null($v) || $v === '') return $v;
            return str_replace('.', '', $v);
        };

        $request->merge([
            'qty_per_dus' => $sanitize($request->qty_per_dus),
            'qty_dikerjakan' => $sanitize($request->qty_dikerjakan),
        ]);

        $request->validate([
            'jenis_dus' => 'nullable|in:Master Dus Besar,Master Dus Kecil',
            'qty_per_dus' => 'nullable|integer|min:0',
            'qty_dikerjakan' => 'nullable|integer|min:0',
            'qty_produk_packing' => 'nullable|string|max:255',
            'operator' => 'nullable|string|max:255',
            'sample_pertinggal' => 'nullable|string|max:500',
            'keterangan' => 'nullable|string|max:1000',
            'note' => 'nullable|string|max:500',
        ]);

        $sekunder->update([
            'jenis_dus' => $request->jenis_dus,
            'qty_per_dus' => $request->qty_per_dus,
            'qty_dikerjakan' => $request->qty_dikerjakan,
            'qty_produk_packing' => $request->qty_produk_packing,
            'operator' => $request->operator,
            'sample_pertinggal' => $request->sample_pertinggal,
            'keterangan' => $request->keterangan,
            'status' => 'pending',
            'updated_by' => Auth::id(),
        ]);

        \App\Models\OperationActivity::create([
            'context_type' => \App\Models\SekunderJob::class,
            'context_id'   => $sekunder->id,
            'activity'     => 'PENDING',
            'note'         => $request->note ?? 'Ditunda',
            'created_by'   => Auth::id(),
            'started_at'   => now(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Proses sekunder di-pending.']);
        }

        return redirect()->route('ppic.sekunder.show', $item->id)
            ->with('success', 'Proses sekunder di-pending.');
    }

    public function selesai(Request $request, $itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || !in_array($sekunder->status, ['proses']), 404);

        $sanitize = function ($v) {
            if (is_null($v) || $v === '') return $v;
            return str_replace('.', '', $v);
        };

        $request->merge([
            'qty_per_dus' => $sanitize($request->qty_per_dus),
            'qty_dikerjakan' => $sanitize($request->qty_dikerjakan),
        ]);

        $request->validate([
            'jenis_dus' => 'required|in:Master Dus Besar,Master Dus Kecil',
            'qty_per_dus' => 'required|integer|min:0',
            'qty_dikerjakan' => 'required|integer|min:0',
            'qty_produk_packing' => 'required|string|max:255',
            'operator' => 'required|string|max:255',
            'sample_pertinggal' => 'required|string|max:500',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $now = now();
        $sekunder->update([
            'jenis_dus' => $request->jenis_dus,
            'qty_per_dus' => $request->qty_per_dus,
            'qty_dikerjakan' => $request->qty_dikerjakan,
            'qty_produk_packing' => $request->qty_produk_packing,
            'operator' => $request->operator,
            'sample_pertinggal' => $request->sample_pertinggal,
            'keterangan' => $request->keterangan,
            'status' => 'selesai',
            'tanggal_selesai' => $now,
            'updated_by' => Auth::id(),
        ]);

        \App\Models\OperationActivity::create([
            'context_type' => \App\Models\SekunderJob::class,
            'context_id'   => $sekunder->id,
            'activity'     => 'FINISH',
            'note'         => 'Selesaikan Proses Sekunder',
            'created_by'   => Auth::id(),
            'started_at'   => $now,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Proses sekunder selesai.']);
        }

        return redirect()->route('ppic.sekunder.show', $item->id)
            ->with('success', 'Proses sekunder selesai.');
    }

    public function kirimGudangProdukJadi(Request $request, $itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with(['production.product', 'sekunderJob'])->findOrFail($itemId);
        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder || !$sekunder->qty_dikerjakan, 404);

        $request->validate([
            'box_ids' => 'required|array|min:1',
            'box_ids.*' => 'integer|exists:t_sekunder_boxes,id',
        ]);

        $boxes = SekunderBox::where('production_item_id', $item->id)
            ->whereIn('id', $request->box_ids)
            ->where('warehouse_status', 'draft')
            ->get();

        if ($boxes->isEmpty()) {
            return response()->json(['message' => 'Tidak ada label yang dapat dikirim.'], 422);
        }

        $selectedQty = $boxes->sum('total_units');

        $sampleValue = (int) preg_replace('/[^0-9]/', '', $sekunder->sample_pertinggal ?? '0');
        $maxTotal = $sekunder->qty_dikerjakan - $sampleValue;
        // Sisa kirim dari label dus (bukan stok GPJ) agar penyesuaian stok
        // manual di gudang tidak mengubah kuota kirim PPIC.
        $alreadySent = (float) SekunderBox::where('production_item_id', $item->id)
            ->whereIn('warehouse_status', ['dikirim', 'diterima', 'dikeluarkan'])
            ->sum('total_units');
        $remaining = $maxTotal - $alreadySent;

        if ($selectedQty > $remaining) {
            return response()->json([
                'message' => 'Qty melebihi sisa kirim (' . number_format($remaining, 0, ',', '.') . ' pcs).',
            ], 422);
        }

        SekunderBox::whereIn('id', $boxes->pluck('id'))->update([
            'warehouse_status' => 'dikirim',
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['message' => count($boxes) . ' label dus berhasil dikirim ke Gudang Produk Jadi.']);
    }

    public function receiving(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $statusFilter = $request->get('status', 'semua');
        $batchFilter = $request->get('batch');

        if ($request->ajax()) {
            $query = FillingHandover::query()
                ->select([
                    'tfh.*',
                    'fl.production_item_id',
                    'fl.status as filling_status',
                    'fl.metode_transfer',
                    'fl.mesin_filling',
                    'fl.batch_ruahan',
                    'fl.berat_ruahan',
                    'fl.netto_target',
                    'pi.batch_no',
                    'p.production_no',
                    'p.netto as production_netto',
                    'prod.name as product_name',
                    'b.brand_name',
                    'u.symbol as uom_symbol',
                    'creator.name as creator_name',
                ])
                ->from('t_filling_handovers as tfh')
                ->join('t_filling as fl', 'tfh.filling_id', '=', 'fl.id')
                ->join('t_production_items as pi', 'fl.production_item_id', '=', 'pi.id')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('m_uom as u', 'p.uom_id', '=', 'u.id')
                ->leftJoin('users as creator', 'tfh.created_by', '=', 'creator.id')
                ->when($statusFilter === 'menunggu', fn($q) => $q->where('tfh.status', 'menunggu_sekunder'))
                ->when($statusFilter === 'diterima', fn($q) => $q->where('tfh.status', 'diterima'))
                ->when($batchFilter, fn($q) => $q->where('pi.batch_no', $batchFilter))
                ->orderByDesc('tfh.created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('produk', function ($ho) {
                    $name = ($ho->brand_name ? $ho->brand_name . ' ' : '') . ($ho->product_name ?? '-');
                    if ($ho->production_netto) {
                        $fmt = function ($v) {
                            $v = (float) $v;
                            if ($v == (int) $v) return number_format($v, 0, ',', '.');
                            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
                        };
                        $name .= ' ' . $fmt($ho->production_netto) . ($ho->uom_symbol ?? '');
                    }
                    return '<strong>' . $name . '</strong>';
                })
                ->addColumn('transfer_info', function ($ho) {
                    if ($ho->metode_transfer === 'box') {
                        return '<strong>Box:</strong> ' . ($ho->box_no ?? '-');
                    }
                    return '<strong>Jam:</strong> ' . ($ho->jam_kirim ? date('H:i', strtotime($ho->jam_kirim)) : '-');
                })
                ->addColumn('qty_label', function ($ho) {
                    return number_format($ho->qty, 0, ',', '.') . ' pcs';
                })
                ->addColumn('status_label', function ($ho) {
                    if ($ho->status === 'menunggu_sekunder') {
                        return '<span class="label label-warning">Menunggu</span>';
                    }
                    return '<span class="label label-success">Diterima</span>';
                })
                ->addColumn('action', function ($ho) {
                    $fillingId = $ho->production_item_id;
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    if ($ho->status === 'menunggu_sekunder') {
                        $btn .= '<li>';
                        $btn .= '<form method="POST" action="' . route('ppic.filling.handover.terima', [$fillingId, $ho->id]) . '" style="display:inline;">';
                        $btn .= csrf_field();
                        $btn .= '<button type="submit" class="btn btn-link" style="display:block;width:100%;text-align:left;padding:3px 20px;">';
                        $btn .= '<i class="fa fa-check"></i> Terima</button>';
                        $btn .= '</form>';
                        $btn .= '</li>';
                    }
                    $btn .= '<li>';
                    $btn .= '<a href="' . route('ppic.filling.detail', $fillingId) . '">';
                    $btn .= '<i class="fa fa-eye"></i> Detail Filling';
                    $btn .= '</a>';
                    $btn .= '</li>';
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['produk', 'transfer_info', 'qty_label', 'status_label', 'action'])
                ->make(true);
        }

        $countsQuery = FillingHandover::query()
            ->join('t_filling as fl', 't_filling_handovers.filling_id', '=', 'fl.id');

        $statusCounts = [
            'semua'    => (clone $countsQuery)->count(),
            'menunggu' => (clone $countsQuery)->where('t_filling_handovers.status', 'menunggu_sekunder')->count(),
            'diterima' => (clone $countsQuery)->where('t_filling_handovers.status', 'diterima')->count(),
        ];

        $pageTitle = 'Penerimaan Sekunder';
        $page = 'PPIC - Penerimaan Sekunder';
        return view('pages.admin.ppic.sekunder.receiving', compact('pageTitle', 'page', 'statusCounts', 'statusFilter', 'batchFilter'));
    }

    public function packingResult(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        if ($request->ajax()) {
            $query = SekunderBox::with('productionItem.production.product.brand', 'productionItem.production.uom', 'creator')
                ->select('t_sekunder_boxes.*');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('produk', function ($box) {
                    $prod = $box->product_name ?? '-';
                    return '<strong>' . e($prod) . '</strong>';
                })
                ->addColumn('batch', function ($box) {
                    return $box->batch_number ?? '-';
                })
                ->addColumn('box_code_label', function ($box) {
                    return $box->box_code ?? '-';
                })
                ->addColumn('box_number_label', function ($box) {
                    return $box->box_number ?? '-';
                })
                ->addColumn('qty_label', function ($box) {
                    $qty = (float) $box->total_units;
                    $fmt = $qty == (int)$qty ? number_format($qty, 0, ',', '.') : rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
                    return $fmt . ' pcs';
                })
                ->addColumn('remarks_label', function ($box) {
                    return e($box->remarks ?? '-');
                })
                ->addColumn('qc_status_label', function ($box) {
                    $map = ['check_qc' => '<span class="label label-warning">Check QC</span>', 'qc_pass' => '<span class="label label-success">QC Pass</span>', 'qc_fail' => '<span class="label label-danger">QC Fail</span>'];
                    return $map[$box->qc_status] ?? '<span class="label label-default">-</span>';
                })
                ->addColumn('warehouse_status_label', function ($box) {
                    $map = ['draft' => '<span class="label label-default">Draft</span>', 'dikirim' => '<span class="label label-primary">Dikirim</span>'];
                    return $map[$box->warehouse_status] ?? '<span class="label label-default">-</span>';
                })
                ->addColumn('created_at_label', function ($box) {
                    return $box->created_at ? $box->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('created_by_label', function ($box) {
                    return $box->creator ? e($box->creator->name) : '-';
                })
                ->addColumn('action', function ($box) {
                    $btn = '<div class="btn-group">';
                    $btn .= '<a href="' . route('ppic.sekunder.packing-result.detail', $box->id) . '" class="btn btn-info btn-xs">';
                    $btn .= '<i class="fa fa-eye"></i> Detail';
                    $btn .= '</a>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['produk', 'qc_status_label', 'warehouse_status_label', 'action'])
                ->make(true);
        }

        $pageTitle = 'Hasil Packing';
        $page = 'PPIC - Hasil Packing';
        return view('pages.admin.ppic.sekunder.packing-result', compact('pageTitle', 'page'));
    }

    public function packingResultDetail($boxId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $box = SekunderBox::with([
            'productionItem.production.product.brand',
            'productionItem.production.uom',
            'sekunderJob',
            'creator',
            'updater',
        ])->findOrFail($boxId);

        $pageTitle = 'Detail Box - ' . $box->box_code;
        $page = 'PPIC - Detail Box';

        return view('pages.admin.ppic.sekunder.packing-detail', compact('pageTitle', 'page', 'box'));
    }

    public function updateBoxQcStatus(Request $request, $boxId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'qc_status' => 'required|in:check_qc,qc_pass,qc_fail,karantina',
        ]);

        $box = SekunderBox::findOrFail($boxId);
        $box->update([
            'qc_status' => $request->qc_status,
            'updated_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Status QC berhasil diperbarui.']);
    }

    public function availableBoxes($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $boxes = SekunderBox::where('production_item_id', $itemId)
            ->where('warehouse_status', 'draft')
            ->orderBy('box_number')
            ->get(['id', 'box_code', 'box_number', 'total_units']);

        return response()->json($boxes);
    }

    public function printableBoxes($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $boxes = SekunderBox::where('production_item_id', $itemId)
            ->orderBy('box_number')
            ->get(['id', 'box_code', 'box_number', 'total_units']);

        return response()->json($boxes);
    }

    public function boxes($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with('sekunderJob.boxes.creator', 'production.product.brand', 'production.uom')
            ->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        if (!$sekunder) {
            return response()->json(['data' => []]);
        }

        return DataTables::of($sekunder->boxes()->with('creator'))
            ->addIndexColumn()
            ->addColumn('action', function ($row) {
                $btn = '<div class="btn-group">';
                $btn .= '<button type="button" class="btn btn-danger btn-xs btn-delete-box" data-url="' . route('ppic.sekunder.box.destroy', [$row->sekunderJob->production_item_id, $row->id]) . '">';
                $btn .= '<i class="fa fa-trash"></i></button>';
                $btn .= '</div>';
                return $btn;
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function storeBox($itemId, Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with('sekunderJob', 'production.product.brand', 'production.uom')
            ->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404, 'Proses sekunder belum dimulai.');

        $lastBox = $sekunder->boxes()->latest('box_number')->first();
        $nextNo = $lastBox ? ((int) $lastBox->box_number + 1) : 1;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $prod = $item->production;
        $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-') . ' ' . $fmt($prod?->netto ?? 0) . ($prod?->uom?->symbol ?? 'gr'));

        $idDusPrefix = preg_replace('/[^A-Za-z0-9]/', '', $item->batch_no ?? '');

        $labeledQty = (float) $sekunder->boxes()->sum('total_units');
        $qtyDikerjakan = (float) ($sekunder->qty_dikerjakan ?? 0);
        $newQty = (float) ($sekunder->qty_per_dus ?? 0);

        if ($newQty <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Qty per dus belum diisi.',
            ], 422);
        }

        if ($labeledQty + $newQty > $qtyDikerjakan) {
            return response()->json([
                'success' => false,
                'message' => 'Qty label melebihi Total Qty Dikerjakan. Sisa yang boleh dilabel: ' . number_format(max(0, $qtyDikerjakan - $labeledQty), 0, ',', '.') . ' pcs.',
            ], 422);
        }

        $box = SekunderBox::create([
            'secondary_job_id'   => $sekunder->id,
            'production_item_id' => $item->id,
            'box_code'           => $idDusPrefix . '-' . date('dmy') . '-' . str_pad($nextNo, 3, '0', STR_PAD_LEFT),
            'batch_number'       => $item->batch_no ?? '-',
            'product_name'       => $namaProduk,
            'total_units'        => $newQty,
            'packaging_type'     => 'direct',
            'units_per_inner_box' => null,
            'inner_box_quantity' => null,
            'outgoing_quantity'  => 0,
            'box_number'         => $nextNo,
            'qc_status'          => 'check_qc',
            'warehouse_status'   => 'draft',
            'created_by'         => Auth::id(),
            'updated_by'         => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Label dus berhasil dibuat.', 'data' => $box]);
    }

    public function updateBoxQty($itemId, $boxId, Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $request->validate([
            'total_units' => 'required|numeric|min:1',
            'remarks' => 'nullable|string|max:255',
        ]);

        $box = SekunderBox::where('production_item_id', $itemId)->findOrFail($boxId);
        $newQty = (float) $request->total_units;

        if ($box->packaging_type === 'inner_box') {
            $expectedQty = (float) ((int) $box->units_per_inner_box * (int) $box->inner_box_quantity);
            if (abs($newQty - $expectedQty) > 0.005) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dus ini menggunakan inner box. Ubah komposisi packaging melalui halaman quick label.',
                ], 422);
            }
        }

        $sekunder = \App\Models\SekunderJob::where('production_item_id', $itemId)->first();
        if ($sekunder) {
            $otherQty = (float) SekunderBox::where('secondary_job_id', $sekunder->id)
                ->where('id', '!=', $box->id)
                ->sum('total_units');
            $qtyDikerjakan = (float) ($sekunder->qty_dikerjakan ?? 0);
            if ($otherQty + $newQty > $qtyDikerjakan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Qty label melebihi Total Qty Dikerjakan. Sisa yang boleh dilabel: ' . number_format(max(0, $qtyDikerjakan - $otherQty), 0, ',', '.') . ' pcs.',
                ], 422);
            }
        }

        $data = [
            'total_units' => $newQty,
            'updated_by' => Auth::id(),
        ];
        if ($request->has('remarks')) {
            $data['remarks'] = $request->remarks ?: null;
        }
        $box->update($data);

        return response()->json(['success' => true, 'message' => 'Label dus berhasil diupdate.']);
    }

    public function destroyBox($itemId, $boxId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $box = SekunderBox::where('production_item_id', $itemId)->findOrFail($boxId);
        $box->delete();

        return response()->json(['success' => true, 'message' => 'Label dus berhasil dihapus.']);
    }

    public function printLabel(Request $request, $itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $boxIds = $request->input('box_ids', []);
        $query = SekunderBox::with([
            'productionItem.production.product.brand',
            'productionItem.production.uom',
            'productionItem.production.poItems.purchaseOrder.supplier',
        ])->where('production_item_id', $itemId);

        if (!empty($boxIds)) {
            $query->whereIn('id', $boxIds);
        }

        $boxes = $query->orderBy('box_number')->get();

        if ($boxes->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada label dus yang dipilih.');
        }

        $companyLogos = Company::query()
            ->whereNotNull('logo_path')
            ->pluck('logo_path', 'code')
            ->all();

        $pdf = new \App\Fpdf\SekunderLabelFpdf($boxes, $companyLogos);
        $pdfContent = $pdf->build();

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="label-dus-sekunder.pdf"',
            'Content-Length' => strlen($pdfContent),
        ]);
    }

    public function boxGen($itemId)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $item = ProductionItem::with([
            'production.product.brand',
            'production.uom',
            'sekunderJob.boxes.creator',
        ])->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404, 'Proses sekunder belum dimulai.');

        $idDusPrefix = preg_replace('/[^A-Za-z0-9]/', '', $item->batch_no ?? '');

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $uomSymbol = $item->production?->uom?->symbol ?? 'gr';
        $nettoLabel = $item->production?->netto ?? 0;

        $pageTitle = 'Generate Label Dus - ' . ($item->batch_no ?? '-');
        $page = 'PPIC - Label Dus';

        return view('pages.admin.ppic.sekunder.box-gen', compact(
            'pageTitle', 'page', 'item', 'sekunder', 'fmt', 'uomSymbol', 'nettoLabel', 'idDusPrefix'
        ));
    }

    public function saveLabels($itemId, Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $item = ProductionItem::with('sekunderJob', 'production.product.brand', 'production.uom')
            ->findOrFail($itemId);

        $sekunder = $item->sekunderJob;
        abort_if(!$sekunder, 404);

        $labels = $request->input('labels', []);
        if (is_string($labels)) {
            $labels = json_decode($labels, true) ?? [];
        }
        if (empty($labels)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada label untuk disimpan.'], 400);
        }

        $labeledQty = (float) $sekunder->boxes()->sum('total_units');
        $qtyDikerjakan = (float) ($sekunder->qty_dikerjakan ?? 0);
        $newQty = 0.0;
        $normalized = [];

        foreach ($labels as $label) {
            if (!is_array($label)) {
                return response()->json(['success' => false, 'message' => 'Format label tidak valid.'], 422);
            }

            $qtyDus = (float) ($label['total_units'] ?? $sekunder->qty_per_dus ?? 0);
            if ($qtyDus <= 0) {
                return response()->json(['success' => false, 'message' => 'Qty dus harus lebih dari 0.'], 422);
            }

            $normalized[] = [
                'total_units' => $qtyDus,
                'remarks' => $label['remarks'] ?? null,
            ];
            $newQty += $qtyDus;
        }

        if ($labeledQty + $newQty > $qtyDikerjakan) {
            return response()->json([
                'success' => false,
                'message' => 'Total qty label melebihi Total Qty Dikerjakan. Sisa yang boleh dilabel: ' . number_format(max(0, $qtyDikerjakan - $labeledQty), 0, ',', '.') . ' pcs.',
            ], 422);
        }

        $lastBox = $sekunder->boxes()->latest('box_number')->first();
        $nextNo = $lastBox ? ((int) $lastBox->box_number + 1) : 1;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $prod = $item->production;
        $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-') . ' ' . $fmt($prod?->netto ?? 0) . ($prod?->uom?->symbol ?? 'gr'));

        $idDusPrefix = preg_replace('/[^A-Za-z0-9]/', '', $item->batch_no ?? '');

        $saved = [];
        foreach ($normalized as $label) {
            $dus = SekunderBox::create([
                'secondary_job_id'   => $sekunder->id,
                'production_item_id' => $item->id,
                'box_code'           => $idDusPrefix . '-' . date('dmy') . '-' . str_pad($nextNo, 3, '0', STR_PAD_LEFT),
                'batch_number'       => $item->batch_no ?? '-',
                'product_name'       => $namaProduk,
                'total_units'        => $label['total_units'],
                'packaging_type'     => 'direct',
                'units_per_inner_box' => null,
                'inner_box_quantity' => null,
                'outgoing_quantity'  => 0,
                'box_number'         => $nextNo,
                'remarks'            => $label['remarks'],
                'qc_status'          => 'check_qc',
                'warehouse_status'   => 'draft',
                'created_by'         => Auth::id(),
                'updated_by'         => Auth::id(),
            ]);
            $saved[] = $dus;
            $nextNo++;
        }

        return response()->json(['success' => true, 'message' => count($saved) . ' label dus berhasil disimpan.', 'data' => $saved]);
    }
}
