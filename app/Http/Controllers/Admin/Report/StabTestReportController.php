<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\StabTestReportExport;
use App\Http\Controllers\Controller;
use App\Models\StabilityHeader;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class StabTestReportController extends Controller
{
    private const OVERALL_STATUS_BADGES = [
        'Stabil'                          => 'badge-success',
        'Stabil dg Catatan'               => 'badge-info',
        'Selesai/Berhenti Dengan Stabil'  => 'badge-primary',
        'Tidak Stabil'                    => 'badge-danger',
        'Proses'                          => 'badge-warning',
        'Masih Doc Aja'                   => 'badge-secondary',
        'Tidak Lanjut'                    => 'badge-dark',
    ];

    public function index(Request $request)
    {
        // DataTable response
        if ($request->ajax() && !$request->has('chart') && !$request->has('monthly') && !$request->has('status-yearly') && !$request->has('registration-yearly')) {
            $query = StabilityHeader::with(['formula.customer'])
                ->select('t_stability_headers.*')
                ->orderBy('dev_date', 'desc');

            $this->applyFilters($query, $request);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('data_no', fn($r) => $r->data_no ?? '-')
                ->addColumn('formula_no', function ($r) {
                    return $r->formula?->formula_no ?? '-';
                })
                ->addColumn('product_name', function ($r) {
                    return $r->formula?->product_name ?? '-';
                })
                ->addColumn('customer_name', function ($r) {
                    return $r->formula?->customer?->nama_customer ?? '-';
                })
                ->addColumn('dev_date', fn($r) => $r->dev_date ? $r->dev_date->format('d/m/Y') : '-')
                ->addColumn('overall_status', function ($r) {
                    $badge = self::OVERALL_STATUS_BADGES[$r->overall_status] ?? 'badge-secondary';
                    return '<span class="badge ' . $badge . '">' . e($r->overall_status ?? '-') . '</span>';
                })
                ->addColumn('final_conclusion', fn($r) => $r->final_conclusion ?? '-')
                ->addColumn('created_date', fn($r) => $r->created_at ? $r->created_at->format('d/m/Y') : '-')
                ->rawColumns(['overall_status'])
                ->make(true);
        }

        // Monthly chart data (stabtest masuk per bulan)
        if ($request->ajax() && $request->has('monthly')) {
            return $this->monthlyData($request);
        }

        // Status per year (doughnut)
        if ($request->ajax() && $request->has('status-yearly')) {
            return $this->statusYearlyData($request);
        }

        // Registrasi per year (sudah/belum registrasi)
        if ($request->ajax() && $request->has('registration-yearly')) {
            return $this->registrationYearlyData($request);
        }

        $page = 'Report Stability Test';
        return view('pages.admin.report.stabtest.index', compact('page'));
    }

    private function applyFilters($query, Request $request)
    {
        if ($request->filled('data_no')) {
            $query->where('data_no', 'like', '%' . $request->data_no . '%');
        }
        if ($request->filled('formula_no')) {
            $query->whereHas('formula', function ($q) use ($request) {
                $q->where('formula_no', 'like', '%' . $request->formula_no . '%');
            });
        }
        if ($request->filled('overall_status') && $request->overall_status !== 'all') {
            $query->where('overall_status', $request->overall_status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('dev_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('dev_date', '<=', $request->end_date);
        }
    }

    /**
     * Jumlah stabtest yang masuk per bulan (berdasarkan dev_date).
     */
    private function monthlyData(Request $request)
    {
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $query = StabilityHeader::select(
            \Illuminate\Support\Facades\DB::raw('MONTH(dev_date) as month_num'),
            \Illuminate\Support\Facades\DB::raw('COUNT(*) as total')
        )
        ->whereNotNull('dev_date');

        $this->applyDateFilters($query, $request);

        $rows = $query->groupBy('month_num')->get();

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = ['bulan' => $monthNames[$m - 1], 'total' => 0];
            $found = $rows->firstWhere('month_num', $m);
            if ($found) {
                $row['total'] = (int) $found->total;
            }
            $result[] = $row;
        }

        return response()->json(['data' => $result]);
    }

    /**
     * Status stabtest secara keseluruhan per tahun (doughnut).
     */
    private function statusYearlyData(Request $request)
    {
        $year = $request->filled('year') ? (int) $request->year : date('Y');

        $rows = StabilityHeader::select(
            'overall_status',
            \Illuminate\Support\Facades\DB::raw('COUNT(*) as total')
        )
        ->whereYear('dev_date', $year)
        ->whereNotNull('overall_status')
        ->groupBy('overall_status')
        ->get();

        $statusMap = [
            'Stabil' => 'Stabil',
            'Stabil dg Catatan' => 'Stabil dg Catatan',
            'Selesai/Berhenti Dengan Stabil' => 'Selesai/Berhenti Dengan Stabil',
            'Tidak Stabil' => 'Tidak Stabil',
            'Proses' => 'Proses',
            'Masih Doc Aja' => 'Masih Doc Aja',
            'Tidak Lanjut' => 'Tidak Lanjut',
        ];

        $data = [];
        $labels = [];
        $total = 0;
        foreach ($rows as $r) {
            $label = $statusMap[$r->overall_status] ?? $r->overall_status;
            $data[] = (int) $r->total;
            $labels[] = $label;
            $total += (int) $r->total;
        }

        return response()->json([
            'year' => $year,
            'labels' => $labels,
            'data' => $data,
            'total' => $total,
        ]);
    }

    /**
     * Formulasi yang sudah stabtest: sudah registrasi (APPROVED_REG) atau belum, per tahun.
     *
     * Dihitung per formula unik (COUNT DISTINCT formula_id) dan memakai EXISTS,
     * sehingga formula yang punya lebih dari 1 baris BPOM / item PO tetap dihitung 1.
     */
    private function registrationYearlyData(Request $request)
    {
        $year = $request->filled('year') ? (int) $request->year : date('Y');

        $totalWithStabtest = StabilityHeader::whereYear('dev_date', $year)
            ->distinct()
            ->count('formula_id');

        $registered = StabilityHeader::whereYear('dev_date', $year)
            ->whereExists(function ($q) {
                $q->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('t_purchase_orders_items as poi')
                    ->whereColumn('poi.formula_id', 't_stability_headers.formula_id')
                    ->where('poi.status_notif', 'APPROVED_REG');
            })
            ->distinct()
            ->count('formula_id');

        $notRegistered = $totalWithStabtest - $registered;

        return response()->json([
            'year' => $year,
            'total_with_stabtest' => $totalWithStabtest,
            'registered' => $registered,
            'not_registered' => $notRegistered,
        ]);
    }

    private function applyDateFilters($query, Request $request)
    {
        if ($request->filled('start_date')) {
            $query->whereDate('dev_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('dev_date', '<=', $request->end_date);
        }
    }

    public function exportExcel(Request $request)
    {
        set_time_limit(300);

        $dateFrom = $request->get('start_date');
        $dateTo = $request->get('end_date');

        if ($dateFrom && $dateTo) {
            $start = \Carbon\Carbon::parse($dateFrom);
            $end = \Carbon\Carbon::parse($dateTo);
            if ($start->diffInDays($end) > 365) {
                return back()->with('error', 'Rentang tanggal maksimal 1 tahun (365 hari).');
            }
        }

        $query = StabilityHeader::with(['formula.customer', 'creator'])
            ->select('t_stability_headers.*')
            ->orderBy('dev_date', 'desc');

        $this->applyFilters($query, $request);

        $headers = $query->get();

        if ($headers->isEmpty()) {
            return back()->with('error', 'Tidak ada data stability test untuk diexport.');
        }

        $export = new StabTestReportExport();
        return $export->download($headers, $dateFrom, $dateTo);
    }
}
