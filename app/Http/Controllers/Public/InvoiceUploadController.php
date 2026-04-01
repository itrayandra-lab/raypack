<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoiceUploadController extends Controller
{
    public function show($invoiceId, $token)
    {
        $invoice = Invoice::with(['po.supplier', 'bankAccount.bank', 'company'])
            ->where('id', $invoiceId)
            ->where('upload_token', $token)
            ->firstOrFail();

        if ($invoice->unpaid_balance <= 0) {
            return view('pages.public.invoice_upload_done', compact('invoice'));
        }

        return view('pages.public.invoice_upload', compact('invoice', 'token'));
    }

    public function submit(Request $request, $invoiceId, $token)
    {
        $invoice = Invoice::where('id', $invoiceId)
            ->where('upload_token', $token)
            ->firstOrFail();

        if ($invoice->unpaid_balance <= 0) {
            return response()->json(['success' => false, 'message' => 'Invoice sudah lunas.'], 400);
        }

        $request->validate([
            'amount_paid'   => 'required|numeric|min:1',
            'evidence_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $path = $request->file('evidence_file')->store('payment_evidences', 'public');

        PaymentLog::create([
            'invoice_id'    => $invoice->id,
            'amount_paid'   => $request->amount_paid,
            'evidence_file' => $path,
            'note'          => $request->note ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil dikirim. Tim kami akan memverifikasi segera.',
        ]);
    }
}
