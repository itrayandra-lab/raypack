@extends('layouts.app')
@section('title', $customer->name)
@section('header', $customer->name)
@section('breadcrumb', 'Customer · '.$customer->code)
@section('actions')
    @can('quotations.manage')
        <a href="{{ route('quotations.create') }}" class="btn btn-primary">+ Quotation</a>
    @endcan
    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-ghost">Ubah</a>
@endsection
@section('content')
<dl class="meta mb-5 grid gap-4 text-sm md:grid-cols-4">
    <div><dt>PIC</dt><dd>{{ $customer->pic_name ?: '—' }}</dd><dd class="!font-normal">{{ $customer->phone }}</dd></div>
    <div><dt>Termin / PKP</dt><dd>{{ $customer->top_days }} hari · {{ $customer->is_pkp ? 'PKP' : 'Non-PKP' }}</dd></div>
    @can('invoices.view')
    <div><dt>Total ditagih</dt><dd class="font-serif text-2xl">{{ rp($invoices->sum('total_amount')) }}</dd></div>
    <div><dt>Belum dibayar</dt><dd class="font-serif text-2xl">{{ rp($invoices->sum(fn ($i) => $i->remainingAmount())) }}</dd></div>
    @endcan
    <div class="md:col-span-4"><dt>Alamat</dt><dd class="!font-normal">{{ $customer->address ?: '—' }}</dd>
        @foreach ($customer->addresses as $a)<dd class="!font-normal">{{ $a->label ?: 'Kirim' }}: {{ $a->address }}</dd>@endforeach</div>
</dl>
<div class="grid gap-4 lg:grid-cols-3">
    @foreach (array_filter([
        auth()->user()->can('quotations.view') ? ['Quotation', $customer->quotations->map(fn ($q) => [route('quotations.show', $q), $q->quote_number, $q->quote_date, $q->status])] : null,
        ['PO Customer', $customer->poCustomers->map(fn ($p) => [route('po-customers.show', $p), $p->po_number, $p->po_date, $p->status])],
        auth()->user()->can('invoices.view') ? ['Invoice', $invoices->map(fn ($i) => [route('invoices.show', $i), $i->invoice_number, $i->invoice_date, $i->payment_status])] : null,
    ]) as [$title, $rows])
        <section class="min-w-0 rounded-lg border border-slate-200 p-3">
            <h3 class="mb-2 font-semibold">{{ $title }}</h3>
            <ul class="divide-y divide-slate-200/80 text-sm">
                @forelse ($rows->take(10) as [$url, $number, $date, $status])
                    <li class="flex items-center justify-between gap-2 py-2"><span><a class="link" href="{{ $url }}">{{ $number }}</a><span class="block text-xs text-slate-500">{{ $date->format('d/m/Y') }}</span></span><x-status :value="$status" /></li>
                @empty
                    <li class="empty !py-4">Belum ada.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</div>
@endsection
