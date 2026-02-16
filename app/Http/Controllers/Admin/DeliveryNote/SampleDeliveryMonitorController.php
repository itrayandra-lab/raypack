<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Http\Controllers\Controller;
use App\Models\SampleDelivery;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SampleDeliveryMonitorController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $deliveries = SampleDelivery::with(['customer', 'sender.division', 'items'])
                ->select('t_sample_delivery.*')
                ->orderBy('created_at', 'desc');
            
            return DataTables::of($deliveries)
                ->addIndexColumn()
                ->addColumn('sj_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('sample-delivery-monitor.show', $row->id) . '" class="text-primary font-weight-bold">' . $row->sj_no . '</a><br>
                            <span class="text-muted">' . $row->formatted_delivery_date . '</span>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('sender_info', function($row) {
                    $senderInfo = $row->sender ? $row->sender->name : '-';
                    $division = $row->sender && $row->sender->division ? $row->sender->division->nama_divisi : '';
                    
                    return '
                        <div>
                            <strong>' . $senderInfo . '</strong><br>
                            <small class="text-muted">' . $division . '</small>
                        </div>
                    ';
                })
                ->addColumn('receiver_info', function($row) {
                    return $row->receiver_name ?: '-';
                })
                ->addColumn('items_count', function($row) {
                    $count = $row->items->count();
                    return '<span class="badge badge-info">' . $count . ' Item</span>';
                })
                ->addColumn('status_info', function($row) {
                    return '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                })
                ->addColumn('delivery_address', function($row) {
                    return $row->delivery_address ? substr($row->delivery_address, 0, 50) . '...' : '-';
                })
                ->addColumn('action', function($row) {
                    $actions = '
                        <div class="btn-group">
                            <a href="' . route('sample-delivery-monitor.show', $row->id) . '" class="btn btn-info btn-xs" title="Detail">
                                <i class="fa fa-eye"></i>
                            </a>';
                    
                    if (in_array($row->status_delivery, ['draft', 'sent'])) {
                        $actions .= '
                            <a href="' . route('sample-deliveries.print', $row->id) . '" class="btn btn-success btn-xs" title="Cetak SJS" target="_blank">
                                <i class="fa fa-print"></i>
                            </a>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->rawColumns(['sj_info', 'sender_info', 'items_count', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'Monitor Surat Jalan Sampel';
        return view('pages.admin.sample_delivery_monitor.index', compact('page'));
    }

    public function show($id)
    {
        $delivery = SampleDelivery::with(['customer', 'sender.division', 'items.formula.sampleRequest', 'items.unit'])->findOrFail($id);
        
        $page = 'Detail Monitor Surat Jalan - ' . $delivery->sj_no;
        return view('pages.admin.sample_delivery_monitor.show', compact('page', 'delivery'));
    }
}