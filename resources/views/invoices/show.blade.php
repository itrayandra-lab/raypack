@extends('layouts.app')
@section('title', $invoice->invoice_number)
@section('header', "Invoice {$invoice->invoice_number}")
@section('actions')
    <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="px-3 py-2 rounded border text-sm">Cetak PDF</a>
    @role('owner|finance')
        @if (! $invoice->verified_at)
            <form method="POST" action="{{ route('invoices.verify', $invoice) }}">@csrf<button class="bg-sky-700 text-white px-3 py-2 rounded text-sm">Verifikasi Invoice</button></form>
        @endif
    @endrole
@endsection
@section('content')
<div class="grid md:grid-cols-4 gap-4 text-sm mb-4">
    <div><p class="text-slate-500">Customer</p><p class="font-medium">{{ $invoice->poCustomer->customer->name }}</p></div>
    <div><p class="text-slate-500">Tgl Invoice / Jatuh Tempo</p><p class="font-medium">{{ $invoice->invoice_date->format('d/m/Y') }} / {{ $invoice->due_date->format('d/m/Y') }}</p></div>
    <div><p class="text-slate-500">Status Pembayaran</p><p class="font-medium">{{ $invoice->payment_status }}</p></div>
    <div><p class="text-slate-500">Verifikasi</p><p class="font-medium">{{ $invoice->verified_at ? $invoice->verifier?->name.' · '.$invoice->verified_at->format('d/m/Y H:i') : 'Belum' }}</p></div>
</div>

<table class="w-full text-sm mb-4">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">Surat Jalan</th><th class="p-2">Produk</th><th class="p-2 text-right">Qty</th><th class="p-2 text-right">Harga Jual</th><th class="p-2 text-right">Subtotal</th></tr></thead>
    <tbody>
    @foreach ($invoice->deliveryOrders as $do)
        @foreach ($do->items as $it)
            <tr class="border-t">
                <td class="p-2">{{ $do->do_number }}</td><td class="p-2">{{ $it->poCustomerItem->product->name }}</td>
                <td class="p-2 text-right">{{ $it->qty_shipped }}</td><td class="p-2 text-right">{{ rp($it->poCustomerItem->selling_price) }}</td>
                <td class="p-2 text-right">{{ rp($it->qty_shipped * $it->poCustomerItem->selling_price) }}</td>
            </tr>
        @endforeach
    @endforeach
    </tbody>
</table>

<div class="ml-auto w-full md:w-96 text-sm space-y-1">
    <div class="flex justify-between"><span>Subtotal</span><span>{{ rp($invoice->subtotal) }}</span></div>
    <div class="flex justify-between"><span>PPN 11%</span><span>{{ rp($invoice->tax_amount) }}</span></div>
    <div class="flex justify-between"><span>DP</span><span>- {{ rp($invoice->dp_amount) }}</span></div>
    <div class="flex justify-between font-semibold border-t pt-1"><span>Total Tagihan</span><span>{{ rp($invoice->total_amount) }}</span></div>
    <div class="flex justify-between"><span>Sudah dibayar</span><span>{{ rp($invoice->paid_amount) }}</span></div>
    <div class="flex justify-between"><span>JIS / Infak</span><span>{{ rp($invoice->jis_amount) }}</span></div>
</div>

@role('owner|finance')
<div class="grid md:grid-cols-2 gap-6 mt-8">
    <form method="POST" action="{{ route('invoices.payment', $invoice) }}" class="border rounded p-4 space-y-2">
        @csrf
        <p class="font-medium text-sm">Catat Pembayaran Masuk</p>
        <input type="number" min="1" step="0.01" name="amount" required placeholder="Jumlah (IDR)" class="w-full border rounded px-3 py-2">
        <button class="bg-emerald-700 text-white px-3 py-2 rounded text-sm" @disabled($invoice->payment_status === 'PAID')>Simpan Pembayaran</button>
    </form>
    <form method="POST" action="{{ route('invoices.jis', $invoice) }}" class="border rounded p-4 space-y-2">
        @csrf
        <p class="font-medium text-sm">Status Penyaluran JIS / Infak</p>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="disbursed" value="1" @checked($invoice->jis_disbursed)> Sudah disalurkan</label>
        <button class="bg-slate-900 text-white px-3 py-2 rounded text-sm">Simpan Status</button>
    </form>
</div>
@endrole
@endsection
