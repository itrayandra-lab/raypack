@extends('layouts.app')
@section('title', 'Invoice')
@section('header', 'Invoice (Tagihan)')
@section('content')
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr><th class="p-2">No Invoice</th><th class="p-2">Customer</th><th class="p-2">Tgl Invoice</th><th class="p-2">Jatuh Tempo</th><th class="p-2 text-right">Total</th><th class="p-2 text-right">Dibayar</th><th class="p-2">Status</th><th class="p-2">Verifikasi</th><th class="p-2"></th></tr></thead>
    <tbody>
    @forelse ($invoices as $inv)
        <tr class="border-t">
            <td class="p-2">{{ $inv->invoice_number }}</td><td class="p-2">{{ $inv->poCustomer->customer->name }}</td>
            <td class="p-2">{{ $inv->invoice_date->format('d/m/Y') }}</td><td class="p-2">{{ $inv->due_date->format('d/m/Y') }}</td>
            <td class="p-2 text-right">{{ rp($inv->total_amount) }}</td><td class="p-2 text-right">{{ rp($inv->paid_amount) }}</td>
            <td class="p-2"><span class="@class([ 'px-2 py-0.5 rounded text-xs', 'bg-rose-100 text-rose-800' => $inv->payment_status === 'OVERDUE', 'bg-emerald-100 text-emerald-800' => $inv->payment_status === 'PAID', 'bg-amber-100 text-amber-800' => in_array($inv->payment_status, ['UNPAID','PARTIAL']) ])">{{ $inv->payment_status }}</span></td>
            <td class="p-2">{{ $inv->verified_at ? 'Terverifikasi' : '—' }}</td>
            <td class="p-2 text-right"><a href="{{ route('invoices.show', $inv) }}" class="text-sky-700">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="9" class="p-4 text-center text-slate-500">Belum ada invoice.</td></tr>
    @endforelse
    </tbody>
</table>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
