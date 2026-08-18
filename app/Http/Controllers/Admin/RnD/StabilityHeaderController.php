<?php

namespace App\Http\Controllers\Admin\RnD;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\StabilityDetail;
use App\Models\StabilityHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view stability headers'), 403);

        if ($request->ajax()) {
            $headers = StabilityHeader::with(['formula', 'request', 'details'])->get();

            return DataTables::of($headers)
                ->addIndexColumn()
                ->addColumn('expand', function($row) {
                    return '<button type="button" class="btn btn-default btn-xs details-control" title="Lihat minggu">
                                <i class="fa fa-plus"></i>
                            </button>';
                })
                ->addColumn('formula_info', function($row) {
                    return '
                        <div>
                            <a href="' . route('stability-headers.show', $row->id) . '" class="text-primary" style="text-decoration: none;">
                                <strong>' . ($row->formula ? $row->formula->formula_no : '-') . '</strong>
                            </a><br>
                            <span class="text-muted">' . ($row->formula ? $row->formula->product_name : '-') . '</span>
                        </div>
                    ';
                })
                ->addColumn('request_info', function($row) {
                    return $row->request ? $row->request->no_request : '-';
                })
                ->addColumn('dev_date_display', function($row) {
                    return $row->dev_date ? $row->dev_date->format('d/m/Y') : '-';
                })
                ->addColumn('current_week_display', function($row) {
                    if (!$row->dev_date) return '<span class="badge badge-secondary">-</span>';

                    $current = StabilityDetail::calculateWeek(now()->toDateString(), $row->dev_date);
                    $maxWeek = $row->details->max('minggu');
                    if ($maxWeek && $current > $maxWeek) {
                        $current = $maxWeek;
                    }

                    return '<span class="badge badge-info">Minggu ke-' . $current . '</span>';
                })
                ->addColumn('overall_status_display', function($row) {
                    $badge = self::OVERALL_STATUSES[$row->overall_status] ?? 'badge-secondary';
                    return '<span class="badge ' . $badge . '">' . $row->overall_status . '</span>';
                })
                ->addColumn('details_html', function($row) {
                    if ($row->details->isEmpty()) {
                        return '<div class="alert alert-warning" style="margin:0;">Belum ada data observasi.</div>';
                    }

                    $html = '<div class="table-responsive"><table class="table table-bordered table-condensed table-striped" style="margin:0;width:100%;">';
                    $html .= '<thead><tr>';
                    $html .= '<th>Minggu</th><th>Tipe Point</th><th>Tanggal</th><th>Warna</th><th>Bau</th><th>Tekstur</th><th>Suhu</th><th>pH</th><th>Uji Fisik</th><th>Obs. Visual</th><th>Homogenitas</th><th>Status Catatan</th><th>Catatan</th>';
                    $html .= '</tr></thead><tbody>';

                    foreach ($row->details as $d) {
                        $html .= '<tr>';
                        $html .= '<td><span class="badge badge-primary">Minggu ' . e($d->minggu) . '</span></td>';
                        $html .= '<td>' . e($d->tipe_point) . '</td>';
                        $html .= '<td>' . ($d->actual_date ? $d->actual_date->format('d/m/Y') : '-') . '</td>';
                        $html .= '<td>' . e($d->color ?: '-') . '</td>';
                        $html .= '<td>' . e($d->odor ?: '-') . '</td>';
                        $html .= '<td>' . e($d->texture ?: '-') . '</td>';
                        $html .= '<td>' . e($d->suhu ?: '-') . '</td>';
                        $html .= '<td>' . e($d->ph_result ?: '-') . '</td>';
                        $html .= '<td>' . e($d->physical_test_result ?: '-') . '</td>';
                        $html .= '<td>' . e($d->visual_observation_status ?: '-') . '</td>';
                        $html .= '<td>' . e($d->homogeneity ?: '-') . '</td>';
                        $html .= '<td>' . e($d->remarks_status ?: '-') . '</td>';
                        $html .= '<td>' . e($d->remarks ?: '-') . '</td>';
                        $html .= '</tr>';
                    }

                    $html .= '</tbody></table></div>';
                    return $html;
                })
                ->addColumn('action', function($row) {
                    $actions = '<div style="display:flex;gap:4px;flex-wrap:wrap;">';

                    $actions .= '<a href="' . route('stability-headers.show', $row->id) . '" class="btn btn-info btn-xs" title="Proses Stabtest">
                                    <i class="fa fa-play"></i> Proses Stabtest
                                </a>';

                    if (auth()->user()->can('edit stability headers')) {
                        $actions .= '<a href="' . route('stability-headers.edit', $row->id) . '" class="btn btn-warning btn-xs" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>';
                    }

                    if (auth()->user()->can('delete stability headers')) {
                        $actions .= '<button type="button" class="btn btn-danger btn-xs delete-stability-header" data-id="'.$row->id.'" title="Hapus">
                                        <i class="fa fa-trash"></i>
                                    </button>';
                    }

                    $actions .= '</div>';

                    if (!auth()->user()->can('edit stability headers') && !auth()->user()->can('delete stability headers')) {
                        $actions = '<a href="' . route('stability-headers.show', $row->id) . '" class="btn btn-info btn-xs" title="Proses Stabtest">
                                        <i class="fa fa-play"></i> Proses Stabtest
                                    </a>';
                    }

                    return $actions;
                })
                ->rawColumns(['expand', 'formula_info', 'current_week_display', 'overall_status_display', 'details_html', 'action'])
                ->make(true);
        }

        $page = 'Stability Test';
        return view('pages.admin.rnd.stability_header.index', compact('page'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create stability headers'), 403);

        $page = 'Buat Stability Test';
        $dataNo = StabilityHeader::generateDataNo();
        return view('pages.admin.rnd.stability_header.create', compact('page', 'dataNo'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create stability headers'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'request_id' => 'nullable|exists:t_sample_request,id',
            'dev_date' => 'nullable|date',
            'day' => 'nullable|in:' . implode(',', self::DAYS),
            'overall_status' => 'required|in:' . implode(',', array_keys(self::OVERALL_STATUSES)),
            'final_conclusion' => 'nullable|string',
            'packaging_note' => 'nullable|string',
            'completion_date' => 'nullable|date',
            'detail_actual_date' => 'nullable|date',
            'detail_tipe_point' => 'nullable|string',
            'detail_color' => 'nullable|string|max:255',
            'detail_odor' => 'nullable|string|max:255',
            'detail_texture' => 'nullable|string|max:255',
            'detail_ph_result' => 'nullable|string|max:255',
            'detail_physical_test_result' => 'nullable|string|max:255',
            'detail_suhu' => 'nullable|string|max:255',
            'detail_visual_observation_status' => 'nullable|string|max:255',
            'detail_homogeneity' => 'nullable|string|max:255',
            'detail_remarks_status' => 'nullable|string|max:255',
            'detail_remarks' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $header = StabilityHeader::create([
                'formula_id' => $request->formula_id,
                'request_id' => $request->request_id,
                'data_no' => StabilityHeader::generateDataNo(),
                'dev_date' => $request->dev_date,
                'day' => $request->day,
                'overall_status' => $request->overall_status,
                'final_conclusion' => $request->final_conclusion,
                'packaging_note' => $request->packaging_note,
                'completion_date' => $request->completion_date,
            ]);

            $actualDate = $request->detail_actual_date ?: ($request->dev_date ?: now()->toDateString());
            $header->details()->create([
                'actual_date' => $actualDate,
                'tipe_point' => $request->detail_tipe_point ?: '1 minggu',
                'tipe_point_weeks' => 1,
                'minggu' => StabilityDetail::calculateWeek($actualDate, $header->dev_date ?: $actualDate),
                'color' => $request->detail_color,
                'odor' => $request->detail_odor,
                'texture' => $request->detail_texture,
                'ph_result' => $request->detail_ph_result,
                'physical_test_result' => $request->detail_physical_test_result,
                'suhu' => $request->detail_suhu,
                'visual_observation_status' => $request->detail_visual_observation_status,
                'homogeneity' => $request->detail_homogeneity,
                'remarks_status' => $request->detail_remarks_status,
                'remarks' => $request->detail_remarks,
            ]);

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
        abort_unless(auth()->user()->can('view stability headers'), 403);

        $header = StabilityHeader::with(['formula', 'request', 'details' => fn($q) => $q->orderBy('minggu')])->findOrFail($id);

        $page = 'Detail Stability Test - ' . ($header->formula ? $header->formula->formula_no : '#'.$header->id);
        return view('pages.admin.rnd.stability_header.show', compact('page', 'header'));
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit stability headers'), 403);

        $header = StabilityHeader::with(['formula', 'request'])->findOrFail($id);

        $page = 'Edit Stability Test - ' . ($header->formula ? $header->formula->formula_no : '#'.$header->id);
        return view('pages.admin.rnd.stability_header.edit', compact('page', 'header'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit stability headers'), 403);

        $request->validate([
            'formula_id' => 'required|exists:t_formula,id',
            'request_id' => 'nullable|exists:t_sample_request,id',
            'data_no' => 'nullable|string|max:255',
            'dev_date' => 'nullable|date',
            'day' => 'nullable|in:' . implode(',', self::DAYS),
            'overall_status' => 'required|in:' . implode(',', array_keys(self::OVERALL_STATUSES)),
            'final_conclusion' => 'nullable|string',
            'packaging_note' => 'nullable|string',
            'completion_date' => 'nullable|date',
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
                'packaging_note' => $request->packaging_note,
                'completion_date' => $request->completion_date,
            ]);

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Stability test berhasil diperbarui',
                    'redirect' => route('stability-headers.show', $header->id),
                ]);
            }

            return redirect()->route('stability-headers.show', $header->id)->with('success', 'Stability test berhasil diperbarui');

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

    public function destroy($id)
    {
        abort_unless(auth()->user()->can('delete stability headers'), 403);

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

    public function getFormulaInfo($id)
    {
        $formula = Formula::with(['customer', 'sampleRequest', 'specification.packagingType'])
            ->findOrFail($id);

        return response()->json([
            'formula_no' => $formula->formula_no,
            'product_name' => $formula->product_name,
            'customer_name' => $formula->customer ? $formula->customer->full_name : '-',
            'trial_no' => $formula->trial_no,
            'status' => $formula->status_label,
            'netto' => rtrim(rtrim(number_format($formula->netto, 3), '0'), '.') . ' ' . $formula->unit,
            'total_percentage' => rtrim(rtrim(number_format($formula->total_percentage, 3), '0'), '.'),
            'request' => $formula->sampleRequest ? [
                'id' => $formula->sampleRequest->id,
                'no_request' => $formula->sampleRequest->no_request,
                'product_name' => $formula->sampleRequest->product_name,
                'customer_name' => $formula->sampleRequest->customer ? $formula->sampleRequest->customer->full_name : '-',
            ] : null,
        ]);
    }
}
