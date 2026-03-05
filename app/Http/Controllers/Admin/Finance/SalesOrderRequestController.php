<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\SalesOrderRequest;
use App\Models\SalesOrder;
use App\Models\MasterData\Attribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesOrderRequestController extends Controller
{
    /**
     * Store a new request (edit or cancel)
     */
    public function storeRequest(Request $request)
    {
        $request->validate([
            'sales_order_id' => 'required|exists:t_sales_orders,id',
            'type' => 'required|in:edit,cancel',
            'reason' => 'required|string',
        ]);

        $so = SalesOrder::findOrFail($request->sales_order_id);

        // Check if there's already an active request
        if ($so->activeRequest) {
            return response()->json(['error' => 'Sales Order already has an active request.'], 400);
        }

        // Get request type attribute
        $typeCode = $request->type == 'edit' ? 'REQ_TYPE_EDIT' : 'REQ_TYPE_CANCEL';
        $typeAttr = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'TYP_REQUEST');
        })->where('code', $typeCode)->first();

        if (!$typeAttr) {
            return response()->json(['error' => 'Request type not found. Please run seeders.'], 500);
        }

        // Get pending status attribute
        $statusPending = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_PENDING')->first();

        if (!$statusPending) {
            return response()->json(['error' => 'Request status not found. Please run seeders.'], 500);
        }

        DB::beginTransaction();
        try {
            // Create new request
            $newRequest = SalesOrderRequest::create([
                'sales_order_id' => $request->sales_order_id,
                'request_type' => $typeAttr->id,
                'reason' => $request->reason,
                'request_status' => $statusPending->id,
                'requested_by' => Auth::id(),
            ]);

            // Update sales order with active request
            $so->update([
                'active_request_id' => $newRequest->id,
                'is_locked' => true
            ]);

            DB::commit();
            return response()->json(['success' => 'Request submitted successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error submitting request: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Approve a request (Finance/Manager)
     */
    public function approve($id)
    {
        if (!Auth::user()->can('approve sales order requests')) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $so = SalesOrder::findOrFail($id);

        if (!$so->activeRequest) {
            return redirect()->back()->with('error', 'No active request to approve.');
        }

        $req = $so->activeRequest;
        
        // Get approved status
        $statusApproved = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_APPROVED')->first();

        if (!$statusApproved) {
            return redirect()->back()->with('error', 'Approved status not found.');
        }

        DB::beginTransaction();
        try {
            // Update request status
            $req->update([
                'request_status' => $statusApproved->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $updateData = [
                'is_locked' => false,
                'active_request_id' => null
            ];

            // If edit request, change status to draft
            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_EDIT') {
                $statusDraft = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'DRAFT_SO')->first();

                if ($statusDraft) {
                    $updateData['status_order_id'] = $statusDraft->id;
                }
            }

            // If cancel request, change status to cancelled
            if ($req->typeAttribute && $req->typeAttribute->code == 'REQ_TYPE_CANCEL') {
                $statusCancelled = Attribute::whereHas('group', function ($q) {
                    $q->where('code', 'STS_ORDER');
                })->where('code', 'CANCELED_SO')->first();

                if ($statusCancelled) {
                    $updateData['status_order_id'] = $statusCancelled->id;
                }
            }

            $so->update($updateData);

            DB::commit();
            return redirect()->back()->with('success', 'Request approved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error approving request: ' . $e->getMessage());
        }
    }

    /**
     * Reject a request (Finance/Manager)
     */
    public function reject($id)
    {
        if (!Auth::user()->can('approve sales order requests')) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $so = SalesOrder::findOrFail($id);

        if (!$so->activeRequest) {
            return redirect()->back()->with('error', 'No active request to reject.');
        }

        $req = $so->activeRequest;
        
        // Get rejected status
        $statusRejected = Attribute::whereHas('group', function ($q) {
            $q->where('code', 'STS_REQUEST');
        })->where('code', 'REQ_REJECTED')->first();

        if (!$statusRejected) {
            return redirect()->back()->with('error', 'Rejected status not found.');
        }

        DB::beginTransaction();
        try {
            // Update request status
            $req->update([
                'request_status' => $statusRejected->id,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            // Unlock sales order and remove active request
            $so->update([
                'is_locked' => false,
                'active_request_id' => null
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'Request rejected. Sales Order status remains unchanged.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error rejecting request: ' . $e->getMessage());
        }
    }
}
