<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\InvoiceCharge;
use App\Models\InvoicePayment;
use App\Models\PoCustomer;
use App\Services\DocumentNumberService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceController extends Controller
{
    private const PPN_RATE = 0.11;

    public function index(Request $request)
    {
        Invoice::syncOverdue();

        $invoices = Invoice::with('poCustomer.customer')
            ->when($request->status, fn ($q, $s) => $q->where('payment_status', $s))
            ->when($request->boolean('overdue'), fn ($q) => $q->pastDue())
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('invoice_number', 'like', "%$s%")
                ->orWhereHas('poCustomer.customer', fn ($c) => $c->where('name', 'like', "%$s%"))))
            ->orderByDesc('invoice_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('invoices.index', compact('invoices'));
    }

    // Dua cara menagih: per Surat Jalan yang sudah diterima, atau seluruh PO lalu dicicil per termin.
    public function create(PoCustomer $poCustomer)
    {
        abort_if($poCustomer->status === 'CANCELLED', 403, 'PO ini sudah dibatalkan.');
        $poCustomer->load(['customer', 'items.product']);
        $deliveryOrders = $this->billable($poCustomer)->with('items.poCustomerItem.product')->get();
        $hasInvoice = $poCustomer->invoices()->exists();
        $hasFullInvoice = $poCustomer->invoices()->where('basis', 'PO')->exists();

        return view('invoices.form', compact('poCustomer', 'deliveryOrders', 'hasInvoice', 'hasFullInvoice'));
    }

    public function store(Request $request, PoCustomer $poCustomer)
    {
        abort_if($poCustomer->status === 'CANCELLED', 403, 'PO ini sudah dibatalkan.');
        $basis = $request->input('basis') === 'PO' ? 'PO' : 'SJ';
        $data = $request->validate([
            'delivery_order_ids' => [$basis === 'SJ' ? 'required' : 'nullable', 'array'],
            'delivery_order_ids.*' => 'integer',
            'invoice_date' => 'required|date',
            'dp_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $invoice = DB::transaction(function () use ($data, $basis, $poCustomer) {
                // Kunci PO supaya klik ganda tidak menagih barang yang sama dua kali.
                $po = PoCustomer::whereKey($poCustomer->id)->lockForUpdate()->firstOrFail();
                $po->load(['customer', 'items']);
                $dos = collect();

                if ($basis === 'PO') {
                    if ($po->invoices()->exists()) {
                        throw new RuntimeException('PO ini sudah punya invoice, tidak bisa ditagih seluruhnya lagi.');
                    }
                    $lines = $po->items->map(fn ($i) => [$i, $i->qty]);
                } else {
                    if ($po->invoices()->where('basis', 'PO')->exists()) {
                        throw new RuntimeException('PO ini sudah ditagih seluruhnya. Catat pembayaran di invoice tersebut.');
                    }
                    $dos = $this->billable($po)->with('items.poCustomerItem')->whereIn('id', $data['delivery_order_ids'])->get();
                    if ($dos->count() !== count(array_unique($data['delivery_order_ids']))) {
                        throw new RuntimeException('Ada Surat Jalan yang tidak valid atau sudah ditagihkan.');
                    }
                    $lines = $dos->flatMap(fn ($do) => $do->items->map(fn ($r) => [$r->poCustomerItem, $r->qty_shipped]));
                }

                // Harga dan JIS diambil dari item PO Customer.
                $subtotal = $lines->sum(fn ($l) => $l[1] * (float) $l[0]->selling_price);
                $jis = $lines->sum(fn ($l) => $l[1] * (float) $l[0]->jis_amount);
                $tax = $po->customer->is_pkp ? round($subtotal * self::PPN_RATE, 2) : 0;
                $dp = $basis === 'SJ' ? (float) ($data['dp_amount'] ?? 0) : 0;
                if ($dp > round($subtotal + $tax, 2)) {
                    throw new RuntimeException('DP tidak boleh melebihi nilai tagihan ('.rp($subtotal + $tax).').');
                }

                $invoice = Invoice::create([
                    'invoice_number' => DocumentNumberService::next('INV', Invoice::class, 'invoice_number'),
                    'po_customer_id' => $po->id,
                    'basis' => $basis,
                    'invoice_date' => $data['invoice_date'],
                    'due_date' => Carbon::parse($data['invoice_date'])->addDays($po->customer->top_days)->toDateString(),
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'dp_amount' => $dp,
                    'total_amount' => $subtotal + $tax - $dp,
                    'paid_amount' => 0,
                    'jis_amount' => $jis,
                    'payment_status' => 'UNPAID',
                ]);
                $invoice->deliveryOrders()->attach($dos->pluck('id'));
                $invoice->refreshPaymentStatus();

                return $invoice;
            }, 3);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice)->with('ok', 'Invoice dibuat.');
    }

    // Biaya tambahan di luar harga barang, mis. pengiriman udara atau ongkir sample.
    public function addCharge(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'charged_at' => 'required|date',
            'description' => 'required|string|max:200',
            'charge_amount' => 'required|numeric|min:1|max:100000000000',
        ], [], ['charged_at' => 'tanggal biaya', 'description' => 'keterangan biaya', 'charge_amount' => 'jumlah biaya']);

        DB::transaction(function () use ($invoice, $data) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $inv->charges()->create(['charged_at' => $data['charged_at'], 'description' => $data['description'], 'amount' => $data['charge_amount']]);
            // Nilai tagihan berubah, jadi perlu diverifikasi ulang.
            $inv->fill(['verified_by' => null, 'verified_at' => null]);
            $inv->recalculateTotal();
        });

        return back()->with('ok', 'Biaya tambahan ditambahkan.');
    }

    public function removeCharge(Invoice $invoice, InvoiceCharge $charge)
    {
        abort_unless($charge->invoice_id === $invoice->id, 404);

        $removed = DB::transaction(function () use ($invoice, $charge) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (round((float) $inv->total_amount - (float) $charge->amount, 2) < (float) $inv->paid_amount) {
                return false;
            }
            $charge->delete();
            $inv->fill(['verified_by' => null, 'verified_at' => null]);
            $inv->recalculateTotal();

            return true;
        });

        return $removed
            ? back()->with('ok', 'Biaya tambahan dihapus.')
            : back()->with('error', 'Biaya tidak bisa dihapus: pembayaran sudah melebihi tagihan tanpa biaya ini.');
    }

    // Invoice salah buat boleh dihapus selama belum ada pembayaran dan belum diverifikasi.
    public function destroy(Invoice $invoice)
    {
        $deleted = DB::transaction(function () use ($invoice) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ((float) $inv->paid_amount > 0 || $inv->verified_at || $inv->payments()->exists()) {
                return false;
            }
            $inv->delete();

            return true;
        });

        return $deleted
            ? redirect()->route('po-customers.show', $invoice->po_customer_id)->with('ok', 'Invoice dihapus.')
            : back()->with('error', 'Invoice yang punya riwayat pembayaran atau sudah diverifikasi tidak bisa dihapus.');
    }

    private function billable(PoCustomer $poCustomer)
    {
        return DeliveryOrder::where('po_customer_id', $poCustomer->id)->where('status', 'DELIVERED')->whereDoesntHave('invoices')->whereHas('items');
    }

    public function show(Invoice $invoice)
    {
        if ($invoice->payment_status !== 'PAID') {
            $invoice->refreshPaymentStatus();
        }
        $invoice->load(['poCustomer.customer', 'poCustomer.items.product', 'deliveryOrders.items.poCustomerItem.product', 'verifier', 'charges', 'payments']);

        return view('invoices.show', compact('invoice'));
    }

    // Verifikasi Finance.
    public function verify(Request $request, Invoice $invoice)
    {
        if ($invoice->verified_at) {
            return back()->with('error', 'Invoice sudah diverifikasi.');
        }
        $invoice->update(['verified_by' => $request->user()->id, 'verified_at' => now()]);

        return back()->with('ok', 'Invoice diverifikasi.');
    }

    // Pembayaran masuk. Invoice yang sudah lunas tidak bisa diubah.
    public function payment(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'paid_at' => 'nullable|date|before_or_equal:today',
            'label' => 'nullable|string|max:100',
        ], [], ['amount' => 'jumlah bayar', 'paid_at' => 'tanggal bayar', 'label' => 'keterangan']);

        // Dikunci supaya dua pembayaran bersamaan tidak melebihi tagihan.
        $recorded = DB::transaction(function () use ($invoice, $data, $request) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $remaining = round((float) $inv->total_amount - (float) $inv->paid_amount, 2);
            if (round((float) $data['amount'], 2) > $remaining) {
                return false;
            }
            $inv->payments()->create([
                'paid_at' => $data['paid_at'] ?? now()->toDateString(),
                'label' => ($data['label'] ?? null) ?: 'Pembayaran',
                'amount' => $data['amount'],
                'recorded_by' => $request->user()->id,
            ]);
            $inv->paid_amount = round((float) $inv->paid_amount + (float) $data['amount'], 2);
            $inv->refreshPaymentStatus();

            return true;
        });

        return $recorded
            ? back()->with('ok', 'Pembayaran dicatat.')
            : back()->with('error', 'Jumlah bayar melebihi sisa tagihan.');
    }

    // Pembayaran salah catat: ditandai batal, total dibayar dihitung ulang.
    public function voidPayment(Request $request, Invoice $invoice, InvoicePayment $payment)
    {
        abort_unless($payment->invoice_id === $invoice->id, 404);
        $data = $request->validate(['reason' => 'required|string|max:200'], [], ['reason' => 'alasan']);

        $done = DB::transaction(function () use ($request, $invoice, $payment, $data) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $row = InvoicePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($row->voided_at) {
                return false;
            }
            $row->update(['voided_at' => now(), 'voided_by' => $request->user()->id, 'void_reason' => $data['reason']]);
            $inv->paid_amount = round((float) $inv->payments()->whereNull('voided_at')->sum('amount'), 2);
            $inv->verified_at = null;
            $inv->verified_by = null;
            $inv->refreshPaymentStatus();
            $inv->save();

            return true;
        });

        return $done ? back()->with('ok', 'Pembayaran dibatalkan.') : back()->with('error', 'Pembayaran ini sudah dibatalkan.');
    }

    // Status penyaluran dana JIS/Infak.
    public function jis(Request $request, Invoice $invoice)
    {
        $disbursed = $request->boolean('disbursed');
        $invoice->update(['jis_disbursed' => $disbursed, 'jis_disbursed_at' => $disbursed ? ($invoice->jis_disbursed_at ?? now()) : null]);

        return back()->with('ok', 'Status penyaluran JIS diperbarui.');
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['poCustomer.customer', 'poCustomer.items.product', 'deliveryOrders.items.poCustomerItem.product', 'charges', 'payments', 'verifier']);

        return Pdf::loadView('invoices.pdf', compact('invoice'))
            ->setPaper('a4')->stream(str_replace('/', '-', $invoice->invoice_number).'.pdf');
    }
}
