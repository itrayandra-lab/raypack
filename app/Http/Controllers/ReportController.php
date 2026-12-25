<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Services\ReportingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportingService $reports) {}

    public function profit(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->reports->profit($from, $to);
        $totals = [
            'omzet' => $rows->sum('omzet'), 'hpp' => $rows->sum('hpp'),
            'jis' => $rows->sum('jis'), 'laba' => $rows->sum('laba'),
        ];

        if ($request->export === 'excel') {
            return Excel::download(new ArrayExport(
                ['No Invoice', 'Customer', 'Produk', 'Qty', 'Omzet', 'HPP', 'JIS', 'Laba Bersih'],
                $rows->map(fn ($r) => [$r['invoice'], $r['customer'], $r['product'], $r['qty'], $r['omzet'], $r['hpp'], $r['jis'], $r['laba']])->all(),
            ), "laporan-keuntungan-{$from}-{$to}.xlsx");
        }

        return view('reports.profit', compact('rows', 'totals', 'from', 'to'));
    }

    public function jis(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->reports->jis($from, $to);

        if ($request->export === 'excel') {
            return Excel::download(new ArrayExport(
                ['Tanggal', 'No Invoice', 'Customer', 'Qty Lokal', 'JIS Lokal (@300)', 'Qty Impor', 'JIS Impor (@500)', 'Total JIS', 'Status Penyaluran'],
                $rows->map(fn ($r) => [$r['date'], $r['invoice'], $r['customer'], $r['lokal_qty'], $r['lokal_jis'], $r['import_qty'], $r['import_jis'], $r['total_jis'], $r['disbursed']])->all(),
            ), "rekap-jis-{$from}-{$to}.xlsx");
        }

        return view('reports.jis', compact('rows', 'from', 'to'));
    }

    public function zizah(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->reports->zizah($from, $to);

        if ($request->export === 'excel') {
            return Excel::download(new ArrayExport(
                ['No PO Customer', 'Ref PO Customer', 'Customer', 'PO Supplier', 'Surat Jalan', 'Invoice', 'Omzet', 'HPP', 'JIS', 'Margin'],
                $rows->map(fn ($r) => [$r['po_number'], $r['customer_po_ref'], $r['customer'], $r['po_supplier'], $r['delivery_order'], $r['invoice'], $r['omzet'], $r['hpp'], $r['jis'], $r['margin']])->all(),
            ), "laporan-zizah-{$from}-{$to}.xlsx");
        }
        if ($request->export === 'pdf') {
            return Pdf::loadView('reports.zizah-pdf', compact('rows', 'from', 'to'))
                ->setPaper('a4', 'landscape')->stream("laporan-zizah-{$from}-{$to}.pdf");
        }

        return view('reports.zizah', compact('rows', 'from', 'to'));
    }

    private function range(Request $request): array
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());

        return [$from, $to];
    }
}
