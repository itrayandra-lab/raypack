<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PoChangeRequest;
use App\Models\PoChangeRequestDetail;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PoChangeRequestController extends Controller
{
    /**
     * POST /portal/po-change-requests
     * User submit perubahan header dan/atau item.
     *
     * Payload:
     * {
     *   purchase_order_id: 13,
     *   header: { po_date: "2026-04-10", customer_id: 5 },   // optional
     *   items: {                                               // optional
     *     "42": { formula_id: 7, qty: 10 },
     *     "43": { price_per_qty: 150000 }
     *   }
     * }
     */
    public function store(Request $request)
    {
        $request->validate([
            'purchase_order_id' => 'required|exists:t_purchase_orders,id',
            'header'            => 'nullable|array',
            'items'             => 'nullable|array',
        ]);

        $po = PurchaseOrder::with(['items', 'statusOrder'])->findOrFail($request->purchase_order_id);

        $headerData = $request->input('header', []);
        $itemsData  = $request->input('items', []);

        if (empty($headerData) && empty($itemsData)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada perubahan yang diajukan.'], 422);
        }

        // Tentukan scope
        $scope = 'header';
        if (!empty($headerData) && !empty($itemsData)) $scope = 'mixed';
        elseif (!empty($itemsData)) $scope = 'item';

        DB::beginTransaction();
        try {
            $changeRequest = PoChangeRequest::create([
                'purchase_order_id'  => $po->id,
                'scope'              => $scope,
                'status'             => 'pending',
                'status_before_lock' => $po->status_order_id,
                'requested_by'       => Auth::id(),
            ]);

            // Diff header
            foreach ($headerData as $field => $newVal) {
                $oldVal = $po->$field;
                if ((string)$oldVal !== (string)$newVal) {
                    PoChangeRequestDetail::create([
                        'change_request_id' => $changeRequest->id,
                        'scope'             => 'header',
                        'field_name'        => $field,
                        'model_class'       => PurchaseOrder::class,
                        'old_value'         => $oldVal,
                        'new_value'         => $newVal,
                    ]);
                }
            }

            // Diff items
            foreach ($itemsData as $itemId => $fields) {
                $item = PurchaseOrderItem::find($itemId);
                if (!$item || $item->purchase_orders_id != $po->id) continue;

                foreach ($fields as $field => $newVal) {
                    $oldVal = $item->$field;
                    if ((string)$oldVal !== (string)$newVal) {
                        PoChangeRequestDetail::create([
                            'change_request_id' => $changeRequest->id,
                            'scope'             => 'item',
                            'item_id'           => $item->id,
                            'field_name'        => $field,
                            'model_class'       => PurchaseOrderItem::class,
                            'old_value'         => $oldVal,
                            'new_value'         => $newVal,
                        ]);
                    }
                }
            }

            // Hapus jika tidak ada detail yang berubah
            if ($changeRequest->details()->count() === 0) {
                $changeRequest->delete();
                DB::commit();
                return response()->json(['success' => false, 'message' => 'Tidak ada perubahan yang terdeteksi.'], 422);
            }

            // Notifikasi ke Finance
            $financeDiv = \App\Models\Division::where('code_div', 'FIN')->first();
            if ($financeDiv) {
                $poType = $po->type === 'out' ? 'Eksternal' : 'Internal';
                Notification::create([
                    'title'          => "Perubahan PO {$poType} #{$po->po_number}",
                    'message'        => Auth::user()->name . " mengajukan perubahan pada PO {$poType} #{$po->po_number} — menunggu persetujuan",
                    'type'           => 'info',
                    'redirect_url'   => route('purchase-orders-' . $po->type . '.show', $po->id),
                    'from_user_id'   => Auth::id(),
                    'to_division_id' => $financeDiv->id,
                ]);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Perubahan berhasil diajukan dan menunggu persetujuan.',
                'change_request_id' => $changeRequest->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /portal/po-change-requests/{id}
     * Detail change request — untuk user melihat status perubahannya.
     */
    public function show($id)
    {
        $cr = PoChangeRequest::with(['details.item', 'requester', 'reviewer', 'purchaseOrder'])
            ->findOrFail($id);

        // Hanya requester atau approver yang boleh lihat
        if ($cr->requested_by !== Auth::id() && !$this->canApproveAny()) {
            abort(403);
        }        return response()->json($this->formatChangeRequest($cr));
    }

    /**
     * GET /portal/po-change-requests?purchase_order_id=13
     * List change requests untuk PO tertentu.
     */
    public function index(Request $request)
    {
        $request->validate(['purchase_order_id' => 'required|exists:t_purchase_orders,id']);

        $po = PurchaseOrder::findOrFail($request->purchase_order_id);

        // Semua user yang bisa lihat PO bisa lihat semua CR — tombol approve dikontrol di blade
        $query = PoChangeRequest::with(['details', 'requester', 'reviewer'])
            ->where('purchase_order_id', $po->id)
            ->orderByDesc('created_at');

        return response()->json($query->get()->map(fn($cr) => $this->formatChangeRequest($cr)));
    }

    /**
     * POST /portal/po-change-requests/{id}/approve
     * Approver menyetujui perubahan → apply ke PO.
     */
    public function approve(Request $request, $id)
    {
        $cr = PoChangeRequest::with('details')->findOrFail($id);

        // Cek permission berdasarkan scope CR
        $this->authorizeApprove($cr);

        $request->validate(['notes' => 'nullable|string|max:500']);

        if (!$cr->isPending()) {
            return response()->json(['success' => false, 'message' => 'Request sudah diproses sebelumnya.'], 422);
        }

        DB::beginTransaction();
        try {
            $cr->update([
                'status'         => 'approved',
                'reviewed_by'    => Auth::id(),
                'reviewed_at'    => now(),
                'reviewer_notes' => $request->notes,
            ]);

            $cr->apply();

            if ($cr->requested_by) {
                $poType = $cr->purchaseOrder?->type ?? 'in';
                Notification::create([
                    'title'        => 'Perubahan PO Disetujui',
                    'message'      => 'Perubahan pada PO #' . $cr->purchaseOrder?->po_number . ' telah disetujui oleh ' . Auth::user()->name,
                    'type'         => 'success',
                    'redirect_url' => route('purchase-orders-' . $poType . '.show', $cr->purchase_order_id),
                    'from_user_id' => Auth::id(),
                    'to_user_id'   => $cr->requested_by,
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Perubahan disetujui dan diterapkan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /portal/po-change-requests/approve-all
     * Approver menyetujui semua pending CR untuk satu PO.
     */
    public function approveAll(Request $request)
    {
        $request->validate([
            'purchase_order_id' => 'required|exists:t_purchase_orders,id',
            'notes'             => 'nullable|string|max:500',
        ]);

        $pendingCRs = PoChangeRequest::with('details')
            ->where('purchase_order_id', $request->purchase_order_id)
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->get();

        if ($pendingCRs->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada perubahan yang menunggu persetujuan.'], 422);
        }

        // Cek permission untuk setiap CR
        foreach ($pendingCRs as $cr) {
            $this->authorizeApprove($cr);
        }

        DB::beginTransaction();
        try {
            foreach ($pendingCRs as $cr) {
                $cr->update([
                    'status'         => 'approved',
                    'reviewed_by'    => Auth::id(),
                    'reviewed_at'    => now(),
                    'reviewer_notes' => $request->notes,
                ]);
                $cr->apply();

                if ($cr->requested_by) {
                    $poType = $cr->purchaseOrder?->type ?? 'in';
                    Notification::create([
                        'title'        => 'Perubahan PO Disetujui',
                        'message'      => 'Perubahan pada PO #' . $cr->purchaseOrder?->po_number . ' telah disetujui oleh ' . Auth::user()->name,
                        'type'         => 'success',
                        'redirect_url' => route('purchase-orders-' . $poType . '.show', $cr->purchase_order_id),
                        'from_user_id' => Auth::id(),
                        'to_user_id'   => $cr->requested_by,
                    ]);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => $pendingCRs->count() . ' perubahan disetujui dan diterapkan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /portal/po-change-requests/{id}/reject
     * Approver menolak → tidak ada yang di-revert.
     */
    public function reject(Request $request, $id)
    {
        $cr = PoChangeRequest::findOrFail($id);

        $this->authorizeApprove($cr);

        $request->validate(['notes' => 'required|string|max:500']);

        if (!$cr->isPending()) {
            return response()->json(['success' => false, 'message' => 'Request sudah diproses sebelumnya.'], 422);
        }

        DB::beginTransaction();
        try {
            $cr->update([
                'status'         => 'rejected',
                'reviewed_by'    => Auth::id(),
                'reviewed_at'    => now(),
                'reviewer_notes' => $request->notes,
            ]);

            $cr->revert();

            if ($cr->requested_by) {
                $poType = $cr->purchaseOrder?->type ?? 'in';
                Notification::create([
                    'title'        => 'Perubahan PO Ditolak',
                    'message'      => 'Perubahan pada PO #' . $cr->purchaseOrder?->po_number . ' ditolak oleh ' . Auth::user()->name . ($request->notes ? ': ' . $request->notes : ''),
                    'type'         => 'error',
                    'redirect_url' => route('purchase-orders-' . $poType . '.show', $cr->purchase_order_id),
                    'from_user_id' => Auth::id(),
                    'to_user_id'   => $cr->requested_by,
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Perubahan ditolak.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Cek permission approve berdasarkan scope CR */
    private function authorizeApprove(PoChangeRequest $cr): void
    {
        $user = Auth::user();
        $scope = $cr->scope; // header, item, mixed

        $canHeader = $user->can('approve po header changes');
        $canItem   = $user->can('approve po item changes');

        $allowed = match($scope) {
            'header' => $canHeader,
            'item'   => $canItem,
            'mixed'  => $canHeader && $canItem,
            default  => false,
        };

        abort_unless($allowed, 403, 'Anda tidak memiliki izin untuk menyetujui perubahan ini.');
    }

    /** Cek apakah user punya salah satu permission approve */
    private function canApproveAny(): bool
    {
        $user = Auth::user();
        return $user->can('approve po header changes') || $user->can('approve po item changes');
    }

    private function formatChangeRequest(PoChangeRequest $cr): array
    {
        $fieldLabels = [
            'po_date'       => 'Tanggal PO',
            'customer_id'   => 'Customer',
            'supplier_id'   => 'Supplier',
            'brand_id'      => 'Brand',
            'po_category'   => 'Kategori',
            'formula_id'    => 'Formulasi',
            'product_id'    => 'Produk',
            'qty'           => 'Qty',
            'price_per_qty' => 'Harga',
            'netto'         => 'Netto',
            'description'   => 'Deskripsi',
            'note'          => 'Keterangan',
        ];

        return [
            'id'             => $cr->id,
            'scope'          => $cr->scope,
            'status'         => $cr->status,
            'requested_by'   => $cr->requester?->name,
            'reviewed_by'    => $cr->reviewer?->name,
            'reviewed_at'    => $cr->reviewed_at?->format('d/m/Y H:i'),
            'reviewer_notes' => $cr->reviewer_notes,
            'created_at'     => $cr->created_at->format('d/m/Y H:i'),
            'details'        => $cr->details->map(function($d) use ($fieldLabels, $cr) {
                $oldVal = $d->old_value;
                $newVal = $d->new_value;

                // Resolve formula_id → formula_no + label produk untuk tampilan
                if ($d->field_name === 'formula_id') {
                    // Cek apakah item yang sama punya perubahan description di CR ini
                    $descDetail = $d->item_id
                        ? $cr->details->first(fn($x) => $x->item_id == $d->item_id && $x->field_name === 'description')
                        : null;

                    if ($oldVal) {
                        $f = \App\Models\Formula::find($oldVal);
                        if ($f) {
                            // old description: pakai description lama dari descDetail jika ada, else product_name
                            $productLabel = $descDetail ? $descDetail->old_value : $f->product_name;
                            $oldVal = $f->formula_no . ($productLabel ? ' — ' . $productLabel : '');
                        }
                    }
                    if ($newVal) {
                        $f = \App\Models\Formula::find($newVal);
                        if ($f) {
                            // new description: pakai description baru dari descDetail jika ada, else product_name
                            $productLabel = $descDetail ? $descDetail->new_value : $f->product_name;
                            $newVal = $f->formula_no . ($productLabel ? ' — ' . $productLabel : '');
                        }
                    }
                }

                // Skip jika old dan new sama setelah resolve (edge case)
                return [
                    'scope'       => $d->scope,
                    'item_id'     => $d->item_id,
                    'group_key'   => $d->group_key,
                    'field_name'  => $d->field_name,
                    'field_label' => $fieldLabels[$d->field_name] ?? $d->field_name,
                    'old_value'   => $oldVal,
                    'new_value'   => $newVal,
                ];
            }),
        ];
    }
}
