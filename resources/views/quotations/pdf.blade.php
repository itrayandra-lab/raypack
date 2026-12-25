<!DOCTYPE html><html><head><meta charset="utf-8">@include('pdf._head')</head><body>
<table class="head"><tr><td><h1>{{ config('app.name') }}</h1><div class="muted">Packaging — Lokal &amp; Impor</div></td>
<td class="r"><h1>PENAWARAN HARGA</h1><div>No: {{ $quotation->quote_number }}@if($quotation->revision_number > 1) (Revisi {{ $quotation->revision_number - 1 }}) @endif</div>
<div>Tanggal: {{ $quotation->quote_date->format('d/m/Y') }}</div>@if($quotation->valid_until)<div>Berlaku s/d: {{ $quotation->valid_until->format('d/m/Y') }}</div>@endif</td></tr></table>

<p><strong>Kepada:</strong><br>{{ $quotation->customer->name }}<br>{{ $quotation->customer->address }}<br>
@if($quotation->customer->pic_name)PIC: {{ $quotation->customer->pic_name }}@endif</p>

<table>
<thead><tr><th>No</th><th>Produk</th><th class="r">Qty</th><th>Satuan</th><th class="r">Harga / unit</th><th class="r">Subtotal</th><th>Harga Penawaran Sebelumnya</th></tr></thead>
<tbody>
@php $grand = 0; @endphp
@foreach ($quotation->items as $i)
@php $sub = $i->qty * (float) $i->selling_price; $grand += $sub; @endphp
<tr>
<td>{{ $loop->iteration }}</td>
<td>{{ $i->product->name }}<br><span class="muted">SKU: {{ $i->product->sku }}</span></td>
<td class="r">{{ $i->qty }}</td><td>{{ $i->product->unit }}</td>
<td class="r">{{ rp($i->selling_price) }}</td><td class="r">{{ rp($sub) }}</td>
<td>@if($i->previous_price !== null){{ rp($i->previous_price) }}<br><span class="muted">{{ $i->previous_quote_date->format('d/m/Y') }}</span>@else — @endif</td>
</tr>
@endforeach
</tbody>
<tfoot><tr><th colspan="5" class="r">Total</th><th class="r">{{ rp($grand) }}</th><th></th></tr></tfoot>
</table>

@if($quotation->notes)<p><strong>Catatan:</strong> {{ $quotation->notes }}</p>@endif
<p class="muted">Harga di atas belum termasuk PPN jika tidak tercantum. Harga sebelumnya adalah penawaran terakhir kepada customer ini sebagai pembanding.</p>

<table class="sign"><tr><td>Hormat kami,<br><br><br><br>( {{ auth()->user()->name }} )</td><td>Disetujui oleh customer,<br><br><br><br>( ................................ )</td></tr></table>
</body></html>
