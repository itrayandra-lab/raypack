<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;

class CloseProformaInvoices extends Command
{
    protected $signature = 'invoices:close-proformas {--dry-run : Tampilkan data yang akan diupdate tanpa menyimpan}';
    protected $description = 'Tutup invoice PROFORMA (isi closed_at & final_invoice_id) untuk PO yang sudah punya invoice FINAL';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        $poIds = Invoice::where('type', 'FINAL')->pluck('po_id')->unique();

        $count = 0;
        foreach ($poIds as $poId) {
            $finals = Invoice::where('po_id', $poId)
                ->where('type', 'FINAL')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            if ($finals->isEmpty()) {
                continue;
            }

            $proformas = Invoice::where('po_id', $poId)
                ->where('type', 'PROFORMA')
                ->whereNull('closed_at')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            foreach ($proformas as $proforma) {
                $final = $finals->first(function ($f) use ($proforma) {
                    return $f->created_at >= $proforma->created_at;
                }) ?? $finals->first();

                $this->line("PO #{$poId}: proforma #{$proforma->id} ({$proforma->invoice_no}) -> final #{$final->id} ({$final->invoice_no}, {$final->created_at})");

                if (!$dryRun) {
                    $proforma->update([
                        'closed_at'       => $final->created_at,
                        'final_invoice_id' => $final->id,
                    ]);
                }
                $count++;
            }
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Total proforma ditutup: {$count}");
    }
}
