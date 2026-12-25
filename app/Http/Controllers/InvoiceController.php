<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Services\DocumentNumberService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    private const PPN_RATE = 0.11;

    public function index()
    {
        $invoices = Invoice::with('poCustomer.customer')->orderByDesc('invoice_date')->orderByDesc('id')->paginate(20);
        $invoices->getCollection()->each(function (Invoice $inv) {
            if ($inv->payment_status !== 'PAID') {
                $inv->refreshPaymentStatus();
            }
        });

        return view('invoices.index', compact('invoices'));
    }

    // DO yang sudah DELIVERED dan belum pernah ditagihkan.
    public function create(PoCustomer $poCustomer)
    {
        $deliveryOrders = DeliveryOrder::where('po_customer_id', $poCustomer->id)
            ->where('status', 'DELIVERED')
            ->whereDoesntHave('invoices')
            ->with('items.poCustomerItem.product')
            ->get();

        return view('invoices.form', compact('poCustomer', 'deliveryOrders'));
    }

    public function store(Request $request, PoCustomer $poCustomer)
    {
        $data = $request->validate([
            'delivery_order_ids' => 'required|array|min:1',
            'delivery_order_ids.*' => 'integer',
            'invoice_date' => 'required|date',
            'dp_amount' => 'nullable|numeric|min:0',
        ]);

        $dos = DeliveryOrder::with('items.poCustomerItem')
            ->where('po_customer_id', $poCustomer->id)
            ->where('status', 'DELIVERED')
            ->whereDoesntHave('invoices')
            ->whereIn('id', $data['delivery_order_ids'])
            ->get();
        if ($dos->count() !== count(array_unique($data['delivery_order_ids']))) {
            return back()->withInput()->with('error', 'Ada Surat Jalan yang tidak valid atau sudah ditagihkan.');
        }

        // Harga dan JIS diambil dari item PO Customer, sesuai qty yang dikirim.
        $subtotal = 0;
        $jis = 0;
        foreach ($dos as $do) {
            foreach ($do->items as $row) {
                $subtotal += $row->qty_shipped * (float) $row->poCustomerItem->selling_price;
                $jis += $row->qty_shipped * (float) $row->poCustomerItem->jis_amount;
            }
        }
        $tax = $poCustomer->customer->is_pkp ? round($subtotal * self::PPN_RATE, 2) : 0;
        $dp = (float) ($data['dp_amount'] ?? 0);

        DB::transaction(function () use ($data, $poCustomer, $dos, $subtotal, $tax, $dp, $jis) {
            $invoice = Invoice::create([
                'invoice_number' => DocumentNumberService::next('INV', Invoice::class, 'invoice_number'),
                'po_customer_id' => $poCustomer->id,
                'invoice_date' => $data['invoice_date'],
                'due_date' => Carbon::parse($data['invoice_date'])->addDays($poCustomer->customer->top_days)->toDateString(),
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
        });

        return redirect()->route('invoices.index')->with('ok', 'Invoice dibuat.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['poCustomer.customer', 'deliveryOrders.items.poCustomerItem.product', 'verifier']);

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
        $data = $request->validate(['amount' => 'required|numeric|min:1']);
        $remaining = (float) $invoice->total_amount - (float) $invoice->paid_amount;
        if ($data['amount'] > $remaining) {
            return back()->with('error', 'Jumlah bayar melebihi sisa tagihan.');
        }
        $invoice->paid_amount = (float) $invoice->paid_amount + $data['amount'];
        $invoice->refreshPaymentStatus();

        return back()->with('ok', 'Pembayaran dicatat.');
    }

    // Status penyaluran dana JIS/Infak.
    public function jis(Request $request, Invoice $invoice)
    {
        $disbursed = $request->boolean('disbursed');
        $invoice->update(['jis_disbursed' => $disbursed, 'jis_disbursed_at' => $disbursed ? now() : null]);

        return back()->with('ok', 'Status penyaluran JIS diperbarui.');
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['poCustomer.customer', 'deliveryOrders.items.poCustomerItem.product']);

        return Pdf::loadView('invoices.pdf', compact('invoice'))
            ->setPaper('a4')->stream(str_replace('/', '-', $invoice->invoice_number).'.pdf');
    }
}
