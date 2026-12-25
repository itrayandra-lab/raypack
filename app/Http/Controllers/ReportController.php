<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Models\Setting;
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
                ['Tanggal', 'No Invoice', 'Customer', 'Qty Lokal', 'JIS Lokal (@'.(int) Setting::getNumber('jis_lokal').')', 'Qty Impor', 'JIS Impor (@'.(int) Setting::getNumber('jis_import').')', 'Total JIS', 'Status Penyaluran'],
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

    public function receivables(Request $request)
    {
        $rows = $this->reports->receivables();

        if ($request->export === 'excel') {
            return Excel::download(new ArrayExport(
                ['No Invoice', 'Customer', 'Tanggal', 'Jatuh Tempo', 'Total', 'Dibayar', 'Sisa', 'Terlambat (hari)', 'Kelompok Umur'],
                $rows->map(fn ($r) => [$r['invoice'], $r['customer'], $r['date']->format('d/m/Y'), $r['due']->format('d/m/Y'), $r['total'], $r['paid'], $r['remaining'], $r['late'], $r['bucket']])->all(),
            ), 'umur-piutang-'.now()->toDateString().'.xlsx');
        }

        return view('reports.receivables', compact('rows'));
    }

    public function payables(Request $request)
    {
        $rows = $this->reports->payables();

        if ($request->export === 'excel') {
            return Excel::download(new ArrayExport(
                ['No PO Supplier', 'Supplier', 'Tanggal', 'Status', 'Mata Uang', 'Harga Barang', 'Dibayar', 'Sisa', 'Sisa (IDR, kurs PO)'],
                $rows->map(fn ($r) => [$r['po'], $r['supplier'], $r['date']->format('d/m/Y'), $r['status'], $r['currency'], $r['total'], $r['paid'], $r['remaining'], $r['remaining_idr']])->all(),
            ), 'hutang-supplier-'.now()->toDateString().'.xlsx');
        }

        return view('reports.payables', compact('rows'));
    }

    private function range(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ], [], ['from' => 'tanggal awal', 'to' => 'tanggal akhir']);

        $from = $request->input('from') ?: now()->startOfMonth()->toDateString();
        $to = $request->input('to') ?: now()->endOfMonth()->toDateString();

        return [$from, $to];
    }
}
