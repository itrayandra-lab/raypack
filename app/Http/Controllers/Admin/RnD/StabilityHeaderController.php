<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Fpdf\StabilityPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Formula;
use App\Models\StabilityDetail;
use App\Models\StabilityDetailFile;
use App\Models\StabilityHeader;
use App\Models\StabilitySignoff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class StabilityHeaderController extends Controller
{
    const OVERALL_STATUSES = [
        'Stabil'             => 'badge-success',
        'Stabil dg Catatan'  => 'badge-info',
        'Tidak Stabil'       => 'badge-danger',
        'Proses'             => 'badge-warning',
        'Masih Doc Aja'      => 'badge-secondary',
        'Tidak Lanjut'       => 'badge-dark',
    ];

    const DAYS = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ];

    const POINT_SEQUENCE = [
        '1 minggu',
        '2 minggu',
        '4 minggu',
        '6 minggu',
        '8 minggu',
        '3 bulan',
        '6 bulan',
        '9 bulan',
        '12 bulan',
        '18 bulan',
        '24 bulan',
        '36 bulan',
    ];

    const MONTHS_ID = [
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des',
    ];

    private function toIndonesianDate($date)
    {
        if (!$date) {
            return '-';
        }

        $date = \Carbon\Carbon::parse($date);

        return $date->format('d') . ' ' . self::MONTHS_ID[(int) $date->format('n') - 1] . ' ' . $date->format('Y');
    }

    private function displayPointLabel(string $label)
    {
        if (preg_match('/^(\d+)\s+minggu$/i', $label, $matches)) {
            return 'Minggu Ke-' . $matches[1];
        }

        return $label;
    }

    private function nextScheduleInfo($row)
    {
        if ($row->overall_status !== 'Proses') {
            $last = $row->details->sortBy([
                ['point_type_weeks', 'desc'],
                ['actual_date', 'desc'],
                ['id', 'desc'],
            ])->first();

            return [
                'state'           => 'stopped',
                'label'           => $last ? $last->point_type : null,
                'date'            => ($last && $last->actual_date) ? $last->actual_date->copy() : null,
                'completion_date' => $row->completion_date ? $row->completion_date->copy() : null,
            ];
        }

        $last = $row->details->sortBy([
            ['point_type_weeks', 'desc'],
            ['actual_date', 'desc'],
            ['id', 'desc'],
        ])->first();

        $lastWeeks = $last ? StabilityDetail::pointTypeWeeks($last->point_type) : 0;

        $baseDate = ($last && $last->actual_date)
            ? $last->actual_date->copy()
            : ($row->dev_date ? $row->dev_date->copy() : null);

        if (!$baseDate) {
            return ['state' => 'nodate'];
        }

        $nextLabel = null;

        foreach (self::POINT_SEQUENCE as $candidate) {
            if (StabilityDetail::pointTypeWeeks($candidate) > $lastWeeks) {
                $nextLabel = $candidate;
                break;
            }
        }

        if ($nextLabel === null) {
            return ['state' => 'done'];
        }

        $days = (StabilityDetail::pointTypeWeeks($nextLabel) - 1) * 7;

        return [
            'state' => 'next',
            'label' => $nextLabel,
            'date'  => $baseDate->copy()->addDays($days),
        ];
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        if ($request->ajax()) {
            $lastDetailAgg = DB::table('t_stability_details')
                ->select('stability_id', DB::raw('MAX(point_type_weeks) as max_weeks'))
                ->groupBy('stability_id');

            $lastDetailSub = DB::table('t_stability_details as dd')
                ->joinSub($lastDetailAgg, 'agg', function ($join) {
                    $join->on('agg.stability_id', '=', 'dd.stability_id')
                        ->on('agg.max_weeks', '=', 'dd.point_type_weeks');
                })
                ->select(
                    'dd.stability_id',
                    DB::raw('MAX(dd.point_type_weeks) as last_weeks'),
                    DB::raw('MAX(dd.actual_date) as last_date')
                )
                ->groupBy('dd.stability_id');

            $query = StabilityHeader::query()
                ->select('t_stability_headers.*')
                ->leftJoinSub($lastDetailSub, 'ld', function ($join) {
                    $join->on('ld.stability_id', '=', 't_stability_headers.id');
                })
                ->with(['formula.product.brand', 'request', 'details']);

            $lastWeeks = 'ld.last_weeks';
            $lastDate = 'ld.last_date';

            $nextWeeksExpr = "CASE" .
                " WHEN $lastWeeks IS NULL OR $lastWeeks < 1 THEN 1" .
                " WHEN $lastWeeks < 2 THEN 2" .
                " WHEN $lastWeeks < 4 THEN 4" .
                " WHEN $lastWeeks < 6 THEN 6" .
                " WHEN $lastWeeks < 8 THEN 8" .
                " WHEN $lastWeeks < 12 THEN 12" .
                " WHEN $lastWeeks < 24 THEN 24" .
                " WHEN $lastWeeks < 36 THEN 36" .
                " WHEN $lastWeeks < 48 THEN 48" .
                " WHEN $lastWeeks < 72 THEN 72" .
                " WHEN $lastWeeks < 96 THEN 96" .
                " WHEN $lastWeeks < 144 THEN 144" .
                " ELSE NULL END";

            $nextDueExpr = "DATE_ADD(COALESCE($lastDate, t_stability_headers.dev_date), INTERVAL (($nextWeeksExpr) - 1) * 7 DAY)";

            if (!$request->filled('order.0.column')) {
                $query->orderByRaw("(t_stability_headers.overall_status = 'Proses') DESC")
                    ->orderByRaw("(($nextDueExpr) IS NULL) ASC")
                    ->orderByRaw("$nextDueExpr ASC");
            }

            return DataTables::eloquent($query)
                ->filter(function ($instance) use ($request) {
                    $search = $request->input('search.value');

                    if (blank($search)) {
                        return;
                    }

                    $instance->where(function ($q) use ($search) {
                        $q->where('t_stability_headers.data_no', 'like', "%{$search}%")
                            ->orWhere('t_stability_headers.overall_status', 'like', "%{$search}%")
                            ->orWhere('t_stability_headers.day', 'like', "%{$search}%")
                            ->orWhereRaw("DATE_FORMAT(t_stability_headers.dev_date, '%d/%m/%Y') LIKE ?", ["%{$search}%"])
                            ->orWhereHas('formula', function ($f) use ($search) {
                                $f->where('formula_no', 'like', "%{$search}%")
                                    ->orWhere('product_name', 'like', "%{$search}%")
                                    ->orWhereHas('product', function ($p) use ($search) {
                                        $p->where('name', 'like', "%{$search}%")
                                            ->orWhereHas('brand', function ($b) use ($search) {
                                                $b->where('brand_name', 'like', "%{$search}%");
                                            });
                                    });
                            })
                            ->orWhereHas('request', function ($r) use ($search) {
                                $r->where('no_request', 'like', "%{$search}%");
                            });
                    });
                })
                ->addIndexColumn()
                ->addColumn('formula_info', function($row) {
                    $brandName = ($row->formula && $row->formula->product && $row->formula->product->brand)
                        ? $row->formula->product->brand->brand_name
                        : null;
                    $productName = $row->formula ? $row->formula->product_name : '-';
                    $productDisplay = $brandName ? $brandName . ' ' . $productName : $productName;

                    return '
                        <div>
                            <a href="' . route('stability-headers.show', $row->id) . '" class="text-primary" style="text-decoration: none;">
                                <strong>' . ($row->formula ? $row->formula->formula_no : '-') . '</strong>
                            </a><br>
                            <span class="text-muted">' . $productDisplay . '</span>
                        </div>
                    ';
                })
                ->addColumn('request_info', function($row) {
                    $requestNo = $row->request ? $row->request->no_request : '-';

                    return '
                        <div>
                            <span>' . $requestNo . '</span><br>
                            <span class="text-muted" style="font-size:12px;">' . ($row->data_no ?: '-') . '</span>
                        </div>
                    ';
                })
                ->addColumn('dev_date_display', function($row) {
                    return $this->toIndonesianDate($row->dev_date);
                })
                ->addColumn('current_week_display', function($row) {
                    $maxWeek = $row->details->max('week');

                    if (!$maxWeek) {
                        return '<span class="badge badge-secondary">-</span>';
                    }

                    return '<span class="badge badge-info">Minggu Ke-' . $maxWeek . '</span>';
                })
                ->addColumn('overall_status_display', function($row) {
                    $badge = self::OVERALL_STATUSES[$row->overall_status] ?? 'badge-secondary';
                    return '<span class="badge ' . $badge . '">' . $row->overall_status . '</span>';
                })
                ->addColumn('next_schedule_display', function($row) {
                    $info = $this->nextScheduleInfo($row);

                    if ($info['state'] === 'stopped') {
                        $parts = [];
                        if ($info['label']) {
                            $parts[] = $this->displayPointLabel($info['label']);
                        }
                        if ($info['date']) {
                            $parts[] = $this->toIndonesianDate($info['date']);
                        }

                        $html = '<div><span class="badge badge-secondary"><i class="fa fa-stop"></i> Berhenti</span>';

                        if (!empty($parts)) {
                            $html .= '<div style="font-size:11px;color:#6b7c8b;">' . implode(' · ', $parts) . '</div>';
                        }

                        if (!empty($info['completion_date'])) {
                            $html .= '<div style="font-size:11px;color:#6b7c8b;">Selesai ' . $this->toIndonesianDate($info['completion_date']) . '</div>';
                        }

                        return $html . '</div>';
                    }

                    if ($info['state'] === 'done') {
                        return '<span class="badge badge-success"><i class="fa fa-check"></i> Semua titik selesai</span>';
                    }

                    if ($info['state'] === 'nodate') {
                        return '<span class="badge badge-secondary">-</span>';
                    }

                    $due = $info['date'];
                    $daysLeft = (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);

                    if ($daysLeft < 0) {
                        $rel = 'Telat ' . abs($daysLeft) . ' hari';
                        $relClass = 'text-danger';
                    } elseif ($daysLeft === 0) {
                        $rel = 'Hari ini';
                        $relClass = 'text-warning';
                    } else {
                        $rel = $daysLeft >= 30
                            ? $daysLeft . ' hari lagi (~' . (int) round($daysLeft / 30) . ' bulan)'
                            : $daysLeft . ' hari lagi';
                        $relClass = $daysLeft <= 3 ? 'text-warning' : 'text-muted';
                    }

                    return '<div>' .
                        '<span class="badge badge-primary">' . $this->displayPointLabel($info['label']) . '</span>' .
                        '<div style="font-size:11px;color:#6b7c8b;">' . $this->toIndonesianDate($due) . '</div>' .
                        '<small class="' . $relClass . '">' . $rel . '</small>' .
                    '</div>';
                })
                ->addColumn('action', function($row) {
                    $actions = '<div style="display:flex;gap:4px;flex-wrap:wrap;">';

                    $actions .= '<a href="' . route('stability-headers.show', $row->id) . '" class="btn btn-info btn-xs" title="Proses Stabtest">
                                    <i class="fa fa-play"></i> Proses Stabtest
                                </a>';

                    if (auth()->user()->can('delete stability')) {
                        $actions .= '<button type="button" class="btn btn-danger btn-xs delete-stability-header" data-id="'.$row->id.'" title="Hapus">
                                        <i class="fa fa-trash"></i>
                                    </button>';
                    }

                    $actions .= '</div>';

                    if (!auth()->user()->can('edit stability') && !auth()->user()->can('delete stability')) {
                        $actions = '<a href="' . route('stability-headers.show', $row->id) . '" class="btn btn-info btn-xs" title="Proses Stabtest">
                                        <i class="fa fa-play"></i> Proses Stabtest
                                    </a>';
                    }

                    return $actions;
                })
                ->rawColumns(['formula_info', 'request_info', 'current_week_display', 'overall_status_display', 'next_schedule_display', 'action'])
                ->make(true);
        }

        $page = 'Stability Test';
        return view('pages.admin.rnd.stability_header.index', compact('page'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create stability'), 403);

        $page = 'Buat Stability Test';
        $dataNo = StabilityHeader::generateDataNo();

        $currentUser = Auth::user();
        $defaultSigners = [
            'prepared'     => ($currentUser && $currentUser->employee) ? $currentUser->employee->id : null,
            'reviewed'     => Employee::where('name', 'PUTTY ISMA QAULY S.Farm')->value('id'),
            'acknowledged' => Employee::where('name', 'apt. RINA SUSANTI S.Farm')->value('id'),
        ];

        return view('pages.admin.rnd.stability_header.create', compact('page', 'dataNo', 'defaultSigners'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create stability'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'request_id' => 'nullable|exists:t_sample_request,id',
            'data_no' => 'nullable|string|max:255|unique:t_stability_headers,data_no',
            'dev_date' => 'nullable|date',
            'day' => 'nullable|in:' . implode(',', self::DAYS),
            'overall_status' => 'required|in:' . implode(',', array_keys(self::OVERALL_STATUSES)),
            'final_conclusion' => 'nullable|string',
            'rnd_note' => 'nullable|string',
            'completion_date' => 'nullable|date',
            'detail_actual_date' => 'nullable|date',
            'detail_point_type' => 'nullable|string',
            'detail_color' => 'nullable|string|max:255',
            'detail_odor' => 'nullable|string|max:255',
            'detail_texture' => 'nullable|string|max:255',
            'detail_ph_result' => 'nullable|string|max:255',
            'detail_physical_test_result' => 'nullable|string|max:255',
            'detail_temperature' => 'nullable|string|max:255',
            'detail_visual_observation_status' => 'nullable|string|max:255',
            'detail_homogeneity' => 'nullable|string|max:255',
            'detail_remarks_status' => 'nullable|string|max:255',
            'detail_remarks' => 'nullable|string',
            'signoffs' => 'nullable|array',
            'signoffs.*.employee_id' => 'nullable|integer|exists:m_employee,id',
            'signoffs.*.title' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $header = StabilityHeader::create([
                'formula_id' => $request->formula_id,
                'request_id' => $request->request_id,
                'data_no' => $request->filled('data_no') ? $request->data_no : StabilityHeader::generateDataNo(),
                'dev_date' => $request->dev_date,
                'day' => $request->day,
                'overall_status' => $request->overall_status,
                'final_conclusion' => $request->final_conclusion,
                'rnd_note' => $request->rnd_note,
                'completion_date' => $request->completion_date,
                'created_by' => Auth::id(),
            ]);

            $actualDate = $request->detail_actual_date ?: ($request->dev_date ?: now()->toDateString());
            $pointType = $request->detail_point_type ?: '1 minggu';
            $weeks = StabilityDetail::pointTypeWeeks($pointType);
            $header->details()->create([
                'actual_date' => $actualDate,
                'point_type' => $pointType,
                'point_type_weeks' => $weeks,
                'week' => $weeks,
                'color' => $request->detail_color,
                'odor' => $request->detail_odor,
                'texture' => $request->detail_texture,
                'ph_result' => $request->detail_ph_result,
                'physical_test_result' => $request->detail_physical_test_result,
                'temperature' => $request->detail_temperature,
                'visual_observation_status' => $request->detail_visual_observation_status,
                'homogeneity' => $request->detail_homogeneity,
                'remarks_status' => $request->detail_remarks_status,
                'remarks' => $request->detail_remarks,
            ]);

            $header->syncFinalConclusionFromLatestDetail();

            $this->saveSignoffs($header, (array) $request->input('signoffs', []));

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Stability test berhasil ditambahkan',
                    'redirect' => route('stability-headers.index'),
                ]);
            }

            return redirect()->route('stability-headers.index')->with('success', 'Stability test berhasil ditambahkan');

        } catch (\Exception $e) {
            DB::rollback();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                ], 500);
            }

            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $header = StabilityHeader::with(['formula.product.brand', 'request', 'details' => fn($q) => $q->orderBy('week')])->findOrFail($id);

        $detailFiles = StabilityDetailFile::with('uploadedBy')
            ->where('stability_header_id', $header->id)
            ->where(function ($q) {
                $q->whereNotNull('file_path')->orWhereNotNull('share_token');
            })
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->groupBy('point_type_weeks')
            ->sortKeys();

        $fileWeeks = $header->details
            ->groupBy('point_type_weeks')
            ->map(function ($group) use ($detailFiles) {
                $first = $group->first();
                $key = $first->point_type_weeks;
                return [
                    'point_type'       => $first->point_type,
                    'point_type_weeks' => $key,
                    'week'             => $first->week,
                    'actual_date'      => $first->actual_date,
                    'count'            => $key !== null && isset($detailFiles[$key]) ? $detailFiles[$key]->count() : 0,
                ];
            })
            ->sortBy('point_type_weeks')
            ->values();

        $lastDetail = $header->details->last();
        $lastDetailTipePoint = $lastDetail ? $lastDetail->point_type : '';

        $firstDetail = $header->details->first();
        $firstDetailDate = $firstDetail && $firstDetail->actual_date ? $firstDetail->actual_date->format('Y-m-d') : ($header->dev_date ? $header->dev_date->format('Y-m-d') : '');

        $page = 'Detail Stability Test - ' . ($header->formula ? $header->formula->formula_no : '#'.$header->id);
        return view('pages.admin.rnd.stability_header.show', compact('page', 'header', 'lastDetailTipePoint', 'firstDetailDate', 'detailFiles', 'fileWeeks'));
    }

    public function printPdf(Request $request, $id)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $header = StabilityHeader::query()
            ->leftJoin('m_products as np', function ($join) {
                $join->on('np.formulation_id', '=', 't_stability_headers.formula_id')
                    ->whereNull('np.deleted_at');
            })
            ->leftJoin('m_brand as nb', 'nb.id', '=', 'np.brand_id')
            ->select(
                't_stability_headers.*',
                'np.name as product_notif_name',
                'nb.brand_name as product_notif_brand'
            )
            ->with([
                'formula.customer', 'formula.product.brand', 'formula.sampleRequest',
                'formula.specification.packagingType', 'request', 'details',
                'signoffs.employee',
            ])
            ->orderBy('np.id')
            ->findOrFail($id);

        $kop = strtolower((string) $request->query('kop', 'lca'));
        if (!in_array($kop, ['lca', 'dia'], true)) {
            $kop = 'lca';
        }

        $lampiranFiles = StabilityDetailFile::query()
            ->where('stability_header_id', $header->id)
            ->whereNotNull('file_path')
            ->where('print_visible', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->groupBy('point_type_weeks');

        $pdf = new StabilityPrintFpdf($header, $kop, $lampiranFiles);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit stability'), 403);

        $header = StabilityHeader::with(['formula.customer', 'formula.sampleRequest', 'formula.product.brand', 'request', 'signoffs.employee'])->findOrFail($id);

        StabilitySignoff::ensureFor($header->id);
        $header->load('signoffs.employee');

        $page = 'Edit Stability Test - ' . ($header->formula ? $header->formula->formula_no : '#'.$header->id);
        return view('pages.admin.rnd.stability_header.edit', compact('page', 'header'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit stability'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'request_id' => 'nullable|exists:t_sample_request,id',
            'data_no' => 'nullable|string|max:255|unique:t_stability_headers,data_no,' . $id,
            'dev_date' => 'nullable|date',
            'day' => 'nullable|in:' . implode(',', self::DAYS),
            'overall_status' => 'required|in:' . implode(',', array_keys(self::OVERALL_STATUSES)),
            'final_conclusion' => 'nullable|string',
            'rnd_note' => 'nullable|string',
            'completion_date' => 'nullable|date',
            'signoffs' => 'nullable|array',
            'signoffs.*.employee_id' => 'nullable|integer|exists:m_employee,id',
            'signoffs.*.title' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $header = StabilityHeader::findOrFail($id);
            $header->update([
                'formula_id' => $request->formula_id,
                'request_id' => $request->request_id,
                'data_no' => $request->data_no,
                'dev_date' => $request->dev_date,
                'day' => $request->day,
                'overall_status' => $request->overall_status,
                'final_conclusion' => $request->final_conclusion,
                'rnd_note' => $request->rnd_note,
                'completion_date' => $request->completion_date,
                'updated_by' => Auth::id(),
            ]);

            $this->saveSignoffs($header, (array) $request->input('signoffs', []));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Stability test berhasil diperbarui',
                'redirect' => route('stability-headers.show', $header->id),
            ]);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    protected function saveSignoffs(StabilityHeader $header, array $data): void
    {
        foreach (StabilitySignoff::ROLES as $role => $order) {
            $row = $data[$role] ?? [];
            $employeeId = isset($row['employee_id']) && $row['employee_id'] !== '' ? (int) $row['employee_id'] : null;
            $name = $employeeId ? Employee::where('id', $employeeId)->value('name') : null;

            $signoff = StabilitySignoff::firstOrNew([
                'stability_header_id' => $header->id,
                'role' => $role,
            ]);

            if (!$signoff->exists || !$signoff->verification_code) {
                $signoff->verification_code = (string) Str::uuid();
            }

            $signoff->title = ($row['title'] ?? null) ?: StabilitySignoff::TITLES[$role];
            $signoff->employee_id = $employeeId;
            $signoff->signed_name = $name;
            $signoff->sign_status = $employeeId ? 'approved' : 'pending';
            $signoff->signed_at = $employeeId ? ($signoff->signed_at ?: now()) : null;
            $signoff->order = $order;
            $signoff->save();
        }
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('delete stability'), 403);

        try {
            $header = StabilityHeader::findOrFail($id);
            $header->delete();

            return response()->json([
                'message' => 'Stability test #' . $id . ' berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function searchEmployees(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;

        $names = \App\Models\Employee::query()
            ->where('status', 'Active')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->when($q !== '', fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->select('id', 'name')
            ->forPage($page, $perPage + 1)
            ->get();

        $hasMore = $names->count() > $perPage;

        return response()->json([
            'results'    => $names->take($perPage)->values()->map(fn($e) => ['id' => $e->id, 'text' => $e->name]),
            'pagination' => ['more' => $hasMore],
        ]);
    }

    public function getFormulaInfo($id)
    {
        $formula = Formula::with(['customer', 'sampleRequest', 'specification.packagingType', 'product.brand'])
            ->findOrFail($id);

        return response()->json([
            'formula_no' => $formula->formula_no,
            'product_name' => $formula->product_name,
            'brand_name' => $formula->product && $formula->product->brand ? $formula->product->brand->brand_name : '-',
            'customer_name' => $formula->customer ? $formula->customer->full_name : '-',
            'trial_no' => $formula->trial_no,
            'status' => $formula->status_label,
            'netto' => rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit,
            'total_percentage' => rtrim(rtrim(number_format($formula->total_percentage, 4), '0'), '.'),
            'request' => $formula->sampleRequest ? [
                'id' => $formula->sampleRequest->id,
                'no_request' => $formula->sampleRequest->no_request,
                'product_name' => $formula->sampleRequest->product_name,
                'customer_name' => $formula->sampleRequest->customer ? $formula->sampleRequest->customer->full_name : '-',
            ] : null,
        ]);
    }
}
