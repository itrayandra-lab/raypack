<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class FillProductNamesFromBpomFormula extends Command
{
    protected $signature = 'products:fill-names';
    protected $description = 'Fill empty product names from BPOM product name or Formula product name';

    public function handle()
    {
        $products = Product::whereNull('name')->orWhere('name', '')->get();

        if ($products->isEmpty()) {
            $this->info('No products with empty name found.');
            return 0;
        }

        $this->info("Found {$products->count()} products with empty name.\n");

        $updated = 0;
        $skipped = [];

        foreach ($products as $product) {
            $name = null;

            // Priority 1: BPOM product name via Formula
            if ($product->formulation_id) {
                $formula = $product->formulation;
                if ($formula) {
                    // Try BPOM product name first
                    $bpomProduct = $formula->bpomProducts()->whereNotNull('product_name')->where('product_name', '!=', '')->first();
                    if ($bpomProduct) {
                        $name = $bpomProduct->product_name;
                        $source = 'BPOM';
                    }

                    // Priority 2: Formula product_name
                    if (!$name && $formula->product_name) {
                        $name = $formula->product_name;
                        $source = 'Formula';
                    }
                }
            }

            if ($name) {
                $product->update(['name' => $name]);
                $this->info("  [{$source}] Product ID {$product->id} -> \"{$name}\"");
                $updated++;
            } else {
                $skipped[] = $product->id;
                $this->warn("  SKIP Product ID {$product->id} -> no BPOM/Formula name found");
            }
        }

        $this->info("\nDone. {$updated} updated, " . count($skipped) . " skipped.");

        if (!empty($skipped)) {
            $this->warn('Skipped IDs: ' . implode(', ', $skipped));
        }

        return 0;
    }
}
