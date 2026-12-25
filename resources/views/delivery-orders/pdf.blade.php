<!DOCTYPE html><html><head><meta charset="utf-8">@include('pdf._head')</head><body>
<table class="head"><tr><td><h1>SURAT JALAN</h1><div class="muted">{{ config('app.name') }}</div></td>
<td class="r"><div>No: <strong>{{ $deliveryOrder->do_number }}</strong></div><div>Tanggal Kirim: {{ $deliveryOrder->delivery_date->format('d/m/Y') }}</div>
<div>Referensi PO: {{ $deliveryOrder->poCustomer->po_number }} / {{ $deliveryOrder->poCustomer->customer_po_ref }}</div></td></tr></table>

<p><strong>Kepada:</strong><br>{{ $deliveryOrder->poCustomer->customer->name }}<br>{{ $deliveryOrder->poCustomer->customer->address }}</p>
<p>Ekspedisi: {{ $deliveryOrder->expedition_name ?? '—' }} &nbsp;|&nbsp; Plat Nomor: {{ $deliveryOrder->vehicle_number ?? '—' }} &nbsp;|&nbsp; Supir: {{ $deliveryOrder->driver_name ?? '—' }}</p>

<table>
<thead><tr><th>No</th><th>Produk</th><th>SKU</th><th class="r">Qty Kirim</th><th>Satuan</th></tr></thead>
<tbody>
@foreach ($deliveryOrder->items as $i)
<tr><td>{{ $loop->iteration }}</td><td>{{ $i->poCustomerItem->product->name }}</td><td>{{ $i->poCustomerItem->product->sku }}</td>
<td class="r">{{ $i->qty_shipped }}</td><td>{{ $i->poCustomerItem->product->unit }}</td></tr>
@endforeach
</tbody>
</table>
<p class="muted">Sisa PO belum terkirim dapat dilihat pada dokumen PO Customer.</p>

<table class="sign"><tr><td>Pengirim,<br><br><br><br>( {{ $deliveryOrder->driver_name ?? '................' }} )</td>
<td>Penerima,<br><br><br><br>( {{ $deliveryOrder->recipient_name ?? '................' }} )</td></tr></table>
</body></html>
