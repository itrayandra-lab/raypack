<?php

namespace App\Services;

use App\Models\PoCustomerItem;
use App\Models\PoSupplier;
use App\Models\PoSupplierItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class PoSupplierService
{
    // Hitung total dalam IDR: subtotal (mata uang supplier x kurs) + ongkir + bea masuk.
    public function recalculateTotal(PoSupplier $po): void
    {
        $subtotal = (float) $po->items()->sum('subtotal');
        $po->total_amount = round($subtotal * (float) $po->exchange_rate + (float) $po->freight_cost + (float) $po->import_duty, 2);
        $po->save();
    }

    // HPP aktual per unit (IDR) = harga beli x kurs + (ongkir + bea) dibagi total qty.
    public function landedUnitCost(PoSupplier $po, PoSupplierItem $item): float
    {
        $po->loadMissing('items');
        $totalQty = max(1, (int) $po->items->sum('qty'));
        $extra = ((float) $po->freight_cost + (float) $po->import_duty) / $totalQty;

        return round((float) $item->unit_cost * (float) $po->exchange_rate + $extra, 2);
    }

    // Saat barang datang: perbarui HPP master produk dan HPP item PO Customer (rata-rata tertimbang).
    public function markReceived(PoSupplier $po): void
    {
        DB::transaction(function () use ($po) {
            // Status harus RECEIVED dulu, karena refreshCustomerItemHpp hanya menghitung PO yang sudah diterima.
            $po->update(['status' => 'RECEIVED', 'received_at' => now()->toDateString()]);
            $po->loadMissing('items');

            foreach ($po->items->groupBy('product_id') as $productId => $rows) {
                $cost = $rows->sum(fn ($i) => $this->landedUnitCost($po, $i) * $i->qty) / $rows->sum('qty');
                Product::whereKey($productId)->update(['last_hpp' => round($cost, 2)]);
            }

            foreach ($po->items as $item) {
                if ($item->po_customer_item_id) {
                    $this->refreshCustomerItemHpp($item->po_customer_item_id);
                }
            }
        });
    }

    private function refreshCustomerItemHpp(int $poCustomerItemId): void
    {
        $lines = PoSupplierItem::query()
            ->where('po_customer_item_id', $poCustomerItemId)
            ->whereHas('poSupplier', fn ($q) => $q->where('status', 'RECEIVED'))
            ->with('poSupplier.items')
            ->get();

        $qty = $lines->sum('qty');
        if ($qty === 0) {
            return;
        }
        $weighted = $lines->sum(fn ($l) => $this->landedUnitCost($l->poSupplier, $l) * $l->qty);

        PoCustomerItem::whereKey($poCustomerItemId)->update(['hpp' => round($weighted / $qty, 2)]);
    }
}
