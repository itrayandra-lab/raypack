<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PurchaseOrderItem;

class SetAllStatusPoFinish extends Command
{
    protected $signature = 'po:set-status-finish';
    protected $description = 'Set semua status_po di t_purchase_orders_items menjadi finish';

    public function handle()
    {
        $count = PurchaseOrderItem::query()->update([
            'status_po_ingredient' => 'finish',
            'status_po_packaging' => 'finish',
        ]);
        $this->info("Berhasil update {$count} item menjadi finish.");
    }
}
