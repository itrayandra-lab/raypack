<?php

namespace App\Console\Commands;

use App\Models\StockMovement;
use Illuminate\Console\Command;

class CheckStockMovement extends Command
{
    protected $signature = 'stock:check-movement';
    protected $description = 'Check latest stock movements with conversion tracking';

    public function handle()
    {
        $this->info('=== LATEST STOCK MOVEMENTS ===');
        
        $movements = StockMovement::with(['stock'])
            ->latest()
            ->take(5)
            ->get();

        if ($movements->isEmpty()) {
            $this->warn('No stock movements found');
            return;
        }

        foreach ($movements as $movement) {
            $this->line('');
            $this->info("Movement ID: {$movement->id}");
            $this->line("Batch: {$movement->batch_number}");
            $this->line("Type: {$movement->movement_type}");
            $this->line("Date: {$movement->transaction_date}");
            $this->line("Qty Change: {$movement->qty_change}");
            $this->line("Original UOM ID: " . ($movement->original_uom_id ?? 'NULL'));
            $this->line("Converted UOM ID: " . ($movement->converted_uom_id ?? 'NULL'));
            $this->line("Original Qty: " . ($movement->original_qty ?? 'NULL'));
            $this->line("Converted Qty: " . ($movement->converted_qty ?? 'NULL'));
            $this->line("Created By: {$movement->created_by}");
            $this->line(str_repeat('-', 50));
        }

        $this->info("\n=== SUMMARY ===");
        $withConversion = StockMovement::whereNotNull('original_uom_id')->count();
        $total = StockMovement::count();
        $this->line("Total movements: {$total}");
        $this->line("With conversion tracking: {$withConversion}");
        $this->line("Without conversion tracking: " . ($total - $withConversion));
    }
}
