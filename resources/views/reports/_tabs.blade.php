<nav class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200 text-sm" aria-label="Jenis laporan">
    @foreach (['reports.profit' => 'Keuntungan', 'reports.jis' => 'JIS / Infak', 'reports.zizah' => 'Zizah', 'reports.receivables' => 'Umur Piutang', 'reports.payables' => 'Hutang Supplier'] as $route => $label)
        <a href="{{ route($route, isset($from) ? ['from' => $from, 'to' => $to] : []) }}" @if (request()->routeIs($route)) aria-current="page" @endif
           class="whitespace-nowrap border-b-2 px-4 py-2 font-medium {{ request()->routeIs($route) ? 'border-amber-500 text-ink' : 'border-transparent text-slate-500 hover:text-slate-900' }}">{{ $label }}</a>
    @endforeach
</nav>
