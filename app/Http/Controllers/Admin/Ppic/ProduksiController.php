<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Enums\ProductionCategory;
use App\Fpdf\CatatanPengolahanBatchCalculatorFpdf;
use App\Fpdf\CatatanPengolahanSampleCalculatorFpdf;
use App\Fpdf\ProduksiRencanaPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\FormulaSpecification;
use App\Models\IngredientsTechnical;
use App\Models\IngredientBreakdown;
use App\Models\IngredientMaster;
use App\Models\KopBatchRecord;
use App\Models\ProductionKopBatchRecord;
use App\Models\PackagingType;
use App\Models\PpicMaterialCheck;
use App\Models\PpicPackagingCheck;
use App\Models\PpicPackagingCheckDetail;
use App\Models\Production;
use App\Models\ProductionCalculationHistory;
use App\Models\ProductionItem;
use App\Models\ProductionPoItem;
use App\Models\Product;
use App\Models\ResourceMachine;
use App\Models\Stock;
use App\Models\StockReserve;
use App\Models\Warehouse;
use App\Services\MaterialRequirementService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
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
                    'p.category',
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
                    'pt.package_name as packaging_name',
                    'fs.packaging_type_id',
                    DB::raw('COALESCE(p.formula_id, c.formula_id) as resolved_formula_id'),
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
                ->leftJoin('t_formula_specification as fs', function ($j) {
                    $j->on('f.id', '=', 'fs.formula_id')
                      ->whereRaw('fs.id = (SELECT fs2.id FROM t_formula_specification fs2 WHERE fs2.formula_id = f.id ORDER BY (fs2.packaging_type_id IS NULL) ASC, fs2.id ASC LIMIT 1)');
                })
                ->leftJoin('m_packaging_type as pt', 'fs.packaging_type_id', '=', 'pt.id')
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

            // Cache daftar PO per production (untuk merge multi-PO) agar tidak N+1 berulang.
            $mergedPoCache = [];
            // Cache daftar formula PO terverifikasi RND per production (dari t_production_po_items)
            $mergedCheckFormulaCache = [];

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
                ->addColumn('info_po', function($pi) use ($fmtQty, &$mergedPoCache) {
                    if (!array_key_exists($pi->production_id, $mergedPoCache)) {
                        $mergedPoCache[$pi->production_id] = DB::table('t_production_po_items as ppi')
                            ->join('t_purchase_orders as po2', 'ppi.po_id', '=', 'po2.id')
                            ->leftJoin('t_ppic_material_check as c2', 'ppi.check_id', '=', 'c2.id')
                            ->where('ppi.production_id', $pi->production_id)
                            ->orderBy('ppi.id')
                            ->get(['po2.po_number as po_number', 'c2.overhead_type as overhead_type', 'c2.overhead_value as overhead_value']);
                    }
                    $poRows = $mergedPoCache[$pi->production_id];
                    $isMerged = $poRows->count() > 1;

                    $ohText = function($row) use ($fmtQty, $pi) {
                        if ($row->overhead_type && $row->overhead_type !== 'None') {
                            $suffix = $row->overhead_type === 'Persentase' ? '%' : ($pi->uom_symbol ?? '');
                            return $fmtQty($row->overhead_value) . ' ' . $suffix;
                        }
                        return null;
                    };

                    $html = '<div style="line-height:1.6">';
                    if ($pi->category === 'sample') {
                        $html .= '<span style="background:#f39c12;color:#fff;padding:2px 8px;border-radius:3px;font-size:10px;font-weight:bold;margin-bottom:2px;display:inline-block;">SAMPLE</span><br>';
                    }

                    if ($poRows->isEmpty()) {
                        $html .= '<strong>' . ($pi->po_number ?? $pi->multi_po_number ?? '-') . '</strong>';
                    } elseif ($isMerged) {
                        foreach ($poRows as $row) {
                            $oh = $ohText($row);
                            $html .= '<div><strong>' . e($row->po_number) . '</strong>'
                                . ($oh ? ' <small class="text-muted">(OH: ' . $oh . ')</small>' : '')
                                . '</div>';
                        }
                        $html .= '<small class="text-muted"><i class="fa fa-link"></i> Merge ' . $poRows->count() . ' PO</small>';
                    } else {
                        $row = $poRows->first();
                        $oh = $ohText($row);
                        $html .= '<strong>' . e($row->po_number) . '</strong>'
                            . ($oh ? '<br><small class="text-muted">OH: ' . $oh . '</small>' : '');
                    }

                    $qtyPo = $pi->production_qty_po ?? $pi->po_item_qty ?? 0;
                    $html .= '<br><small class="text-muted">Qty PO: ' . $fmtQty($qtyPo) . ' pcs</small>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('product_info', function($pi) use ($fmtQty, &$mergedCheckFormulaCache) {
                    $productName = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    $formulaNo = $pi->formula_no ?? '-';
                    $oriUom = $pi->uom_symbol ?? 'gr';
                    $netto = $pi->production_netto ? $fmtQty($pi->production_netto) . ' ' . $oriUom : '';
                    $expiredDate = $pi->expired_date ? date('my', strtotime($pi->expired_date)) : '-';

                    // Validasi: bandingkan formula produksi vs formula PO yang terverifikasi RND
                    // Formula RND yang sudah diverifikasi diambil dari t_purchase_orders_items.status_verif = 'VERIFIED_FORM'
                    $warning = '';
                    $prodFormulaNo = trim((string) ($pi->formula_no ?? ''));

                    if (!array_key_exists($pi->production_id, $mergedCheckFormulaCache)) {
                        $rndFormulas = DB::table('t_production_po_items as ppi')
                            ->join('t_ppic_material_check as c2', 'ppi.check_id', '=', 'c2.id')
                            ->join('t_purchase_orders_items as poi', 'c2.po_item_id', '=', 'poi.id')
                            ->join('t_formula as f2', 'poi.formula_id', '=', 'f2.id')
                            ->where('ppi.production_id', $pi->production_id)
                            ->where('poi.status_verif', 'VERIFIED_FORM')
                            ->pluck('f2.formula_no')
                            ->unique()
                            ->values()
                            ->all();
                        $mergedCheckFormulaCache[$pi->production_id] = $rndFormulas;
                    }
                    $rndFormulas = $mergedCheckFormulaCache[$pi->production_id];
                    $different = array_values(array_filter($rndFormulas, fn($f) => trim((string) $f) !== $prodFormulaNo));

                    if ($prodFormulaNo !== '' && !empty($different)) {
                        $warning = '<div style="margin-top:4px;font-size:10px;line-height:1.4;color:#d9534f;background:#fdf0ef;border:1px solid #e0b4b4;border-radius:3px;padding:3px 6px;">'
                            . '<strong>⚠ Formula Beda</strong><br>'
                            . 'Produksi: ' . e($prodFormulaNo) . '<br>'
                            . 'RND: ' . e(implode(', ', $different))
                            . '</div>';
                    }

                    return '<div style="line-height:1.6">'
                        . '<strong>' . e($productName) . ($netto ? ' ' . e($netto) : '') . '</strong><br>'
                        . '<small class="text-muted">' . e($formulaNo) . '</small><br>'
                        . '<small class="text-muted">ED: ' . e($expiredDate) . '</small>'
                        . $warning
                        . '</div>';
                })
                ->addColumn('setup_produksi', function($pi) {
                    $mesin = $pi->batch_machine_name ?? $pi->prod_machine_name ?? '-';
                    $kemasan = '<div style="margin-top:4px;">'
                        . '<select class="form-control input-sm kemasan-select" data-id="' . $pi->id . '" style="width:100%;">'
                        . '<option value="">-- Pilih Kemasan --</option>';
                    if ($pi->packaging_type_id) {
                        $kemasan .= '<option value="' . $pi->packaging_type_id . '" selected>' . e($pi->packaging_name ?? '-') . '</option>';
                    }
                    $kemasan .= '</select></div>';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $pi->batch_no . '</strong>'
                        . '<br><small class="text-muted"><i class="fa fa-cog"></i> ' . $mesin . '</small>'
                        . $kemasan
                        . '</div>';
                })
                ->addColumn('informasi_produksi', function($pi) use ($fmtQty) {
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $qtyKg = (float) $pi->qty;
                    if (in_array($uomSymbol, ['kg', 'L'])) {
                        $qtyDisplay = $fmtQty($qtyKg) . ' ' . $uomSymbol;
                    } else {
                        $qtyDisplay = $fmtQty($qtyKg * 1000) . ' gr';
                    }
                    $date = $pi->production_date;
                    $dateVal = $date ? date('Y-m-d', strtotime($date)) : '';
                    $emptyClass = empty($dateVal) ? ' tgl-kosong' : '';
                    $html = '<div style="line-height:1.6">'
                        . '<span>Qty: ' . $qtyDisplay . '</span>'
                        . '<br><input type="date" class="form-control input-sm tgl-produksi-input' . $emptyClass . ' status-' . $pi->status . '" data-id="' . $pi->id . '" value="' . $dateVal . '" style="margin-top:4px;">'
                        . '</div>';
                    return $html;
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
                    $btn .= '<li><a href="'. (($pi->category ?? 'finished_goods') === 'sample' ? route('ppic.produksi.sample-edit', $pi->production_id) : route('ppic.produksi.edit', $pi->production_id)) .'"><i class="fa fa-edit"></i> Edit</a></li>';
                    if ($pi->status === 'pending') {
                        $btn .= '<li class="divider"></li>';
                        $btn .= '<li><a href="javascript:void(0)" class="btn-delete-item" data-id="'. $pi->id .'" data-delete-url="'. route('ppic.produksi.destroy-item', $pi->id) .'"><i class="fa fa-trash" style="color:#d9534f;"></i> Hapus</a></li>';
                    }
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['info_po', 'product_info', 'setup_produksi', 'informasi_produksi', 'status_produksi', 'action'])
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

    public function batchOptions(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $search = trim((string)$request->input('q'));
        $page = max((int)$request->input('page', 1), 1);
        $perPage = 10;

        $query = ProductionItem::query()
            ->select([
                'pi.batch_no',
                'prod.name as product_name',
                'b.brand_name',
                DB::raw('MAX(pi.created_at) as last_created'),
            ])
            ->from('t_production_items as pi')
            ->join('t_production as p', 'pi.production_id', '=', 'p.id')
            ->leftJoin('m_products as prod', 'p.product_id', '=', 'prod.id')
            ->leftJoin('m_brand as b', 'prod.brand_id', '=', 'b.id')
            ->whereNotNull('pi.batch_no')
            ->where('pi.batch_no', '!=', '');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('pi.batch_no', 'like', '%' . $search . '%')
                    ->orWhere('prod.name', 'like', '%' . $search . '%')
                    ->orWhere('b.brand_name', 'like', '%' . $search . '%');
            });
        }

        $total = (clone $query)->count();
        $items = $query->groupBy('pi.batch_no', 'prod.name', 'b.brand_name')
            ->orderByDesc('last_created')
            ->orderByDesc('pi.batch_no')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        $results = $items->map(function ($item) {
            $productName = trim(($item->brand_name ?? '') . ' ' . ($item->product_name ?? ''));
            return [
                'id'   => $item->batch_no,
                'text' => $productName !== '' ? $item->batch_no . ' — ' . $productName : $item->batch_no,
            ];
        });

        return response()->json([
            'results'    => $results,
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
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
                    'pt.package_name as packaging_name',
                    'pn.status as penimbangan_status',
                    'pn.status_qc as penimbangan_status_qc',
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
                ->leftJoin('t_formula_specification as fs', function ($j) {
                    $j->on('f.id', '=', 'fs.formula_id')
                      ->whereRaw('fs.id = (SELECT fs2.id FROM t_formula_specification fs2 WHERE fs2.formula_id = f.id ORDER BY (fs2.packaging_type_id IS NULL) ASC, fs2.id ASC LIMIT 1)');
                })
                ->leftJoin('m_packaging_type as pt', 'fs.packaging_type_id', '=', 'pt.id')
                ->leftJoin('t_penimbangan as pn', 'pn.production_item_id', '=', 'pi.id')
                ->where(function($q) {
                    $q->where('pi.status', 'in_progress')
                      ->orWhereNotNull('pn.id');
                })
                ->orderByDesc('pi.created_at');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                switch ($request->status_filter) {
                    case 'draft':
                        $query->where('pi.status', 'in_progress')->whereNull('pn.id');
                        break;
                    case 'diproses':
                        $query->where('pn.status', 'diproses');
                        break;
                    case 'pending':
                        $query->where('pn.status', 'pending');
                        break;
                    case 'menunggu_qc':
                        $query->where('pn.status', 'selesai')->whereNull('pn.status_qc');
                        break;
                    default:
                        $query->where('pn.status_qc', $request->status_filter);
                        break;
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
                    $mesin = $pi->batch_machine_name ?? $pi->prod_machine_name ?? '-';
                    $kemasan = $pi->packaging_name ? '<br><small class="text-muted"><i class="fa fa-archive"></i> ' . e($pi->packaging_name) . '</small>' : '';
                    return '<div style="line-height:1.6">'
                        . '<strong>' . $pi->batch_no . '</strong>'
                        . '<br><small class="text-muted"><i class="fa fa-cog"></i> ' . $mesin . '</small>'
                        . $kemasan
                        . '</div>';
                })
                ->addColumn('jumlah_produksi', function($pi) use ($fmtQty) {
                    $uomSymbol = $pi->uom_symbol ?? 'gr';
                    $qtyKg = (float) $pi->qty;
                    if (in_array($uomSymbol, ['kg', 'L'])) {
                        $qtyDisplay = $fmtQty($qtyKg) . ' ' . $uomSymbol;
                    } else {
                        $qtyDisplay = $fmtQty($qtyKg * 1000) . ' gr';
                    }
                    return '<div style="line-height:1.6">'
                        . '<span>' . $qtyDisplay . '</span>'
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
                        'draft'    => 'Draft',
                        'diproses' => 'Diproses',
                        'pending'  => 'Ditunda',
                        'selesai'  => 'Selesai',
                    ];
                    $status = $pi->penimbangan_status ?? 'draft';
                    $statusLabel = $labels[$status] ?? 'Draft';

                    return '<span class="label label-default" style="font-size:11px;">' . $statusLabel . '</span>';
                })
                ->addColumn('status_qc', function($pi) {
                    $qcLabels = [
                        'revisi'    => ['Revisi', 'label-warning'],
                        'karantina' => ['Karantina', 'label-danger'],
                        'release'   => ['Release', 'label-success'],
                        'reject'    => ['Reject', 'label-danger'],
                    ];
                    $qc = $pi->penimbangan_status_qc;
                    if ($qc && isset($qcLabels[$qc])) {
                        list($label, $class) = $qcLabels[$qc];
                        return '<span class="label ' . $class . '" style="font-size:11px;">' . $label . '</span>';
                    }
                    if ($pi->penimbangan_status === 'selesai') {
                        return '<span class="label label-info" style="font-size:11px;">Menunggu QC</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('action', function($pi) {
                    $status = $pi->penimbangan_status ?? 'draft';
                    $qc = $pi->penimbangan_status_qc;
                    $btn = '<div class="btn-group">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                    $btn .= '<i class="fa fa-gear"></i> Aksi <span class="caret"></span>';
                    $btn .= '</button>';
                    $btn .= '<ul class="dropdown-menu dropdown-menu-right">';
                    $btn .= '<li><a href="' . route('ppic.penimbangan.detail', $pi->id) . '"><i class="fa fa-eye"></i> Detail</a></li>';
                    $btn .= '<li class="divider"></li>';
                    if ($status === 'draft') {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-play"></i> Mulai Proses</a></li>';
                    } elseif (in_array($status, ['diproses', 'pending'])) {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-forward"></i> Lanjutkan Proses</a></li>';
                    } elseif (in_array($qc, ['revisi', 'karantina'])) {
                        $btn .= '<li><a href="' . route('ppic.produksi.penimbangan.proses', $pi->id) . '"><i class="fa fa-pencil"></i> Perbaiki</a></li>';
                    } elseif ($status === 'selesai') {
                        $btn .= '<li><a href="' . route('ppic.penimbangan.qc.detail', $pi->id) . '"><i class="fa fa-check-circle"></i> Lihat QC</a></li>';
                    }
                    $btn .= '</ul>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['product_info', 'setup_produksi', 'jumlah_produksi', 'keterangan', 'status', 'status_qc', 'action'])
                ->make(true);
        }

        $baseQuery = ProductionItem::where(function($q) {
            $q->where('status', 'in_progress')
              ->orWhereHas('penimbangan');
        });

        $statusCounts = [
            'draft'       => (clone $baseQuery)->whereDoesntHave('penimbangan')->count(),
            'diproses'    => (clone $baseQuery)->whereHas('penimbangan', fn($q) => $q->where('status', 'diproses'))->count(),
            'pending'     => (clone $baseQuery)->whereHas('penimbangan', fn($q) => $q->where('status', 'pending'))->count(),
            'menunggu_qc' => (clone $baseQuery)->whereHas('penimbangan', fn($q) => $q->where('status', 'selesai')->whereNull('status_qc'))->count(),
            'revisi'      => (clone $baseQuery)->whereHas('penimbangan', fn($q) => $q->where('status_qc', 'revisi'))->count(),
            'karantina'   => (clone $baseQuery)->whereHas('penimbangan', fn($q) => $q->where('status_qc', 'karantina'))->count(),
            'release'     => (clone $baseQuery)->whereHas('penimbangan', fn($q) => $q->where('status_qc', 'release'))->count(),
            'reject'      => (clone $baseQuery)->whereHas('penimbangan', fn($q) => $q->where('status_qc', 'reject'))->count(),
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
        $isSampleRequest = $request->input('category') === ProductionCategory::Sample->value;
        $batchNoRules = $isSampleRequest
            ? ['required', 'string', 'max:100']
            : ['required', 'string', 'regex:/^\d{4}\s\d{3}/'];
        $expiredDateRules = $isSampleRequest
            ? ['required', 'string', 'regex:/^\d{4}$/']
            : ['nullable', 'string', 'max:10'];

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
            'category' => ['sometimes', 'required', Rule::enum(ProductionCategory::class)],
            'items' => 'required|array|min:1',
            'items.*.batch_no' => $batchNoRules,
            'items.*.expired_date' => $expiredDateRules,
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.machine_id' => 'required|exists:m_resource_machine,id',
            'items.*.notes' => 'nullable|string',
            'items.*.production_date' => 'nullable|date',
        ], [
            'items.*.batch_no.regex' => 'No Batch minimal harus diawali 4 digit + spasi + 3 digit (contoh: 1026 003); teks tambahan diperbolehkan.',
            'items.*.expired_date.required' => 'Expired Date wajib diisi untuk sample (format bulan tahun, contoh: 1128).',
            'items.*.expired_date.regex' => 'Expired Date harus format bulan tahun 4 digit (MMYY), contoh: 1128.',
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
        $validated['category'] = $request->input('category') ?? ProductionCategory::FinishedGoods->value;

        $poQtySum = collect($validated['po_items'])->sum('qty');
        $validated['qty_po'] = $poQtySum;
        $expiredYears = FormulaSpecification::where('formula_id', $validated['formula_id'])->value('expired');

        $production = DB::transaction(function () use ($validated, $expiredYears) {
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
                    'expired_date' => $this->resolveExpiredDate($item['batch_no'], $item['expired_date'] ?? null, $expiredYears),
                    'notes' => $item['notes'] ?? null,
                    'machine_id' => $item['machine_id'],
                    'status' => 'pending',
                ]);
            }

            $this->linkProductionItemsToKopRecords($production);

            return $production;
        });

        return redirect()->route('ppic.produksi.show', $production->id)
            ->with('success', 'Produksi ' . $validated['production_no'] . ' berhasil dibuat.');
    }

    public function sampleCreate()
    {
        abort_unless(auth()->user()->can('ppic.produksi.create'), 403);
        $machines = ResourceMachine::where('status', 'Active')
            ->where('process_type', 'Mixing')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);

        $page = 'PPIC - Rencana Produksi Sample';
        $isSample = true;
        return view('pages.admin.ppic.produksi.create', compact('page', 'machines', 'isSample'));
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
        return $this->renderEdit($production, false);
    }

    public function sampleEdit(Production $production)
    {
        return $this->renderEdit($production, true);
    }

    protected function renderEdit(Production $production, bool $isSample)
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
        $expiredYears = FormulaSpecification::where('formula_id', $production->formula_id)->value('expired');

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
                'uom' => in_array($c->uom->symbol ?? null, ['kg', 'L']) ? $c->uom->symbol : 'pcs',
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

        $page = $isSample ? 'PPIC - Edit Produksi Sample' : 'PPIC - Edit Produksi';
        return view('pages.admin.ppic.produksi.edit', compact('page', 'production', 'kgFactor', 'uomSymbol', 'machines', 'poItemsData', 'isSample', 'expiredYears'));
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
                'uom' => in_array($c->uom->symbol ?? null, ['kg', 'L']) ? $c->uom->symbol : 'pcs',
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
        $isSampleRequest = $request->input('category') === ProductionCategory::Sample->value
            || $production->category === ProductionCategory::Sample;
        $batchNoRules = $isSampleRequest
            ? ['required', 'string', 'max:100']
            : ['required', 'string', 'regex:/^\d{4}\s\d{3}/'];
        $expiredDateRules = $isSampleRequest
            ? ['required', 'string', 'regex:/^\d{4}$/']
            : ['nullable', 'string', 'max:10'];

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
            'items.*.batch_no' => $batchNoRules,
            'items.*.expired_date' => $expiredDateRules,
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.machine_id' => 'required|exists:m_resource_machine,id',
            'items.*.production_date' => 'nullable|date',
        ], [
            'items.*.batch_no.regex' => 'No Batch minimal harus diawali 4 digit + spasi + 3 digit (contoh: 1026 003); teks tambahan diperbolehkan.',
            'items.*.expired_date.required' => 'Expired Date wajib diisi untuk sample (format bulan tahun, contoh: 1128).',
            'items.*.expired_date.regex' => 'Expired Date harus format bulan tahun 4 digit (MMYY), contoh: 1128.',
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
        $expiredYears = FormulaSpecification::where('formula_id', $production->formula_id)->value('expired');
        foreach ($validated['items'] as $item) {
            if (!empty($item['id'])) {
                $prodItem = $production->items()->find($item['id']);
                if ($prodItem) {
                    $prodItem->update([
                        'batch_no' => $item['batch_no'],
                        'qty' => $item['qty'],
                        'machine_id' => $item['machine_id'],
                        'production_date' => $item['production_date'] ?? null,
                        'expired_date' => $this->resolveExpiredDate($item['batch_no'], $item['expired_date'] ?? null, $expiredYears),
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
                    'expired_date' => $this->resolveExpiredDate($item['batch_no'], $item['expired_date'] ?? null, $expiredYears),
                    'status' => 'pending',
                ]);
                $updatedIds[] = $prodItem->id;
            }
        }
        // Delete batch items not in the updated list
        $production->items()->whereNotIn('id', $updatedIds)->delete();

        // Link any new items to KopBatchRecords
        $this->linkProductionItemsToKopRecords($production);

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
            'production.product.brand',
            'production.formula',
            'production.uom',
            'production.machine',
            'production.creator',
            'machine',
            'penimbangan',
            'kopBatchRecords.batchWeighingRecord.replaces',
            'kopBatchRecords.rawMaterial.replaces',
            'kopBatchRecords.packaging.replaces',
            'kopBatchRecords.facilityReadinessChecklist.replaces',
            'kopBatchRecords.packagingLineInspection.replaces',
            'kopBatchRecords.batchReviewRecord.replaces',
        ]);

        $uomSymbol = $item->production?->check?->uom?->symbol ?? 'gr';
        $kgFactor = in_array($uomSymbol, ['kg', 'L']) ? 1 : 0.001;

        $machines = ResourceMachine::where('status', 'Active')
            ->orderBy('machine_name')
            ->get(['id', 'machine_name', 'code_mc', 'max_cap_kg', 'process_type']);

        $prod = $item->production;
        $check = $prod?->check ?? $prod?->poItems->first()?->check;

        // ── Data bahan baku (mirror gudang_bb booking_release_detail, read-only) ──
        $formulaDetails = collect();
        $detailBatchRows = [];
        $allBatchItems = [];
        $consumedQtyMap = [];
        $unlimitedIngIds = [];

        if ($check) {
            $formula = $check?->formula ?? $prod?->formula;
            $formulaDetails = $formula ? $formula->details()->with('ingredientMaster', 'supplier')->get() : collect();

            // Collect ALL check IDs from production (merged batches may have multiple checks)
            $allCheckIds = collect();
            if ($prod?->check_id) $allCheckIds->push($prod->check_id);
            $prod->poItems->each(fn($pi) => $allCheckIds->push($pi->check_id));
            $allCheckIds = $allCheckIds->filter()->unique()->values()->toArray();

            // Load all non-cancelled StockReserves from ALL checks grouped by ingredient_master_id
            $reserves = \App\Models\StockReserve::whereIn('ppic_material_check_id', $allCheckIds)
                ->where('status', '!=', 'Cancelled')
                ->with('stock.ingredientTechnical.ingredientMaster', 'stock.uom', 'stock.originalUom')
                ->orderBy('id')
                ->get();
            $reservesByIng = $reserves->groupBy('stock.ingredientTechnical.ingredient_master_id');

            $unlimitedIngIds = \App\Models\IngredientsTechnical::whereIn('ingredient_master_id', $formulaDetails->pluck('ingredient_master_id'))
                ->where('is_unlimited', true)
                ->pluck('ingredient_master_id')
                ->unique()
                ->toArray();

            // Weighed qty (qty_actual) dari t_penimbangan_item, keyed by stock_id
            $weighedByStock = \App\Models\PenimbanganItem::where('production_item_id', $item->id)
                ->whereNotNull('stock_id')
                ->where('qty_actual', '>', 0)
                ->pluck('qty_actual', 'stock_id');

            // Consumed qty per reserve (sudah diturunkan ke gudang)
            $consumedQtyMap = [];
            $consumedReserveIds = $reserves->where('status', 'Consumed')
                ->pluck('id')
                ->map(fn($v) => (int) $v)
                ->values()
                ->toArray();
            if (!empty($consumedReserveIds)) {
                $movements = \App\Models\StockMovement::whereIn('stock_reserve_id', $consumedReserveIds)
                    ->where('movement_type', 'Keluar')
                    ->selectRaw('stock_reserve_id, SUM(converted_qty) as total_qty')
                    ->groupBy('stock_reserve_id')
                    ->pluck('total_qty', 'stock_reserve_id');
                foreach ($movements as $rid => $qty) {
                    $consumedQtyMap[(int) $rid] = (float) $qty;
                }
            }

            $totalProduksiGram = (float) ($prod->total_production ?? 0) > 0
                ? (float) $prod->total_production
                : (float) ($item->qty ?? 0);

            // Booking dialokasikan berurutan per baris formula, sehingga bahan
            // yang muncul di beberapa baris tidak menampilkan qty booking yang
            // sama berulang kali.
            $detailBatchRows = $this->allocateReserveRowsByFormulaDetail(
                $formulaDetails,
                $reservesByIng,
                $totalProduksiGram,
                $weighedByStock,
                $unlimitedIngIds,
                $consumedQtyMap
            );

            // Formula details without booking → read-only rows
            $ingMasterIds = $formulaDetails->pluck('ingredient_master_id')->filter()->unique()->values()->toArray();
            $stockAvail = collect();
            if (!empty($ingMasterIds)) {
                $stockAvail = \App\Models\Stock::where('status_qc', 'Release')
                    ->where('item_type', 'IngredientsTechnical')
                    ->where('qty_available', '>', 0)
                    ->whereHas('ingredientTechnical', function ($q) use ($ingMasterIds) {
                        $q->whereIn('ingredient_master_id', $ingMasterIds);
                    })
                    ->selectRaw('SUM(qty_available) as total, item_id')
                    ->groupBy('item_id')
                    ->pluck('total', 'item_id');
            }
            foreach ($formulaDetails as $fd) {
                if (!isset($detailBatchRows[$fd->id]) || empty($detailBatchRows[$fd->id])) {
                    $totalAvail = 0;
                    $techIds = $fd->ingredientMaster?->technicalIngredients;
                    if ($techIds) {
                        foreach ($techIds as $ti) {
                            $totalAvail += (float) ($stockAvail->get($ti->id) ?? 0);
                        }
                    }
                    $kebutuhan = round($totalProduksiGram * (float) $fd->percentage / 100, 3);
                    $detailBatchRows[$fd->id] = [[
                        'batch_no'        => '-',
                        'qty'             => 0,
                        'stock_id'        => null,
                        'reserve_id'      => null,
                        'qty_available'   => $totalAvail,
                        'qty_total'       => $totalAvail,
                        'orig_available'  => $totalAvail,
                        'orig_total'      => $totalAvail,
                        'orig_uom_symbol' => 'gr',
                        'is_unlimited'    => in_array($fd->ingredient_master_id ?? null, $unlimitedIngIds),
                        'no_booking'      => true,
                        'kebutuhan'       => $kebutuhan,
                        'weighed_qty'     => 0,
                    ]];
                }
            }

            // Flatten allocated batch rows for consumers that need the full list.
            $allBatchItems = collect($detailBatchRows)->flatten(1)->values()->all();
        }

        $page = 'PPIC - Detail Batch';
        return view('pages.admin.ppic.produksi.show-item', compact('page', 'item', 'kgFactor', 'uomSymbol', 'machines', 'check', 'formulaDetails', 'detailBatchRows', 'allBatchItems', 'consumedQtyMap'));
    }

    /**
     * Allocate booked quantities to formula detail rows in formula order.
     *
     * StockReserve rows only reference the ingredient, not the formula detail.
     * Without this allocation the same total booking is shown on every row
     * that uses the ingredient (for example PUROLAN in phase A and phase E).
     * Each formula detail consumes up to its own requirement from the booking
     * pool, and the remaining quantity continues to the next duplicate row.
     *
     * @param  Collection  $formulaDetails
     * @param  Collection  $reservesByIng   Reserves grouped by ingredient_master_id
     * @param  float       $totalProduksiGram
     * @param  Collection  $weighedByStock  qty_actual keyed by stock_id
     * @param  array       $unlimitedIngIds
     * @param  array       $consumedQtyMap  Released qty keyed by stock_reserve_id
     * @return array<int, array<int, array<string, mixed>>> Batch rows keyed by formula detail ID
     */
    private function allocateReserveRowsByFormulaDetail(
        Collection $formulaDetails,
        Collection $reservesByIng,
        float $totalProduksiGram,
        Collection $weighedByStock,
        array $unlimitedIngIds,
        array $consumedQtyMap
    ): array {
        $segmentsByIngredient = [];

        foreach ($reservesByIng as $ingredientId => $ingReserves) {
            $segments = [];
            $byBatch = $ingReserves->groupBy(fn($r) => $r->stock?->batch_number ?? '-');

            foreach ($byBatch as $batchNo => $group) {
                if ($batchNo === '-') {
                    continue;
                }

                foreach ($group as $reserve) {
                    $qty = (float) ($reserve->qty_number ?? 0);

                    if ($qty <= 0) {
                        continue;
                    }

                    $segments[] = [
                        'batch_no'           => $batchNo,
                        'stock'              => $reserve->stock,
                        'stock_id'           => $reserve->stock_id,
                        'reserve_id'         => $reserve->id,
                        'qty_remaining'      => $qty,
                        'consumed_remaining' => (float) ($consumedQtyMap[(int) $reserve->id] ?? 0),
                    ];
                }
            }

            $segmentsByIngredient[(int) $ingredientId] = $segments;
        }

        $detailRows = [];
        $cursorByIngredient = [];

        foreach ($formulaDetails as $fd) {
            $ingredientId = (int) $fd->ingredient_master_id;
            $needed = round($totalProduksiGram * (float) $fd->percentage / 100, 3);
            $segments = $segmentsByIngredient[$ingredientId] ?? [];

            if (!isset($cursorByIngredient[$ingredientId])) {
                $cursorByIngredient[$ingredientId] = 0;
            }

            $rows = [];
            $remaining = $needed;

            while ($remaining > 0.0001 && isset($segments[$cursorByIngredient[$ingredientId]])) {
                $index = $cursorByIngredient[$ingredientId];
                $segment = $segments[$index];

                $take = round(min($remaining, $segment['qty_remaining']), 3);

                if ($take <= 0) {
                    $cursorByIngredient[$ingredientId]++;
                    continue;
                }

                $consumedTake = round(min($take, $segment['consumed_remaining']), 3);
                $batchNo = $segment['batch_no'];
                $stock = $segment['stock'];

                if (!isset($rows[$batchNo])) {
                    $origSymbol = $stock?->originalUom?->symbol ?? 'gr';
                    $origTotal  = (float) ($stock?->original_qty ?? 0);
                    $convTotal  = (float) ($stock?->converted_qty ?? 1);
                    $origAvail  = $convTotal > 0
                        ? round(($origTotal / $convTotal) * (float) ($stock?->qty_available ?? 0), 3)
                        : 0;

                    $rows[$batchNo] = [
                        'batch_no'        => $batchNo,
                        'qty'             => 0.0,
                        'stock_id'        => $segment['stock_id'],
                        'reserve_id'      => null,
                        'reserve_ids'     => [],
                        'qty_available'   => (float) ($stock?->qty_available ?? 0),
                        'qty_total'       => (float) ($stock?->qty_total ?? 0),
                        'orig_available'  => $origAvail,
                        'orig_total'      => $origTotal,
                        'orig_uom_symbol' => $origSymbol,
                        'is_unlimited'    => in_array($ingredientId, $unlimitedIngIds),
                        'weighed_qty'     => (float) ($weighedByStock->get($segment['stock_id']) ?? 0),
                        '_consumed_qty'   => 0.0,
                    ];
                }

                $rows[$batchNo]['qty'] = round($rows[$batchNo]['qty'] + $take, 3);
                $rows[$batchNo]['reserve_ids'][] = (int) $segment['reserve_id'];
                $rows[$batchNo]['_consumed_qty'] = round($rows[$batchNo]['_consumed_qty'] + $consumedTake, 3);

                $segments[$index]['qty_remaining'] = round($segment['qty_remaining'] - $take, 3);
                $segments[$index]['consumed_remaining'] = round($segment['consumed_remaining'] - $consumedTake, 3);
                $remaining = round($remaining - $take, 3);

                if ($segments[$index]['qty_remaining'] <= 0.0001) {
                    $cursorByIngredient[$ingredientId]++;
                }
            }

            $segmentsByIngredient[$ingredientId] = $segments;

            foreach ($rows as &$row) {
                $row['reserve_ids'] = array_values(array_unique($row['reserve_ids']));

                if (count($row['reserve_ids']) === 1) {
                    $row['reserve_id'] = $row['reserve_ids'][0];
                }

                if ($row['_consumed_qty'] <= 0) {
                    unset($row['_consumed_qty']);
                }
            }
            unset($row);

            $detailRows[$fd->id] = array_values($rows);
        }

        return $detailRows;
    }

    public function apiChecks(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);
        $search = $request->input('search');
        $bookingPct = (int) $request->input('booking_pct', 20); // default 20%

        $query = PpicMaterialCheck::with([
            'purchaseOrder',
            'poItem.product.brand',
            'poItem.uom',
            'formula.details',
            'uom',
            'reserves.stock.ingredientTechnical.ingredientMaster',
            'productions',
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

        $perPage = 20;
        $page    = max(1, (int) $request->input('page', 1));

        $allChecks = $query->orderByDesc('created_at')->get();

        // Pre-load unlimited ingredient master IDs (sebelum filter & paginasi)
        $allFormulaDetailIds = $allChecks->flatMap(fn($c) => $c->formula?->details?->pluck('ingredient_master_id') ?? collect())->unique();
        $unlimitedMasterIds = [];
        if ($allFormulaDetailIds->isNotEmpty()) {
            $unlimitedMasterIds = IngredientsTechnical::whereIn('ingredient_master_id', $allFormulaDetailIds)
                ->where('is_unlimited', true)
                ->pluck('ingredient_master_id')
                ->unique()
                ->toArray();
        }

        // Pre-compute total pivot qty per check (hindari N+1)
        $pivotSums = ProductionPoItem::query()
            ->selectRaw('check_id, SUM(qty) as total_qty')
            ->groupBy('check_id')
            ->pluck('total_qty', 'check_id');

        $mapped = $allChecks->filter(function ($c) use ($unlimitedMasterIds, $pivotSums, $bookingPct) {
            $oldProduced = (float) $c->productions->sum('qty_production');
            $pivotProduced = (float) ($pivotSums[$c->id] ?? 0);
            $remaining = (float) $c->qty_produksi - $oldProduced - $pivotProduced;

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

            // Sembunyikan check yang sudah habis/selesai diproduksi (sisa 0).
            // Hanya tampilkan check yang belum diproduksi dengan booking bahan >= threshold.
            return $remaining > 0 && $pct >= ($bookingPct / 100);
        })->map(function ($c) use ($unlimitedMasterIds, $pivotSums) {
            $oldProduced = (float) $c->productions->sum('qty_production');
            $pivotProduced = (float) ($pivotSums[$c->id] ?? 0);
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
                'uom' => in_array($c->uom?->symbol, ['kg', 'L']) ? $c->uom->symbol : 'pcs',
                'uom_id' => $c->uom_id,
                'qty_po' => $c->poItem->qty ?? 0,
                'qty_remaining' => $qty,
                'remaining' => (float) $remaining,
                'is_exhausted' => (float) $remaining <= 0,
                'qty_prod' => $c->qty_produksi,
                'po_id' => $c->po_id,
                'po_item_id' => $c->po_item_id,
                'product_id' => $c->poItem->product_id ?? '',
                'formula_id' => $c->formula_id,
                'overhead_type' => $c->overhead_type,
                'overhead_value' => (float) $c->overhead_value,
                'total_produksi' => (float) ($c->total_produksi ?? 0),
                'uom_satuan' => $c->uom?->symbol ?? 'gr',
                'bb_cukup' => $cukup,
                'bb_kurang' => $kurang,
                'bb_booking' => $booking,
            ];
        })->values();

        $total    = $mapped->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page     = min($page, $lastPage);
        $results  = $mapped->forPage($page, $perPage)->values();

        return response()->json([
            'results' => $results,
            'pagination' => [
                'current_page' => $page,
                'last_page'    => $lastPage,
                'total'        => $total,
                'per_page'     => $perPage,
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

    public function packagingOptions()
    {
        $items = PackagingType::where('type', 'Primary Master')
            ->where('is_active', true)
            ->orderBy('package_name')
            ->get(['id', 'package_name']);

        return response()->json([
            'results' => $items->map(fn($p) => ['id' => $p->id, 'text' => $p->package_name]),
        ]);
    }

    public function updatePackaging(Request $request, $id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.update'), 403);
        $request->validate([
            'packaging_type_id' => 'nullable|exists:m_packaging_type,id',
        ]);

        $item = ProductionItem::with(['production.check'])->findOrFail($id);
        $formulaId = $item->production->formula_id ?? $item->production->check?->formula_id;
        if (!$formulaId) {
            return response()->json(['message' => 'Formula tidak ditemukan pada produksi ini.'], 422);
        }

        $spec = FormulaSpecification::firstOrNew(['formula_id' => $formulaId]);
        if (!$spec->exists) {
            $spec->dev_rnd_date = now()->toDateString();
            $spec->status = 'process';
        }
        $spec->packaging_type_id = $request->packaging_type_id ?: null;
        $spec->save();

        $name = $request->packaging_type_id ? optional(PackagingType::find($request->packaging_type_id))->package_name : null;

        return response()->json([
            'success' => true,
            'message' => 'Kemasan berhasil diperbarui.',
            'packaging_type_id' => $spec->packaging_type_id,
            'packaging_name' => $name,
        ]);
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

        // Preload kop relasi untuk setiap item
        $items->load([
            'kopBatchRecords.batchWeighingRecord.preparedBy.employee',
            'kopBatchRecords.batchWeighingRecord.reviewedBy.employee',
            'kopBatchRecords.batchWeighingRecord.approvedBy.employee',
            'kopBatchRecords.batchWeighingRecord.replaces',
            'production.formula.specification.packagingType',
            'production.check.formula.details.ingredientMaster',
            'production.check.formula.details.supplier',
            'production.check.reserves.stock.ingredientTechnical.ingredientMaster',
            'production.check.reserves.stock.uom',
            'production.poItems.check.formula.details.ingredientMaster',
            'production.poItems.check.formula.details.supplier',
            'production.poItems.check.reserves.stock.ingredientTechnical.ingredientMaster',
            'production.poItems.check.reserves.stock.uom',
            'production.poItems.check.purchaseOrder',
        ]);

        // Ambil kop dari item pertama yang memiliki kop, fallback ke active terakhir
        $kop = null;
        if ($items->isNotEmpty()) {
            $firstItem = $items->filter(function($i) {
                return $i->kopBatchRecords && $i->kopBatchRecords->batchWeighingRecord;
            })->first();
            if ($firstItem) {
                $kop = $firstItem->kopBatchRecords->batchWeighingRecord;
            }
        }
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'batch_weighing_record')->latest()->first();
        }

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

    public function printCatatanPengolahanBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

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
                'kopBatchRecords.rawMaterial.preparedBy.employee',
                'kopBatchRecords.rawMaterial.reviewedBy.employee',
                'kopBatchRecords.rawMaterial.approvedBy.employee',
                'kopBatchRecords.rawMaterial.replaces',
            ])->where('batch_no', $batchNo)->first();
        }

        // Gunakan Kop dari record produksi, fallback ke active terakhir jika tidak ada
        $kop = $item?->kopBatchRecords?->rawMaterial;
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $pdf = new \App\Fpdf\CatatanPengolahanBatchFpdf(
            $kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printCatatanPengolahanBatchV2(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $batchNo = $request->query('batch');
        $item = null;
        if ($batchNo) {
            $item = ProductionItem::with([
                'production.product.brand',
                'production.uom',
                'production.formula.specification.packagingType',
                'production.formula.details.ingredientMaster',
                'production.formula.procedures',
                'production.check.reserves.stock.ingredientTechnical.ingredientMaster',
                'production.check.reserves.stock.uom',
                'production.poItems.check.reserves.stock.ingredientTechnical.ingredientMaster',
                'production.poItems.check.reserves.stock.uom',
                'uom',
                'kopBatchRecords.rawMaterial.preparedBy.employee',
                'kopBatchRecords.rawMaterial.reviewedBy.employee',
                'kopBatchRecords.rawMaterial.approvedBy.employee',
                'kopBatchRecords.rawMaterial.replaces',
            ])->where('batch_no', $batchNo)->first();
        }

        // Gunakan Kop dari record produksi, fallback ke active terakhir jika tidak ada
        $kop = $item?->kopBatchRecords?->rawMaterial;
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $pdf = new \App\Fpdf\CatatanPengolahanBatchFpdfV2(
            $kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printPemeriksaanKesiapanBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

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
                'kopBatchRecords.facilityReadinessChecklist.preparedBy.employee',
                'kopBatchRecords.facilityReadinessChecklist.reviewedBy.employee',
                'kopBatchRecords.facilityReadinessChecklist.approvedBy.employee',
                'kopBatchRecords.facilityReadinessChecklist.replaces',
            ])->where('batch_no', $batchNo)->first();
        }

        // Gunakan Kop dari record produksi, fallback ke active terakhir jika tidak ada
        $kop = $item?->kopBatchRecords?->facilityReadinessChecklist;
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'facility_readiness_checklist')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $pdf = new \App\Fpdf\PemeriksaanKesiapanSaranaBatchFpdf(
            $kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printCatatanPengkajianBatch(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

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
                'kopBatchRecords.batchReviewRecord.preparedBy.employee',
                'kopBatchRecords.batchReviewRecord.reviewedBy.employee',
                'kopBatchRecords.batchReviewRecord.approvedBy.employee',
                'kopBatchRecords.batchReviewRecord.replaces',
                'kopBatchRecords.rawMaterial',
                'kopBatchRecords.packaging',
            ])->where('batch_no', $batchNo)->first();
        }

        // Gunakan Kop dari record produksi, fallback ke active terakhir jika tidak ada
        $kop = $item?->kopBatchRecords?->batchReviewRecord;
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'batch_review_record')->latest()->first();
        }

        // Nomor Catatan Pengolahan Batch (raw_material) untuk checklist pengkajian
        $pengolahanKop = $item?->kopBatchRecords?->rawMaterial;
        if (!$pengolahanKop) {
            $pengolahanKop = KopBatchRecord::where('is_active', true)
                ->where('type', 'raw_material')
                ->latest()
                ->first();
        }

        // Nomor Catatan Pengemasan Batch (packaging) untuk checklist pengkajian
        $pengemasanKop = $item?->kopBatchRecords?->packaging;
        if (!$pengemasanKop) {
            $pengemasanKop = KopBatchRecord::where('is_active', true)
                ->where('type', 'packaging')
                ->latest()
                ->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $pdf = new \App\Fpdf\CatatanPengkajianBatchFpdf(
            $kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature,
            $pengolahanKop?->number, $pengemasanKop?->number
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printCatatanInspeksiJalurPengemasan(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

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
                'kopBatchRecords.packagingLineInspection.preparedBy.employee',
                'kopBatchRecords.packagingLineInspection.reviewedBy.employee',
                'kopBatchRecords.packagingLineInspection.approvedBy.employee',
                'kopBatchRecords.packagingLineInspection.replaces',
            ])->where('batch_no', $batchNo)->first();
        }

        // Gunakan Kop dari record produksi, fallback ke active terakhir jika tidak ada
        $kop = $item?->kopBatchRecords?->packagingLineInspection;
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'packaging_line_inspection')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $pdf = new \App\Fpdf\CatatanInspeksiJalurPengemasanFpdf(
            $kop, $item, $preparedBySignature, $reviewedBySignature, $approvedBySignature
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
                'kopBatchRecords.packaging.preparedBy.employee',
                'kopBatchRecords.packaging.reviewedBy.employee',
                'kopBatchRecords.packaging.approvedBy.employee',
                'kopBatchRecords.packaging.replaces',
            ])->where('batch_no', $batchNo)->first();
        }

        // Gunakan Kop dari record produksi, fallback ke active terakhir jika tidak ada
        $kop = $item?->kopBatchRecords?->packaging;
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'packaging')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        if ($batchNo) {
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

        // Gunakan Kop dari record produksi jika ada batch_no, fallback ke active terakhir
        $kop = null;
        if ($request->filled('no_batch')) {
            $item = ProductionItem::where('batch_no', $request->input('no_batch'))
                ->with('kopBatchRecords.rawMaterial')->first();
            if ($item) {
                $kop = $item->kopBatchRecords->rawMaterial ?? null;
            }
        }
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $product = Product::with('brand')
            ->where('formulation_id', $formula->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->first();

        $productName = $product?->name ?? '';
        $productBrand = $product?->brand?->brand_name ?? '';

        $data = [
            'formula' => $formula,
            'product_name' => $productName,
            'product_brand' => $productBrand,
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

    public function printCatatanPengolahanSampleCalculator(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'qty_produksi' => 'required|numeric|min:0.001',
            'netto' => 'required|numeric|min:0.001',
            'overhead_type' => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'no_batch' => 'nullable|string|max:50',
            'keterangan' => 'nullable|string|max:500',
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

        // Gunakan Kop dari record produksi jika ada batch_no, fallback ke active terakhir
        $kop = null;
        if ($request->filled('no_batch')) {
            $item = ProductionItem::where('batch_no', $request->input('no_batch'))
                ->with('kopBatchRecords.rawMaterial')->first();
            if ($item) {
                $kop = $item->kopBatchRecords->rawMaterial ?? null;
            }
        }
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $product = Product::with('brand')
            ->where('formulation_id', $formula->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->first();

        $productName = $product?->name ?? '';
        $productBrand = $product?->brand?->brand_name ?? '';

        $data = [
            'formula' => $formula,
            'product_name' => $productName,
            'product_brand' => $productBrand,
            'qty' => $qtyProduksi,
            'netto' => $nettoProduk,
            'total_produksi' => $totalProduksi,
            'batch_no' => $request->input('no_batch'),
            'keterangan' => $request->input('keterangan'),
            'batches_by_ingredient' => $stockBatches,
        ];

        $pdf = new CatatanPengolahanSampleCalculatorFpdf(
            $kop, $data, $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function printCatatanPengolahanSampleList(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $items = $this->buildPrintQuery($request)->get();

        if ($items->isEmpty()) {
            abort(404, 'Tidak ada data produksi untuk filter ini.');
        }

        // Gunakan Kop dari record produksi, fallback ke active terakhir
        $kop = null;
        if ($items->isNotEmpty()) {
            $first = $items->first();
            $prod = Production::find($first->production_id);
            if ($prod) {
                $kop = $prod->items()->first()?->kopBatchRecords?->rawMaterial ?? null;
            }
        }
        if (!$kop) {
            $kop = KopBatchRecord::with([
                'preparedBy.employee', 'reviewedBy.employee', 'approvedBy.employee', 'replaces'
            ])->where('is_active', true)->where('type', 'raw_material')->latest()->first();
        }

        $preparedBySignature = $kop?->preparedBy?->employee?->signature;
        $reviewedBySignature = $kop?->reviewedBy?->employee?->signature;
        $approvedBySignature = $kop?->approvedBy?->employee?->signature;

        $today = \Carbon\Carbon::today()->toDateString();

        $datasets = [];
        foreach ($items->groupBy('production_id') as $productionId => $group) {
            $first = $group->first();

            $prod = Production::with(['check', 'poItems.check'])->find($productionId);
            if (!$prod) continue;

            $check = $prod->check ?? $prod->poItems->first()?->check;
            $formula = $check?->formula ?? $prod->formula;
            if (!$formula) continue;

            $formula->loadMissing([
                'specification.packagingType',
                'details.ingredientMaster',
                'procedures',
            ]);

            $nettoProduk = (float) ($prod->netto ?? $first->production_netto ?? 0);
            $qtyProduksi = (float) ($prod->qty_production ?? $first->production_qty_production ?? 0);

            // Gunakan total produksi tersimpan agar overhead per-PO (merge) tetap terjumlah.
            // Fallback ke perhitungan single-overhead hanya bila belum tersimpan.
            $storedTotal = (float) ($prod->total_production ?? 0);
            if ($storedTotal > 0) {
                $totalProduksi = $storedTotal;
            } else {
                $overheadType = $check?->overhead_type ?? 'None';
                $overheadValue = (float) ($check?->overhead_value ?? 0);
                $totalProduksi = $this->service->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);
            }
            $materialNeeds = $this->service->checkStockAvailability($this->service->calculateMaterialNeeds($formula->details, $totalProduksi));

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
                ->map(function ($batchGroup) {
                    return $batchGroup->map(fn($s) => [
                        'batch_number' => $s->batch_number ?? '-',
                        'qty_available' => (float) $s->qty_available,
                    ])->values()->toArray();
                });

            $product = Product::with('brand')
                ->where('formulation_id', $formula->id)
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->first();

            $batchNo = $group->pluck('batch_no')->filter()->unique()->implode(', ');

            $datasets[] = [
                'formula' => $formula,
                'product_name' => $product?->name ?? $first->product_name ?? '',
                'product_brand' => $product?->brand?->brand_name ?? $first->brand_name ?? '',
                'qty' => $qtyProduksi,
                'netto' => $nettoProduk,
                'total_produksi' => $totalProduksi,
                'batch_no' => $batchNo ?: ($request->query('batch') ?? ''),
                'keterangan' => $group->pluck('notes')->filter()->unique()->implode(', '),
                'batches_by_ingredient' => $stockBatches,
            ];
        }

        if (empty($datasets)) {
            abort(404, 'Tidak ada produksi dengan data formula yang lengkap.');
        }

        $pdf = new CatatanPengolahanSampleCalculatorFpdf(
            $kop, $datasets[0], $preparedBySignature, $reviewedBySignature, $approvedBySignature
        );

        $content = $pdf->build($datasets);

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
                    'p.category',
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
                DB::raw('COALESCE(p.formula_id, c.formula_id) as resolved_formula_id'),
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
            'total_production' => 'nullable|numeric|min:0',
            'total_lot' => 'nullable|integer|min:1',
            'formula_id' => 'nullable|exists:t_formula,id',
        ]);

        $machine = ResourceMachine::findOrFail($validated['machine_id']);
        $cap = (float) $machine->max_cap_kg;
        $expiredYears = isset($validated['formula_id'])
            ? FormulaSpecification::where('formula_id', $validated['formula_id'])->value('expired')
            : null;

        $kgFactor = in_array($validated['uom'], ['kg', 'L']) ? 1 : 0.001;

        $totalBase = $validated['total_qty'] * $validated['netto'];

        // Bila total produksi dikirim dari form (hasil kalkulasi per-PO saat merge),
        // pakai nilai itu agar qty batch konsisten dengan production.total_production.
        $providedTotal = (float) ($validated['total_production'] ?? 0);
        if ($providedTotal > 0) {
            $totalProd = $providedTotal;
        } else {
            $totalProd = $totalBase;
            if ($validated['overhead_type'] === 'Nominal') {
                $totalProd = $totalBase + (float) ($validated['overhead_value'] ?? 0);
            } elseif ($validated['overhead_type'] === 'Persentase') {
                $totalProd = $totalBase * (1 + (float) ($validated['overhead_value'] ?? 0) / 100);
            }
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
            'expired_years' => $expiredYears !== null ? (int) $expiredYears : null,
            'items' => $items,
        ]);
    }

    protected function resolveExpiredDate(string $batchNo, ?string $manualExpiry, $expiredYears): ?string
    {
        $manualDate = $this->expiredDateFromMmYy($manualExpiry);
        if ($manualDate !== null) {
            return $manualDate;
        }

        return $this->expiredDateFromBatch($batchNo, $expiredYears);
    }

    protected function expiredDateFromMmYy(?string $value): ?string
    {
        if (!preg_match('/^(\d{2})(\d{2})$/', trim((string) $value), $matches)) {
            return null;
        }

        $month = (int) $matches[1];
        if ($month < 1 || $month > 12) {
            return null;
        }

        $year = 2000 + (int) $matches[2];

        return \Carbon\Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
    }

    protected function expiredDateFromBatch(string $batchNo, $expiredYears): ?string
    {
        $batchNo = trim($batchNo);
        if (!preg_match('/^(\d{2})(\d{2})\s+(\d{3})/', $batchNo, $matches) || $expiredYears === null) {
            return null;
        }

        $month = (int) $matches[1];
        if ($month < 1 || $month > 12) {
            return null;
        }

        $year = 2000 + (int) $matches[2] + (int) $expiredYears;

        return \Carbon\Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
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

    public function calculateProduction()
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $page = 'PPIC - Kalkulator Production';

        $formulas = Formula::with('customer', 'formulator')
            ->where('status', 'release')
            ->orderByDesc('created_at')
            ->get();

        $productNameByFormula = Product::select('formulation_id', 'name', 'status')
            ->whereIn('formulation_id', $formulas->pluck('id'))
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->get()
            ->unique('formulation_id')
            ->pluck('name', 'formulation_id');

        return view('pages.admin.ppic.produksi.calculate-production', compact('page', 'formulas', 'productNameByFormula'));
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

    public function storeProductionCalculationHistory(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'qty_produksi' => 'required|numeric|min:0.001',
            'netto' => 'required|numeric|min:0.001',
            'overhead_type' => 'in:Persentase,Nominal,None',
            'overhead_value' => 'numeric|min:0',
            'no_batch' => 'nullable|string|max:50',
            'keterangan' => 'nullable|string',
        ]);

        $formula = Formula::findOrFail($request->formula_id);

        $nettoProduk = (float) $request->netto;
        $qtyProduksi = (float) $request->qty_produksi;
        $overheadType = $request->overhead_type ?? 'None';
        $overheadValue = (float) ($request->overhead_value ?? 0);

        $totalProduksi = $this->service->calculateTotalProduksi($qtyProduksi, $nettoProduk, $overheadType, $overheadValue);

        $productName = Product::select('name')
            ->where('formulation_id', $formula->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->value('name') ?? '';

        ProductionCalculationHistory::create([
            'formula_id' => $formula->id,
            'formula_no' => $formula->formula_no,
            'product_name' => $productName,
            'product_name_rnd' => $formula->product_name,
            'qty_produksi' => $qtyProduksi,
            'netto' => $nettoProduk,
            'overhead_type' => $overheadType,
            'overhead_value' => $overheadValue,
            'total_produksi' => $totalProduksi,
            'no_batch' => $request->input('no_batch'),
            'keterangan' => $request->input('keterangan'),
            'created_by' => auth()->id(),
        ]);

        return response()->json(['success' => true]);
    }

    public function calculateIngredientAntara()
    {
        $page = 'PPIC - Kalkulator Ingredient Antara';

        $ingredients = IngredientsTechnical::with('ingredientMaster', 'supplier')
            ->whereHas('breakdowns')
            ->orderBy('ingredient_name')
            ->get();

        return view('pages.admin.ppic.produksi.calculate-ingredient-antara', compact('page', 'ingredients'));
    }

    public function apiCalculateIngredientAntara(Request $request)
    {
        $request->validate([
            'ingredient_technical_id' => 'required|exists:m_ingredients_technical,id',
            'qty_total' => 'required|numeric|min:0.001',
        ]);

        $parentIng = IngredientsTechnical::with('ingredientMaster', 'supplier')->findOrFail($request->ingredient_technical_id);

        $breakdowns = IngredientBreakdown::with('childIngredient.supplier')
            ->where('parent_ingredient_id', $parentIng->id)
            ->get();

        if ($breakdowns->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Bahan ini tidak memiliki breakdown (anak bahan).',
            ], 422);
        }

        $qtyTotal = (float) $request->qty_total;
        $children = $breakdowns->map(function ($bd) use ($qtyTotal) {
            $childIng = $bd->childIngredient;
            $percentage = $bd->percentage;
            $qtyChild = round($qtyTotal * $percentage / 100, 3);

            $isUnlimited = $childIng && $childIng->is_unlimited;

            $stock = 0;
            if (!$isUnlimited && $childIng) {
                $stock = Stock::where('item_type', 'IngredientsTechnical')
                    ->where('item_id', $childIng->id)
                    ->where('status_qc', 'Release')
                    ->sum('qty_available');
            }

            return [
                'child_ingredient_id' => $childIng->id ?? null,
                'child_name' => $childIng->ingredient_name ?? '-',
                'child_supplier' => optional(optional($childIng)->supplier)->full_name ?? '-',
                'percentage' => $percentage,
                'qty_needed' => $qtyChild,
                'qty_needed_formatted' => number_format($qtyChild, 2, ',', '.'),
                'stock' => $isUnlimited ? null : round($stock, 3),
                'stock_formatted' => $isUnlimited ? 'Unlimited' : number_format($stock, 2, ',', '.'),
                'status' => $isUnlimited ? 'CUKUP' : ($qtyChild <= $stock ? 'CUKUP' : 'KURANG'),
                'selisih' => $isUnlimited ? 0 : max(0, round($qtyChild - $stock, 3)),
                'selisih_formatted' => $isUnlimited ? '0' : number_format(max(0, round($qtyChild - $stock, 3)), 2, ',', '.'),
                'is_unlimited' => $isUnlimited,
            ];
        });

        return response()->json([
            'success' => true,
            'parent' => [
                'id' => $parentIng->id,
                'name' => $parentIng->ingredient_name ?? '-',
                'master_name' => optional($parentIng->ingredientMaster)->name ?? '-',
                'supplier' => optional($parentIng->supplier)->full_name ?? '-',
            ],
            'qty_total' => $qtyTotal,
            'qty_total_formatted' => number_format($qtyTotal, 2, ',', '.'),
            'children' => $children,
        ]);
    }

    public function printIngredientAntara(Request $request)
    {
        $request->validate([
            'ingredient_technical_id' => 'required|exists:m_ingredients_technical,id',
            'qty_total' => 'required|numeric|min:0.001',
            'product' => 'nullable|string|max:255',
            'po' => 'nullable|string|max:255',
        ]);

        $parentIng = IngredientsTechnical::with('ingredientMaster', 'supplier')->findOrFail($request->ingredient_technical_id);

        $breakdowns = IngredientBreakdown::with('childIngredient.supplier')
            ->where('parent_ingredient_id', $parentIng->id)
            ->get();

        if ($breakdowns->isEmpty()) {
            return redirect()->back()->with('error', 'Bahan ini tidak memiliki breakdown.');
        }

        $qtyTotal = (float) $request->qty_total;
        $children = $breakdowns->map(function ($bd) use ($qtyTotal) {
            $childIng = $bd->childIngredient;
            $percentage = $bd->percentage;
            $qtyChild = round($qtyTotal * $percentage / 100, 3);
            $isUnlimited = $childIng && $childIng->is_unlimited;

            $stock = 0;
            if (!$isUnlimited && $childIng) {
                $stock = Stock::where('item_type', 'IngredientsTechnical')
                    ->where('item_id', $childIng->id)
                    ->where('status_qc', 'Release')
                    ->sum('qty_available');
            }

            return [
                'child_name' => $childIng->ingredient_name ?? '-',
                'child_supplier' => optional(optional($childIng)->supplier)->full_name ?? '-',
                'percentage' => $percentage,
                'qty_needed' => $qtyChild,
                'stock' => $isUnlimited ? null : round($stock, 3),
                'status' => $isUnlimited ? 'CUKUP' : ($qtyChild <= $stock ? 'CUKUP' : 'KURANG'),
                'selisih' => $isUnlimited ? 0 : max(0, round($qtyChild - $stock, 3)),
                'is_unlimited' => $isUnlimited,
            ];
        });

        $pdf = new \App\Fpdf\IngredientAntaraPrintFpdf(
            $parentIng->ingredient_name ?? '-',
            optional($parentIng->ingredientMaster)->name ?? '-',
            optional($parentIng->supplier)->full_name ?? '-',
            $qtyTotal,
            $children->toArray(),
            $request->product ?? '',
            $request->po ?? ''
        );
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    /**
     * Link ProductionItems to active KopBatchRecords (6 types)
     */
    protected function linkProductionItemsToKopRecords(Production $production): void
    {
        // Get all 6 active KopBatchRecords keyed by type
        $activeRecords = KopBatchRecord::where('is_active', true)
            ->whereIn('type', [
                'batch_weighing_record',
                'raw_material',
                'packaging',
                'facility_readiness_checklist',
                'packaging_line_inspection',
                'batch_review_record',
            ])
            ->get()
            ->keyBy('type');

        foreach ($production->items as $item) {
            // Only create if not already linked
            if (!$item->kopBatchRecords) {
                ProductionKopBatchRecord::create([
                    'production_item_id' => $item->id,
                    'weighing_id'        => $activeRecords->get('batch_weighing_record')?->id,
                    'raw_material_id'    => $activeRecords->get('raw_material')?->id,
                    'packaging_id'       => $activeRecords->get('packaging')?->id,
                    'readiness_id'       => $activeRecords->get('facility_readiness_checklist')?->id,
                    'line_inspection_id' => $activeRecords->get('packaging_line_inspection')?->id,
                    'review_id'          => $activeRecords->get('batch_review_record')?->id,
                ]);
            }
        }
    }

    /**
     * API: Get guidance list for selected batch
     */
    public function apiGuidanceList(Request $request)
    {
        try {
            $batch = $request->input('batch');
            if (empty($batch)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Batch tidak boleh kosong.',
                    'data' => []
                ], 400);
            }

            // Find production items by batch number
            $productionItem = \App\Models\ProductionItem::where('batch_no', 'like', '%' . $batch . '%')
                ->with(['production.product'])
                ->first();

            if (!$productionItem || !$productionItem->production || !$productionItem->production->product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk tidak ditemukan untuk batch ini.',
                    'data' => []
                ], 404);
            }

            $productId = $productionItem->production->product_id;

            // Get all guidance for this product
            $guidances = \App\Models\Guidance::where('product_id', $productId)
                ->with(['brand:id,brand_name', 'product:id,name', 'customer:id,nama_customer'])
                ->orderByDesc('created_at')
                ->get();

            if ($guidances->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tidak ada guidance untuk produk ini.',
                    'data' => []
                ]);
            }

            $data = $guidances->map(function ($guidance) {
                $variants = [];
                if ($guidance->product_variant) {
                    $variantIds = is_array($guidance->product_variant) 
                        ? $guidance->product_variant 
                        : json_decode($guidance->product_variant, true);
                    
                    if (!empty($variantIds)) {
                        $variantModels = \App\Models\ProductVariant::whereIn('id', $variantIds)
                            ->with('uom:id,name,symbol')
                            ->orderBy('netto')
                            ->get();
                        
                        $variants = $variantModels->map(function($v) {
                            $formatted = rtrim(rtrim(number_format($v->netto, 3, '.', ''), '0'), '.');
                            $uomSymbol = $v->uom?->symbol ?? $v->uom?->name ?? 'UOM';
                            return $formatted . ' ' . $uomSymbol;
                        })->toArray();
                    }
                }

                return [
                    'id' => $guidance->id,
                    'doc_number' => $guidance->doc_number,
                    'product_name' => $guidance->product?->name ?? '-',
                    'brand_name' => $guidance->brand?->brand_name ?? '-',
                    'customer_name' => $guidance->customer?->nama_customer ?? '-',
                    'no_bpom' => $guidance->no_bpom,
                    'effective_date' => $guidance->effective_date ? $guidance->effective_date->translatedFormat('j F Y') : null,
                    'is_template' => (bool) $guidance->is_template,
                    'file_path' => $guidance->file_path,
                    'variants' => $variants,
                    'preview_url' => route('ppic.produksi.guidance-preview', $guidance->id),
                    'public_url' => route('public.guidance.show', $guidance->token),
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Data guidance berhasil dimuat.',
                'data' => $data
            ]);

        } catch (\Exception $e) {
            \Log::error('Error in apiGuidanceList: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Preview Guidance PDF (baik template maupun upload)
     */
    public function guidancePreview($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        try {
            $guidance = \App\Models\Guidance::findOrFail($id);

            // Jika upload file, redirect langsung ke file
            if (!$guidance->is_template && $guidance->file_path) {
                $filePath = storage_path('app/public/' . $guidance->file_path);
                
                if (!file_exists($filePath)) {
                    abort(404, 'File tidak ditemukan');
                }

                $extension = strtolower(pathinfo($guidance->file_path, PATHINFO_EXTENSION));
                
                if ($extension === 'pdf') {
                    return response()->file($filePath, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => 'inline; filename="' . basename($guidance->file_path) . '"'
                    ]);
                } else {
                    // Untuk image atau file lain, tampilkan atau download
                    $mimeType = mime_content_type($filePath);
                    return response()->file($filePath, [
                        'Content-Type' => $mimeType,
                        'Content-Disposition' => 'inline; filename="' . basename($guidance->file_path) . '"'
                    ]);
                }
            }

            // Jika template, redirect ke route PDF guidance
            return redirect()->route('public.guidance.pdf', $guidance->token);

        } catch (\Exception $e) {
            \Log::error('Error in guidancePreview: ' . $e->getMessage());
            abort(500, 'Terjadi kesalahan saat memuat guidance');
        }
    }
}
