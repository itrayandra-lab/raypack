@php($showTotalQty = $showTotalQty ?? true)
<table class="table table-bordered table-condensed item-summary-table" style="margin-top:8px; font-size:12px; {{ $itemSummary ? '' : 'display:none;' }}">
    <thead>
        <tr>
            <th>Nama Item</th>
            <th class="text-right" style="width:130px;">Qty Tersedia</th>
            @if($showTotalQty)
                <th class="text-right" style="width:110px;">Total Qty</th>
            @endif
            <th style="width:70px;">Satuan</th>
            <th class="text-right" style="width:110px;">Jumlah Batch</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td data-summary="name">{{ $itemSummary['item_name'] ?? '' }}</td>
            <td data-summary="qty" class="text-right">{{ $itemSummary['qty_available'] ?? '' }}</td>
            @if($showTotalQty)
                <td data-summary="total" class="text-right">{{ $itemSummary['qty_total'] ?? '' }}</td>
            @endif
            <td data-summary="uom">{{ $itemSummary['uom'] ?? '' }}</td>
            <td data-summary="batches" class="text-right">{{ $itemSummary['batches'] ?? 0 }}</td>
        </tr>
    </tbody>
</table>
