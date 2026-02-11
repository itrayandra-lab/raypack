<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Http\Controllers\Controller;
use App\Models\SampleDelivery;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view sample feedback')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        if ($request->ajax()) {
            if ($request->has('get_counts')) {
                return response()->json($this->getStatusCounts());
            }

            $query = SampleDelivery::with(['customer', 'sender', 'items'])
                ->whereIn('status_delivery', ['sent', 'received', 'revision', 'cancelled'])
                ->select('t_sample_delivery.*')
                ->orderBy('created_at', 'desc');

            if ($request->has('status') && $request->status !== 'all') {
                $query->where('status_delivery', $request->status);
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('sj_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('delivery-note.feedback.show', $row->id) . '" class="text-primary font-weight-bold">' . $row->sj_no . '</a><br>
                            <span class="text-muted">' . $row->delivery_date->format('d/m/Y') . '</span>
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
                    $statusLabels = [
                        'sent' => ['Menunggu Konfirmasi', 'badge-warning'],
                        'received' => ['Diterima', 'badge-success'],
                        'revision' => ['Revisi', 'badge-info'],
                        'cancelled' => ['Ditolak', 'badge-danger']
                    ];
                    $statusInfo = $statusLabels[$row->status_delivery] ?? [$row->status_delivery, 'badge-secondary'];
                    
                    return '<span class="badge ' . $statusInfo[1] . '">' . $statusInfo[0] . '</span>';
                })
                ->addColumn('action', function($row) {
                    return '
                        <div class="btn-group">
                            <a href="' . route('delivery-note.feedback.show', $row->id) . '" class="btn btn-info btn-xs" title="Detail & Feedback">
                                <i class="fa fa-eye"></i> Detail
                            </a>
                        </div>';
                })
                ->rawColumns(['sj_info', 'items_count', 'status_info', 'action'])
                ->make(true);
        }
        
        $statusCounts = $this->getStatusCounts();
        $totalCount = array_sum($statusCounts);
        
        $page = 'Feedback Sampel';
        return view('pages.admin.delivery_note.feedback.index', compact('page', 'statusCounts', 'totalCount'));
    }

    public function show($id)
    {
        if (!auth()->user()->can('view sample feedback')) {
            abort(403);
        }

        $delivery = SampleDelivery::with(['customer', 'sender', 'items.formula.sampleRequest'])->findOrFail($id);
        
        $page = 'Detail & Feedback Sampel - ' . $delivery->sj_no;
        return view('pages.admin.delivery_note.feedback.show', compact('page', 'delivery'));
    }

    public function getStatusCounts()
    {
        return [
            'sent' => SampleDelivery::where('status_delivery', 'sent')->count(),
            'received' => SampleDelivery::where('status_delivery', 'received')->count(),
            'revision' => SampleDelivery::where('status_delivery', 'revision')->count(),
            'cancelled' => SampleDelivery::where('status_delivery', 'cancelled')->count(),
        ];
    }

    public function updateStatus(Request $request, $id)
    {
        $delivery = SampleDelivery::findOrFail($id);
        
        $request->validate([
            'status' => 'required|in:received,revision,cancelled',
            'feedback_notes' => 'nullable|string|max:1000'
        ]);

        $delivery->update([
            'status_delivery' => $request->status,
            'feedback_notes' => $request->feedback_notes,
            'feedback_date' => now(),
            'feedback_by' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diupdate'
        ]);
    }
}