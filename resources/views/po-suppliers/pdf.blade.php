<!DOCTYPE html><html><head><meta charset="utf-8">@include('pdf._head')</head><body>
@include('pdf._banner', ['title' => 'PURCHASE ORDER'])
<table class="plain" style="margin-top:10px"><tr><td>@include('pdf._company')</td>
<td class="r"><div>No: <strong>{{ $poSupplier->po_supplier_number }}</strong></div><div>Tanggal: {{ $poSupplier->po_date->format('d/m/Y') }}</div>
@if($poSupplier->eta_date)<div>ETA: {{ $poSupplier->eta_date->format('d/m/Y') }}</div>@endif</td></tr></table>

<p><strong>Supplier:</strong><br>{{ $poSupplier->supplier->name }} ({{ $poSupplier->supplier->origin_type }}@if($poSupplier->supplier->country), {{ $poSupplier->supplier->country }}@endif)<br>{{ $poSupplier->supplier->address }}</p>

<table class="grid">
<thead><tr><th>No</th><th>Produk</th><th class="r">Qty</th><th class="r">Harga Beli ({{ $poSupplier->currency }})</th><th class="r">Subtotal ({{ $poSupplier->currency }})</th></tr></thead>
<tbody>
@foreach ($poSupplier->items as $i)
<tr><td>{{ $loop->iteration }}</td><td>{{ $i->product->name }} <span class="muted">({{ $i->product->sku }})</span></td>
<td class="r">{{ $i->qty }}</td><td class="r">{{ number_format($i->unit_cost, 2, ',', '.') }}</td><td class="r">{{ number_format($i->subtotal, 2, ',', '.') }}</td></tr>
@endforeach
</tbody>
</table>

<table class="plain" style="margin-top:8px"><tr><td></td><td class="r" style="width:45%">
Kurs ke IDR: {{ number_format($poSupplier->exchange_rate, 4, ',', '.') }}<br>
Ongkir: {{ rp($poSupplier->freight_cost) }}<br>Bea masuk: {{ rp($poSupplier->import_duty) }}<br>
<strong>Total (IDR): {{ rp($poSupplier->total_amount) }}</strong></td></tr></table>

<table class="plain c" style="margin-top:50px"><tr><td>Dibuat oleh,<br><br><br><br>( {{ auth()->user()->name }} )</td><td>Disetujui supplier,<br><br><br><br>( ................................ )</td></tr></table>
</body></html>
