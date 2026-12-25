<!DOCTYPE html><html><head><meta charset="utf-8"><title>{{ $invoice->invoice_number }}</title>@include('pdf._head')</head><body>
@include('pdf._banner', ['title' => 'INVOICE'])
@php
    $po = $invoice->poCustomer;
    $customer = $po->customer;
    $value = (float) $invoice->subtotal + (float) $invoice->tax_amount;
    $schedule = \App\Support\PaymentSchedule::amounts($po->payment_schedule, $value - (float) $invoice->dp_amount);
    $bank = \App\Models\Setting::get('bank_account');
@endphp

<table class="plain" style="margin-top:10px"><tr>
    <td style="width:52%; padding:0 8px 0 0">
        <table class="plain">
            <tr><td class="label">Invoice Information To:</td></tr>
            <tr><td class="soft" style="height:44px">{{ $customer->name }}<br>{{ $customer->address }}@if ($customer->npwp)<br>NPWP: {{ $customer->npwp }}@endif</td></tr>
        </table>
        <table class="plain" style="margin-top:8px">
            <tr><td class="label" style="width:40%">Customer ID</td><td class="soft">{{ $customer->code }}</td></tr>
            <tr><td class="label">Customer PIC</td><td class="soft">{{ $customer->pic_name }}</td></tr>
            <tr><td class="label">Contact No</td><td class="soft">{{ $customer->phone }}</td></tr>
        </table>
    </td>
    <td style="padding:0 0 0 8px">
        <table class="plain">
            <tr><td class="label" style="width:40%">Invoice No</td><td class="soft">{{ $invoice->invoice_number }}</td></tr>
            <tr><td class="label">Date</td><td class="soft">{{ $invoice->invoice_date->format('d/m/Y') }}</td></tr>
            <tr><td class="label">Due Date</td><td class="soft">{{ $invoice->due_date->format('d/m/Y') }}</td></tr>
            <tr><td class="label">PO Ref</td><td class="soft">{{ $po->customer_po_ref }} ({{ $po->po_number }})</td></tr>
        </table>
    </td>
</tr></table>

<table class="grid">
    <thead><tr><th style="width:4%">No</th><th style="width:16%">Product Picture</th><th>Product / Specification</th><th style="width:13%">Price</th><th style="width:11%">Quantity</th><th style="width:16%">Amount</th></tr></thead>
    <tbody>
    @foreach ($invoice->lines() as $line)
        @php $product = $line['item']->product; @endphp
        <tr>
            <td class="c">{{ $loop->iteration }}</td>
            <td class="c">@if ($product->imageFile())<img class="pic" src="{{ $product->imageFile() }}" alt="">@endif</td>
            <td><strong>{{ $product->name }}</strong>@if ($line['do'])<br><span class="muted">Surat Jalan {{ $line['do'] }}</span>@endif
                @php $spec = $line['item']->specification ?: $product->specification; @endphp@if ($spec)<br><span class="pre muted">{{ $spec }}</span>@endif</td>
            <td class="r">{{ rp($line['item']->selling_price) }}</td>
            <td class="c">{{ number_format($line['qty'], 0, ',', '.') }} {{ $product->unit }}</td>
            <td class="r">{{ rp($line['qty'] * $line['item']->selling_price) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if ($invoice->charges->isNotEmpty())
<table class="grid">
    <thead><tr><th style="width:4%">No</th><th style="width:16%">Date</th><th>Biaya Tambahan</th><th style="width:16%">Amount</th></tr></thead>
    <tbody>
    @foreach ($invoice->charges as $c)
        <tr><td class="c">{{ $loop->iteration }}</td><td class="c">{{ $c->charged_at->format('d/m/Y') }}</td><td>{{ $c->description }}</td><td class="r">{{ rp($c->amount) }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif

<table class="plain block" style="margin-top:8px"><tr><td style="width:45%"></td><td style="padding:0">
    <table class="totals">
        <tr><td style="width:24%"></td><td>SUB TOTAL</td><td class="r">{{ rp($invoice->subtotal) }}</td></tr>
        <tr><td></td><td>TAX{{ (float) $invoice->tax_amount > 0 ? ' 11%' : '' }}</td><td class="r">{{ (float) $invoice->tax_amount > 0 ? rp($invoice->tax_amount) : '-' }}</td></tr>
        <tr class="grand"><td></td><td>GRAND TOTAL</td><td class="r">{{ rp($value) }}</td></tr>
        @foreach ($invoice->charges as $c)
            <tr><td>{{ $c->charged_at->format('d-M-y') }}</td><td>+ {{ $c->description }}</td><td class="r">{{ rp($c->amount) }}</td></tr>
        @endforeach
        @if ((float) $invoice->dp_amount > 0)<tr><td></td><td>DP diterima</td><td class="r">- {{ rp($invoice->dp_amount) }}</td></tr>@endif
        @foreach ($invoice->payments->whereNull('voided_at') as $p)
            <tr><td>{{ $p->paid_at->format('d-M-y') }}</td><td>{{ $p->label }}</td><td class="r">- {{ rp($p->amount) }}</td></tr>
        @endforeach
        <tr class="grand"><td>{{ now()->format('d-M-y') }}</td><td>{{ $invoice->remainingAmount() > 0 ? 'TERTAGIH' : 'LUNAS' }}</td><td class="r">{{ rp($invoice->remainingAmount()) }}</td></tr>
    </table>
</td></tr></table>

@include('pdf._sign', ['fallback' => $invoice->verifier?->name])

<table class="plain block" style="margin-top:10px">
    <tr><td class="label">Term &amp; Conditions:</td></tr>
    @if ((float) $invoice->tax_amount <= 0)<tr><td class="soft">Tidak termasuk pajak</td></tr>@endif
    @foreach ($schedule as $t)
        <tr><td class="soft">{{ $t['percent'] }}% {{ $t['label'] }}: {{ rp($t['amount']) }}</td></tr>
    @endforeach
    <tr><td class="soft pre">{{ $bank ?: 'Pembayaran ditransfer ke rekening resmi '.\App\Models\Setting::get('company_name').'.' }}</td></tr>
</table>
@include('pdf._seller')
</body></html>
