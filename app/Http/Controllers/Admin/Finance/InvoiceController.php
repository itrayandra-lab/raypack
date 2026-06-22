<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Customer;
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
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class InvoiceController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);

        if ($request->ajax()) {
            $data = Invoice::query()
                ->leftJoin('t_purchase_orders', 't_invoices.po_id', '=', 't_purchase_orders.id')
                ->leftJoin('m_supplier', 't_purchase_orders.supplier_id', '=', 'm_supplier.id')
                ->leftJoin('m_customer', 't_purchase_orders.customer_id', '=', 'm_customer.id')
                ->leftJoin('m_company', 't_invoices.company_id', '=', 'm_company.id')
                ->leftJoin('m_bank_account', 't_invoices.bank_account_id', '=', 'm_bank_account.id')
                ->leftJoin('m_bank', 'm_bank_account.bank_id', '=', 'm_bank.id')
                ->select([
                    't_invoices.*',
                    't_purchase_orders.po_number as po_number',
                    't_purchase_orders.po_date as po_date',
                    'm_supplier.supplier_name as supplier_name',
                    'm_customer.nama_customer as customer_name',
                    'm_customer.code_cust as customer_code',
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
                ->addColumn('col_customer', function ($row) {
                    $customer = $row->customer_name ?? '-';
                    $code = $row->customer_code ? '[' . $row->customer_code . ']' : '';
                    return '<div><strong>' . $customer . '</strong></div><small class="text-muted">' . $code . '</small>';
                })
                ->addColumn('col_tagihan', function ($row) {
                    $subtotalItems = (float)($row->subtotal_items ?? 0);
                    $discountAmt   = (float)($row->discount_amount ?? 0);
                    $afterDiscount = $subtotalItems - $discountAmt;
                    $dpAmount      = (float)($row->dp_amount ?? 0);
                    $dpPct         = (float)($row->dp_percentage ?? 0);

                    // Base tagihan: untuk PROFORMA pakai dp_amount, untuk FINAL pakai afterDiscount
                    $baseTagihan = ($row->type === 'PROFORMA' && $dpAmount > 0) ? $dpAmount : $afterDiscount;

                    // PPN dihitung dari base tagihan
                    if ($row->is_ppn && $row->tax_rate_value > 0) {
                        $ppnAmount = $baseTagihan * (float)$row->tax_rate_value / 100;
                        $ppnFmt    = 'Rp ' . number_format($ppnAmount, 0, ',', '.');
                    } else {
                        $ppnFmt = '-';
                    }

                    $pph23Amt  = (float)($row->pph23_amount ?? 0);
                    $subtotal  = number_format($subtotalItems, 0, ',', '.');
                    $discount  = $discountAmt > 0 ? '- Rp ' . number_format($discountAmt, 0, ',', '.') : null;
                    $grand     = number_format($row->grand_total, 0, ',', '.');
                    $paid      = number_format($row->total_paid, 0, ',', '.');
                    $sisa      = number_format($row->unpaid_balance, 0, ',', '.');
                    $sisaClass = $row->unpaid_balance > 0 ? 'text-danger' : 'text-success';

                    $html = '<table class="table table-condensed" style="margin:0;font-size:11px;">';
                    $html .= '<tr><td>Subtotal</td><td class="text-right">Rp ' . $subtotal . '</td></tr>';
                    if ($discount) {
                        $html .= '<tr><td class="text-muted">Diskon</td><td class="text-right text-danger">' . $discount . '</td></tr>';
                    }
                    // Tampilkan baris DP untuk PROFORMA
                    if ($row->type === 'PROFORMA' && $dpAmount > 0 && $dpPct < 100) {
                        $html .= '<tr><td class="text-info">DP ' . number_format($dpPct, 0) . '%</td><td class="text-right text-info">Rp ' . number_format($dpAmount, 0, ',', '.') . '</td></tr>';
                    }
                    $html .= '<tr><td>PPN</td><td class="text-right">' . $ppnFmt . '</td></tr>';
                    if ($pph23Amt > 0) {
                        $html .= '<tr><td class="text-muted">PPh23</td><td class="text-right text-danger">- Rp ' . number_format($pph23Amt, 0, ',', '.') . '</td></tr>';
                    }
                    $html .= '<tr><td><strong>Grand Total</strong></td><td class="text-right"><strong>Rp ' . $grand . '</strong></td></tr>';
                    $html .= '<tr><td>Dibayar</td><td class="text-right text-success">Rp ' . $paid . '</td></tr>';
                    $html .= '<tr><td>Sisa</td><td class="text-right ' . $sisaClass . '">Rp ' . $sisa . '</td></tr>';
                    $html .= '</table>';
                    return $html;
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

                    if ($row->type === 'PROFORMA' && auth()->user()->can('generate final invoice')) {
                        $actions .= '<li><a href="#" class="btn-convert" data-id="' . $row->id . '"><i class="fa fa-refresh"></i> Generate Invoice Final</a></li>';
                    }

                    if (auth()->user()->can('edit invoices')) {
                        $actions .= '<li><a href="' . route('invoices.edit', $row->id) . '"><i class="fa fa-pencil"></i> Edit</a></li>';
                    }

                    $actions .= '<li><a href="' . route('invoices.export-pdf', $row->id) . '" target="_blank"><i class="fa fa-file-pdf-o"></i> Export PDF</a></li>';

                    if (auth()->user()->can('delete invoices')) {
                        $actions .= '<li class="divider"></li>';
                        $actions .= '<li><a href="#" class="btn-delete" data-id="' . $row->id . '" data-no="' . $row->invoice_no . '"><i class="fa fa-trash"></i> Hapus</a></li>';
                    }

                    $actions .= '</ul></div>';
                    return $actions;
                })
                ->rawColumns(['col_tanggal', 'col_po', 'col_supplier', 'col_customer', 'col_tagihan', 'col_status', 'action'])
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

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);

        $format = $request->get('format', 'simple');

        if ($format === 'simple') {
            return $this->exportSimple($request);
        }

        return $this->exportFull($request);
    }

    protected function exportSimple(Request $request)
    {
        $tglAwal    = $request->get('tgl_awal', date('Y-01-01'));
        $tglAkhir   = $request->get('tgl_akhir', date('Y-12-31'));
        $noInvoice  = $request->get('no_invoice');
        $noPo       = $request->get('no_po');
        $customer   = $request->get('customer');

        $invoices = Invoice::with([
            'po.brand',
            'po.customer',
            'items',
            'paymentLogs',
        ])
        ->whereBetween('t_invoices.created_at', [$tglAwal . ' 00:00:00', $tglAkhir . ' 23:59:59'])
        ->when($noInvoice, fn($q) => $q->where('t_invoices.id', $noInvoice))
        ->when($noPo, fn($q) => $q->where('t_invoices.po_id', $noPo))
        ->when($customer, fn($q) => $q->whereHas('po', fn($pq) => $pq->where('customer_id', $customer)))
        ->orderBy('t_invoices.created_at', 'desc')
        ->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'Tidak ada data invoice pada periode tersebut.');
        }

        $spreadsheet = new Spreadsheet();
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Invoice Detail');

        $styles = [
            'header' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cell' => [
                'font' => ['size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellAlt' => [
                'font' => ['size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F7FB']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellRight' => [
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_TOP],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'currency' => ['numberFormat' => ['formatCode' => '#,##0']],
            'summary' => [
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'summaryLabel' => [
                'font' => ['bold' => true, 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'summaryCurrency' => [
                'numberFormat' => ['formatCode' => '#,##0'],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ],
        ];

        $hdrCols = [
            'No', 'PO ORDER NUMBER', 'INVOICE NUMBER', 'MONTH', 'INVOICE DATE',
            'INVOICE DUE DATE', 'BRAND', 'CUSTOMOR', 'DESCRIPTION', 'NETTO',
            'UNIT', 'QTY', 'PRICE', 'TOTAL', 'PPN',
            'GRAND TOTAL', 'DP', 'PAID', 'KURANG BAYAR', 'KETERANGAN',
        ];

        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($invoices as $inv) {
            $brandName = optional(optional($inv->po)->brand)->brand_name ?? '-';
            $custName  = optional(optional($inv->po)->customer)->nama_customer ?? '-';
            $monthName = $inv->created_at ? $inv->created_at->format('F') : '-';
            $invDate   = $inv->created_at ? $inv->created_at->format('d/m/Y') : '-';
            $dueDate   = $inv->due_date ? $inv->due_date->format('d/m/Y') : '-';

            $subtotalItems = (float) $inv->items->sum('subtotal');
            $discountAmt   = (float) $inv->discount_amount;
            $afterDiscount = $subtotalItems - $discountAmt;
            $baseTagihan   = ($inv->type === 'PROFORMA' && (float) $inv->dp_amount > 0)
                ? (float) $inv->dp_amount : $afterDiscount;
            $ppnAmt = $inv->is_ppn ? $baseTagihan * (float) $inv->tax_rate_value / 100 : 0;

            foreach ($inv->items as $i => $item) {
                $useAlt = ($row % 2 == 0);
                $data = [
                    ($i === 0) ? $no++ : '',
                    $inv->po->po_number ?? '-',
                    $inv->invoice_no ?? '-',
                    $monthName,
                    $invDate,
                    $dueDate,
                    $brandName,
                    $custName,
                    $item->description ?? '-',
                    (float) $item->netto,
                    '',
                    (float) $item->qty,
                    (float) $item->price,
                    (float) $item->subtotal,
                    '', '', '', '', '', '',
                ];

                foreach ($data as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $hs->setCellValue($cell, $val);
                    $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                }

                $row++;
            }

            // ── Summary section ──
            $paymentInfo = [];
            foreach ($inv->paymentLogs as $log) {
                $paidDate = $log->created_at ? $log->created_at->format('d/m/Y') : '';
                if ($log->verified_at) {
                    $paymentInfo[] = 'LUNAS ' . $paidDate;
                } else {
                    $paymentInfo[] = 'DP ' . ($inv->dp_percentage ?? '') . '% ' . $paidDate;
                }
            }
            $keterangan = !empty($paymentInfo) ? implode(', ', $paymentInfo) : '';

            $totalQty = (float) $inv->items->sum('qty');

            // Apply summary bg + border to all columns
            for ($c = 1; $c <= count($hdrCols); $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $hs->getStyle($col . $row)->applyFromArray($styles['summary']);
            }

            // Merge & label
            $hs->mergeCells('B' . $row . ':K' . $row);
            $hs->setCellValue('B' . $row, 'Total Keseluruhan');
            $hs->getStyle('B' . $row)->applyFromArray($styles['summaryLabel']);

            // Numeric values
            $vals = [
                12 => $totalQty,
                14 => $subtotalItems,
                15 => $ppnAmt,
                16 => (float) $inv->grand_total,
                17 => (float) $inv->dp_amount,
                18 => (float) $inv->total_paid,
                19 => (float) $inv->unpaid_balance,
                20 => $keterangan,
            ];
            foreach ($vals as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($styles['summaryCurrency']);
            }
        }

        // Auto-size
        foreach (range(1, count($hdrCols)) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $hs->setAutoFilter('A1:' . Coordinate::stringFromColumnIndex(count($hdrCols)) . '1');

        $writer = new Xlsx($spreadsheet);
        $filename = $request->get('filename', 'invoices_simple_' . date('Ymd'));
        $filename = str_replace(['/', '\\', ' ', '|'], '_', $filename);
        $filename = preg_replace('/\.xlsx?$/i', '', $filename) . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    protected function exportFull(Request $request)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);

        $tglAwal    = $request->get('tgl_awal', date('Y-01-01'));
        $tglAkhir   = $request->get('tgl_akhir', date('Y-12-31'));
        $noInvoice  = $request->get('no_invoice');
        $noPo       = $request->get('no_po');
        $customer   = $request->get('customer');

        $invoices = Invoice::with([
            'po.supplier',
            'po.customer',
            'bankAccount.bank',
            'company',
            'items',
            'paymentLogs',
        ])
        ->whereBetween('t_invoices.created_at', [$tglAwal . ' 00:00:00', $tglAkhir . ' 23:59:59'])
        ->when($noInvoice, fn($q) => $q->where('t_invoices.id', $noInvoice))
        ->when($noPo, fn($q) => $q->where('t_invoices.po_id', $noPo))
        ->when($customer, fn($q) => $q->whereHas('po', fn($pq) => $pq->where('customer_id', $customer)))
        ->orderBy('t_invoices.created_at', 'desc')
        ->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'Tidak ada data invoice pada periode tersebut.');
        }

        $spreadsheet = new Spreadsheet();

        // ── Style definitions ──
        $styles = [
            'header' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cell' => [
                'font' => ['size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellAlt' => [
                'font' => ['size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F7FB']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'cellRight' => [
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_TOP],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            'currency' => ['numberFormat' => ['formatCode' => '#,##0']],
            'link' => [
                'font' => ['color' => ['rgb' => '1F4E79'], 'size' => 10, 'underline' => true],
            ],
            'statusLunas' => [
                'font' => ['bold' => true, 'color' => ['rgb' => '006100'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C6EFCE']],
            ],
            'statusSebagian' => [
                'font' => ['bold' => true, 'color' => ['rgb' => '9C6500'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFEB9C']],
            ],
            'statusBelum' => [
                'font' => ['bold' => true, 'color' => ['rgb' => '9C0006'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC7CE']],
            ],
        ];

        // ────────────────────────────────────────────────────────
        // SHEET 1: HEADER INVOICE
        // ────────────────────────────────────────────────────────
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Header Invoice');

        $hdrCols = [
            'No', 'No Invoice', 'Tgl Invoice', 'Jatuh Tempo', 'Tipe',
            'Status Bayar', 'No PO', 'Tgl PO', 'Supplier', 'Customer',
            'Telp Customer', 'Alamat Customer', 'Company',
            'Bank', 'No Rekening', 'A/N',
            'Subtotal', 'Diskon', '% Diskon', 'Setelah Diskon',
            'DP', '% DP', '% PPN', 'PPN', '% PPh23', 'PPh 23',
            'Grand Total', 'Dibayar', 'Sisa',
            'Catatan',
            'Ditandatangani Oleh', 'Tgl Tanda Tangan', 'Link Verifikasi',
            'Jml Pembayaran', 'Total Pd Pembayaran',
        ];

        $colCount = count($hdrCols);
        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
            $hs->getColumnDimension($col)->setAutoSize(true);
        }

        // freeze header
        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($invoices as $inv) {
            $subtotalItems = (float) $inv->items->sum('subtotal');
            $discountAmt   = (float) $inv->discount_amount;
            $afterDiscount = $subtotalItems - $discountAmt;
            $baseTagihan   = ($inv->type === 'PROFORMA' && (float) $inv->dp_amount > 0)
                ? (float) $inv->dp_amount : $afterDiscount;
            $ppnAmt   = $inv->is_ppn ? $baseTagihan * (float) $inv->tax_rate_value / 100 : 0;
            $pph23Amt = (float) $inv->pph23_amount;
            $grandTotal = (float) $inv->grand_total;
            $totalPaid  = (float) $inv->total_paid;
            $sisa       = (float) $inv->unpaid_balance;

            $statusBayar = 'BELUM BAYAR';
            if ($sisa <= 0 && $grandTotal > 0) $statusBayar = 'LUNAS';
            elseif ($totalPaid > 0) $statusBayar = 'SEBAGIAN';

            $paymentsCount = $inv->paymentLogs->count();
            $totalPaymentAmount = (float) $inv->paymentLogs->sum('amount_paid');

            $data = [
                $no++,
                $inv->invoice_no ?? '-',
                $inv->created_at ? $inv->created_at->format('d/m/Y') : '-',
                $inv->due_date ? $inv->due_date->format('d/m/Y') : '-',
                $inv->type ?? '-',
                $statusBayar,
                $inv->po->po_number ?? '-',
                $inv->po->po_date ? $inv->po->po_date->format('d/m/Y') : '-',
                $inv->po->supplier ? ($inv->po->supplier->prefix ? $inv->po->supplier->prefix . ' ' : '') . $inv->po->supplier->supplier_name : '-',
                $inv->po->customer->full_name ?? $inv->po->customer->nama_customer ?? '-',
                $inv->po->customer->phone ?? '-',
                $inv->po->customer->address ?? '-',
                $inv->company->nama ?? '-',
                $inv->bankAccount->bank->bank_name ?? '-',
                $inv->bankAccount->account_number ?? '-',
                $inv->bankAccount->account_name ?? '-',
                $subtotalItems,
                $discountAmt,
                (float) $inv->discount_percentage,
                $afterDiscount,
                (float) $inv->dp_amount,
                (float) $inv->dp_percentage,
                $inv->is_ppn ? (float) $inv->tax_rate_value : 0,
                $ppnAmt,
                $inv->is_pph23 ? (float) $inv->pph23_rate : 0,
                $pph23Amt,
                $grandTotal,
                $totalPaid,
                $sisa,
                $inv->notes ?? '',
                $inv->signed_by ?? '-',
                $inv->signed_at ? $inv->signed_at->format('d/m/Y H:i:s') : '-',
                $inv->sign_token ? url('/verify/' . $inv->sign_token) : '-',
                $paymentsCount,
                $totalPaymentAmount,
            ];

            $useAlt = ($row % 2 == 0);
            foreach ($data as $j => $val) {
                $col = Coordinate::stringFromColumnIndex($j + 1);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
            }

            // Currency formatting
            $currIdx = [17, 18, 20, 21, 24, 26, 27, 28, 29, 35]; // 1-based
            foreach ($currIdx as $ci) {
                $c = Coordinate::stringFromColumnIndex($ci);
                $hs->getStyle($c . $row)->applyFromArray($styles['currency']);
                $hs->getStyle($c . $row)->applyFromArray($styles['cellRight']);
            }
            // After Discount
            $adCol = Coordinate::stringFromColumnIndex(20);
            $hs->getStyle($adCol . $row)->applyFromArray($styles['currency']);
            $hs->getStyle($adCol . $row)->applyFromArray($styles['cellRight']);

            // Status badge
            $statusCol = Coordinate::stringFromColumnIndex(6);
            $statusStyle = match($statusBayar) {
                'LUNAS'     => $styles['statusLunas'],
                'SEBAGIAN'  => $styles['statusSebagian'],
                default     => $styles['statusBelum'],
            };
            $hs->getStyle($statusCol . $row)->applyFromArray($statusStyle);

            // Signature link
            if ($inv->sign_token) {
                $linkColN = Coordinate::stringFromColumnIndex(33);
                $lc = $linkColN . $row;
                $hs->getCell($lc)->getHyperlink()->setUrl(url('/verify/' . $inv->sign_token));
                $hs->getStyle($lc)->applyFromArray($styles['link']);
            }

            $row++;
        }

        // Auto-filter
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $hs->setAutoFilter("A1:{$lastCol}1");

        // ────────────────────────────────────────────────────────
        // SHEET 2: ITEM DETAIL
        // ────────────────────────────────────────────────────────
        $is = $spreadsheet->createSheet();
        $is->setTitle('Item Detail');

        $itmCols = ['No', 'No Invoice', 'Keterangan', 'Qty', 'Harga', 'Subtotal'];
        foreach ($itmCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $is->setCellValue($col . '1', $title);
            $is->getStyle($col . '1')->applyFromArray($styles['header']);
            $is->getColumnDimension($col)->setAutoSize(true);
        }
        $is->freezePane('A2');

        $row = 2;
        $itemNo = 1;

        foreach ($invoices as $inv) {
            foreach ($inv->items as $item) {
                $useAlt = ($row % 2 == 0);
                $data = [
                    $itemNo++,
                    $inv->invoice_no ?? '-',
                    $item->description ?? '-',
                    (float) $item->qty,
                    (float) $item->price,
                ];

                foreach ($data as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $is->setCellValue($cell, $val);
                    $is->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                }

                // Subtotal formula
                $dCol = Coordinate::stringFromColumnIndex(4);
                $eCol = Coordinate::stringFromColumnIndex(5);
                $fCol = Coordinate::stringFromColumnIndex(6);
                $is->setCellValue("{$fCol}{$row}", "={$dCol}{$row}*{$eCol}{$row}");
                $is->getStyle("{$fCol}{$row}")->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                $is->getStyle("{$fCol}{$row}")->applyFromArray($styles['currency']);
                $is->getStyle("{$fCol}{$row}")->applyFromArray($styles['cellRight']);

                // Qty & Harga format
                $is->getStyle("{$dCol}{$row}")->applyFromArray($styles['currency']);
                $is->getStyle("{$eCol}{$row}")->applyFromArray($styles['currency']);

                $row++;
            }
        }

        $is->setAutoFilter("A1:F1");

        // ────────────────────────────────────────────────────────
        // SHEET 3: PEMBAYARAN
        // ────────────────────────────────────────────────────────
        $ps = $spreadsheet->createSheet();
        $ps->setTitle('Pembayaran');

        $payCols = ['No', 'No Invoice', 'Tanggal Bayar', 'Jumlah Dibayar', 'File Bukti', 'Link File', 'Verifikasi', 'Diverifikasi Pada'];
        foreach ($payCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $ps->setCellValue($col . '1', $title);
            $ps->getStyle($col . '1')->applyFromArray($styles['header']);
            $ps->getColumnDimension($col)->setAutoSize(true);
        }
        $ps->freezePane('A2');

        $row = 2;
        $payNo = 1;

        foreach ($invoices as $inv) {
            foreach ($inv->paymentLogs as $log) {
                $useAlt = ($row % 2 == 0);
                $evidenceUrl = $log->evidence_file ? url(Storage::url($log->evidence_file)) : '';
                $isVerified = $log->verified_at ? 'Terverifikasi' : 'Belum';
                $verifiedAt = $log->verified_at ? $log->verified_at->format('d/m/Y H:i') : '-';

                $data = [
                    $payNo++,
                    $inv->invoice_no ?? '-',
                    $log->created_at ? $log->created_at->format('d/m/Y') : '-',
                    (float) $log->amount_paid,
                    $log->evidence_file ? basename($log->evidence_file) : '-',
                    $evidenceUrl,
                    $isVerified,
                    $verifiedAt,
                ];

                foreach ($data as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $ps->setCellValue($cell, $val);
                    $ps->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                }

                // Currency format
                $ps->getStyle(Coordinate::stringFromColumnIndex(4) . $row)->applyFromArray($styles['currency']);
                $ps->getStyle(Coordinate::stringFromColumnIndex(4) . $row)->applyFromArray($styles['cellRight']);

                // Link file
                if ($evidenceUrl) {
                    $linkCol = Coordinate::stringFromColumnIndex(6);
                    $lc = $linkCol . $row;
                    $ps->getCell($lc)->getHyperlink()->setUrl($evidenceUrl);
                    $ps->getStyle($lc)->applyFromArray($styles['link']);
                }

                // Verifikasi status
                $verCol = Coordinate::stringFromColumnIndex(7);
                if ($log->verified_at) {
                    $ps->getStyle($verCol . $row)->applyFromArray($styles['statusLunas']);
                } else {
                    $ps->getStyle($verCol . $row)->applyFromArray($styles['statusBelum']);
                }

                $row++;
            }
        }

        $ps->setAutoFilter("A1:H1");

        // ────────────────────────────────────────────────────────
        // DOWNLOAD
        // ────────────────────────────────────────────────────────
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $rawName = $request->get('filename', 'invoices_full_' . date('Ymd'));
        $filename = str_replace(['/', '\\', ' ', '|'], '_', $rawName);
        $filename = preg_replace('/\.xlsx?$/i', '', $filename) . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function edit($id)
    {
        abort_unless(auth()->user()->can('edit invoices'), 403);
        $invoice = Invoice::with(['items', 'po.supplier', 'bankAccount.bank', 'taxAttribute', 'company'])->findOrFail($id);
        $bankAccounts = BankAccount::with('bank')->get();
        $companies    = \App\Models\Company::all();

        $taxAttr   = Attribute::where('code', 'TAXS')->first();
        $ppnRate   = $taxAttr ? (float) filter_var($taxAttr->name, FILTER_SANITIZE_NUMBER_INT) : 11;

        $pph23Attr = Attribute::where('code', 'PPH23')->first();
        $pph23Rate = $pph23Attr ? (float) filter_var($pph23Attr->name, FILTER_SANITIZE_NUMBER_INT) : 2;

        $page = 'Edit Invoice';
        return view('pages.admin.finance.invoices.edit', compact('invoice', 'page', 'bankAccounts', 'companies', 'ppnRate', 'pph23Rate'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->can('edit invoices'), 403);
        $invoice = Invoice::with('items')->findOrFail($id);

        $request->validate([
            'bank_account_id'     => 'required|exists:m_bank_account,id',
            'company_id'          => 'nullable|exists:m_company,id',
            'ppn_mode'            => 'required|in:0,ppn',
            'due_date'            => 'nullable|date',
            'notes'               => 'nullable|string|max:1000',
            'items'               => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.qty'         => 'required|numeric|min:0',
            'items.*.price'       => 'required|numeric|min:0',
            'discount_mode'       => 'nullable|in:percentage,nominal',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount'     => 'nullable|numeric|min:0',
            'is_pph23'            => 'nullable',
        ]);

        // PPN
        $isPpn   = $request->ppn_mode === 'ppn';
        $ppnRate = 0;
        if ($isPpn) {
            $taxAttr = Attribute::where('code', 'TAXS')->first();
            if ($taxAttr) { preg_match('/(\d+(?:\.\d+)?)/', $taxAttr->name, $m); $ppnRate = isset($m[1]) ? (float)$m[1] : 11; }
            else { $ppnRate = 11; }
        }

        // PPh23
        $isPph23   = (bool)$request->is_pph23;
        $pph23Rate = 0;
        if ($isPph23) {
            $pph23Attr = Attribute::where('code', 'PPH23')->first();
            if ($pph23Attr) { preg_match('/(\d+(?:\.\d+)?)/', $pph23Attr->name, $m); $pph23Rate = isset($m[1]) ? (float)$m[1] : 2; }
            else { $pph23Rate = 2; }
        }

        // Discount
        $discountMode = $request->discount_mode ?? 'nominal';
        $discountPct  = (float)($request->discount_percentage ?? 0);
        $discountAmt  = (float)($request->discount_amount ?? 0);

        $subtotal = collect($request->items)->sum(fn($i) => $i['qty'] * $i['price']);
        if ($discountMode === 'percentage' && $discountPct > 0) { $discountAmt = $subtotal * $discountPct / 100; }
        $afterDiscount = $subtotal - $discountAmt;

        $taxAmount   = $isPpn   ? ($afterDiscount * $ppnRate   / 100) : 0;
        $pph23Amount = $isPph23 ? ($afterDiscount * $pph23Rate / 100) : 0;
        $grandTotal  = $afterDiscount + $taxAmount - $pph23Amount;
        $unpaidBalance = max(0, $grandTotal - $invoice->total_paid);

        DB::transaction(function () use ($invoice, $request, $isPpn, $ppnRate, $isPph23, $pph23Rate, $pph23Amount, $discountAmt, $discountPct, $grandTotal, $unpaidBalance) {
            $invoice->update([
                'bank_account_id'     => $request->bank_account_id,
                'company_id'          => $request->company_id,
                'is_ppn'              => $isPpn,
                'tax_rate_value'      => $ppnRate,
                'is_pph23'            => $isPph23,
                'pph23_rate'          => $pph23Rate,
                'pph23_amount'        => $pph23Amount,
                'discount_amount'     => $discountAmt,
                'discount_percentage' => $discountPct,
                'grand_total'         => $grandTotal,
                'unpaid_balance'      => $unpaidBalance,
                'due_date'            => $request->due_date,
                'notes'               => $request->notes,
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
        abort_unless(auth()->user()->can('delete invoices'), 403);
        $invoice = Invoice::findOrFail($id);
        $invoice->delete();
        return response()->json(['success' => true, 'message' => 'Invoice ' . $invoice->invoice_no . ' berhasil dihapus.']);
    }

    public function exportPdf($id)
        {
            $invoice = Invoice::with([
                'items',
                'po.supplier',
                'po.customer',
                'bankAccount.bank',
                'taxAttribute',
                'company',
            ])->findOrFail($id);

            $supplier = $invoice->po->supplier ?? null;
            $customer = $invoice->po->customer ?? null;
            $bank     = $invoice->bankAccount  ?? null;
            $company  = $invoice->company      ?? null;

            // Logo dari company, fallback ke assets/logo.png
            $logoPath = public_path('assets/logo.png');
            if ($company && $company->logo_path) {
                $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $company->logo_path), '/'));
                if (file_exists($companyLogo)) {
                    $logoPath = $companyLogo;
                }
            }

            // Ambil warna dari company, fallback ke biru default
            $companyColor = ($company && $company->color) ? ltrim($company->color, '#') : '005496';
            $hexR = hexdec(substr($companyColor, 0, 2));
            $hexG = hexdec(substr($companyColor, 2, 2));
            $hexB = hexdec(substr($companyColor, 4, 2));
            $blue  = [$hexR, $hexG, $hexB];
            // Light version: blend 70% white
            $lblue = [
                (int)($hexR + (255 - $hexR) * 0.7),
                (int)($hexG + (255 - $hexG) * 0.7),
                (int)($hexB + (255 - $hexB) * 0.7),
            ];
            $white = [255, 255, 255];
            $pw = 210; $lm = 15; $rm = 15; $printW = $pw - $lm - $rm;

            \Fpdf::AddPage('P', 'A4');
            \Fpdf::SetMargins($lm, $lm, $rm);
            \Fpdf::SetAutoPageBreak(true, 15);
            \Fpdf::AliasNbPages();

            // ── HEADER PUTIH + GARIS BAWAH HITAM ────────────────────────────────
            \Fpdf::SetDrawColor(0, 0, 0);
            \Fpdf::SetLineWidth(0.4);
            \Fpdf::Line($lm, 40, $pw - $rm, 40);

            if (file_exists($logoPath)) {
                \Fpdf::Image($logoPath, $lm + 2, 12, 30);
            }

            // Judul teks biru
            $typeTop = $invoice->type === 'PROFORMA' ? 'PROFORMA' : '';
            \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetFont('Arial', 'B', 22);
            \Fpdf::SetXY($lm + 55, 13);
            \Fpdf::Cell($printW - 55, 11, $typeTop, 0, 1, 'R');
            \Fpdf::SetX($lm + 55);
            \Fpdf::Cell($printW - 55, 11, 'INVOICE', 0, 1, 'R');

            // margin bottom header = 20px → section berikutnya mulai di 48 + 8 = 56 (garis di 48, padding 8)
            $sectionY = 44; // Y mulai section info

            // ── BLOK INFO INVOICE: outline biru, teks HITAM ──────────────────────
            $infoBoxX = $lm + $printW / 2;
            $infoBoxW = $printW / 2;
            \Fpdf::SetFillColor(...$white);
            \Fpdf::SetDrawColor(...$white);
            \Fpdf::SetLineWidth(0);
            \Fpdf::Rect($infoBoxX, $sectionY, $infoBoxW, 32, 'D');

            \Fpdf::SetTextColor(0, 0, 0); // teks hitam
            $infoRows = [
                ['No.',          $invoice->invoice_no],
                ['Tgl. Invoice', $invoice->created_at->format('d M Y')],
                ['Jatuh Tempo',  $invoice->due_date ? $invoice->due_date->format('d M Y') : '-'],
                ['Tgl. PO',      $invoice->po && $invoice->po->po_date ? \Carbon\Carbon::parse($invoice->po->po_date)->format('d M Y') : '-'],
                ['No. PO',       $invoice->po->po_number ?? '-'],
            ];
            $iy = $sectionY + 1.5;
            foreach ($infoRows as $r) {
                \Fpdf::SetFont('Arial', 'B', 7);
                \Fpdf::SetXY($infoBoxX + 2, $iy);
                \Fpdf::Cell(28, 5.5, $r[0], 0, 0, 'L');
                \Fpdf::Cell(3,  5.5, ':', 0, 0, 'C');
                \Fpdf::SetFont('Arial', '', 7);
                \Fpdf::Cell($infoBoxW - 35, 5.5, $r[1], 0, 0, 'R');
                $iy += 6;
            }

            // ── CONTACT DETAILS (kiri, sejajar blok info) ────────────────────────
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetDrawColor(0, 0, 0);
            \Fpdf::SetLineWidth(0.2);
            \Fpdf::SetFont('Arial', 'B', 7);
            \Fpdf::SetXY($lm, $sectionY);
            \Fpdf::Cell(80, 5, 'CONTACT DETAILS', 0, 1, 'L');
            foreach ([['Telepon', $company->phone ?? '-'], ['Email', $company->email ?? '-']] as $r) {
                \Fpdf::SetX($lm);
                \Fpdf::SetFont('Arial', 'B', 7);
                \Fpdf::Cell(18, 5, $r[0], 0, 0, 'L');
                \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
                \Fpdf::SetFont('Arial', '', 7);
                \Fpdf::Cell(60, 5, $r[1], 0, 1, 'L');
            }

            // ── KEPADA (customer) + TOTAL AMOUNT ─────────────────────────────────
            // Hitung tinggi kotak biru muda secara dinamis sesuai konten
            $halfW  = $printW / 2 - 3;
            $kepY   = $sectionY + 32 + 4; // tepat di bawah info box + gap 4

            $toName    = $customer
                ? ($customer->greeting ? $customer->greeting . ' ' . $customer->nama_customer : $customer->nama_customer)
                : ($supplier ? ($supplier->prefix ? $supplier->prefix . ' ' . $supplier->supplier_name : $supplier->supplier_name) : '-');
            $toPhone   = $customer ? ($customer->phone   ?? '-') : ($supplier->phone   ?? '-');
            $toAddress = $customer ? ($customer->address ?? '-') : ($supplier->address ?? '-');

            // Hitung tinggi alamat (estimasi MultiCell)
            $addrLines = ceil(strlen($toAddress) / 38) ?: 1;
            $boxH = 5 + 5 + ($addrLines * 4) + 4; // Kepada + Telepon + Alamat + padding

            \Fpdf::SetFillColor(...$lblue);
            \Fpdf::SetDrawColor(...$lblue);
            \Fpdf::Rect($lm, $kepY, $halfW, $boxH, 'F');

            \Fpdf::SetTextColor(0, 0, 0);
            $toY = $kepY + 2;
            foreach ([['Kepada', $toName], ['Telepon', $toPhone]] as $r) {
                \Fpdf::SetXY($lm + 2, $toY);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell(18, 5, $r[0], 0, 0, 'L');
                \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
                \Fpdf::SetFont('Arial', '', 8);
                \Fpdf::Cell($halfW - 23, 5, $r[1], 0, 0, 'L');
                $toY += 5;
            }
            \Fpdf::SetXY($lm + 2, $toY);
            \Fpdf::SetFont('Arial', 'B', 8);
            \Fpdf::Cell(18, 5, 'Alamat', 0, 0, 'L');
            \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
            \Fpdf::SetFont('Arial', '', 8);
            \Fpdf::SetXY($lm + 23, $toY);
            \Fpdf::MultiCell($halfW - 25, 4, $toAddress, 0, 'L');

            // Total Amount kanan — sejajar dengan kotak kepada
            $rightBoxX = $lm + $halfW + 6;
            $rightBoxW = $printW - $halfW - 6;
            \Fpdf::SetFont('Arial', 'B', 8);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetXY($rightBoxX, $kepY + 2);
            \Fpdf::Cell($rightBoxW, 5, 'TOTAL YANG HARUS DIBAYAR', 0, 1, 'C');
            \Fpdf::SetFont('Arial', 'B', 18);
            \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetXY($rightBoxX, $kepY + 8);
            \Fpdf::Cell($rightBoxW, 10, number_format($invoice->grand_total, 0, ',', '.'), 0, 1, 'C');

            // Y setelah kedua kolom selesai + gap 4
            \Fpdf::SetY($kepY + $boxH + 4);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetDrawColor(0, 0, 0);

            // ── TABEL ITEMS ───────────────────────────────────────────────────────
            $cW    = [$printW - 85, 18, 18, 25, 24];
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

            \Fpdf::SetLineWidth(0.3);
            \Fpdf::SetDrawColor(...$blue);
            \Fpdf::Line($lm, \Fpdf::GetY(), $pw - $rm, \Fpdf::GetY());
            \Fpdf::Ln(3);

            // ── PAYMENT METHOD (kiri) + SUMMARY (kanan) ───────────────────────────
            $pmW  = $halfW;
            $sumX = $lm + $pmW + 6;
            $sumW = $printW - $pmW - 6;
            $secY = \Fpdf::GetY();

            \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetFont('Arial', 'B', 9);
            \Fpdf::SetXY($lm, $secY);
            \Fpdf::Cell($pmW, 5, 'METODE PEMBAYARAN', 0, 1, 'L');
            \Fpdf::SetTextColor(0, 0, 0);
            foreach ([
                ['Nama Bank',    $bank->bank->bank_name ?? '-'],
                ['No. Rekening', $bank->account_number  ?? '-'],
                ['Atas Nama',    $bank->account_name    ?? '-'],
            ] as $r) {
                \Fpdf::SetX($lm);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell(28, 5, $r[0], 0, 0, 'L');
                \Fpdf::Cell(3,  5, ':', 0, 0, 'C');
                \Fpdf::SetFont('Arial', '', 8);
                \Fpdf::Cell($pmW - 31, 5, $r[1], 0, 1, 'L');
            }

            // Summary
            $base   = $invoice->type === 'PROFORMA' ? ($invoice->dp_amount ?: $itemsSubtotal) : $itemsSubtotal;
            $taxAmt = $invoice->is_ppn ? ($base * $invoice->tax_rate_value / 100) : 0;
            $sumRows = [['Subtotal', number_format($itemsSubtotal, 0, ',', '.'), false]];
            // Tampilkan baris DP untuk PROFORMA
            if ($invoice->type === 'PROFORMA' && $invoice->dp_amount > 0 && $invoice->dp_percentage < 100) {
                $sumRows[] = ['DP ' . number_format($invoice->dp_percentage, 0) . '%', number_format($invoice->dp_amount, 0, ',', '.'), false];
            }
            if ($invoice->is_ppn) {
                $sumRows[] = ['PPN ' . number_format($invoice->tax_rate_value, 0) . '%', number_format($taxAmt, 0, ',', '.'), false];
            }
            if ($invoice->pph23_amount > 0) {
                $sumRows[] = ['PPh23', '- ' . number_format($invoice->pph23_amount, 0, ',', '.'), false];
            }
            $sumRows[] = ['GRAND TOTAL', number_format($invoice->grand_total, 0, ',', '.'), true];
            $sumRows[] = ['Dibayar',     number_format($invoice->total_paid,  0, ',', '.'), false];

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
                    \Fpdf::SetTextColor(0, 0, 0);
                    \Fpdf::SetFont('Arial', '', 8);
                    \Fpdf::Cell($sumW / 2, 5, $sr[0], 0, 0, 'L');
                    \Fpdf::Cell($sumW / 2, 5, $sr[1], 0, 0, 'R');
                }
                $sy += 5;
            }

            // Sisa Tagihan
            \Fpdf::SetXY($sumX, $sy);
            \Fpdf::SetFillColor(...$blue);
            \Fpdf::SetTextColor(...$white);
            \Fpdf::SetFont('Arial', 'B', 9);
            $sisaLabel = $invoice->unpaid_balance <= 0 ? 'LUNAS' : number_format($invoice->unpaid_balance, 0, ',', '.');
            \Fpdf::Cell($sumW / 2, 6, 'Sisa Tagihan', 0, 0, 'L', true);
            \Fpdf::Cell($sumW / 2, 6, $sisaLabel,     0, 0, 'R', true);
            $sy += 6;

            // Pesan email
            \Fpdf::SetXY($sumX, $sy + 1);
            \Fpdf::SetTextColor(200, 0, 0);
            \Fpdf::SetFont('Arial', 'I', 7);
            
            // Tentukan email berdasarkan company code
            $paymentEmail = 'info@lunaray.id'; 
            if ($company->code === 'DIA') {
                $paymentEmail = 'po.dianindahabadi@gmail.com';
            } elseif ($company->code === 'LCA') {
                $paymentEmail = 'po.lunaraycahyaabadi@gmail.com';
            } elseif (!empty($company->email)) {
                $paymentEmail = $company->email;
            }
            
            \Fpdf::MultiCell($sumW, 4, 'Harap kirimkan bukti pembayaran ke email: ' . $paymentEmail, 0, 'L');

            // Catatan
            \Fpdf::SetTextColor(0, 0, 0);
            if ($invoice->notes) {
                $noteY = max(\Fpdf::GetY() + 1, $sy + 9);
                \Fpdf::SetXY($sumX, $noteY);
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::Cell($sumW, 4, 'Catatan:', 0, 1, 'L');
                \Fpdf::SetXY($sumX, \Fpdf::GetY());
                \Fpdf::SetFont('Arial', '', 8);
                \Fpdf::SetDrawColor(180, 180, 180);
                \Fpdf::MultiCell($sumW, 4, $invoice->notes, 1, 'L');
            }

            // ── FOOTER ────────────────────────────────────────────────────────────
            // Ambil posisi Y terbawah dari kedua kolom
            $leftColY  = \Fpdf::GetY();
            $rightColY = $invoice->notes ? \Fpdf::GetY() : $sy + 14;
            $footY     = max($leftColY, $rightColY) + 6;

            // // Garis atas footer
            // \Fpdf::SetDrawColor(...$blue);
            // \Fpdf::SetLineWidth(0.4);
            // \Fpdf::Line($lm, $footY, $pw - $rm, $footY);
            // $footY += 4;

            // TTD kiri — QR jika sudah ditandatangani, fallback garis + nama
            \Fpdf::SetLineWidth(0.3);
            \Fpdf::SetDrawColor(...$blue);

            if ($invoice->sign_token) {
                $verifyUrl = url('/verify/' . $invoice->sign_token);
                $qrSize    = 20;
                $ttdW      = 50;
                $qrX       = $lm;
                $qrY       = $footY + 2;

                // Generate QR ke temp file sistem (bukan public/storage)
                $qrFile = $this->generateQrTempFile($verifyUrl);
                if ($qrFile) {
                    \Fpdf::Image($qrFile, $qrX, $qrY, $qrSize, $qrSize);
                    @unlink($qrFile);
                }

                // Teks di sebelah kanan QR — "Ditandatangani elektronik:"
                $txtX = $lm + $qrSize + 3;
                $txtW = $ttdW - $qrSize - 3;
                \Fpdf::SetFont('Arial', 'I', 6.5);
                \Fpdf::SetTextColor(80, 80, 80);
                \Fpdf::SetXY($txtX, $qrY + 2);
                \Fpdf::Cell($txtW + 20, 3.5, 'Ditandatangani elektronik:', 0, 1, 'L');

                \Fpdf::SetFont('Arial', 'B', 7);
                \Fpdf::SetTextColor(0, 0, 0);
                \Fpdf::SetX($txtX);
                \Fpdf::Cell($txtW + 20, 3.5, $invoice->signed_by ?? '', 0, 1, 'L');

                \Fpdf::SetFont('Arial', '', 6.5);
                \Fpdf::SetTextColor(80, 80, 80);
                \Fpdf::SetX($txtX);
                \Fpdf::Cell($txtW + 20, 3.5, $invoice->signed_at ? $invoice->signed_at->format('d-m-Y') : '', 0, 1, 'L');
                \Fpdf::SetX($txtX);
                \Fpdf::Cell($txtW + 20, 3.5, $invoice->signed_at ? $invoice->signed_at->format('H:i:s') . ' WIB' : '', 0, 1, 'L');

                // Garis bawah nama
                $nameY = $qrY + $qrSize + 3;
                \Fpdf::SetLineWidth(0.4);
                \Fpdf::SetDrawColor(...$blue);
                \Fpdf::Line($lm, $nameY, $lm + $ttdW + 20, $nameY);

                // Nama bold di bawah garis
                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::SetTextColor(0, 0, 0);
                \Fpdf::SetXY($lm, $nameY + 1.5);
                \Fpdf::Cell($ttdW + 20, 4, strtoupper($invoice->signed_by ?? ''), 0, 1, 'L');

                // Jabatan
                \Fpdf::SetFont('Arial', '', 7);
                \Fpdf::SetTextColor(80, 80, 80);
                \Fpdf::SetX($lm);
                \Fpdf::Cell($ttdW + 20, 3.5, 'Finance', 0, 1, 'L');

            } else {
                // Belum ditandatangani
                \Fpdf::SetFont('Arial', '', 7);
                \Fpdf::SetTextColor(80, 80, 80);
                \Fpdf::SetXY($lm, $footY);
                \Fpdf::Cell(70, 3.5, 'Hormat kami,', 0, 1, 'L');

                \Fpdf::SetLineWidth(0.4);
                \Fpdf::SetDrawColor(...$blue);
                \Fpdf::Line($lm, $footY + 18, $lm + 60, $footY + 18);

                \Fpdf::SetFont('Arial', 'B', 8);
                \Fpdf::SetTextColor(0, 0, 0);
                \Fpdf::SetXY($lm, $footY + 20);
                \Fpdf::Cell(70, 4, strtoupper(auth()->user()->name ?? 'Finance'), 0, 1, 'L');

                \Fpdf::SetFont('Arial', '', 7);
                \Fpdf::SetTextColor(80, 80, 80);
                \Fpdf::SetX($lm);
                \Fpdf::Cell(70, 3.5, 'Finance', 0, 1, 'L');
            }

            // Thank you kanan
            \Fpdf::SetFont('Arial', 'B', 10);
            \Fpdf::SetTextColor(...$blue);
            \Fpdf::SetXY($sumX, $footY + 8);
            \Fpdf::Cell($sumW, 6, 'TERIMA KASIH', 0, 1, 'C');
            \Fpdf::SetFont('Arial', '', 9);
            \Fpdf::SetTextColor(0, 0, 0);
            \Fpdf::SetX($sumX);
            \Fpdf::Cell($sumW, 5, 'Raycorp Team.', 0, 1, 'C');

            $filename = 'Invoice_' . str_replace(['/', '\\', ' '], '_', $invoice->invoice_no) . '.pdf';
            \Fpdf::Output('I', $filename);
            exit;
        }

    public function show($id)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);
        $invoice = Invoice::with([
            'items',
            'po.supplier',
            'po.customer',
            'bankAccount.bank',
            'paymentLogs',
            'taxAttribute',
            'company',
        ])->findOrFail($id);
        $page = 'Detail Invoice';
        $bankAccounts = BankAccount::with('bank')->get();
        return view('pages.admin.finance.invoices.show', compact('invoice', 'page', 'bankAccounts'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('create invoices'), 403);
        $po = null;
        $existingProformas = collect();
        $totalDpPaid = 0;

        if ($request->po_id) {
            $po = PurchaseOrder::with(['items.product.brand', 'items.uom', 'supplier', 'customer', 'currency'])->findOrFail($request->po_id);
            $existingProformas = Invoice::where('po_id', $po->id)->where('type', 'PROFORMA')->with('paymentLogs')->get();
            $totalDpPaid = $this->invoiceService->getTotalDpPaidForPO($po->id);
        }

        $pos         = PurchaseOrder::with('supplier')->orderBy('po_number', 'desc')->get();
        $bankAccounts = BankAccount::with('bank')->get();
        $companies   = \App\Models\Company::all();

        // PPN: ambil dari attribute dengan code TAXS
        $taxAttr     = Attribute::where('code', 'TAXS')->first();
        $ppnRate     = $taxAttr ? (float) filter_var($taxAttr->name, FILTER_SANITIZE_NUMBER_INT) : 11;

        // PPh23: ambil dari attribute dengan code PPH23
        $pph23Attr   = Attribute::where('code', 'PPH23')->first();
        $pph23Rate   = $pph23Attr ? (float) filter_var($pph23Attr->name, FILTER_SANITIZE_NUMBER_INT) : 2;

        $page = 'Buat Invoice';
        return view('pages.admin.finance.invoices.create', compact(
            'page', 'po', 'pos', 'bankAccounts', 'companies',
            'ppnRate', 'pph23Rate', 'existingProformas', 'totalDpPaid'
        ));
    }

    public function generateFromPO(Request $request, $poId)
    {
        $po = PurchaseOrder::with(['items', 'supplier'])->findOrFail($poId);

        $rules = [
            'type'               => 'required|in:PROFORMA,FINAL',
            'ppn_mode'           => 'required|in:0,ppn',
            'bank_account_id'    => 'required|exists:m_bank_account,id',
            'company_id'         => 'nullable|exists:m_company,id',
            'items'              => 'required|array',
            'due_date'           => 'nullable|date',
            'notes'              => 'nullable|string|max:1000',
            'discount_mode'      => 'nullable|in:percentage,nominal',
            'discount_percentage'=> 'nullable|numeric|min:0|max:100',
            'discount_amount'    => 'nullable|numeric|min:0',
            'is_pph23'           => 'nullable|boolean',
        ];

        if ($request->type === 'PROFORMA') {
            $rules['dp_mode']       = 'required|in:percentage,nominal';
            $rules['dp_percentage'] = 'nullable|numeric|min:0|max:100';
            $rules['dp_amount']     = 'nullable|numeric|min:0';
        }

        $request->validate($rules);

        // PPN rate dari attribute code TAXS
        $ppnRate = 0;
        $isPpn   = $request->ppn_mode === 'ppn';
        if ($isPpn) {
            $taxAttr = Attribute::where('code', 'TAXS')->first();
            if ($taxAttr) {
                preg_match('/(\d+(?:\.\d+)?)/', $taxAttr->name, $m);
                $ppnRate = isset($m[1]) ? (float)$m[1] : 11;
            } else {
                $ppnRate = 11;
            }
        }

        // PPh23 rate dari attribute code PPH23
        $isPph23   = (bool)$request->is_pph23;
        $pph23Rate = 0;
        if ($isPph23) {
            $pph23Attr = Attribute::where('code', 'PPH23')->first();
            if ($pph23Attr) {
                preg_match('/(\d+(?:\.\d+)?)/', $pph23Attr->name, $m);
                $pph23Rate = isset($m[1]) ? (float)$m[1] : 2;
            } else {
                $pph23Rate = 2;
            }
        }

        // Discount
        $discountMode = $request->discount_mode ?? 'nominal';
        $discountPct  = (float)($request->discount_percentage ?? 0);
        $discountAmt  = (float)($request->discount_amount ?? 0);

        $data = [
            'is_ppn'              => $isPpn,
            'tax_rate_value'      => $ppnRate,
            'is_pph23'            => $isPph23,
            'pph23_rate'          => $pph23Rate,
            'discount_mode'       => $discountMode,
            'discount_percentage' => $discountPct,
            'discount_amount'     => $discountAmt,
            'bank_account_id'     => $request->bank_account_id,
            'company_id'          => $request->company_id,
            'items'               => $request->items,
            'due_date'            => $request->due_date,
            'notes'               => $request->notes,
        ];

        try {
            if ($request->type === 'PROFORMA') {
                if ($request->dp_mode === 'percentage') {
                    $data['dp_percentage'] = (float)$request->dp_percentage;
                    $data['dp_amount']     = 0;
                } else {
                    $data['dp_percentage'] = 0;
                    $data['dp_amount']     = (float)$request->dp_amount;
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
        abort_unless(auth()->user()->can('generate final invoice'), 403);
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
            'amount_paid'   => 'required|numeric|min:1',
            'payment_date'  => 'nullable|date',
            'evidence_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $path = $request->file('evidence_file')->store('payment_proofs', 'public');

        $data = [
            'invoice_id'    => $invoice->id,
            'amount_paid'   => $request->amount_paid,
            'evidence_file' => $path,
            'notes'         => $request->notes,
        ];
        if ($request->filled('payment_date')) {
            $data['created_at'] = $request->payment_date;
        }

        PaymentLog::create($data);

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

    public function updatePaymentLog(Request $request, $logId)
    {
        $log = PaymentLog::with('invoice')->findOrFail($logId);

        $request->validate([
            'amount_paid'   => 'required|numeric|min:1',
            'payment_date'  => 'nullable|date',
            'evidence_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $data = [
            'amount_paid' => $request->amount_paid,
            'notes'       => $request->notes,
        ];
        if ($request->filled('payment_date')) {
            $data['created_at'] = $request->payment_date;
        }

        // Jika ada file baru, simpan dan hapus yang lama
        if ($request->hasFile('evidence_file')) {
            if ($log->evidence_file && \Storage::disk('public')->exists($log->evidence_file)) {
                \Storage::disk('public')->delete($log->evidence_file);
            }
            $data['evidence_file'] = $request->file('evidence_file')->store('payment_proofs', 'public');
        }

        DB::transaction(function () use ($log, $data) {
            $log->update($data);
            // Recalculate selalu karena nominal bisa berubah
            $this->invoiceService->recalculatePayments($log->invoice);
        });

        return response()->json(['success' => true, 'message' => 'Data pembayaran berhasil diperbarui.']);
    }

    public function deletePaymentLog($logId)
    {
        $log = PaymentLog::with('invoice')->findOrFail($logId);

        DB::transaction(function () use ($log) {
            if ($log->evidence_file && \Storage::disk('public')->exists($log->evidence_file)) {
                \Storage::disk('public')->delete($log->evidence_file);
            }
            $invoice = $log->invoice;
            $log->delete();
            $this->invoiceService->recalculatePayments($invoice);
        });

        return response()->json(['success' => true, 'message' => 'Data pembayaran berhasil dihapus.']);
    }

    public function getBankAccounts()
    {
        return response()->json(BankAccount::with('bank')->get());
    }

    public function getBankAccountsByCompany($companyId)
    {
        $accounts = BankAccount::with('bank')
            ->where('accountable_type', \App\Models\Company::class)
            ->where('accountable_id', $companyId)
            ->get()
            ->map(fn($a) => [
                'id'    => $a->id,
                'label' => ($a->bank->bank_name ?? 'Bank') . ' - ' . $a->account_number . ' (' . $a->account_name . ')',
            ]);
        return response()->json($accounts);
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

    public function generateUploadLink($id)
    {
        $invoice = Invoice::findOrFail($id);

        if (!$invoice->upload_token) {
            $invoice->upload_token = \Illuminate\Support\Str::random(40);
            $invoice->save();
        }

        $link = route('public.invoice.upload', [
            'invoiceId' => $invoice->id,
            'token'     => $invoice->upload_token,
        ]);

        return response()->json(['success' => true, 'link' => $link]);
    }

    public function signInvoice(Request $request, $id)
    {
        $invoice = Invoice::findOrFail($id);
        $user    = auth()->user();

        if ($invoice->sign_token) {
            return response()->json([
                'success'   => false,
                'message'   => 'Invoice sudah ditandatangani sebelumnya.',
                'signed_by' => $invoice->signed_by,
                'signed_at' => $invoice->signed_at?->format('d F Y H:i'),
            ], 400);
        }

        $invoice->sign_token = \Illuminate\Support\Str::random(48);
        $invoice->signed_by  = $user->name;
        $invoice->signed_at  = now();
        $invoice->save();

        return response()->json([
            'success'   => true,
            'message'   => 'Invoice berhasil ditandatangani.',
            'sign_token' => $invoice->sign_token,
            'signed_by'  => $invoice->signed_by,
            'signed_at'  => $invoice->signed_at->format('d F Y H:i'),
        ]);
    }

    private function generateQrTempFile(string $url): ?string
    {
        try {
            $qrApiUrl  = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($url);
            $qrContent = @file_get_contents($qrApiUrl);
            if (!$qrContent) return null;

            $qrImage  = imagecreatefromstring($qrContent);
            if (!$qrImage) return null;

            $logoPath = public_path('assets/logo.png');
            if (file_exists($logoPath)) {
                $logo    = imagecreatefrompng($logoPath);
                $qrW     = imagesx($qrImage);
                $qrH     = imagesy($qrImage);
                $logoW   = imagesx($logo);
                $logoH   = imagesy($logo);
                $logoQrW = (int)($qrW / 5);
                $scale   = $logoQrW / $logoW;
                $logoQrH = (int)($logoH * $scale);
                $fromW   = (int)(($qrW - $logoQrW) / 2);
                $fromH   = (int)(($qrH - $logoQrH) / 2);
                $white   = imagecolorallocate($qrImage, 255, 255, 255);
                imagefilledrectangle($qrImage, $fromW - 5, $fromH - 5, $fromW + $logoQrW + 5, $fromH + $logoQrH + 5, $white);
                imagecopyresampled($qrImage, $logo, $fromW, $fromH, 0, 0, $logoQrW, $logoQrH, $logoW, $logoH);
                imagedestroy($logo);
            }

            // Simpan ke temp dir sistem, bukan public/storage
            $tmpFile = tempnam(sys_get_temp_dir(), 'qr_inv_') . '.png';
            imagepng($qrImage, $tmpFile);
            imagedestroy($qrImage);

            return $tmpFile;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function searchInvoices(Request $request)
    {
        $q = $request->get('q', '');
        $invoices = Invoice::where('invoice_no', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'invoice_no']);

        $results = $invoices->map(fn($inv) => [
            'id'   => $inv->id,
            'text' => $inv->invoice_no,
        ]);

        return response()->json(['results' => $results]);
    }

    public function searchPos(Request $request)
    {
        $q = $request->get('q', '');
        $pos = PurchaseOrder::where('po_number', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'po_number']);

        $results = $pos->map(fn($po) => [
            'id'   => $po->id,
            'text' => $po->po_number,
        ]);

        return response()->json(['results' => $results]);
    }

    public function searchCustomers(Request $request)
    {
        $q = $request->get('q', '');
        $customers = Customer::where('nama_customer', 'like', "%{$q}%")
            ->limit(20)
            ->get(['id', 'nama_customer', 'code_cust']);

        $results = $customers->map(fn($c) => [
            'id'   => $c->id,
            'text' => $c->nama_customer . ($c->code_cust ? ' [' . $c->code_cust . ']' : ''),
        ]);

        return response()->json(['results' => $results]);
    }
}
