<!DOCTYPE html><html><head><meta charset="utf-8"><title>{{ $deliveryOrder->do_number }}</title>@include('pdf._head')
<style>
    body { font-size: 10.5px; }
    .grid th { background: #f4b183; }
    .grid td { padding: 5px 6px; }
    .grid .pic { max-width: 56px; max-height: 44px; }
</style></head><body>
@php
    $po = $deliveryOrder->poCustomer;
    $total = 0;
    $rows = fn ($list) => $list->flatMap(fn ($r) => array_map(fn ($c) => $c + ['name' => $r['name'], 'pic' => $r['pic']], \App\Support\Cartons::split($r['qty'], $r['per'])));
    $main = $rows($deliveryOrder->items->map(fn ($i) => ['name' => $i->poCustomerItem->product->name, 'qty' => $i->qty_shipped, 'per' => $i->qty_per_carton, 'pic' => $i->poCustomerItem->product->imageFile()])
        ->concat($deliveryOrder->extras->where('kind', 'KOMPONEN')->map(fn ($x) => ['name' => $x->description, 'qty' => $x->qty, 'per' => $x->qty_per_carton, 'pic' => null])));
    $rejects = $rows($deliveryOrder->extras->where('kind', 'REJECT')->map(fn ($x) => ['name' => $x->description, 'qty' => $x->qty, 'per' => $x->qty_per_carton, 'pic' => null])->values());
    $no = 0;
@endphp

<table class="plain"><tr>
    <td style="width:42%; background:#ed7d31; color:#fff; padding:14px">
        <img src="{{ public_path('images/raypack-logo-white.png') }}" style="width:170px" alt="Raypack"><br>
        <span style="font-size:9px">{{ \App\Models\Setting::get('company_address') }}</span></td>
    <td style="padding:20px 14px 0"><span style="font-size:26px; font-weight:bold; color:#ed7d31">SURAT JALAN</span></td>
</tr></table>

<table class="plain" style="margin-top:10px"><tr>
    <td style="width:52%"><strong>Kepada:</strong><br>{{ $po->customer->name }}<br>{{ $deliveryOrder->shipping_address ?: $po->customer->address }}</td>
    <td>No: <strong>{{ $deliveryOrder->do_number }}</strong><br>Tanggal kirim: {{ $deliveryOrder->delivery_date->format('d/m/Y') }}<br>
        Ref PO: {{ $po->customer_po_ref }} ({{ $po->po_number }})<br>
        Ekspedisi: {{ $deliveryOrder->expedition_name ?? '—' }} · Plat: {{ $deliveryOrder->vehicle_number ?? '—' }} · Supir: {{ $deliveryOrder->driver_name ?? '—' }}</td>
</tr></table>

<table class="grid">
    <thead><tr><th style="width:6%">No</th><th>Deskripsi</th><th style="width:13%">Qty Order</th><th style="width:13%">Qty / Karton</th><th style="width:11%">Pkgs (Ctns)</th><th style="width:14%">Pic</th></tr></thead>
    <tbody>
    @foreach ($main as $r)
        @php $total += (int) $r['cartons']; @endphp
        <tr><td class="c">{{ ++$no }}</td><td>{{ $r['name'] }}</td><td class="c">{{ $r['qty'] }}</td><td class="c">{{ $r['per'] ?? '—' }}</td><td class="c">{{ $r['cartons'] ?? '—' }}</td>
            <td class="c">@if ($r['pic'])<img class="pic" src="{{ $r['pic'] }}" alt="">@endif</td></tr>
    @endforeach
    @if ($rejects->isNotEmpty())
        <tr><td colspan="6" class="c soft"><strong>Data penggantian reject</strong></td></tr>
        @foreach ($rejects as $r)
            @php $total += (int) $r['cartons']; @endphp
            <tr class="soft"><td class="c">{{ ++$no }}</td><td>{{ $r['name'] }}</td><td class="c">{{ $r['qty'] }}</td><td class="c">{{ $r['per'] ?? '—' }}</td><td class="c">{{ $r['cartons'] ?? '—' }}</td><td></td></tr>
        @endforeach
    @endif
    <tr><td></td><td><strong>TOTAL</strong></td><td></td><td></td><td class="c"><strong>{{ $total ?: '—' }}</strong></td><td></td></tr>
    </tbody>
</table>

<div class="block">
    @if ($total)<p>*Total koli yang dikirim adalah {{ number_format($total, 0, ',', '.') }} koli.</p>@endif
    @if ($deliveryOrder->notes)<p class="pre">{{ $deliveryOrder->notes }}</p>@endif
    <p style="margin-top:24px">Tanggal :</p>
    <table class="plain"><tr>
        <td style="width:50%">Diserahkan Oleh :<br><br><br><br>( {{ $deliveryOrder->driver_name ?? '................' }} )</td>
        <td>Diterima Oleh :<br><br><br><br>( {{ $deliveryOrder->recipient_name ?? '................' }} )</td>
    </tr></table>
</div>
</body></html>
