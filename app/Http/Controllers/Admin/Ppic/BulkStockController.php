<?php

namespace App\Http\Controllers\Admin\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class BulkStockController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        if ($request->ajax()) {
            $query = Stock::with(['warehouse', 'uom'])
                ->where('warehouses_category', 'Bulk')
                ->orderByDesc('created_at');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('produk', function ($stock) {
                    $name = '-';
                    if ($stock->item_type === 'IngredientsTechnical' && $stock->item_id) {
                        $ing = \App\Models\IngredientsTechnical::with('ingredientMaster')
                            ->find($stock->item_id);
                        if ($ing && $ing->ingredientMaster) {
                            $name = $ing->ingredientMaster->name;
                        } elseif ($ing) {
                            $name = $ing->name ?? '-';
                        }
                    }
                    $product = \App\Models\Product::find($stock->item_id);
                    if ($product) {
                        $brand = $product->brand;
                        $name = ($brand ? $brand->brand_name . ' ' : '') . $product->name;
                    }
                    return $name;
                })
                ->addColumn('tanggal_masuk', function ($stock) {
                    return $stock->date_in ? date('d/m/Y', strtotime($stock->date_in)) : '-';
                })
                ->addColumn('expired_date_display', function ($stock) {
                    if ($stock->expiry_date) {
                        $d = \Carbon\Carbon::parse($stock->expiry_date);
                        return '<span class="label label-success">' . $d->format('m/y') . '</span>';
                    }
                    return '<span class="label label-default">-</span>';
                })
                ->addColumn('berat_total', function ($stock) {
                    return number_format((float) $stock->qty_total, 2, ',', '.') . ' ' . ($stock->uom?->symbol ?? 'gr');
                })
                ->addColumn('berat_tersedia', function ($stock) {
                    return number_format((float) $stock->qty_available, 2, ',', '.') . ' ' . ($stock->uom?->symbol ?? 'gr');
                })
                ->addColumn('berat_reserved', function ($stock) {
                    return number_format((float) $stock->qty_reserved, 2, ',', '.') . ' ' . ($stock->uom?->symbol ?? 'gr');
                })
                ->addColumn('status_qc_badge', function ($stock) {
                    $map = [
                        'Release' => ['label' => 'Release', 'class' => 'label-success'],
                        'Check QC' => ['label' => 'Check QC', 'class' => 'label-warning'],
                        'Rejected' => ['label' => 'Rejected', 'class' => 'label-danger'],
                    ];
                    $s = $map[$stock->status_qc] ?? ['label' => $stock->status_qc ?? '-', 'class' => 'label-default'];
                    return '<span class="label ' . $s['class'] . '">' . $s['label'] . '</span>';
                })
                ->addColumn('action', function ($stock) {
                    return '<a href="' . route('warehouse.bulk-stock.show', $stock->id) . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i></a>';
                })
                ->rawColumns(['expired_date_display', 'status_qc_badge', 'action'])
                ->filterColumn('produk', function ($query, $keyword) {
                    $query->where('batch_number', 'like', "%{$keyword}%");
                })
                ->make(true);
        }

        $page = 'Stock Bulk';
        return view('pages.admin.ppic.bulk_stock.index', compact('page'));
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('ppic.produksi.view'), 403);

        $stock = Stock::with(['warehouse', 'uom'])->findOrFail($id);
        abort_if($stock->warehouses_category !== 'Bulk', 404);

        $page = 'Detail Stock Bulk';
        return view('pages.admin.ppic.bulk_stock.show', compact('page', 'stock'));
    }
}
