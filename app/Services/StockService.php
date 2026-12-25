<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Stok dihitung dari dokumen, jadi tidak pernah berbeda dengan PO Supplier dan Surat Jalan.
class StockService
{
    /** @return Collection<int, array{on_hand:int, free:int, incoming:int, to_ship:int, available:int}> per product_id */
    public function summary(?array $productIds = null): Collection
    {
        $sum = fn ($query, string $column, string $value) => $query
            ->when($productIds !== null, fn ($q) => $q->whereIn($column, $productIds))
            ->groupBy($column)->selectRaw("$column as product_id, SUM($value) as total")->pluck('total', 'product_id');

        $purchases = fn (string $status) => $sum(
            DB::table('po_supplier_items as i')->join('po_suppliers as p', 'p.id', '=', 'i.po_supplier_id')->where('p.status', $status),
            'i.product_id', 'i.qty');
        $shipments = fn (array $statuses) => $sum(
            DB::table('delivery_order_items as d')->join('delivery_orders as o', 'o.id', '=', 'd.delivery_order_id')
                ->join('po_customer_items as c', 'c.id', '=', 'd.po_customer_item_id')->whereIn('o.status', $statuses),
            'c.product_id', 'd.qty_shipped');

        $received = $purchases('RECEIVED');
        $incoming = $purchases('ORDERED');
        $shipped = $shipments(['SHIPPED', 'DELIVERED']);
        $drafted = $shipments(['DRAFT']);
        $adjusted = $sum(DB::table('stock_adjustments'), 'product_id', 'qty');
        $unshipped = $sum(
            DB::table('po_customer_items as c')->join('po_customers as p', 'p.id', '=', 'c.po_customer_id')->whereIn('p.status', ['OPEN', 'PARTIAL_DELIVERED']),
            'c.product_id', 'c.qty - c.delivered_qty');

        $ids = $productIds ?? collect([$received, $incoming, $shipped, $drafted, $adjusted, $unshipped])->flatMap->keys()->unique()->all();

        return collect($ids)->mapWithKeys(function ($id) use ($received, $incoming, $shipped, $drafted, $adjusted, $unshipped) {
            $onHand = (int) ($received[$id] ?? 0) + (int) ($adjusted[$id] ?? 0) - (int) ($shipped[$id] ?? 0);
            $toShip = (int) ($unshipped[$id] ?? 0) + (int) ($drafted[$id] ?? 0);
            $in = (int) ($incoming[$id] ?? 0);

            return [$id => ['on_hand' => $onHand, 'free' => $onHand - (int) ($drafted[$id] ?? 0), 'incoming' => $in, 'to_ship' => $toShip, 'available' => $onHand + $in - $toShip]];
        });
    }

    // Kartu stok: semua mutasi satu produk berurutan, dengan saldo berjalan.
    public function ledger(int $productId): Collection
    {
        $in = DB::table('po_supplier_items as i')->join('po_suppliers as p', 'p.id', '=', 'i.po_supplier_id')
            ->where('p.status', 'RECEIVED')->where('i.product_id', $productId)
            ->get(['p.received_at as date', 'p.po_supplier_number as ref', 'p.id as ref_id', 'i.qty'])
            ->map(fn ($r) => ['date' => $r->date, 'type' => 'Barang masuk', 'ref' => $r->ref, 'url' => route('po-suppliers.show', $r->ref_id), 'qty' => (int) $r->qty, 'order' => 0]);
        $out = DB::table('delivery_order_items as d')->join('delivery_orders as o', 'o.id', '=', 'd.delivery_order_id')
            ->join('po_customer_items as c', 'c.id', '=', 'd.po_customer_item_id')
            ->whereIn('o.status', ['SHIPPED', 'DELIVERED'])->where('c.product_id', $productId)
            ->get(['o.delivery_date as date', 'o.do_number as ref', 'o.id as ref_id', 'd.qty_shipped as qty'])
            ->map(fn ($r) => ['date' => $r->date, 'type' => 'Dikirim', 'ref' => $r->ref, 'url' => route('delivery-orders.show', $r->ref_id), 'qty' => -(int) $r->qty, 'order' => 2]);
        $adjust = DB::table('stock_adjustments')->where('product_id', $productId)->get()
            ->map(fn ($r) => ['date' => $r->adjusted_at, 'type' => 'Penyesuaian', 'ref' => $r->reason, 'url' => null, 'qty' => (int) $r->qty, 'order' => 1]);

        $balance = 0;

        return $in->concat($adjust)->concat($out)
            ->map(fn ($row) => ['date' => substr((string) $row['date'], 0, 10)] + $row)
            ->sortBy([['date', 'asc'], ['order', 'asc']])->values()
            ->map(function ($row) use (&$balance) {
                $balance += $row['qty'];

                return $row + ['balance' => $balance];
            });
    }
}
