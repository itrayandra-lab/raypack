@props(['payments', 'voidRoute', 'manage' => false, 'foreign' => null])
{{-- Riwayat pembayaran; yang dibatalkan tetap tampil tercoret beserta alasannya. --}}
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Tanggal</th><th>Keterangan</th><th class="!text-right">Jumlah</th>@if ($foreign)<th class="!text-right">Rupiah</th>@endif @if ($manage)<th><span class="sr-only">Aksi</span></th>@endif</tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr class="{{ $p->voided_at ? 'text-slate-400' : '' }}">
            <td class="whitespace-nowrap">{{ $p->paid_at->format('d/m/Y') }}</td>
            <td class="min-w-40"><span class="{{ $p->voided_at ? 'line-through' : '' }}">{{ $p->label }}</span>
                @if ($p->voided_at)<p class="text-xs text-rose-700">Dibatalkan: {{ $p->void_reason }}</p>@endif</td>
            <td class="num {{ $p->voided_at ? 'line-through' : '' }}">{{ $foreign ? $foreign.' '.number_format($p->amount, 2, ',', '.') : rp($p->amount) }}</td>
            @if ($foreign)<td class="num {{ $p->voided_at ? 'line-through' : '' }}">{{ rp($p->amount_idr) }}</td>@endif
            @if ($manage)<td class="text-right">@unless ($p->voided_at)
                <form method="POST" action="{{ $voidRoute($p) }}" data-reason>@csrf<input type="hidden" name="reason"><button class="font-medium text-rose-700 hover:underline">Batalkan</button></form>
            @endunless</td>@endif
        </tr>
    @empty
        <tr><td colspan="5" class="empty !py-4">Belum ada pembayaran.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
