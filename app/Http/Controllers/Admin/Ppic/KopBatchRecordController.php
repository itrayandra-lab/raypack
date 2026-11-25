<?php

namespace App\Http\Controllers\Admin\PPIC;

use App\Http\Controllers\Controller;
use App\Models\KopBatchRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class KopBatchRecordController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = KopBatchRecord::with([
                'preparedBy', 'reviewedBy', 'approvedBy', 'replaces', 'creator'
            ])->select('kop_batch_records.*');

            // Filter by type
            if ($request->filled('type')) {
                $query->where('type', $request->type);
            }

            // Filter by number
            if ($request->filled('number')) {
                $query->where('number', 'like', '%' . $request->number . '%');
            }

            // Filter by effective_date range
            if ($request->filled('effective_date_from')) {
                $query->whereDate('effective_date', '>=', $request->effective_date_from);
            }
            if ($request->filled('effective_date_to')) {
                $query->whereDate('effective_date', '<=', $request->effective_date_to);
            }

            // Filter by status
            if ($request->filled('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            // Filter by prepared_by
            if ($request->filled('prepared_by_id')) {
                $query->where('prepared_by_id', $request->prepared_by_id);
            }

            // Filter by reviewed_by
            if ($request->filled('reviewed_by_id')) {
                $query->where('reviewed_by_id', $request->reviewed_by_id);
            }

            // Filter by approved_by
            if ($request->filled('approved_by_id')) {
                $query->where('approved_by_id', $request->approved_by_id);
            }

            // General search (applies to multiple columns)
            if ($request->filled('search') && is_array($request->search) && $request->search['value']) {
                $search = $request->search['value'];
                $query->where(function ($q) use ($search) {
                    $q->where('number', 'like', "%{$search}%")
                        ->orWhere('type', 'like', "%{$search}%");
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('effective_date', fn($r) => $r->effective_date ? \Carbon\Carbon::parse($r->effective_date)->locale('id')->isoFormat('D MMMM YYYY') : '-')
                ->editColumn('prepared_at', fn($r) => $r->prepared_at ? \Carbon\Carbon::parse($r->prepared_at)->locale('id')->isoFormat('D MMMM YYYY') : '-')
                ->editColumn('reviewed_at', fn($r) => $r->reviewed_at ? \Carbon\Carbon::parse($r->reviewed_at)->locale('id')->isoFormat('D MMMM YYYY') : '-')
                ->editColumn('approved_at', fn($r) => $r->approved_at ? \Carbon\Carbon::parse($r->approved_at)->locale('id')->isoFormat('D MMMM YYYY') : '-')
                ->addColumn('prepared_by', fn($r) => $r->preparedBy?->name ?? '-')
                ->addColumn('reviewed_by', fn($r) => $r->reviewedBy?->name ?? '-')
                ->addColumn('approved_by', fn($r) => $r->approvedBy?->name ?? '-')
                ->addColumn('replaces_number', fn($r) => $r->replaces?->number ?? '-')
                ->addColumn('type_label', fn($r) => match($r->type) {
                    'packaging'                    => '<span class="label label-primary">Catatan Pengemasan Batch</span>',
                    'raw_material'                 => '<span class="label label-warning">Catatan Pengolahan Batch</span>',
                    'facility_readiness_checklist' => '<span class="label label-info">Daftar Pemeriksaan Kesiapan Sarana</span>',
                    'packaging_line_inspection'    => '<span class="label label-success">Catatan Inspeksi Jalur Pengemasan</span>',
                    'batch_review_record'          => '<span class="label label-info">Catatan Pengkajian Batch</span>',
                    'batch_weighing_record'        => '<span class="label label-danger">Catatan Penimbangan Batch</span>',
                    'ruahan_testing_record'        => '<span class="label label-success">Catatan Pengujian Produk Ruahan</span>',
                    'finished_good_testing_record' => '<span class="label label-success">Catatan Pengujian Produk Jadi</span>',
                    'raw_material_testing_record'  => '<span class="label label-success">Catatan Pengujian Bahan Baku</span>',
                    'packaging_material_testing_record' => '<span class="label label-success">Catatan Pengujian Bahan Pengemas</span>',
                    'ruahan_specification'              => '<span class="label label-primary">Spesifikasi Produk Ruahan</span>',
                    'finished_good_specification'       => '<span class="label label-primary">Spesifikasi Produk Jadi</span>',
                    'raw_material_specification'        => '<span class="label label-primary">Spesifikasi Bahan Baku</span>',
                    'packaging_material_specification'  => '<span class="label label-primary">Spesifikasi Bahan Pengemas</span>',
                    default                        => '<span class="label label-default">' . $r->type . '</span>',
                })
                ->addColumn('is_active_label', fn($r) => $r->is_active
                    ? '<span class="label label-success">Active</span>'
                    : '<span class="label label-default">Inactive</span>')
                ->addColumn('action', function ($row) {
                    $actions = '<div style="display:flex;gap:4px;flex-wrap:wrap;">';
                    if (auth()->user()->can('create kop-batch-record')) {
                        $actions .= '<button class="btn btn-info btn-xs duplicate-kop" '
                            . 'data-id="' . $row->id . '" '
                            . 'data-number="' . e($row->number) . '" '
                            . 'data-type="' . $row->type . '" '
                            . 'data-effective_date="' . $row->effective_date->format('Y-m-d') . '" '
                            . 'data-replaces_id="' . ($row->replaces_id ?? '') . '" '
                            . 'data-prepared_by_id="' . $row->prepared_by_id . '" '
                            . 'data-prepared_at="' . $row->prepared_at->format('Y-m-d') . '" '
                            . 'data-reviewed_by_id="' . $row->reviewed_by_id . '" '
                            . 'data-reviewed_at="' . $row->reviewed_at->format('Y-m-d') . '" '
                            . 'data-approved_by_id="' . $row->approved_by_id . '" '
                            . 'data-approved_at="' . $row->approved_at->format('Y-m-d') . '" '
                            . 'title="Duplicate"><i class="fa fa-copy"></i> Duplicate</button>';
                    }
                    if (auth()->user()->can('edit kop-batch-record')) {
                        $actions .= '<button class="btn btn-warning btn-xs edit-kop" '
                            . 'data-id="' . $row->id . '" '
                            . 'data-number="' . e($row->number) . '" '
                            . 'data-type="' . $row->type . '" '
                            . 'data-effective_date="' . $row->effective_date->format('Y-m-d') . '" '
                            . 'data-replaces_id="' . ($row->replaces_id ?? '') . '" '
                            . 'data-prepared_by_id="' . $row->prepared_by_id . '" '
                            . 'data-prepared_at="' . $row->prepared_at->format('Y-m-d') . '" '
                            . 'data-reviewed_by_id="' . $row->reviewed_by_id . '" '
                            . 'data-reviewed_at="' . $row->reviewed_at->format('Y-m-d') . '" '
                            . 'data-approved_by_id="' . $row->approved_by_id . '" '
                            . 'data-approved_at="' . $row->approved_at->format('Y-m-d') . '" '
                            . 'data-is_active="' . ($row->is_active ? '1' : '0') . '">'
                            . '<i class="fa fa-edit"></i> Edit</button>';
                    }
                    if (auth()->user()->can('delete kop-batch-record')) {
                        $actions .= '<form action="' . route('qc.kop-batch-records.destroy', $row->id) . '" method="POST" style="display:inline;">'
                            . csrf_field() . method_field('DELETE')
                            . '<button type="submit" class="btn btn-danger btn-xs delete-kop"><i class="fa fa-trash"></i> Hapus</button></form>';
                    }
                    $actions .= '</div>';
                    if (!auth()->user()->can('edit kop-batch-record') && !auth()->user()->can('delete kop-batch-record') && !auth()->user()->can('create kop-batch-record')) {
                        $actions = '<span class="text-muted">-</span>';
                    }
                    return $actions;
                })
                ->rawColumns(['type_label', 'is_active_label', 'action'])
                ->make(true);
        }

        $page = 'Kop Batch Record';
        $users = User::orderBy('name')->get(['id', 'name']);
        $replacesOptions = KopBatchRecord::orderBy('number')->get(['id', 'number', 'type']);
        return view('pages.admin.ppic.kop_batch_record.index', compact('page', 'users', 'replacesOptions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'number'          => 'required|string|max:100',
            'type'            => 'required|in:packaging,raw_material,facility_readiness_checklist,packaging_line_inspection,batch_review_record,batch_weighing_record,ruahan_testing_record,finished_good_testing_record,raw_material_testing_record,packaging_material_testing_record,ruahan_specification,finished_good_specification,raw_material_specification,packaging_material_specification',
            'effective_date'  => 'required|date',
            'replaces_id'     => 'nullable|exists:kop_batch_records,id',
            'prepared_by_id'  => 'required|exists:users,id',
            'prepared_at'     => 'required|date',
            'reviewed_by_id'  => 'required|exists:users,id',
            'reviewed_at'     => 'required|date',
            'approved_by_id'  => 'required|exists:users,id',
            'approved_at'     => 'required|date',
            'is_active'       => 'boolean',
        ]);

        $data = $request->all();
        $data['created_by'] = Auth::id();

        // Hanya 1 aktif per type — nonaktifkan yang lain dari type yang sama
        if ($request->boolean('is_active')) {
            KopBatchRecord::where('is_active', true)
                ->where('type', $request->type)
                ->update(['is_active' => false]);
        }

        KopBatchRecord::create($data);

        return response()->json(['message' => 'Kop batch record created successfully.']);
    }

    public function update(Request $request, KopBatchRecord $kopBatchRecord)
    {
        $request->validate([
            'number'          => 'required|string|max:100',
            'type'            => 'required|in:packaging,raw_material,facility_readiness_checklist,packaging_line_inspection,batch_review_record,batch_weighing_record,ruahan_testing_record,finished_good_testing_record,raw_material_testing_record,packaging_material_testing_record,ruahan_specification,finished_good_specification,raw_material_specification,packaging_material_specification',
            'effective_date'  => 'required|date',
            'replaces_id'     => 'nullable|exists:kop_batch_records,id',
            'prepared_by_id'  => 'required|exists:users,id',
            'prepared_at'     => 'required|date',
            'reviewed_by_id'  => 'required|exists:users,id',
            'reviewed_at'     => 'required|date',
            'approved_by_id'  => 'required|exists:users,id',
            'approved_at'     => 'required|date',
            'is_active'       => 'boolean',
        ]);

        $data = $request->all();
        $data['updated_by'] = Auth::id();

        // Hanya 1 aktif per type — nonaktifkan yang lain dari type yang sama (kecuali diri sendiri)
        if ($request->boolean('is_active')) {
            KopBatchRecord::where('is_active', true)
                ->where('type', $request->type)
                ->where('id', '!=', $kopBatchRecord->id)
                ->update(['is_active' => false]);
        }

        $kopBatchRecord->update($data);

        return response()->json(['message' => 'Kop batch record updated successfully.']);
    }

    public function destroy(KopBatchRecord $kopBatchRecord)
    {
        $kopBatchRecord->delete();
        return response()->json(['message' => 'Kop batch record deleted successfully.']);
    }
}
