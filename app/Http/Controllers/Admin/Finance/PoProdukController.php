<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrderItem;
use App\Models\MasterData\Attribute;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PoProdukController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view po product'), 403);

        $canViewQty   = auth()->user()->can('view qty po product');
        $canViewPrice = auth()->user()->can('view price po product');

        if ($request->ajax()) {
            $fgCategoryId = Attribute::where('code', 'FG')->value('id');

            $query = PurchaseOrderItem::with(['purchaseOrder.customer', 'purchaseOrder.brand', 'product', 'uom'])
                ->whereHas('purchaseOrder', fn($q) => $q->where('po_category', $fgCategoryId))
                ->orderByDesc(
                    PurchaseOrderItem::select('po_date')
                        ->from('t_purchase_orders')
                        ->whereColumn('t_purchase_orders.id', 't_purchase_orders_items.purchase_orders_id')
                        ->limit(1)
                );

            $dataTable = DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_number', fn($r) => $r->purchaseOrder->po_number ?? '-')
                ->addColumn('po_date_fmt', fn($r) => $r->purchaseOrder->po_date ? Carbon::parse($r->purchaseOrder->po_date)->format('d/m/Y') : '-')
                ->addColumn('customer_brand', function ($r) {
                    $customer = $r->purchaseOrder->customer?->full_name ?? '-';
                    $brand    = $r->purchaseOrder->brand?->brand_name ?? '';
                    $html = '';
                    if ($brand) {
                        $html = '<div style="margin-top:2px"><i class="fa fa-tag"></i> ' . e($brand) . '</div>';
                    }
                    $html = '<div><i class="fa fa-building"></i> ' . e($customer) . '</div>' . $html;
                    return $html;
                })
                ->addColumn('product_name', fn($r) => $r->product?->name ?? '-')
                ->rawColumns(['customer_brand'])
                ->filter(function ($q) use ($request) {
                    if ($keyword = $request->input('search.value')) {
                        $q->where(function ($w) use ($keyword) {
                            $w->whereHas('purchaseOrder', fn($pq) => $pq->where('po_number', 'like', "%$keyword%"))
                              ->orWhereHas('purchaseOrder.customer', fn($cq) => $cq->where('nama_customer', 'like', "%$keyword%"))
                              ->orWhereHas('purchaseOrder.brand', fn($bq) => $bq->where('brand_name', 'like', "%$keyword%"))
                              ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%$keyword%"));
                        });
                    }
                });

            if ($canViewQty) {
                $dataTable->addColumn('qty_display', function ($r) {
                    $qty = (int) $r->qty;
                    $uom = $r->uom?->symbol ?? $r->uom?->name ?? '';
                    $uom = str_replace(['gram', 'Gram', 'GRAM'], 'gr', $uom);
                    return $qty . ' ' . $uom;
                });
            }

            if ($canViewPrice) {
                $dataTable->addColumn('price_fmt', fn($r) => 'Rp' . number_format($r->price_per_qty, 0, ',', '.'))
                    ->addColumn('total_fmt', fn($r) => 'Rp' . number_format($r->price_per_qty * $r->qty, 0, ',', '.'));
            }

            return $dataTable->make(true);
        }

        return view('pages.admin.finance.po_produk.index', [
            'page' => 'PO Produk',
        ]);
    }
}
