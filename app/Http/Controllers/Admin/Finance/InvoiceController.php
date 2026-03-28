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
                    $actions .= '<li><a href="' . route('invoices.export-pdf', $row->id) . '" target="_blank"><i class="fa fa-file-pdf-o"></i> Export PDF</a></li>';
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

    public function exportPdf($id)
        {
            $invoice = Invoice::with([
                'items',
                'po.supplier',
                'bankAccount.bank',
                'taxAttribute',
                'company',
            ])->findOrFail($id);

            $supplier = $invoice->po->supplier ?? null;
            $bank     = $invoice->bankAccount  ?? null;
            $company  = $invoice->company      ?? null;

            // Warna biru tema
            $blue  = [0,  84, 166];
            $lblue = [173, 214, 240];
            $white = [255, 255, 255];

            $pw = 210; $lm = 15; $rm = 15; $printW = $pw - $lm - $rm;

            \Fpdf::AddPage('P', 'A4');
            \Fpdf::SetMargins($lm, $lm, $rm);
            \Fpdf::SetAutoPageBreak(true, 15);
            \Fpdf::AliasNbPages();

            // ── HEADER BIRU ──────────────────────────────────────────────────────
            \Fpdf::SetFillColor(...$blue);
            \Fpdf::Rect($lm, 10, $printW, 38, 'F');

            // Logo kiri
            $logoPath = public_path('assets/logo.png');
            if (file_exists($logoPath)) {
                \Fpdf::Image($logoPath, $lm + 2, 12, 28);
            }

            // Judul kanan
            $typeLabel = $invoice->type === 'PROFORMA' ? 'PROFORMA' : 'INVOICE';
            \Fpdf::SetTextColor(...$white);
            \Fpdf::SetFont('Arial', 'B', 20);
            \Fpdf::SetXY($lm + 90, 13);
            \Fpdf::Cell($printW - 90, 10, $typeLabel, 0, 1, 'R');
            if ($invoice->type === 'PROFORMA') {
                \Fpdf::SetFont('Arial', 'B', 20);
                \Fpdf::SetX($lm + 90);
                \Fpdf::Cell($printW - 90, 10, 'INVOICE', 0, 1, 'R');
            }

            // ── CONTACT DETAILS (bawah header biru) ──────────────────────────────
            \Fpdf::SetFillColor(...$blue);
            \Fpdf::Rect($lm, 48, $printW / 2 - 5, 22, 'F');

            \Fpdf::SetTextColor(...$white);
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::SetXY($lm + 2, 49);
            \Fpdf::Cell(60, 4, 'CONTACT DETAILS', 0, 1, 'L');

            $compPhone = $company->phone ?? '0822-8959-4567';
            $compEmail = $company->email ?? 'finance@lunaray.id';
            \Fpdf::SetFont('Arial', '', 7);
            \Fpdf::SetX($lm + 2);
            \Fpdf::Cell(15, 4, 'Telepon', 0, 0, 'L');
            \Fpdf::Cell(3,  4, ':', 0, 0, 'C');
            \Fpdf::Cell(60, 4, $compPhone, 0, 1, 'L');
            \Fpdf::SetX($lm + 2);
            \Fpdf::Cell(15, 4, 'Email', 0, 0, 'L');
            \Fpdf::Cell(3,  4, ':', 0, 0, 'C');
            \Fpdf::Cell(60, 4, $compEmail, 0, 1, 'L');

            // ── INFO INVOICE (kanan, sejajar contact details) ─────────────────────
            $rightX  = $lm + $printW / 2 + 5;
            $infoY   = 49;
            $lbW     = 28; $valW = $printW / 2 - $lbW - 8;

            \Fpdf::SetTextColor(0, 0, 0);
            $infoRows = [
                ['No.',           $invoice->invoice_no],
                ['Tgl. Invoice',  $invoice->created_at->format('d M Y')],
                ['Jatuh Tempo',   $invoice->due_date ? $invoice->due_date->format('d M Y') : '-'],
                ['Tgl. PO',       $invoice->po && $invoice->po->po_date ? \Carbon\Carbon::parse($invoice->po->po_date)->format('d M Y') : '-'],
                ['No. PO',        $invoice->po->po_number ?? '-'],
            ];
            foreach ($infoRows as $r) {
                \Fpdf::SetFont('Arial', 'B', 7);
                \Fpdf::SetXY($rightX, $infoY);
                \Fpdf::Cell($lbW, 4, $r[0], 0, 0, 'L');
                \Fpdf::Cell(3,   4, ':', 0, 0, 'C');
                \Fpdf::SetFont('Arial', 'B', 7);
                \Fpdf::Cell($valW, 4, $r[1], 0, 0, 'R');
                $infoY += 4;
            }

            \Fpdf::SetY(73);

            // ── KEPADA + TOTAL AMOUNT ─────────────────────────────────────────────
            $halfW = $printW / 2 - 3;

            // Kotak "Kepada" kiri
            \Fpdf::SetFillColor(...$lblue);
            \Fpdf::SetDrawColor(...$lblue);
            \Fpdf::Rect($lm, 73, $halfW, 30, 'F');

            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetFont('Arial', '', 8);
            $toY = 74;
            $toRows = [
                ['Kepada',  $supplier ? ($supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name) : '-'],
                ['Telepon', $supplier->phone   ?? '-'],
                ['Alamat',  $supplier->address ?? '-'],
            ];
            foreach ($toRows as $r) {
                \Fpdf::SetXY($lm + 2, $toY);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell(18, 4, $r[0], 0, 0, 'L');
                \Fpdf::Cell(3,  4, ':', 0, 0, 'C');
                \Fpdf::SetFont('Arial', '', 8);
                if ($r[0] === 'Alamat') {
                    \Fpdf::SetXY($lm + 23, $toY);
                    \Fpdf::MultiCell($halfW - 25, 4, $r[1], 0, 'L');
                    $toY = \Fpdf::GetY();
                } else {
                    \Fpdf::Cell($halfW - 23, 4, $r[1], 0, 1, 'L');
                    $toY += 4;
                }
            }

            // Kotak "Total Amount Payable" kanan
            $rightBoxX = $lm + $halfW + 6;
            $rightBoxW = $printW - $halfW - 6;
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetFont('Arial', 'B', 8);
            \Fpdf::SetXY($rightBoxX, 74);
            \Fpdf::Cell($rightBoxW, 5, 'TOTAL YANG HARUS DIBAYAR', 0, 1, 'C');
            \Fpdf::SetFont('Arial', 'B', 18);
            \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetXY($rightBoxX, 80);
            \Fpdf::Cell($rightBoxW, 10, number_format($invoice->grand_total, 0, ',', '.'), 0, 1, 'C');

            \Fpdf::SetY(106);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetDrawColor(0, 0, 0);

            // ── TABEL ITEMS ───────────────────────────────────────────────────────
            $cW = [$printW - 85, 18, 18, 25, 24]; // Deskripsi, Netto, Qty, Harga, Subtotal
            $heads = ['Deskripsi', 'Netto', 'Qty', 'Harga', 'Sub Total'];

            \Fpdf::SetFillColor(...$blue);
            \Fpdf::SetTextColor(...$white);
            \Fpdf::SetFont('Arial', 'B', 8);
            foreach ($heads as $i => $h) {
                \Fpdf::Cell($cW[$i], 6, $h, 0, 0, $i === 0 ? 'L' : 'C', true);
            }
            \Fpdf::Ln();

            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetFont('Arial', '', 8);
            $itemsSubtotal = 0;
            $fill = false;
            foreach ($invoice->items as $item) {
                $desc     = $item->description ?? '-';
                $netto    = $item->netto > 0 ? number_format($item->netto, 2, ',', '.') . ' ' . ($item->uom->symbol ?? '') : '-';
                $qty      = number_format($item->qty, 0, ',', '.');
                $price    = number_format($item->price, 0, ',', '.');
                $subtotal = number_format($item->subtotal, 0, ',', '.');
                $itemsSubtotal += $item->subtotal;

                \Fpdf::SetFillColor(240, 248, 255);
                $x = \Fpdf::GetX(); $y = \Fpdf::GetY();
                \Fpdf::MultiCell($cW[0], 5, $desc, 0, 'L', $fill);
                $rowH = \Fpdf::GetY() - $y;
                \Fpdf::SetXY($x + $cW[0], $y);
                \Fpdf::Cell($cW[1], $rowH, $netto,    0, 0, 'C', $fill);
                \Fpdf::Cell($cW[2], $rowH, $qty,      0, 0, 'R', $fill);
                \Fpdf::Cell($cW[3], $rowH, $price,    0, 0, 'R', $fill);
                \Fpdf::Cell($cW[4], $rowH, $subtotal, 0, 1, 'R', $fill);
                $fill = !$fill;
            }

            // Garis bawah tabel
            \Fpdf::SetLineWidth(0.3);
            \Fpdf::SetDrawColor(...$blue);
            \Fpdf::Line($lm, \Fpdf::GetY(), $pw - $rm, \Fpdf::GetY());
            \Fpdf::Ln(4);

            // ── PAYMENT METHOD (kiri) + SUMMARY (kanan) ───────────────────────────
            $pmW  = $halfW;
            $sumX = $lm + $pmW + 6;
            $sumW = $printW - $pmW - 6;
            $secY = \Fpdf::GetY();

            // Payment Method
            \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetFont('Arial', 'B', 9);
            \Fpdf::SetXY($lm, $secY);
            \Fpdf::Cell($pmW, 5, 'METODE PEMBAYARAN', 0, 1, 'L');
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetFont('Arial', '', 8);
            $pmRows = [
                ['Nama Bank',   $bank->bank->bank_name ?? '-'],
                ['No. Rekening', $bank->account_number ?? '-'],
                ['Atas Nama',   $bank->account_name   ?? '-'],
            ];
            foreach ($pmRows as $r) {
                \Fpdf::SetX($lm);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell(28, 5, $r[0], 0, 0, 'L');
                \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
                \Fpdf::SetFont('Arial', '', 8);
                \Fpdf::Cell($pmW - 31, 5, $r[1], 0, 1, 'L');
            }

            // Summary kanan
            $base   = $invoice->type === 'PROFORMA' ? ($invoice->dp_amount ?: $itemsSubtotal) : $itemsSubtotal;
            $taxAmt = $invoice->is_ppn ? ($base * $invoice->tax_rate_value / 100) : 0;

            $sumRows = [
                ['Total',       number_format($itemsSubtotal, 0, ',', '.'), false],
                ['Lainnya',     '',                                          false],
            ];
            if ($invoice->is_ppn) {
                $sumRows[] = ['PPN ' . number_format($invoice->tax_rate_value, 0) . '%', number_format($taxAmt, 0, ',', '.'), false];
            }
            $sumRows[] = ['GRAND TOTAL', number_format($invoice->grand_total, 0, ',', '.'), true];
            $sumRows[] = ['Dibayar',     number_format($invoice->total_paid, 0, ',', '.'), false];

            $sy = $secY;
            foreach ($sumRows as $sr) {
                \Fpdf::SetXY($sumX, $sy);
                if ($sr[2]) {
                    \Fpdf::SetFillColor(...$blue);
                    \Fpdf::SetTextColor(...$white);
                    \Fpdf::SetFont('Arial', 'B', 8);
                    \Fpdf::Cell($sumW / 2, 5, $sr[0], 0, 0, 'L', true);
                    \Fpdf::Cell($sumW / 2, 5, $sr[1], 0, 0, 'R', true);
                } else {
                    \Fpdf::SetFillColor(240, 248, 255);
                    \Fpdf::SetTextColor(0, 0, 0);
                    \Fpdf::SetFont('Arial', $sr[0] === 'Lainnya' ? 'I' : '', 8);
                    \Fpdf::Cell($sumW / 2, 5, $sr[0], 0, 0, 'L');
                    \Fpdf::Cell($sumW / 2, 5, $sr[1], 0, 0, 'R');
                }
                $sy += 5;
            }

            // Unpaid Balance
            \Fpdf::SetXY($sumX, $sy);
            \Fpdf::SetFillColor(...$blue);
            \Fpdf::SetTextColor(...$white);
            \Fpdf::SetFont('Arial', 'B', 9);
            $sisaLabel = $invoice->unpaid_balance <= 0 ? 'LUNAS' : number_format($invoice->unpaid_balance, 0, ',', '.');
            \Fpdf::Cell($sumW / 2, 6, 'Sisa Tagihan', 0, 0, 'L', true);
            \Fpdf::Cell($sumW / 2, 6, $sisaLabel, 0, 0, 'R', true);
            $sy += 6;

            // Pesan kirim bukti
            \Fpdf::SetXY($sumX, $sy + 2);
            \Fpdf::SetTextColor(200, 0, 0);
            \Fpdf::SetFont('Arial', 'I', 7);
            $compEmail2 = $company->email ?? 'finance@lunaray.id';
            \Fpdf::MultiCell($sumW, 4, 'Harap kirimkan bukti pembayaran ke email: ' . $compEmail2, 0, 'L');

            // ── CATATAN ───────────────────────────────────────────────────────────
            \Fpdf::SetTextColor(0, 0, 0);
            $noteY = max(\Fpdf::GetY(), $sy + 12);
            if ($invoice->notes) {
                \Fpdf::SetXY($sumX, $noteY);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell($sumW, 4, 'Catatan:', 0, 1, 'L');
                \Fpdf::SetXY($sumX, \Fpdf::GetY());
                \Fpdf::SetFont('Arial', '', 8);
                \Fpdf::SetDrawColor(180, 180, 180);
                \Fpdf::MultiCell($sumW, 4, $invoice->notes, 1, 'L');
            }

            // ── FOOTER ────────────────────────────────────────────────────────────
            $footY = max(\Fpdf::GetY() + 8, $secY + 55);
            \Fpdf::SetY($footY);

            // Logo + TTD kiri
            if (file_exists($logoPath)) {
                \Fpdf::Image($logoPath, $lm, $footY, 20);
            }
            \Fpdf::SetXY($lm, $footY + 22);
            \Fpdf::SetLineWidth(0.5);
            \Fpdf::SetDrawColor(...$blue);
            \Fpdf::Line($lm, $footY + 22, $lm + 50, $footY + 22);
            \Fpdf::SetFont('Arial', 'B', 9);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetXY($lm, $footY + 24);
            \Fpdf::Cell(50, 5, strtoupper(auth()->user()->name ?? 'Finance'), 0, 1, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::SetX($lm);
            \Fpdf::Cell(50, 4, 'Finance', 0, 1, 'C');

            // Thank you kanan
            \Fpdf::SetFont('Arial', 'B', 10);
            \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetXY($sumX, $footY + 20);
            \Fpdf::Cell($sumW, 6, 'TERIMA KASIH', 0, 1, 'C');
            \Fpdf::SetFont('Arial', '', 9);
            \Fpdf::SetX($sumX);
            \Fpdf::Cell($sumW, 5, 'Raycorp Team.', 0, 1, 'C');

            $filename = 'Invoice_' . str_replace(['/', '\\', ' '], '_', $invoice->invoice_no) . '.pdf';
            \Fpdf::Output('D', $filename);
            exit;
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
