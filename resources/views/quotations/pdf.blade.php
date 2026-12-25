<!DOCTYPE html><html><head><meta charset="utf-8"><title>{{ $quotation->quote_number }}</title>@include('pdf._head')</head><body>
@include('pdf._banner', ['title' => 'PRICE QUOTATION'])
@php
    $customer = $quotation->customer;
    $total = $quotation->total();
    $tax = $customer->is_pkp ? round($total * 0.11, 2) : null;
    $grand = $total + ($tax ?? 0);
@endphp

<table class="plain" style="margin-top:10px"><tr>
    <td style="width:52%; padding:0 8px 0 0">
        <table class="plain">
            <tr><td class="label">Price Quotation Information To:</td></tr>
            <tr><td class="soft" style="height:44px">{{ $customer->name }}<br>{{ $customer->address }}</td></tr>
        </table>
        <table class="plain" style="margin-top:8px">
            <tr><td class="label" style="width:40%">Customer ID</td><td class="soft">{{ $customer->code }}</td></tr>
            <tr><td class="label">Customer PIC</td><td class="soft">{{ $customer->pic_name }}</td></tr>
            <tr><td class="label">Contact No</td><td class="soft">{{ $customer->phone }}</td></tr>
        </table>
    </td>
    <td style="padding:0 0 0 8px">
        <table class="plain">
            <tr><td class="label" style="width:40%">Quote No</td><td class="soft">{{ $quotation->quote_number }}@if ($quotation->revision_number > 1) (Rev. {{ $quotation->revision_number - 1 }})@endif</td></tr>
            <tr><td class="label">Date</td><td class="soft">{{ $quotation->quote_date->format('d/m/Y') }}</td></tr>
            <tr><td class="label">Sales ID</td><td class="soft">{{ $quotation->creator?->sales_code }}</td></tr>
            <tr><td class="label">PQ Valid Until</td><td class="soft">{{ $quotation->valid_until?->format('d/m/Y') }}</td></tr>
        </table>
        <table class="plain" style="margin-top:8px">
            <tr><td class="label">Comment For Special Instruction</td></tr>
            <tr><td class="soft" style="height:26px">{{ $quotation->subject }}</td></tr>
        </table>
    </td>
</tr></table>

<table class="grid">
    <thead><tr><th style="width:4%">No</th><th style="width:16%">Real Picture</th><th style="width:19%">Product</th><th>Specification</th><th style="width:13%">Price</th><th style="width:8%">MOQ / Qty</th><th style="width:14%">Amount</th></tr></thead>
    <tbody>
    @foreach ($quotation->items as $i)
        <tr>
            <td class="c">{{ $loop->iteration }}</td>
            <td class="c">@if ($i->product->imageFile())<img class="pic" src="{{ $i->product->imageFile() }}" alt="">@endif</td>
            <td><strong>{{ $i->product->name }}</strong>@if ($i->is_option)<br><span class="muted">Opsi alternatif</span>@endif
                @if ($i->note)<br><span style="color:#c00">{{ $i->note }}</span>@endif</td>
            <td class="pre">{{ $i->specification }}</td>
            <td class="r">{{ rp($i->selling_price) }}@if ($i->previous_price !== null)<br><span class="muted">Sebelumnya {{ rp($i->previous_price) }}<br>{{ $i->previous_quote_date->format('d/m/Y') }}</span>@endif</td>
            <td class="c">{{ number_format($i->qty, 0, ',', '.') }}<br><span class="muted">{{ $i->product->unit }}</span></td>
            <td class="r">{{ rp($i->qty * $i->selling_price) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="plain block" style="margin-top:8px"><tr><td style="width:55%"></td><td style="padding:0">
    <table class="totals">
        <tr><td>TOTAL</td><td class="r">{{ rp($total) }}</td></tr>
        <tr><td>TAX{{ $tax === null ? '' : ' 11%' }}</td><td class="r">{{ $tax === null ? '-' : rp($tax) }}</td></tr>
        <tr class="grand"><td>GRAND TOTAL</td><td class="r">{{ rp($grand) }}</td></tr>
    </table>
</td></tr></table>

@include('pdf._sign', ['fallback' => $quotation->creator?->name])

<div class="block">
<table class="plain" style="margin-top:10px">
    <tr><td class="label" colspan="2">Term &amp; Conditions:</td></tr>
    @php $n = 0; @endphp
    @foreach (array_filter(array_map('trim', explode("\n", (string) $quotation->terms))) as $line)
        <tr><td class="soft" colspan="2">{{ ++$n }}. {{ $line }}</td></tr>
    @endforeach
    @if ($quotation->payment_schedule)
        <tr><td class="soft" colspan="2">{{ ++$n }}. Pembayaran:</td></tr>
        @foreach (\App\Support\PaymentSchedule::amounts($quotation->payment_schedule, $grand) as $t)
            <tr><td class="soft" style="padding-left:22px">- {{ $t['percent'] }}% {{ $t['label'] }}</td><td class="soft r">{{ rp($t['amount']) }}</td></tr>
        @endforeach
    @endif
    @if ($quotation->notes)<tr><td class="soft" colspan="2">Catatan: {{ $quotation->notes }}</td></tr>@endif
</table>
</div>
@include('pdf._seller', ['seller' => $quotation->creator])
</body></html>
