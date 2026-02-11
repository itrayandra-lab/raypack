<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Http\Controllers\Controller;
use App\Models\SampleDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

            $query = SampleDelivery::with(['customer', 'sender', 'items.formula', 'items' => function($q) {
                    $q->with('formula');
                }])
                ->whereIn('status_delivery', ['sent', 'received', 'revision', 'cancelled'])
                ->select('t_sample_delivery.*')
                ->orderBy('created_at', 'desc');

            if ($request->has('status') && $request->status !== 'all') {
                if ($request->status === 'pending') {
                    $query->whereHas('items', function($q) {
                        $q->where('status_item', 'pending');
                    });
                } else {
                    $query->whereHas('items', function($q) use ($request) {
                        $q->where('status_item', $request->status);
                    });
                }
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('sj_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('delivery-note.feedback.show', $row->id) . '" class="text-primary font-weight-bold">' . $row->sj_no . '</a><br>
                            <small class="text-muted">' . $row->delivery_date->format('d/m/Y') . '</small>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->customer ? $row->customer->nama_customer : '-';
                })
                ->addColumn('sender_info', function($row) {
                    return $row->sender ? $row->sender->name : '-';
                })
                ->addColumn('products_info', function($row) {
                    $html = '<div style="max-height: 100px; overflow-y: auto;">';
                    foreach($row->items as $item) {
                        $statusColor = [
                            'pending' => 'badge-secondary',
                            'received' => 'badge-success',
                            'revision' => 'badge-warning',
                            'cancelled' => 'badge-danger'
                        ];
                        $color = $statusColor[$item->status_item] ?? 'badge-secondary';
                        
                        $html .= '<div style="margin-bottom: 5px;">';
                        $html .= '<span class="badge ' . $color . '" style="font-size: 9px;">' . strtoupper($item->status_item) . '</span> ';
                        $html .= '<small>' . Str::limit($item->formula->product_name ?? '-', 35) . '</small>';
                        $html .= '</div>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('items_count', function($row) {
                    $pending = $row->items->where('status_item', 'pending')->count();
                    $received = $row->items->where('status_item', 'received')->count();
                    $revision = $row->items->where('status_item', 'revision')->count();
                    $cancelled = $row->items->where('status_item', 'cancelled')->count();
                    
                    $html = '<div>';
                    if ($pending > 0) $html .= '<span class="badge badge-secondary">' . $pending . ' Pending</span><br>';
                    if ($received > 0) $html .= '<span class="badge badge-success">' . $received . ' Diterima</span><br>';
                    if ($revision > 0) $html .= '<span class="badge badge-warning">' . $revision . ' Revisi</span><br>';
                    if ($cancelled > 0) $html .= '<span class="badge badge-danger">' . $cancelled . ' Ditolak</span>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('action', function($row) {
                    return '
                        <a href="' . route('delivery-note.feedback.show', $row->id) . '" class="btn btn-primary btn-xs">
                            <i class="fa fa-edit"></i> Feedback
                        </a>';
                })
                ->rawColumns(['sj_info', 'products_info', 'items_count', 'action'])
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

        $delivery = SampleDelivery::with(['customer', 'sender', 'items.formula.sampleRequest', 'items.feedbackBy', 'items.unit'])->findOrFail($id);
        
        $page = 'Detail & Feedback Sampel - ' . $delivery->sj_no;
        return view('pages.admin.delivery_note.feedback.show', compact('page', 'delivery'));
    }

    public function getStatusCounts()
    {
        $deliveries = SampleDelivery::with('items')->whereIn('status_delivery', ['sent', 'received', 'revision', 'cancelled'])->get();
        
        return [
            'pending' => $deliveries->filter(function($d) {
                return $d->items->where('status_item', 'pending')->count() > 0;
            })->count(),
            'received' => $deliveries->filter(function($d) {
                return $d->items->where('status_item', 'received')->count() > 0;
            })->count(),
            'revision' => $deliveries->filter(function($d) {
                return $d->items->where('status_item', 'revision')->count() > 0;
            })->count(),
            'cancelled' => $deliveries->filter(function($d) {
                return $d->items->where('status_item', 'cancelled')->count() > 0;
            })->count(),
        ];
    }

    public function updateStatus(Request $request, $id)
    {
        $item = \App\Models\SampleDeliveryItem::findOrFail($id);
        
        $request->validate([
            'status' => 'required|in:received,revision,cancelled',
            'feedback_notes' => 'nullable|string|max:1000'
        ]);

        $item->update([
            'status_item' => $request->status,
            'feedback_notes' => $request->feedback_notes,
            'feedback_date' => now(),
            'feedback_by' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Feedback berhasil disimpan'
        ]);
    }
}