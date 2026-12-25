<?php

namespace App\Services;

use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Menyambungkan dokumen: apa langkah berikutnya, siapa yang mengerjakan, dan posisi tiap pesanan.
class WorkflowService
{
    /** Semua pekerjaan yang menunggu, atau hanya milik satu pesanan / penawaran. */
    public function tasks(User $user, ?PoCustomer $only = null, ?Quotation $quote = null): Collection
    {
        $tasks = collect();
        if ($quote) {
            $this->quotationTasks($tasks, $quote->id);
        } else {
            $this->orderTasks($tasks, $only?->id);
            $this->shipmentTasks($tasks, $only?->id);
            $this->purchaseTasks($tasks, $only?->id);
            $this->invoiceTasks($tasks, $only?->id);
            if (! $only) {
                $this->quotationTasks($tasks);
            }
        }
        $rank = ['bad' => 0, 'warn' => 1, 'info' => 2];

        return $tasks->filter(fn ($t) => $user->can($t['can']))->sortBy(fn ($t) => $rank[$t['tone']])->values();
    }

    private function add(Collection $tasks, string $can, string $tone, string $stage, string $title, string $detail, string $action, string $href): void
    {
        $tasks->push(compact('can', 'tone', 'stage', 'title', 'detail', 'action', 'href'));
    }

    private function quotationTasks(Collection $tasks, ?int $id = null): void
    {
        Quotation::with('customer')->whereIn('status', ['DRAFT', 'SENT', 'APPROVED'])->notSuperseded()
            ->whereDoesntHave('poCustomers', fn ($p) => $p->where('status', '!=', 'CANCELLED'))->when($id, fn ($q) => $q->whereKey($id))->orderBy('quote_date')->limit(50)->get()
            ->each(function (Quotation $q) use ($tasks) {
                [$tone, $title, $action, $route] = match ($q->status) {
                    'DRAFT' => ['info', 'Quotation belum dikirim', 'Periksa & kirim', 'quotations.show'],
                    'SENT' => ['warn', 'Menunggu jawaban customer', 'Setujui / revisi', 'quotations.show'],
                    default => ['warn', 'Disetujui, belum jadi pesanan', 'Jadikan PO', 'quotations.convert.form'],
                };
                $this->add($tasks, 'quotations.manage', $tone, 'Penawaran', $title, "{$q->quote_number} · {$q->customer->name}", $action, route($route, $q));
            });
    }

    private function orderTasks(Collection $tasks, ?int $id): void
    {
        $orders = PoCustomer::with(['customer', 'items', 'poSuppliers', 'invoices', 'deliveryOrders.invoices', 'deliveryOrders.items'])
            ->where('status', '!=', 'CANCELLED')
            ->where(fn ($q) => $q->where('status', '!=', 'COMPLETED')->orWhereDoesntHave('invoices')
                ->orWhereHas('deliveryOrders', fn ($d) => $d->where('status', 'DELIVERED')->whereHas('items')->whereDoesntHave('invoices')))
            ->orderBy('po_date')->orderBy('id')->get();
        $supply = $this->allocate($orders);

        foreach ($orders as $po) {
            if ($id && $po->id !== $id) {
                continue;
            }
            $detail = "{$po->po_number} · {$po->customer->name}";
            $open = $po->items->filter(fn ($i) => $i->qty > $i->delivered_qty);
            $short = $open->filter(fn ($i) => $supply[$i->id]['uncovered'] > 0);
            if ($short->isNotEmpty()) {
                // Kalau qty pesanan ini sudah pernah dipesan penuh, kekurangannya dibeli sebagai stok gudang.
                $orderable = $short->contains(fn ($i) => $i->qty > $supply[$i->id]['ordered']);
                $this->add($tasks, 'po-suppliers.manage', 'warn', 'Pembelian', 'Stok kurang, pesan ke supplier', $detail, 'Buat PO Supplier',
                    route('po-suppliers.create', $orderable ? $po : null));
            }
            if ($open->contains(fn ($i) => $supply[$i->id]['ready'] > 0)) {
                $late = $po->expected_delivery_date?->lt(today());
                $this->add($tasks, 'delivery.manage', $late ? 'bad' : 'warn', 'Pengiriman', $late ? 'Lewat jadwal kirim' : 'Barang ada, siap dikirim', $detail, 'Buat Surat Jalan', route('delivery-orders.create', $po));
            }
            if ($po->invoices->isEmpty()) {
                $this->add($tasks, 'invoices.create', 'info', 'Tagihan', 'Pesanan belum ditagih', $detail, 'Buat invoice', route('invoices.create', $po));
            } elseif ($po->invoices->where('basis', 'PO')->isEmpty() && $this->unbilledShipments($po)) {
                $this->add($tasks, 'invoices.create', 'warn', 'Tagihan', 'Surat Jalan diterima, belum ditagih', $detail, 'Tagih', route('invoices.create', $po));
            }
        }
    }

    // Surat Jalan yang hanya berisi komponen atau pengganti reject tidak ditagih.
    private function unbilledShipments(PoCustomer $po): bool
    {
        return $po->deliveryOrders->contains(fn ($d) => $d->status === 'DELIVERED' && $d->items->isNotEmpty() && $d->invoices->isEmpty());
    }

    /** Bagi stok bebas dan barang dalam pemesanan ke pesanan paling lama dulu. @return array<int, array{ready:int, uncovered:int, ordered:int}> per item pesanan */
    private function allocate(Collection $orders): array
    {
        $items = $orders->flatMap->items;
        $products = $items->pluck('product_id')->unique()->values()->all();
        $free = app(StockService::class)->summary($products)->map(fn ($s) => max(0, $s['free']))->all();
        $lines = DB::table('po_supplier_items as i')->join('po_suppliers as p', 'p.id', '=', 'i.po_supplier_id')
            ->where('p.status', '!=', 'CANCELLED')->whereIn('i.product_id', $products)
            ->get(['i.po_customer_item_id as item', 'i.product_id as product', 'i.qty', 'p.status']);
        $coming = $lines->whereIn('status', ['DRAFT', 'ORDERED']);
        $pool = $coming->whereNull('item')->groupBy('product')->map(fn ($g) => (int) $g->sum('qty'))->all();
        $linked = $coming->whereNotNull('item')->groupBy('item')->map(fn ($g) => (int) $g->sum('qty'));
        $ordered = $lines->whereNotNull('item')->groupBy('item')->map(fn ($g) => (int) $g->sum('qty'));

        $result = [];
        foreach ($items as $i) {
            $need = max(0, $i->qty - $i->delivered_qty);
            $ready = min($need, $free[$i->product_id] ?? 0);
            $free[$i->product_id] = ($free[$i->product_id] ?? 0) - $ready;
            $rest = max(0, $need - $ready - ($linked[$i->id] ?? 0));
            $fromPool = min($rest, $pool[$i->product_id] ?? 0);
            $pool[$i->product_id] = ($pool[$i->product_id] ?? 0) - $fromPool;
            $result[$i->id] = ['ready' => $ready, 'uncovered' => $rest - $fromPool, 'ordered' => $ordered[$i->id] ?? 0];
        }

        return $result;
    }

    private function shipmentTasks(Collection $tasks, ?int $id): void
    {
        DeliveryOrder::with('poCustomer.customer')->whereIn('status', ['DRAFT', 'SHIPPED'])
            ->when($id, fn ($q) => $q->where('po_customer_id', $id))->orderBy('delivery_date')->get()
            ->each(function (DeliveryOrder $do) use ($tasks) {
                $draft = $do->status === 'DRAFT';
                $this->add($tasks, 'delivery.manage', $draft ? 'warn' : 'info', 'Pengiriman',
                    $draft ? 'Surat Jalan belum dikirim' : 'Dalam perjalanan, konfirmasi diterima',
                    "{$do->do_number} · {$do->poCustomer->customer->name}", $draft ? 'Tandai dikirim' : 'Tandai diterima', route('delivery-orders.show', $do));
            });
    }

    private function purchaseTasks(Collection $tasks, ?int $id): void
    {
        $orders = PoSupplier::with(['supplier', 'items', 'payments'])->whereIn('status', ['DRAFT', 'ORDERED', 'RECEIVED'])
            ->when($id, fn ($q) => $q->where('po_customer_id', $id))->orderBy('po_date')->get();

        foreach ($orders as $po) {
            $detail = "{$po->po_supplier_number} · {$po->supplier->name}";
            $url = route('po-suppliers.show', $po);
            if ($po->status === 'DRAFT') {
                $this->add($tasks, 'po-suppliers.manage', 'info', 'Pembelian', 'PO Supplier masih draft', $detail, 'Tandai dipesan', $url);
            } elseif ($po->status === 'ORDERED') {
                $late = $po->eta_date?->lt(today());
                $this->add($tasks, 'po-suppliers.manage', $late ? 'bad' : 'info', 'Pembelian', $late ? 'Barang lewat ETA' : 'Menunggu barang datang', $detail, 'Terima barang', $url);
            }
            if ($po->status !== 'DRAFT' && $po->outstanding() > 0) {
                $this->add($tasks, 'po-suppliers.pay', $po->status === 'RECEIVED' ? 'warn' : 'info', 'Hutang', 'Supplier belum lunas', $detail, 'Bayar', $url);
            }
        }
    }

    private function invoiceTasks(Collection $tasks, ?int $id): void
    {
        Invoice::with('poCustomer.customer')->when($id, fn ($q) => $q->where('po_customer_id', $id))
            ->where(fn ($q) => $q->where('payment_status', '!=', 'PAID')->orWhereNull('verified_at')
                ->orWhere(fn ($w) => $w->where('jis_disbursed', false)->where('jis_amount', '>', 0)))
            ->orderBy('due_date')->get()
            ->each(function (Invoice $inv) use ($tasks) {
                $detail = "{$inv->invoice_number} · {$inv->poCustomer->customer->name}";
                $url = route('invoices.show', $inv);
                if ($inv->payment_status !== 'PAID') {
                    $late = $inv->due_date->lt(today());
                    $this->add($tasks, 'invoices.manage', $late ? 'bad' : 'info', 'Tagihan', $late ? 'Lewat jatuh tempo, tagih' : 'Menunggu pembayaran',
                        $detail.' · sisa '.rp($inv->remainingAmount()), 'Catat bayar', $url);
                } elseif (! $inv->verified_at) {
                    $this->add($tasks, 'invoices.manage', 'warn', 'Tagihan', 'Lunas, belum diverifikasi', $detail, 'Verifikasi', $url);
                } else {
                    $this->add($tasks, 'invoices.manage', 'info', 'JIS', 'JIS / Infak belum disalurkan', $detail.' · '.rp($inv->jis_amount), 'Tandai disalurkan', $url);
                }
            });
    }

    /** Posisi sebuah pesanan dari penawaran sampai lunas. state: done | now | todo */
    public function flow(User $user, ?PoCustomer $po, ?Quotation $quote = null): array
    {
        $step = fn (string $label, string $state, string $note, ?string $route = null, mixed $model = null, ?string $can = null) => [
            'label' => $label, 'state' => $state, 'note' => $note,
            'href' => $route && $model && ($can === null || $user->can($can)) ? route($route, $model) : null,
        ];
        if (! $po) {
            return [
                $step('Penawaran', 'now', $quote->quote_number, 'quotations.show', $quote, 'quotations.view'),
                $step('Pesanan', 'todo', 'Belum ada PO'), $step('Pembelian', 'todo', '—'), $step('Pengiriman', 'todo', '—'),
                $step('Tagihan', 'todo', '—'), $step('Lunas', 'todo', '—'),
            ];
        }

        $po->loadMissing(['quotation', 'items', 'poSuppliers', 'deliveryOrders.items', 'deliveryOrders.invoices', 'invoices']);
        $qty = $po->items->sum('qty');
        $sent = $po->items->sum('delivered_qty');
        $buys = $po->poSuppliers->where('status', '!=', 'CANCELLED');
        $allSent = $po->status === 'COMPLETED' && $po->deliveryOrders->where('status', '!=', 'DELIVERED')->isEmpty();
        $billed = $po->invoices;
        // Seluruh pesanan sudah ditagih: invoice per PO, atau semua barang terkirim dan tiap Surat Jalan ditagih.
        $fullyBilled = $billed->contains('basis', 'PO') || ($billed->isNotEmpty() && $allSent && ! $this->unbilledShipments($po));
        $settled = $billed->every(fn ($i) => $i->payment_status === 'PAID');
        $paid = $fullyBilled && $settled;
        $n = fn ($v) => number_format($v, 0, ',', '.');

        return [
            $step('Penawaran', 'done', $po->quotation?->quote_number ?? 'Tanpa quotation', 'quotations.show', $po->quotation, 'quotations.view'),
            $step('Pesanan', 'done', $po->po_number, 'po-customers.show', $po),
            $step('Pembelian',
                $buys->isEmpty() ? ($allSent ? 'done' : 'todo') : ($buys->every(fn ($b) => $b->status === 'RECEIVED') ? 'done' : 'now'),
                $buys->isEmpty() ? ($allSent ? 'Dari stok' : 'Belum dipesan') : $buys->where('status', 'RECEIVED')->count().' dari '.$buys->count().' PO diterima',
                'po-suppliers.show', $buys->first(), 'po-suppliers.view'),
            $step('Pengiriman', $allSent ? 'done' : ($po->deliveryOrders->isNotEmpty() ? 'now' : 'todo'), $n($sent).' dari '.$n($qty),
                'delivery-orders.show', $po->deliveryOrders->last(), 'delivery.view'),
            $step('Tagihan', $fullyBilled ? 'done' : ($billed->isNotEmpty() ? 'now' : 'todo'), $billed->isEmpty() ? 'Belum ditagih' : $billed->count().' invoice',
                'invoices.show', $billed->last(), 'invoices.view'),
            $step('Lunas', $paid ? 'done' : ($billed->sum('paid_amount') > 0 ? 'now' : 'todo'),
                match (true) {
                    $billed->isEmpty() => '—',
                    $paid => 'Lunas',
                    $settled => 'Sebagian belum ditagih',
                    default => $user->can('invoices.view') ? 'Sisa '.rp($billed->sum(fn ($i) => $i->remainingAmount())) : 'Belum lunas',
                },
                'invoices.show', $billed->firstWhere('payment_status', '!=', 'PAID') ?? $billed->last(), 'invoices.view'),
        ];
    }
}
