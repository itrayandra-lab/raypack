<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Mixing;
use App\Models\MixingBahanBaku;
use App\Models\MixingProcedureTracking;
use App\Models\MixingTambahanBahanBaku;
use App\Models\MixingTambahanProsedur;
use App\Models\MixingCatatan;
use App\Models\MixingQc;
use App\Models\MixingQcItem;
use App\Models\MixingQcRecord;
use App\Models\MixingQcItemRecord;
use App\Models\MixingQcVisco;
use App\Models\ProductionItem;
use App\Models\PpicMaterialCheck;
use App\Models\FormulaProcedure;
use App\Models\FormulaSpecification;
use App\Models\OperationActivity;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class MixingController extends Controller
{
    private function resolveCheck(ProductionItem $item): ?PpicMaterialCheck
    {
        $prod = $item->production;

        if ($prod?->check) {
            return $prod->check;
        }

        return $prod?->poItems->first()?->check;
    }

    private function loadCheckRelations(ProductionItem $item): void
    {
        $item->load([
            'production.check.poItem.product.brand',
            'production.check.formula.details.ingredientMaster',
            'production.check.formula.procedures',
            'production.check.formula.specification',
            'production.check.uom',
            'production.poItems.check.poItem.product.brand',
            'production.poItems.check.formula.details.ingredientMaster',
            'production.poItems.check.formula.procedures',
            'production.poItems.check.formula.specification',
            'production.poItems.check.uom',
            'production.formula.details.ingredientMaster',
            'production.formula.procedures',
            'production.formula.specification',
            'production.product.brand',
            'production.uom',
        ]);
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        if ($request->ajax()) {
            $query = ProductionItem::query()->setEagerLoads([])
                ->select([
                    'pi.*',
                    'p.production_no',
                    'p.netto as production_netto',
                    'p.qty_po as production_qty_po',
                    'p.qty_production as production_qty_production',
                    'p.total_production as production_total_production',
                    'p.total_lot as production_total_lot',
                    'p.notes as production_notes',
                    'p.check_id',
                    'p.formula_id as production_formula_id',
                    'p.uom_id as production_uom_id',
                    'p.machine_id as production_machine_id',
                    'c.overhead_type',
                    'c.overhead_value',
                    'c.po_id',
                    'c.po_item_id',
                    'c.formula_id as check_formula_id',
                    'c.uom_id as check_uom_id',
                    'po.po_number',
                    'p.product_id',
                    'poi.qty as po_item_qty',
                    'prod.name as product_name',
                    'b.brand_name',
                    'f.formula_no',
                    'u.symbol as uom_symbol',
                    'm.id as mixing_id',
                    'm.status as mixing_status',
                    'm.operator_id as mixing_operator_id',
                    'm.started_at as mixing_started_at',
                    'm.completed_at as mixing_completed_at',
                    'm.durasi_menit as mixing_durasi_menit',
                    'm.berat_ruahan_aktual as mixing_berat_ruahan_aktual',
                    'op.name as operator_name',
                ])
                ->selectSub(function ($q) {
                    $q->selectRaw('COUNT(*)')
                        ->from('t_mixing_qc')
                        ->whereColumn('mixing_id', 'm.id')
                        ->where('status', 'revisi');
                }, 'qc_revisi_count')
                ->from('t_production_items as pi')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->leftJoin('t_ppic_material_check as c', 'p.check_id', '=', 'c.id')
                ->leftJoin('t_purchase_orders as po', 'c.po_id', '=', 'po.id')
                ->leftJoin('t_purchase_orders_items as poi', 'c.po_item_id', '=', 'poi.id')
                ->leftJoin('t_formula as f', function($j) {
                    $j->whereRaw('COALESCE(p.formula_id, c.formula_id) = f.id');
                })
                ->leftJoin('m_uom as u', function($j) {
                    $j->whereRaw('COALESCE(p.uom_id, c.uom_id) = u.id');
                })
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('t_mixing as m', 'm.production_item_id', '=', 'pi.id')
                ->leftJoin('users as op', 'm.operator_id', '=', 'op.id')
                ->leftJoin('t_penimbangan as pn', 'pn.production_item_id', '=', 'pi.id')
                ->where('pn.status_qc', 'release')
                ->orderByDesc('pi.created_at');

            $statusFilter = $request->get('status', 'all');
            if ($statusFilter === 'draft') {
                $query->where(function ($q) {
                    $q->whereNull('m.id')
                      ->orWhere('m.status', 'draft');
                });
            } elseif ($statusFilter !== 'all') {
                $query->where('m.status', $statusFilter);
            }

            $fmtQty = function($v) {
                $v = (float) $v;
                if ($v == (int)$v) {
                    return number_format($v, 0, ',', '.');
                }
                return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
            };

            $getMixingStatusLabel = function($pi) {
                $mixingStatus = $pi->mixing_status ?? null;
                $processMap = [
                    'draft'    => ['label' => 'Draft',    'class' => 'label-default'],
                    'proses'   => ['label' => 'Diproses', 'class' => 'label-warning'],
                    'pending'  => ['label' => 'Ditunda',  'class' => 'label-info'],
                    'check_qc' => ['label' => 'Selesai',  'class' => 'label-success'],
                    'revisi'   => ['label' => 'Revisi',   'class' => 'label-warning'],
                    'diterima' => ['label' => 'Selesai',  'class' => 'label-success'],
                    'ditolak'  => ['label' => 'Ditolak',  'class' => 'label-danger'],
                ];
                $qcMap = [
                    'check_qc' => ['label' => 'Cek QC',  'class' => 'label-primary'],
                    'diterima' => ['label' => 'Diterima',     'class' => 'label-success'],
                ];
                $process = $processMap[$mixingStatus] ?? ['label' => 'Draft', 'class' => 'label-default'];
                $qc = isset($qcMap[$mixingStatus]) ? $qcMap[$mixingStatus] : null;
                $html = '<span class="label ' . $process['class'] . '">' . $process['label'] . '</span>';
                if ($qc) {
                    $html .= '<br><span class="label ' . $qc['class'] . '" style="margin-top:4px;display:inline-block;">QC: ' . $qc['label'] . '</span>';
                }
                if ($mixingStatus === 'diterima') {
                    if ($pi->mixing_berat_ruahan_aktual) {
                        $html .= '<br><span class="label label-success" style="margin-top:4px;display:inline-block;"><i class="fa fa-check"></i> Sudah Kirim Gudang</span>';
                    } else {
                        $html .= '<br><span class="label label-warning" style="margin-top:4px;display:inline-block;"><i class="fa fa-hourglass-half"></i> Belum Kirim Gudang</span>';
                    }
                }
                return $html;
            };

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('batch_produksi', function($pi) use ($fmtQty) {
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $prodUom = in_array($uomSymbol, ['kg', 'L']) ? $uomSymbol : 'gr';
                    $totalProd = (float)($pi->production_total_production ?? 0);
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $pi->batch_no . '</strong><br>'
                        . '<small class="text-muted">' . $fmtQty($totalProd) . ' ' . $prodUom . '</small>'
                        . '</div>';
                })
                ->addColumn('produk', function($pi) use ($fmtQty) {
                    $productName = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    $formulaNo = $pi->formula_no ?? '-';
                    $netto = (float)($pi->production_netto ?? 0);
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $productName . ' ' . $fmtQty($netto) . ' ' . ($pi->uom_symbol ?? 'gr') . '</strong><br>'
                        . '<small class="text-muted">#' . $formulaNo . '</small>'
                        . '</div>';
                })
                ->addColumn('waktu_pengerjaan', function($pi) {
                    $html = '<div style="line-height:1.6;font-size:12px;">';
                    if ($pi->mixing_started_at) {
                        $start = date('d/m/Y H:i', strtotime($pi->mixing_started_at));
                        $html .= '<span class="text-muted">Mulai:</span> ' . $start . '<br>';
                    } else {
                        $html .= '<span class="text-muted">Mulai:</span> -<br>';
                    }
                    if ($pi->mixing_completed_at) {
                        $end = date('d/m/Y H:i', strtotime($pi->mixing_completed_at));
                        $html .= '<span class="text-muted">Selesai:</span> ' . $end . '<br>';
                    } else {
                        $html .= '<span class="text-muted">Selesai:</span> -<br>';
                    }
                    $dm = (int)($pi->mixing_durasi_menit ?? 0);
                    if ($dm > 0) {
                        $h = intdiv($dm, 60);
                        $m = $dm % 60;
                        $durasi = ($h > 0 ? $h . 'j ' : '') . $m . 'm';
                        $html .= '<strong>Durasi: ' . $durasi . '</strong>';
                    } else {
                        $html .= '<strong>Durasi: -</strong>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('operator', function($pi) {
                    return $pi->operator_name ?? '-';
                })
                ->addColumn('status_mixing', function($pi) use ($getMixingStatusLabel) {
                    return $getMixingStatusLabel($pi);
                })
                ->addColumn('action', function($pi) {
                    $mixingStatus = $pi->mixing_status ?? null;
                    $csrf = csrf_token();
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="' . route('ppic.mixing.detail', $pi->id) . '"><i class="fa fa-print"></i> Detail</a></li>';
                    if (in_array($mixingStatus, ['proses', 'pending', 'check_qc'])) {
                        $btn .= '<li><a href="' . route('ppic.mixing.edit', $pi->id) . '"><i class="fa fa-edit"></i> Edit</a></li>';
                    }
                    if (!$mixingStatus || $mixingStatus === 'draft') {
                        $btn .= '<li><form method="POST" action="' . route('ppic.mixing.start', $pi->id) . '" style="display:inline"><input type="hidden" name="_token" value="' . $csrf . '"><button type="submit" class="btn btn-link" style="padding:3px 20px;border:none;display:block;width:100%;text-align:left;"><i class="fa fa-play"></i> Mulai Proses</button></form></li>';
                    } elseif ($mixingStatus === 'proses') {
                        $btn .= '<li><a href="' . route('ppic.mixing.show', $pi->id) . '"><i class="fa fa-forward"></i> Buka Proses</a></li>';
                    } elseif ($mixingStatus === 'pending') {
                        $hasRevisi = ($pi->qc_revisi_count ?? 0) > 0;
                        if ($hasRevisi) {
                            $csrfToken = $csrf;
                            $btn .= '<li><form method="POST" action="' . route('ppic.mixing.lanjut-perbaikan', $pi->id) . '" style="display:inline"><input type="hidden" name="_token" value="' . $csrfToken . '"><button type="submit" class="btn btn-link" style="padding:3px 20px;border:none;display:block;width:100%;text-align:left;"><i class="fa fa-play"></i> Lanjut Perbaikan</button></form></li>';
                        } else {
                            $btn .= '<li><form method="POST" action="' . route('ppic.mixing.start', $pi->id) . '" style="display:inline"><input type="hidden" name="_token" value="' . $csrf . '"><button type="submit" class="btn btn-link" style="padding:3px 20px;border:none;display:block;width:100%;text-align:left;"><i class="fa fa-forward"></i> Lanjutkan Proses</button></form></li>';
                        }
                    } elseif ($mixingStatus === 'revisi') {
                        $btn .= '<li><form method="POST" action="' . route('ppic.mixing.lanjut-perbaikan', $pi->id) . '" style="display:inline"><input type="hidden" name="_token" value="' . $csrf . '"><button type="submit" class="btn btn-link" style="padding:3px 20px;border:none;display:block;width:100%;text-align:left;"><i class="fa fa-play"></i> Mulai Perbaikan</button></form></li>';
                    } elseif ($mixingStatus === 'diterima') {
                        if (!$pi->mixing_berat_ruahan_aktual) {
                            $batchNo = e($pi->batch_no);
                            $produk = e(($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-'));
                            $exp = $pi->expired_date ? date('m/y', strtotime($pi->expired_date)) : '-';
                            $btn .= '<li><a href="#" class="kirim-ruahan-btn" data-item-id="' . $pi->id . '" data-batch="' . $batchNo . '" data-produk="' . $produk . '" data-expired="' . $exp . '"><i class="fa fa-arrow-right"></i> Kirim ke Gudang Ruahan</a></li>';
                        } else {
                            $btn .= '<li class="disabled"><a href="#" style="color:#999;"><i class="fa fa-check"></i> Sudah Kirim</a></li>';
                        }
                    }
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->filterColumn('produk', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('prod.name', 'like', "%{$keyword}%")
                          ->orWhere('b.brand_name', 'like', "%{$keyword}%")
                          ->orWhere('f.formula_no', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('batch_produksi', function($query, $keyword) {
                    $query->where('pi.batch_no', 'like', "%{$keyword}%");
                })
                ->rawColumns(['batch_produksi', 'produk', 'waktu_pengerjaan', 'status_mixing', 'action'])
                ->make(true);
        }

        $statusFilter = $request->get('status', 'all');

        $baseQuery = ProductionItem::whereHas('penimbangan', fn ($q) => $q->where('status_qc', 'release'));

        $statusCounts = [
            'all'       => (clone $baseQuery)->count(),
            'draft'     => (clone $baseQuery)->where(function($q) {
                $q->whereDoesntHave('mixing')
                  ->orWhereHas('mixing', fn($sq) => $sq->where('status', 'draft'));
            })->count(),
            'proses'    => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'proses'))->count(),
            'pending'   => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'pending'))->count(),
            'check_qc'  => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'check_qc'))->count(),
            'revisi'    => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'revisi'))->count(),
            'diterima'  => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'diterima'))->count(),
            'ditolak'   => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'ditolak'))->count(),
        ];

        $page = 'PPIC - Mixing';
        return view('pages.admin.ppic.mixing.index', compact('page', 'statusCounts', 'statusFilter'));
    }

    public function show(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        abort_if($item->penimbangan?->status_qc !== 'release', 404);

        $this->loadCheckRelations($item);

        $item->load([
            'production.machine',
            'machine',
            'penimbangan.items.operator',
            'mixing.operator',
            'mixing.bahanBaku.ingredientMaster',
            'mixing.bahanBaku.checkDetail',
            'mixing.procedureTracking.procedure',
            'mixing.tambahanBahanBaku.ingredientMaster',
            'mixing.tambahanProsedur',
            'mixing.catatan.creator',
            'mixing.qc.items.viscoSamples',
        ]);

        $mixing = $item->mixing;

        $prod = $item->production;
        $check = $this->resolveCheck($item);
        $poItem = $check?->poItem;
        $formula = $prod?->formula ?? $check?->formula;
        $product = $prod?->product ?? $poItem?->product;
        $uom = $check?->uom?->symbol ?? $prod?->uom?->symbol ?? 'gr';

        if ($mixing && $formula && $mixing->bahanBaku()->doesntExist()) {
            foreach ($formula->details as $fd) {
                $cd = $check?->details?->firstWhere('formula_detail_id', $fd->id);
                MixingBahanBaku::create([
                    'mixing_id'            => $mixing->id,
                    'check_detail_id'      => $cd?->id,
                    'ingredient_master_id' => $fd->ingredient_master_id,
                    'is_checked'           => false,
                ]);
            }
            $mixing->load('bahanBaku.ingredientMaster', 'bahanBaku.checkDetail');
        }

        // Self-heal: pastikan tracking prosedur ada untuk setiap prosedur formula
        if ($mixing && $formula && in_array($mixing->status, ['proses', 'pending', 'revisi', 'check_qc'])) {
            $existingTrackIds = $mixing->procedureTracking->pluck('procedure_id')->all();
            $missingTrackIds = $formula->procedures->pluck('id')->diff($existingTrackIds);
            if ($missingTrackIds->isNotEmpty()) {
                foreach ($missingTrackIds as $procId) {
                    MixingProcedureTracking::create([
                        'mixing_id'    => $mixing->id,
                        'procedure_id' => $procId,
                        'is_done'      => false,
                    ]);
                }
                $mixing->load('procedureTracking.procedure');
            }
        }

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        // Map formula procedures + tracking
        $procedures = collect();
        if ($formula) {
            $procedures = $formula->procedures
                ->filter(fn($p) => stripos($p->description, 'pengecekan') === false)
                ->map(function ($proc) use ($mixing) {
                $tracking = null;
                if ($mixing) {
                    $tracking = $mixing->procedureTracking->firstWhere('procedure_id', $proc->id);
                }
                return (object) [
                    'id'          => $proc->id,
                    'step_no'     => $proc->step_no,
                    'phase'       => $proc->phase,
                    'description' => $proc->description,
                    'procedure_status' => $tracking?->procedure_status ?? (($tracking?->is_done ?? false) ? 'done' : 'pending'),
                    'temp'        => $tracking?->temp,
                    'waktu'       => $tracking?->waktu,
                    'speed'       => $tracking?->speed,
                    'is_done'     => $tracking?->is_done ?? false,
                    'done_at'     => $tracking?->done_at,
                    'tracking_id' => $tracking?->id,
                ];
            });
        }

        // Map formula details + penimbangan data (1 baris per batch penimbangan)
        $formulaDetails = collect();
        if ($formula) {
            $penimbanganItems = $item->penimbanganItems ?? collect();

            $formulaDetails = $formula->details->flatMap(function ($fd) use ($penimbanganItems, $check, $mixing) {
                $cd = $check?->details?->firstWhere('formula_detail_id', $fd->id);
                $checkDetailId = $cd?->id;

                $bbMixing = $mixing?->bahanBaku->first(fn($bb) => $checkDetailId !== null
                    ? $bb->check_detail_id === $checkDetailId
                    : $bb->ingredient_master_id === $fd->ingredient_master_id);
                $isChecked = $bbMixing?->is_checked ?? false;

                $penimbangans = $penimbanganItems->where('ingredient_master_id', $fd->ingredient_master_id);

                if ($penimbangans->isNotEmpty()) {
                    return $penimbangans->map(function ($p) use ($fd, $checkDetailId, $isChecked) {
                        return (object) [
                            'id'             => $fd->id,
                            'ingredient_master_id' => $fd->ingredient_master_id,
                            'check_detail_id' => $checkDetailId,
                            'phase'          => $fd->phase,
                            'nama_bahan'     => $fd->ingredientMaster?->name ?? '-',
                            'persentase'     => $fd->percentage,
                            'batch_no'       => $p->batch_no ?? '-',
                            'qty_dibutuhkan' => $p->qty_required ?? 0,
                            'qty_ditimbang'  => $p->qty_actual ?? 0,
                            'is_checked'     => $isChecked,
                        ];
                    });
                }

                return collect([(object) [
                    'id'             => $fd->id,
                    'ingredient_master_id' => $fd->ingredient_master_id,
                    'check_detail_id' => $checkDetailId,
                    'phase'          => $fd->phase,
                    'nama_bahan'     => $fd->ingredientMaster?->name ?? '-',
                    'persentase'     => $fd->percentage,
                    'batch_no'       => '-',
                    'qty_dibutuhkan' => round(((float) $fd->percentage / 100) * (float) ($check?->total_produksi ?? 0), 3),
                    'qty_ditimbang'  => 0,
                    'is_checked'     => $isChecked,
                ]]);
            });
        }

        $qcHistory = $mixing ? $mixing->qcRecords()->with('items')->get() : collect();

        $today = now()->toDateString();
        $availableAdditionalStocks = Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where('qty_available', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', $today);
            })
            ->with(['ingredientTechnical.ingredientMaster', 'uom', 'originalUom', 'convertedUom'])
            ->orderBy('qty_available', 'asc')
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('date_in', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $page = 'PPIC - Mixing Detail';
        return view('pages.admin.ppic.mixing.detail', compact(
            'page', 'item', 'mixing', 'prod', 'check', 'poItem', 'formula', 'product', 'uom', 'fmt',
            'procedures', 'formulaDetails', 'availableAdditionalStocks', 'qcHistory'
        ));
    }

    public function edit(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        abort_if($item->penimbangan?->status_qc !== 'release', 404);

        $this->loadCheckRelations($item);

        $item->load([
            'production.machine',
            'machine',
            'penimbangan.items.operator',
            'mixing.operator',
            'mixing.bahanBaku.ingredientMaster',
            'mixing.bahanBaku.checkDetail',
            'mixing.procedureTracking.procedure',
            'mixing.tambahanBahanBaku.ingredientMaster',
            'mixing.tambahanProsedur',
            'mixing.catatan.creator',
            'mixing.qc.items.viscoSamples',
        ]);

        $mixing = $item->mixing;

        $prod = $item->production;
        $check = $this->resolveCheck($item);
        $poItem = $check?->poItem;
        $formula = $prod?->formula ?? $check?->formula;
        $product = $prod?->product ?? $poItem?->product;
        $uom = $check?->uom?->symbol ?? $prod?->uom?->symbol ?? 'gr';

        if ($mixing && $formula && $mixing->bahanBaku()->doesntExist()) {
            foreach ($formula->details as $fd) {
                $cd = $check?->details?->firstWhere('formula_detail_id', $fd->id);
                MixingBahanBaku::create([
                    'mixing_id'            => $mixing->id,
                    'check_detail_id'      => $cd?->id,
                    'ingredient_master_id' => $fd->ingredient_master_id,
                    'is_checked'           => false,
                ]);
            }
            $mixing->load('bahanBaku.ingredientMaster', 'bahanBaku.checkDetail');
        }

        // Self-heal: pastikan tracking prosedur ada untuk setiap prosedur formula
        if ($mixing && $formula && in_array($mixing->status, ['proses', 'pending', 'revisi', 'check_qc'])) {
            $existingTrackIds = $mixing->procedureTracking->pluck('procedure_id')->all();
            $missingTrackIds = $formula->procedures->pluck('id')->diff($existingTrackIds);
            if ($missingTrackIds->isNotEmpty()) {
                foreach ($missingTrackIds as $procId) {
                    MixingProcedureTracking::create([
                        'mixing_id'    => $mixing->id,
                        'procedure_id' => $procId,
                        'is_done'      => false,
                    ]);
                }
                $mixing->load('procedureTracking.procedure');
            }
        }

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        // Map formula procedures + tracking
        $procedures = collect();
        if ($formula) {
            $procedures = $formula->procedures
                ->filter(fn($p) => stripos($p->description, 'pengecekan') === false)
                ->map(function ($proc) use ($mixing) {
                $tracking = null;
                if ($mixing) {
                    $tracking = $mixing->procedureTracking->firstWhere('procedure_id', $proc->id);
                }
                return (object) [
                    'id'          => $proc->id,
                    'step_no'     => $proc->step_no,
                    'phase'       => $proc->phase,
                    'description' => $proc->description,
                    'procedure_status' => $tracking?->procedure_status ?? (($tracking?->is_done ?? false) ? 'done' : 'pending'),
                    'temp'        => $tracking?->temp,
                    'waktu'       => $tracking?->waktu,
                    'speed'       => $tracking?->speed,
                    'is_done'     => $tracking?->is_done ?? false,
                    'done_at'     => $tracking?->done_at,
                    'tracking_id' => $tracking?->id,
                ];
            });
        }

        // Map formula details + penimbangan data (1 baris per batch penimbangan)
        $formulaDetails = collect();
        if ($formula) {
            $penimbanganItems = $item->penimbanganItems ?? collect();

            $formulaDetails = $formula->details->flatMap(function ($fd) use ($penimbanganItems, $check, $mixing) {
                $cd = $check?->details?->firstWhere('formula_detail_id', $fd->id);
                $checkDetailId = $cd?->id;

                $bbMixing = $mixing?->bahanBaku->first(fn($bb) => $checkDetailId !== null
                    ? $bb->check_detail_id === $checkDetailId
                    : $bb->ingredient_master_id === $fd->ingredient_master_id);
                $isChecked = $bbMixing?->is_checked ?? false;

                $penimbangans = $penimbanganItems->where('ingredient_master_id', $fd->ingredient_master_id);

                if ($penimbangans->isNotEmpty()) {
                    return $penimbangans->map(function ($p) use ($fd, $checkDetailId, $isChecked) {
                        return (object) [
                            'id'             => $fd->id,
                            'ingredient_master_id' => $fd->ingredient_master_id,
                            'check_detail_id' => $checkDetailId,
                            'phase'          => $fd->phase,
                            'nama_bahan'     => $fd->ingredientMaster?->name ?? '-',
                            'persentase'     => $fd->percentage,
                            'batch_no'       => $p->batch_no ?? '-',
                            'qty_dibutuhkan' => $p->qty_required ?? 0,
                            'qty_ditimbang'  => $p->qty_actual ?? 0,
                            'is_checked'     => $isChecked,
                        ];
                    });
                }

                return collect([(object) [
                    'id'             => $fd->id,
                    'ingredient_master_id' => $fd->ingredient_master_id,
                    'check_detail_id' => $checkDetailId,
                    'phase'          => $fd->phase,
                    'nama_bahan'     => $fd->ingredientMaster?->name ?? '-',
                    'persentase'     => $fd->percentage,
                    'batch_no'       => '-',
                    'qty_dibutuhkan' => round(((float) $fd->percentage / 100) * (float) ($check?->total_produksi ?? 0), 3),
                    'qty_ditimbang'  => 0,
                    'is_checked'     => $isChecked,
                ]]);
            });
        }

        $qcHistory = $mixing ? $mixing->qcRecords()->with('items')->get() : collect();

        $today = now()->toDateString();
        $availableAdditionalStocks = Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where('qty_available', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', $today);
            })
            ->with(['ingredientTechnical.ingredientMaster', 'uom', 'originalUom', 'convertedUom'])
            ->orderBy('qty_available', 'asc')
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('date_in', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $page = 'PPIC - Mixing Edit';
        return view('pages.admin.ppic.mixing.detail', compact(
            'page', 'item', 'mixing', 'prod', 'check', 'poItem', 'formula', 'product', 'uom', 'fmt',
            'procedures', 'formulaDetails', 'availableAdditionalStocks', 'qcHistory'
        ));
    }

    public function detail(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        abort_if($item->penimbangan?->status_qc !== 'release', 404);
        $this->loadCheckRelations($item);

        $item->load([
            'production.machine',
            'machine',
            'penimbangan.items.operator',
            'mixing.operator',
            'mixing.bahanBaku.ingredientMaster',
            'mixing.bahanBaku.checkDetail',
            'mixing.procedureTracking.procedure',
            'mixing.tambahanBahanBaku.ingredientMaster',
            'mixing.tambahanProsedur',
            'mixing.catatan.creator',
            'mixing.qc.items.viscoSamples',
        ]);

        $mixing = $item->mixing;

        $prod = $item->production;
        $check = $this->resolveCheck($item);
        $poItem = $check?->poItem;
        $formula = $prod?->formula ?? $check?->formula;
        $product = $prod?->product ?? $poItem?->product;
        $uom = $check?->uom?->symbol ?? $prod?->uom?->symbol ?? 'gr';

        if ($mixing && $formula && $mixing->bahanBaku()->doesntExist()) {
            foreach ($formula->details as $fd) {
                $cd = $check?->details?->firstWhere('formula_detail_id', $fd->id);
                MixingBahanBaku::create([
                    'mixing_id'            => $mixing->id,
                    'check_detail_id'      => $cd?->id,
                    'ingredient_master_id' => $fd->ingredient_master_id,
                    'is_checked'           => false,
                ]);
            }
            $mixing->load('bahanBaku.ingredientMaster', 'bahanBaku.checkDetail');
        }

        // Self-heal: pastikan tracking prosedur ada untuk setiap prosedur formula
        if ($mixing && $formula && in_array($mixing->status, ['proses', 'pending', 'revisi', 'check_qc'])) {
            $existingTrackIds = $mixing->procedureTracking->pluck('procedure_id')->all();
            $missingTrackIds = $formula->procedures->pluck('id')->diff($existingTrackIds);
            if ($missingTrackIds->isNotEmpty()) {
                foreach ($missingTrackIds as $procId) {
                    MixingProcedureTracking::create([
                        'mixing_id'    => $mixing->id,
                        'procedure_id' => $procId,
                        'is_done'      => false,
                    ]);
                }
                $mixing->load('procedureTracking.procedure');
            }
        }

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) {
                return number_format($v, 0, ',', '.');
            }
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $procedures = collect();
        if ($formula) {
            $procedures = $formula->procedures
                ->filter(fn($p) => stripos($p->description, 'pengecekan') === false)
                ->map(function ($proc) use ($mixing) {
                $tracking = $mixing?->procedureTracking->firstWhere('procedure_id', $proc->id);
                return (object) [
                    'id'          => $proc->id,
                    'step_no'     => $proc->step_no,
                    'phase'       => $proc->phase,
                    'description' => $proc->description,
                    'procedure_status' => $tracking?->procedure_status ?? (($tracking?->is_done ?? false) ? 'done' : 'pending'),
                    'temp'        => $tracking?->temp,
                    'waktu'       => $tracking?->waktu,
                    'speed'       => $tracking?->speed,
                    'is_done'     => $tracking?->is_done ?? false,
                    'done_at'     => $tracking?->done_at,
                ];
            });
        }

        // Map formula details + penimbangan data (1 baris per batch penimbangan)
        $formulaDetails = collect();
        if ($formula) {
            $penimbanganItems = $item->penimbanganItems ?? collect();

            $formulaDetails = $formula->details->flatMap(function ($fd) use ($penimbanganItems, $check, $mixing) {
                $cd = $check?->details?->firstWhere('formula_detail_id', $fd->id);
                $checkDetailId = $cd?->id;

                $bbMixing = $mixing?->bahanBaku->first(fn($bb) => $checkDetailId !== null
                    ? $bb->check_detail_id === $checkDetailId
                    : $bb->ingredient_master_id === $fd->ingredient_master_id);
                $isChecked = $bbMixing?->is_checked ?? false;

                $penimbangans = $penimbanganItems->where('ingredient_master_id', $fd->ingredient_master_id);

                if ($penimbangans->isNotEmpty()) {
                    return $penimbangans->map(function ($p) use ($fd, $checkDetailId, $isChecked) {
                        return (object) [
                            'id'             => $fd->id,
                            'ingredient_master_id' => $fd->ingredient_master_id,
                            'check_detail_id' => $checkDetailId,
                            'phase'          => $fd->phase,
                            'nama_bahan'     => $fd->ingredientMaster?->name ?? '-',
                            'persentase'     => $fd->percentage,
                            'batch_no'       => $p->batch_no ?? '-',
                            'qty_dibutuhkan' => $p->qty_required ?? 0,
                            'qty_ditimbang'  => $p->qty_actual ?? 0,
                            'is_checked'     => $isChecked,
                        ];
                    });
                }

                return collect([(object) [
                    'id'             => $fd->id,
                    'ingredient_master_id' => $fd->ingredient_master_id,
                    'check_detail_id' => $checkDetailId,
                    'phase'          => $fd->phase,
                    'nama_bahan'     => $fd->ingredientMaster?->name ?? '-',
                    'persentase'     => $fd->percentage,
                    'batch_no'       => '-',
                    'qty_dibutuhkan' => round(((float) $fd->percentage / 100) * (float) ($check?->total_produksi ?? 0), 3),
                    'qty_ditimbang'  => 0,
                    'is_checked'     => $isChecked,
                ]]);
            });
        }

        $qcHistory = $mixing ? $mixing->qcRecords()->with('items')->get() : collect();

        $page = 'PPIC - Mixing Detail';
        return view('pages.admin.ppic.mixing.detail_readonly', compact(
            'page', 'item', 'mixing', 'prod', 'check', 'poItem', 'formula', 'product', 'uom', 'fmt',
            'procedures', 'formulaDetails', 'qcHistory'
        ));
    }

    public function start(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
        abort_if($item->penimbangan?->status_qc !== 'release', 403);

        if ($item->mixing) {
            if ($item->mixing->status === 'pending') {
                $item->mixing->update(['status' => 'proses']);
                OperationActivity::create([
                    'context_type' => Mixing::class,
                    'context_id'   => $item->mixing->id,
                    'activity'     => 'RESUME',
                    'note'         => 'Lanjutkan Proses',
                    'created_by'   => Auth::id(),
                    'started_at'   => now(),
                ]);
                return redirect()->route('ppic.mixing.show', $item->id)
                    ->with('success', 'Mixing dilanjutkan kembali.');
            }
            return redirect()->route('ppic.mixing.show', $item->id)
                ->with('info', 'Mixing sudah dimulai sebelumnya.');
        }

        $item->load('production.check.formula.details', 'production.check.details', 'production.poItems.check.formula.details', 'production.poItems.check.details');

        $mixing = Mixing::create([
            'production_item_id' => $item->id,
            'operator_id'        => Auth::id(),
            'status'             => 'proses',
            'started_at'         => now(),
        ]);

        // Auto-populate bahan baku from formula details
        $check = $this->resolveCheck($item);
        $formula = $item->production?->formula ?? $check?->formula;
        if ($formula) {
            foreach ($formula->details as $fd) {
                $cd = $check->details->firstWhere('formula_detail_id', $fd->id);
                MixingBahanBaku::create([
                    'mixing_id'            => $mixing->id,
                    'check_detail_id'      => $cd?->id,
                    'ingredient_master_id' => $fd->ingredient_master_id,
                    'is_checked'           => false,
                ]);
            }
        }

        // Auto-populate procedure tracking
        if ($formula) {
            foreach ($formula->procedures as $proc) {
                MixingProcedureTracking::create([
                    'mixing_id'    => $mixing->id,
                    'procedure_id' => $proc->id,
                    'is_done'      => false,
                ]);
            }
        }

        OperationActivity::create([
            'context_type' => Mixing::class,
            'context_id'   => $mixing->id,
            'activity'     => 'START',
            'note'         => 'Mulai Proses',
            'created_by'   => Auth::id(),
            'started_at'   => now(),
        ]);

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Mixing dimulai.');
    }

    public function checkBahanBaku(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);

        $request->validate([
            'bahan_baku_id' => 'required|exists:t_mixing_bahan_baku,id',
            'is_checked'    => 'nullable|in:0,1',
        ]);

        $bb = $mixing->bahanBaku()->whereKey($request->bahan_baku_id)->firstOrFail();
        $isChecked = $request->has('is_checked')
            ? ((int) $request->input('is_checked') === 1)
            : !$bb->is_checked;

        $bb->update([
            'is_checked' => $isChecked,
            'checked_at' => $isChecked ? now() : null,
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success'     => true,
                'is_checked'  => $isChecked,
                'checked_at'  => $isChecked ? now()->toDateTimeString() : null,
                'check_detail_id' => $bb->check_detail_id,
                'message'     => 'Status pengecekan bahan baku diperbarui.',
            ]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Status pengecekan bahan baku diperbarui.');
    }

    public function trackProcedure(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);

        if ($request->has('tracking_id')) {
            $request->validate([
                'tracking_id'       => 'required|exists:t_mixing_procedure_tracking,id',
                'procedure_status'  => 'required|in:pending,in_progress,done',
                'temp'              => 'nullable|numeric|min:0',
                'waktu'             => 'nullable|numeric|min:0',
                'speed'             => 'nullable|numeric|min:0',
            ]);

            $tracking = $mixing->procedureTracking()->whereKey($request->tracking_id)->firstOrFail();
            $status = $request->input('procedure_status');
            $isDone = $status === 'done';

            $tracking->update([
                'procedure_status' => $status,
                'temp'             => $request->input('temp'),
                'waktu'            => $request->input('waktu'),
                'speed'            => $request->input('speed'),
                'is_done'          => $isDone,
                'done_at'          => $isDone ? now() : null,
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success'          => true,
                    'procedure_status' => $status,
                    'is_done'          => $isDone,
                    'temp'             => $tracking->temp,
                    'waktu'            => $tracking->waktu,
                    'speed'            => $tracking->speed,
                    'done_at'          => $isDone ? now()->toDateTimeString() : null,
                ]);
            }

            return redirect()->route('ppic.mixing.show', $item->id)
                ->with('success', 'Status prosedur diperbarui.');
        }

        $request->validate([
            'done_ids'   => 'nullable|array',
            'done_ids.*' => 'exists:t_mixing_procedure_tracking,id',
        ]);

        $mixing->procedureTracking()->update(['is_done' => false, 'done_at' => null]);

        if ($request->filled('done_ids')) {
            MixingProcedureTracking::whereIn('id', $request->done_ids)
                ->update(['is_done' => true, 'done_at' => now()]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Status prosedur diperbarui.');
    }

    public function tambahBahanBaku(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);

        $request->validate([
            'tambahan_bahan_baku_id' => 'nullable|exists:t_mixing_tambahan_bahan_baku,id',
            'stock_id'              => 'required|exists:t_stock,id',
            'percentage'           => 'nullable|numeric|min:0',
            'qty_added'            => 'nullable|numeric|min:0',
        ]);

        $stock = Stock::whereKey($request->stock_id)
            ->where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where('qty_available', '>', 0)
            ->with('ingredientTechnical.ingredientMaster')
            ->firstOrFail();

        $ingredientMasterId = $stock->ingredientTechnical?->ingredient_master_id;
        abort_if(!$ingredientMasterId, 422, 'Bahan baku pada batch terpilih tidak valid.');

        $payload = [
            'stock_id'            => $stock->id,
            'ingredient_master_id' => $ingredientMasterId,
            'batch_no'             => $stock->batch_number,
            'percentage'           => $request->percentage ?? 0,
            'qty_added'            => $request->qty_added ?? 0,
        ];

        $savedTambahan = null;
        $message = 'Bahan baku tambahan disimpan.';
        $isUpdate = false;

        if ($request->filled('tambahan_bahan_baku_id')) {
            $tambahan = $mixing->tambahanBahanBaku()->whereKey($request->tambahan_bahan_baku_id)->firstOrFail();
            $tambahan->update($payload);
            $savedTambahan = $tambahan->fresh(['ingredientMaster', 'stock']);
            $message = 'Bahan baku tambahan berhasil diperbarui.';
            $isUpdate = true;
        } else {
            $savedTambahan = MixingTambahanBahanBaku::create([
                'mixing_id'            => $mixing->id,
                ...$payload,
            ])->fresh(['ingredientMaster', 'stock']);
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'mode'    => $isUpdate ? 'update' : 'create',
                'item'    => [
                    'id'               => $savedTambahan->id,
                    'stock_id'         => $savedTambahan->stock_id,
                    'ingredient_name'  => $savedTambahan->ingredientMaster?->name ?? '-',
                    'batch_no'         => $savedTambahan->batch_no ?? '-',
                    'percentage'       => (float) $savedTambahan->percentage,
                    'percentage_text'  => $this->formatPercentage((float) $savedTambahan->percentage),
                    'qty_added'        => (float) $savedTambahan->qty_added,
                    'qty_added_text'   => $this->formatQty((float) $savedTambahan->qty_added),
                ],
            ]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', $message);
    }

    public function hapusBahanBaku(ProductionItem $item, MixingTambahanBahanBaku $tambahanBahanBaku)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);
        abort_if($tambahanBahanBaku->mixing_id !== $mixing->id, 404);

        $tambahanBahanBaku->delete();

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Bahan baku tambahan berhasil dihapus.');
    }

    private function formatQty(float $value): string
    {
        if ($value == (int) $value) {
            return number_format($value, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }

    private function formatPercentage(float $value): string
    {
        if ($value == (int) $value) {
            return number_format($value, 0, ',', '.') . '%';
        }

        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',') . '%';
    }

    public function tambahProsedur(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);

        $request->validate([
            'tambahan_prosedur_id' => 'nullable|exists:t_mixing_tambahan_prosedur,id',
            'type'              => 'required|in:tambah,perbaiki',
            'original_procedure_id' => 'nullable|exists:t_formula_procedure,id',
            'step_no'           => 'required|integer|min:1',
            'description'       => 'required|string',
            'temp'              => 'nullable|numeric|min:0',
            'waktu'             => 'nullable|numeric|min:0',
            'speed'             => 'nullable|numeric|min:0',
        ]);

        $savedProcedure = null;
        $message = '';
        $isUpdate = false;

        if ($request->filled('tambahan_prosedur_id')) {
            $tambahanProsedur = $mixing->tambahanProsedur()->whereKey($request->tambahan_prosedur_id)->firstOrFail();
            $tambahanProsedur->update([
                'type'                 => $request->type,
                'step_no'              => $request->step_no,
                'description'          => $request->description,
                'temp'                 => $request->temp,
                'waktu'                => $request->waktu,
                'speed'                => $request->speed,
            ]);
            $savedProcedure = $tambahanProsedur->fresh();
            $message = 'Prosedur berhasil diperbarui.';
            $isUpdate = true;
        } else {
            $savedProcedure = MixingTambahanProsedur::create([
                'mixing_id'            => $mixing->id,
                'original_procedure_id' => $request->original_procedure_id,
                'type'                 => $request->type,
                'step_no'              => $request->step_no,
                'description'          => $request->description,
                'temp'                 => $request->temp,
                'waktu'                => $request->waktu,
                'speed'                => $request->speed,
            ]);
            $message = 'Prosedur ' . ($request->type === 'tambah' ? 'ditambahkan' : 'diperbaiki') . '.';
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'mode'    => $isUpdate ? 'update' : 'create',
                'item'    => [
                    'id' => $savedProcedure->id,
                    'type' => $savedProcedure->type,
                    'type_text' => $savedProcedure->type === 'tambah' ? 'Tambah' : 'Perbaiki',
                    'step_no' => $savedProcedure->step_no,
                    'description' => $savedProcedure->description,
                    'temp' => $savedProcedure->temp,
                    'temp_text' => $savedProcedure->temp !== null ? $this->formatQty((float) $savedProcedure->temp) : '-',
                    'waktu' => $savedProcedure->waktu,
                    'waktu_text' => $savedProcedure->waktu !== null ? $this->formatQty((float) $savedProcedure->waktu) : '-',
                    'speed' => $savedProcedure->speed,
                    'speed_text' => $savedProcedure->speed !== null ? $this->formatQty((float) $savedProcedure->speed) : '-',
                ],
            ]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', $message);
    }

    public function hapusProsedur(ProductionItem $item, MixingTambahanProsedur $tambahanProsedur)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);
        abort_if($tambahanProsedur->mixing_id !== $mixing->id, 404);

        $tambahanProsedur->delete();

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Prosedur berhasil dihapus.',
            ]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Prosedur berhasil dihapus.');
    }

    public function simpanCatatan(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);

        $request->validate([
            'catatan_id' => 'nullable|exists:t_mixing_catatan,id',
            'note' => 'nullable|string',
        ]);

        $catatan = null;
        $removedId = null;
        $message = 'Catatan dikosongkan.';

        if ($request->filled('catatan_id')) {
            $catatan = $mixing->catatan()->whereKey($request->catatan_id)->firstOrFail();
            if (!$request->filled('note')) {
                $removedId = $catatan->id;
                $catatan->delete();
                $catatan = null;
                $message = 'Catatan dihapus.';
            } else {
                $catatan->update([
                    'note' => $request->note,
                ]);
                $message = 'Catatan berhasil diperbarui.';
            }
        } elseif ($request->filled('note')) {
            $catatan = MixingCatatan::create([
                'mixing_id' => $mixing->id,
                'note'      => $request->note,
                'created_by' => Auth::id(),
            ]);
            $message = 'Catatan disimpan.';
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'item'    => $catatan ? [
                    'id'           => $catatan->id,
                    'note'         => $catatan->note,
                    'created_at'   => $catatan->created_at->format('d/m/Y H:i'),
                    'creator_name' => $catatan->creator->name ?? '-',
                ] : null,
                'removed_id' => $removedId,
            ]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', $message);
    }

    public function hapusCatatan(ProductionItem $item, MixingCatatan $catatan)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);
        abort_if($catatan->mixing_id !== $mixing->id, 404);

        $catatan->delete();

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Catatan berhasil dihapus.',
            ]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Catatan berhasil dihapus.');
    }

    public function simpanProses(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);

        $request->validate([
            'temp'  => 'nullable|numeric|min:0',
            'waktu' => 'nullable|numeric|min:0',
            'speed' => 'nullable|numeric|min:0',
        ]);

        $mixing->update($request->only(['temp', 'waktu', 'speed']));

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'temp'    => $mixing->temp,
                'waktu'   => $mixing->waktu,
                'speed'   => $mixing->speed,
            ]);
        }

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Data proses mixing disimpan.');
    }

    public function advanceStep(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing || !in_array($mixing->status, ['proses', 'pending', 'revisi', 'check_qc']), 404);

        $request->validate(['step' => 'required|integer|in:1,2,3']);

        $targetStep = (int) $request->step;

        // Validasi maju step
        if ($targetStep > $mixing->step) {
            if ($targetStep === 2) {
                // Step 1 → 2: semua bahan baku harus Sudah Diterima
                $belumCek = $mixing->bahanBaku()->where('is_checked', false)->count();
                if ($belumCek > 0) {
                    return redirect()->back()
                        ->with('error', 'Semua bahan baku harus berstatus "Sudah Diterima" sebelum lanjut ke Step 2.');
                }
            }
            if ($targetStep === 3) {
                // Step 2 → 3: semua prosedur harus Sudah Dikerjakan
                $belumSelesai = $mixing->procedureTracking()
                    ->whereHas('procedure', fn($q) => $q->where('description', 'not like', '%pengecekan%'))
                    ->where('procedure_status', '!=', 'done')
                    ->count();
                if ($belumSelesai > 0) {
                    return redirect()->back()
                        ->with('error', 'Semua prosedur harus berstatus Sudah Dikerjakan sebelum lanjut ke Step 3.');
                }
            }
        }

        $mixing->update(['step' => $targetStep]);

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Berpindah ke step ' . $targetStep . '.');
    }

    public function pending(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing || !in_array($mixing->status, ['proses', 'revisi']), 404);

        $request->validate([
            'note' => 'required|string|max:500',
        ]);

        $mixing->update(['status' => 'pending']);

        OperationActivity::create([
            'context_type' => Mixing::class,
            'context_id'   => $mixing->id,
            'activity'     => 'PENDING',
            'note'         => $request->note,
            'created_by'   => Auth::id(),
            'started_at'   => now(),
        ]);

        return redirect()->route('ppic.mixing.edit', $item->id)
            ->with('success', 'Mixing di-pending.');
    }

    public function selesai(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing || !in_array($mixing->status, ['proses', 'revisi']) || $mixing->step < 3, 404);

        $request->validate([
            'catatan_id' => 'nullable|exists:t_mixing_catatan,id',
            'note' => 'nullable|string',
        ]);

        $catatan = $request->filled('catatan_id')
            ? $mixing->catatan()->whereKey($request->catatan_id)->first()
            : null;

        if ($catatan) {
            if ($request->filled('note')) {
                $catatan->update(['note' => $request->note]);
            } else {
                $catatan->delete();
            }
        } elseif ($request->filled('note')) {
            MixingCatatan::create([
                'mixing_id' => $mixing->id,
                'note'      => $request->note,
                'created_by' => Auth::id(),
            ]);
        }

        $now = now();

        $mixing->update([
            'status'        => 'check_qc',
            'completed_at'  => $now,
            'durasi_menit'  => $this->hitungDurasiMixing($mixing),
        ]);

        OperationActivity::create([
            'context_type' => Mixing::class,
            'context_id'   => $mixing->id,
            'activity'     => 'FINISH',
            'note'         => 'Selesaikan Proses',
            'created_by'   => Auth::id(),
            'started_at'   => $now,
            'ended_at'     => $now,
        ]);

        return redirect()->route('ppic.mixing.show', $item->id)
            ->with('success', 'Proses mixing selesai. Menunggu pengecekan QC. Data masih dapat dikoreksi.');
    }

    public function kirimGudangRuahan(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing || $mixing->status !== 'diterima', 404);
        abort_if($mixing->berat_ruahan_aktual, 404);

        $raw = str_replace('.', '', $request->berat_ruahan_aktual);
        $raw = str_replace(',', '.', $raw);
        $request->merge(['berat_ruahan_aktual' => $raw]);

        $request->validate([
            'berat_ruahan_aktual' => 'required|numeric|min:0.001',
            'date_in'             => 'nullable|date',
            'uom_id'              => 'required|exists:m_uom,id',
            'note'                => 'nullable|string|max:500',
        ]);

        $berat = (float) $raw;

        $prod = $item->production;
        $selectedUom = \App\Models\Uom::find($request->uom_id);
        $grUom = \App\Models\Uom::where('symbol', 'gr')->first() ?? \App\Models\Uom::find(3);

        // Conversion factor to grams based on UOM symbol
        $factor = match (true) {
            stripos($selectedUom?->symbol ?? '', 'kg') !== false  => 1000,
            stripos($selectedUom?->symbol ?? '', 'kilogram') !== false => 1000,
            stripos($selectedUom?->symbol ?? '', 'ton') !== false => 1000000,
            stripos($selectedUom?->symbol ?? '', 'lb') !== false  => 453.592,
            stripos($selectedUom?->symbol ?? '', 'ounce') !== false => 28.3495,
            default => 1,
        };
        $convertedQty = $berat * $factor;

        // Get formula specification for form_types
        $formTypes = null;
        if ($prod?->formula_id) {
            $spec = \App\Models\FormulaSpecification::where('formula_id', $prod->formula_id)->first();
            $formTypes = $spec?->form_types;
        }

        // Get PO reference
        $poReference = null;
        if ($prod?->purchaseOrder) {
            $poReference = $prod->purchaseOrder->po_number;
        }

        DB::transaction(function () use ($request, $mixing, $item, $prod, $berat, $selectedUom, $grUom, $convertedQty, $formTypes, $poReference) {
            $mixing->update(['berat_ruahan_aktual' => $berat]);

            $warehouse = \App\Models\Warehouse::firstOrCreate(
                ['type' => 'Gudang Ruahan'],
                [
                    'wh_name'  => 'Gudang Ruahan',
                    'code_wh'  => 'GD-RUAH',
                    'type'     => 'Gudang Ruahan',
                    'location' => 'Plant',
                ]
            );

            $stock = \App\Models\Stock::create([
                'batch_number'        => $item->batch_no,
                'item_type'           => 'ProductionItem',
                'item_id'             => $item->id,
                'supplier_id'         => null,
                'warehouse_id'        => $warehouse->id,
                'warehouses_category' => 'Gudang Ruahan',
                'item_category'       => $formTypes,
                'uom_id'              => $grUom->id,
                'original_uom_id'     => $selectedUom->id,
                'original_qty'        => $berat,
                'converted_uom_id'    => $grUom->id,
                'converted_qty'       => $convertedQty,
                'date_in'             => $request->date_in ?? now()->toDateString(),
                'expiry_date'         => $item->expired_date,
                'qty_total'           => $convertedQty,
                'qty_available'       => $convertedQty,
                'qty_reserved'        => 0,
                'status_qc'           => 'Release',
                'po_reference'        => $poReference,
                'note'                => $request->note ?? 'Dari mixing batch ' . $item->batch_no,
                'last_updated'        => now(),
                'created_by'          => Auth::id(),
            ]);

            \App\Models\StockMovement::create([
                'stock_id'         => $stock->id,
                'transaction_date' => $request->date_in ?? now()->toDateString(),
                'batch_number'     => $item->batch_no,
                'movement_type'    => 'Masuk',
                'qty_change'       => $convertedQty,
                'original_uom_id'  => $selectedUom->id,
                'converted_uom_id' => $grUom->id,
                'original_qty'     => $berat,
                'converted_qty'    => $convertedQty,
                'reference_no'     => 'MIX-' . $item->id,
                'notes'            => $request->note ?? 'Hasil mixing batch ' . $item->batch_no . ' - QC diterima',
                'created_by'       => Auth::id(),
            ]);
        });

        $displayUnit = $selectedUom?->symbol ?? 'gr';
        $message = 'Batch ' . $item->batch_no . ' (' . number_format($berat, 2, ',', '.') . ' ' . $displayUnit . ') berhasil dikirim ke Gudang Ruahan.';

        if ($request->ajax()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('ppic.mixing.index')
            ->with('success', $message);
    }

    private function generateQcNo(): string
    {
        $now = now();
        $mmyy = $now->format('my');
        $month = $now->month;
        $year = $now->year;

        $distinctDates = MixingQc::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->where('status', '!=', 'draft')
            ->selectRaw('DATE(created_at) as qc_date')
            ->distinct()
            ->orderBy('qc_date')
            ->pluck('qc_date');

        $today = $now->format('Y-m-d');
        $dayRank = 1;
        foreach ($distinctDates as $i => $date) {
            if ($date === $today) {
                $dayRank = $i + 1;
                break;
            }
            $dayRank = $i + 2;
        }

        $totalCount = MixingQc::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->where('status', '!=', 'draft')
            ->count();

        return sprintf(
            '%s-R%03d-%03d',
            $mmyy,
            $dayRank,
            $totalCount + 1
        );
    }

    public function qcStore(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing, 404);

        $request->validate([
            'quantity_sample' => 'nullable|numeric|min:0',
            'uom'             => 'nullable|string|max:50',
            'kondisi'         => 'nullable|string|max:255',
            'aging'           => 'nullable|string|max:255',
            'treatment'       => 'nullable|string|max:255',
            'note'            => 'nullable|string',
            'catatan'         => 'nullable|string',
            'status'          => 'required|in:draft,diterima,ditolak,pending,revisi',
            'items'           => 'nullable|array',
            'items.*.point_pengecekan' => 'required|string',
            'items.*.standar' => 'nullable|string',
            'items.*.hasil'   => 'nullable|string',
            'items.*.status'  => 'nullable|in:sesuai,tidak_sesuai',
        ]);

        $viscoSamples = $request->input('visco_samples', []);

        $prod = $item->production;
        $poItem = $this->resolveCheck($item)?->poItem;
        $isFinal = !in_array($request->status, ['draft', 'pending']);
        $requestStatus = $request->status;
        $mode = $request->input('mode', 'recheck');

        // Ambil QC yang sudah ada di main table (single record)
        $existingQc = $mixing->qc;
        $existingFinalized = $existingQc && !in_array($existingQc->status, ['draft', 'pending']);

        // Pengecekan baru (mode recheck): arsipkan versi final sebelumnya ke riwayat, lalu update main table
        if ($existingFinalized && $mode === 'recheck') {
            // Hitung round untuk record (archive)
            $nextRound = ($mixing->qcRecords()->max('qc_round') ?? 0) + 1;

            // Buat record header
            $record = MixingQcRecord::create([
                'mixing_id'      => $mixing->id,
                'qc_round'       => $nextRound,
                'qc_no'          => $existingQc->qc_no,
                'batch_no'       => $existingQc->batch_no,
                'product_name'   => $existingQc->product_name,
                'quantity_sample' => $existingQc->quantity_sample,
                'uom'            => $existingQc->uom,
                'kondisi'        => $existingQc->kondisi,
                'aging'          => $existingQc->aging,
                'treatment'      => $existingQc->treatment,
                'note'           => $existingQc->note,
                'catatan'        => $existingQc->catatan,
                'status'         => $existingQc->status,
                'checked_by'     => $existingQc->checked_by,
                'checked_at'     => $existingQc->checked_at,
            ]);

            // Archive items
            foreach ($existingQc->items as $oldItem) {
                MixingQcItemRecord::create([
                    'mixing_qc_record_id' => $record->id,
                    'point_pengecekan'    => $oldItem->point_pengecekan,
                    'standar'             => $oldItem->standar,
                    'hasil'               => $oldItem->hasil,
                    'status'              => $oldItem->status,
                ]);
            }

            // Hapus item & visco lama di main table
            foreach ($existingQc->items as $oldItem) {
                $oldItem->viscoSamples()->delete();
                $oldItem->delete();
            }

            // Update main table dengan data baru
            $qc = $existingQc;
            $qc->update([
                'quantity_sample' => $request->quantity_sample,
                'uom'            => $request->uom,
                'kondisi'        => $request->kondisi,
                'aging'          => $request->aging,
                'treatment'      => $request->treatment,
                'note'           => $request->note,
                'catatan'        => $request->catatan,
                'status'         => $requestStatus,
                'checked_by'     => $isFinal ? Auth::id() : $existingQc->checked_by,
                'checked_at'     => $isFinal ? now() : $existingQc->checked_at,
            ]);
        } else {
            // Edit / draft / pending / final pertama: perbaiki data di tempat, tanpa arsip
            $qc = $existingQc;
            if (!$qc) {
                $firstRecord = $mixing->qcRecords()->orderBy('qc_round')->first();
                $qcNo = $firstRecord?->qc_no ?? $this->generateQcNo();
                $qc = MixingQc::create([
                    'mixing_id'    => $mixing->id,
                    'qc_no'        => $qcNo,
                    'batch_no'     => $item->batch_no,
                    'product_name' => $poItem?->product?->name ?? ($poItem?->product?->brand?->brand_name ?? '') . ' ' . ($poItem?->product?->name ?? ''),
                ]);
            }

            $qc->update([
                'quantity_sample' => $request->quantity_sample,
                'uom'            => $request->uom,
                'kondisi'        => $request->kondisi,
                'aging'          => $request->aging,
                'treatment'      => $request->treatment,
                'note'           => $request->note,
                'catatan'        => $request->catatan,
                'status'         => $requestStatus,
                'checked_by'     => $isFinal ? Auth::id() : $qc->checked_by,
                'checked_at'     => $isFinal ? now() : $qc->checked_at,
            ]);

            // Hapus item & visco lama lalu simpan ulang
            foreach ($qc->items as $oldItem) {
                $oldItem->viscoSamples()->delete();
                $oldItem->delete();
            }
        }

        // Simpan items
        if ($request->filled('items')) {
            foreach ($request->items as $idx => $itemData) {
                $qcItem = MixingQcItem::create([
                    'mixing_qc_id'     => $qc->id,
                    'point_pengecekan' => $itemData['point_pengecekan'],
                    'standar'          => $itemData['standar'] ?? null,
                    'hasil'            => $itemData['hasil'] ?? null,
                    'status'           => $itemData['status'] ?? null,
                ]);

                // Simpan visco samples jika ada
                if (isset($viscoSamples[$idx]) && is_array($viscoSamples[$idx])) {
                    $viskoValues = [];
                    foreach ($viscoSamples[$idx] as $sample) {
                        if (!isset($sample['visko']) && !isset($sample['rotor']) && !isset($sample['revs']) && !isset($sample['angle'])) {
                            continue;
                        }
                        $viskoVal = (float) ($sample['visko'] ?? 0);
                        if ($viskoVal > 0) {
                            $viskoValues[] = $viskoVal;
                        }
                        MixingQcVisco::create([
                            'mixing_qc_item_id' => $qcItem->id,
                            'rotor'             => $sample['rotor'] ?? null,
                            'revs'              => $sample['revs'] ?? null,
                            'angle'             => $sample['angle'] ?? null,
                            'visko'             => $sample['visko'] ?? null,
                        ]);
                    }

                    // Hitung rata-rata visko dan update hasil
                    if (!empty($viskoValues)) {
                        $avgVisko = array_sum($viskoValues) / count($viskoValues);
                        if ($avgVisko == (int) $avgVisko) {
                            $formatted = number_format($avgVisko, 0, ',', '.');
                        } else {
                            $formatted = rtrim(rtrim(number_format($avgVisko, 3, ',', '.'), '0'), ',');
                        }
                        $qcItem->update([
                            'hasil' => $formatted . ' mPa.s',
                        ]);
                    }
                }
            }
        }

        // Update mixing status
        if ($isFinal) {
            $updateData = ['status' => $request->status];
            if ($request->status === 'revisi') {
                $updateData['step'] = 3;
            }
            $mixing->update($updateData);
        } elseif ($request->status === 'pending') {
            $mixing->update(['status' => 'pending']);
        }

        $msg = $isFinal
            ? ($mode === 'recheck' && $existingFinalized ? 'Pengecekan QC baru disimpan.' : 'Hasil QC mixing disimpan.')
            : ($request->status === 'pending' ? 'QC mixing di-pending.' : 'Draft QC mixing disimpan.');

        return redirect()->route('ppic.mixing-qc.show', $item->id)
            ->with('success', $msg);
    }

    public function lanjutPerbaikan(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $mixing = $item->mixing;
        abort_if(!$mixing || !in_array($mixing->status, ['revisi', 'pending']), 404);

        if ($mixing->status === 'pending') {
            $mixing->update(['status' => 'revisi', 'step' => 3]);
        }

        $isResume = false;
        $activities = $mixing->activities()->orderBy('started_at')->get();
        $firstFinish = $activities->where('activity', 'FINISH')->first();
        if ($firstFinish) {
            $revStart = $activities->where('activity', 'START')->firstWhere('started_at', '>', $firstFinish->started_at);
            if ($revStart) {
                $lastRevPending = $activities->where('activity', 'PENDING')->where('started_at', '>', $revStart->started_at)->last();
                $resumeAfterPending = $lastRevPending ? $activities->where('activity', 'RESUME')->where('started_at', '>', $lastRevPending->started_at)->first() : null;
                if ($lastRevPending && !$resumeAfterPending) {
                    $isResume = true;
                }
            }
        }

        $mixing->update([
            'status'       => 'proses',
            'completed_at' => null,
        ]);

        OperationActivity::create([
            'context_type' => Mixing::class,
            'context_id'   => $mixing->id,
            'activity'     => $isResume ? 'RESUME' : 'START',
            'note'         => $isResume ? 'Lanjutkan Revisi' : 'Mulai Revisi',
            'created_by'   => Auth::id(),
            'started_at'   => now(),
        ]);

        return redirect()->route('ppic.mixing.edit', $item->id);
    }

    public function qcIndex(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        if ($request->ajax()) {
            $statusFilter = $request->get('status', 'check_qc');

            $query = ProductionItem::query()->setEagerLoads([])
                ->select([
                    'pi.*',
                    'p.check_id',
                    'p.product_id',
                    'p.total_production as production_total_production',
                    'prod.name as product_name',
                    'b.brand_name',
                    'f.formula_no',
                    'u.symbol as uom_symbol',
                    'm.id as mixing_id',
                    'm.status as mixing_status',
                    'm.completed_at as mixing_completed_at',
                    'm.operator_id as mixing_operator_id',
                    'm.berat_ruahan_aktual as mixing_berat_ruahan_aktual',
                    'op.name as operator_name',
                    'q.status as qc_status',
                ])
                ->from('t_production_items as pi')
                ->join('t_production as p', 'pi.production_id', '=', 'p.id')
                ->leftJoin('t_ppic_material_check as c', 'p.check_id', '=', 'c.id')
                ->leftJoin('t_formula as f', function($j) {
                    $j->whereRaw('COALESCE(p.formula_id, c.formula_id) = f.id');
                })
                ->leftJoin('m_uom as u', function($j) {
                    $j->whereRaw('COALESCE(p.uom_id, c.uom_id) = u.id');
                })
                ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
                ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
                ->leftJoin('t_mixing as m', 'm.production_item_id', '=', 'pi.id')
                ->leftJoin('users as op', 'm.operator_id', '=', 'op.id')
                ->leftJoin('t_mixing_qc as q', 'q.mixing_id', '=', 'm.id')
                ->whereNotNull('m.id')
                ->when($statusFilter !== 'all', fn($q) => $q->where('m.status', $statusFilter))
                ->orderByDesc('pi.created_at');

            $fmtQty = function($v) {
                $v = (float) $v;
                if ($v == (int)$v) {
                    return number_format($v, 0, ',', '.');
                }
                return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
            };

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('informasi_produksi', function($pi) use ($fmtQty) {
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $prodUom = in_array($uomSymbol, ['kg', 'L']) ? $uomSymbol : 'gr';
                    $totalProd = (float)($pi->production_total_production ?? 0);
                    return '<div style="line-height:1.6">'
                        . '<strong>' . e($pi->batch_no) . '</strong><br>'
                        . '<small class="text-muted">' . $fmtQty($totalProd) . ' ' . e($prodUom) . '</small>'
                        . '</div>';
                })
                ->addColumn('produk', function($pi) {
                    $name = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    return '<div style="line-height:1.6">'
                        . '<strong>' . e($name) . '</strong><br>'
                        . '<small class="text-muted">#' . e($pi->formula_no ?? '-') . '</small>'
                        . '</div>';
                })
                ->addColumn('tgl_mixing', function($pi) {
                    $html = '<div style="line-height:1.6">';
                    $html .= $pi->mixing_completed_at ? '<strong>' . date('d/m/Y', strtotime($pi->mixing_completed_at)) . '</strong>' : '<strong>-</strong>';
                    $html .= '<br><small class="text-muted">' . e($pi->operator_name ?? '-') . '</small>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('status', function($pi) {
                    $processMap = [
                        'draft'    => 'Draft',
                        'proses'   => 'Diproses',
                        'pending'  => 'Ditunda',
                        'check_qc' => 'Selesai',
                        'revisi'   => 'Revisi',
                        'diterima' => 'Selesai',
                        'ditolak'  => 'Ditolak',
                    ];
                    $processClass = [
                        'draft'    => 'label-default',
                        'proses'   => 'label-warning',
                        'pending'  => 'label-info',
                        'check_qc' => 'label-success',
                        'revisi'   => 'label-warning',
                        'diterima' => 'label-success',
                        'ditolak'  => 'label-danger',
                    ];
                    $qcLabels = [
                        'check_qc' => ['label' => 'Cek QC', 'class' => 'label-primary'],
                        'diterima' => ['label' => 'Diterima', 'class' => 'label-success'],
                    ];
                    $st = $pi->mixing_status;
                    $pLabel = $processMap[$st] ?? 'Draft';
                    $pClass = $processClass[$st] ?? 'label-default';
                    $html = '<span class="label ' . $pClass . '">' . $pLabel . '</span>';
                    if (isset($qcLabels[$st])) {
                        $html .= ' <span class="label ' . $qcLabels[$st]['class'] . '">QC: ' . $qcLabels[$st]['label'] . '</span>';
                    }
                    if ($st === 'diterima') {
                        if ($pi->mixing_berat_ruahan_aktual) {
                            $html .= '<br><span class="label label-success" style="margin-top:4px;display:inline-block;"><i class="fa fa-check"></i> Sudah Kirim Gudang</span>';
                        } else {
                            $html .= '<br><span class="label label-warning" style="margin-top:4px;display:inline-block;"><i class="fa fa-hourglass-half"></i> Belum Kirim Gudang</span>';
                        }
                    }
                    return $html;
                })
                ->addColumn('action', function($pi) {
                    $st = $pi->mixing_status ?? null;
                    $qcSt = $pi->qc_status ?? null;
                    $qcFinalized = in_array($qcSt, ['diterima', 'ditolak', 'revisi', 'pending']);
                    $label = $qcFinalized ? 'Cek Ulang' : 'Cek QC';
                    $icon = $qcFinalized ? 'fa-refresh' : 'fa-flask';
                    $checkUrl = $qcFinalized
                        ? route('ppic.mixing-qc.check', ['item' => $pi->id, 'mode' => 'recheck'])
                        : route('ppic.mixing-qc.check', $pi->id);
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    if (in_array($st, ['check_qc', 'revisi', 'diterima', 'ditolak', 'pending'])) {
                        $btn .= '<li><a href="' . $checkUrl . '"><i class="fa ' . $icon . '"></i> ' . $label . '</a></li>';
                    }
                    $btn .= '<li><a href="' . route('ppic.mixing-qc.show', $pi->id) . '"><i class="fa fa-file-text-o"></i> Detail</a></li>';
                    $btn .= '</ul></div>';
                    return $btn;
                })
                ->filterColumn('produk', function($query, $keyword) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('prod.name', 'like', "%{$keyword}%")
                          ->orWhere('b.brand_name', 'like', "%{$keyword}%")
                          ->orWhere('f.formula_no', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('informasi_produksi', function($query, $keyword) {
                    $query->where('pi.batch_no', 'like', "%{$keyword}%");
                })
                ->rawColumns(['informasi_produksi', 'produk', 'tgl_mixing', 'status', 'action'])
                ->make(true);
        }

        $statusFilter = $request->get('status', 'check_qc');

        $baseQuery = ProductionItem::whereHas('mixing');

        $statusCounts = [
            'all'       => (clone $baseQuery)->whereHas('mixing')->count(),
            'check_qc'  => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'check_qc'))->count(),
            'revisi'    => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'revisi'))->count(),
            'diterima'  => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'diterima'))->count(),
            'ditolak'   => (clone $baseQuery)->whereHas('mixing', fn($q) => $q->where('status', 'ditolak'))->count(),
        ];

        $page = 'PPIC - QC Mixing';
        return view('pages.admin.ppic.mixing.qc_index', compact('page', 'statusCounts', 'statusFilter'));
    }

    private function hitungDurasiMixing(Mixing $mixing): int
    {
        return $mixing->durasiMenitTotal();
    }

    public function qcShow(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        abort_if(!$item->mixing || !in_array($item->mixing->status, ['check_qc', 'revisi', 'diterima', 'ditolak', 'pending']), 404);

        $this->loadCheckRelations($item);

        $item->load([
            'production.machine',
            'machine',
            'penimbangan.items.operator',
            'mixing.operator',
            'mixing.qc.items.viscoSamples',
            'mixing.catatan.creator',
        ]);

        $mixing = $item->mixing;
        $prod = $item->production;
        $check = $this->resolveCheck($item);
        $poItem = $check?->poItem;
        $formula = $prod?->formula ?? $check?->formula;
        $product = $prod?->product ?? $poItem?->product;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $activeQc = $mixing->qc && in_array($mixing->qc->status, ['draft', 'pending']) ? $mixing->qc : null;
        $firstRecord = $mixing->qcRecords()->orderBy('qc_round')->first();
        $qcNo = $firstRecord?->qc_no ?? $mixing->qc?->qc_no ?? $this->generateQcNo();
        $qcHistory = $mixing->qcRecords()->with('items')->get();

        $page = 'QC - Detail Hasil Mixing';
        return view('pages.admin.ppic.mixing.qc_show', compact('page', 'item', 'mixing', 'prod', 'check', 'poItem', 'formula', 'product', 'fmt', 'qcNo', 'activeQc', 'qcHistory'));
    }

    public function qcCheck(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        abort_if(!$item->mixing || !in_array($item->mixing->status, ['check_qc', 'revisi', 'diterima', 'ditolak', 'pending']), 404);

        $this->loadCheckRelations($item);

        $item->load([
            'production.machine',
            'machine',
            'penimbangan.items.operator',
            'mixing.operator',
            'mixing.qc.items.viscoSamples',
            'mixing.catatan.creator',
        ]);

        $mixing = $item->mixing;
        $prod = $item->production;
        $check = $this->resolveCheck($item);
        $poItem = $check?->poItem;
        $formula = $prod?->formula ?? $check?->formula;
        $product = $prod?->product ?? $poItem?->product;

        $fmt = function ($v) {
            $v = (float) $v;
            if ($v == (int) $v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };

        $startRecheck = $request->query('mode') === 'recheck';
        $activeQc = $startRecheck ? null : $mixing->qc;
        $firstRecord = $mixing->qcRecords()->orderBy('qc_round')->first();
        $qcNo = $firstRecord?->qc_no ?? $mixing->qc?->qc_no ?? $this->generateQcNo();
        $qcHistory = $mixing->qcRecords()->with('items')->get();

        $canEdit = auth()->user()->can('ppic.produksi.update');
        $hasFinalizedQc = $mixing->qc && !in_array($mixing->qc->status, ['draft', 'pending']);
        $showForm = $canEdit;

        $page = $startRecheck ? 'QC - Cek Ulang Hasil Mixing' : 'QC - Cek Hasil Mixing';
        return view('pages.admin.ppic.mixing.qc_check', compact('page', 'item', 'mixing', 'prod', 'check', 'poItem', 'formula', 'product', 'fmt', 'qcNo', 'activeQc', 'qcHistory', 'canEdit', 'hasFinalizedQc', 'showForm', 'startRecheck'));
    }
}
