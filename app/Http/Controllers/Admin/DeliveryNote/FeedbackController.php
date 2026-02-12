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

            $query = \App\Models\SampleDeliveryItem::with(['delivery.customer', 'delivery.sender', 'formula', 'unit', 'feedbackBy'])
                ->select('t_sample_delivery_item.*')
                ->whereHas('delivery', function($q) {
                    $q->whereIn('status_delivery', ['sent', 'received', 'revision', 'cancelled']);
                })
                ->orderBy('t_sample_delivery_item.created_at', 'desc');

            if ($request->has('status') && $request->status !== 'all') {
                $query->where('status_item', $request->status);
            }
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('delivery_info', function($row) {
                    $html = '<div style="line-height: 1.6;">';
                    $html .= '<strong class="text-primary">' . ($row->delivery->sj_no ?? '-') . '</strong><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-calendar"></i> ' . ($row->delivery->delivery_date ? $row->delivery->delivery_date->format('d/m/Y') : '-') . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-building"></i> ' . ($row->delivery && $row->delivery->customer ? $row->delivery->customer->nama_customer : '-') . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-user"></i> ' . ($row->delivery && $row->delivery->sender ? $row->delivery->sender->name : '-') . '</small>';
                    $html .= '</div>';
                    $html .= '<span class="delivery-id" data-delivery-id="' . $row->delivery_id . '" style="display:none;"></span>';
                    
                    return $html;
                })
                ->addColumn('formula_info', function($row) {
                    return '
                        <div>
                            <strong class="text-primary">' . ($row->formula->formula_no ?? '-') . '</strong><br>
                            <small>' . ($row->formula->product_name ?? '-') . '</small>
                        </div>
                    ';
                })
                ->addColumn('qty_info', function($row) {
                    $netto = $row->netto_custom == floor($row->netto_custom) ? number_format($row->netto_custom, 0) : number_format($row->netto_custom, 2);
                    return '<small>' . $netto . ' ' . ($row->unit->symbol ?? '') . ' x ' . $row->qty_send . '</small>';
                })
                ->addColumn('status_info', function($row) {
                    $html = '';
                    
                    if ($row->status_item === 'revision' && $row->formula_id) {
                        $latestTrial = \App\Models\Formula::where('sample_request_id', $row->formula->sample_request_id)
                            ->where('sequence_no', $row->formula->sequence_no)
                            ->where('id', '!=', $row->formula_id)
                            ->orderBy('trial_no', 'desc')
                            ->first();
                        
                        if ($latestTrial && $latestTrial->status !== 'draft') {
                            $html .= '<span class="badge ' . $row->status_color . '" style="text-decoration: line-through;">' . $row->status_label . '</span>';
                            $html .= '<br><span class="badge badge-success" style="margin-top: 4px;">Sudah Dikerjakan</span>';
                        } elseif ($latestTrial && $latestTrial->status === 'draft') {
                            $html .= '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                            $html .= '<br><span class="badge badge-warning" style="margin-top: 4px;">Sedang Dikerjakan</span>';
                        } else {
                            $html .= '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                        }
                    } else {
                        $html .= '<span class="badge ' . $row->status_color . '">' . $row->status_label . '</span>';
                    }
                    
                    if ($row->feedback_date) {
                        $html .= '<br><small class="text-muted">' . $row->feedback_date->format('d/m H:i') . '</small>';
                    }
                    if ($row->feedbackBy) {
                        $html .= '<br><small class="text-muted">oleh: ' . $row->feedbackBy->name . '</small>';
                    }
                    return $html;
                })
                ->addColumn('action', function($row) {
                    $html = '';
                    
                    if ($row->status_item === 'pending') {
                        $html .= '
                            <button type="button" class="btn btn-primary btn-xs btn-feedback" 
                                data-item-id="' . $row->id . '" 
                                data-formula="' . ($row->formula->formula_no ?? '-') . '">
                                <i class="fa fa-edit"></i> Beri Feedback
                            </button>
                        ';
                    } elseif ($row->status_item === 'revision' && $row->formula_id) {
                        $latestTrial = \App\Models\Formula::where('sample_request_id', $row->formula->sample_request_id)
                            ->where('sequence_no', $row->formula->sequence_no)
                            ->where('id', '!=', $row->formula_id)
                            ->orderBy('trial_no', 'desc')
                            ->with('creator')
                            ->first();
                        
                        $html .= '
                            <a href="' . route('formulas.create-trial', $row->formula_id) . '" 
                               class="btn btn-warning btn-xs" 
                               title="Buat Trial Baru">
                                <i class="fa fa-flask"></i> Trial Baru
                            </a>
                        ';
                        
                        if ($latestTrial) {
                            $html .= '<div style="margin-top: 8px;">';
                            $html .= '<small class="text-muted" style="font-size: 10px; line-height: 1.4;">';
                            $html .= '<strong>' . $latestTrial->formula_no . '</strong><br>';
                            $html .= 'oleh: ' . ($latestTrial->creator->name ?? '-') . '<br>';
                            $html .= $latestTrial->created_at->format('d/m/Y H:i');
                            $html .= '</small>';
                            $html .= '</div>';
                        }
                    } else {
                        $html = '<span class="text-muted">-</span>';
                    }
                    
                    return $html;
                })
                ->rawColumns(['delivery_info', 'formula_info', 'qty_info', 'status_info', 'action'])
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
        $items = \App\Models\SampleDeliveryItem::whereHas('delivery', function($q) {
            $q->whereIn('status_delivery', ['sent', 'received', 'revision', 'cancelled']);
        });
        
        return [
            'pending' => (clone $items)->where('status_item', 'pending')->count(),
            'received' => (clone $items)->where('status_item', 'received')->count(),
            'revision' => (clone $items)->where('status_item', 'revision')->count(),
            'cancelled' => (clone $items)->where('status_item', 'cancelled')->count(),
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