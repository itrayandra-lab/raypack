<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;

class SyncStatusPoFromExcel extends Command
{
    protected $signature = 'po:sync-from-excel';
    protected $description = 'Sync status_po_ingredient & status_po_packaging from PO Sudah Dikerjakan.xlsx';

    public function handle()
    {
        $path = storage_path('app/PO Sudah Dikerjakan.xlsx');
        if (!file_exists($path)) {
            $path = base_path('PO Sudah Dikerjakan.xlsx');
        }
        if (!file_exists($path)) {
            $this->error('File PO Sudah Dikerjakan.xlsx tidak ditemukan.');
            return 1;
        }

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray();

        $statusMap = [
            'Telah di Produksi' => 'finish',
            'Terkirim' => 'finish',
            'Cancel' => 'cancel',
        ];

        $excelStatuses = [];
        for ($i = 1; $i < count($data); $i++) {
            $poNo = trim($data[$i][0] ?? '');
            $status = trim($data[$i][8] ?? '');
            if ($poNo === '') continue;
            $excelStatuses[$poNo] = $status;
        }

        $this->info('Total PO dari Excel: ' . count($excelStatuses));

        $found = 0;
        $notFound = [];
        $updatedItems = 0;
        $statusCounts = [];

        foreach ($excelStatuses as $poNo => $excelStatus) {
            $poStatus = $statusMap[$excelStatus] ?? null;
            if (!$poStatus) {
                $this->warn("Status '$excelStatus' untuk PO $poNo tidak dikenal, dilewati.");
                continue;
            }

            $po = PurchaseOrder::where('po_number', $poNo)->first();
            if (!$po) {
                $notFound[] = $poNo;
                continue;
            }

            $items = PurchaseOrderItem::where('purchase_orders_id', $po->id)->get();
            if ($items->isEmpty()) continue;

            $found++;
            foreach ($items as $item) {
                $item->status_po_ingredient = $poStatus;
                $item->status_po_packaging = $poStatus;
                $item->save();
                $updatedItems++;
            }

            $statusCounts[$poStatus] = ($statusCounts[$poStatus] ?? 0) + $items->count();
        }

        $this->info("PO ditemukan: $found");
        $this->info("Item diupdate: $updatedItems");
        foreach ($statusCounts as $status => $count) {
            $this->line("  - $status: $count item");
        }

        if (!empty($notFound)) {
            $this->warn('PO tidak ditemukan di database (' . count($notFound) . '):');
            foreach (array_chunk($notFound, 5) as $chunk) {
                $this->line('  ' . implode(', ', $chunk));
            }
        }

        // Set remaining items with null/pending status to process
        $remaining = PurchaseOrderItem::where(function ($q) {
            $q->whereNull('status_po_ingredient')
              ->orWhere('status_po_ingredient', 'pending');
        })->update([
            'status_po_ingredient' => 'process',
            'status_po_packaging' => 'process',
        ]);
        if ($remaining > 0) {
            $this->info("Item sisanya (null/pending) diupdate ke process: $remaining item");
        }

        $this->info('Selesai.');
    }
}
