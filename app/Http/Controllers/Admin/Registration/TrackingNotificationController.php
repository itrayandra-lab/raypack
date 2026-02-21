<?php

namespace App\Http\Controllers\Admin\Registration;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class TrackingNotificationController extends Controller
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
            ->whereHas('purchaseOrder', function($q) {
                $q->whereHas('category', function($cat) {
                    $cat->where('code', 'LEGAL');
                })
                ->whereHas('statusOrder', function($status) {
                    // Exclude only DRAFT_SO, include CONFIRM_SO and others
                    $status->where('code', '!=', 'DRAFT_SO');
                });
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
                    $formulaNo = '-';
                    $productName = '-';
                    
                    // Get formula number
                    if ($row->formula_id && $row->formula) {
                        $formulaNo = $row->formula->formula_no;
                        // Get product name from formula if available
                        if ($row->formula->product_name) {
                            $productName = $row->formula->product_name;
                        }
                    }
                    
                    // Get product name from product_id if not from formula
                    if ($row->product_id && $row->product && $productName === '-') {
                        $productName = $row->product->product_name;
                    }
                    
                    // Fallback to description if no product name
                    if ($row->description && $productName === '-') {
                        $productName = $row->description;
                    }
                    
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
                    $statusName = $row->purchaseOrder->statusOrder->name;
                    $badgeClass = 'badge-secondary';
                    
                    // Map status to badge colors
                    switch($statusCode) {
                        case 'CONFIRM_SO':
                            $badgeClass = 'badge-success';
                            break;
                        case 'PROCESSING_SO':
                        case 'PROCESS_SO':
                            $badgeClass = 'badge-primary';
                            break;
                        case 'DONE_SO':
                            $badgeClass = 'badge-success';
                            break;
                        case 'CANCELED_SO':
                        case 'CANCELLED_SO':
                            $badgeClass = 'badge-danger';
                            break;
                        case 'PENDING_SO':
                            $badgeClass = 'badge-warning';
                            break;
                        case 'SENT_SO':
                            $badgeClass = 'badge-info';
                            break;
                    }
                    
                    return '<span class="badge ' . $badgeClass . '">' . $statusName . '</span>';
                })
                ->rawColumns(['po_info', 'formula_info', 'status'])
                ->make(true);
        }

        $page = 'Tracking/Notif';
        return view('pages.admin.registration.tracking_notification.index', compact('page'));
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

        $page = 'Tracking/Notif Detail';
        return view('pages.admin.registration.tracking_notification.show', compact('page', 'purchaseOrder'));
    }
}
