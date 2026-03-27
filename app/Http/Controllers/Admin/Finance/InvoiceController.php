<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PaymentLog;
use App\Models\BankAccount;
use App\Models\MasterData\Attribute;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Invoice::query()
                ->leftJoin('t_purchase_orders', 't_invoices.po_id', '=', 't_purchase_orders.id')
                ->leftJoin('m_supplier', 't_purchase_orders.supplier_id', '=', 'm_supplier.id')
                ->leftJoin('m_company', 't_invoices.company_id', '=', 'm_company.id')
                ->leftJoin('m_bank_account', 't_invoices.bank_account_id', '=', 'm_bank_account.id')
                ->leftJoin('m_bank', 'm_bank_account.bank_id', '=', 'm_bank.id')
                ->select([
                    't_invoices.*',
                    't_purchase_orders.po_number as po_number',
                    't_purchase_orders.po_date as po_date',
                    'm_supplier.supplier_name as supplier_name',
                    'm_company.nama as company_nama',
                    'm_bank.bank_name as bank_name',
                    'm_bank_account.account_number as account_number',
                    DB::raw('(SELECT SUM(subtotal) FROM t_invoice_items WHERE t_invoice_items.invoice_id = t_invoices.id) as subtotal_items'),
                    DB::raw('(SELECT inv2.invoice_no FROM t_invoices inv2 WHERE inv2.po_id = t_invoices.po_id AND inv2.type = "PROFORMA" AND inv2.id != t_invoices.id LIMIT 1) as proforma_invoice_no'),
                ]);

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('col_tanggal', function ($row) {
                    $tgl = $row->created_at ? $row->created_at->format('d/m/Y') : '-';
                    $jatuh = $row->due_date ? \Carbon\Carbon::parse($row->due_date)->format('d/m/Y') : '-';
                    return '<div>' . $tgl . '</div><small class="text-muted">Jatuh: ' . $jatuh . '</small>';
                })
                ->addColumn('col_po', function ($row) {
                    if (!$row->po_number) return '-';
                    $tgl = $row->po_date ? \Carbon\Carbon::parse($row->po_date)->format('d/m/Y') : '-';
                    return '<div><strong>' . $row->po_number . '</strong></div><small class="text-muted">' . $tgl . '</small>';
                })
                ->addColumn('col_supplier', function ($row) {
                    $supplier = $row->supplier_name ?? '-';
                    $bank = $row->bank_name ? $row->bank_name . ' - ' . $row->account_number : '-';
                    return '<div><strong>' . $supplier . '</strong></div><small class="text-muted">' . $bank . '</small>';
                })
                ->addColumn('col_tagihan', function ($row) {
                    $subtotal  = number_format($row->subtotal_items ?? 0, 0, ',', '.');
                    $ppn       = $row->is_ppn ? number_format(($row->grand_total - ($row->subtotal_items ?? 0)), 0, ',', '.') : '-';
                    $grand     = number_format($row->grand_total, 0, ',', '.');
                    $paid      = number_format($row->total_paid, 0, ',', '.');
                    $sisa      = number_format($row->unpaid_balance, 0, ',', '.');
                    $sisaClass = $row->unpaid_balance > 0 ? 'text-danger' : 'text-success';
                    return '
                        <table class="table table-condensed" style="margin:0;font-size:11px;">
                            <tr><td>Subtotal</td><td class="text-right">Rp ' . $subtotal . '</td></tr>
                            <tr><td>PPN</td><td class="text-right">' . ($row->is_ppn ? 'Rp ' . $ppn : '-') . '</td></tr>
                            <tr><td><strong>Grand Total</strong></td><td class="text-right"><strong>Rp ' . $grand . '</strong></td></tr>
                            <tr><td>Dibayar</td><td class="text-right text-success">Rp ' . $paid . '</td></tr>
                            <tr><td>Sisa</td><td class="text-right ' . $sisaClass . '">Rp ' . $sisa . '</td></tr>
                        </table>';
                })
                ->addColumn('col_status', function ($row) {
                    $typeClass = $row->type === 'PROFORMA' ? 'label-info' : 'label-success';
                    $typeLabel = '<span class="label ' . $typeClass . '">' . $row->type . '</span>';

                    if ($row->unpaid_balance <= 0 && $row->grand_total > 0) {
                        $payStatus = '<span class="label label-success">LUNAS</span>';
                    } elseif ($row->total_paid > 0) {
                        $payStatus = '<span class="label label-warning">SEBAGIAN</span>';
                    } else {
                        $payStatus = '<span class="label label-danger">BELUM BAYAR</span>';
                    }

                    $proforma = $row->proforma_invoice_no
                        ? '<div class="mt-1"><small class="text-muted">Proforma: ' . $row->proforma_invoice_no . '</small></div>'
                        : '';

                    return $typeLabel . ' ' . $payStatus . $proforma;
                })
                ->addColumn('action', function ($row) {
                    $actions = '<div class="btn-group">
                        <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                            <i class="fa fa-cog"></i> Aksi <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-right">
                            <li><a href="' . route('invoices.show', $row->id) . '"><i class="fa fa-eye"></i> Detail</a></li>';

                    if ($row->type === 'PROFORMA') {
                        $actions .= '<li><a href="#" class="btn-convert" data-id="' . $row->id . '"><i class="fa fa-refresh"></i> Generate Invoice Final</a></li>';
                    }

                    $actions .= '<li><a href="' . route('invoices.edit', $row->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                    $actions .= '<li class="divider"></li>';
                    $actions .= '<li><a href="#" class="btn-delete" data-id="' . $row->id . '" data-no="' . $row->invoice_no . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    $actions .= '</ul></div>';
                    return $actions;
                })
                ->rawColumns(['col_tanggal', 'col_po', 'col_supplier', 'col_tagihan', 'col_status', 'action'])
                ->make(true);
        }

        $pos = PurchaseOrder::with('supplier')->orderBy('po_number', 'desc')->get();
        $bankAccounts = BankAccount::with('bank')->get();
        $taxes = Attribute::whereHas('group', fn($q) => $q->where('code', 'TAX'))->get();
        if ($taxes->isEmpty()) {
            $taxes = Attribute::where('name', 'like', '%PPN%')->get();
        }
        $defaultTaxId = $taxes->filter(fn($t) => str_contains(strtoupper($t->name), 'PPN'))->first()?->id;

        $page = 'Daftar Invoice';
        return view('pages.admin.finance.invoices.index', compact('page', 'pos', 'bankAccounts', 'taxes', 'defaultTaxId'));
    }

    public function edit($id)
    {
        $invoice = Invoice::with(['items', 'po.supplier', 'bankAccount.bank', 'taxAttribute', 'company'])->findOrFail($id);
        $bankAccounts = BankAccount::with('bank')->get();
        $companies = \App\Models\Company::all();
        $taxes = Attribute::whereHas('group', fn($q) => $q->where('code', 'TAX'))->get();
        if ($taxes->isEmpty()) {
            $taxes = Attribute::where('name', 'like', '%PPN%')->get();
        }
        $page = 'Edit Invoice';
        return view('pages.admin.finance.invoices.edit', compact('invoice', 'page', 'bankAccounts', 'companies', 'taxes'));
    }

    public function update(Request $request, $id)
    {
        $invoice = Invoice::with('items')->findOrFail($id);

        $request->validate([
            'bank_account_id'  => 'required|exists:m_bank_account,id',
            'company_id'       => 'nullable|exists:m_company,id',
            'tax_attribute_id' => 'nullable|exists:m_attribute,id',
            'due_date'         => 'nullable|date',
            'notes'            => 'nullable|string|max:1000',
            'items'            => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.qty'      => 'required|numeric|min:0',
            'items.*.price'    => 'required|numeric|min:0',
        ]);

        $taxAttr = Attribute::find($request->tax_attribute_id);
        $taxRate = 0;
        if ($taxAttr) {
            preg_match('/(\d+)%/', $taxAttr->name, $matches);
            $taxRate = isset($matches[1]) ? (float)$matches[1] : 0;
        }

        $subtotal = collect($request->items)->sum(fn($i) => $i['qty'] * $i['price']);
        $taxAmount = $taxRate > 0 ? ($subtotal * $taxRate / 100) : 0;
        $grandTotal = $subtotal + $taxAmount;
        $unpaidBalance = max(0, $grandTotal - $invoice->total_paid);

        DB::transaction(function () use ($invoice, $request, $taxRate, $grandTotal, $unpaidBalance) {
            $invoice->update([
                'bank_account_id'  => $request->bank_account_id,
                'company_id'       => $request->company_id,
                'tax_attribute_id' => $request->tax_attribute_id,
                'is_ppn'           => $request->tax_attribute_id ? true : false,
                'tax_rate_value'   => $taxRate,
                'grand_total'      => $grandTotal,
                'unpaid_balance'   => $unpaidBalance,
                'due_date'         => $request->due_date,
                'notes'            => $request->notes,
            ]);

            $invoice->items()->delete();
            foreach ($request->items as $item) {
                $invoice->items()->create([
                    'description' => $item['description'],
                    'netto'       => $item['netto'] ?? 0,
                    'qty'         => $item['qty'],
                    'price'       => $item['price'],
                    'subtotal'    => $item['qty'] * $item['price'],
                ]);
            }
        });

        return redirect()->route('invoices.show', $invoice->id)->with('success', 'Invoice berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->delete();
        return response()->json(['success' => true, 'message' => 'Invoice ' . $invoice->invoice_no . ' berhasil dihapus.']);
    }

    public function show($id)
    {
        $invoice = Invoice::with(['items', 'po.supplier', 'bankAccount.bank', 'paymentLogs', 'taxAttribute', 'company'])->findOrFail($id);
        $page = 'Detail Invoice';
        $bankAccounts = BankAccount::with('bank')->get();
        return view('pages.admin.finance.invoices.show', compact('invoice', 'page', 'bankAccounts'));
    }

    public function create(Request $request)
    {
        $po = null;
        $existingProformas = collect();
        $totalDpPaid = 0;

        if ($request->po_id) {
            $po = PurchaseOrder::with(['items.product.brand', 'items.uom', 'supplier', 'customer', 'currency'])->findOrFail($request->po_id);
            $existingProformas = Invoice::where('po_id', $po->id)->where('type', 'PROFORMA')->with('paymentLogs')->get();
            $totalDpPaid = $this->invoiceService->getTotalDpPaidForPO($po->id);
        }

        $pos = PurchaseOrder::with('supplier')->orderBy('po_number', 'desc')->get();
        $bankAccounts = BankAccount::with('bank')->get();
        $companies = \App\Models\Company::all();
        $taxes = Attribute::whereHas('group', fn($q) => $q->where('code', 'TAX'))->get();
        if ($taxes->isEmpty()) {
            $taxes = Attribute::where('name', 'like', '%PPN%')->get();
        }
        $defaultTaxId = $taxes->filter(fn($t) => str_contains(strtoupper($t->name), 'PPN'))->first()?->id;

        $page = 'Buat Invoice';
        return view('pages.admin.finance.invoices.create', compact(
            'page', 'po', 'pos', 'bankAccounts', 'taxes', 'defaultTaxId', 'existingProformas', 'totalDpPaid', 'companies'
        ));
    }

    public function generateFromPO(Request $request, $poId)
    {
        $po = PurchaseOrder::with(['items', 'supplier'])->findOrFail($poId);

        $rules = [
            'type'             => 'required|in:PROFORMA,FINAL',
            'tax_attribute_id' => 'nullable|exists:m_attribute,id',
            'bank_account_id'  => 'required|exists:m_bank_account,id',
            'company_id'       => 'nullable|exists:m_company,id',
            'items'            => 'required|array',
            'due_date'         => 'nullable|date',
            'notes'            => 'nullable|string|max:1000',
        ];

        // Extra validation for Proforma
        if ($request->type === 'PROFORMA') {
            $rules['dp_mode'] = 'required|in:percentage,nominal';
            $rules['dp_percentage'] = 'nullable|numeric|min:0|max:100';
            $rules['dp_amount'] = 'nullable|numeric|min:0';
        }

        $request->validate($rules);

        // Extract tax rate
        $taxAttr = Attribute::find($request->tax_attribute_id);
        $taxRate = 0;
        if ($taxAttr) {
            preg_match('/(\d+)%/', $taxAttr->name, $matches);
            $taxRate = isset($matches[1]) ? (float)$matches[1] : 0;
        }

        $data = [
            'is_ppn'           => $request->tax_attribute_id ? true : false,
            'tax_attribute_id' => $request->tax_attribute_id,
            'tax_rate_value'   => $taxRate,
            'bank_account_id'  => $request->bank_account_id,
            'company_id'       => $request->company_id,
            'items'            => $request->items,
            'due_date'         => $request->due_date,
            'notes'            => $request->notes,
        ];

        try {
            if ($request->type === 'PROFORMA') {
                // DP data
                if ($request->dp_mode === 'percentage') {
                    $data['dp_percentage'] = (float)$request->dp_percentage;
                    $data['dp_amount'] = 0; // will be calculated from percentage
                } else {
                    $data['dp_percentage'] = 0;
                    $data['dp_amount'] = (float)$request->dp_amount;
                }
                $invoice = $this->invoiceService->createProformaFromPO($po, $data);
            } else {
                $invoice = $this->invoiceService->createFinalFromPO($po, $data);
            }

            return response()->json([
                'success'  => true,
                'message'  => ($request->type === 'PROFORMA' ? 'Proforma Invoice' : 'Final Invoice') . ' berhasil dibuat: ' . $invoice->invoice_no,
                'redirect' => route('invoices.show', $invoice->id)
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }


    public function convertProforma(Request $request, $id)
    {
        $proforma = Invoice::findOrFail($id);
        
        $request->validate([
            'basis_kuantitas' => 'required|in:PO,MANUAL',
        ]);

        try {
            $data = ['basis_kuantitas' => $request->basis_kuantitas];
            $invoice = $this->invoiceService->convertProformaToFinal($proforma, $data);
            return response()->json([
                'success' => true,
                'message' => 'Final Invoice berhasil dibuat: ' . $invoice->invoice_no,
                'redirect' => route('invoices.show', $invoice->id)
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function uploadPaymentProof(Request $request, $id)
    {
        $invoice = Invoice::findOrFail($id);
        
        $request->validate([
            'amount_paid' => 'required|numeric|min:1',
            'evidence_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $path = $request->file('evidence_file')->store('payment_proofs', 'public');

        PaymentLog::create([
            'invoice_id' => $invoice->id,
            'amount_paid' => $request->amount_paid,
            'evidence_file' => $path,
        ]);

        return response()->json(['success' => true, 'message' => 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi.']);
    }

    public function verifyPayment($logId)
    {
        $log = PaymentLog::findOrFail($logId);
        
        DB::transaction(function () use ($log) {
            $log->update(['verified_at' => now()]);
            $this->invoiceService->recalculatePayments($log->invoice);
        });

        return response()->json(['success' => true, 'message' => 'Pembayaran berhasil diverifikasi.']);
    }

    public function getBankAccounts()
    {
        return response()->json(BankAccount::with('bank')->get());
    }

    public function getTaxAttributes()
    {
        $attributes = Attribute::whereHas('group', function($q) {
            $q->where('code', 'TAX');
        })->get();

        if ($attributes->isEmpty()) {
            $attributes = Attribute::where('name', 'like', '%PPN%')->get();
        }

        return response()->json($attributes);
    }
}
