<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\NotificationEvent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class NotificationEventController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = NotificationEvent::with(['sourceDivision', 'divisions'])
                ->select(['id', 'event_key', 'event_name', 'module', 'source_division_id', 'is_active', 'created_at'])
                ->orderBy('module')
                ->orderBy('event_name');

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('module', fn ($row) => $row->module ?: '-')
                ->editColumn('source_division_id', fn ($row) => $row->sourceDivision->division_name ?? '-')
                ->addColumn('targets', function ($row) {
                    if ($row->divisions->isEmpty()) {
                        return '<span class="text-muted">Belum ada penerima</span>';
                    }

                    return $row->divisions
                        ->map(fn ($division) => '<span class="label label-info">'.e($division->code_div).'</span>')
                        ->implode(' ');
                })
                ->editColumn('is_active', function ($row) {
                    return $row->is_active
                        ? '<span class="label label-success">Aktif</span>'
                        : '<span class="label label-default">Nonaktif</span>';
                })
                ->addColumn('action', function ($row) {
                    $editButton = auth()->user()->can('manage notification events')
                        ? '<button class="btn btn-xs btn-primary edit-notification-event" data-id="'.$row->id.'"><i class="fa fa-edit"></i></button>'
                        : '';
                    $deleteButton = auth()->user()->can('manage notification events')
                        ? '<form action="'.route('notification-events.destroy', $row->id).'" method="POST" class="delete-form d-inline">'.
                            csrf_field().
                            method_field('DELETE').
                            '<button type="submit" class="btn btn-xs btn-danger delete-notification-event"><i class="fa fa-trash"></i></button>'.
                          '</form>'
                        : '';

                    return '<div class="action-buttons">'.$editButton.' '.$deleteButton.'</div>';
                })
                ->rawColumns(['targets', 'is_active', 'action'])
                ->make(true);
        }

        $page = 'Notifikasi';
        $divisions = Division::orderBy('division_name')->get(['id', 'division_name', 'code_div']);

        return view('pages.admin.master_data.notification_event.index', compact('page', 'divisions'));
    }

    public function show(NotificationEvent $notificationEvent)
    {
        return response()->json($notificationEvent->load(['sourceDivision', 'divisions']));
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);
        $validated['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : true;

        $event = NotificationEvent::create($validated);
        $event->divisions()->sync($request->input('division_ids', []));

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi notifikasi berhasil dibuat.',
        ]);
    }

    public function update(Request $request, NotificationEvent $notificationEvent)
    {
        $validated = $this->validateRequest($request, $notificationEvent->id);
        $validated['is_active'] = $request->boolean('is_active');

        $notificationEvent->update($validated);
        $notificationEvent->divisions()->sync($request->input('division_ids', []));

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi notifikasi berhasil diperbarui.',
        ]);
    }

    public function destroy(NotificationEvent $notificationEvent)
    {
        $notificationEvent->delete();

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi notifikasi berhasil dihapus.',
        ]);
    }

    private function validateRequest(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'event_key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('notification_events', 'event_key')->ignore($ignoreId),
            ],
            'event_name' => 'required|string|max:255',
            'module' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'source_division_id' => 'nullable|exists:m_division,id',
            'division_ids' => 'array',
            'division_ids.*' => 'exists:m_division,id',
        ], [
            'event_key.required' => 'Kode event wajib diisi.',
            'event_key.unique' => 'Kode event sudah digunakan.',
            'event_name.required' => 'Nama notifikasi wajib diisi.',
            'source_division_id.exists' => 'Divisi sumber tidak valid.',
            'division_ids.*.exists' => 'Divisi penerima tidak valid.',
        ]);
    }
}
