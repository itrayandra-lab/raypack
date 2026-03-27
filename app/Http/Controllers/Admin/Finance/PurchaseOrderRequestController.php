<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrderRequest;
use App\Models\PurchaseOrder;
use App\Models\MasterData\Attribute;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseOrderRequestController extends Controller
{
    public function storeRequest(Request $request)
    {
        $request->validate([
            'purchase_order_id' => 'required|exists:t_purchase_orders,id',
            'type' => 'required|in:edit,cancel',
            'reason' => 'required|string',
        ]);

        $po = PurchaseOrder::findOrFail($request->purchase_order_id);

        if ($po->activeRequest) {
            return response()->json(['error' => 'Purchase Order already has an active request.'], 400);
        }

        $typeCode = $request->type == 'edit' ? 'REQ_TYPE_EDIT' : 'REQ_TYPE_CANCEL';
        $typeAttr = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'TYP_REQUEST');
        })->where('code', $typeCode)->first();

        if (!$typeAttr) {
            return response()->json(['error' => 'Request type not found.'], 500);
        }

        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_PENDING')->first();

        if (!$statusPending) {
            return response()->json(['error' => 'Request status not found.'], 500);
        }

        DB::beginTransaction();
        try {
            $newRequest = PurchaseOrderRequest::create([
                'purchase_order_id' => $request->purchase_order_id,
                'request_type' => $typeAttr->id,
                'reason' => $request->reason,
                'request_status' => $statusPending->id,
                'requested_by' => Auth::id(),
            ]);

            $po->update([
                'active_request_id' => $newRequest->id,
                'is_locked' => true
            ]);

            // Send notification to Finance users
            $financeUsers = User::permission('approve purchase order requests')->get();
            $requestTypeName = $request->type == 'edit' ? 'Edit' : 'Cancel';
            $poType = $po->type == 'in' ? 'Internal' : 'External';
            
            foreach ($financeUsers as $financeUser) {
                Notification::create([
                    'title' => "Pengajuan {$requestTypeName} PO {$poType}",
                    'message' => Auth::user()->name . " mengajukan {$requestTypeName} PO {$poType} #{$po->po_number}. Alasan: {$request->reason}",
                    'type' => 'warning',
                    'redirect_url' => route('purchase-orders-' . $po->type . '.show', $po->id),
                    'from_user_id' => Auth::id(),
                    'to_user_id' => $financeUser->id,
                ]);
            }

            DB::commit();
            return response()->json(['success' => 'Request submitted successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function approve($id)
    {
        if (!Auth::user()->can('approve purchase orders in') && !Auth::user()->can('approve purchase orders out')) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $po = PurchaseOrder::findOrFail($id);

        if (!$po->activeRequest) {
            return redirect()->back()->with('error', 'No active request found.');
        }

        $req = $po->activeRequest;
        
        $statusApproved = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_APPROVED')->first();

        if (!$statusApproved) {
            return redirect()->back()->with('error', 'Approved status not found.');
        }

        DB::beginTransaction();
        try {
            $req->update([
                'request_status' => $statusApproved->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $updateData = [
                'is_locked' => false,
                'active_request_id' => null
            ];

            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_EDIT') {
                $statusDraft = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'DRAFT_PO')->first();

                if ($statusDraft) {
                    $updateData['status_order_id'] = $statusDraft->id;
                }
            }

            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_CANCEL') {
                $statusCancelled = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'CANCELED_PO')->first();

                if ($statusCancelled) {
                    $updateData['status_order_id'] = $statusCancelled->id;
                }
            }

            $po->update($updateData);

            DB::commit();
            return redirect()->back()->with('success', 'Request approved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function reject($id)
    {
        if (!Auth::user()->can('approve purchase orders in') && !Auth::user()->can('approve purchase orders out')) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $po = PurchaseOrder::findOrFail($id);

        if (!$po->activeRequest) {
            return redirect()->back()->with('error', 'No active request found.');
        }

        $req = $po->activeRequest;
        
        $statusRejected = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_REJECTED')->first();

        if (!$statusRejected) {
            return redirect()->back()->with('error', 'Rejected status not found.');
        }

        DB::beginTransaction();
        try {
            $req->update([
                'request_status' => $statusRejected->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $po->update([
                'is_locked' => false,
                'active_request_id' => null
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'Request rejected.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function approveFinance($id)
    {
        if (!Auth::user()->can('approve purchase order requests')) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $po = PurchaseOrder::findOrFail($id);

        if (!$po->activeRequest) {
            return redirect()->back()->with('error', 'No active request found.');
        }

        $req = $po->activeRequest;
        
        $statusApproved = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_APPROVED')->first();

        if (!$statusApproved) {
            return redirect()->back()->with('error', 'Approved status not found.');
        }

        DB::beginTransaction();
        try {
            $req->update([
                'request_status' => $statusApproved->id,
                'approved_by_finance' => Auth::id(),
                'approved_at_finance' => now(),
            ]);

            $updateData = [
                'is_locked' => false,
                'active_request_id' => null
            ];

            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_EDIT') {
                $statusDraft = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'DRAFT_PO')->first();

                if ($statusDraft) {
                    $updateData['status_order_id'] = $statusDraft->id;
                }
            }

            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_CANCEL') {
                $statusCancelled = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'CANCELED_PO')->first();

                if ($statusCancelled) {
                    $updateData['status_order_id'] = $statusCancelled->id;
                }
            }

            $po->update($updateData);

            // Send notification to requester
            $requestTypeName = ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_EDIT') ? 'Edit' : 'Cancel';
            $poType = $po->type == 'in' ? 'Internal' : 'External';
            
            Notification::create([
                'title' => "Pengajuan {$requestTypeName} PO Disetujui",
                'message' => "Pengajuan {$requestTypeName} Anda untuk PO {$poType} #{$po->po_number} telah disetujui oleh " . Auth::user()->name,
                'type' => 'success',
                'redirect_url' => route('purchase-orders-' . $po->type . '.show', $po->id),
                'from_user_id' => Auth::id(),
                'to_user_id' => $req->requested_by,
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'Request approved by Finance successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function rejectFinance($id)
    {
        if (!Auth::user()->can('approve purchase order requests')) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $po = PurchaseOrder::findOrFail($id);

        if (!$po->activeRequest) {
            return redirect()->back()->with('error', 'No active request found.');
        }

        $req = $po->activeRequest;
        
        $statusRejected = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_REJECTED')->first();

        if (!$statusRejected) {
            return redirect()->back()->with('error', 'Rejected status not found.');
        }

        DB::beginTransaction();
        try {
            $req->update([
                'request_status' => $statusRejected->id,
                'approved_by_finance' => Auth::id(),
                'approved_at_finance' => now(),
            ]);

            $po->update([
                'is_locked' => false,
                'active_request_id' => null
            ]);

            // Send notification to requester
            $requestTypeName = ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_EDIT') ? 'Edit' : 'Cancel';
            $poType = $po->type == 'in' ? 'Internal' : 'External';
            
            Notification::create([
                'title' => "Pengajuan {$requestTypeName} PO Ditolak",
                'message' => "Pengajuan {$requestTypeName} Anda untuk PO {$poType} #{$po->po_number} telah ditolak oleh " . Auth::user()->name,
                'type' => 'danger',
                'redirect_url' => route('purchase-orders-' . $po->type . '.show', $po->id),
                'from_user_id' => Auth::id(),
                'to_user_id' => $req->requested_by,
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'Request rejected by Finance.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}