<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\PoSignoff;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PoSignoffController extends Controller
{
    public function sign(Request $request, $poId, $signoffId)
    {
        $signoff = PoSignoff::where('purchase_order_id', $poId)
            ->when($signoffId != 0, fn($q) => $q->where('id', $signoffId))
            ->when($signoffId == 0, fn($q) => $q->where('role', auth()->user()->division_name ?? 'Finance'))
            ->firstOrFail();

        if ($signoff->sign_status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Sudah ditandatangani sebelumnya'], 400);
        }

        $request->validate([
            'action'        => 'required|in:approve,reject',
            'note'          => 'nullable|string|max:1000',
            'customer_name' => 'nullable|string|max:255',
        ]);

        if ($request->action === 'approve') {
            if ($signoff->role === 'customer' && $request->customer_name) {
                $signoff->signAsCustomer($request->customer_name, $request->note);
            } else {
                $signoff->sign(auth()->id(), $request->note);
            }
            return response()->json([
                'success'           => true,
                'message'           => 'Berhasil ditandatangani',
                'verification_code' => $signoff->verification_code,
            ]);
        }

        if (!$request->note) {
            return response()->json(['success' => false, 'message' => 'Catatan penolakan harus diisi'], 400);
        }

        $signoff->reject($request->note);
        return response()->json(['success' => true, 'message' => 'Berhasil ditolak']);
    }

    public function generateCustomerLink($poId)
    {
        $po = PurchaseOrder::findOrFail($poId);

        $signoff = PoSignoff::firstOrCreate(
            ['purchase_order_id' => $poId, 'role' => 'customer'],
            ['sign_status' => 'pending', 'order' => 99]
        );

        if (!$signoff->verification_code) {
            $signoff->update(['verification_code' => Str::random(32)]);
        }

        $link = route('public.po.customer-sign', [
            'po'    => $poId,
            'token' => $signoff->verification_code,
        ]);

        return response()->json(['success' => true, 'link' => $link]);
    }

    public function customerSignPage($poId, $token)
    {
        $po      = PurchaseOrder::with(['customer', 'supplier', 'items.product', 'items.uom'])->findOrFail($poId);
        $signoff = PoSignoff::where('purchase_order_id', $poId)
            ->where('role', 'customer')
            ->where('verification_code', $token)
            ->firstOrFail();

        if ($signoff->sign_status !== 'pending') {
            return view('pages.public.po_already_signed', compact('po', 'signoff'));
        }

        return view('pages.public.po_customer_sign', compact('po', 'signoff', 'token'));
    }

    public function customerSignSubmit(Request $request, $poId, $token)
    {
        $signoff = PoSignoff::where('purchase_order_id', $poId)
            ->where('role', 'customer')
            ->where('verification_code', $token)
            ->firstOrFail();

        if ($signoff->sign_status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Sudah ditandatangani sebelumnya'], 400);
        }

        $request->validate([
            'action'        => 'required|in:approve,reject',
            'customer_name' => 'required_if:action,approve|string|max:255',
            'note'          => 'nullable|string|max:1000',
        ]);

        if ($request->action === 'approve') {
            $signoff->signAsCustomer($request->customer_name, $request->note);
            return response()->json([
                'success'           => true,
                'message'           => 'Berhasil ditandatangani',
                'verification_code' => $signoff->verification_code,
            ]);
        }

        if (!$request->note) {
            return response()->json(['success' => false, 'message' => 'Catatan penolakan harus diisi'], 400);
        }

        $signoff->reject($request->note);
        return response()->json(['success' => true, 'message' => 'PO berhasil ditolak']);
    }
}
