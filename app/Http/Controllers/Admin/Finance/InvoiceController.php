<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PaymentLog;
use App\Models\BankAccount;
use App\Models\MasterData\Attribute;
use App\Fpdf\InvoicePrintFpdf;
use App\Services\InvoiceService;
use Carbon\Carbon;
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

            // Filter kustom
            if ($v = trim((string) $request->get('f_invoice_no'))) {
                $data->where('t_invoices.invoice_no', 'like', "%{$v}%");
            }
            if ($v = trim((string) $request->get('f_po'))) {
                $data->where('t_purchase_orders.po_number', 'like', "%{$v}%");
            }
            if ($v = $request->get('f_supplier')) {
                $data->where('t_purchase_orders.supplier_id', $v);
            }
            if ($v = trim((string) $request->get('f_customer'))) {
                $data->where(function ($q) use ($v) {
                    $q->where('m_customer.nama_customer', 'like', "%{$v}%")
                      ->orWhere('m_customer.code_cust', 'like', "%{$v}%");
                });
            }
            if (in_array($request->get('f_type'), ['PROFORMA', 'FINAL'], true)) {
                $data->where('t_invoices.type', $request->get('f_type'));
            }
            if ($request->get('f_ppn') === '1') {
                $data->where('t_invoices.is_ppn', 1);
            } elseif ($request->get('f_ppn') === '0') {
                $data->where(function ($q) {
                    $q->whereNull('t_invoices.is_ppn')->orWhere('t_invoices.is_ppn', 0);
                });
            }
            switch ($request->get('f_status')) {
                case 'lunas':
                    $data->where('t_invoices.unpaid_balance', '<=', 0)->where('t_invoices.grand_total', '>', 0);
                    break;
                case 'sebagian':
                    $data->where('t_invoices.total_paid', '>', 0)->where('t_invoices.unpaid_balance', '>', 0);
                    break;
                case 'belum':
                    $data->where(function ($q) {
                        $q->whereNull('t_invoices.total_paid')->orWhere('t_invoices.total_paid', '<=', 0);
                    })->where(function ($q) {
                        $q->where('t_invoices.unpaid_balance', '>', 0)->orWhere('t_invoices.grand_total', '<=', 0);
                    });
                    break;
            }
            if ($v = $request->get('f_tgl_awal')) {
                $data->whereDate('t_invoices.created_at', '>=', $v);
            }
            if ($v = $request->get('f_tgl_akhir')) {
                $data->whereDate('t_invoices.created_at', '<=', $v);
            }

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
                    if ($row->type === 'PROFORMA' && $row->closed_at) {
                        $html .= '<tr><td>Sisa</td><td class="text-right"><span class="label label-default">SUDAH DITAGIHKAN DI FINAL</span></td></tr>';
                    } else {
                        $html .= '<tr><td>Sisa</td><td class="text-right ' . $sisaClass . '">Rp ' . $sisa . '</td></tr>';
                    }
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

        // Hanya supplier yang muncul di data invoice
        $suppliers = \App\Models\Supplier::whereIn('id', function ($q) {
                $q->select('t_purchase_orders.supplier_id')
                  ->from('t_purchase_orders')
                  ->join('t_invoices', 't_invoices.po_id', '=', 't_purchase_orders.id')
                  ->whereNotNull('t_purchase_orders.supplier_id');
            })
            ->orderBy('supplier_name')
            ->get(['id', 'supplier_name']);

        $page = 'Daftar Invoice';
        return view('pages.admin.finance.invoices.index', compact('page', 'pos', 'bankAccounts', 'taxes', 'defaultTaxId', 'suppliers'));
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
            'po.category',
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
            'link' => [
                'font' => ['color' => ['rgb' => '1F4E79'], 'size' => 10, 'underline' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
        ];

        $hdrCols = [
            'No', 'PO ORDER NUMBER', 'PO CATEGORY', 'INVOICE NUMBER', 'MONTH', 'INVOICE DATE',
            'INVOICE DUE DATE', 'BRAND', 'CUSTOMOR', 'DESCRIPTION', 'NETTO',
            'UNIT', 'QTY', 'PRICE', 'TOTAL', 'PPN',
            'GRAND TOTAL', 'DP', 'PAID', 'KURANG BAYAR', '',
            'KETERANGAN', 'NOMINAL PEMBAYARAN', 'STATUS VERIFIKASI', 'LINK BUKTI',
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
            $poCategory = optional(optional($inv->po)->category)->name ?? '-';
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
                    $poCategory,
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
                    '', '', '', '', '', '', '', '', '', '',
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
            $totalQty = (float) $inv->items->sum('qty');

            for ($c = 1; $c <= count($hdrCols); $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $hs->getStyle($col . $row)->applyFromArray($styles['summary']);
            }

            $hs->mergeCells('B' . $row . ':K' . $row);
            $hs->setCellValue('B' . $row, 'Total Keseluruhan');
            $hs->getStyle('B' . $row)->applyFromArray($styles['summaryLabel']);

            $vals = [
                13 => $totalQty,
                15 => $subtotalItems,
                16 => $ppnAmt,
                17 => (float) $inv->grand_total,
                18 => (float) $inv->dp_amount,
                19 => (float) $inv->total_paid,
                20 => (float) $inv->unpaid_balance,
            ];
            foreach ($vals as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($styles['summaryCurrency']);
            }

            $row++;

            // ── Payment rows per invoice ──
            foreach ($inv->paymentLogs as $log) {
                $paidDate = $log->created_at ? $log->created_at->format('d/m/Y') : '';
                $paymentDesc = $log->verified_at ? 'LUNAS ' . $paidDate : 'DP ' . ($inv->dp_percentage ?? '') . '% ' . $paidDate;
                $evidenceUrl = $log->evidence_file ? url(Storage::url($log->evidence_file)) : '';
                $isVerified = $log->verified_at ? 'Terverifikasi' : 'Belum';

                $payData = [
                    '', '', '', '', '', '', '',
                    '', '', '', '', '', '', '',
                    '', '', '', '', '', '', '',
                    $paymentDesc,
                    (float) $log->amount_paid,
                    $isVerified,
                    $evidenceUrl,
                ];

                foreach ($payData as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $hs->setCellValue($cell, $val);
                    $hs->getStyle($cell)->applyFromArray($styles['cell']);
                }

                $hs->getStyle(Coordinate::stringFromColumnIndex(23) . $row)->applyFromArray($styles['currency']);

                if ($evidenceUrl) {
                    $hs->getCell(Coordinate::stringFromColumnIndex(26) . $row)->getHyperlink()->setUrl($evidenceUrl);
                    $hs->getStyle(Coordinate::stringFromColumnIndex(26) . $row)->applyFromArray($styles['link']);
                }

                $row++;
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
            'po.category',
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

        // ────────────────────────────────────────────────────────
        // SHEET 1: INVOICE DETAIL (combined header + item + payment)
        // ────────────────────────────────────────────────────────
        $hs = $spreadsheet->getActiveSheet();
        $hs->setTitle('Invoice Detail');

        $hdrCols = [
            'No', 'PO ORDER NUMBER', 'PO CATEGORY', 'INVOICE NUMBER', 'MONTH', 'INVOICE DATE',
            'INVOICE DUE DATE', 'BRAND', 'CUSTOMOR', 'DESCRIPTION', 'NETTO',
            'UNIT', 'QTY', 'PRICE', 'TOTAL', 'PPN',
            'GRAND TOTAL', 'DP', 'PAID', 'KURANG BAYAR', '',
            'KETERANGAN', 'NOMINAL PEMBAYARAN', 'STATUS VERIFIKASI', 'LINK BUKTI',
        ];

        $colCount = count($hdrCols);
        foreach ($hdrCols as $i => $title) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hs->setCellValue($col . '1', $title);
            $hs->getStyle($col . '1')->applyFromArray($styles['header']);
            $hs->getColumnDimension($col)->setAutoSize(true);
        }

        $hs->freezePane('A2');

        $row = 2;
        $no = 1;

        foreach ($invoices as $inv) {
            $brandName = optional(optional($inv->po)->brand)->brand_name ?? '-';
            $custName  = optional(optional($inv->po)->customer)->nama_customer ?? '-';
            $poCategory = optional(optional($inv->po)->category)->name ?? '-';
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
                    $poCategory,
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
                    '', '', '', '', '', '', '', '', '', '',
                ];

                foreach ($data as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $hs->setCellValue($cell, $val);
                    $hs->getStyle($cell)->applyFromArray($useAlt ? $styles['cellAlt'] : $styles['cell']);
                }

                $row++;
            }

            // ── Summary row ──
            $totalQty = (float) $inv->items->sum('qty');

            for ($c = 1; $c <= $colCount; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $hs->getStyle($col . $row)->applyFromArray($styles['summary']);
            }

            $hs->mergeCells('B' . $row . ':K' . $row);
            $hs->setCellValue('B' . $row, 'Total Keseluruhan');
            $hs->getStyle('B' . $row)->applyFromArray($styles['summaryLabel']);

            $vals = [
                13 => $totalQty,
                15 => $subtotalItems,
                16 => $ppnAmt,
                17 => (float) $inv->grand_total,
                18 => (float) $inv->dp_amount,
                19 => (float) $inv->total_paid,
                20 => (float) $inv->unpaid_balance,
            ];
            foreach ($vals as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx);
                $cell = $col . $row;
                $hs->setCellValue($cell, $val);
                $hs->getStyle($cell)->applyFromArray($styles['summaryCurrency']);
            }

            $row++;

            // ── Payment rows per invoice ──
            foreach ($inv->paymentLogs as $log) {
                $paidDate = $log->created_at ? $log->created_at->format('d/m/Y') : '';
                $paymentDesc = $log->verified_at ? 'LUNAS ' . $paidDate : 'DP ' . ($inv->dp_percentage ?? '') . '% ' . $paidDate;
                $evidenceUrl = $log->evidence_file ? url(Storage::url($log->evidence_file)) : '';
                $isVerified = $log->verified_at ? 'Terverifikasi' : 'Belum';

                $payData = [
                    '', '', '', '', '', '', '',
                    '', '', '', '', '', '', '',
                    '', '', '', '', '', '', '',
                    $paymentDesc,
                    (float) $log->amount_paid,
                    $isVerified,
                    $evidenceUrl,
                ];

                foreach ($payData as $j => $val) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $cell = $col . $row;
                    $hs->setCellValue($cell, $val);
                    $hs->getStyle($cell)->applyFromArray($styles['cell']);
                }

                $hs->getStyle(Coordinate::stringFromColumnIndex(23) . $row)->applyFromArray($styles['currency']);

                if ($evidenceUrl) {
                    $hs->getCell(Coordinate::stringFromColumnIndex(26) . $row)->getHyperlink()->setUrl($evidenceUrl);
                    $hs->getStyle(Coordinate::stringFromColumnIndex(26) . $row)->applyFromArray($styles['link']);
                }

                $row++;
            }
        }

        // Auto-size & auto-filter
        foreach (range(1, $colCount) as $ci) {
            $hs->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $hs->setAutoFilter("A1:{$lastCol}1");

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
        $invoice = Invoice::with([
            'items',
            'po.items.brand',
            'po.items.product.brand',
            'po.items.ingredient',
            'po.items.packaging',
            'po.brand',
            'po.supplier',
            'bankAccount.bank',
            'taxAttribute',
            'company',
        ])->findOrFail($id);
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
            'invoice_no'          => 'required|string|max:255|unique:t_invoices,invoice_no,' . $invoice->id,
            'bank_account_id'     => 'required|exists:m_bank_account,id',
            'company_id'          => 'nullable|exists:m_company,id',
            'ppn_mode'            => 'required|in:0,ppn',
            'dp_mode'             => 'nullable|in:percentage,nominal',
            'dp_percentage'       => 'nullable|numeric|min:0|max:100',
            'dp_amount'           => 'nullable|numeric|min:0',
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

        // DP
        $dpMode  = $request->dp_mode ?? 'percentage';
        $dpPct   = (float)($request->dp_percentage ?? 0);
        $dpAmt   = (float)($request->dp_amount ?? 0);

        $subtotal = collect($request->items)->sum(fn($i) => $i['qty'] * $i['price']);
        if ($discountMode === 'percentage' && $discountPct > 0) { $discountAmt = $subtotal * $discountPct / 100; }
        $afterDiscount = $subtotal - $discountAmt;

        // DP: sama seperti createProformaFromPO -> DP dihitung dari afterDiscount (bukan grand total)
        if ($dpMode === 'percentage' && $dpPct > 0) {
            $dpAmt = $afterDiscount * $dpPct / 100;
        }
        if ($dpAmt <= 0) {
            $dpAmt   = $afterDiscount;
            $dpPct   = 100;
        }

        // PPN pada dasar DP (sama seperti create)
        $taxAmount   = $isPpn   ? ($dpAmt * $ppnRate   / 100) : 0;

        // PPh23 pada dasar DP (sama seperti create)
        $pph23Amount = $isPph23 ? ($dpAmt * $pph23Rate / 100) : 0;

        // Grand Total = DP + PPN - PPh23 (sama seperti create)
        $grandTotal  = $dpAmt + $taxAmount - $pph23Amount;

        $unpaidBalance = max(0, $grandTotal - $invoice->total_paid);

        DB::transaction(function () use ($invoice, $request, $isPpn, $ppnRate, $isPph23, $pph23Rate, $pph23Amount, $discountAmt, $discountPct, $dpPct, $dpAmt, $grandTotal, $unpaidBalance) {
            $invoice->update([
                'invoice_no'          => $request->invoice_no,
                'bank_account_id'     => $request->bank_account_id,
                'company_id'          => $request->company_id,
                'is_ppn'              => $isPpn,
                'tax_rate_value'      => $ppnRate,
                'is_pph23'            => $isPph23,
                'pph23_rate'          => $pph23Rate,
                'pph23_amount'        => $pph23Amount,
                'discount_amount'     => $discountAmt,
                'discount_percentage' => $discountPct,
                'dp_percentage'       => $dpPct,
                'dp_amount'           => $dpAmt,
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
            'po.items.brand',
            'po.items.product.brand',
            'po.items.ingredient',
            'po.items.packaging',
            'po.brand',
            'po.supplier',
            'po.customer',
            'po.category',
            'bankAccount.bank',
            'taxAttribute',
            'company',
            'finalInvoice',
        ])->findOrFail($id);

        $pdf = new InvoicePrintFpdf($invoice);
        $content = $pdf->build();

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->getFilename() . '"',
        ]);
    }

    public function show($id)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);
        $invoice = Invoice::with([
            'items',
            'po.items.brand',
            'po.items.product.brand',
            'po.items.ingredient',
            'po.items.packaging',
            'po.brand',
            'po.supplier',
            'po.customer',
            'po.category',
            'bankAccount.bank',
            'paymentLogs.receipt',
            'taxAttribute',
            'company',
            'finalInvoice',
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
            $po = PurchaseOrder::with(['items.brand', 'items.product.brand', 'items.uom', 'items.ingredient', 'items.packaging.product.brand', 'items.packaging.uom', 'items.packaging.supplier', 'items.formula', 'brand', 'supplier', 'customer', 'currency'])->findOrFail($request->po_id);
            $existingProformas = Invoice::where('po_id', $po->id)->where('type', 'PROFORMA')->with('paymentLogs')->get();
            $totalDpPaid = $this->invoiceService->getTotalDpPaidForPO($po->id);
        }

        $bankAccounts = BankAccount::with('bank')->get();
        $companies   = \App\Models\Company::all();

        // PPN: ambil dari attribute dengan code TAXS
        $taxAttr     = Attribute::where('code', 'TAXS')->first();
        $ppnRate     = $taxAttr ? (float) filter_var($taxAttr->name, FILTER_SANITIZE_NUMBER_INT) : 11;

        // PPh23: ambil dari attribute dengan code PPH23
        $pph23Attr   = Attribute::where('code', 'PPH23')->first();
        $pph23Rate   = $pph23Attr ? (float) filter_var($pph23Attr->name, FILTER_SANITIZE_NUMBER_INT) : 2;

        $page = 'Buat Invoice';
        $defaultType = (!$po || $existingProformas->count() == 0) ? 'PROFORMA' : 'FINAL';
        $defaultInvoiceNo = $po ? $this->invoiceService->generateNumber($defaultType, $po->supplier->supplier_code ?? 'SUPP', (bool) $po->tax_status) : '';

        return view('pages.admin.finance.invoices.create', compact(
            'page', 'po', 'bankAccounts', 'companies',
            'ppnRate', 'pph23Rate', 'existingProformas', 'totalDpPaid',
            'defaultInvoiceNo'
        ));
    }

    public function purchaseOrderOptions(Request $request)
    {
        abort_unless(auth()->user()->can('create invoices'), 403);

        $request->validate([
            'q' => 'nullable|string|max:100',
        ]);

        $pos = PurchaseOrder::query()
            ->select(['id', 'po_number', 'supplier_id', 'tax_status'])
            ->with(['supplier:id,supplier_code,supplier_name,prefix'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(function ($sub) use ($q) {
                    $sub->where('po_number', 'like', "%{$q}%")
                        ->orWhereHas('supplier', function ($supplier) use ($q) {
                            $supplier->where('supplier_name', 'like', "%{$q}%")
                                ->orWhere('supplier_code', 'like', "%{$q}%");
                        });
                });
            })
            ->orderByDesc('po_number')
            ->paginate(20);

        $results = $pos->getCollection()->map(function ($po) {
            $supplierLabel = $po->supplier
                ? (($po->supplier->prefix ? $po->supplier->prefix . ' ' : '') . $po->supplier->supplier_name)
                : '-';

            return [
                'id'            => $po->id,
                'text'          => $po->po_number . ' — ' . $supplierLabel,
                'po_number'     => $po->po_number,
                'supplier_code' => $po->supplier->supplier_code ?? 'SUPP',
                'supplier_name' => $supplierLabel,
                'tax_status'    => (int) $po->tax_status,
            ];
        });

        return response()->json([
            'results'    => $results,
            'pagination' => ['more' => $pos->hasMorePages()],
        ]);
    }

    public function previewInvoiceNo(Request $request)
    {
        abort_unless(auth()->user()->can('create invoices'), 403);

        $request->validate([
            'type'          => 'required|in:PROFORMA,FINAL',
            'supplier_code' => 'nullable|string|max:50',
            'is_ppn'        => 'nullable|boolean',
        ]);

        $options = $this->invoiceService->generateNumberOptions(
            $request->type,
            $request->supplier_code ?: 'SUPP',
            $request->boolean('is_ppn'),
            5
        );

        return response()->json([
            'invoice_no' => $options[0] ?? null,
            'options'    => $options,
        ]);
    }

    public function usedInvoiceNumbers(Request $request)
    {
        abort_unless(auth()->user()->can('create invoices'), 403);

        $request->validate([
            'supplier_code' => 'required|string|max:50',
            'type'          => 'required|in:PROFORMA,FINAL',
            'is_ppn'        => 'nullable|boolean',
        ]);

        return response()->json([
            'period'        => Carbon::now()->translatedFormat('F Y'),
            'supplier_code' => $request->supplier_code,
            'type'          => $request->type,
            'is_ppn'        => $request->boolean('is_ppn'),
            'invoices'      => $this->invoiceService->getUsedInvoicesForMonth(
                $request->supplier_code,
                $request->type,
                $request->boolean('is_ppn')
            ),
        ]);
    }

    public function checkInvoiceNo(Request $request)
    {
        abort_unless(auth()->check(), 403);

        $request->validate([
            'invoice_no' => 'required|string|max:255',
            'id'         => 'nullable|integer',
        ]);

        $exists = Invoice::where('invoice_no', $request->invoice_no)
            ->when($request->id, fn ($q) => $q->where('id', '!=', $request->id))
            ->exists();

        return response()->json([
            'unique' => !$exists,
            'exists' => $exists,
        ]);
    }

    public function generateFromPO(Request $request, $poId)
    {
        $po = PurchaseOrder::with(['items', 'supplier'])->findOrFail($poId);

        $rules = [
            'type'               => 'required|in:PROFORMA,FINAL',
            'invoice_no'         => 'nullable|string|max:255|unique:t_invoices,invoice_no',
            'ppn_mode'           => 'required|in:0,ppn',
            'bank_account_id'    => 'required|exists:m_bank_account,id',
            'company_id'         => 'nullable|exists:m_company,id',
            'items'              => 'required|array',
            'due_date'           => 'nullable|date',
            'notes'              => 'nullable|string|max:1000',
            'include_proformas'  => 'nullable|boolean',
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
            'invoice_no'          => $request->filled('invoice_no') ? trim($request->invoice_no) : null,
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
            'due_date'           => $request->due_date,
            'notes'              => $request->notes,
            'include_proformas'  => $request->boolean('include_proformas'),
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
            'evidence_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $path = $request->hasFile('evidence_file') ? $request->file('evidence_file')->store('payment_proofs', 'public') : null;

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

    /**
     * Cetak kuitansi PDF (FPDF) - ukuran thermal printer 80mm.
     */
    public function receiptPrintPdf($logId, Request $request)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);

        $ttd = $request->boolean('ttd');

        $log = PaymentLog::with([
            'invoice.items',
            'invoice.po.supplier',
            'invoice.po.customer',
            'invoice.company',
            'receipt',
        ])->findOrFail($logId);

        if (!$log->verified_at) {
            abort(403, 'Kuitansi hanya bisa dicetak untuk pembayaran yang sudah diverifikasi.');
        }

        $receipt = $log->receipt;
        if (!$receipt) {
            $receipt = DB::transaction(function () use ($log) {
                $invoice  = $log->invoice;
                $supplier = $invoice->po->supplier ?? null;
                $supplierId = $supplier?->id;
                $year = (int) now()->format('Y');

                $maxSeq = \App\Models\Receipt::where('supplier_id', $supplierId)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->max('sequence');

                $seq = ((int) $maxSeq) + 1;

                $code = $supplier->supplier_code ?? 'UMUM';
                $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?: 'UMUM');
                $yy = substr((string) $year, -2);
                $receiptNo = $code . $yy . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                while (\App\Models\Receipt::where('receipt_no', $receiptNo)->exists()) {
                    $seq++;
                    $receiptNo = $code . $yy . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
                }

                $itemsText = $invoice->items
                    ->map(fn($it) => $it->display_description ?? $it->description)
                    ->filter()
                    ->implode(', ');

                $customer = $invoice->po->customer ?? null;
                $receivedFrom = $customer?->full_name
                    ?? trim(($customer?->greeting ? $customer->greeting . ' ' : '') . ($customer?->nama_customer ?? ''))
                    ?: ($invoice->company->nama ?? '-');

                do {
                    $verifyCode = strtoupper(\Illuminate\Support\Str::random(8))
                        . '-' . now()->format('ymd')
                        . '-' . strtoupper(\Illuminate\Support\Str::random(6));
                } while (\App\Models\Receipt::where('verify_code', $verifyCode)->exists());

                return \App\Models\Receipt::create([
                    'payment_log_id' => $log->id,
                    'invoice_id'     => $invoice->id,
                    'supplier_id'    => $supplierId,
                    'receipt_no'     => $receiptNo,
                    'sequence'       => $seq,
                    'year'           => $year,
                    'received_from'  => $receivedFrom,
                    'for_payment'    => $itemsText,
                    'amount'         => $log->amount_paid,
                    'issued_date'    => now()->toDateString(),
                    'verify_code'    => $verifyCode,
                    'signed_by'      => auth()->user()->name,
                    'signed_at'      => now(),
                ]);
            });

            $log->load('receipt');
            $receipt = $log->receipt;
        }

        $receipt->load(['invoice.items', 'invoice.po.supplier', 'invoice.po.customer', 'invoice.company', 'supplier', 'paymentLog']);

        $pdf = new \App\Fpdf\ReceiptPrintFpdf($receipt, $ttd);
        $output = $pdf->build();
        $filename = $pdf->getFilename();

        return response($output)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    /**
     * Edit data kuitansi. Nomor urut dihitung ulang jika tahun terbit berubah.
     */
    public function updateReceipt(Request $request, $receiptId)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);

        $receipt = \App\Models\Receipt::with(['invoice.po.supplier'])->findOrFail($receiptId);

        $request->validate([
            'received_from' => 'required|string|max:255',
            'for_payment'   => 'nullable|string',
            'amount'        => 'required|numeric|min:1',
            'issued_date'   => 'required|date',
            'signed_by'     => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request, $receipt) {
            $newYear = (int) \Carbon\Carbon::parse($request->issued_date)->format('Y');

            $data = [
                'received_from' => $request->received_from,
                'for_payment'   => $request->for_payment,
                'amount'        => $request->amount,
                'issued_date'   => $request->issued_date,
                'signed_by'     => $request->signed_by,
                'updated_by'    => auth()->id(),
            ];

            // Jika ganti tahun -> reset & hitung ulang nomor per supplier
            if ($newYear !== (int) $receipt->year) {
                $supplier = $receipt->supplier ?? $receipt->invoice->po->supplier ?? null;
                $supplierId = $supplier?->id;

                $maxSeq = \App\Models\Receipt::where('supplier_id', $supplierId)
                    ->where('year', $newYear)
                    ->where('id', '!=', $receipt->id)
                    ->lockForUpdate()
                    ->max('sequence');

                $seq = ((int) $maxSeq) + 1;
                $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', ($supplier->supplier_code ?? 'UMUM')) ?: 'UMUM');
                $yy = substr((string) $newYear, -2);
                $receiptNo = $code . $yy . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
                while (\App\Models\Receipt::where('receipt_no', $receiptNo)->where('id', '!=', $receipt->id)->exists()) {
                    $seq++;
                    $receiptNo = $code . $yy . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
                }

                $data['year'] = $newYear;
                $data['sequence'] = $seq;
                $data['receipt_no'] = $receiptNo;
            }

            $receipt->update($data);
        });

        return response()->json(['success' => true, 'message' => 'Kuitansi berhasil diperbarui.', 'receipt_no' => $receipt->fresh()->receipt_no]);
    }

    /**
     * Create or get receipt for payment log (AJAX).
     * If receipt exists, return it. If not, create new one.
     */
    public function receiptCreateOrGet($logId)
    {
        abort_unless(auth()->user()->can('view invoices'), 403);

        $log = PaymentLog::with([
            'invoice.items',
            'invoice.po.supplier',
            'invoice.po.customer',
            'invoice.company',
            'receipt',
        ])->findOrFail($logId);

        if (!$log->verified_at) {
            return response()->json(['success' => false, 'message' => 'Kuitansi hanya bisa dibuat untuk pembayaran yang sudah diverifikasi.'], 403);
        }

        $receipt = $log->receipt;
        if (!$receipt) {
            $receipt = DB::transaction(function () use ($log) {
                $invoice  = $log->invoice;
                $supplier = $invoice->po->supplier ?? null;
                $supplierId = $supplier?->id;
                $year = (int) now()->format('Y');

                $maxSeq = \App\Models\Receipt::where('supplier_id', $supplierId)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->max('sequence');

                $seq = ((int) $maxSeq) + 1;

                $code = $supplier->supplier_code ?? 'UMUM';
                $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?: 'UMUM');
                $yy = substr((string) $year, -2);
                $receiptNo = $code . $yy . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);

                while (\App\Models\Receipt::where('receipt_no', $receiptNo)->exists()) {
                    $seq++;
                    $receiptNo = $code . $yy . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
                }

                $itemsText = $invoice->items
                    ->map(fn($it) => $it->display_description ?? $it->description)
                    ->filter()
                    ->implode(', ');

                $customer = $invoice->po->customer ?? null;
                $receivedFrom = $customer?->full_name
                    ?? trim(($customer?->greeting ? $customer->greeting . ' ' : '') . ($customer?->nama_customer ?? ''))
                    ?: ($invoice->company->nama ?? '-');

                do {
                    $verifyCode = strtoupper(\Illuminate\Support\Str::random(8))
                        . '-' . now()->format('ymd')
                        . '-' . strtoupper(\Illuminate\Support\Str::random(6));
                } while (\App\Models\Receipt::where('verify_code', $verifyCode)->exists());

                return \App\Models\Receipt::create([
                    'payment_log_id' => $log->id,
                    'invoice_id'     => $invoice->id,
                    'supplier_id'    => $supplierId,
                    'receipt_no'     => $receiptNo,
                    'sequence'       => $seq,
                    'year'           => $year,
                    'received_from'  => $receivedFrom,
                    'for_payment'    => $itemsText,
                    'amount'         => $log->amount_paid,
                    'issued_date'    => now()->toDateString(),
                    'verify_code'    => $verifyCode,
                    'signed_by'      => auth()->user()->name,
                    'signed_at'      => now(),
                ]);
            });

            $log->load('receipt');
            $receipt = $log->receipt;
        }

        $receipt->load(['updatedBy']);

        return response()->json(['success' => true, 'receipt' => $receipt]);
    }
}
