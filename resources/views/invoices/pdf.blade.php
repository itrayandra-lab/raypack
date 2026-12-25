<!DOCTYPE html><html><head><meta charset="utf-8">@include('pdf._head')</head><body>
<table class="head"><tr><td><h1>INVOICE</h1><div class="muted">{{ config('app.name') }}</div></td>
<td class="r"><div>No: <strong>{{ $invoice->invoice_number }}</strong></div><div>Tanggal: {{ $invoice->invoice_date->format('d/m/Y') }}</div>
<div>Jatuh Tempo: {{ $invoice->due_date->format('d/m/Y') }}</div></td></tr></table>
<p><strong>Kepada:</strong><br>{{ $invoice->poCustomer->customer->name }}<br>{{ $invoice->poCustomer->customer->address }}<br>
@if($invoice->poCustomer->customer->npwp)NPWP: {{ $invoice->poCustomer->customer->npwp }}@endif</p>
<p class="muted">Ref PO Customer: {{ $invoice->poCustomer->customer_po_ref }} ({{ $invoice->poCustomer->po_number }})</p>
<table>
<thead><tr><th>No</th><th>Surat Jalan</th><th>Produk</th><th class="r">Qty</th><th class="r">Harga</th><th class="r">Subtotal</th></tr></thead>
<tbody>
@php $n = 0; @endphp
@foreach ($invoice->deliveryOrders as $do)
@foreach ($do->items as $it)
@php $n++; @endphp
<tr><td>{{ $n }}</td><td>{{ $do->do_number }}</td><td>{{ $it->poCustomerItem->product->name }}</td>
<td class="r">{{ $it->qty_shipped }}</td><td class="r">{{ rp($it->poCustomerItem->selling_price) }}</td>
<td class="r">{{ rp($it->qty_shipped * $it->poCustomerItem->selling_price) }}</td></tr>
@endforeach
@endforeach
</tbody>
</table>
<table class="head" style="margin-top:8px"><tr><td></td><td class="r" style="width:45%">
Subtotal: {{ rp($invoice->subtotal) }}<br>PPN 11%: {{ rp($invoice->tax_amount) }}<br>DP: - {{ rp($invoice->dp_amount) }}<br>
<strong>Total Tagihan: {{ rp($invoice->total_amount) }}</strong></td></tr></table>
<p class="muted">Pembayaran ditransfer ke rekening resmi {{ config('app.name') }}.</p>
<table class="sign"><tr><td></td><td>Hormat kami,<br><br><br><br>( {{ $invoice->verifier?->name ?? '................' }} )</td></tr></table>
</body></html>
