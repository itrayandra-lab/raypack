<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ProductApprovalSignoff;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function verify(Request $request, $code = null)
    {
        $verificationCode = $code ?? $request->input('code');
        $signoff  = null;
        $invoice  = null;
        $isValid  = false;
        $type     = null;

        if ($verificationCode) {
            // Cek product approval signoff
            $signoff = ProductApprovalSignoff::where('verification_code', $verificationCode)
                ->where('sign_status', 'approved')
                ->with(['productApproval.formula', 'signedBy'])
                ->first();

            if ($signoff) {
                $isValid = true;
                $type    = 'product_approval';
            } else {
                // Cek invoice sign token
                $invoice = Invoice::where('sign_token', $verificationCode)
                    ->with(['po.supplier', 'company'])
                    ->first();

                if ($invoice && $invoice->signed_at) {
                    $isValid = true;
                    $type    = 'invoice';
                }
            }
        }

        return view('verification.index', compact('verificationCode', 'signoff', 'invoice', 'isValid', 'type'));
    }
}
