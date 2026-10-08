<?php

namespace App\Http\Controllers\Admin\PreDevelopment;

use App\Http\Controllers\Controller;
use App\Models\ChatActionRequest;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Division;
use App\Models\Formula;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\Notification;
use App\Models\PrototypeRequest;
use App\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class PrototypeRequestController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view prototype requests'), 403);

        if ($request->ajax()) {
            $query = PrototypeRequest::with(['satuan', 'creator'])
                ->withCount(['chatActionRequests as rnd_count' => function ($q) {
                    $q->where('action_type', 'prototype_rnd_confirmation');
                }])
                ->orderBy('created_at', 'desc');

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $query->where('status', $request->status_filter);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    if ($request->filled('search.value')) {
                        $search = $request->input('search.value');
                        $q->where(function ($sub) use ($search) {
                            $sub->where('no_request', 'like', "%{$search}%")
                                ->orWhere('no_formulasi', 'like', "%{$search}%")
                                ->orWhere('nama_produk', 'like', "%{$search}%")
                                ->orWhere('keterangan', 'like', "%{$search}%")
                                ->orWhere('kemasan', 'like', "%{$search}%")
                                ->orWhere('status', 'like', "%{$search}%")
                                ->orWhere('netto', 'like', "%{$search}%")
                                ->orWhere('quantity', 'like', "%{$search}%")
                                ->orWhereHas('satuan', function ($ss) use ($search) {
                                    $ss->where('symbol', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%");
                                })
                                ->orWhereHas('creator', function ($cc) use ($search) {
                                    $cc->where('name', 'like', "%{$search}%");
                                });
                        });
                    }
                })
                ->addColumn('info_prototype', function ($row) {
                    $html  = '<div style="font-weight:600;">' . e($row->no_request) . '</div>';
                    $html .= '<div><small class="text-muted">Formulasi: ' . e($row->no_formulasi ?: '-') . '</small></div>';
                    $html .= '<div><strong>' . e($row->nama_produk ?: '-') . '</strong></div>';
                    return $html;
                })
                ->addColumn('netto_satuan', fn($row) => number_format($row->netto, 0, ',', '.') . ' ' . ($row->satuan ? $row->satuan->symbol : ''))
                ->addColumn('quantity_fmt', fn($row) => number_format($row->quantity, 0, ',', '.'))
                ->addColumn('created_date', fn($row) => ($row->creator ? $row->creator->name : '-') . '<br><small class="text-muted">pada tanggal ' . $row->created_at->format('d/m/Y H:i') . '</small>')
                ->addColumn('keterangan', function ($row) {
                    $plain = trim((string) ($row->keterangan ?? ''));
                    if ($plain === '') return '-';
                    $full  = e($plain);
                    $short = e(\Illuminate\Support\Str::limit($plain, 80));
                    if (mb_strlen($plain) <= 80) {
                        return '<span style="white-space:pre-wrap;">' . $full . '</span>';
                    }
                    return '<div class="ket-wrap" style="white-space:pre-wrap; max-width:260px;">'
                        . '<span class="ket-short">' . $short . '</span>'
                        . '<span class="ket-full" style="display:none;">' . $full . '</span>'
                        . ' <a href="javascript:void(0)" class="ket-toggle">read more</a>'
                        . '</div>';
                })
                ->addColumn('status_badge', function ($row) {
                    $map   = \App\Models\PrototypeRequest::$statusMap;
                    $entry = $map[$row->status] ?? ['label' => $row->status, 'color' => 'default'];
                    return '<span class="badge badge-' . $entry['color'] . '">' . $entry['label'] . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $show = route('prototype-requests.show', $row->id);
                    $edit = route('prototype-requests.edit', $row->id);
                    $count = (int) ($row->rnd_count ?? 0);
                    $badge = $count > 0
                        ? ' <span class="badge badge-warning rnd-count-badge" style="margin-left:4px;">' . $count . '</span>'
                        : '';
                    return '
                        <a href="' . $show . '" class="btn btn-xs btn-info" title="Lihat Detail"><i class="fa fa-eye"></i></a>
                        <a href="' . $edit . '" class="btn btn-xs btn-warning" title="Edit"><i class="fa fa-edit"></i></a>
                        <button type="button" class="btn btn-xs btn-primary btn-konfirmasi-rnd" title="Konfirmasi RND"
                            data-id="' . $row->id . '"
                            data-no-request="' . e($row->no_request) . '"
                            data-no-formulasi="' . e($row->no_formulasi) . '"
                            data-produk="' . e($row->nama_produk ?? '-') . '">
                            <i class="fa fa-comments"></i> Konfirmasi RND' . $badge . '
                        </button>
                    ';
                })
                ->rawColumns(['status_badge', 'action', 'keterangan', 'info_prototype', 'created_date'])
                ->make(true);
        }

        $statusCounts = PrototypeRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalCount = PrototypeRequest::count();

        $page = 'Permintaan Prototype';
        return view('pages.admin.pre_development.prototype_request.index', compact('page', 'statusCounts', 'totalCount'));
    }

    public function getStatusCounts()
    {
        $counts     = PrototypeRequest::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
        $total      = PrototypeRequest::count();

        return response()->json(['counts' => $counts, 'total' => $total]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create prototype requests'), 403);

        $page     = 'Buat Permintaan Prototype';
        $uoms     = Uom::orderBy('name')->get();
        $formulas = $this->getFormulasForActiveCompany();

        return view('pages.admin.pre_development.prototype_request.create', compact('page', 'uoms', 'formulas'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create prototype requests'), 403);

        $request->validate([
            'no_formulasi' => 'required|string|max:100',
            'netto'        => 'required|numeric|min:0',
            'satuan_id'    => 'required|exists:m_uom,id',
            'quantity'     => 'required|numeric|min:0',
            'kemasan'      => 'nullable|string|max:255',
            'keterangan'   => 'nullable|string',
        ]);

        $data                = $request->only(['no_formulasi', 'nama_produk', 'netto', 'satuan_id', 'quantity', 'kemasan', 'keterangan']);
        $data['no_request']  = PrototypeRequest::generateRequestNumber();
        $data['status']      = 'new';
        $data['created_by']  = Auth::id();

        $prototype = PrototypeRequest::create($data);

        $rndDivision = Division::where('code_div', 'RND')->first();
        if ($rndDivision) {
            Notification::create([
                'title'          => 'Permintaan Prototype Baru',
                'message'        => Auth::user()->name . ' membuat permintaan prototype baru: ' . $data['no_request']
                    . ' (' . ($data['no_formulasi'] ?? '-') . ') - ' . ($data['nama_produk'] ?? '-'),
                'type'           => 'info',
                'redirect_url'   => route('prototype-requests.show', $prototype->id),
                'from_user_id'   => Auth::id(),
                'to_user_id'     => null,
                'to_division_id' => $rndDivision->id,
            ]);
        }

        return redirect()->route('prototype-requests.index')
            ->with('success', 'Permintaan Prototype berhasil dibuat.');
    }

    public function show(PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('view prototype requests'), 403);

        $prototypeRequest->load(['satuan', 'creator']);
        $page = 'Detail Permintaan Prototype';
        return view('pages.admin.pre_development.prototype_request.show', compact('page', 'prototypeRequest'));
    }

    public function edit(PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('edit prototype requests'), 403);

        $page     = 'Edit Permintaan Prototype';
        $uoms     = Uom::orderBy('name')->get();
        $formulas = $this->getFormulasForActiveCompany();

        return view('pages.admin.pre_development.prototype_request.edit', compact('page', 'uoms', 'prototypeRequest', 'formulas'));
    }

    public function update(Request $request, PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('edit prototype requests'), 403);

        $request->validate([
            'no_formulasi' => 'required|string|max:100',
            'netto'        => 'required|numeric|min:0',
            'satuan_id'    => 'required|exists:m_uom,id',
            'quantity'     => 'required|numeric|min:0',
            'kemasan'      => 'nullable|string|max:255',
            'keterangan'   => 'nullable|string',
        ]);

        $data               = $request->only(['no_formulasi', 'nama_produk', 'netto', 'satuan_id', 'quantity', 'kemasan', 'keterangan']);
        $data['updated_by'] = Auth::id();

        $prototypeRequest->update($data);

        return redirect()->route('prototype-requests.show', $prototypeRequest->id)
            ->with('success', 'Permintaan Prototype berhasil diperbarui.');
    }

    public function destroy(PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('delete prototype requests'), 403);

        $prototypeRequest->delete();

        return redirect()->route('prototype-requests.index')
            ->with('success', 'Permintaan Prototype berhasil dihapus.');
    }

    public function updateStatus(Request $request, PrototypeRequest $prototypeRequest)
    {
        abort_unless(auth()->user()->can('review prototype requests'), 403);

        $request->validate([
            'status'      => 'required|in:process,approved,rejected,done,sent',
            'review_note' => 'nullable|string|max:1000',
        ]);

        $prototypeRequest->update([
            'status'      => $request->status,
            'review_note' => $request->review_note,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'updated_by'  => Auth::id(),
        ]);

        $statusLabel = PrototypeRequest::$statusMap[$request->status]['label'] ?? $request->status;
        Notification::create([
            'title'          => 'Status Permintaan Prototype Diperbarui',
            'message'        => 'Permintaan ' . $prototypeRequest->no_request . ' sekarang berstatus: ' . $statusLabel
                . ($request->filled('review_note') ? "\nCatatan: " . $request->review_note : ''),
            'type'           => $request->status === 'rejected' ? 'danger' : 'info',
            'redirect_url'   => route('prototype-requests.show', $prototypeRequest->id),
            'from_user_id'   => Auth::id(),
            'to_user_id'     => $prototypeRequest->created_by,
            'to_division_id' => null,
        ]);

        return redirect()->route('prototype-requests.show', $prototypeRequest->id)
            ->with('success', 'Status berhasil diperbarui.');
    }

    public function sendRndConfirmation(Request $request)
    {
        abort_unless(auth()->user()->can('view prototype requests'), 403);

        $request->validate([
            'receiver_id'  => 'required|exists:users,id',
            'prototype_id' => 'required|integer|exists:t_prototype_request,id',
            'notes'        => 'required|string|max:2000',
        ]);

        $myId       = Auth::id();
        $receiverId = (int)$request->receiver_id;
        $prototype  = PrototypeRequest::findOrFail((int)$request->prototype_id);

        $contextType = PrototypeRequest::class;
        $contextId   = $prototype->id;

        // Cari percakapan 2 user yang sudah ada, jika belum ada buat baru
        $myConvIds = ConversationParticipant::where('participant_type', 'user')
            ->where('participant_id', $myId)
            ->pluck('conversation_id');

        $receiverConvIds = ConversationParticipant::where('participant_type', 'user')
            ->where('participant_id', $receiverId)
            ->pluck('conversation_id');

        $commonIds = array_intersect($myConvIds->toArray(), $receiverConvIds->toArray());

        $conv = Conversation::whereIn('id', $commonIds)
            ->whereNull('context_type')
            ->first();

        if (!$conv) {
            $conv = Conversation::create([
                'type'       => 'direct',
                'created_by' => $myId,
            ]);

            ConversationParticipant::insert([
                ['conversation_id' => $conv->id, 'participant_type' => 'user', 'participant_id' => $myId, 'role' => 'member', 'joined_at' => now()],
                ['conversation_id' => $conv->id, 'participant_type' => 'user', 'participant_id' => $receiverId, 'role' => 'member', 'joined_at' => now()],
            ]);
        }

        $payload = [
            'notes'           => $request->notes,
            'prototype_id'    => $contextId,
            'no_formulasi'    => $prototype->no_formulasi,
            'nama_produk'     => $prototype->nama_produk ?? '-',
            'redirect_target' => route('prototype-requests.show', $contextId),
        ];

        // Batalkan permintaan pending lama untuk prototype yang sama
        ChatActionRequest::where('context_type', $contextType)
            ->where('context_id', $contextId)
            ->where('action_type', 'prototype_rnd_confirmation')
            ->where('status', 'pending')
            ->update(['status' => 'cancelled', 'resolved_at' => now()]);

        $action = ChatActionRequest::create([
            'conversation_id' => $conv->id,
            'context_type'    => $contextType,
            'context_id'      => $contextId,
            'action_type'     => 'prototype_rnd_confirmation',
            'status'          => 'pending',
            'payload'         => $payload,
            'requested_by'    => $myId,
        ]);

        $body = "🧾 *Konfirmasi Permintaan Prototype*\n\n"
              . $request->notes;

        $message = Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $myId,
            'body'            => $body,
            'type'            => 'text',
        ]);

        $action->update(['message_id' => $message->id]);

        MessageRead::firstOrCreate(
            ['message_id' => $message->id, 'user_id' => $myId],
            ['read_at' => now()]
        );

        $conv->touch();

        $actionData = [
            'action_request' => [
                'id'             => $action->id,
                'action_type'    => $action->action_type,
                'status'         => $action->status,
                'payload'        => $action->payload,
                'requested_by'   => $action->requested_by,
                'requester_name' => Auth::user()->name,
                'can_resolve'    => false,
                'buttons'        => [],
            ],
        ];

        try {
            broadcast(new \App\Events\MessageSentBroadcast($message, $actionData));
        } catch (\Throwable $e) {
            \Log::warning('Broadcast message skipped: ' . $e->getMessage());
        }

        Notification::create([
            'title'         => 'Konfirmasi Permintaan Prototype',
            'message'       => Auth::user()->name . ': ' . Str::limit($request->notes, 100),
            'type'          => 'info',
            'redirect_url'  => route('discussion.index', ['conv' => $conv->id]),
            'from_user_id'  => Auth::id(),
            'to_user_id'    => $receiverId,
        ]);

        return response()->json([
            'success'         => true,
            'conversation_id' => $conv->id,
            'message'         => 'Konfirmasi berhasil dikirim ke RND.',
        ]);
    }

    public function rndHistory(Request $request)
    {
        abort_unless(auth()->user()->can('view prototype requests'), 403);

        $request->validate([
            'prototype_id' => 'required|integer|exists:t_prototype_request,id',
        ]);

        $actions = ChatActionRequest::with(['requester:id,name', 'resolver:id,name'])
            ->where('context_type', PrototypeRequest::class)
            ->where('context_id', (int) $request->prototype_id)
            ->where('action_type', 'prototype_rnd_confirmation')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($a) {
                $payload = $a->payload ?? [];
                $responseMap = [
                    'sudah'       => ['label' => '✅ Sudah',       'color' => 'success'],
                    'progress'    => ['label' => '⏳ Progress',    'color' => 'warning'],
                    'belum'       => ['label' => '❌ Belum',       'color' => 'danger'],
                    'available'   => ['label' => '✅ Ada',         'color' => 'success'],
                    'unavailable' => ['label' => '❌ Tidak Ada',   'color' => 'danger'],
                ];
                $resp = $payload['response'] ?? null;
                $responseInfo = $resp ? ($responseMap[$resp] ?? ['label' => ucfirst($resp), 'color' => 'default']) : null;

                return [
                    'id'             => $a->id,
                    'status'         => $a->status,
                    'notes'          => $payload['notes'] ?? null,
                    'keterangan'     => $payload['keterangan'] ?? null,
                    'response'       => $resp,
                    'response_label' => $responseInfo['label'] ?? null,
                    'response_color' => $responseInfo['color'] ?? null,
                    'requester_name' => $a->requester?->name ?? '-',
                    'resolver_name'  => $a->resolver?->name ?? null,
                    'created_at'     => $a->created_at?->format('d/m/Y H:i'),
                    'resolved_at'    => $a->resolved_at?->format('d/m/Y H:i'),
                    'conversation_id'=> $a->conversation_id,
                ];
            });

        return response()->json(['success' => true, 'data' => $actions]);
    }

    private function getFormulasForActiveCompany()
    {
        $user            = Auth::user();
        $activeCompanyId = session('active_company_id') ?: $user->getActiveCompanyId();

        $query = Formula::select('id', 'formula_no', 'product_name', 'sales_id', 'status')
            ->orderBy('formula_no');

        if ($activeCompanyId && $activeCompanyId !== 'all') {
            $query->where('sales_id', $activeCompanyId);
        } else {
            // jika 'all', batasi ke company yang dimiliki user (kecuali Super Admin / IT Raycorp)
            if (!$user->hasRole(['Super Admin', 'IT Raycorp'])) {
                $companyIds = $user->companies()->pluck('id')->toArray();
                if (!empty($companyIds)) {
                    $query->whereIn('sales_id', $companyIds);
                }
            }
        }

        return $query->get();
    }
}
