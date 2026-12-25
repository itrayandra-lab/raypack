<?php

namespace App\Http\Controllers;

use App\Models\PoCustomer;
use App\Models\Product;
use App\Models\Quotation;
use App\Services\StockService;
use Illuminate\Http\Request;

// Tombol "+" untuk dokumen turunan: pilih dulu sumbernya, hanya yang memang bisa diproses yang ditampilkan.
class PickController extends Controller
{
    public function order(Request $request)
    {
        $rows = Quotation::with('customer')->where('status', 'APPROVED')->notSuperseded()
            ->whereDoesntHave('poCustomers', fn ($q) => $q->where('status', '!=', 'CANCELLED'))->latest('id')->get()
            ->map(fn (Quotation $q) => [$q->quote_number, $q->customer->name, 'Disetujui · '.$q->quote_date->format('d/m/Y'), route('quotations.convert.form', $q), 'Jadikan PO']);

        return $this->page($request, $rows, 'PO Customer Baru', 'PO Customer dibuat dari quotation yang sudah disetujui, supaya harga dan item tidak diketik ulang.',
            'Belum ada quotation disetujui yang menunggu jadi pesanan.', ['po-customers.index', 'PO Customer'], ['quotations.manage', 'quotations.create', '+ Quotation']);
    }

    public function shipment(Request $request)
    {
        $rows = PoCustomer::with(['customer', 'items'])->where('status', '!=', 'CANCELLED')->latest('id')->get()
            ->map(function (PoCustomer $po) {
                $rest = $po->items->sum(fn ($i) => $i->remainingQty());

                return [$po->po_number, $po->customer->name, $rest > 0 ? 'Belum dikirim '.number_format($rest, 0, ',', '.') : 'Sudah terkirim semua · untuk komponen atau pengganti reject',
                    route('delivery-orders.create', $po), 'Buat Surat Jalan', $rest > 0 ? 0 : 1];
            })->sortBy(fn ($r) => $r[5])->values();

        return $this->page($request, $rows, 'Surat Jalan Baru', 'Pilih pesanan yang barangnya akan dikirim.', 'Belum ada PO Customer.', ['delivery-orders.index', 'Surat Jalan']);
    }

    public function invoice(Request $request)
    {
        $rows = PoCustomer::with(['customer', 'invoices', 'items', 'deliveryOrders.items', 'deliveryOrders.invoices'])->where('status', '!=', 'CANCELLED')
            ->latest('id')->get()->filter->canBeBilled()->values()
            ->map(fn (PoCustomer $po) => [$po->po_number, $po->customer->name,
                $po->invoices->isEmpty() ? 'Belum pernah ditagih · '.rp($po->items->sum(fn ($i) => $i->qty * $i->selling_price)) : 'Ada Surat Jalan diterima yang belum ditagih',
                route('invoices.create', $po), 'Buat Invoice']);

        return $this->page($request, $rows, 'Invoice Baru', 'Pilih pesanan yang akan ditagih. Yang sudah ditagih penuh tidak muncul.', 'Semua pesanan sudah ditagih.', ['invoices.index', 'Invoice']);
    }

    public function stock(Request $request, StockService $stock)
    {
        $summary = $stock->summary();
        $rows = Product::orderBy('name')->get()
            ->map(fn (Product $p) => [$p->sku, $p->name, 'Stok fisik '.number_format($summary[$p->id]['on_hand'] ?? 0, 0, ',', '.').' '.$p->unit, route('stock.show', $p), 'Sesuaikan']);

        return $this->page($request, $rows, 'Penyesuaian Stok', 'Untuk stok awal, hasil hitung gudang, atau barang rusak. Barang dari supplier dan pengiriman tercatat otomatis.',
            'Belum ada produk.', ['stock.index', 'Stok'], ['products.manage', 'products.create', '+ Produk']);
    }

    /** @param  array{0:string,1:string}  $back  @param  array{0:string,1:string,2:string}|null  $extra */
    private function page(Request $request, $rows, string $title, string $lead, string $empty, array $back, ?array $extra = null)
    {
        $q = trim((string) $request->query('q'));
        if ($q !== '') {
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r[0].' '.$r[1]), mb_strtolower($q)))->values();
        }

        return view('pick.index', compact('rows', 'title', 'lead', 'empty', 'back', 'extra'));
    }
}
