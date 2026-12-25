<form method="GET" class="flex flex-wrap items-end gap-2 mb-4 text-sm">
    <label>Dari<input type="date" name="from" value="{{ $from }}" class="block border rounded px-3 py-2"></label>
    <label>Sampai<input type="date" name="to" value="{{ $to }}" class="block border rounded px-3 py-2"></label>
    <button class="px-3 py-2 rounded bg-slate-900 text-white">Tampilkan</button>
    <a href="?{{ http_build_query(request()->except('export') + ['export' => 'excel']) }}" class="px-3 py-2 rounded border">Export Excel</a>
    @yield('extra-export')
</form>
