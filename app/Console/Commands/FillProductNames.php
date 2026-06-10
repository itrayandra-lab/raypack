<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;

class FillProductNames extends Command
{
    protected $signature = 'fill:product-names';
    protected $description = 'Isi nama produk kosong dari BPOM atau Formulasi';

    public function handle()
    {
        $products = Product::with('formulation.bpomProducts')
            ->whereNull('name')
            ->orWhere('name', '')
            ->get();

        if ($products->isEmpty()) {
            $this->info('Tidak ada produk dengan nama kosong.');
            return;
        }

        $updated = 0;
        foreach ($products as $product) {
            $name = null;

            if ($product->formulation) {
                $bpomProduct = $product->formulation->bpomProducts->first();
                if ($bpomProduct && $bpomProduct->product_name) {
                    $name = $bpomProduct->product_name;
                } elseif ($product->formulation->product_name) {
                    $name = $product->formulation->product_name;
                }
            }

            if ($name) {
                $product->name = $name;
                $product->save();
                $this->line("✓ Produk ID {$product->id} → {$name}");
                $updated++;
            } else {
                $this->warn("✗ Produk ID {$product->id} tidak memiliki BPOM atau Formulasi");
            }
        }

        $this->info("Selesai. {$updated} produk diupdate.");
    }
}
