<?php

namespace App\Services;

use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\PoCustomer;
use Illuminate\Support\Collection;

class ReportingService
{
    // Laporan Keuntungan Raypack: per baris item yang sudah ditagihkan.
    public function profit(string $from, string $to): Collection
    {
        return $this->invoiceLines($from, $to)->map(function ($line) {
            $omzet = $line->qty * (float) $line->selling_price;
            $hpp = $line->qty * (float) $line->hpp;
            $jis = $line->qty * (float) $line->jis_amount;

            return [
                'invoice' => $line->invoice_number,
                'customer' => $line->customer_name,
                'product' => $line->product_name,
                'qty' => $line->qty,
                'omzet' => $omzet,
                'hpp' => $hpp,
                'jis' => $jis,
                'laba' => $omzet - $hpp - $jis,
            ];
        });
    }

    // Rekap JIS/Infak: per invoice, dipisah Lokal (@300) dan Impor (@500).
    public function jis(string $from, string $to): Collection
    {
        return Invoice::query()
            ->with('poCustomer.customer')
            ->whereBetween('invoice_date', [$from, $to])
            ->orderBy('invoice_date')
            ->get()
            ->map(function (Invoice $inv) {
                $lines = $this->invoiceLines(null, null, [$inv->id]);
                $lokal = $lines->where('origin_type', 'LOKAL');
                $import = $lines->where('origin_type', 'IMPORT');

                return [
                    'invoice' => $inv->invoice_number,
                    'date' => $inv->invoice_date->format('Y-m-d'),
                    'customer' => $inv->poCustomer->customer->name,
                    'lokal_qty' => $lokal->sum('qty'),
                    'lokal_jis' => $lokal->sum(fn ($l) => $l->qty * (float) $l->jis_amount),
                    'import_qty' => $import->sum('qty'),
                    'import_jis' => $import->sum(fn ($l) => $l->qty * (float) $l->jis_amount),
                    'total_jis' => (float) $inv->jis_amount,
                    'disbursed' => $inv->jis_disbursed ? 'Sudah disalurkan' : 'Belum disalurkan',
                ];
            });
    }

    // Laporan Zizah: satu baris per PO Customer dari PO -> PO Supplier -> SJ -> Invoice.
    public function zizah(string $from, string $to): Collection
    {
        return PoCustomer::query()
            ->with(['customer', 'items', 'poSuppliers', 'deliveryOrders', 'invoices'])
            ->whereBetween('po_date', [$from, $to])
            ->orderBy('po_date')
            ->get()
            ->map(function (PoCustomer $po) {
                $hpp = $po->items->sum(fn ($i) => $i->qty * (float) $i->hpp);
                $jis = $po->items->sum(fn ($i) => $i->qty * (float) $i->jis_amount);
                $omzet = $po->items->sum(fn ($i) => $i->qty * (float) $i->selling_price);

                return [
                    'po_number' => $po->po_number,
                    'customer_po_ref' => $po->customer_po_ref,
                    'customer' => $po->customer->name,
                    'po_supplier' => $po->poSuppliers->map(fn ($s) => "{$s->po_supplier_number} ({$s->status})")->implode(', '),
                    'delivery_order' => $po->deliveryOrders->map(fn ($d) => "{$d->do_number} ({$d->status})")->implode(', '),
                    'invoice' => $po->invoices->map(fn ($i) => "{$i->invoice_number} ({$i->payment_status})")->implode(', '),
                    'omzet' => $omzet,
                    'hpp' => $hpp,
                    'jis' => $jis,
                    'margin' => $omzet - $hpp - $jis,
                ];
            });
    }

    // Baris item untuk laporan: dari DO item yang masuk invoice dalam periode/invoice tertentu.
    private function invoiceLines(?string $from, ?string $to, ?array $invoiceIds = null): Collection
    {
        $query = DeliveryOrderItem::query()
            ->join('delivery_orders', 'delivery_orders.id', '=', 'delivery_order_items.delivery_order_id')
            ->join('invoice_delivery_order', 'invoice_delivery_order.delivery_order_id', '=', 'delivery_orders.id')
            ->join('invoices', 'invoices.id', '=', 'invoice_delivery_order.invoice_id')
            ->join('po_customer_items', 'po_customer_items.id', '=', 'delivery_order_items.po_customer_item_id')
            ->join('po_customers', 'po_customers.id', '=', 'po_customer_items.po_customer_id')
            ->join('customers', 'customers.id', '=', 'po_customers.customer_id')
            ->join('products', 'products.id', '=', 'po_customer_items.product_id')
            ->select(
                'invoices.invoice_number',
                'customers.name as customer_name',
                'products.name as product_name',
                'products.origin_type',
                'delivery_order_items.qty_shipped as qty',
                'po_customer_items.selling_price',
                'po_customer_items.hpp',
                'po_customer_items.jis_amount',
            );

        if ($invoiceIds) {
            $query->whereIn('invoices.id', $invoiceIds);
        }
        if ($from && $to) {
            $query->whereBetween('invoices.invoice_date', [$from, $to]);
        }

        return $query->get();
    }
}
