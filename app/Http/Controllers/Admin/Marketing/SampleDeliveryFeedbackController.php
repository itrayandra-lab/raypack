<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Models\SampleDelivery;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SampleDeliveryFeedbackController extends Controller
{
    private function checkMarketingAccess()
    {
        $user = auth()->user();
        if (!$user->employee || $user->employee->division->code_div !== 'MKT') {
            abort(403, 'Akses hanya untuk divisi Marketing');
        }
    }

    public function index(Request $request)
    {
        $this->checkMarketingAccess();

        if ($request->ajax()) {
            $deliveries = SampleDelivery::with(['customer', 'sender', 'items'])
                ->where('status_delivery', '!=', 'draft') // Only sent deliveries
                ->select('t_sample_delivery.*')
                ->orderBy('created_at', 'desc');
            
            return DataTables::of($deliveries)
                ->addIndexColumn()
                ->addColumn('sj_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('marketing.sample-delivery-feedback.show', $row->id) . '" class="text-primary font-weight-bold">' . $row->sj_no . '</a><br>
                            <span class="text-muted">' . $row->formatted_delivery_date . '</span>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('sender_info', function($row) {
                    return $row->sender ? $row->sender->name : '-';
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
                ->addColumn('action', function($row) {
                    $actions = '
                        <div class="btn-group">
                            <a href="' . route('marketing.sample-delivery-feedback.show', $row->id) . '" class="btn btn-info btn-xs" title="Detail & Feedback">
                                <i class="fa fa-eye"></i>
                            </a>';
                    
                    if (in_array($row->status_delivery, ['sent', 'received'])) {
                        $actions .= '
                            <a href="' . route('sample-deliveries.print', $row->id) . '" class="btn btn-success btn-xs" title="Cetak SJS" target="_blank">
                                <i class="fa fa-print"></i>
                            </a>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->rawColumns(['sj_info', 'items_count', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'Feedback Sampel';
        return view('pages.admin.marketing.sample_delivery_feedback.index', compact('page'));
    }

    public function show($id)
    {
        $this->checkMarketingAccess();
        
        $delivery = SampleDelivery::with(['customer', 'sender', 'items.formula.sampleRequest'])->findOrFail($id);
        
        $page = 'Detail & Feedback Sampel - ' . $delivery->sj_no;
        return view('pages.admin.marketing.sample_delivery_feedback.show', compact('page', 'delivery'));
    }
}