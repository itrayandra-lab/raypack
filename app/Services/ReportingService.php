<?php

namespace App\Services;

use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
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
        $invoices = Invoice::query()
            ->with('poCustomer.customer')
            ->whereBetween('invoice_date', [$from, $to])
            ->orderBy('invoice_date')
            ->get();
        // Semua baris diambil sekali, lalu dikelompokkan per invoice (tanpa query per invoice).
        $allLines = $this->invoiceLines($from, $to)->groupBy('invoice_number');

        return $invoices->map(function (Invoice $inv) use ($allLines) {
                $lines = $allLines->get($inv->invoice_number, collect());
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
            ->where('status', '!=', 'CANCELLED')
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
                    'po_supplier' => $po->poSuppliers->map(fn ($s) => $s->po_supplier_number.' ('.status_label($s->status).')')->implode(', '),
                    'delivery_order' => $po->deliveryOrders->map(fn ($d) => $d->do_number.' ('.status_label($d->status).')')->implode(', '),
                    'invoice' => $po->invoices->map(fn ($i) => $i->invoice_number.' ('.status_label($i->payment_status).')')->implode(', '),
                    'omzet' => $omzet,
                    'hpp' => $hpp,
                    'jis' => $jis,
                    'margin' => $omzet - $hpp - $jis,
                ];
            });
    }

    public const AGE_BUCKETS = ['Belum jatuh tempo', '1–30 hari', '31–60 hari', '61–90 hari', 'Di atas 90 hari'];

    // Tagihan customer yang belum lunas per hari ini, dikelompokkan menurut lama terlambat.
    public function receivables(): Collection
    {
        return Invoice::with('poCustomer.customer')->where('payment_status', '!=', 'PAID')->orderBy('due_date')->get()
            ->map(function (Invoice $inv) {
                $late = (int) max(0, $inv->due_date->diffInDays(today(), false));
                $bucket = $late === 0 ? 0 : min(4, intdiv($late - 1, 30) + 1);

                return [
                    'id' => $inv->id, 'invoice' => $inv->invoice_number, 'customer' => $inv->poCustomer->customer->name,
                    'date' => $inv->invoice_date, 'due' => $inv->due_date, 'total' => (float) $inv->total_amount,
                    'paid' => (float) $inv->paid_amount, 'remaining' => $inv->remainingAmount(),
                    'late' => $late, 'bucket' => self::AGE_BUCKETS[$bucket],
                ];
            });
    }

    // Sisa hutang ke supplier. Rupiah diperkirakan memakai kurs PO.
    public function payables(): Collection
    {
        return PoSupplier::with(['supplier', 'items', 'payments'])->whereIn('status', ['ORDERED', 'RECEIVED'])->orderBy('po_date')->get()
            ->filter(fn (PoSupplier $po) => $po->outstanding() > 0)
            ->map(fn (PoSupplier $po) => [
                'id' => $po->id, 'po' => $po->po_supplier_number, 'supplier' => $po->supplier->name, 'date' => $po->po_date,
                'status' => status_label($po->status), 'currency' => $po->currency,
                'total' => $po->goodsTotal(), 'paid' => $po->paidTotal(), 'remaining' => $po->outstanding(),
                'remaining_idr' => round($po->outstanding() * (float) $po->exchange_rate, 2),
            ])->values();
    }

    // Baris item untuk laporan: dari DO item yang masuk invoice dalam periode/invoice tertentu.
    private function invoiceLines(string $from, string $to): Collection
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

        $query->whereBetween('invoices.invoice_date', [$from, $to]);

        // Invoice atas seluruh PO (ditagih per termin): barisnya adalah item PO itu sendiri.
        $fullPo = Invoice::query()
            ->where('invoices.basis', 'PO')
            ->join('po_customer_items', 'po_customer_items.po_customer_id', '=', 'invoices.po_customer_id')
            ->join('po_customers', 'po_customers.id', '=', 'invoices.po_customer_id')
            ->join('customers', 'customers.id', '=', 'po_customers.customer_id')
            ->join('products', 'products.id', '=', 'po_customer_items.product_id')
            ->whereBetween('invoices.invoice_date', [$from, $to])
            ->select(
                'invoices.invoice_number',
                'invoices.invoice_date',
                'invoices.id as invoice_id',
                'customers.name as customer_name',
                'products.name as product_name',
                'products.origin_type',
                'po_customer_items.qty as qty',
                'po_customer_items.selling_price',
                'po_customer_items.hpp',
                'po_customer_items.jis_amount',
            )
            ->toBase()->get();

        return $query->addSelect('invoices.invoice_date', 'invoices.id as invoice_id')->toBase()->get()
            ->concat($fullPo)
            ->sortBy([['invoice_date', 'asc'], ['invoice_id', 'asc']])
            ->values();
    }
}
