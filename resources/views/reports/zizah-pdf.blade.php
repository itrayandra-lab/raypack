<!DOCTYPE html><html><head><meta charset="utf-8">@include('pdf._head')</head><body>
<h2>LAPORAN ZIZAH — {{ \App\Models\Setting::get('company_name') }}</h2>
<p class="muted">Periode {{ $from }} s/d {{ $to }}</p>
<table>
<thead><tr><th>PO Customer</th><th>Ref Customer</th><th>Customer</th><th>PO Supplier</th><th>Surat Jalan</th><th>Invoice</th><th class="r">Omzet</th><th class="r">HPP</th><th class="r">JIS</th><th class="r">Margin</th></tr></thead>
<tbody>
@foreach ($rows as $r)
<tr><td>{{ $r['po_number'] }}</td><td>{{ $r['customer_po_ref'] }}</td><td>{{ $r['customer'] }}</td><td>{{ $r['po_supplier'] ?: '—' }}</td>
<td>{{ $r['delivery_order'] ?: '—' }}</td><td>{{ $r['invoice'] ?: '—' }}</td>
<td class="r">{{ rp($r['omzet']) }}</td><td class="r">{{ rp($r['hpp']) }}</td><td class="r">{{ rp($r['jis']) }}</td><td class="r">{{ rp($r['margin']) }}</td></tr>
@endforeach
<tr><th colspan="6" class="r">Total</th><th class="r">{{ rp($rows->sum('omzet')) }}</th><th class="r">{{ rp($rows->sum('hpp')) }}</th><th class="r">{{ rp($rows->sum('jis')) }}</th><th class="r">{{ rp($rows->sum('margin')) }}</th></tr>
</tbody></table>
</body></html>
