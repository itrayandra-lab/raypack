<table class="table table-bordered table-condensed movement-summary-table" style="margin-top:8px; font-size:12px; {{ $movementSummary ? '' : 'display:none;' }}">
    <caption style="padding:4px 0; font-weight:600; text-align:left;">
        Ringkasan per Jenis Movement — {{ $movementSummary['item_name'] ?? '' }}
    </caption>
    <thead>
        <tr>
            <th>Jenis Movement</th>
            <th class="text-right" style="width:140px;">Jumlah Transaksi</th>
            <th class="text-right" style="width:130px;">Total Qty</th>
            <th style="width:80px;">Satuan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($movementSummary['rows'] ?? [] as $row)
            <tr>
                <td>{{ $row['type'] }}</td>
                <td class="text-right">{{ $row['count'] }}</td>
                <td class="text-right">{{ $row['qty'] }}</td>
                <td>{{ $movementSummary['uom'] ?? '' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
