<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\FeedbackRevision;
use App\Models\SampleDelivery;
use App\Models\SampleDeliveryItem;
use App\Models\SampleRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FeedbackReportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);

        // ── Company access ───────────────────────────────────────────────────
        if ($isExcludedRole) {
            $userCompanies = Company::orderBy('nama')->get();
        } else {
            $userCompanies = $user->companies()->get();
            if ($userCompanies->isEmpty() && $user->employee && $user->employee->company) {
                $userCompanies = collect([$user->employee->company]);
            }
        }

        $hasMultipleCompanies = $userCompanies->count() > 1;
        $activeCompanyId = session('active_company_id');

        if (!$activeCompanyId && $userCompanies->isNotEmpty()) {
            if ($hasMultipleCompanies) {
                $activeCompanyId = 'all';
            } else {
                $activeCompanyId = $userCompanies->first()->id;
            }
            session(['active_company_id' => $activeCompanyId]);
        }

        // ── Date validation ──────────────────────────────────────────────────
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = \Carbon\Carbon::parse($request->start_date);
            $end   = \Carbon\Carbon::parse($request->end_date);
            if ($start->diffInDays($end) > 365) {
                return $request->ajax()
                    ? response()->json(['error' => 'Rentang tanggal maksimal 1 tahun (365 hari).'], 422)
                    : back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        // ── DataTable response ──────────────────────────────────────────────
        if ($request->ajax() && !$request->has('monthly')) {
            $query = SampleDeliveryItem::with(['delivery.customer.salesPic', 'delivery.sender', 'formula.sampleRequest.brand', 'formula.sampleRequest.creator', 'unit', 'feedbackBy'])
                ->select('t_sample_delivery_item.*')
                ->join('t_sample_delivery', 't_sample_delivery.id', '=', 't_sample_delivery_item.delivery_id')
                ->leftJoin('t_formula', 't_formula.id', '=', 't_sample_delivery_item.formula_id')
                ->leftJoin('t_sample_request', 't_sample_request.id', '=', 't_formula.sample_request_id')
                ->leftJoin('m_customer', 'm_customer.id', '=', 't_sample_delivery.customer_id')
                ->leftJoin('m_employee', 'm_employee.id', '=', 't_sample_delivery.sender_id')
                ->whereIn('t_sample_delivery.status_delivery', ['sent', 'received', 'revision', 'cancelled'])
                ->orderBy('t_sample_delivery_item.updated_at', 'desc');

            // Multi-tenant: filter by user's company access (via session)
            $this->applyCompanyAccess($query, $user);

            // Filter: company dari form
            if ($request->filled('company_id') && $request->company_id !== 'all') {
                $query->where('t_formula.sales_id', $request->company_id);
            }

            // Filter: status
            if ($request->has('status') && $request->status !== 'all') {
                $status = $request->status;
                if ($status === 'revision_completed') {
                    $query->where('t_sample_delivery_item.status_item', 'revision')
                        ->whereExists(function ($q) {
                            $q->select(DB::raw(1))
                                ->from('t_feedback_revisions')
                                ->join('t_formula as rf', 'rf.id', '=', 't_feedback_revisions.revision_formula_id')
                                ->whereColumn('t_feedback_revisions.feedback_item_id', 't_sample_delivery_item.id')
                                ->where('rf.status', 'release');
                        });
                } elseif ($status === 'revision_in_progress') {
                    $query->where('t_sample_delivery_item.status_item', 'revision')
                        ->where(function ($q) {
                            $q->whereNotExists(function ($sq) {
                                $sq->select(DB::raw(1))
                                    ->from('t_feedback_revisions')
                                    ->whereColumn('t_feedback_revisions.feedback_item_id', 't_sample_delivery_item.id');
                            })
                            ->orWhereExists(function ($sq) {
                                $sq->select(DB::raw(1))
                                    ->from('t_feedback_revisions')
                                    ->join('t_formula as rf', 'rf.id', '=', 't_feedback_revisions.revision_formula_id')
                                    ->whereColumn('t_feedback_revisions.feedback_item_id', 't_sample_delivery_item.id')
                                    ->where('rf.status', '!=', 'release');
                            });
                        });
                } else {
                    $query->where('t_sample_delivery_item.status_item', $status);
                }
            }

            // Filter: tanggal
            if ($request->filled('date_from')) {
                $query->whereDate('t_sample_delivery.delivery_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('t_sample_delivery.delivery_date', '<=', $request->date_to);
            }

            // Filter: customer
            if ($request->filled('customer_id') && $request->customer_id !== 'all') {
                $query->where('t_sample_delivery.customer_id', $request->customer_id);
            }

            // Filter: no SJ
            if ($request->filled('sj_no')) {
                $query->where('t_sample_delivery.sj_no', 'like', '%' . $request->sj_no . '%');
            }

            $this->applySegmentFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('delivery_info', function ($row) {
                    $html = '<div style="line-height:1.6;">';
                    $html .= '<strong class="text-primary">' . ($row->delivery->sj_no ?? '-') . '</strong><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-calendar"></i> ' . ($row->delivery->delivery_date ? $row->delivery->delivery_date->format('d/m/Y') : '-') . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-building"></i> ' . ($row->delivery && $row->delivery->customer ? $row->delivery->customer->full_name : '-') . '</small><br>';
                    $html .= '<small class="text-muted"><i class="fa fa-user"></i> ' . ($row->delivery && $row->delivery->sender ? $row->delivery->sender->name : '-') . '</small>';
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('formula_info', function ($row) {
                    return '<div>'
                        . '<strong class="text-primary">' . ($row->formula->formula_no ?? '-') . '</strong><br>'
                        . '<small>' . ($row->formula->product_name ?? '-') . '</small>'
                        . '</div>';
                })
                ->addColumn('qty_info', function ($row) {
                    $netto = $row->netto_custom == floor($row->netto_custom)
                        ? number_format($row->netto_custom, 0)
                        : number_format($row->netto_custom, 2);
                    return '<small>' . $netto . ' ' . ($row->unit->symbol ?? '') . ' x ' . $row->qty_send . '</small>';
                })
                ->addColumn('status_badge', function ($row) {
                    return $this->renderStatusBadge($row);
                })
                ->addColumn('feedback_date_display', function ($row) {
                    return $row->feedback_date ? $row->feedback_date->format('d/m/Y H:i') : '-';
                })
                ->addColumn('feedback_by', function ($row) {
                    return $row->feedbackBy->name ?? '-';
                })
                ->addColumn('brand_name', function ($row) {
                    return $row->formula->sampleRequest->brand->brand_name ?? '-';
                })
                ->addColumn('sales_pic', function ($row) {
                    return $row->delivery->customer->salesPic->name ?? '-';
                })
                ->addColumn('request_creator', function ($row) {
                    return $row->formula->sampleRequest->creator->name ?? '-';
                })
                ->rawColumns(['status_badge', 'delivery_info', 'formula_info', 'qty_info'])
                ->make(true);
        }

        // ── Monthly chart data ───────────────────────────────────────────────
        if ($request->ajax() && $request->has('monthly')) {
            return $this->monthlyData($request);
        }

        // ── Page load ─────────────────────────────────────────────────────────
        $page = 'Report Feedback Sample';
        return view('pages.admin.report.feedback_sample.index', compact(
            'page', 'userCompanies', 'hasMultipleCompanies', 'activeCompanyId', 'isExcludedRole'
        ));
    }

    // ── Charts ──────────────────────────────────────────────────────────────

    private function monthlyData(Request $request)
    {
        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $statuses   = ['pending','received','revision','cancelled'];
        $statusLabels = ['pending'=>'Menunggu','received'=>'Diterima','revision'=>'Revisi','cancelled'=>'Ditolak'];

        $query = SampleDeliveryItem::select(
                DB::raw('MONTH(t_sample_delivery.delivery_date) as month_num'),
                't_sample_delivery_item.status_item',
                DB::raw('COUNT(*) as total')
            )
            ->join('t_sample_delivery', 't_sample_delivery.id', '=', 't_sample_delivery_item.delivery_id')
            ->leftJoin('t_formula', 't_formula.id', '=', 't_sample_delivery_item.formula_id')
            ->leftJoin('t_sample_request', 't_sample_request.id', '=', 't_formula.sample_request_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_sample_delivery.customer_id')
            ->whereIn('t_sample_delivery.status_delivery', ['sent','received','revision','cancelled']);

        $this->applyCompanyAccess($query, Auth::user());

        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('t_formula.sales_id', $request->company_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('t_sample_delivery.delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('t_sample_delivery.delivery_date', '<=', $request->date_to);
        }
        if ($request->filled('customer_id') && $request->customer_id !== 'all') {
            $query->where('t_sample_delivery.customer_id', $request->customer_id);
        }

        $this->applySegmentFilters($query, $request);

        $rows = $query->groupBy('month_num', 'status_item')->get();

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = ['bulan' => $monthNames[$m - 1], 'total' => 0];
            foreach ($statuses as $s) {
                $count    = $rows->where('month_num', $m)->where('status_item', $s)->sum('total');
                $row[$s]  = $count;
                $row['total'] += $count;
            }
            $result[] = $row;
        }

        // Rata-rata waktu feedback (hari) per bulan
        $avgQuery = SampleDeliveryItem::select(
                DB::raw('MONTH(t_sample_delivery.delivery_date) as month_num'),
                DB::raw('COALESCE(AVG(DATEDIFF(t_sample_delivery_item.feedback_date, t_sample_delivery.delivery_date)), 0) as avg_days')
            )
            ->join('t_sample_delivery', 't_sample_delivery.id', '=', 't_sample_delivery_item.delivery_id')
            ->leftJoin('t_formula', 't_formula.id', '=', 't_sample_delivery_item.formula_id')
            ->leftJoin('t_sample_request', 't_sample_request.id', '=', 't_formula.sample_request_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_sample_delivery.customer_id')
            ->whereIn('t_sample_delivery.status_delivery', ['sent','received','revision','cancelled'])
            ->whereNotNull('t_sample_delivery_item.feedback_date');

        $this->applyCompanyAccess($avgQuery, Auth::user());
        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $avgQuery->where('t_formula.sales_id', $request->company_id);
        }
        if ($request->filled('date_from')) {
            $avgQuery->whereDate('t_sample_delivery.delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $avgQuery->whereDate('t_sample_delivery.delivery_date', '<=', $request->date_to);
        }
        if ($request->filled('customer_id') && $request->customer_id !== 'all') {
            $avgQuery->where('t_sample_delivery.customer_id', $request->customer_id);
        }

        $this->applySegmentFilters($avgQuery, $request);

        $avgRows = $avgQuery->groupBy('month_num')->orderBy('month_num')->get();
        $avgDays = array_fill(0, 12, null);
        foreach ($avgRows as $r) {
            $avgDays[$r->month_num - 1] = round((float) $r->avg_days, 1);
        }

        // Top 10 Customer paling aktif feedback
        $topQuery = SampleDeliveryItem::select(
                't_sample_delivery.customer_id',
                DB::raw('COUNT(*) as total')
            )
            ->join('t_sample_delivery', 't_sample_delivery.id', '=', 't_sample_delivery_item.delivery_id')
            ->leftJoin('t_formula', 't_formula.id', '=', 't_sample_delivery_item.formula_id')
            ->leftJoin('t_sample_request', 't_sample_request.id', '=', 't_formula.sample_request_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_sample_delivery.customer_id')
            ->whereIn('t_sample_delivery.status_delivery', ['sent','received','revision','cancelled']);

        $this->applyCompanyAccess($topQuery, Auth::user());
        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $topQuery->where('t_formula.sales_id', $request->company_id);
        }
        if ($request->filled('date_from')) {
            $topQuery->whereDate('t_sample_delivery.delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $topQuery->whereDate('t_sample_delivery.delivery_date', '<=', $request->date_to);
        }

        $this->applySegmentFilters($topQuery, $request);

        $topRows = $topQuery->groupBy('customer_id')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $topCustomerIds = $topRows->pluck('customer_id');
        $customerNames = [];
        if ($topCustomerIds->isNotEmpty()) {
            $customerNames = \App\Models\Customer::whereIn('id', $topCustomerIds)
                ->pluck('nama_customer', 'id')
                ->toArray();
        }

        $topCustomers = [];
        foreach ($topRows as $r) {
            $name = $customerNames[$r->customer_id] ?? 'Unknown';
            $topCustomers[] = [
                'customer' => $name,
                'total'    => (int) $r->total,
            ];
        }

        return response()->json([
            'data'          => $result,
            'labels'        => $statusLabels,
            'avg_days'      => $avgDays,
            'top_customers' => $topCustomers,
        ]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function renderStatusBadge($row)
    {
        $html = '';
        $colorMap = ['pending' => 'badge-secondary', 'received' => 'badge-success', 'revision' => 'badge-warning', 'cancelled' => 'badge-danger'];
        $labelMap = ['pending' => 'Menunggu Feedback', 'received' => 'Diterima', 'revision' => 'Revisi', 'cancelled' => 'Ditolak'];

        if ($row->status_item === 'revision' && $row->formula_id) {
            $feedbackRevision = FeedbackRevision::where('feedback_item_id', $row->id)
                ->where('original_formula_id', $row->formula_id)
                ->with('revisionFormula')
                ->first();

            if ($feedbackRevision && $feedbackRevision->revisionFormula) {
                $rev = $feedbackRevision->revisionFormula;
                if ($rev->status === 'release') {
                    $html .= '<span class="badge badge-success">Revisi Sudah Selesai</span>';
                    $html .= '<br><small class="text-success" style="font-weight:600;">' . $rev->formula_no . '</small>';
                } elseif ($rev->status === 'checking') {
                    $html .= '<span class="badge badge-warning" style="text-decoration:line-through;font-style:italic;">Revisi</span>';
                    $html .= ' <small class="text-info" style="font-weight:600;">Sedang Dicek</small>';
                } else {
                    $html .= '<span class="badge badge-warning" style="text-decoration:line-through;font-style:italic;">Revisi</span>';
                    $html .= ' <small class="text-warning" style="font-weight:600;">Sedang Dikerjakan</small>';
                }
            } else {
                $html .= '<span class="badge badge-warning" style="text-decoration:line-through;font-style:italic;">Revisi</span>';
                $html .= ' <small class="text-warning" style="font-weight:600;">Sedang Dikerjakan</small>';
            }
        } else {
            $html .= '<span class="badge ' . ($colorMap[$row->status_item] ?? 'badge-secondary') . '">'
                . ($labelMap[$row->status_item] ?? $row->status_item) . '</span>';
        }

        if ($row->feedback_date) {
            $html .= '<br><small class="text-muted">' . $row->feedback_date->format('d/m H:i') . '</small>';
        }
        if ($row->feedbackBy) {
            $html .= '<br><small class="text-muted">oleh: ' . $row->feedbackBy->name . '</small>';
        }
        if ($row->feedback_notes) {
            $notes = json_decode($row->feedback_notes, true);
            if (is_array($notes) && count($notes) > 0) {
                $userIds = collect($notes)->pluck('by')->filter()->unique()->values()->toArray();
                $userMap = [];
                if (!empty($userIds)) {
                    $userMap = \App\Models\User::whereIn('id', $userIds)->pluck('name', 'id')->toArray();
                }
                foreach ($notes as &$entry) {
                    if (empty($entry['name']) && !empty($entry['by'])) {
                        $entry['name'] = $userMap[$entry['by']] ?? ('User #' . $entry['by']);
                    }
                }
                unset($entry);
                $total = count($notes);
                $b64   = base64_encode(json_encode($notes));
                $html .= '<br><a href="javascript:void(0)" '
                    . 'class="badge badge-info btn-show-notes" '
                    . 'style="cursor:pointer;" '
                    . 'data-notes-b64="' . $b64 . '" '
                    . 'title="Klik untuk lihat riwayat catatan">'
                    . '<i class="fa fa-comments"></i> ' . $total . ' Catatan'
                    . '</a>';
            }
        }
        return $html;
    }

    private function applySegmentFilters($query, Request $request)
    {
        if ($request->filled('brand_id') && $request->brand_id !== 'all') {
            $query->where('t_sample_request.brand_id', $request->brand_id);
        }
        if ($request->filled('sales_pic_id') && $request->sales_pic_id !== 'all') {
            $query->where('m_customer.sales_pic_id', $request->sales_pic_id);
        }
        if ($request->filled('sender_id') && $request->sender_id !== 'all') {
            $query->where('t_sample_delivery.sender_id', $request->sender_id);
        }
        if ($request->filled('request_creator_id') && $request->request_creator_id !== 'all') {
            $query->where('t_sample_request.created_by', $request->request_creator_id);
        }
        if ($request->filled('feedback_by') && $request->feedback_by !== 'all') {
            $query->where('t_sample_delivery_item.feedback_by', $request->feedback_by);
        }
    }

    private function applyCompanyAccess($query, $user)
    {
        $activeCompanyId = session('active_company_id') ?? $user->getActiveCompanyId();
        $isExcludedRole = $user->hasRole(['Super Admin', 'IT Raycorp']);
        if ($isExcludedRole) return;

        $userCompanies = $user->companies()->get(['m_company.id', 'm_company.code']);
        if ($userCompanies->isEmpty()) return;

        $userCompanyIds = $userCompanies->pluck('id')->toArray();
        $userCompanyCodes = $userCompanies->pluck('code')->map(fn($c) => strtoupper($c))->toArray();
        $nonRndCodes = array_values(array_filter($userCompanyCodes, fn($c) => $c !== 'RND'));

        $query->where(function ($q) use ($userCompanyIds, $nonRndCodes) {
            $q->whereIn('t_formula.sales_id', $userCompanyIds);
            foreach ($nonRndCodes as $code) {
                $q->orWhereHas('formula.sampleRequest', function ($srq) use ($code) {
                    $srq->where('no_request', 'like', $code . '%');
                });
            }
        });
    }

    // ── Export ──────────────────────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        set_time_limit(300);

        $dateFrom = $request->get('start_date');
        $dateTo   = $request->get('end_date');

        if ($dateFrom && $dateTo) {
            $start = \Carbon\Carbon::parse($dateFrom);
            $end   = \Carbon\Carbon::parse($dateTo);
            if ($start->diffInDays($end) > 365) {
                return back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        $user = Auth::user();

        $query = SampleDeliveryItem::with(['delivery.customer', 'delivery.sender', 'formula.sampleRequest.brand', 'formula.sampleRequest.creator', 'unit', 'feedbackBy'])
            ->select('t_sample_delivery_item.*')
            ->join('t_sample_delivery', 't_sample_delivery.id', '=', 't_sample_delivery_item.delivery_id')
            ->leftJoin('t_formula', 't_formula.id', '=', 't_sample_delivery_item.formula_id')
            ->leftJoin('t_sample_request', 't_sample_request.id', '=', 't_formula.sample_request_id')
            ->leftJoin('m_customer', 'm_customer.id', '=', 't_sample_delivery.customer_id')
            ->leftJoin('m_employee', 'm_employee.id', '=', 't_sample_delivery.sender_id')
            ->whereIn('t_sample_delivery.status_delivery', ['sent', 'received', 'revision', 'cancelled'])
            ->orderBy('t_sample_delivery_item.updated_at', 'desc');

        $this->applyCompanyAccess($query, $user);

        if ($request->filled('company_id') && $request->company_id !== 'all') {
            $query->where('t_formula.sales_id', $request->company_id);
        }
        if ($request->has('status') && $request->status !== 'all') {
            $status = $request->status;
            if ($status === 'revision_completed') {
                $query->where('t_sample_delivery_item.status_item', 'revision')
                    ->whereExists(function ($q) {
                        $q->select(DB::raw(1))
                            ->from('t_feedback_revisions')
                            ->join('t_formula as rf', 'rf.id', '=', 't_feedback_revisions.revision_formula_id')
                            ->whereColumn('t_feedback_revisions.feedback_item_id', 't_sample_delivery_item.id')
                            ->where('rf.status', 'release');
                    });
            } elseif ($status === 'revision_in_progress') {
                $query->where('t_sample_delivery_item.status_item', 'revision')
                    ->where(function ($q) {
                        $q->whereNotExists(function ($sq) {
                            $sq->select(DB::raw(1))
                                ->from('t_feedback_revisions')
                                ->whereColumn('t_feedback_revisions.feedback_item_id', 't_sample_delivery_item.id');
                        })
                        ->orWhereExists(function ($sq) {
                            $sq->select(DB::raw(1))
                                ->from('t_feedback_revisions')
                                ->join('t_formula as rf', 'rf.id', '=', 't_feedback_revisions.revision_formula_id')
                                ->whereColumn('t_feedback_revisions.feedback_item_id', 't_sample_delivery_item.id')
                                ->where('rf.status', '!=', 'release');
                        });
                    });
            } else {
                $query->where('t_sample_delivery_item.status_item', $status);
            }
        }
        if ($request->filled('date_from')) {
            $query->whereDate('t_sample_delivery.delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('t_sample_delivery.delivery_date', '<=', $request->date_to);
        }
        if ($request->filled('customer_id') && $request->customer_id !== 'all') {
            $query->where('t_sample_delivery.customer_id', $request->customer_id);
        }
        if ($request->filled('sj_no')) {
            $query->where('t_sample_delivery.sj_no', 'like', '%' . $request->sj_no . '%');
        }

        $this->applySegmentFilters($query, $request);

        $items = $query->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada data untuk diexport.');
        }

        $export = new \App\Exports\FeedbackReportExport();
        return $export->download($items, $dateFrom, $dateTo);
    }

    // ── Select2 AJAX ────────────────────────────────────────────────────────

    public function searchCustomers(Request $request)
    {
        $q = $request->get('q', '');
        $customers = Customer::where('nama_customer', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'nama_customer']);

        return response()->json(['results' => $customers->map(fn($c) => [
            'id' => $c->id, 'text' => $c->nama_customer,
        ])]);
    }

    public function searchFilterOptions(Request $request)
    {
        $type = $request->get('type');
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;

        $query = match ($type) {
            'brand' => Brand::query()
                ->whereIn('id', SampleRequest::whereNotNull('brand_id')->select('brand_id')->distinct())
                ->select('id', 'brand_name'),
            'sales_pic' => User::query()
                ->whereIn('id', Customer::whereNotNull('sales_pic_id')->select('sales_pic_id')->distinct())
                ->select('id', 'name'),
            'sender' => Employee::query()
                ->whereIn('id', SampleDelivery::select('sender_id')->distinct())
                ->select('id', 'name'),
            'creator' => User::query()
                ->whereIn('id', SampleRequest::select('created_by')->distinct())
                ->select('id', 'name'),
            'feedback_by' => User::query()
                ->whereIn('id', SampleDeliveryItem::whereNotNull('feedback_by')->select('feedback_by')->distinct())
                ->select('id', 'name'),
            default => null,
        };

        if (!$query) {
            return response()->json(['results' => [], 'pagination' => ['more' => false]]);
        }

        $column = $type === 'brand' ? 'brand_name' : 'name';
        if ($q !== '') {
            $query->where($column, 'like', '%' . $q . '%');
        }

        $rows = $query->orderBy($column)->forPage($page, $perPage + 1)->get();
        $hasMore = $rows->count() > $perPage;
        $rows = $rows->take($perPage);

        return response()->json([
            'results' => $rows->map(fn($row) => [
                'id' => $row->id,
                'text' => $type === 'brand' ? $row->brand_name : $row->name,
            ])->values(),
            'pagination' => ['more' => $hasMore],
        ]);
    }
}
