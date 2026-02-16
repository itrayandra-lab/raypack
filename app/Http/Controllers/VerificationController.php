<?php

namespace App\Http\Controllers;

use App\Models\ProductApprovalSignoff;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function verify(Request $request, $code = null)
    {
        $verificationCode = $code ?? $request->input('code');
        $signoff = null;
        $isValid = false;

        if ($verificationCode) {
            $signoff = ProductApprovalSignoff::where('verification_code', $verificationCode)
                ->where('sign_status', 'approved')
                ->with(['productApproval.formula', 'signedBy'])
                ->first();

            $isValid = $signoff !== null;
        }

        return view('verification.index', compact('verificationCode', 'signoff', 'isValid'));
    }
}
