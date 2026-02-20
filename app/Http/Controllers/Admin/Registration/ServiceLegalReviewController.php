<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ServiceLegalReviewController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = PurchaseOrderItem::with([
                'purchaseOrder.customer',
                'purchaseOrder.statusOrder',
                'product',
                'formula'
            ])
            ->whereHas('purchaseOrder.category', function($q) {
                $q->where('code', 'LEGAL');
            })
            ->orderBy('t_purchase_orders_items.created_at', 'desc');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('po_info', function($row) {
                    $html = '<div style="line-height: 1.6;">';
                    $html .= '<strong class="text-primary">' . ($row->purchaseOrder->po_number ?? '-') . '</strong><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-calendar"></i> ' . ($row->purchaseOrder->po_date ? $row->purchaseOrder->po_date->format('d/m/Y') : '-') . '</small>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('formula_info', function($row) {
                    $formulaNo = $row->formula ? $row->formula->formula_no : '-';
                    $productName = $row->product ? $row->product->product_name : '-';
                    
                    return '
                        <div>
                            <strong class="text-primary">' . $formulaNo . '</strong><br>
                            <small>' . $productName . '</small>
                        </div>
                    ';
                })
                ->addColumn('customer_name', function($row) {
                    return $row->purchaseOrder && $row->purchaseOrder->customer 
                        ? $row->purchaseOrder->customer->full_name 
                        : '-';
                })
                ->addColumn('status', function($row) {
                    if (!$row->purchaseOrder || !$row->purchaseOrder->statusOrder) {
                        return '<span class="badge badge-secondary">-</span>';
                    }
                    
                    $statusCode = $row->purchaseOrder->statusOrder->code;
                    
                    // Simplify to only show Confirmed or Draft
                    if ($statusCode === 'CONFIRM_SO') {
                        return '<span class="badge badge-success">Confirmed</span>';
                    } else {
                        return '<span class="badge badge-secondary">Draft</span>';
                    }
                })
                ->rawColumns(['po_info', 'formula_info', 'status'])
                ->make(true);
        }

        $page = 'Service Legal Review';
        return view('pages.admin.registration.service_legal_review.index', compact('page'));
    }

    public function show($id)
    {
        $purchaseOrder = PurchaseOrder::with([
            'customer',
            'supplier',
            'brand',
            'category',
            'statusOrder',
            'source',
            'items.product',
            'items.uom',
            'currency'
        ])->findOrFail($id);

        // Check if it's LEGAL category
        if (!$purchaseOrder->category || $purchaseOrder->category->code !== 'LEGAL') {
            abort(404, 'Purchase Order not found in Legal/Service category');
        }

        $page = 'Service Legal Review Detail';
        return view('pages.admin.registration.service_legal_review.show', compact('page', 'purchaseOrder'));
    }
}
