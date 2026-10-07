<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\ProductionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class ExpiredProductController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->can('view rnd expired products'), 403);

        if ($request->ajax()) {
            $query = ProductionItem::query()
                ->select([
                    't_production_items.*',
                    'p.production_no',
                    'p.product_id',
                    'p.formula_id',
                    'f.formula_no',
                    'prod.name as product_name',
                    'b.brand_name',
                    'p.netto',
                    'u.symbol as uom_symbol',
                ])
                ->from('t_production_items')
                ->join('t_production as p', 'p.id', '=', 't_production_items.production_id')
                ->leftJoin('t_formula as f', 'f.id', '=', 'p.formula_id')
                ->leftJoin('m_products as prod', 'prod.id', '=', 'p.product_id')
                ->leftJoin('m_brand as b', 'b.id', '=', 'prod.brand_id')
                ->leftJoin('m_uom as u', 'u.id', '=', 'p.uom_id')
                ->orderByDesc('t_production_items.created_at');

            $filter = $request->get('filter', 'all');
            if ($filter === 'belum') {
                $query->whereNull('t_production_items.expired_date');
            } elseif ($filter === 'sudah') {
                $query->whereNotNull('t_production_items.expired_date');
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('produk', function ($pi) {
                    $name = ($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-');
                    $netto = (float) ($pi->netto ?? 0);
                    $fmt = $netto == (int) $netto
                        ? number_format($netto, 0, ',', '.')
                        : rtrim(rtrim(number_format($netto, 3, ',', '.'), '0'), ',');
                    $uom = $pi->uom_symbol ?? 'gr';
                    return '<strong>' . e($name) . ' ' . $fmt . ' ' . $uom . '</strong>';
                })
                ->addColumn('no_formulasi', function ($pi) {
                    return $pi->formula_no ?: '-';
                })
                ->addColumn('production_date', function ($pi) {
                    return $pi->production_date ? date('d/m/Y', strtotime($pi->production_date)) : '-';
                })
                ->addColumn('expired_date_display', function ($pi) {
                    if ($pi->expired_date) {
                        $d = \Carbon\Carbon::parse($pi->expired_date);
                        return '<span class="label label-success">' . $d->format('m/y') . '</span>';
                    }
                    return '<span class="label label-danger">Belum Diisi</span>';
                })
                ->addColumn('action', function ($pi) {
                    $canEdit = Auth::user()->can('edit rnd expired products');
                    if (!$canEdit) {
                        return '';
                    }
                    $expired = $pi->expired_date ? \Carbon\Carbon::parse($pi->expired_date)->format('Y-m') : '';
                    $label = $pi->expired_date ? 'Edit' : 'Input';
                    return '<button type="button" class="btn btn-xs btn-primary btn-input-expired" '
                        . 'data-item-id="' . $pi->id . '" '
                        . 'data-batch="' . e($pi->batch_no) . '" '
                        . 'data-produk="' . e(($pi->brand_name ? $pi->brand_name . ' ' : '') . ($pi->product_name ?? '-')) . '" '
                        . 'data-expired="' . $expired . '">'
                        . '<i class="fa fa-calendar"></i> ' . $label . '</button>';
                })
                ->rawColumns(['produk', 'expired_date_display', 'action'])
                ->filterColumn('no_formulasi', function ($query, $keyword) {
                    $query->where('f.formula_no', 'like', "%{$keyword}%");
                })
                ->filterColumn('produk', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('prod.name', 'like', "%{$keyword}%")
                            ->orWhere('b.brand_name', 'like', "%{$keyword}%");
                    });
                })
                ->make(true);
        }

        $totalCount = ProductionItem::count();
        $belumCount = ProductionItem::whereNull('expired_date')->count();
        $sudahCount = ProductionItem::whereNotNull('expired_date')->count();

        $page = 'Expired Product';
        return view('pages.admin.rnd.expired_product.index', compact('page', 'totalCount', 'belumCount', 'sudahCount'));
    }

    public function update(Request $request, ProductionItem $item)
    {
        abort_unless(Auth::user()->can('edit rnd expired products'), 403);

        $request->validate([
            'expired_date' => 'required|date_format:Y-m',
        ]);

        // Simpan sebagai tanggal 1 bulan tersebut
        $date = \Carbon\Carbon::createFromFormat('Y-m', $request->expired_date)->startOfMonth();

        $item->update([
            'expired_date' => $date,
        ]);

        // Sync expired_date ke t_stock yang sudah terkirim ke Gudang Ruahan
        \App\Models\Stock::where('batch_number', $item->batch_no)
            ->where('warehouses_category', 'Gudang Ruahan')
            ->update(['expiry_date' => $date]);

        return redirect()->route('expired-products.index')
            ->with('success', 'Expired Date batch ' . $item->batch_no . ' berhasil diperbarui: ' . $date->format('m/y'));
    }
}
