<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Fpdf\StabilityPrintFpdf;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Formula;
use App\Models\SampleRequest;
use App\Models\StabilityDetail;
use App\Models\StabilityDetailFile;
use App\Models\StabilityHeader;
use App\Models\StabilitySignoff;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class StabilityHeaderController extends Controller
{
    const OVERALL_STATUSES = [
        'Stabil'             => 'badge-success',
        'Stabil dg Catatan'  => 'badge-info',
        'Selesai/Berhenti Dengan Stabil' => 'badge-primary',
        'Tidak Stabil'       => 'badge-danger',
        'Proses'             => 'badge-warning',
        'Masih Doc Aja'      => 'badge-secondary',
        'Tidak Lanjut'       => 'badge-dark',
    ];

    const STOPPED_OVERALL_STATUSES = [
        'Tidak Stabil',
        'Tidak Lanjut',
        'Selesai/Berhenti Dengan Stabil',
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
            $week = (int) $matches[1];
            // Minggu ke-8 ke atas: tampilkan sebagai "X minggu" saja, bukan "Minggu Ke-X"
            if ($week >= 8) {
                return $week . ' minggu';
            }
            return 'Minggu Ke-' . $matches[1];
        }

        return $label;
    }

    private function toIndonesianDay($date)
    {
        if (!$date) {
            return '-';
        }

        $date = Carbon::parse($date);

        return self::DAYS[(int) $date->format('N') - 1];
    }

    private function toIndonesianDateWithDay($date)
    {
        if (!$date) {
            return '-';
        }

        return $this->toIndonesianDay($date) . ', ' . $this->toIndonesianDate($date);
    }

    private function stoppedScheduleInfo($row, $last)
    {
        return [
            'state'           => 'stopped',
            'label'           => $last ? $last->point_type : null,
            'date'            => ($last && $last->actual_date) ? $last->actual_date->copy() : null,
            'completion_date' => $row->completion_date ? $row->completion_date->copy() : null,
        ];
    }

    private function nextScheduleInfo($row)
    {
        $last = $row->details->sortBy([
            ['point_type_weeks', 'desc'],
            ['actual_date', 'desc'],
            ['id', 'desc'],
        ])->first();

        $lastWeeks = $last ? StabilityDetail::pointTypeWeeks($last->point_type) : 0;

        if (in_array($row->overall_status, self::STOPPED_OVERALL_STATUSES, true)
            || $lastWeeks >= StabilityDetail::pointTypeWeeks('36 bulan')) {
            return $this->stoppedScheduleInfo($row, $last);
        }

        if (!$last) {
            return ['state' => 'not_started'];
        }

        if (blank($last->visual_observation_status)) {
            return [
                'state' => 'pending',
                'label' => $last->point_type,
                'date'  => $last->actual_date ? $last->actual_date->copy() : null,
            ];
        }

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
            return $this->stoppedScheduleInfo($row, $last);
        }

        $nextDays = (StabilityDetail::pointTypeWeeks($nextLabel) - $lastWeeks) * 7;

        return [
            'state' => 'next',
            'label' => $nextLabel,
            'date'  => $baseDate->copy()->addDays($nextDays),
        ];
    }

    public function jadwal(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $points = $this->jadwalPoints();

        if (!$request->ajax()) {
            return view('pages.admin.rnd.stability_header.jadwal', [
                'page' => 'Jadwal Stabtest',
                'labels' => array_keys($points),
            ]);
        }

        [$rangeFrom, $rangeTo] = $this->resolveJadwalRange($request);
        $query = $this->jadwalQuery($points, $rangeFrom, $rangeTo);

        // Tanpa filter, jadwal hari ini tetap diberi tanda (bingkai biru)
        $hlFrom = $rangeFrom ?: today();
        $hlTo = $rangeTo ?: today();

        $dt = DataTables::eloquent($query)
            ->filter(function ($instance) use ($request) {
                $this->applyJadwalSearch($instance, $request->input('search.value'));
            })
            ->addIndexColumn()
            ->addColumn('checkbox', fn ($h) => '<input type="checkbox" class="row-check" value="' . $h->id . '">')
            ->addColumn('info', function ($h) {
                $brand = optional(optional(optional($h->formula)->product)->brand)->brand_name;
                $name = $h->formula ? $h->formula->product_name : '-';

                return '<strong>' . e(trim(($brand ? $brand . ' ' : '') . $name)) . '</strong><br>'
                    . '<span class="text-muted">' . e(optional($h->formula)->formula_no ?: '-')
                    . ' - ' . e($h->data_no ?: '-') . '</span>';
            })
            ->addColumn('summary', fn ($h) => e((string) $h->test_summary));

        $keys = ['checkbox', 'info'];

        $i = 0;
        foreach ($points as $label => [$unit, $n]) {
            $key = 'p' . $i++;
            $keys[] = $key;
            $dt->addColumn($key, function ($h) use ($unit, $n, $hlFrom, $hlTo) {
                [$date, $status] = $this->jadwalPointStatus($h, $unit, $n, $this->jadwalActualByWeek($h));
                $inRange = $date && $date->between($hlFrom, $hlTo) ? '1' : '';

                return ($date ? $date->format('d/m/y') : '-') . '|' . $status . '|' . $inRange;
            });
        }

        return $dt->rawColumns($keys)->make(true);
    }

    private function jadwalPoints(): array
    {
        return [
            'Mg 0' => ['weeks', 0], 'Mg 1' => ['weeks', 1], 'Mg 2' => ['weeks', 2],
            'Mg 4' => ['weeks', 4], 'Mg 6' => ['weeks', 6], 'Mg 8' => ['weeks', 8],
            'Bln 3' => ['months', 3], 'Bln 6' => ['months', 6],
            'Bln 9' => ['months', 9], 'Bln 12' => ['months', 12], 'Bln 18' => ['months', 18],
            'Bln 24' => ['months', 24], 'Bln 36' => ['months', 36],
        ];
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function resolveJadwalRange(Request $request): array
    {
        $rangeFrom = $rangeTo = null;
        switch ($request->input('range')) {
            case 'today':
                $rangeFrom = $rangeTo = today();
                break;
            case 'week':
                $rangeFrom = today()->startOfWeek();
                $rangeTo = today()->endOfWeek()->startOfDay();
                break;
            case 'day':
                $day = (int) $request->input('day');
                if ($day >= 0 && $day <= 6) {
                    $rangeFrom = $rangeTo = today()->startOfWeek(Carbon::MONDAY)->addDays($day);
                }
                break;
            case 'custom':
                try {
                    $rangeFrom = filled($request->input('from')) ? Carbon::parse($request->input('from'))->startOfDay() : null;
                    $rangeTo = filled($request->input('to')) ? Carbon::parse($request->input('to'))->startOfDay() : $rangeFrom;
                } catch (\Throwable $e) {
                    $rangeFrom = $rangeTo = null;
                }
                if ($rangeFrom && !$rangeTo) {
                    $rangeTo = $rangeFrom;
                }
                if ($rangeFrom && $rangeTo->lt($rangeFrom)) {
                    [$rangeFrom, $rangeTo] = [$rangeTo, $rangeFrom];
                }
                break;
        }

        return [$rangeFrom, $rangeTo];
    }

    /** Detail minggu pertama yang jadi patokan hitung tanggal (sama seperti tombol "Sesuaikan Tanggal"). */
    private function jadwalBaseDateSql(): string
    {
        return "COALESCE((SELECT b.actual_date FROM t_stability_details b "
            . "WHERE b.stability_id = t_stability_headers.id AND b.actual_date IS NOT NULL "
            . "AND COALESCE(b.point_type_weeks, b.week) > 0 "
            . "ORDER BY COALESCE(b.point_type_weeks, b.week) ASC, b.id ASC LIMIT 1), "
            . "t_stability_headers.dev_date)";
    }

    private function jadwalBaseWeeksSql(): string
    {
        return "COALESCE((SELECT b.point_type_weeks FROM t_stability_details b "
            . "WHERE b.stability_id = t_stability_headers.id AND b.actual_date IS NOT NULL "
            . "AND COALESCE(b.point_type_weeks, b.week) > 0 "
            . "ORDER BY COALESCE(b.point_type_weeks, b.week) ASC, b.id ASC LIMIT 1), 1)";
    }

    /**
     * Ekspresi SQL untuk tanggal yang benar-benar tampil di satu kolom titik uji.
     * Sama aturannya dengan jadwalPointStatus(): actual_date lebih dulu, kalau belum ada
     * memakai patokan minggu ke-1 + selisih minggu * 7 hari.
     *
     * @param array{0: string, 1: int} $point
     */
    private function jadwalPointDateSql(array $point): string
    {
        [$unit, $n] = $point;

        // Mg 0 tetap memakai tanggal develop.
        if ($n === 0) {
            return 't_stability_headers.dev_date';
        }

        // point_type_weeks: 1 bulan = 4 minggu (3 bln = 12, 6 bln = 24, dst.)
        $weeks = $unit === 'weeks' ? $n : $n * 4;
        $schedule = 'DATE_ADD(' . $this->jadwalBaseDateSql() . ', INTERVAL (('
            . $weeks . ' - (' . $this->jadwalBaseWeeksSql() . ')) * 7) DAY)';

        return "COALESCE((SELECT MAX(d.actual_date) FROM t_stability_details d "
            . "WHERE d.stability_id = t_stability_headers.id "
            . "AND COALESCE(d.point_type_weeks, d.week) = {$weeks} "
            . "AND d.actual_date IS NOT NULL), {$schedule})";
    }

    /** Query jadwal: filter rentang, tanggal hari ini di paling atas, lalu Tanggal Develop terbaru. */
    private function jadwalQuery(array $points, ?Carbon $rangeFrom, ?Carbon $rangeTo)
    {
        $query = StabilityHeader::query()
            ->select('t_stability_headers.*')
            ->with(['formula.product.brand', 'details:id,stability_id,point_type,point_type_weeks,week,actual_date,visual_observation_status'])
            ->whereNotNull('dev_date');

        // Filter mengikuti tanggal yang tampil di tabel (actual_date lebih dulu, sisanya jadwal).
        if ($rangeFrom && $rangeTo) {
            $from = $rangeFrom->toDateString();
            $to = $rangeTo->toDateString();
            $conds = [];
            $binds = [];

            foreach ($points as $point) {
                $conds[] = $this->jadwalPointDateSql($point) . ' BETWEEN ? AND ?';
                $binds[] = $from;
                $binds[] = $to;
            }

            $query->whereRaw('(' . implode(' OR ', $conds) . ')', $binds);
        }

        // Titik yang tanggal tampilannya jatuh hari ini ditampilkan lebih dulu.
        $today = today()->toDateString();
        $todayConds = [];
        $todayBind = [];

        foreach ($points as $point) {
            $todayConds[] = $this->jadwalPointDateSql($point) . ' = ?';
            $todayBind[] = $today;
        }

        return $query->orderByRaw('CASE WHEN (' . implode(' OR ', $todayConds) . ') THEN 0 ELSE 1 END', $todayBind)
            ->orderByDesc('t_stability_headers.dev_date')
            ->orderByDesc('t_stability_headers.id');
    }

    private function applyJadwalSearch($query, ?string $search): void
    {
        if (blank($search)) {
            return;
        }

        $query->where(function ($q) use ($search) {
            $q->where('t_stability_headers.data_no', 'like', "%{$search}%")
                ->orWhere('t_stability_headers.test_summary', 'like', "%{$search}%")
                ->orWhereHas('formula', function ($f) use ($search) {
                    $f->where('formula_no', 'like', "%{$search}%")
                        ->orWhere('product_name', 'like', "%{$search}%");
                });
        });
    }

    /**
     * Tanggal aktual dan visual observation status per titik uji, dikelompokkan berdasarkan point_type_weeks.
     * Kalau ada lebih dari satu entri untuk titik yang sama, ambil entri dengan actual_date terbaru.
     */
    private function jadwalActualByWeek(StabilityHeader $h)
    {
        return $h->details
            ->filter(fn ($d) => $d->actual_date !== null)
            ->map(fn ($d) => [
                'weeks' => (int) ($d->point_type_weeks ?: $d->week),
                'date' => $d->actual_date,
                'visual_observation_status' => $d->visual_observation_status,
            ])
            ->filter(fn ($d) => $d['weeks'] > 0)
            ->sortByDesc('date')
            ->groupBy('weeks')
            ->map(fn ($group) => $group->first());
    }

    /** Patokan tanggal minggu ke-1: actual_date detail pertama, fallback ke dev_date. */
    private function jadwalBase(StabilityHeader $h): array
    {
        $first = $h->details
            ->filter(fn ($d) => $d->actual_date !== null && (int) ($d->point_type_weeks ?: $d->week) > 0)
            ->sortBy(fn ($d) => (int) ($d->point_type_weeks ?: $d->week))
            ->first();

        if ($first) {
            return [$first->actual_date->copy(), (int) ($first->point_type_weeks ?: $first->week)];
        }

        return [$h->dev_date->copy(), 1];
    }

    /**
     * @return array{0: Carbon, 1: string} tanggal titik uji dan status ('done', 'late', atau '')
     * Mg 0 memakai tanggal develop. Titik lain: 'done' (hijau) bila visual_observation_status
     * sudah diisi, kalau belum ada dihitung dari minggu ke-1 + selisih minggu * 7 hari.
     */
    private function jadwalPointStatus(StabilityHeader $h, string $unit, int $n, $actualByWeek = null): array
    {
        if ($n === 0) {
            return [$h->dev_date->copy(), 'done'];
        }

        // point_type_weeks: 1 bulan = 4 minggu (3 bln = 12, 6 bln = 24, dst.)
        $weeks = $unit === 'weeks' ? $n : $n * 4;
        $actualByWeek = $actualByWeek ?? $this->jadwalActualByWeek($h);
        $actual = $actualByWeek->get($weeks);

        // Hijau ('done') hanya jika visual observation sudah diisi untuk titik tersebut.
        if ($actual && filled($actual['visual_observation_status'])) {
            return [$actual['date']->copy(), 'done'];
        }

        [$baseDate, $baseWeeks] = $this->jadwalBase($h);
        $schedule = $baseDate->copy()->addDays(($weeks - $baseWeeks) * 7);

        return [$schedule, $schedule->lt(today()) ? 'late' : ''];
    }

    /** Parameter filter jadwal yang diteruskan dari halaman jadwal ke preview/PDF. */
    private function jadwalFilterParams(Request $request): array
    {
        return array_filter([
            'range' => $request->input('range'),
            'day' => $request->input('day'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'search' => $request->input('search'),
            'ids' => $request->input('ids'),
        ], fn ($value) => filled($value));
    }

    public function jadwalPreview(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        // Tampilkan PDF penuh secara inline, tanpa bar preview — sama seperti halaman cetak lainnya.
        return $this->jadwalPdf($request);
    }

    public function jadwalPdf(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $points = $this->jadwalPoints();
        [$rangeFrom, $rangeTo] = $this->resolveJadwalRange($request);
        $hlFrom = $rangeFrom ?: today();
        $hlTo = $rangeTo ?: today();

        $query = $this->jadwalQuery($points, $rangeFrom, $rangeTo);
        $this->applyJadwalSearch($query, $request->input('search'));

        $ids = collect(explode(',', (string) $request->input('ids')))
            ->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isNotEmpty()) {
            $query->whereIn('t_stability_headers.id', $ids->take(1000));
        }

        $rows = $query->limit(1000)->get()->map(function ($h) use ($points, $hlFrom, $hlTo) {
            $brand = optional(optional(optional($h->formula)->product)->brand)->brand_name;
            $name = $h->formula ? $h->formula->product_name : '-';

            $cells = [];
            $actualByWeek = $this->jadwalActualByWeek($h);
            foreach ($points as [$unit, $n]) {
                [$date, $status] = $this->jadwalPointStatus($h, $unit, $n, $actualByWeek);
                $cells[] = [
                    'date' => $date ? $date->format('d/m/y') : '-',
                    'status' => $status,
                    'highlight' => $date && $date->between($hlFrom, $hlTo),
                ];
            }

            return [
                'product' => trim(($brand ? $brand . ' ' : '') . $name),
                'code' => (optional($h->formula)->formula_no ?: '-') . ' - ' . ($h->data_no ?: '-'),
                'summary' => (string) $h->test_summary,
                'cells' => $cells,
            ];
        })->all();

        $rangeLabel = match ($request->input('range')) {
            'today' => 'Tanggal uji (aktual/jadwal) hari ini (' . today()->format('d/m/Y') . ')',
            'week' => 'Tanggal uji (aktual/jadwal) minggu ini (' . today()->startOfWeek()->format('d/m/Y') . ' - ' . today()->endOfWeek()->format('d/m/Y') . ')',
            'day' => $rangeFrom ? 'Tanggal uji (aktual/jadwal) hari ' . $rangeFrom->locale('id')->isoFormat('dddd') . ' (' . $rangeFrom->format('d/m/Y') . ')' : 'Semua tanggal uji (aktual/jadwal)',
            'custom' => $rangeFrom ? 'Tanggal uji (aktual/jadwal) ' . $rangeFrom->format('d/m/Y') . ' s/d ' . $rangeTo->format('d/m/Y') : 'Semua tanggal uji (aktual/jadwal)',
            default => 'Semua tanggal uji (aktual/jadwal)',
        };

        $pdf = new \App\Fpdf\StabilityJadwalFpdf(array_keys($points), $rows, $rangeLabel);
        $output = $pdf->build();
        $filename = 'jadwal-stabtest-' . now()->format('Ymd-His') . '.pdf';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', $disposition . '; filename="' . $filename . '"');
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        if ($request->ajax()) {
            $query = StabilityHeader::query()
                ->select('t_stability_headers.*')
                ->with(['formula.product.brand', 'request', 'details']);

            $importStatus = $request->input('is_import');

            if ($importStatus !== null && $importStatus !== '') {
                if ((string) $importStatus === '1') {
                    $query->where('t_stability_headers.is_import', 1);
                } else {
                    $query->where(function ($q) {
                        $q->where('t_stability_headers.is_import', 0)
                            ->orWhereNull('t_stability_headers.is_import');
                    });
                }
            }

            $statusFilter = $request->input('status_filter');

            if ($statusFilter && $statusFilter !== 'all' && isset(self::OVERALL_STATUSES[$statusFilter])) {
                $query->where('t_stability_headers.overall_status', $statusFilter);
            }

            if (!$request->filled('order.0.column')) {
                $query->orderByDesc('t_stability_headers.created_at')
                    ->orderByDesc('t_stability_headers.id');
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
                    $importBadge = (int) $row->is_import === 1
                        ? '<br><span class="badge badge-warning" style="font-size:10px; margin-top:4px;" title="Data hasil import"><i class="fa fa-upload"></i> Import</span>'
                        : '';

                    return '
                        <div>
                            <a href="' . route('stability-headers.show', $row->id) . '" class="text-primary" style="text-decoration: none;">
                                <strong>' . ($row->formula ? $row->formula->formula_no : '-') . '</strong>
                            </a><br>
                            <span class="text-muted">' . $productDisplay . '</span>' . $importBadge . '
                        </div>
                    ';
                })
                ->addColumn('data_no_display', function($row) {
                    return $row->data_no ?: '-';
                })
                ->addColumn('dev_date_display', function($row) {
                    return $this->toIndonesianDate($row->dev_date);
                })
                ->addColumn('current_week_display', function($row) {
                    $last = $row->details->sortBy([
                        ['point_type_weeks', 'desc'],
                        ['actual_date', 'desc'],
                        ['id', 'desc'],
                    ])->first();

                    if (!$last || !$last->week) {
                        return '<em class="text-muted" style="font-size:10px;">- Belum ada proses</em>';
                    }

                    $label = filled($last->point_type)
                        ? $this->displayPointLabel($last->point_type)
                        : 'Minggu Ke-' . $last->week;

                    $html = '<span class="badge badge-info">' . $label . '</span>';

                    if ($last->actual_date) {
                        $html .= '<div style="font-size:11px;color:#6b7c8b;">' . $this->toIndonesianDateWithDay($last->actual_date) . '</div>';
                    }

                    return $html;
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
                            $parts[] = $this->toIndonesianDateWithDay($info['date']);
                        }

                        $html = '<div><span class="badge badge-secondary"><i class="fa fa-stop"></i> Berhenti</span>';

                        if (!empty($parts)) {
                            $html .= '<div style="font-size:11px;color:#6b7c8b;">' . implode(' · ', $parts) . '</div>';
                        }

                        if (!empty($info['completion_date'])) {
                            $html .= '<div style="font-size:11px;color:#6b7c8b;">Selesai ' . $this->toIndonesianDateWithDay($info['completion_date']) . '</div>';
                        }

                        return $html . '</div>';
                    }

                    if ($info['state'] === 'not_started') {
                        return '';
                    }

                    if ($info['state'] === 'pending') {
                        $html = '<div><span class="badge badge-warning">' . $this->displayPointLabel($info['label']) . '</span>';

                        if (!empty($info['date'])) {
                            $html .= '<div style="font-size:11px;color:#6b7c8b;">' . $this->toIndonesianDateWithDay($info['date']) . '</div>';
                        }

                        return $html . '<small class="text-warning">Menunggu hasil</small></div>';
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
                        '<div style="font-size:11px;color:#6b7c8b;">' . $this->toIndonesianDateWithDay($due) . '</div>' .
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
                ->rawColumns(['formula_info', 'current_week_display', 'overall_status_display', 'next_schedule_display', 'action'])
                ->make(true);
        }

        $page = 'Stability Test';
        $overallStatuses = array_keys(self::OVERALL_STATUSES);
        $statusCounts = $this->overallStatusCounts();
        $totalCount = StabilityHeader::count();

        return view('pages.admin.rnd.stability_header.index', compact('page', 'overallStatuses', 'statusCounts', 'totalCount'));
    }

    private function overallStatusCounts(): array
    {
        $counts = StabilityHeader::query()
            ->select('overall_status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('overall_status')
            ->pluck('aggregate', 'overall_status');

        $statusCounts = [];
        foreach (array_keys(self::OVERALL_STATUSES) as $status) {
            $statusCounts[$status] = (int) ($counts[$status] ?? 0);
        }

        return $statusCounts;
    }

    public function getStatusCounts()
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        return response()->json([
            'counts' => $this->overallStatusCounts(),
            'total' => StabilityHeader::count(),
        ]);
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

        $overallStatuses = array_keys(self::OVERALL_STATUSES);

        return view('pages.admin.rnd.stability_header.create', compact('page', 'dataNo', 'defaultSigners', 'overallStatuses'));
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
            'test_summary' => 'nullable|string',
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
            'detail_remarks_status' => 'nullable|string',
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
                'test_summary' => $request->test_summary,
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
                    'redirect' => route('stability-headers.show', $header->id),
                ]);
            }

            return redirect()->route('stability-headers.show', $header->id)->with('success', 'Stability test berhasil ditambahkan');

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
        $badges = self::OVERALL_STATUSES;

        return view('pages.admin.rnd.stability_header.show', compact('page', 'header', 'lastDetailTipePoint', 'firstDetailDate', 'detailFiles', 'fileWeeks', 'badges'));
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
            ->where('mime_type', 'like', 'image/%')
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
        $overallStatuses = array_keys(self::OVERALL_STATUSES);

        return view('pages.admin.rnd.stability_header.edit', compact('page', 'header', 'overallStatuses'));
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
            'test_summary' => 'nullable|string',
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
                'test_summary' => $request->test_summary,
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

    public function sesuaikanTanggal($id)
    {
        abort_unless(auth()->user()->can('edit stability'), 403);

        try {
            $header = StabilityHeader::with(['details' => fn($q) => $q->orderBy('point_type_weeks', 'asc')])->findOrFail($id);
            $details = $header->details;

            if ($details->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada detail stability untuk diatur ulang tanggal.'
                ], 422);
            }

            $first = $details->first();
            if (!$first->actual_date || !$first->point_type_weeks) {
                return response()->json([
                    'success' => false,
                    'message' => 'Detail minggu pertama tidak memiliki tanggal atau point type weeks yang valid.'
                ], 422);
            }

            $baseDate = Carbon::parse($first->actual_date);
            $baseWeeks = (int) $first->point_type_weeks;
            $updated = 0;

            foreach ($details as $detail) {
                $weeks = (int) ($detail->point_type_weeks ?? $baseWeeks);
                $diffWeeks = $weeks - $baseWeeks;
                $newDate = $baseDate->copy()->addDays($diffWeeks * 7)->format('Y-m-d');

                if ($detail->actual_date && $detail->actual_date->format('Y-m-d') === $newDate) {
                    continue;
                }

                $detail->update([
                    'actual_date' => $newDate,
                    'updated_by' => auth()->id(),
                ]);
                $updated++;
            }

            return response()->json([
                'success' => true,
                'message' => 'Tanggal telah diatur ulang berdasarkan minggu ke-1. ' . $updated . ' detail diperbarui.',
                'base_date' => $baseDate->format('Y-m-d'),
                'updated_count' => $updated,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function cekSesuaikanTanggal($id)
    {
        abort_unless(auth()->user()->can('edit stability'), 403);

        try {
            $header = StabilityHeader::with(['details' => fn($q) => $q->orderBy('point_type_weeks', 'asc')])->findOrFail($id);
            $details = $header->details;

            if ($details->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'total' => 0,
                    'to_update' => 0,
                    'unchanged' => 0,
                    'message' => 'Tidak ada detail stability untuk dicek.',
                ]);
            }

            $first = $details->first();
            if (!$first->actual_date || !$first->point_type_weeks) {
                return response()->json([
                    'success' => false,
                    'message' => 'Detail minggu pertama tidak memiliki tanggal atau point type weeks yang valid.'
                ], 422);
            }

            $baseDate = Carbon::parse($first->actual_date);
            $baseWeeks = (int) $first->point_type_weeks;
            $toUpdate = 0;
            $unchanged = 0;
            $changes = [];

            foreach ($details as $detail) {
                $weeks = (int) ($detail->point_type_weeks ?? $baseWeeks);
                $diffWeeks = $weeks - $baseWeeks;
                $newDate = $baseDate->copy()->addDays($diffWeeks * 7)->format('Y-m-d');

                $current = $detail->actual_date ? $detail->actual_date->format('Y-m-d') : null;
                if ($current === $newDate) {
                    $unchanged++;
                } else {
                    $toUpdate++;
                    $changes[] = [
                        'id' => $detail->id,
                        'point_type' => $detail->point_type,
                        'point_type_weeks' => $weeks,
                        'week' => $detail->week,
                        'current' => $current,
                        'new' => $newDate,
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'total' => $details->count(),
                'to_update' => $toUpdate,
                'unchanged' => $unchanged,
                'base_date' => $baseDate->format('Y-m-d'),
                'changes' => $changes,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Kolom template/export/import. Sheet memakai nama tabel,
     * relasi antar sheet memakai No Stabtest (data_no), bukan id.
     */
    const IMPORT_HEADER_COLUMNS = [
        'No Stabtest', 'Formula No', 'No Request', 'Dev Date',
        'Day', 'Overall Status', 'Final Conclusion', 'RND Note', 'Completion Date',
    ];

    const IMPORT_DETAIL_COLUMNS = [
        'No Stabtest', 'Actual Date', 'Point Type', 'Week', 'Color', 'Odor',
        'Texture', 'pH Result', 'Physical Test Result', 'Temperature',
        'Visual Observation Status', 'Homogeneity', 'Remarks Status', 'Remarks',
    ];

    const IMPORT_SIGNOFF_COLUMNS = [
        'No Stabtest', 'Role', 'Title', 'Employee Name', 'Sign Status', 'Signed At', 'Note',
    ];

    const IMPORT_FILE_COLUMNS = [
        'No Stabtest', 'Point Type', 'Actual Date', 'Week', 'File Path', 'File Name',
        'Mime Type', 'Size', 'Order', 'Uploaded Name', 'Print Visible', 'Share Token',
    ];

    const SIGNOFF_ROLE_ALIASES = [
        'prepared' => 'prepared',
        'disusun' => 'prepared',
        'reviewed' => 'reviewed',
        'diperiksa' => 'reviewed',
        'acknowledged' => 'acknowledged',
        'diketahui' => 'acknowledged',
    ];

    public function template()
    {
        abort_unless(auth()->user()->can('view stability'), 403);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $headerSheet = $spreadsheet->createSheet();
        $headerSheet->setTitle('t_stability_headers');
        $headerSheet->fromArray([self::IMPORT_HEADER_COLUMNS], null, 'A1');
        $headerSheet->fromArray([
            ['LCA24-9001', '', '', '2024-05-09', 'Kamis', 'Proses', '', '', ''],
            ['LCA24-9002', '', '', '2024-06-01', 'Sabtu', 'Stabil', 'Produk stabil pada seluruh titik.', '', '2024-12-01'],
        ], null, 'A2');
        $this->styleImportSheet($headerSheet, count(self::IMPORT_HEADER_COLUMNS));
        $this->applyDropdown($headerSheet, 'E', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']);
        $this->applyDropdown($headerSheet, 'F', array_keys(self::OVERALL_STATUSES));

        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('t_stability_details');
        $detailSheet->fromArray([self::IMPORT_DETAIL_COLUMNS], null, 'A1');
        $detailSheet->fromArray([
            ['LCA24-9001', '2024-05-09', '1 minggu', 1, 'pink', 'khas', 'krim', '', '', 'Suhu Ruangan', 'Stabil', 'homogen', '', ''],
            ['LCA24-9001', '2024-05-16', '2 minggu', 2, 'pink', 'khas', 'krim', '', '', 'Suhu Ruangan', 'Stabil', 'homogen', '', ''],
        ], null, 'A2');
        $this->styleImportSheet($detailSheet, count(self::IMPORT_DETAIL_COLUMNS));

        $signoffSheet = $spreadsheet->createSheet();
        $signoffSheet->setTitle('t_stability_signoffs');
        $signoffSheet->fromArray([self::IMPORT_SIGNOFF_COLUMNS], null, 'A1');
        $signoffSheet->fromArray([
            ['LCA24-9001', 'prepared', 'Analis RnD Stabilitas', '', 'pending', '', ''],
            ['LCA24-9001', 'reviewed', 'Head RnD', '', 'pending', '', ''],
            ['LCA24-9001', 'acknowledged', 'Penanggung Jawab Teknis', '', 'pending', '', ''],
        ], null, 'A2');
        $this->styleImportSheet($signoffSheet, count(self::IMPORT_SIGNOFF_COLUMNS));
        $this->applyDropdown($signoffSheet, 'B', ['prepared', 'reviewed', 'acknowledged']);
        $this->applyDropdown($signoffSheet, 'E', ['pending', 'approved', 'rejected']);

        $fileSheet = $spreadsheet->createSheet();
        $fileSheet->setTitle('t_stability_detail_files');
        $fileSheet->fromArray([self::IMPORT_FILE_COLUMNS], null, 'A1');
        $fileSheet->fromArray([
            ['LCA24-9001', '1 minggu', '2024-05-09', 1, 'stability/1/week-1/foto-atas.jpg', 'foto-atas.jpg', 'image/jpeg', 245000, 1, 'Budi', 'Ya', ''],
            ['LCA24-9001', '2 minggu', '2024-05-16', 2, 'stability/1/week-2/hasil-uji.pdf', 'hasil-uji.pdf', 'application/pdf', 512000, 1, 'Budi', 'Tidak', ''],
        ], null, 'A2');
        $this->styleImportSheet($fileSheet, count(self::IMPORT_FILE_COLUMNS));
        $this->applyDropdown($fileSheet, 'K', ['Ya', 'Tidak']);

        $help = $spreadsheet->createSheet();
        $help->setTitle('Petunjuk');
        $lines = [
            ['PETUNJUK IMPORT STABILITY TEST'],
            [''],
            ['1. Sheet memakai nama tabel: t_stability_headers, t_stability_details, t_stability_signoffs, t_stability_detail_files. Jangan rename sheet.'],
            ['2. Relasi antar sheet memakai No Stabtest (kolom data_no), BUKAN id.'],
            ['3. Sheet t_stability_headers: satu baris = satu No Stabtest. Kolom No Stabtest wajib & unik.'],
            ['   - Formula No: diisi nomor formula (t_formula.formula_no). Harus sudah ada di master, jika tidak ditemukan baris dilewati.'],
            ['   - No Request: opsional, diisi nomor request (t_sample_request.no_request). Jika tidak ditemukan baris dilewati.'],
            ['   - Dev Date / Completion Date: format YYYY-MM-DD (contoh: 2024-05-09). Tanggal Excel juga terbaca.'],
            ['   - Day: Senin/Selasa/Rabu/Kamis/Jumat/Sabtu/Minggu. Overall Status: ' . implode(', ', array_keys(self::OVERALL_STATUSES)) . '.'],
            ['   - Jika No Stabtest sudah ada di sistem, datanya akan DIUPDATE (bukan duplikat).'],
            ['4. Sheet t_stability_details: No Stabtest harus sudah ada di sheet header / di sistem.'],
            ['   - Point Type contoh: 1 minggu, 2 minggu, 4 minggu, 6 minggu, 8 minggu, 3 bulan, 6 bulan, 9 bulan, 12 bulan, 18 bulan, 24 bulan, 36 bulan.'],
            ['   - Week boleh kosong (otomatis dari Point Type). Actual Date format YYYY-MM-DD.'],
            ['   - Baris dengan kombinasi No Stabtest + Point Type + Actual Date + Temperature yang sama akan DIUPDATE.'],
            ['5. Sheet t_stability_signoffs: Role = prepared / reviewed / acknowledged.'],
            ['   - Employee Name diisi NAMA karyawan (m_employee.name), bukan id. Jika nama tidak ditemukan, employee dikosongkan tapi nama tersimpan.'],
            ['   - Sign Status = pending / approved / rejected. Signed At format YYYY-MM-DD atau YYYY-MM-DD HH:MM.'],
            ['   - Satu No Stabtest + Role hanya satu baris (diupdate jika sudah ada).'],
            ['6. Sheet t_stability_detail_files: metadata lampiran/foto per titik. No Stabtest harus sudah ada di sheet header / di sistem.'],
            ['   - File Path = path relatif file di disk public (contoh: stability/1/week-1/foto.jpg). Satu No Stabtest + File Path hanya satu baris (diupdate jika sudah ada).'],
            ['   - Baris tanpa File Path tapi ada Share Token = baris penampung link share, dicocokkan via Share Token.'],
            ['   - Print Visible = Ya / Tidak. Size = ukuran bytes (angka). Share Token boleh dikosongkan (otomatis jika bentrok).'],
            ['   - PENTING: hanya metadata yang ikut import. File fisiknya TIDAK ikut — copy manual folder file lama ke storage/app/public/ dengan path yang sama.'],
            ['7. Hapus baris contoh sebelum mengisi data sebenarnya. Maksimal 5000 baris per sheet.'],
        ];
        $row = 1;
        foreach ($lines as $line) {
            $help->setCellValue('A' . $row, $line[0]);
            if ($row === 1) {
                $help->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']],
                ]);
            }
            $row++;
        }
        $help->getColumnDimension('A')->setWidth(140);

        $spreadsheet->setActiveSheetIndexByName('t_stability_headers');

        $filename = 'template_import_stabtest_' . date('Y-m-d_H-i-s') . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function export()
    {
        abort_unless(auth()->user()->can('export stability'), 403);

        $headers = StabilityHeader::with(['formula', 'request', 'details' => fn($q) => $q->orderBy('point_type_weeks')->orderBy('actual_date'), 'signoffs.employee'])
            ->orderBy('data_no')
            ->get();

        if ($headers->isEmpty()) {
            return redirect()->route('stability-headers.index')->with('error', 'Tidak ada data untuk diexport.');
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $headerSheet = $spreadsheet->createSheet();
        $headerSheet->setTitle('t_stability_headers');
        $headerSheet->fromArray([self::IMPORT_HEADER_COLUMNS], null, 'A1');
        $r = 2;
        foreach ($headers as $h) {
            $headerSheet->fromArray([[
                $h->data_no,
                $h->formula ? $h->formula->formula_no : '',
                $h->request ? $h->request->no_request : '',
                $h->dev_date ? $h->dev_date->format('Y-m-d') : '',
                $h->day,
                $h->overall_status,
                $h->final_conclusion,
                $h->rnd_note,
                $h->completion_date ? $h->completion_date->format('Y-m-d') : '',
            ]], null, 'A' . $r);
            $r++;
        }
        $this->styleImportSheet($headerSheet, count(self::IMPORT_HEADER_COLUMNS), false);

        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('t_stability_details');
        $detailSheet->fromArray([self::IMPORT_DETAIL_COLUMNS], null, 'A1');
        $r = 2;
        foreach ($headers as $h) {
            foreach ($h->details as $d) {
                $detailSheet->fromArray([[
                    $h->data_no,
                    $d->actual_date ? $d->actual_date->format('Y-m-d') : '',
                    $d->point_type,
                    $d->week,
                    $d->color,
                    $d->odor,
                    $d->texture,
                    $d->ph_result,
                    $d->physical_test_result,
                    $d->temperature,
                    $d->visual_observation_status,
                    $d->homogeneity,
                    $d->remarks_status,
                    $d->remarks,
                ]], null, 'A' . $r);
                $r++;
            }
        }
        $this->styleImportSheet($detailSheet, count(self::IMPORT_DETAIL_COLUMNS), false);

        $signoffSheet = $spreadsheet->createSheet();
        $signoffSheet->setTitle('t_stability_signoffs');
        $signoffSheet->fromArray([self::IMPORT_SIGNOFF_COLUMNS], null, 'A1');
        $r = 2;
        foreach ($headers as $h) {
            foreach ($h->signoffs as $s) {
                $signoffSheet->fromArray([[
                    $h->data_no,
                    $s->role,
                    $s->title,
                    $s->employee ? $s->employee->name : $s->signed_name,
                    $s->sign_status,
                    $s->signed_at ? $s->signed_at->format('Y-m-d H:i') : '',
                    $s->note,
                ]], null, 'A' . $r);
                $r++;
            }
        }
        $this->styleImportSheet($signoffSheet, count(self::IMPORT_SIGNOFF_COLUMNS), false);

        $allFiles = StabilityDetailFile::whereIn('stability_header_id', $headers->pluck('id'))
            ->orderBy('point_type_weeks')
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->groupBy('stability_header_id');

        $fileSheet = $spreadsheet->createSheet();
        $fileSheet->setTitle('t_stability_detail_files');
        $fileSheet->fromArray([self::IMPORT_FILE_COLUMNS], null, 'A1');
        $r = 2;
        foreach ($headers as $h) {
            foreach ($allFiles->get($h->id, collect()) as $f) {
                $fileSheet->fromArray([[
                    $h->data_no,
                    $f->point_type,
                    $f->actual_date ? $f->actual_date->format('Y-m-d') : '',
                    $f->week,
                    $f->file_path,
                    $f->file_name,
                    $f->mime_type,
                    $f->size,
                    $f->order,
                    $f->uploaded_name,
                    $f->print_visible ? 'Ya' : 'Tidak',
                    $f->share_token,
                ]], null, 'A' . $r);
                $r++;
            }
        }
        $this->styleImportSheet($fileSheet, count(self::IMPORT_FILE_COLUMNS), false);

        $spreadsheet->setActiveSheetIndexByName('t_stability_headers');

        $filename = 'stabtest_export_' . date('Ymd_His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function import(Request $request)
    {
        abort_unless(auth()->user()->can('import stability'), 403);

        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:10240']);

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Gagal membaca file: ' . $e->getMessage()], 422);
        }

        $headerRows = $this->readSheetAssoc($spreadsheet, 't_stability_headers', 0);
        $detailRows = $this->readSheetAssoc($spreadsheet, 't_stability_details', 1);
        $signoffRows = $this->readSheetAssoc($spreadsheet, 't_stability_signoffs', 2);
        $fileRows = $this->readSheetAssoc($spreadsheet, 't_stability_detail_files', 3);

        if ($headerRows === null) {
            return response()->json(['success' => false, 'message' => 'Sheet t_stability_headers tidak ditemukan. Gunakan file template.'], 422);
        }

        $createdHeaders = 0;
        $updatedHeaders = 0;
        $detailCount = 0;
        $signoffCount = 0;
        $fileCount = 0;
        $skipped = 0;
        $errors = [];
        $headerMap = []; // data_no => id

        DB::beginTransaction();
        try {
            foreach ($headerRows as $idx => $row) {
                $rowNo = $idx + 2;
                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $dataNo = trim((string) ($row['no stabtest'] ?? ''));
                $formulaNo = trim((string) ($row['formula no'] ?? ''));
                $requestNo = trim((string) ($row['no request'] ?? ''));
                $devDate = $this->parseImportDate($row['dev date'] ?? null);
                $day = trim((string) ($row['day'] ?? ''));
                $overallStatus = trim((string) ($row['overall status'] ?? ''));
                $completionDate = $this->parseImportDate($row['completion date'] ?? null);

                if ($dataNo === '' && $formulaNo === '' && $overallStatus === '') {
                    continue;
                }

                if ($overallStatus === '' || !isset(self::OVERALL_STATUSES[$overallStatus])) {
                    $skipped++;
                    $errors[] = "Header baris {$rowNo}: Overall Status '{$overallStatus}' tidak valid.";
                    continue;
                }

                if ($day !== '' && !in_array($day, self::DAYS, true)) {
                    $skipped++;
                    $errors[] = "Header baris {$rowNo}: Day '{$day}' tidak valid.";
                    continue;
                }

                if (($row['dev date'] ?? '') !== '' && $row['dev date'] !== null && $devDate === null) {
                    $skipped++;
                    $errors[] = "Header baris {$rowNo}: Dev Date tidak valid.";
                    continue;
                }

                if (($row['completion date'] ?? '') !== '' && $row['completion date'] !== null && $completionDate === null) {
                    $skipped++;
                    $errors[] = "Header baris {$rowNo}: Completion Date tidak valid.";
                    continue;
                }

                $formulaId = null;
                if ($formulaNo !== '') {
                    $formulaId = Formula::where('formula_no', $formulaNo)->value('id');
                    if (!$formulaId) {
                        $skipped++;
                        $errors[] = "Header baris {$rowNo} ({$dataNo}): Formula No '{$formulaNo}' tidak ditemukan di master.";
                        continue;
                    }
                }

                $requestId = null;
                if ($requestNo !== '') {
                    $requestId = SampleRequest::where('no_request', $requestNo)->value('id');
                    if (!$requestId) {
                        $skipped++;
                        $errors[] = "Header baris {$rowNo} ({$dataNo}): No Request '{$requestNo}' tidak ditemukan di master.";
                        continue;
                    }
                }

                if ($dataNo === '') {
                    $dataNo = StabilityHeader::generateDataNo();
                }

                $payload = [
                    'dev_date' => $devDate,
                    'day' => $day ?: null,
                    'overall_status' => $overallStatus,
                    'final_conclusion' => trim((string) ($row['final conclusion'] ?? '')) ?: null,
                    'rnd_note' => trim((string) ($row['rnd note'] ?? '')) ?: null,
                    'completion_date' => $completionDate,
                    'updated_by' => Auth::id(),
                ];
                if ($formulaId) {
                    $payload['formula_id'] = $formulaId;
                }
                if ($requestNo !== '') {
                    $payload['request_id'] = $requestId;
                }

                $existing = StabilityHeader::where('data_no', $dataNo)->first();
                if ($existing) {
                    if (!isset($payload['formula_id'])) {
                        unset($payload['formula_id']);
                    }
                    $existing->update($payload);
                    $headerMap[$dataNo] = $existing->id;
                    $updatedHeaders++;
                } else {
                    if (!$formulaId) {
                        $skipped++;
                        $errors[] = "Header baris {$rowNo} ({$dataNo}): Formula No wajib diisi untuk data baru.";
                        continue;
                    }
                    $payload['data_no'] = $dataNo;
                    $payload['formula_id'] = $formulaId;
                    $payload['request_id'] = $requestId;
                    $payload['created_by'] = Auth::id();
                    $header = StabilityHeader::create($payload);
                    StabilitySignoff::ensureFor($header->id);
                    $headerMap[$dataNo] = $header->id;
                    $createdHeaders++;
                }
            }

            foreach ($detailRows as $idx => $row) {
                $rowNo = $idx + 2;
                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $dataNo = trim((string) ($row['no stabtest'] ?? ''));
                $pointType = trim((string) ($row['point type'] ?? ''));

                if ($dataNo === '' && $pointType === '') {
                    continue;
                }

                if ($dataNo === '') {
                    $skipped++;
                    $errors[] = "Detail baris {$rowNo}: No Stabtest kosong.";
                    continue;
                }

                $headerId = $headerMap[$dataNo] ?? StabilityHeader::where('data_no', $dataNo)->value('id');
                if (!$headerId) {
                    $skipped++;
                    $errors[] = "Detail baris {$rowNo}: No Stabtest '{$dataNo}' tidak ditemukan.";
                    continue;
                }
                $headerMap[$dataNo] = $headerId;

                if ($pointType === '') {
                    $skipped++;
                    $errors[] = "Detail baris {$rowNo} ({$dataNo}): Point Type wajib diisi.";
                    continue;
                }

                $actualRaw = $row['actual date'] ?? null;
                $actualDate = $this->parseImportDate($actualRaw);
                if ($actualRaw !== '' && $actualRaw !== null && $actualDate === null) {
                    $skipped++;
                    $errors[] = "Detail baris {$rowNo} ({$dataNo}): Actual Date tidak valid.";
                    continue;
                }

                $weeks = StabilityDetail::pointTypeWeeks($pointType);
                $weekRaw = trim((string) ($row['week'] ?? ''));
                $week = $weekRaw !== '' && is_numeric($weekRaw) ? (int) $weekRaw : ($weeks ?: null);

                $temperature = trim((string) ($row['temperature'] ?? ''));

                $query = StabilityDetail::where('stability_id', $headerId)->where('point_type', $pointType);
                if ($actualDate) {
                    $query->where('actual_date', $actualDate);
                } else {
                    $query->whereNull('actual_date');
                }
                if ($temperature !== '') {
                    $query->where('temperature', $temperature);
                } else {
                    $query->where(function ($q) {
                        $q->whereNull('temperature')->orWhere('temperature', '');
                    });
                }

                $payload = [
                    'actual_date' => $actualDate,
                    'point_type' => $pointType,
                    'point_type_weeks' => $weeks,
                    'week' => $week,
                    'color' => trim((string) ($row['color'] ?? '')) ?: null,
                    'odor' => trim((string) ($row['odor'] ?? '')) ?: null,
                    'texture' => trim((string) ($row['texture'] ?? '')) ?: null,
                    'ph_result' => trim((string) ($row['ph result'] ?? '')) ?: null,
                    'physical_test_result' => trim((string) ($row['physical test result'] ?? '')) ?: null,
                    'temperature' => $temperature ?: null,
                    'visual_observation_status' => trim((string) ($row['visual observation status'] ?? '')) ?: null,
                    'homogeneity' => trim((string) ($row['homogeneity'] ?? '')) ?: null,
                    'remarks_status' => trim((string) ($row['remarks status'] ?? '')) ?: null,
                    'remarks' => trim((string) ($row['remarks'] ?? '')) ?: null,
                    'updated_by' => Auth::id(),
                ];

                $found = $query->first();
                if ($found) {
                    $found->update($payload);
                } else {
                    $payload['stability_id'] = $headerId;
                    $payload['created_by'] = Auth::id();
                    StabilityDetail::create($payload);
                }
                $detailCount++;
            }

            foreach (StabilityHeader::whereIn('data_no', array_keys($headerMap))->pluck('id', 'data_no') as $dn => $hid) {
                $headerMap[$dn] = $hid;
            }

            foreach ($signoffRows as $idx => $row) {
                $rowNo = $idx + 2;
                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $dataNo = trim((string) ($row['no stabtest'] ?? ''));
                $roleRaw = strtolower(trim((string) ($row['role'] ?? '')));
                $role = self::SIGNOFF_ROLE_ALIASES[$roleRaw] ?? null;

                if ($dataNo === '' && $roleRaw === '') {
                    continue;
                }

                if ($dataNo === '') {
                    $skipped++;
                    $errors[] = "Signoff baris {$rowNo}: No Stabtest kosong.";
                    continue;
                }

                if (!$role) {
                    $skipped++;
                    $errors[] = "Signoff baris {$rowNo} ({$dataNo}): Role '{$row['role']}' tidak valid (prepared/reviewed/acknowledged).";
                    continue;
                }

                $headerId = $headerMap[$dataNo] ?? StabilityHeader::where('data_no', $dataNo)->value('id');
                if (!$headerId) {
                    $skipped++;
                    $errors[] = "Signoff baris {$rowNo}: No Stabtest '{$dataNo}' tidak ditemukan.";
                    continue;
                }
                $headerMap[$dataNo] = $headerId;

                $employeeName = trim((string) ($row['employee name'] ?? ''));
                $employeeId = null;
                if ($employeeName !== '') {
                    $employeeId = Employee::where('name', $employeeName)->value('id')
                        ?? Employee::where('name', 'like', '%' . $employeeName . '%')->value('id');
                }

                $signStatus = strtolower(trim((string) ($row['sign status'] ?? 'pending')));
                if (!in_array($signStatus, ['pending', 'approved', 'rejected'], true)) {
                    $signStatus = $employeeId ? 'approved' : 'pending';
                }

                $signedAt = $this->parseImportDateTime($row['signed at'] ?? null);

                $signoff = StabilitySignoff::firstOrNew(['stability_header_id' => $headerId, 'role' => $role]);
                if (!$signoff->exists || !$signoff->verification_code) {
                    $signoff->verification_code = (string) Str::uuid();
                }
                $signoff->title = trim((string) ($row['title'] ?? '')) ?: (StabilitySignoff::TITLES[$role] ?? $role);
                $signoff->employee_id = $employeeId;
                $signoff->signed_name = $employeeId ? Employee::where('id', $employeeId)->value('name') : ($employeeName ?: $signoff->signed_name);
                $signoff->sign_status = $signStatus;
                $signoff->signed_at = $signedAt ?? ($employeeId && !$signoff->signed_at ? now() : $signoff->signed_at);
                if (!$employeeId && $signStatus === 'pending') {
                    $signoff->signed_at = null;
                }
                $signoff->note = trim((string) ($row['note'] ?? '')) ?: $signoff->note;
                $signoff->order = StabilitySignoff::ROLES[$role] ?? $signoff->order ?? 0;
                $signoff->save();
                $signoffCount++;
            }

            foreach ($fileRows as $idx => $row) {
                $rowNo = $idx + 2;
                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $dataNo = trim((string) ($row['no stabtest'] ?? ''));
                $filePath = trim((string) ($row['file path'] ?? ''));
                $shareToken = trim((string) ($row['share token'] ?? ''));

                if ($dataNo === '' && $filePath === '' && $shareToken === '') {
                    continue;
                }

                if ($dataNo === '') {
                    $skipped++;
                    $errors[] = "File baris {$rowNo}: No Stabtest kosong.";
                    continue;
                }

                if ($filePath === '' && $shareToken === '') {
                    $skipped++;
                    $errors[] = "File baris {$rowNo} ({$dataNo}): File Path & Share Token kosong, minimal isi salah satu.";
                    continue;
                }

                $headerId = $headerMap[$dataNo] ?? StabilityHeader::where('data_no', $dataNo)->value('id');
                if (!$headerId) {
                    $skipped++;
                    $errors[] = "File baris {$rowNo}: No Stabtest '{$dataNo}' tidak ditemukan.";
                    continue;
                }
                $headerMap[$dataNo] = $headerId;

                $pointType = trim((string) ($row['point type'] ?? ''));
                $actualRaw = $row['actual date'] ?? null;
                $actualDate = $this->parseImportDate($actualRaw);
                if ($actualRaw !== '' && $actualRaw !== null && $actualDate === null) {
                    $skipped++;
                    $errors[] = "File baris {$rowNo} ({$dataNo}): Actual Date tidak valid.";
                    continue;
                }

                $weeks = $pointType !== '' ? StabilityDetail::pointTypeWeeks($pointType) : null;
                $weekRaw = trim((string) ($row['week'] ?? ''));
                $week = $weekRaw !== '' && is_numeric($weekRaw) ? (int) $weekRaw : $weeks;

                $sizeRaw = trim((string) ($row['size'] ?? ''));
                $size = $sizeRaw !== '' && is_numeric($sizeRaw) ? (int) $sizeRaw : null;

                $orderRaw = trim((string) ($row['order'] ?? ''));
                $order = $orderRaw !== '' && is_numeric($orderRaw) ? (int) $orderRaw : 0;

                $mimeType = trim((string) ($row['mime type'] ?? '')) ?: null;
                $printVisible = in_array(strtolower(trim((string) ($row['print visible'] ?? ''))), ['ya', 'y', '1', 'true'], true)
                    && $mimeType !== null
                    && str_starts_with($mimeType, 'image/');

                if ($shareToken !== '' && StabilityDetailFile::where('share_token', $shareToken)->where('stability_header_id', '!=', $headerId)->exists()) {
                    $shareToken = (string) Str::uuid();
                }

                if ($filePath !== '') {
                    $found = StabilityDetailFile::where('stability_header_id', $headerId)->where('file_path', $filePath)->first();
                } else {
                    $found = StabilityDetailFile::where('stability_header_id', $headerId)->where('share_token', $shareToken)->first();
                }

                $payload = [
                    'point_type' => $pointType ?: null,
                    'actual_date' => $actualDate,
                    'point_type_weeks' => $weeks,
                    'week' => $week,
                    'file_path' => $filePath ?: null,
                    'file_name' => trim((string) ($row['file name'] ?? '')) ?: null,
                    'mime_type' => $mimeType,
                    'size' => $size,
                    'order' => $order,
                    'uploaded_name' => trim((string) ($row['uploaded name'] ?? '')) ?: null,
                    'print_visible' => $printVisible,
                ];

                if ($found) {
                    if ($shareToken !== '') {
                        $payload['share_token'] = $shareToken;
                    }
                    $found->update($payload);
                } else {
                    $payload['stability_header_id'] = $headerId;
                    $payload['share_token'] = $shareToken !== '' ? $shareToken : null;
                    StabilityDetailFile::create($payload);
                }
                $fileCount++;
            }

            // Sinkron final conclusion dari detail terakhir per header yang diimport
            foreach (array_unique(array_values($headerMap)) as $hid) {
                if ($hid && ($h = StabilityHeader::find($hid))) {
                    $h->syncFinalConclusionFromLatestDetail();
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Gagal import: ' . $e->getMessage()], 500);
        }

        $message = "Import selesai: {$createdHeaders} stabtest baru, {$updatedHeaders} diupdate, {$detailCount} detail, {$signoffCount} signoff, {$fileCount} file diproses"
            . ($skipped > 0 ? ", {$skipped} baris dilewati." : ".");
        if (!empty($errors)) {
            $message .= ' ' . implode(' ', array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= ' ... dan ' . (count($errors) - 10) . ' baris lainnya.';
            }
        }

        return response()->json([
            'success' => ($createdHeaders + $updatedHeaders + $detailCount + $signoffCount + $fileCount) > 0,
            'message' => $message,
            'created_headers' => $createdHeaders,
            'updated_headers' => $updatedHeaders,
            'details' => $detailCount,
            'signoffs' => $signoffCount,
            'files' => $fileCount,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 50),
        ]);
    }

    private function readSheetAssoc(Spreadsheet $spreadsheet, string $name, int $fallbackIndex): ?array
    {
        $sheet = null;
        try {
            $sheet = $spreadsheet->getSheetByName($name);
        } catch (\Throwable $e) {
            $sheet = null;
        }
        if (!$sheet && $spreadsheet->getSheetCount() > $fallbackIndex) {
            $sheet = $spreadsheet->getSheet($fallbackIndex);
        }
        if (!$sheet && $name === 't_stability_headers') {
            return null;
        }
        if (!$sheet) {
            return [];
        }

        // Baca nilai asli sel. Untuk sel tanggal Excel, nilai numerik (serial date)
        // lebih aman daripada string hasil format tampilan yang bisa ambigu
        // (mis. "08/07/2026 00:00:00" bisa terbaca sebagai 7 Agustus).
        $rows = $sheet->toArray(null, true, false, false);
        if (count($rows) < 1) {
            return $name === 't_stability_headers' ? [] : [];
        }

        $headers = array_map(fn($h) => strtolower(trim((string) $h)), array_shift($rows));
        if (empty(array_filter($headers)) || !in_array('no stabtest', $headers, true)) {
            return $name === 't_stability_headers' ? null : [];
        }

        $result = [];
        $count = 0;
        foreach ($rows as $row) {
            if ($count >= 5000) {
                break;
            }
            $assoc = [];
            foreach ($headers as $i => $h) {
                if ($h === '') {
                    continue;
                }
                $assoc[$h] = $row[$i] ?? null;
            }
            $result[] = $assoc;
            $count++;
        }

        return $result;
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $v) {
            if (trim((string) $v) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseImportDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }
        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $formats = [
            'Y-m-d',
            'd/m/Y',
            'd-m-Y',
            'Y/m/d',
            'm/d/Y',
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'Y-m-d\TH:i:s',
            'd M Y',
            'd-M-Y',
        ];

        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $value);
                $errors = Carbon::getLastErrors();

                if ($dt && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    private function parseImportDateTime($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d H:i:s');
        }
        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                return null;
            }
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'Y-m-d',
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'd/m/Y',
            'd-m-Y H:i:s',
            'd-m-Y H:i',
            'd-m-Y',
            'Y-m-d\TH:i:s',
            'd M Y H:i:s',
            'd M Y',
        ];

        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $value);
                $errors = Carbon::getLastErrors();

                if ($dt && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    return $dt->format('Y-m-d H:i:s');
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    private function styleImportSheet($sheet, int $colCount, bool $sample = true): void
    {
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '337AB7']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
        $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray($headerStyle);
        if ($sample) {
            $sheet->getStyle('A2:' . $lastCol . '4')->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EDF7']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
        } else {
            $maxRow = max(2, $sheet->getHighestRow());
            $sheet->getStyle('A1:' . $lastCol . $maxRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        for ($i = 1; $i <= $colCount; $i++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $sheet->setAutoFilter('A1:' . $lastCol . '1');
        $sheet->freezePane('A2');
    }

    private function applyDropdown($sheet, string $col, array $options, int $maxRow = 5000): void
    {
        if (empty($options)) {
            return;
        }
        $validation = $sheet->getCell($col . '2')->getDataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1('"' . implode(',', $options) . '"');
        for ($r = 2; $r <= $maxRow; $r++) {
            $sheet->getCell($col . $r)->setDataValidation(clone $validation);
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
