@include('reports._tabs')
<form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
    <label class="field">Dari<input type="date" name="from" value="{{ $from }}" class="input"></label>
    <label class="field">Sampai<input type="date" name="to" value="{{ $to }}" class="input"></label>
    <button class="btn btn-primary">Tampilkan</button>
    <a href="?{{ http_build_query(['from' => $from, 'to' => $to, 'export' => 'excel']) }}" class="btn btn-ghost">Export Excel</a>
    @if (! empty($pdf))<a href="?{{ http_build_query(['from' => $from, 'to' => $to, 'export' => 'pdf']) }}" target="_blank" class="btn btn-ghost">Cetak PDF</a>@endif
</form>
