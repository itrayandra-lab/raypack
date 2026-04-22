<?php

namespace App\Http\Controllers\Admin\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class StockMovementController extends Controller
{
    /**
     * Laporan StockMovement dengan filter dan support export Excel.
     * Requirements: 12.2, 12.5
     */
    public function index(Request $request)
    {
        $query = StockMovement::with(['stock.item', 'stock.uom', 'stock.warehouse', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc');

        // Filter: rentang tanggal transaksi
        if ($request->filled('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        // Filter: kategori gudang (via relasi stock)
        if ($request->filled('warehouses_category')) {
            $query->whereHas('stock', function ($q) use ($request) {
                $q->where('warehouses_category', $request->warehouses_category);
            });
        }

        // Filter: jenis movement
        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }

        // Filter: pencarian batch_number atau nama item
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('stock.item', function ($iq) use ($search) {
                      $iq->where('ingredient_name', 'like', "%{$search}%");
                  });
            });
        }

        // Export Excel
        if ($request->has('export')) {
            $movements = $query->get();
            return $this->exportExcel($movements);
        }

        $movements = $query->paginate(25)->withQueryString();

        $warehouseCategories = [
            'Gudang Bahan Baku',
            'Gudang Bahan Pengemas',
            'Gudang Produk Jadi',
        ];

        $movementTypes = ['Masuk', 'Keluar', 'Sampling', 'Reject', 'Stok Awal'];
        $page = 'Riwayat Pergerakan Stok';

        return view('pages.admin.warehouse.stock_movement.index', compact(
            'movements',
            'warehouseCategories',
            'movementTypes',
            'page'
        ));
    }

    /**
     * Export data StockMovement ke file Excel menggunakan PhpSpreadsheet.
     */
    private function exportExcel($movements)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Pergerakan Stok');

        // Header row
        $headers = [
            'A1' => 'No',
            'B1' => 'Tanggal',
            'C1' => 'Batch Number',
            'D1' => 'Nama Item',
            'E1' => 'Kategori Gudang',
            'F1' => 'Jenis Movement',
            'G1' => 'Qty Perubahan',
            'H1' => 'Satuan',
            'I1' => 'No. Referensi',
            'J1' => 'Catatan',
            'K1' => 'Dibuat Oleh',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $headerStyle = [
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2E7D32'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ];

        $sheet->getStyle('A1:K1')->applyFromArray($headerStyle);

        $row = 2;
        foreach ($movements as $index => $movement) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $movement->transaction_date
                ? $movement->transaction_date->format('d/m/Y')
                : '-');
            $sheet->setCellValue('C' . $row, $movement->batch_number ?? '-');
            $sheet->setCellValue('D' . $row, optional($movement->stock?->item)->ingredient_name ?? '-');
            $sheet->setCellValue('E' . $row, $movement->stock?->warehouses_category ?? '-');
            $sheet->setCellValue('F' . $row, $movement->movement_type ?? '-');
            $sheet->setCellValue('G' . $row, $movement->qty_change);
            $sheet->setCellValue('H' . $row, optional($movement->stock?->uom)->name ?? '-');
            $sheet->setCellValue('I' . $row, $movement->reference_no ?? '-');
            $sheet->setCellValue('J' . $row, $movement->notes ?? '-');
            $sheet->setCellValue('K' . $row, optional($movement->creator)->name ?? '-');

            $sheet->getStyle('A' . $row . ':K' . $row)->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']],
                ],
            ]);

            $row++;
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'riwayat_pergerakan_stok_' . date('Y-m-d_His') . '.xlsx';
        $writer   = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }
}
