<?php

namespace App\Services;

use App\Models\Product;
use App\Models\QuotationItem;
use App\Models\Setting;

class QuotationPricingService
{
    // JIS per unit: IMPORT = jis_import (Rp 500), LOKAL = jis_lokal (Rp 300); bisa diubah Owner.
    public function jisFor(Product $product): float
    {
        return $product->isImport() ? Setting::getNumber('jis_import') : Setting::getNumber('jis_lokal');
    }

    public function sellingPrice(float $hpp, float $jis, float $margin): float
    {
        return round($hpp + $jis + $margin, 2);
    }

    // Harga penawaran terakhir (status SENT/APPROVED) untuk customer & produk yang sama.
    public function previousOffer(int $customerId, int $productId, ?int $excludeQuotationId = null): ?QuotationItem
    {
        return QuotationItem::query()
            ->with('quotation')
            ->where('product_id', $productId)
            ->whereHas('quotation', fn ($q) => $q
                ->where('customer_id', $customerId)
                ->whereIn('status', ['SENT', 'APPROVED'])
                ->when($excludeQuotationId, fn ($q2) => $q2->where('id', '!=', $excludeQuotationId)))
            ->join('quotations', 'quotations.id', '=', 'quotation_items.quotation_id')
            ->orderByDesc('quotations.quote_date')
            ->orderByDesc('quotations.id')
            ->select('quotation_items.*')
            ->first();
    }

    // Susun satu baris item penawaran: HPP dari master produk, JIS otomatis, harga jual dihitung.
    public function buildItem(Product $product, int $qty, float $margin, int $customerId, ?int $excludeQuotationId = null): array
    {
        $hpp = (float) $product->last_hpp;
        $jis = $this->jisFor($product);
        $previous = $this->previousOffer($customerId, $product->id, $excludeQuotationId);

        return [
            'product_id' => $product->id,
            'qty' => $qty,
            'hpp' => $hpp,
            'jis_amount' => $jis,
            'margin' => $margin,
            'selling_price' => $this->sellingPrice($hpp, $jis, $margin),
            'previous_price' => $previous?->selling_price,
            'previous_quote_date' => $previous?->quotation->quote_date,
        ];
    }

    // Margin di bawah standar perlu persetujuan Owner.
    public function belowMinMargin(float $margin): bool
    {
        return $margin < Setting::getNumber('min_margin');
    }
}
