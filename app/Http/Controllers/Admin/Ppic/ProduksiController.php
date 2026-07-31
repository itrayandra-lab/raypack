<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Fpdf\CatatanPengolahanBatchCalculatorFpdf;
use App\Fpdf\ProduksiRencanaPrintFpdf;
use App\Http\Controllers\Controller;
use App\Services\MaterialRequirementService;
use App\Models\IngredientsTechnical;
use App\Models\Formula;
use App\Models\KopBatchRecord;
use App\Models\PpicMaterialCheck;
use App\Models\PpicPackagingCheck;
use App\Models\PpicPackagingCheckDetail;
use App\Models\Production;
use App\Models\ProductionItem;
use App\Models\ProductionPoItem;
use App\Models\ResourceMachine;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Models\Warehouse;
use Codedge\Fpdf\Facades\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class ProduksiController extends Controller
{
    protected MaterialRequirementService $service;

    public function __construct(MaterialRequirementService $service)
    {
        $this->service = $service;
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
                    'mc.machine_name as batch_machine_name',
                    'mp.machine_name as prod_machine_name',
                    DB::raw('(SELECT po2.po_number FROM t_production_po_items ppi JOIN t_purchase_orders po2 ON ppi.po_id = po2.id WHERE ppi.production_id = p.id LIMIT 1) as multi_po_number'),
                ])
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
                ->leftJoin('m_resource_machine as mc', 'pi.machine_id', '=', 'mc.id')
                ->leftJoin('m_resource_machine as mp', 'p.machine_id', '=', 'mp.id')
                ->orderByRaw('CASE WHEN pi.production_date IS NULL THEN 0 ELSE 1 END')
                ->orderByDesc('pi.created_at');

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('pi.status', $request->status);
            }

            if ($request->filled('print_date_start')) {
                $query->where('pi.production_date', '>=', $request->print_date_start);
            }
            if ($request->filled('print_date_end')) {
                $query->where('pi.production_date', '<=', $request->print_date_end);
            }
            if ($request->filled('print_status')) {
                $query->where('pi.status', $request->print_status);
            }
            if ($request->filled('print_batch')) {
                $query->where('pi.batch_no', 'like', '%' . $request->print_batch . '%');
            }

            $fmtQty = function($v) {
                $v = (float) $v;
                if ($v == (int)$v) {
                    return number_format($v, 0, ',', '.');
                }
                return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
            };

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function($query) use ($request) {
                    if ($request->filled('search.value')) {
                        $keyword = $request->input('search.value');
                        $query->where(function($q) use ($keyword) {
                            $q->where('po.po_number', 'like', "%{$keyword}%")
                              ->orWhere('prod.name', 'like', "%{$keyword}%")
                              ->orWhere('b.brand_name', 'like', "%{$keyword}%")
                              ->orWhere('f.formula_no', 'like', "%{$keyword}%")
                              ->orWhere('pi.batch_no', 'like', "%{$keyword}%")
                              ->orWhere('mc.machine_name', 'like', "%{$keyword}%")
                              ->orWhere('mp.machine_name', 'like', "%{$keyword}%")
                              ->orWhereExists(function($sub) use ($keyword) {
                                  $sub->select(DB::raw(1))
                                      ->from('t_production_po_items as ppi2')
                                      ->join('t_purchase_orders as po2', 'ppi2.po_id', '=', 'po2.id')
                                      ->whereRaw('ppi2.production_id = p.id')
                                      ->where('po2.po_number', 'like', "%{$keyword}%");
                              });
                        });
                    }
                })
                ->addColumn('info_po', function($pi) use ($fmtQty) {
                    $poNumber = $pi->po_number ?? $pi->multi_po_number ?? '-';
                    $qtyPo = $pi->production_qty_po ?? $pi->po_item_qty ?? 0;
                    $overhead = '';
                    if ($pi->overhead_type && $pi->overhead_type !== 'None') {
                        $ohVal = $fmtQty($pi->overhead_value);
                        $suffix = $pi->overhead_type === 'Persentase' ? '%' : ($pi->uom_symbol ?? '');
                        $overhead = '<br><small class="text-muted">OH: ' . $ohVal . ' ' . $suffix . '</small>';
                    }
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $poNumber . '</strong>'
                        . '<br><small class="text-muted">Qty PO: ' . $fmtQty($qtyPo) . '</small>'
                        . $overhead
                        . '</div>';
                })
                ->addColumn('product_info', function($pi) use ($fmtQty) {
                    $productName = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    $formulaNo = $pi->formula_no ?? '-';
                    $oriUom = $pi->uom_symbol ?? 'gr';
                    $netto = $pi->production_netto ? $fmtQty($pi->production_netto) . ' ' . $oriUom : '';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $productName . ($netto ? ' ' . $netto : '') . '</strong><br>'
                        . '<small class="text-muted">#' . $formulaNo . '</small>'
                        . '</div>';
                })
                ->addColumn('setup_produksi', function($pi) {
                    $mesin = $pi->batch_machine_name ?? $pi->prod_machine_name ?? '-';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $pi->batch_no . '</strong>'
                        . '<br><small class="text-muted"><i class="fa fa-cog"></i> ' . $mesin . '</small>'
                        . '</div>';
                })
                ->addColumn('jadwal_produksi', function($pi) {
                    $date = $pi->production_date;
                    $dateVal = $date ? date('Y-m-d', strtotime($date)) : '';
                    $emptyClass = empty($dateVal) ? ' tgl-kosong' : '';
                    $html = '<input type="date" class="form-control input-sm tgl-produksi-input' . $emptyClass . ' status-' . $pi->status . '" data-id="' . $pi->id . '" value="' . $dateVal . '">';
                    return $html;
                })
                ->addColumn('jumlah_produksi', function($pi) use ($fmtQty) {
                    $nettoVal = (float)($pi->production_netto ?? 0);
                    $kgFactor = 0.001;
                    $qtyUnit = ($nettoVal > 0) ? $pi->qty / ($nettoVal * $kgFactor) : 0;
                    $uomSymbol = $pi->uom_symbol ?? 'pcs';
                    return '<div style="line-height:1.6">'
                        . '<span>Qty PO: ' . $fmtQty($pi->production_qty_po ?? 0) . '</span><br>'
                        . '<small class="text-muted">Qty: ' . $fmtQty($qtyUnit) . ' ' . $uomSymbol . '</small>'
                        . '</div>';
                })
                ->addColumn('status_produksi', function($pi) {
                    $statuses = [
                        'pending' => 'Pending',
                        'planned' => 'Direncanakan',
                        'in_progress' => 'Diproses',
                        'completed' => 'Selesai',
                        'rejected' => 'Ditolak',
                    ];
                    $html = '<select class="form-control input-sm status-select status-' . $pi->status . '" data-id="' . $pi->id . '">';
                    foreach ($statuses as $val => $label) {
                        $sel = $pi->status === $val ? ' selected' : '';
                        $html .= '<option value="' . $val . '"' . $sel . '>' . $label . '</option>';
                    }
                    $html .= '</select>';

                    $notes = e($pi->notes ?? '');
                    $id = $pi->id;
                    if (empty($notes)) {
                        $html .= '<div style="margin-top:4px;"><button type="button" class="btn btn-xs btn-default btn-add-keterangan" data-id="' . $id . '"><i class="fa fa-plus"></i> Ket.</button></div>';
                    } elseif (strlen($notes) > 50) {
                        $short = e(substr($pi->notes, 0, 50)) . '...';
                        $html .= '<div class="keterangan-wrap" style="margin-top:4px;font-size:11px;line-height:1.3;">'
                            . '<span class="keterangan-short">' . $short . '</span>'
                            . '<span class="keterangan-full" style="display:none">' . $notes . '</span>'
                            . ' <a href="javascript:void(0)" class="toggle-keterangan" style="font-size:10px">Read more</a>'
                            . ' <button type="button" class="btn btn-xs btn-link btn-edit-keterangan" data-id="' . $id . '" data-notes="' . e($notes) . '" style="padding:0;margin-left:2px;vertical-align:baseline"><i class="fa fa-pencil"></i></button>'
                            . '</div>';
                    } else {
                        $html .= '<div style="margin-top:4px;font-size:11px;line-height:1.3;">' . $notes
                            . ' <button type="button" class="btn btn-xs btn-link btn-edit-keterangan" data-id="' . $id . '" data-notes="' . e($notes) . '" style="padding:0;margin-left:2px;vertical-align:baseline"><i class="fa fa-pencil"></i></button>'
                            . '</div>';
                    }

                    return $html;
                })
                ->addColumn('action', function($pi) use ($fmtQty) {
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
                    $qtyInUom = (float)$pi->qty / $kgFactor;
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown"><i class="fa fa-cog"></i> Aksi <span class="caret"></span></button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="'. route('ppic.produksi.show-item', $pi) .'"><i class="fa fa-eye"></i> Lihat Detail</a></li>';
                    $btn .= '<li><a href="'. route('ppic.produksi.edit', $pi->production_id) .'"><i class="fa fa-edit"></i> Edit</a></li>';
                    if ($pi->status === 'pending') {
                        $btn .= '<li class="divider"></li>';
                        $btn .= '<li><a href="javascript:void(0)" class="btn-delete-item" data-id="'. $pi->id .'" data-delete-url="'. route('ppic.produksi.destroy-item', $pi->id) .'"><i class="fa fa-trash" style="color:#d9534f;"></i> Hapus</a></li>';
                    }
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['info_po', 'product_info', 'setup_produksi', 'jumlah_produksi', 'jadwal_produksi', 'status_produksi', 'action'])
                ->make(true);
        }

        $page = 'PPIC - Produksi';
        $statusCounts = [
            'pending' => ProductionItem::where('status', 'pending')->count(),
            'planned' => ProductionItem::where('status', 'planned')->count(),
            'in_progress' => ProductionItem::where('status', 'in_progress')->count(),
            'completed' => ProductionItem::where('status', 'completed')->count(),
            'rejected' => ProductionItem::where('status', 'rejected')->count(),
        ];
        $totalCount = array_sum($statusCounts);
        $machines = ResourceMachine::where('status', 'Active')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);
        return view('pages.admin.ppic.produksi.index', compact('page', 'statusCounts', 'totalCount', 'machines'));
    }

    public function penimbangan(Request $request)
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
                    'mc.machine_name as batch_machine_name',
                    'mp.machine_name as prod_machine_name',
                ])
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
                ->leftJoin('m_resource_machine as mc', 'pi.machine_id', '=', 'mc.id')
                ->leftJoin('m_resource_machine as mp', 'p.machine_id', '=', 'mp.id')
                ->where(function($q) {
                    $q->where('pi.status', 'in_progress')
                      ->orWhereIn('pi.penimbangan_status', ['draft', 'diproses', 'menunggu_qc', 'revisi', 'karantina']);
                })
                ->orderByDesc('pi.created_at');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                if ($request->status_filter === 'revisi') {
                    $query->whereIn('pi.penimbangan_status', ['revisi', 'karantina']);
                } else {
                    $query->where('pi.penimbangan_status', $request->status_filter);
                }
            }
            if ($request->filled('search') && $request->search['value'] != '') {
                $search = $request->search['value'];
                $query->where(function ($q) use ($search) {
                    $q->where('pi.batch_no', 'like', "%{$search}%")
                      ->orWhere('po.po_number', 'like', "%{$search}%")
                      ->orWhere('prod.name', 'like', "%{$search}%")
                      ->orWhere('b.brand_name', 'like', "%{$search}%")
                      ->orWhere('f.formula_no', 'like', "%{$search}%")
                      ->orWhere('mc.machine_name', 'like', "%{$search}%")
                      ->orWhere('mp.machine_name', 'like', "%{$search}%");
                });
            }

            $fmtQty = function($v) {
                $v = (float) $v;
                if ($v == (int)$v) {
                    return number_format($v, 0, ',', '.');
                }
                return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
            };

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('product_info', function($pi) use ($fmtQty) {
                    $productName = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    $formulaNo = $pi->formula_no ?? '-';
                    $oriUom = $pi->uom_symbol ?? 'gr';
                    $netto = $pi->production_netto ? $fmtQty($pi->production_netto) . ' ' . $oriUom : '';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $productName . ($netto ? ' ' . $netto : '') . '</strong><br>'
                        . '<small class="text-muted">#' . $formulaNo . '</small>'
                        . '</div>';
                })
                ->addColumn('setup_produksi', function($pi) {
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $pi->batch_no . '</strong>'
                        . '</div>';
                })
                ->addColumn('jumlah_produksi', function($pi) use ($fmtQty) {
                    $nettoVal = (float)($pi->production_netto ?? 0);
                    $kgFactor = 0.001;
                    $qtyUnit = ($nettoVal > 0) ? $pi->qty / ($nettoVal * $kgFactor) : 0;
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $kgFactor2 = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
                    $qtyInUom = $pi->qty / $kgFactor2;
                    $qtyBatch = $fmtQty($qtyInUom) . ' ' . $uomSymbol;
                    return '<div style="line-height:1.6">'
                        . '<span>Qty PO: ' . $fmtQty($pi->production_qty_po ?? 0) . '</span><br>'
                        . '<small class="text-muted">Qty: ' . $fmtQty($qtyUnit) . ' unit (' . $qtyBatch . ')</small>'
                        . '</div>';
                })
                ->addColumn('keterangan', function($pi) {
                    $notes = e($pi->notes ?? '');
                    $id = $pi->id;
                    if (empty($notes)) {
                        return '<span class="text-muted">-</span>';
                    } elseif (strlen($notes) > 50) {
                        $short = e(substr($pi->notes, 0, 50)) . '...';
                        return '<div class="keterangan-wrap" style="font-size:11px;line-height:1.3;">'
                            . '<span class="keterangan-short">' . $short . '</span>'
                            . '<span class="keterangan-full" style="display:none">' . $notes . '</span>'
                            . ' <a href="javascript:void(0)" class="toggle-keterangan" style="font-size:10px">Read more</a>'
                            . '</div>';
                    }
                    return '<span style="font-size:11px;">' . $notes . '</span>';
                })
                ->addColumn('status', function($pi) {
                    $labels = [
                        'draft'       => ['label' => 'Draft',       'class' => 'label-default'],
                        'diproses'    => ['label' => 'Diproses',    'class' => 'label-warning'],
                        'menunggu_qc' => ['label' => 'Menunggu QC', 'class' => 'label-info'],
                        'revisi'      => ['label' => 'Revisi',      'class' => 'label-danger'],
                        'karantina'   => ['label' => 'Karantina',   'class' => 'label-warning'],
                        'pending'     => ['label' => 'Ditunda',     'class' => 'label-default'],
                        'release'     => ['label' => 'Release',     'class' => 'label-success'],
                        'reject'      => ['label' => 'Reject',      'class' => 'label-danger'],
                    ];
                    $status = $pi->penimbangan_status ?? 'draft';
                    $s = $labels[$status] ?? ['label' => 'Draft', 'class' => 'label-default'];
                    return '<span class="label ' . $s['class'] . '" style="font-size:11px;">' . $s['label'] . '</span>';
                })
                ->addColumn('action', function($pi) {
                    $status = $pi->penimbangan_status ?? 'draft';
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="' . route('ppic.produksi.show-item', $pi->id) . '"><i class="fa fa-eye"></i> Detail</a></li>';
                    $btn .= '<li class="divider"></li>';
                    if ($status === 'draft') {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-play"></i> Mulai Proses</a></li>';
                    } elseif ($status === 'diproses') {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-forward"></i> Lanjutkan Proses</a></li>';
                    } elseif ($status === 'pending') {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-play"></i> Lanjutkan Proses</a></li>';
                    } elseif (in_array($status, ['revisi', 'karantina'])) {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-pencil"></i> Perbaiki</a></li>';
                    } elseif ($status === 'menunggu_qc') {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                        $btn .= '<li><a href="' . route('ppic.penimbangan.qc.index') . '"><i class="fa fa-check-circle"></i> Lihat QC</a></li>';
                    }
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['product_info', 'setup_produksi', 'jumlah_produksi', 'keterangan', 'status', 'action'])
                ->make(true);
        }

        $baseQuery = ProductionItem::where(function($q) {
            $q->where('status', 'in_progress')
              ->orWhereIn('penimbangan_status', ['draft', 'diproses', 'pending', 'menunggu_qc', 'revisi', 'karantina']);
        });

        $statusCounts = [
            'draft'       => (clone $baseQuery)->where('penimbangan_status', 'draft')->count(),
            'diproses'    => (clone $baseQuery)->where('penimbangan_status', 'diproses')->count(),
            'pending'     => (clone $baseQuery)->where('penimbangan_status', 'pending')->count(),
            'menunggu_qc' => (clone $baseQuery)->where('penimbangan_status', 'menunggu_qc')->count(),
            'revisi'      => (clone $baseQuery)->where('penimbangan_status', 'revisi')->count(),
            'karantina'   => (clone $baseQuery)->where('penimbangan_status', 'karantina')->count(),
            'release'     => (clone $baseQuery)->where('penimbangan_status', 'release')->count(),
            'reject'      => (clone $baseQuery)->where('penimbangan_status', 'reject')->count(),
        ];
        $totalCount = (clone $baseQuery)->count();

        $page = 'PPIC - Penimbangan';
        return view('pages.admin.ppic.produksi.penimbangan', compact('page', 'statusCounts', 'totalCount'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
        $machines = ResourceMachine::where('status', 'Active')
            ->where('process_type', 'Mixing')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);

        $page = 'PPIC - Rencana Produksi';
        return view('pages.admin.ppic.produksi.create', compact('page', 'machines'));
    }

    public function createWithCheck(PpicMaterialCheck $check)
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
        return redirect()->route('ppic.produksi.create');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
        $validated = $request->validate([
            'po_items' => 'required|array|min:1',
            'po_items.*.check_id' => 'required|exists:t_ppic_material_check,id',
            'po_items.*.po_id' => 'required|exists:t_purchase_orders,id',
            'po_items.*.po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'po_items.*.qty' => 'required|numeric|min:0.001',
            'product_id' => 'required|exists:m_products,id',
            'formula_id' => 'required|exists:t_formula,id',
            'netto' => 'required|numeric',
            'uom_id' => 'nullable|exists:m_uom,id',
            'qty_production' => 'required|numeric|min:0',
            'total_production' => 'required|numeric|min:0',
            'total_lot' => 'required|numeric|min:0',
            'machine_id' => 'nullable|exists:m_resource_machine,id',
            'warehouse_id' => 'nullable|exists:m_warehouse,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.batch_no' => 'required|string',
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.machine_id' => 'required|exists:m_resource_machine,id',
            'items.*.notes' => 'nullable|string',
            'items.*.production_date' => 'nullable|date',
        ]);

        // Concurrency check: pastikan sisa qty setiap check masih cukup
        $errors = [];
        foreach ($validated['po_items'] as $pi) {
            $check = PpicMaterialCheck::find($pi['check_id']);
            if (!$check) continue;

            $oldProduced = $check->productions()->sum('qty_production');
            $pivotProduced = ProductionPoItem::where('check_id', $check->id)->sum('qty');
            $remaining = $check->qty_produksi - $oldProduced - $pivotProduced;

            $requestedQty = (float) $pi['qty'];
            if ($remaining < $requestedQty) {
                $errors[] = "Qty tersisa untuk check #{$pi['check_id']} adalah {$remaining}, tidak cukup untuk {$requestedQty}. Mungkin sudah dipakai user lain.";
            }
        }
        if (!empty($errors)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['concurrency' => implode(' ', $errors)]);
        }

        $validated['production_no'] = $this->generateProductionNo();
        $validated['created_by'] = Auth::id();

        $poQtySum = collect($validated['po_items'])->sum('qty');
        $validated['qty_po'] = $poQtySum;

        $production = Production::create($validated);

        foreach ($validated['po_items'] as $pi) {
            $production->poItems()->create([
                'check_id' => $pi['check_id'],
                'po_id' => $pi['po_id'],
                'po_item_id' => $pi['po_item_id'],
                'qty' => $pi['qty'],
            ]);
        }

        foreach ($validated['items'] as $item) {
            $production->items()->create([
                'batch_no' => $item['batch_no'],
                'lot_total' => 1,
                'qty' => $item['qty'],
                'qty_produced' => 0,
                'qty_rejected' => 0,
                'uom_id' => $validated['uom_id'],
                'production_date' => $item['production_date'] ?? null,
                'expired_date' => null,
                'notes' => $item['notes'] ?? null,
                'machine_id' => $item['machine_id'],
                'status' => 'pending',
            ]);
        }

        return redirect()->route('ppic.produksi.show', $production->id)
            ->with('success', 'Produksi ' . $validated['production_no'] . ' berhasil dibuat.');
    }

    public function show(Production $production)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $production->load([
            'poItems.check.purchaseOrder.customer',
            'poItems.check.purchaseOrder.brand',
            'poItems.check.poItem.product.brand',
            'poItems.check.formula',
            'poItems.purchaseOrder.customer',
            'poItems.purchaseOrder.brand',
            'check.purchaseOrder.customer',
            'check.purchaseOrder.brand',
            'check.poItem.product.brand',
            'check.formula',
            'check.uom',
            'items.machine',
            'machine',
            'creator',
        ]);

        $uomSymbol = 'gr';
        if ($production->check && $production->check->uom) {
            $uomSymbol = $production->check->uom->symbol;
        } elseif ($production->poItems->isNotEmpty() && $production->poItems->first()->check->uom) {
            $uomSymbol = $production->poItems->first()->check->uom->symbol;
        }
        $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;

        $page = 'PPIC - Detail Produksi';
        return view('pages.admin.ppic.produksi.show', compact('page', 'production', 'kgFactor', 'uomSymbol'));
    }

    public function edit(Production $production)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $production->load([
            'poItems.check.purchaseOrder.customer',
            'poItems.check.poItem.product.brand',
            'poItems.check.formula.details',
            'poItems.check.uom',
            'poItems.check.reserves.stock.ingredientTechnical',
            'items.machine',
            'machine',
        ]);

        // Pre-load unlimited ingredient IDs for all checks in this production
        $checkIds = $production->poItems->pluck('check_id')->unique();
        $allFormulaDetailIds = PpicMaterialCheck::whereIn('id', $checkIds)
            ->with('formula.details')
            ->get()
            ->flatMap(fn($c) => $c->formula?->details?->pluck('ingredient_master_id') ?? collect())
            ->unique();
        $unlimitedMasterIds = [];
        if ($allFormulaDetailIds->isNotEmpty()) {
            $unlimitedMasterIds = IngredientsTechnical::whereIn('ingredient_master_id', $allFormulaDetailIds)
                ->where('is_unlimited', true)
                ->pluck('ingredient_master_id')
                ->unique()
                ->toArray();
        }

        $actualUom = 'gr';
        if ($production->poItems->isNotEmpty() && $production->poItems->first()->check->uom) {
            $actualUom = $production->poItems->first()->check->uom->symbol;
        } elseif ($production->check && $production->check->uom) {
            $actualUom = $production->check->uom->symbol;
        }
        $uomSymbol = $actualUom;
        $kgFactor = in_array($actualUom, ['kg', 'L']) ? 1 : 0.001;

        $machines = ResourceMachine::where('status', 'Active')
            ->where('process_type', 'Mixing')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);

        $poItemsData = $production->poItems->groupBy('check_id')->map(function($group) use ($unlimitedMasterIds) {
            $pi = $group->first();
            $c = $pi->check;
            $totalQty = $group->sum('qty');

            $formulaDetails = $c->formula->details ?? collect();
            $totalIngredients = $formulaDetails->count();
            $formulaIngredientIds = $formulaDetails->pluck('ingredient_master_id')->unique()->toArray();

            $bookedIngredientIds = $c->reserves
                ->where('status', '!=', 'Cancelled')
                ->pluck('stock.ingredientTechnical.ingredient_master_id')
                ->unique();

            $checkUnlimited = array_intersect($unlimitedMasterIds, $formulaIngredientIds);
            $booking = $bookedIngredientIds->count();
            $cukup = $bookedIngredientIds->merge($checkUnlimited)->unique()->count();
            $kurang = max(0, $totalIngredients - $cukup);

            return [
                'id' => $c->id,
                'po' => $c->purchaseOrder->po_number ?? '-',
                'product' => ($c->poItem->product->brand->brand_name ?? '') . ' ' . ($c->poItem->product->name ?? ''),
                'formula' => $c->formula->formula_no ?? '-',
                'netto' => (float)$c->netto_produk,
                'uom' => $c->uom->symbol ?? 'gr',
                'uom_id' => $c->uom_id,
                'po_id' => $c->po_id,
                'po_item_id' => $c->po_item_id,
                'product_id' => $c->poItem->product_id ?? '',
                'formula_id' => $c->formula_id,
                'qty_remaining' => (float)$totalQty,
                'overhead_type' => $c->overhead_type ?? 'None',
                'overhead_value' => (float)($c->overhead_value ?? 0),
                'bb_cukup' => $cukup,
                'bb_kurang' => $kurang,
                'bb_booking' => $booking,
            ];
        })->values();

        $page = 'PPIC - Edit Produksi';
        return view('pages.admin.ppic.produksi.edit', compact('page', 'production', 'kgFactor', 'uomSymbol', 'machines', 'poItemsData'));
    }

    public function removePoItem(Request $request, Production $production)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $request->validate(['check_id' => 'required|integer']);
        $production->poItems()->where('check_id', $request->check_id)->delete();
        if ($production->poItems()->count() === 0) {
            $production->items()->delete();
            $production->delete();
            return response()->json(['success' => true, 'empty' => true]);
        }
        return response()->json(['success' => true, 'empty' => false]);
    }

    public function replacePoItems(Request $request, Production $production)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $request->validate(['check_ids' => 'required|array|min:1']);

        $selectedIds = $request->check_ids;

        // Ambil yang sudah ada di production + yang baru dipilih, lalu gabung
        $existingIds = $production->poItems()->pluck('check_id')->toArray();
        $allIds = array_unique(array_merge($existingIds, $selectedIds));

        $checks = PpicMaterialCheck::with([
                'purchaseOrder',
                'poItem.product.brand',
                'formula.details',
                'uom',
                'reserves.stock.ingredientTechnical',
            ])
            ->whereIn('id', $allIds)
            ->get();

        if ($checks->isEmpty()) {
            return response()->json(['error' => 'Check tidak ditemukan.'], 422);
        }

        $first = $checks->first();
        $product_id = $first->poItem->product_id ?? null;
        $formula_id = $first->formula_id ?? null;
        $netto = (float) $first->netto_produk;
        $uom_id = $first->uom_id ?? null;

        $actualUom = 'gr';
        $kgFactor = 0.001;
        if ($first->uom) {
            $actualUom = $first->uom->symbol;
            $kgFactor = in_array($actualUom, ['kg', 'L']) ? 1 : 0.001;
        }
        $uomSymbol = $actualUom;

        // Pre-load unlimited ingredient IDs for all checks
        $allFormulaDetailIds = $checks->flatMap(fn($c) => $c->formula?->details?->pluck('ingredient_master_id') ?? collect())->unique();
        $unlimitedMasterIds = [];
        if ($allFormulaDetailIds->isNotEmpty()) {
            $unlimitedMasterIds = IngredientsTechnical::whereIn('ingredient_master_id', $allFormulaDetailIds)
                ->where('is_unlimited', true)
                ->pluck('ingredient_master_id')
                ->unique()
                ->toArray();
        }

        $poItemsData = $checks->map(function($c) use ($production, $unlimitedMasterIds) {
            $consumedByOthers = $c->productions()
                ->where('id', '!=', $production->id)
                ->sum('qty_production')
                + ProductionPoItem::where('check_id', $c->id)
                    ->where('production_id', '!=', $production->id)
                    ->sum('qty');
            $available = $c->qty_produksi - $consumedByOthers;
            if ($available < 0) $available = 0;

            $formulaDetails = $c->formula->details ?? collect();
            $totalIngredients = $formulaDetails->count();
            $formulaIngredientIds = $formulaDetails->pluck('ingredient_master_id')->unique()->toArray();

            $bookedIngredientIds = $c->reserves
                ->where('status', '!=', 'Cancelled')
                ->pluck('stock.ingredientTechnical.ingredient_master_id')
                ->unique();

            $checkUnlimited = array_intersect($unlimitedMasterIds, $formulaIngredientIds);
            $booking = $bookedIngredientIds->count();
            $cukup = $bookedIngredientIds->merge($checkUnlimited)->unique()->count();
            $kurang = max(0, $totalIngredients - $cukup);

            return [
                'id' => $c->id,
                'check_ids' => [$c->id],
                'checks_detail' => [['id' => $c->id, 'po_id' => $c->po_id, 'po_item_id' => $c->po_item_id]],
                'po' => $c->purchaseOrder->po_number ?? '-',
                'product' => ($c->poItem->product->brand->brand_name ?? '') . ' ' . ($c->poItem->product->name ?? ''),
                'formula' => $c->formula->formula_no ?? '-',
                'netto' => (float)$c->netto_produk,
                'uom' => $c->uom->symbol ?? 'gr',
                'uom_id' => $c->uom_id,
                'po_id' => $c->po_id,
                'po_item_id' => $c->po_item_id,
                'product_id' => $c->poItem->product_id ?? '',
                'formula_id' => $c->formula_id,
                'qty_remaining' => (float)$available,
                'overhead_type' => $c->overhead_type ?? 'None',
                'overhead_value' => (float)($c->overhead_value ?? 0),
                'bb_cukup' => $cukup,
                'bb_kurang' => $kurang,
                'bb_booking' => $booking,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'poItemsData' => $poItemsData,
            'product_id' => $product_id,
            'formula_id' => $formula_id,
            'netto' => $netto,
            'uom_id' => $uom_id,
            'uomSymbol' => $uomSymbol,
            'kgFactor' => $kgFactor,
            'overhead_type' => $first->overhead_type ?? 'None',
            'overhead_value' => (float)($first->overhead_value ?? 0),
        ]);
    }

    public function update(Request $request, Production $production)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        $validated = $request->validate([
            'po_items' => 'nullable|array',
            'po_items.*.check_id' => 'required|exists:t_ppic_material_check,id',
            'po_items.*.po_id' => 'required|exists:t_purchase_orders,id',
            'po_items.*.po_item_id' => 'required|exists:t_purchase_orders_items,id',
            'po_items.*.qty' => 'required|numeric|min:0.001',
            'product_id' => 'nullable|exists:m_products,id',
            'formula_id' => 'nullable|exists:t_formula,id',
            'netto' => 'nullable|numeric',
            'uom_id' => 'nullable|exists:m_uom,id',
            'qty_production' => 'nullable|numeric|min:0',
            'total_production' => 'nullable|numeric|min:0',
            'total_lot' => 'nullable|numeric|min:0',
            'machine_id' => 'nullable|exists:m_resource_machine,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|exists:t_production_items,id',
            'items.*.batch_no' => 'required|string',
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.machine_id' => 'required|exists:m_resource_machine,id',
            'items.*.production_date' => 'nullable|date',
        ]);

        $production->update([
            'product_id' => $validated['product_id'] ?? $production->product_id,
            'formula_id' => $validated['formula_id'] ?? $production->formula_id,
            'netto' => $validated['netto'] ?? $production->netto,
            'uom_id' => $validated['uom_id'] ?? $production->uom_id,
            'qty_production' => $validated['qty_production'] ?? $production->qty_production,
            'total_production' => $validated['total_production'] ?? $production->total_production,
            'total_lot' => $validated['total_lot'] ?? $production->total_lot,
            'machine_id' => $validated['machine_id'],
            'notes' => $validated['notes'] ?? $production->notes,
        ]);

        // Replace pivot rows if po_items was sent
        if (!empty($validated['po_items'])) {
            $poQtySum = collect($validated['po_items'])->sum('qty');
            $production->update(['qty_po' => $poQtySum]);
            $production->poItems()->delete();
            foreach ($validated['po_items'] as $pi) {
                $production->poItems()->create([
                    'check_id' => $pi['check_id'],
                    'po_id' => $pi['po_id'],
                    'po_item_id' => $pi['po_item_id'],
                    'qty' => $pi['qty'],
                ]);
            }
        }

        // Update batch items: update existing, create new, delete removed
        $updatedIds = [];
        foreach ($validated['items'] as $item) {
            if (!empty($item['id'])) {
                $prodItem = $production->items()->find($item['id']);
                if ($prodItem) {
                    $prodItem->update([
                        'batch_no' => $item['batch_no'],
                        'qty' => $item['qty'],
                        'machine_id' => $item['machine_id'],
                        'production_date' => $item['production_date'] ?? null,
                        'notes' => $item['notes'] ?? $prodItem->notes,
                        'status' => $item['status'] ?? $prodItem->status,
                    ]);
                    $updatedIds[] = $item['id'];
                }
            } else {
                $prodItem = $production->items()->create([
                    'batch_no' => $item['batch_no'],
                    'lot_total' => 1,
                    'qty' => $item['qty'],
                    'qty_produced' => 0,
                    'qty_rejected' => 0,
                    'uom_id' => $validated['uom_id'],
                    'machine_id' => $item['machine_id'],
                    'production_date' => $item['production_date'] ?? null,
                    'status' => 'pending',
                ]);
                $updatedIds[] = $prodItem->id;
            }
        }
        // Delete batch items not in the updated list
        $production->items()->whereNotIn('id', $updatedIds)->delete();

        return redirect()->route('ppic.produksi.index')
            ->with('success', 'Produksi ' . $production->production_no . ' berhasil diperbarui.');
    }

    public function showItem(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $item->load([
            'production.check.purchaseOrder.customer',
            'production.check.poItem.product.brand',
            'production.check.formula',
            'production.check.uom',
            'production.poItems.check.purchaseOrder.customer',
            'production.poItems.check.poItem.product.brand',
            'production.poItems.check.formula',
            'production.poItems.check.uom',
            'production.machine',
            'production.creator',
            'machine',
        ]);

        $production = $item->production;
        $check = $production?->check ?? $production?->poItems->first()?->check;

        $uomSymbol = $check?->uom?->symbol ?? 'gr';
        $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;

        $machines = ResourceMachine::where('status', 'Active')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);

        $prod = $item->production;
        $totalProduksiGram = (float)($prod?->total_production ?? 0);
        $batchQtyGram = (float)$item->qty * 1000;

        $bahanBaku = collect();
        $check = $check ?? $prod?->check;
        if ($check && $totalProduksiGram > 0) {
            $check->load(['details.ingredientMaster', 'details.supplier', 'details.formulaDetail']);
            $reserveIds = $check->details->pluck('stock_reserve_id')->filter()->unique()->toArray();
            $stockData = collect();
            if (!empty($reserveIds)) {
                $stockData = DB::table('t_stock_reserve as sr')
                    ->join('t_stock as s', 'sr.stock_id', '=', 's.id')
                    ->leftJoin('m_supplier as sup', 's.supplier_id', '=', 'sup.id')
                    ->whereIn('sr.id', $reserveIds)
                    ->select('sr.id as reserve_id', 's.batch_number', 'sup.supplier_name as supplier_name')
                    ->get()
                    ->keyBy('reserve_id');
            }

            $penimbanganData = \App\Models\Penimbangan::where('production_item_id', $item->id)
                ->get()
                ->keyBy('check_detail_id');

            $bahanBaku = $check->details->map(function ($dt) use ($batchQtyGram, $totalProduksiGram, $uomSymbol, $stockData, $penimbanganData) {
                $qtyKebutuhanTotal = (float)($dt->qty_kebutuhan ?? 0);
                $qtyBatch = $totalProduksiGram > 0 ? ($qtyKebutuhanTotal * $batchQtyGram / $totalProduksiGram) : 0;
                $sd = $stockData->get($dt->stock_reserve_id);
                $pnm = $penimbanganData->get($dt->id);
                return [
                    'nama_bahan'   => $dt->ingredientMaster?->name ?? '-',
                    'supplier'     => $sd?->supplier_name ?? $dt->supplier?->name ?? '-',
                    'batch_no'     => $sd?->batch_number ?? '-',
                    'qty'          => $qtyBatch,
                    'uom'          => $uomSymbol,
                    'qty_actual'   => $pnm ? (float)$pnm->qty_actual : null,
                ];
            })->filter(function ($row) {
                return $row['nama_bahan'] !== '-';
            })->values();
        }

        $page = 'PPIC - Detail Batch';
        return view('pages.admin.ppic.produksi.show-item', compact('page', 'item', 'kgFactor', 'uomSymbol', 'machines', 'check', 'bahanBaku'));
    }

    public function apiChecks(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $search = $request->input('search');

        $query = PpicMaterialCheck::with([
            'purchaseOrder',
            'poItem.product.brand',
            'poItem.uom',
            'formula.details',
            'uom',
            'reserves.stock.ingredientTechnical.ingredientMaster',
        ]);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->whereHas('purchaseOrder', function($po) use ($search) {
                    $po->where('po_number', 'like', "%{$search}%");
                })
                ->orWhereHas('poItem.product', function($p) use ($search) {
                    $p->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('poItem.product.brand', function($b) use ($search) {
                    $b->where('brand_name', 'like', "%{$search}%");
                })
                ->orWhereHas('formula', function($f) use ($search) {
                    $f->where('formula_no', 'like', "%{$search}%");
                });
            });
        }

        $checks = $query->orderByDesc('created_at')
            ->paginate(20);

        // Pre-load unlimited ingredient master IDs (setelah paginasi)
        $allFormulaDetailIds = $checks->getCollection()->flatMap(fn($c) => $c->formula?->details?->pluck('ingredient_master_id') ?? collect())->unique();
        $unlimitedMasterIds = [];
        if ($allFormulaDetailIds->isNotEmpty()) {
            $unlimitedMasterIds = IngredientsTechnical::whereIn('ingredient_master_id', $allFormulaDetailIds)
                ->where('is_unlimited', true)
                ->pluck('ingredient_master_id')
                ->unique()
                ->toArray();
        }

        $mapped = $checks->getCollection()->filter(function ($c) use ($unlimitedMasterIds) {
            $oldProduced = $c->productions()->sum('qty_production');
            $pivotProduced = ProductionPoItem::where('check_id', $c->id)->sum('qty');
            $remaining = $c->qty_produksi - $oldProduced - $pivotProduced;
            if ($remaining <= 0) return false;

            $formulaDetails = $c->formula->details ?? collect();
            $totalIngredients = $formulaDetails->count();
            if ($totalIngredients === 0) return false;

            $bookedIngredientIds = $c->reserves
                ->where('status', '!=', 'Cancelled')
                ->pluck('stock.ingredientTechnical.ingredient_master_id')
                ->unique();

            $checkUnlimited = array_intersect($unlimitedMasterIds, $formulaDetails->pluck('ingredient_master_id')->unique()->toArray());
            $cukupCount = $bookedIngredientIds->merge($checkUnlimited)->unique()->count();
            $pct = $cukupCount / $totalIngredients;

            return $pct >= 0.8;
        })->map(function ($c) use ($unlimitedMasterIds) {
            $oldProduced = $c->productions()->sum('qty_production');
            $pivotProduced = ProductionPoItem::where('check_id', $c->id)->sum('qty');
            $remaining = $c->qty_produksi - $oldProduced - $pivotProduced;
            $po = $c->purchaseOrder->po_number ?? 'PO#' . $c->po_id;
            $qty = rtrim(rtrim(number_format($remaining, 3, '.', ''), '0'), '.');

            $formulaDetails = $c->formula->details ?? collect();
            $totalIngredients = $formulaDetails->count();
            $formulaIngredientIds = $formulaDetails->pluck('ingredient_master_id')->unique()->toArray();

            $bookedIngredientIds = $c->reserves
                ->where('status', '!=', 'Cancelled')
                ->pluck('stock.ingredientTechnical.ingredient_master_id')
                ->unique();

            $checkUnlimited = array_intersect($unlimitedMasterIds, $formulaIngredientIds);
            $booking = $bookedIngredientIds->count();
            $cukup = $bookedIngredientIds->merge($checkUnlimited)->unique()->count();
            $kurang = max(0, $totalIngredients - $cukup);

            $productName = $c->poItem && $c->poItem->product
                ? ($c->poItem->product->brand->brand_name ?? '') . ' ' . $c->poItem->product->name
                : '-';
            $formulaNo = $c->formula->formula_no ?? '-';

            return [
                'id' => $c->id,
                'text' => "{$po} — {$productName} ({$formulaNo}, sisa {$qty})",
                'po' => $po,
                'product' => $productName,
                'formula' => $formulaNo,
                'netto' => $c->netto_produk,
                'uom' => $c->uom?->symbol ?? 'pcs',
                'uom_id' => $c->uom_id,
                'qty_po' => $c->poItem->qty ?? 0,
                'qty_remaining' => $qty,
                'qty_prod' => $c->qty_produksi,
                'po_id' => $c->po_id,
                'po_item_id' => $c->po_item_id,
                'product_id' => $c->poItem->product_id ?? '',
                'formula_id' => $c->formula_id,
                'overhead_type' => $c->overhead_type,
                'overhead_value' => (float) $c->overhead_value,
                'total_produksi' => (float) ($c->total_produksi ?? 0),
                'uom_satuan' => 'gr',
                'bb_cukup' => $cukup,
                'bb_kurang' => $kurang,
                'bb_booking' => $booking,
            ];
        })->values();

        return response()->json([
            'results' => $mapped,
            'pagination' => [
                'more' => $checks->currentPage() < $checks->lastPage(),
            ],
        ]);
    }

    public function updateItem(Request $request, ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $request->validate([
            'qty' => 'nullable|numeric|min:0',
            'production_date' => 'nullable|date',
            'expired_date' => 'nullable|date',
            'machine_id' => 'nullable|exists:m_resource_machine,id',
            'status' => 'nullable|in:pending,planned,in_progress,completed,rejected',
        ]);

        $data = array_filter($request->only(['qty', 'production_date', 'expired_date', 'machine_id', 'status']), fn($v) => !is_null($v));

        if (empty($data)) {
            return response()->json(['message' => 'Tidak ada data yang diubah.'], 422);
        }

        // Convert qty back to stored unit
        if (isset($data['qty'])) {
            $item->load('production.check.uom');
            $uomSymbol = optional(optional($item->production)->check)->uom->symbol ?? 'gr';
            $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;
            $data['qty'] = (float)$data['qty'] * $kgFactor;
        }

        $item->update($data);

        return response()->json(['success' => true, 'message' => 'Item produksi berhasil diperbarui.']);
    }

    public function updateRencana(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $request->validate([
            'production_date' => 'nullable|date',
            'status' => 'nullable|in:pending,planned,in_progress,completed,rejected',
        ]);

        $data = array_filter($request->only(['production_date', 'status']), fn($v) => !is_null($v));
        if (empty($data)) {
            return response()->json(['message' => 'Tidak ada data yang diubah.'], 422);
        }

        $item = ProductionItem::findOrFail($id);
        $item->update($data);

        if ($request->has('status')) {
            $poStatus = match ($request->status) {
                'pending' => 'pending',
                'planned' => 'process',
                'in_progress' => 'process',
                'completed' => 'finish',
                'rejected' => 'pending',
            };
            $production = $item->production;
            $poItem = $production->poItem;
            if (!$poItem) {
                $poItem = $production->poItems()->first()?->poItem;
            }
            if ($poItem) {
                $poItem->status_po_ingredient = $poStatus;
                $poItem->status_po_packaging = $poStatus;
                $poItem->save();
            }

            Log::info("log po status", [$item->production, $poItem]);

        }

        return response()->json(['success' => true, 'message' => 'Rencana produksi berhasil diperbarui.']);
    }

    public function updateNotes(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $request->validate(['notes' => 'nullable|string|max:1000']);

        $item = ProductionItem::findOrFail($id);
        $item->notes = $request->notes;
        $item->save();

        return response()->json(['success' => true, 'message' => 'Keterangan berhasil disimpan.']);
    }

    public function destroyItem(ProductionItem $item)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);

        if ($item->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Hanya item dengan status Pending yang dapat dihapus.'], 422);
        }

        $production = $item->production;
        $netto = (float) ($production->netto ?? 1);
        $kgFactor = 0.001;
        $item->delete();

        $remainingItems = $production->items()->where('status', '!=', 'rejected')->get();

        if ($remainingItems->count() === 0) {
            $production->poItems()->delete();
            $production->delete();
        } else {
            $production->update(['total_lot' => $remainingItems->count()]);

            $remainingTotalUnit = $remainingItems->sum(function($i) use ($netto, $kgFactor) {
                return $i->qty / ($netto * $kgFactor);
            });
            $poItems = $production->poItems;
            $poItemsTotal = $poItems->sum('qty');

            if ($poItemsTotal > 0) {
                foreach ($poItems as $poi) {
                    $proportion = $poi->qty / $poItemsTotal;
                    $newQty = round($remainingTotalUnit * $proportion, 3);
                    $poi->update(['qty' => max($newQty, 0)]);
                }
            }

            $newQtyPo = $production->poItems()->sum('qty');
            $production->update([
                'qty_po' => $newQtyPo,
                'qty_production' => $newQtyPo,
                'total_production' => $newQtyPo,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Item produksi berhasil dihapus.']);
    }

    public function printRencana(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $query = $this->buildPrintQuery($request);
        $items = $query->get();
        $user  = Auth::user();

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $fmtDateId = function($date) use ($months) {
            if (!$date) return '-';
            $t = strtotime($date);
            return date('d', $t) . ' ' . $months[(int)date('m', $t) - 1] . ' ' . date('Y', $t);
        };

        $periode = $fmtDateId($request->date_start) . ' s/d ' . $fmtDateId($request->date_end);

        $pdf = new ProduksiRencanaPrintFpdf($items, $user, $periode);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $items = $this->buildPrintQuery($request)->get();

        $kop = KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
        ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();

        $items->load([
            'production.formula.specification.packagingType',
            'production.check.formula.details.ingredientMaster',
            'production.check.formula.details.supplier',
            'production.check.reserves.stock.ingredientTechnical.ingredientMaster',
            'production.check.reserves.stock.uom',
            'production.poItems.check.purchaseOrder',
        ]);

        $pdf = new \App\Fpdf\PenimbangBatchFpdf(
            $kop,
            $items,
            $kop?->preparedBy?->employee?->signature,
            $kop?->reviewedBy?->employee?->signature,
            $kop?->approvedBy?->employee?->signature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printBatch_OLD(Request $request)
    {
        // Kept for reference — replaced by App\Fpdf\PenimbangBatchFpdf
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $items = $this->buildPrintQuery($request)->get();
        $kop = KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
        ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $items->load([
            'production.formula.specification.packagingType',
            'production.check.formula.details.ingredientMaster',
            'production.check.formula.details.supplier',
            'production.check.reserves.stock.ingredientTechnical.ingredientMaster',
            'production.check.reserves.stock.uom',
            'production.poItems.check.purchaseOrder',
        ]);

        $pageW = 210;
        $pageH = 297;
        $margin = 8;
        $colW = $pageW - $margin * 2;

        $fmt = function($v) {
            $v = (float)$v;
            if ($v == (int)$v) return number_format($v, 0, ',', '.');
            return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
        };
        $fmtDateId = function($date) {
            if (!$date) return '-';
            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $t = strtotime($date);
            return date('d', $t) . ' ' . $months[(int)date('m', $t) - 1] . ' ' . date('Y', $t);
        };

        Fpdf::SetMargins($margin, $margin, $margin);
        Fpdf::SetAutoPageBreak(true, 15);
        Fpdf::AliasNbPages();

        foreach ($items as $idx => $pi) {
            $prod = $pi->production;
            $formula = $prod->formula ?? null;
            $spec = $formula?->specification;
            $check = $prod?->check ?? $prod?->poItems->first()?->check;
            $formulaDetails = $check?->formula?->details ?? collect();
            $reserves = $check?->reserves()->where('status', '!=', 'Cancelled')
                ->with('stock.ingredientTechnical.ingredientMaster', 'stock.uom')
                ->get();
            $reservesByIng = $reserves->groupBy('stock.ingredientTechnical.ingredient_master_id');
            $poItem = $check?->poItem;

            $multiPoNumber = $prod?->poItems->pluck('check.purchaseOrder.po_number')->filter()->unique()->implode(', ');

            if ($idx > 0) {
                Fpdf::AddPage('P', 'A4');
            } else {
                Fpdf::AddPage('P', 'A4');
            }

            // Watermark
            $wmPath = public_path('assets/watermak.png');
            if (file_exists($wmPath)) {
                Fpdf::Image($wmPath, ($pageW - 80) / 2, ($pageH - 50) / 2, 80, 50);
            }

            // === KOP TABLE ===
            $m = $margin;
            $totalW = $pageW - $m * 2;
            $cW = $totalW / 4;
            $x1 = $m;
            $x2 = $m + $cW;
            $x3 = $m + $cW * 2;
            $x4 = $m + $cW * 3;
            $cols = [$x1, $x2, $x3, $x4];

            $kopNumber = $kop->number ?? 'Lamp.PD.144.1.R3';
            $kopEffectiveDate = $kop ? \Carbon\Carbon::parse($kop->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '10 Oktober 2024';
            $kopPreparedBy = $kop->preparedBy?->name ?? '-';
            $kopReviewedBy = $kop->reviewedBy?->name ?? '-';
            $kopApprovedBy = $kop->approvedBy?->name ?? '-';
            $kopReplacesNumber = $kop->replaces->number ?? 'Lamp.PD.144.1.R2';

            Fpdf::SetDrawColor(0, 0, 0);
            Fpdf::SetLineWidth(0.3);
            Fpdf::SetTextColor(0, 0, 0);

            $rw = [14, 10, 10, 7, 12, 7, 7];
            $sy = Fpdf::GetY();

            // Row 1 (h=14)
            $r1y = $sy;
            Fpdf::Rect($x1, $r1y, $cW, 34);
            $lPath = public_path('assets/logo.png');
            if (file_exists($lPath)) {
                list($lW, $lH) = getimagesize($lPath);
                $imgW = 30;
                $imgH = $imgW * $lH / $lW;
                if ($imgH > 20) { $imgH = 20; $imgW = $imgH * $lW / $lH; }
                $imgX = $x1 + ($cW - $imgW) / 2;
                $imgY = $r1y + (34 - $imgH) / 2;
                Fpdf::Image($lPath, $imgX, $imgY, $imgW, $imgH);
            }
            Fpdf::Rect($x2, $r1y, $cW * 2, 24);
            Fpdf::SetFont('Arial', 'B', 12);
            Fpdf::SetXY($x2, $r1y + 3);
            Fpdf::Cell($cW * 2, 6, 'LAMPIRAN', 0, 0, 'C');
            Fpdf::SetFont('Arial', '', 8);
            Fpdf::SetXY($x2, $r1y + 10);
            Fpdf::Cell($cW * 2, 5, 'Catatan Pengolahan Batch', 0, 0, 'C');
            Fpdf::Rect($x4, $r1y, $cW, $rw[0]);
            Fpdf::SetFont('Arial', 'B', 9);
            Fpdf::SetXY($x4, $r1y + 3);
            Fpdf::Cell($cW, 6, 'Halaman ' . Fpdf::PageNo() . ' / {nb}', 0, 0, 'C');

            // Row 2 (h=7)
            $r2y = $sy + 14;
            Fpdf::Rect($x4, $r2y, $cW, $rw[1]);
            Fpdf::SetFont('Arial', 'B', 9);
            Fpdf::SetXY($x4 + 2, $r2y + 0.5);
            Fpdf::Cell($cW - 4, 3, 'Nomor:', 0, 0, 'L');
            Fpdf::SetFont('Arial', '', 8);
            Fpdf::SetXY($x4 + 2, $r2y + 5);
            Fpdf::Cell($cW - 4, 3, $kopNumber, 0, 0, 'L');

            // Row 3 (h=7)
            $r3y = $sy + 24;
            Fpdf::Rect($x2, $r3y, $cW, $rw[2]);
            Fpdf::SetFillColor(255, 0, 0);
            Fpdf::SetTextColor(255, 255, 255);
            Fpdf::SetFont('Arial', 'B', 9);
            Fpdf::SetXY($x2, $r3y + 1);
            Fpdf::Cell($cW, 5, 'Departemen', 0, 0, 'C', true);
            Fpdf::Rect($x3, $r3y, $cW, $rw[2]);
            Fpdf::SetXY($x3, $r3y + 1);
            Fpdf::Cell($cW, 5, 'Produksi', 0, 0, 'C', true);
            Fpdf::Rect($x4, $r3y, $cW, $rw[2]);
            Fpdf::SetFillColor(255, 255, 255);
            Fpdf::SetTextColor(0, 0, 0);
            Fpdf::SetFont('Arial', 'B', 9);
            Fpdf::SetXY($x4, $r3y + 0.5);
            Fpdf::Cell($cW, 3, 'Tanggal Berlaku', 0, 0, 'C');
            Fpdf::SetFont('Arial', '', 8);
            Fpdf::SetXY($x4, $r3y + 6);
            Fpdf::Cell($cW, 3, $kopEffectiveDate, 0, 0, 'C');

            // Row 4 (h=7): Signature headers
            $r4y = $sy + 34;
            $headers = ['Disusun Oleh', 'Diperiksa Oleh', 'Disetujui Oleh', 'Mengganti Nomor'];
            foreach ($headers as $i => $h) {
                Fpdf::Rect($cols[$i], $r4y, $cW, $rw[3]);
                Fpdf::SetFont('Arial', 'B', 9);
                Fpdf::SetXY($cols[$i], $r4y + 1);
                Fpdf::Cell($cW, 5, $h, 0, 0, 'C');
            }

            // Row 5 (h=12): Signatures + names
            $r5y = $sy + 41;
            $sigNames = [$kopPreparedBy, $kopReviewedBy, $kopApprovedBy, $kopReplacesNumber];
            $sigImgs = [$preparedBySignature, $reviewedBySignature, $approvedBySignature, null];
            foreach ($sigImgs as $i => $sImg) {
                Fpdf::Rect($cols[$i], $r5y, $cW, $rw[4]);
                if ($i < 3 && $sImg) {
                    $sPath = \Storage::disk('public')->path(preg_replace('#^storage/#', '', $sImg));
                    if (file_exists($sPath)) {
                        $imgW2 = 15;
                        $imgH2 = 6;
                        $imgX2 = $cols[$i] + ($cW - $imgW2) / 2;
                        Fpdf::Image($sPath, $imgX2, $r5y + 1, $imgW2, $imgH2);
                    }
                }
                if ($i === 3) {
                    Fpdf::SetFont('Arial', 'B', 9);
                    Fpdf::SetXY($cols[$i], $r5y + ($rw[4] - 5) / 2);
                    Fpdf::Cell($cW, 5, $sigNames[$i], 0, 0, 'C');
                } else {
                    Fpdf::SetFont('Arial', 'B', 6);
                    Fpdf::SetXY($cols[$i], $r5y + $rw[4] - 3);
                    Fpdf::Cell($cW, 3, $sigNames[$i], 0, 0, 'C');
                }
            }

            // Row 6 (h=7): Tanggal
            $r6y = $sy + 53;
            foreach ($cols as $i => $cx) {
                Fpdf::Rect($cx, $r6y, $cW, $rw[5]);
                Fpdf::SetFont('Arial', 'B', 9);
                Fpdf::SetXY($cx, $r6y + 1);
                Fpdf::Cell($cW, 5, 'Tanggal', 0, 0, 'C');
            }

            // Row 7 (h=7): Dates
            $r7y = $sy + 60;
            for ($i = 0; $i < 4; $i++) {
                Fpdf::Rect($cols[$i], $r7y, $cW, $rw[6]);
                Fpdf::SetFont('Arial', '', 9);
                Fpdf::SetXY($cols[$i], $r7y + 1);
                Fpdf::Cell($cW, 5, $kopEffectiveDate, 0, 0, 'C');
            }

            Fpdf::SetTextColor(0, 0, 0);
            Fpdf::SetFillColor(255, 255, 255);
            Fpdf::SetY($r7y + $rw[6]);

            // === PRODUCT INFO TABLE ===
            $productName = $pi->product_name ?? '';
            $brandName = $pi->brand_name ?? '';
            $displayProductName = $brandName ? "{$brandName} {$productName}" : $productName;
            $batchNo = $pi->batch_no ?? '';
            $batchSize = $pi->qty ? $pi->qty . ' gr' : '';
            $formType = $spec?->form_types ?? '';
            $packaging = $spec?->packagingType?->package_name ?? '';
            $productionDate = $pi->production_date ? \Carbon\Carbon::parse($pi->production_date)->locale('id')->isoFormat('D MMMM YYYY') : '';
            $formulaNo = $formula?->formula_no ?? '';

            Fpdf::SetY(Fpdf::GetY() + 8);

            // Header: FORMULIR PERMINTAAN BAHAN
            $tw = $pageW - $m * 2;
            Fpdf::SetFont('Arial', 'B', 10);
            Fpdf::SetFillColor(255, 255, 255);
            Fpdf::SetTextColor(0, 0, 0);
            Fpdf::SetLineWidth(0.3);
            
            // Row 1: Title + NO/TANGGAL
            $titleY = Fpdf::GetY();
            $titleH = 12;
            $titleW = $tw * 0.7;
            $noW = $tw * 0.3;
            
            // Title cell (left)
            Fpdf::Rect($m, $titleY, $titleW, $titleH);
            Fpdf::SetXY($m, $titleY + 3);
            Fpdf::Cell($titleW, 6, 'FORMULIR PERMINTAAN BAHAN', 0, 0, 'C');
            
            // NO + TANGGAL cell (right)
            Fpdf::Rect($m + $titleW, $titleY, $noW, $titleH / 2);
            Fpdf::Rect($m + $titleW, $titleY + $titleH / 2, $noW, $titleH / 2);
            Fpdf::SetFont('Arial', '', 7);
            Fpdf::SetXY($m + $titleW + 2, $titleY + 1);
            Fpdf::Cell($noW - 4, 3, 'NO          :', 0, 0, 'L');
            Fpdf::SetXY($m + $titleW + 2, $titleY + $titleH / 2 + 1);
            Fpdf::Cell($noW - 4, 3, 'TANGGAL :', 0, 0, 'L');
            
            Fpdf::SetY($titleY + $titleH);
            
            // Row 2: Header columns
            $hdrY = Fpdf::GetY();
            $hdrH = 10;
            $colProd = [
                40,  // Nama Produk
                20,  // NO BATCH
                25,  // UKURAN BATCH (GR)
                25,  // BENTUK SEDIAAN
                40,  // UKURAN KEMASAN
                44   // TANGGAL PENYERAHAN
            ];
            
            $prodHeaders = ['Nama Produk', 'NO BATCH', "UKURAN\nBATCH (GR)", 'BENTUK SEDIAAN', 'UKURAN KEMASAN', 'TANGGAL PENYERAHAN'];
            
            // Draw headers dengan border (tanpa kolom NO)
            Fpdf::SetFont('Arial', 'B', 7);
            Fpdf::SetFillColor(255, 255, 255);
            
            // Kolom header langsung dari Nama Produk
            $xPos = $m;
            foreach ($prodHeaders as $i => $h) {
                Fpdf::Rect($xPos, $hdrY, $colProd[$i], $hdrH);
                if (strpos($h, "\n") !== false) {
                    // Multiline header: gunakan MultiCell, center vertikal
                    $lines = explode("\n", $h);
                    $totalLineH = count($lines) * 3.5;
                    $startY = $hdrY + ($hdrH - $totalLineH) / 2;
                    foreach ($lines as $li => $lv) {
                        Fpdf::SetXY($xPos, $startY + $li * 3.5);
                        Fpdf::Cell($colProd[$i], 3.5, $lv, 0, 0, 'C');
                    }
                } else {
                    Fpdf::SetXY($xPos, $hdrY + ($hdrH - 4) / 2);
                    Fpdf::Cell($colProd[$i], 4, $h, 0, 0, 'C');
                }
                $xPos += $colProd[$i];
            }
            
            // Row 3: Data - hitung tinggi dinamis dari panjang nama produk
            $dataY = $hdrY + $hdrH;
            $lineH = 3.5;
            $nameColW = $colProd[0] - 2;
            Fpdf::SetFont('Arial', '', 7);
            // Hitung jumlah baris wrap nama produk
            $nameWords = explode(' ', $displayProductName);
            $nameLine = '';
            $nameLines = [];
            foreach ($nameWords as $nw) {
                $test = $nameLine === '' ? $nw : $nameLine . ' ' . $nw;
                if (Fpdf::GetStringWidth($test) > $nameColW) {
                    if ($nameLine !== '') { $nameLines[] = $nameLine; $nameLine = $nw; }
                    else { $nameLines[] = $nw; $nameLine = ''; }
                } else { $nameLine = $test; }
            }
            if ($nameLine !== '') $nameLines[] = $nameLine;
            $nbNameLines = max(1, count($nameLines));
            $dataH = max(10, $nbNameLines * $lineH + 4);

            $xPos = $m;
            
            // Nama Produk
            Fpdf::Rect($xPos, $dataY, $colProd[0], $dataH);
            $lineY = $dataY + 2;
            foreach ($nameLines as $nl) {
                Fpdf::SetXY($xPos + 1, $lineY);
                Fpdf::Cell($nameColW, $lineH, $nl, 0, 0, 'L');
                $lineY += $lineH;
            }
            $xPos += $colProd[0];
            
            // NO BATCH
            Fpdf::Rect($xPos, $dataY, $colProd[1], $dataH);
            Fpdf::SetXY($xPos, $dataY + ($dataH - 4) / 2);
            Fpdf::Cell($colProd[1], 4, $batchNo, 0, 0, 'C');
            $xPos += $colProd[1];
            
            // UKURAN BATCH
            Fpdf::Rect($xPos, $dataY, $colProd[2], $dataH);
            Fpdf::SetXY($xPos, $dataY + ($dataH - 4) / 2);
            Fpdf::Cell($colProd[2], 4, $batchSize, 0, 0, 'C');
            $xPos += $colProd[2];
            
            // BENTUK SEDIAAN
            Fpdf::Rect($xPos, $dataY, $colProd[3], $dataH);
            Fpdf::SetXY($xPos, $dataY + ($dataH - 4) / 2);
            Fpdf::Cell($colProd[3], 4, $formType, 0, 0, 'C');
            $xPos += $colProd[3];
            
            // UKURAN KEMASAN
            Fpdf::Rect($xPos, $dataY, $colProd[4], $dataH);
            Fpdf::SetXY($xPos, $dataY + ($dataH - 4) / 2);
            Fpdf::Cell($colProd[4], 4, $packaging, 0, 0, 'C');
            $xPos += $colProd[4];
            
            // TANGGAL PENYERAHAN
            Fpdf::Rect($xPos, $dataY, $colProd[5], $dataH);
            
            Fpdf::SetY($dataY + $dataH + 6);

            Fpdf::SetTextColor(0, 0, 0);
            Fpdf::SetFillColor(255, 255, 255);

            $batchSize = (float)$pi->qty;
            $uom = $pi->uom_symbol ?? 'gr';
            $kgFactor = in_array($uom, ['kg', 'L']) ? 1 : 0.001;

            // === MATERIAL CHECK TABLE (FORMULIR PERMINTAAN BAHAN) ===
            // Kolom: NO | NO BATCH BB | Fase | NAMA BAHAN | SUPPLIER | JUMLAH KEBUTUHAN | SATUAN | PARAF
            $hdr = ['NO', 'NO BATCH BB', 'Fase', 'NAMA BAHAN', 'SUPPLIER', "JUMLAH\nKEBUTUHAN", 'SATUAN', 'PARAF'];
            $cw  = [8,    26,            10,     42,           40,         25,                  13,        30];
            $tw  = array_sum($cw);

            // Header row
            Fpdf::SetLineWidth(0.3);
            Fpdf::SetFont('Arial', 'B', 7);
            Fpdf::SetFillColor(255, 255, 255);
            Fpdf::SetTextColor(0, 0, 0);
            Fpdf::SetX($margin);
            foreach ($hdr as $j => $h) {
                Fpdf::Rect($margin + array_sum(array_slice($cw, 0, $j)), Fpdf::GetY(), $cw[$j], 7);
            }
            $hdrStartY = Fpdf::GetY();
            $xh2 = $margin;
            foreach ($hdr as $j => $h) {
                if (strpos($h, "\n") !== false) {
                    $lines = explode("\n", $h);
                    $totalLineH = count($lines) * 3.5;
                    $startY2 = $hdrStartY + (7 - $totalLineH) / 2;
                    foreach ($lines as $li => $lv) {
                        Fpdf::SetXY($xh2, $startY2 + $li * 3.5);
                        Fpdf::Cell($cw[$j], 3.5, $lv, 0, 0, 'C');
                    }
                } else {
                    Fpdf::SetXY($xh2, $hdrStartY + (7 - 4) / 2);
                    Fpdf::Cell($cw[$j], 4, $h, 0, 0, 'C');
                }
                $xh2 += $cw[$j];
            }
            Fpdf::SetY($hdrStartY + 7);
            Fpdf::SetTextColor(0, 0, 0);

            // Build batch rows from StockReserve grouped by ingredient
            $detailBatchRows = [];
            foreach ($formulaDetails as $fd) {
                $ingId = $fd->ingredient_master_id;
                $reserves = $reservesByIng->get($ingId, collect());
                $rows = $reserves->map(function ($r) {
                    return [
                        'batch_no' => $r->stock?->batch_number ?? '-',
                        'qty'      => (float)($r->qty_number ?? 0),
                    ];
                })->filter(fn($r) => $r['batch_no'] !== '-' && $r['qty'] > 0)
                  ->unique('batch_no')
                  ->values()
                  ->toArray();
                $detailBatchRows[$fd->id] = $rows;
            }

            $unlimitedIngIds = \App\Models\IngredientsTechnical::whereIn('ingredient_master_id', $formulaDetails->pluck('ingredient_master_id'))
                ->where('is_unlimited', true)
                ->pluck('ingredient_master_id')
                ->unique()
                ->toArray();

            if ($formulaDetails->count() > 0) {
                $totalKebutuhan = 0;
                foreach ($formulaDetails as $d => $fd) {
                    $batchRows = $detailBatchRows[$fd->id] ?? [];
                    $totalSubRows = max(1, count($batchRows));

                    $namaBahan = $fd->ingredientMaster?->name ?? '-';
                    $satuan = $fd->formula->unit ?? $uom;
                    $fase = $fd->phase ?? '-';
                    $isUnlimited = in_array($fd->ingredient_master_id, $unlimitedIngIds);
                    $sup = $fd->supplier;
                    $supplierName = $sup ? trim(($sup->prefix ?? '') . ' ' . ($sup->supplier_name ?? '')) : '-';

                    $totalProduksiGram = $batchSize / $kgFactor;
                    $qtyKebutuhanVal = ((float) $fd->percentage / 100) * $totalProduksiGram;
                    $qtyKebutuhan = $fmt($qtyKebutuhanVal);
                    $totalKebutuhan += $qtyKebutuhanVal;

                    // Pre-calculate rowH untuk setiap sub-row
                    $baseH = 6;
                    $namaW = $cw[3] - 2;
                    $suppW = $cw[4] - 2;
                    Fpdf::SetFont('Arial', '', 6.5);

                    // Hitung wrap untuk nama bahan & supplier (hanya untuk sub-row pertama)
                    $namaWrapMain = [];
                    $suppWrapMain = [];
                    $words = explode(' ', $namaBahan);
                    $line = '';
                    foreach ($words as $w) {
                        $test = $line === '' ? $w : $line . ' ' . $w;
                        if (Fpdf::GetStringWidth($test) > $namaW) {
                            if ($line !== '') { $namaWrapMain[] = $line; $line = $w; }
                            else { $namaWrapMain[] = $w; $line = ''; }
                        } else { $line = $test; }
                    }
                    if ($line !== '') $namaWrapMain[] = $line;

                    $words = explode(' ', $supplierName);
                    $line = '';
                    foreach ($words as $w) {
                        $test = $line === '' ? $w : $line . ' ' . $w;
                        if (Fpdf::GetStringWidth($test) > $suppW) {
                            if ($line !== '') { $suppWrapMain[] = $line; $line = $w; }
                            else { $suppWrapMain[] = $w; $line = ''; }
                        } else { $line = $test; }
                    }
                    if ($line !== '') $suppWrapMain[] = $line;

                    $maxLinesMain = max(count($namaWrapMain), count($suppWrapMain), 1);
                    $rowHFirst = max($baseH, $maxLinesMain * 3 + 2);

                    // Sub-row tambahan (batch ke-2, ke-3, dll) — hanya kolom NO BATCH BB
                    $subRowHeights = [$rowHFirst];
                    for ($r = 1; $r < $totalSubRows; $r++) {
                        $subRowHeights[$r] = $baseH;
                    }
                    $totalIngH = array_sum($subRowHeights);

                    // Page break check — cek apakah total tinggi muat di halaman
                    if (Fpdf::GetY() + $totalIngH > $pageH - 30) {
                        Fpdf::AddPage('P', 'A4');
                        // Redraw header
                        $hdrStartY2 = Fpdf::GetY();
                        $xh2 = $margin;
                        Fpdf::SetFont('Arial', 'B', 7);
                        foreach ($hdr as $j => $h) {
                            Fpdf::Rect($xh2, $hdrStartY2, $cw[$j], 7);
                            $xh2 += $cw[$j];
                        }
                        $xh2 = $margin;
                        foreach ($hdr as $j => $h) {
                            if (strpos($h, "\n") !== false) {
                                $hlines = explode("\n", $h);
                                $totalLH = count($hlines) * 3.5;
                                $sY2 = $hdrStartY2 + (7 - $totalLH) / 2;
                                foreach ($hlines as $li => $lv) {
                                    Fpdf::SetXY($xh2, $sY2 + $li * 3.5);
                                    Fpdf::Cell($cw[$j], 3.5, $lv, 0, 0, 'C');
                                }
                            } else {
                                Fpdf::SetXY($xh2, $hdrStartY2 + (7 - 4) / 2);
                                Fpdf::Cell($cw[$j], 4, $h, 0, 0, 'C');
                            }
                            $xh2 += $cw[$j];
                        }
                        Fpdf::SetY($hdrStartY2 + 7);
                    }

                    $ingStartY = Fpdf::GetY();

                    // Gambar kolom NO sebagai satu Rect besar (merged untuk semua sub-rows)
                    Fpdf::Rect($margin, $ingStartY, $cw[0], $totalIngH);
                    Fpdf::SetFont('Arial', '', 6.5);
                    Fpdf::SetXY($margin, $ingStartY + ($totalIngH - 4) / 2);
                    Fpdf::Cell($cw[0], 4, (string)($d + 1), 0, 0, 'C');

                    // Render setiap sub-row
                    $curY = $ingStartY;
                    for ($r = 0; $r < $totalSubRows; $r++) {
                        $rowH = $subRowHeights[$r];
                        $batchBbNo = count($batchRows) > 0 ? $batchRows[$r]['batch_no'] : '-';

                        $yr = $curY;
                        $xh = $margin + $cw[0]; // mulai setelah kolom NO
                        Fpdf::SetFont('Arial', '', 6.5);

                        // Col 1: NO BATCH BB
                        Fpdf::Rect($xh, $yr, $cw[1], $rowH);
                        Fpdf::SetXY($xh + 1, $yr + ($rowH - 4) / 2);
                        Fpdf::Cell($cw[1] - 2, 4, $batchBbNo, 0, 0, 'L');
                        $xh += $cw[1];

                        // Col 2: Fase (hanya baris pertama)
                        Fpdf::Rect($xh, $yr, $cw[2], $rowH);
                        if ($r === 0) {
                            Fpdf::SetXY($xh, $yr + ($rowH - 4) / 2);
                            Fpdf::Cell($cw[2], 4, $fase, 0, 0, 'C');
                        }
                        $xh += $cw[2];

                        // Col 3: NAMA BAHAN (hanya baris pertama, wrapped)
                        Fpdf::Rect($xh, $yr, $cw[3], $rowH);
                        if ($r === 0 && count($namaWrapMain) > 0) {
                            $lineY = $yr + 1;
                            foreach ($namaWrapMain as $l) {
                                Fpdf::SetXY($xh + 1, $lineY);
                                Fpdf::Cell($namaW, 3, $l, 0, 0, 'L');
                                $lineY += 3;
                            }
                        }
                        $xh += $cw[3];

                        // Col 4: SUPPLIER (hanya baris pertama, wrapped)
                        Fpdf::Rect($xh, $yr, $cw[4], $rowH);
                        if ($r === 0 && count($suppWrapMain) > 0) {
                            $lineY = $yr + 1;
                            foreach ($suppWrapMain as $l) {
                                Fpdf::SetXY($xh + 1, $lineY);
                                Fpdf::Cell($suppW, 3, $l, 0, 0, 'L');
                                $lineY += 3;
                            }
                        }
                        $xh += $cw[4];

                        // Col 5: JUMLAH KEBUTUHAN (hanya baris pertama)
                        Fpdf::Rect($xh, $yr, $cw[5], $rowH);
                        if ($r === 0) {
                            Fpdf::SetXY($xh, $yr + ($rowH - 4) / 2);
                            Fpdf::Cell($cw[5], 4, $qtyKebutuhan, 0, 0, 'C');
                        }
                        $xh += $cw[5];

                        // Col 6: SATUAN (hanya baris pertama)
                        Fpdf::Rect($xh, $yr, $cw[6], $rowH);
                        if ($r === 0) {
                            Fpdf::SetXY($xh, $yr + ($rowH - 4) / 2);
                            Fpdf::Cell($cw[6], 4, $satuan, 0, 0, 'C');
                        }
                        $xh += $cw[6];

                        // Col 7: PARAF
                        Fpdf::Rect($xh, $yr, $cw[7], $rowH);

                        $curY += $rowH;
                    }

                    Fpdf::SetY($curY);
                }

                // Baris Total
                $totalRowH = 7;
                if (Fpdf::GetY() + $totalRowH > $pageH - 20) {
                    Fpdf::AddPage('P', 'A4');
                }
                $yr = Fpdf::GetY();
                $xh = $margin;
                $mergeW = $cw[0] + $cw[1] + $cw[2] + $cw[3] + $cw[4];
                Fpdf::SetFont('Arial', 'B', 7);
                // Merge 5 kolom kiri
                Fpdf::Rect($xh, $yr, $mergeW, $totalRowH);
                Fpdf::SetXY($xh, $yr + 2);
                Fpdf::Cell($mergeW, 4, 'Total', 0, 0, 'C');
                $xh += $mergeW;
                // Jumlah total
                Fpdf::Rect($xh, $yr, $cw[5], $totalRowH);
                Fpdf::SetXY($xh, $yr + 2);
                Fpdf::Cell($cw[5], 4, $fmt($totalKebutuhan), 0, 0, 'C');
                $xh += $cw[5];
                // Satuan
                Fpdf::Rect($xh, $yr, $cw[6], $totalRowH);
                Fpdf::SetXY($xh, $yr + 2);
                Fpdf::Cell($cw[6], 4, $uom, 0, 0, 'C');
                $xh += $cw[6];
                // Paraf
                Fpdf::Rect($xh, $yr, $cw[7], $totalRowH);
                Fpdf::SetY($yr + $totalRowH);

            } else {
                Fpdf::SetFont('Arial', '', 7);
                Fpdf::SetX($margin);
                Fpdf::Cell($tw, 5, 'Tidak ada data material', 1, 1, 'C');
            }

            // Ln setelah tabel
            Fpdf::Ln(4);
        }

        // Signature Section
        if (Fpdf::GetY() > $pageH - 65) {
            Fpdf::AddPage('P', 'A4');
        } else {
            Fpdf::Ln(8);
        }

        // Signature boxes - Grip Kiri dan Kanan
        $sigBoxW = 65;
        $sigBoxH = 30;
        $leftX = $margin + 5;  // Posisi kiri
        $rightX = $pageW - $margin - $sigBoxW - 5;  // Posisi kanan
        
        $sigStartY = Fpdf::GetY();
        
        // === KOLOM KIRI: Diperiksa Oleh ===
        Fpdf::SetFont('Arial', 'B', 8);
        Fpdf::SetXY($leftX, $sigStartY);
        Fpdf::Cell($sigBoxW, 5, 'Diperiksa Oleh:', 0, 1, 'C');
        
        $boxStartY = Fpdf::GetY() + 2;
        
        // Tampilkan signature jika ada
        if ($kop && $kop->reviewedBy && $kop->reviewedBy->employee && $kop->reviewedBy->employee->signature) {
            $sigPath = public_path('storage/' . $kop->reviewedBy->employee->signature);
            if (file_exists($sigPath)) {
                Fpdf::Image($sigPath, $leftX + 5, $boxStartY + 2, $sigBoxW - 10, 15);
            }
        }
        
        // Garis bawah dashed untuk kolom kiri (manual loop)
        Fpdf::SetLineWidth(0.2);
        $dashLength = 2;
        $gapLength = 1;
        $lineY = $boxStartY + $sigBoxH;
        for ($x = $leftX; $x < $leftX + $sigBoxW; $x += ($dashLength + $gapLength)) {
            $endX = min($x + $dashLength, $leftX + $sigBoxW);
            Fpdf::Line($x, $lineY, $endX, $lineY);
        }
        
        // === KOLOM KANAN: Disetujui Oleh Gudang ===
        Fpdf::SetFont('Arial', 'B', 8);
        Fpdf::SetXY($rightX, $sigStartY);
        Fpdf::Cell($sigBoxW, 5, 'Disetujui Oleh Gudang:', 0, 1, 'C');
        
        // Tampilkan signature jika ada
        if ($kop && $kop->approvedBy && $kop->approvedBy->employee && $kop->approvedBy->employee->signature) {
            $sigPath = public_path('storage/' . $kop->approvedBy->employee->signature);
            if (file_exists($sigPath)) {
                Fpdf::Image($sigPath, $rightX + 5, $boxStartY + 2, $sigBoxW - 10, 15);
            }
        }
        
        // Garis bawah dashed untuk kolom kanan (manual loop)
        Fpdf::SetLineWidth(0.2);
        for ($x = $rightX; $x < $rightX + $sigBoxW; $x += ($dashLength + $gapLength)) {
            $endX = min($x + $dashLength, $rightX + $sigBoxW);
            Fpdf::Line($x, $lineY, $endX, $lineY);
        }

        Fpdf::Output('I', 'Cetak_Batch_' . date('Ymd') . '.pdf');
        exit;
    }
    // END printBatch_OLD

    public function printCatatanPengolahanBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $kop = KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
        ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $batchNo = $request->query('batch');
        $item = null;
        if ($batchNo) {
            $item = ProductionItem::with([
                'production.product.brand',
                'production.formula.specification.packagingType',
                'production.formula.details.ingredientMaster',
                'production.formula.procedures',
                'production.check.reserves.stock.ingredientTechnical.ingredientMaster',
                'production.check.reserves.stock.uom',
                'production.poItems.check.reserves.stock.ingredientTechnical.ingredientMaster',
                'production.poItems.check.reserves.stock.uom',
                'uom',
            ])->where('batch_no', $batchNo)->first();
        }

        $pdf = new \App\Fpdf\CatatanPengolahanBatchFpdf(
            $kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printCatatanPengolahanBatchCalculator(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'qty_produksi' => 'required|numeric|min:0.001',
            'netto' => 'required|numeric|min:0.001',
            'overhead_type' => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'no_batch' => 'nullable|string|max:50',
        ]);

        $formula = Formula::with([
            'specification.packagingType',
            'details.ingredientMaster',
            'procedures',
        ])->findOrFail($request->formula_id);

        $nettoProduk = (float) $request->netto;
        $qtyProduksi = (float) $request->qty_produksi;
        $overheadType = $request->overhead_type ?? 'None';
        $overheadValue = (float) ($request->overhead_value ?? 0);

        $totalProduksi = $this->service->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);
        $materialNeeds = $this->service->checkStockAvailability($this->service->calculateMaterialNeeds($formula->details, $totalProduksi));

        $today = \Carbon\Carbon::today()->toDateString();

        $stockBatches = Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', $today);
            })
            ->whereHas('ingredientTechnical', function ($q) use ($materialNeeds) {
                $q->whereIn('ingredient_master_id', $materialNeeds->pluck('ingredient_master_id'));
            })
            ->get()
            ->filter(fn($s) => (float) $s->qty_available > 0)
            ->groupBy(fn($s) => $s->ingredientTechnical->ingredient_master_id)
            ->map(function ($group) {
                return $group->map(fn($s) => [
                    'batch_number' => $s->batch_number ?? '-',
                    'qty_available' => (float) $s->qty_available,
                ])->values()->toArray();
            });

        $kop = KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
        ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $data = [
            'formula' => $formula,
            'qty' => $qtyProduksi,
            'netto' => $nettoProduk,
            'total_produksi' => $totalProduksi,
            'batch_no' => $request->input('no_batch'),
            'batches_by_ingredient' => $stockBatches,
        ];

        $pdf = new CatatanPengolahanBatchCalculatorFpdf(
            $kop, $data, $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printCatatanPengemasanBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $kop = KopBatchRecord::with([
            'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
        ])->where('is_active', true)->where('type', 'packaging')->latest()->first();

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $batchNo = $request->query('batch');
        $item = null;
        if ($batchNo) {
            $item = ProductionItem::with([
                'production.product.brand',
                'production.uom',
                'production.formula.specification.packagingType',
                'production.formula.details.ingredientMaster',
                'production.formula.procedures',
                'production.check.details.ingredientMaster',
                'production.check.details.supplier',
                'production.check.details.formulaDetail.formula',
                'production.check.details.stockReserve.stock',
                'production.poItems.check.details.ingredientMaster',
                'production.poItems.check.details.supplier',
                'production.poItems.check.details.formulaDetail.formula',
                'production.poItems.check.details.stockReserve.stock',
                'uom',
            ])->where('batch_no', $batchNo)->first();

            // Load packaging check details
            if ($item) {
                $packagingDetails = collect();

                if ($item->production?->po_item_id) {
                    $packagingDetails = PpicPackagingCheckDetail::whereHas('check', function ($q) use ($item) {
                        $q->where('po_item_id', $item->production->po_item_id);
                    })
                    ->with([
                        'packagingType.product.brand',
                        'packagingType.uom',
                        'packagingType.supplier',
                        'stockReserve.stock',
                    ])
                    ->get();
                }

                // Fallback: ambil dari PpicPackagingCheck via po_item_id di ProductionPoItem
                if ($packagingDetails->isEmpty()) {
                    $poItemIds = $item->production->poItems->pluck('po_item_id')->filter();
                    if ($poItemIds->isNotEmpty()) {
                        $packagingCheck = PpicPackagingCheck::whereIn('po_item_id', $poItemIds)
                            ->with(['details.packagingType.product.brand', 'details.packagingType.uom', 'details.packagingType.supplier', 'details.stockReserve.stock'])
                            ->first();
                        if ($packagingCheck) {
                            $packagingDetails = $packagingCheck->details;
                        }
                    }
                }

                $item->setRelation('packagingCheckDetails', $packagingDetails);
            } else {
                $item?->setRelation('packagingCheckDetails', collect());
            }
        }

        $pdf = new \App\Fpdf\CatatanPengemasanBatchFpdf(
            $kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    protected function buildPrintQuery(Request $request)
    {
        return ProductionItem::query()->setEagerLoads([])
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
                'c.overhead_type',
                'c.overhead_value',
                'c.po_id',
                'c.po_item_id',
                'po.po_number',
                'p.product_id',
                'poi.qty as po_item_qty',
                'prod.name as product_name',
                'b.brand_name',
                'f.formula_no',
                'u.symbol as uom_symbol',
                'mc.machine_name as batch_machine_name',
                'mp.machine_name as prod_machine_name',
            ])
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
            ->leftJoin('m_resource_machine as mc', 'pi.machine_id', '=', 'mc.id')
            ->leftJoin('m_resource_machine as mp', 'p.machine_id', '=', 'mp.id')
            ->orderBy('pi.created_at')

            ->when($request->filled('date_start'), fn($q) => $q->where('pi.production_date', '>=', $request->date_start))
            ->when($request->filled('date_end'), fn($q) => $q->where('pi.production_date', '<=', $request->date_end))
            ->when($request->filled('status'), fn($q) => $q->where('pi.status', $request->status))
            ->when($request->filled('batch'), fn($q) => $q->where('pi.batch_no', 'like', '%' . $request->batch . '%'));
    }

    public function calculateBatches(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);

        $validated = $request->validate([
            'product_id' => 'required|exists:m_products,id',
            'total_qty' => 'required|numeric|min:0',
            'netto' => 'required|numeric',
            'machine_id' => 'required|exists:m_resource_machine,id',
            'uom' => 'nullable|string',
            'overhead_type' => 'nullable|string',
            'overhead_value' => 'nullable|numeric',
            'total_lot' => 'nullable|integer|min:1',
        ]);

        $machine = ResourceMachine::findOrFail($validated['machine_id']);
        $cap = (float) $machine->max_cap_kg;

        $kgFactor = in_array($validated['uom'], ['kg', 'L']) ? 1 : 0.001;

        $totalBase = $validated['total_qty'] * $validated['netto'];
        $totalProd = $totalBase;
        if ($validated['overhead_type'] === 'Nominal') {
            $totalProd = $totalBase + (float) ($validated['overhead_value'] ?? 0);
        } elseif ($validated['overhead_type'] === 'Persentase') {
            $totalProd = $totalBase * (1 + (float) ($validated['overhead_value'] ?? 0) / 100);
        }
        $totalKg = $totalProd * $kgFactor;

        if (!empty($validated['total_lot'])) {
            $totalLot = (int) $validated['total_lot'];
        } else {
            $totalLot = $cap > 0 ? max(1, (int) ceil($totalKg / $cap)) : 1;
        }

        $yearMonth = date('my');
        $lastBatch = ProductionItem::where('batch_no', 'like', $yearMonth . '%')
            ->orderBy('id', 'desc')->first();
        $batchSeq = $lastBatch && preg_match('/^(\d{4})\s(\d{3})/', $lastBatch->batch_no, $m) ? (int) $m[2] + 1 : 1;

        $items = [];
        $nettoVal = (float) $validated['netto'];
        $totalUnit = (float) $validated['total_qty'];
        $qtyPerLot = $totalKg / $totalLot;
        $roundedPerLot = round($qtyPerLot, 3);
        $unitPerLot = ($totalLot > 0 && $nettoVal > 0) ? round($totalUnit / $totalLot, 3) : 0;
        for ($i = 1; $i <= $totalLot; $i++) {
            $seqPad = str_pad($batchSeq + $i - 1, 3, '0', STR_PAD_LEFT);
            $batchNo = $yearMonth . ' ' . $seqPad;

            $qtyKg = ($i < $totalLot) ? $roundedPerLot : round($totalKg - ($totalLot - 1) * $roundedPerLot, 3);
            $qtyUnit = ($i < $totalLot) ? $unitPerLot : round($totalUnit - ($totalLot - 1) * $unitPerLot, 3);

            $items[] = [
                'index' => $i,
                'batch_no' => $batchNo,
                'qty_kg' => $qtyKg,
                'qty_unit' => $qtyUnit,
            ];
        }

        return response()->json([
            'total_production' => $totalProd,
            'total_kg' => $totalKg,
            'total_lot' => $totalLot,
            'items' => $items,
        ]);
    }

    public function calculateProduction()
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $page = 'PPIC - Calculate Production';

        $formulas = Formula::with('customer', 'formulator')
            ->where('status', 'release')
            ->orderByDesc('created_at')
            ->get();

        return view('pages.admin.ppic.produksi.calculate-production', compact('page', 'formulas'));
    }

    public function calculateProductionPreview(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'qty_produksi' => 'required|numeric|min:0.001',
            'netto' => 'required|numeric|min:0.001',
            'overhead_type' => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
        ]);

        $formula = Formula::with('details.ingredientMaster', 'details.supplier')->findOrFail($request->formula_id);

        if ($formula->status !== 'release') {
            return response()->json(['success' => false, 'message' => 'Formula belum release.'], 422);
        }

        $nettoProduk = (float) $request->netto;
        $qtyProduksi = (float) $request->qty_produksi;
        $overheadType = $request->overhead_type ?? 'None';
        $overheadValue = (float) ($request->overhead_value ?? 0);

        $totalProduksi = $this->service->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);
        $materialNeeds = $this->service->checkStockAvailability($this->service->calculateMaterialNeeds($formula->details, $totalProduksi));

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

        $today = \Carbon\Carbon::today()->toDateString();

        $stockBatches = Stock::where('status_qc', 'Release')
            ->where('item_type', 'IngredientsTechnical')
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', $today);
            })
            ->whereHas('ingredientTechnical', function ($q) use ($materialNeeds) {
                $q->whereIn('ingredient_master_id', $materialNeeds->pluck('ingredient_master_id'));
            })
            ->get()
            ->filter(fn($s) => (float) $s->qty_available > 0)
            ->groupBy(fn($s) => $s->ingredientTechnical->ingredient_master_id)
            ->map(function ($group) {
                return $group->map(fn($s) => [
                    'batch_number' => $s->batch_number ?? '-',
                    'qty_available' => (float) $s->qty_available,
                ])->values();
            });

        $details = $materialNeeds->map(function ($need) use ($formula, $unlimitedIds, $sampleIds, $stockBatches) {
            $formulaDetail = $formula->details->firstWhere('id', $need['formula_detail_id']);
            $isUnlimited = in_array($need['ingredient_master_id'], $unlimitedIds);
            $isSample = in_array($need['ingredient_master_id'], $sampleIds);

            return [
                'id' => $need['formula_detail_id'],
                'ingredient_master_id' => $need['ingredient_master_id'],
                'nama_bahan' => optional($formulaDetail->ingredientMaster)->name ?? '-',
                'supplier' => optional($formulaDetail->supplier)->full_name ?? '-',
                'percentage' => (float) $need['percentage'],
                'qty_kebutuhan' => round($need['qty_kebutuhan'], 3),
                'stok_gudang' => $isUnlimited ? null : round($need['stok_gudang'], 3),
                'status_ketersediaan' => $isUnlimited ? 'CUKUP' : $need['status_ketersediaan'],
                'selisih_kekurangan' => $isUnlimited ? 0 : round($need['selisih_kekurangan'], 3),
                'is_unlimited' => $isUnlimited,
                'is_sample' => $isSample,
                'batches' => $isUnlimited ? [] : ($stockBatches->get($need['ingredient_master_id'], collect())->toArray() ?? []),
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

    protected function generateProductionNo(): string
    {
        $prefix = 'PRO/' . date('Y/m');
        $last = Production::where('production_no', 'like', $prefix . '/%')
            ->orderBy('id', 'desc')->first();
        $seq = $last ? ((int) substr($last->production_no, -4)) + 1 : 1;
        return $prefix . '/' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    protected function generateBatchNo(int $productionId, int $seq): string
    {
        return 'BATCH/' . date('Ymd') . '/' . str_pad($productionId, 4, '0', STR_PAD_LEFT) . '/' . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
