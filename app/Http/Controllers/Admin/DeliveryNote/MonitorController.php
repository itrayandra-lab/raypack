<?php

namespace App\Http\Controllers\Admin\DeliveryNote;

use App\Http\Controllers\Controller;
use App\Models\SampleDelivery;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class MonitorController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->can('view delivery monitoring')) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $user = auth()->user();

        if ($request->ajax()) {
            $deliveries = SampleDelivery::with(['customer', 'sender.division', 'items.formula.sampleRequest'])
                ->select('t_sample_delivery.*')
                ->orderBy('created_at', 'desc');
            
            $deliveries = $this->applyCompanyFilter($deliveries, $user);
            
            if ($request->has('status') && $request->status !== 'semua') {
                $deliveries->where('status_delivery', $request->status);
            }
            
            return DataTables::of($deliveries)
                ->addIndexColumn()
                ->addColumn('sj_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('delivery-note.monitor.show', $row->id) . '" class="text-primary font-weight-bold">' . $row->sj_no . '</a><br>
                            <span class="text-muted">' . $row->delivery_date->format('d/m/Y') . '</span>
                        </div>
                    ';
                })
                ->addColumn('customer_info', function($row) {
                    return $row->customer ? $row->customer->full_name : '-';
                })
                ->addColumn('sender_info', function($row) {
                    $senderInfo = $row->sender ? $row->sender->name : '-';
                    $division = $row->sender && $row->sender->division ? $row->sender->division->division_name : '';
                    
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
                    $statusLabels = [
                        'draft' => ['Draft', 'badge-secondary'],
                        'sent' => ['Terkirim', 'badge-info'],
                        'received' => ['Diterima', 'badge-success'],
                        'revision' => ['Revisi', 'badge-warning'],
                        'cancelled' => ['Dibatalkan', 'badge-danger']
                    ];
                    $statusInfo = $statusLabels[$row->status_delivery] ?? [$row->status_delivery, 'badge-secondary'];
                    
                    return '<span class="badge ' . $statusInfo[1] . '">' . $statusInfo[0] . '</span>';
                })
                ->addColumn('delivery_address', function($row) {
                    return $row->delivery_address ? substr($row->delivery_address, 0, 50) . '...' : '-';
                })
                ->addColumn('action', function($row) {
                    return '
                        <div class="btn-group">
                            <a href="' . route('delivery-note.monitor.show', $row->id) . '" class="btn btn-info btn-xs" title="Detail">
                                <i class="fa fa-eye"></i> Detail
                            </a>
                        </div>';
                })
                ->filterColumn('sj_info', function($query, $keyword) {
                    $query->where('sj_no', 'like', "%{$keyword}%");
                })
                ->filterColumn('customer_info', function($query, $keyword) {
                    $query->whereHas('customer', function($q) use ($keyword) {
                        $q->where('nama_customer', 'like', "%{$keyword}%")
                          ->orWhere('greeting', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('sender_info', function($query, $keyword) {
                    $query->whereHas('sender', function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('receiver_info', function($query, $keyword) {
                    $query->where('receiver_name', 'like', "%{$keyword}%");
                })
                ->filterColumn('delivery_address', function($query, $keyword) {
                    $query->where('delivery_address', 'like', "%{$keyword}%");
                })
                ->rawColumns(['sj_info', 'sender_info', 'items_count', 'status_info', 'action'])
                ->make(true);
        }
        
        $page = 'Monitor Surat Jalan Sampel';
        return view('pages.admin.delivery_note.monitor.index', compact('page'));
    }

    public function getStatusCounts()
    {
        if (!auth()->user()->can('view delivery monitoring')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $user = auth()->user();
        
        $baseQuery = SampleDelivery::query();
        $baseQuery = $this->applyCompanyFilter($baseQuery, $user);

        $counts = [
            'semua' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status_delivery', 'draft')->count(),
            'sent' => (clone $baseQuery)->where('status_delivery', 'sent')->count(),
            'received' => (clone $baseQuery)->where('status_delivery', 'received')->count(),
            'revision' => (clone $baseQuery)->where('status_delivery', 'revision')->count(),
            'cancelled' => (clone $baseQuery)->where('status_delivery', 'cancelled')->count(),
        ];

        return response()->json($counts);
    }

    public function show($id)
    {
        if (!auth()->user()->can('view delivery monitoring')) {
            abort(403);
        }

        $delivery = SampleDelivery::with(['customer', 'sender.division', 'items.formula.sampleRequest', 'items.unit'])->findOrFail($id);
        
        $page = 'Detail Monitor Surat Jalan - ' . $delivery->sj_no;
        return view('pages.admin.delivery_note.monitor.show', compact('page', 'delivery'));
    }
    
    private function applyCompanyFilter($query, $user = null)
    {
        if (!$user) {
            $user = auth()->user();
        }
        
        $activeCompanyId = session('active_company_id');
        
        if (!$activeCompanyId) {
            $activeCompanyId = $user->getActiveCompanyId();
        }
        
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        $isMarketing = $user->hasRole('MARKETING');
        
        if ($activeCompanyId === 'all') {
            if (!$isExcludedRole) {
                $userCompanies = $user->companies()->get();
                $companyCodes = $userCompanies->pluck('code')->filter()->toArray();
                
                if (!empty($companyCodes)) {
                    $query->where(function($q) use ($companyCodes, $isMarketing) {
                        $q->whereHas('items.formula.sampleRequest', function($srQuery) use ($companyCodes) {
                            $srQuery->where(function($codeQuery) use ($companyCodes) {
                                foreach ($companyCodes as $code) {
                                    $codeQuery->orWhereRaw('LEFT(no_request, 3) = ?', [$code]);
                                }
                            });
                        });
                        
                        if (!$isMarketing) {
                            $q->orWhereHas('items.formula.sampleRequest', function($srQuery) {
                                $srQuery->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
                            });
                        }
                    });
                }
            }
        } elseif ($activeCompanyId) {
            $company = \App\Models\Company::find($activeCompanyId);
            if ($company && $company->code) {
                $query->where(function($q) use ($company, $isMarketing) {
                    $q->whereHas('items.formula.sampleRequest', function($srQuery) use ($company) {
                        $srQuery->whereRaw('LEFT(no_request, 3) = ?', [$company->code]);
                    });
                    
                    if (!$isMarketing) {
                        $q->orWhereHas('items.formula.sampleRequest', function($srQuery) {
                            $srQuery->whereRaw('LEFT(no_request, 3) = ?', ['RND']);
                        });
                    }
                });
            }
        }
        
        return $query;
    }
}