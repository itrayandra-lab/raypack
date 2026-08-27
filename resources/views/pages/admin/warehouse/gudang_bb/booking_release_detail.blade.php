@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-list"></i> {{ $page }}</h3>
            </div>
            <div class="panel-body">
                @php
                    $p = $item->production;
                    $prodName = ($p && $p->product)
                        ? trim(($p->product->brand ? $p->product->brand->brand_name . ' ' : '') . $p->product->name)
                        : '-';
                    $itemBatchNo = $item->batch_no ?? '-';
                @endphp
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-md-6">
                        <table class="table table-condensed table-borderless" style="margin-bottom:0;">
                            <tr>
                                <th style="width:30%;border:none;padding:3px 8px;">No. Produksi</th>
                                <td style="border:none;padding:3px 8px;">: {{ $item->production->production_no ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Nama Produk</th>
                                <td style="border:none;padding:3px 8px;">: {{ $prodName }}</td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">No. Batch</th>
                                <td style="border:none;padding:3px 8px;">: {{ $itemBatchNo }}</td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Dibooking Oleh</th>
                                <td style="border:none;padding:3px 8px;">: {{ optional($item->production->creator)->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="border:none;padding:3px 8px;">Tanggal Booking</th>
                                <td style="border:none;padding:3px 8px;">: {{ $item->production->created_at ? $item->production->created_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        @php
                            $totalIngredients = $details->count();
                            $totalBatchRows = count($allBatchItems);
                            $totalQty = 0;
                            $cukupCount = 0;
                            foreach ($details as $d) {
                                if ($d->status_ketersediaan === 'CUKUP') $cukupCount++;
                            }
                            foreach ($allBatchItems as $bi) { $totalQty += $bi['qty']; }
                        @endphp
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="small-box text-center" style="background:#f0f8ff;border-radius:6px;padding:8px;margin-bottom:6px;">
                                    <div style="font-size:22px;font-weight:bold;">{{ $totalIngredients }}</div>
                                    <div style="font-size:11px;color:#666;">Total Bahan</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="small-box text-center" style="background:#f0fff0;border-radius:6px;padding:8px;margin-bottom:6px;">
                                    <div style="font-size:22px;font-weight:bold;color:#2e7d32;">{{ $cukupCount }} / {{ $totalIngredients }}</div>
                                    <div style="font-size:11px;color:#666;">Status CUKUP</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="small-box text-center" style="background:#fff8f0;border-radius:6px;padding:8px;margin-bottom:6px;">
                                    <div style="font-size:22px;font-weight:bold;">{{ $totalBatchRows }}</div>
                                    <div style="font-size:11px;color:#666;">Total Batch BB</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if($details->isEmpty())
                    <div class="text-center text-muted" style="padding:24px;">Tidak ada data bahan baku</div>
                @elseif(!$canRelease)
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" style="margin-bottom:0;">
                            <thead>
                                <tr style="background:#e8e8e8;">
                                    <th style="width:1%;white-space:nowrap;">No</th>
                                    <th style="width:40%;">Nama Bahan</th>
                                    <th style="width:14%;">No. Batch BB</th>
                                    <th style="width:10%;">Stok Tersedia Saat Ini</th>
                                    <th style="width:10%;">Qty Booking</th>
                                    <th style="width:8%;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $no = 0; @endphp
                                @foreach($details as $d)
                                @php
                                    $no++;
                                    $batchRows = $detailBatchRows[$d->id] ?? [];
                                    $totalSubRows = max(1, count($batchRows));
                                    $sup = $d->supplier;
                                    $supplierName = '-';
                                    if ($sup) {
                                        $name = trim(($sup->prefix ?? '') . ' ' . ($sup->supplier_name ?? ''));
                                        $supplierName = $name ?: '-';
                                    }
                                @endphp
                                @for($r = 0; $r < $totalSubRows; $r++)
                                @php
                                    $batchNo = $batchRows[$r]['batch_no'] ?? '-';
                                    $qty = $batchRows[$r]['qty'] ?? 0;
                                    $qtyAvail = $batchRows[$r]['qty_available'] ?? 0;
                                    $qtyTotal = $batchRows[$r]['qty_total'] ?? 0;
                                    $origAvail = $batchRows[$r]['orig_available'] ?? 0;
                                    $origTotal = $batchRows[$r]['orig_total'] ?? 0;
                                    $origUomSymbol = $batchRows[$r]['orig_uom_symbol'] ?? 'gr';
                                    $is_unlimited = $batchRows[$r]['is_unlimited'] ?? false;
                                @endphp
                                <tr>
                                    <td class="text-center" style="width:1%;white-space:nowrap;padding:4px 2px;">{{ $r === 0 ? $no : '' }}</td>
                                    @if($r === 0)<td rowspan="{{ $totalSubRows }}"><strong>{{ $d->ingredientMaster ? $d->ingredientMaster->name : '-' }}</strong><br><i class="fa fa-building"></i> {{ $supplierName }}</td>@endif
                                    <td>{{ $batchNo }}</td>
                                    <td class="text-right">
                                        @if($is_unlimited) Unlimited
                                        @else{{ fmt_qty($qtyAvail) }} gr
                                        @if($origUomSymbol !== 'gr' && $origUomSymbol !== 'ml')<br>{{ fmt_qty($origAvail) }} {{ $origUomSymbol }}@endif
                                        @endif
                                    </td>
                                    <td class="text-right">{{ fmt_qty($qty) }} gr</td>
                                    <td class="text-center">
                                        @if($r === 0)
                                            @if($d->status_ketersediaan === 'CUKUP')
                                                <span class="label label-success">CUKUP</span>
                                            @else
                                                <span class="label label-danger">KURANG</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                                @endfor
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                <form id="form-mass-release" method="post" action="javascript:;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" style="margin-bottom:0;">
                            <thead>
                                <tr style="background:#e8e8e8;">
                                    <th style="width:1%;white-space:nowrap;">
                                        <input type="checkbox" id="check-all-batch" title="Pilih semua">
                                    </th>
                                    <th style="width:1%;white-space:nowrap;">No</th>
                                    <th style="width:22%;">Nama Bahan</th>
                                    <th style="width:12%;">No. Batch BB</th>
                                    <th style="width:8%;">Stok Tersedia Saat Ini</th>
                                    <th style="width:8%;">Qty Booking</th>
                                    <th style="width:10%;">Qty Keluar</th>
                                    <th style="width:22%;">Informasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $no = 0; $rowIdx = 0; @endphp
                                @foreach($details as $d)
                                @php
                                    $no++;
                                    $batchRows = $detailBatchRows[$d->id] ?? [];
                                    $totalSubRows = count($batchRows);
                                    $sup = $d->supplier;
                                    $supplierName = '-';
                                    if ($sup) {
                                        $name = trim(($sup->prefix ?? '') . ' ' . ($sup->supplier_name ?? ''));
                                        $supplierName = $name ?: '-';
                                    }
                                @endphp
                                @for($r = 0; $r < $totalSubRows; $r++)
                                @php
                                    $br = $batchRows[$r];
                                    $batchNo = $br['batch_no'] ?? '-';
                                    $qty = $br['qty'] ?? 0;
                                    $qtyAvail = $br['qty_available'] ?? 0;
                                    $qtyTotal = $br['qty_total'] ?? 0;
                                    $origAvail = $br['orig_available'] ?? 0;
                                    $origTotal = $br['orig_total'] ?? 0;
                                     $origUomSymbol = $br['orig_uom_symbol'] ?? 'gr';
                                     $reserveId = $br['reserve_id'] ?? null;
                                     $reserveIds = $br['reserve_ids'] ?? [];
                                      $is_unlimited = $br['is_unlimited'] ?? false;
                                      $no_booking = $br['no_booking'] ?? false;
                                      $kebutuhan = $br['kebutuhan'] ?? 0;
                                      $weighedQty = (float)($br['weighed_qty'] ?? 0);
                                      $weighedBy = $br['weighed_by'] ?? null;
                                      $isWeighed = $weighedQty > 0;
                                      $consumedQty = $br['_consumed_qty'] ?? ($reserveId && isset($consumedQtyMap[$reserveId]) ? $consumedQtyMap[$reserveId] : null);
                                      $consumedBy = $br['_consumed_by'] ?? ($reserveId && isset($consumedByMap[$reserveId]) ? $consumedByMap[$reserveId] : null);
                                      $defaultQty = $consumedQty !== null ? $consumedQty : $qty;
                                      $selisih = \App\Helpers\QuantityFormatter::roundToTwoDecimals($weighedQty) - \App\Helpers\QuantityFormatter::roundToTwoDecimals($qty);
                                @endphp
                                @if($no_booking)
                                <tr class="text-muted" style="background:#f9f9f9;">
                                    <td class="text-center" style="width:1%;white-space:nowrap;padding:4px 2px;"></td>
                                    <td class="text-center" style="width:1%;white-space:nowrap;padding:4px 2px;">{{ $no }}</td>
                                    <td><strong>{{ $d->ingredientMaster ? $d->ingredientMaster->name : '-' }}</strong><br><i class="fa fa-building"></i> {{ $supplierName }}</td>
                                    <td>-</td>
                                    <td class="text-right">
                                        @if($is_unlimited) Unlimited
                                        @else{{ fmt_qty($qtyAvail) }} gr
                                        @if($origUomSymbol !== 'gr' && $origUomSymbol !== 'ml')<br>{{ fmt_qty($origAvail) }} {{ $origUomSymbol }}@endif
                                        @endif
                                    </td>
                                    <td class="text-right">{{ fmt_qty($kebutuhan) }} gr</td>
                                    <td colspan="2"><span class="label label-default"><i class="fa fa-clock-o"></i> Belum Dibooking</span></td>
                                </tr>
                                @else
                                    <td class="text-center" style="width:1%;white-space:nowrap;padding:4px 2px;">
                                        <input type="checkbox" class="check-batch-item" name="items[{{ $rowIdx }}][selected]"
                                            value="1"
                                            checked
                                            data-reserve-id="{{ $reserveId }}"
                                            data-reserve-ids="{{ json_encode($reserveIds) }}"
                                            data-booking-qty="{{ is_float($qty) ? $qty : (float) $qty }}">
                                        <input type="hidden" name="items[{{ $rowIdx }}][reserve_id]" value="{{ $reserveId }}">
                                    </td>
                                    <td class="text-center" style="width:1%;white-space:nowrap;padding:4px 2px;">{{ $r === 0 ? $no : '' }}</td>
                                    @if($r === 0)<td rowspan="{{ $totalSubRows }}"><strong>{{ $d->ingredientMaster ? $d->ingredientMaster->name : '-' }}</strong><br><i class="fa fa-building"></i> {{ $supplierName }}</td>@endif
                                    <td>
                                        @if($consumedQty !== null)
                                        {{ $batchNo }}
                                        @else
                                        <select class="form-control input-sm batch-select" data-reserve-id="{{ $reserveId }}" data-ingredient-id="{{ $d->ingredient_master_id }}">
                                            @foreach($availableStocksByIngredient[$d->ingredient_master_id] ?? [] as $s)
                                            @php
                                                $sFactor = (float) $s->qty_total > 0 ? (float) $s->original_qty / (float) $s->qty_total : 0;
                                                $sOrigAvail = $sFactor > 0 ? round($sFactor * (float) $s->qty_available, 3) : 0;
                                            @endphp
                                            <option value="{{ $s->id }}" data-stock-avail="{{ (float) $s->qty_available }}" data-stock-orig="{{ $sOrigAvail }}" data-stock-factor="{{ $sFactor }}" {{ (int) $s->id === (int) $br['stock_id'] ? 'selected' : '' }}>
                                                {{ $s->batch_number }} ({{ fmt_qty($s->qty_available) }} gr)
                                            </option>
                                            @endforeach
                                        </select>
                                        @endif
                                    </td>
                                    <td class="text-right" id="avail-cell-{{ $reserveId }}" data-avail-gr="{{ $qtyAvail }}" data-avail-orig="{{ $origAvail }}" data-orig-factor="{{ $qtyTotal > 0 ? $origTotal / $qtyTotal : 0 }}">
                                        @if($is_unlimited) Unlimited
                                        @else<span class="avail-gr">{{ fmt_qty($qtyAvail) }}</span> gr
                                        @if($origUomSymbol !== 'gr' && $origUomSymbol !== 'ml')<br><span class="avail-orig">{{ fmt_qty($origAvail) }}</span> {{ $origUomSymbol }}@endif
                                        @endif
                                    </td>
                                    <td class="text-right">{{ fmt_qty($qty) }} gr</td>
                                    <td>
                                        <input type="number" class="form-control input-sm qty-keluar-item"
                                            name="items[{{ $rowIdx }}][qty]"
                                            value="{{ \App\Helpers\QuantityFormatter::roundToTwoDecimals($defaultQty) }}"
                                            step="0.001" min="0.001"
                                            data-booking-qty="{{ is_float($qty) ? $qty : (float) $qty }}"
                                            style="width:100px;display:inline-block;"> gr
                                    </td>
                                    <td>
                                        @if($isWeighed)
                                        <span class="weighed-label"><i class="fa fa-balance-scale"></i> Sudah Ditimbang: {{ fmt_qty($weighedQty) }} gr @if($weighedBy) oleh [ {{ $weighedBy }} ] @endif</span>
                                        <span class="selisih-{{ $selisih < 0 ? 'neg' : ($selisih > 0 ? 'pos' : 'zero') }}"><i class="fa fa-minus-circle"></i> Selisih: {{ fmt_qty($selisih) }} gr</span>
                                        @endif
                                        @if($consumedQty !== null)
                                        <span class="consumed-label" id="consumed-label-{{ $reserveId }}">Diturunkan: {{ fmt_qty($consumedQty) }} gr @if($consumedBy) oleh [ {{ $consumedBy }} ] @endif</span>
                                        @else
                                        <span class="consumed-pending" id="consumed-label-{{ $reserveId }}"><i class="fa fa-hourglass-half"></i> Diturunkan: Belum diturunkan gudang</span>
                                        @endif
                                    </td>
                                </tr>
                                @php $rowIdx++; @endphp
                                @endif
                                @endfor
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <hr>

                    <input type="hidden" id="release_date" value="{{ date('Y-m-d') }}">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Keterangan</label>
                                @php
                                    $allPoNums = $item->production?->poItems
                                        ?->load('purchaseOrder')
                                        ->map(fn($p) => $p->purchaseOrder?->po_number)
                                        ->filter()->unique()->values()->toArray();
                                    $poLine = !empty($allPoNums) ? implode(' | ', $allPoNums) : ($item->production?->purchaseOrder?->po_number ?? '-');
                                @endphp
                                <textarea id="release_notes" class="form-control" rows="3" data-height="200" placeholder="Catatan pengeluaran...">Nama Produk : {{ $prodName }}
No. Batch   : {{ $itemBatchNo }}
No. PO      : {{ $poLine }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nomor Referensi</label>
                                <input type="text" id="release_ref" class="form-control" value="{{ $defaultRef }}" placeholder="PO-001">
                            </div>
                        </div>
                    </div>

                    <div style="margin-top:10px;display:flex;gap:6px;align-items:center;">
                        <button type="submit" class="btn btn-danger btn-mass-release">
                            <i class="fa fa-sign-out"></i> Proses Pengeluaran
                        </button>
                        @if(!empty($consumedReserveIds))
                        <button type="button" class="btn btn-warning btn-cancel-release"
                            data-url="{{ route('warehouse.gudang-bb.booking-releases.cancel-release', $item->id) }}">
                            <i class="fa fa-undo"></i> Batalkan Semua Penurunan
                        </button>
                        @endif
                        <a href="{{ route('warehouse.gudang-bb.booking-releases') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
                @endif

                @if(!$canRelease)
                <div style="margin-top:12px;">
                    <a href="{{ route('warehouse.gudang-bb.booking-releases') }}" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Modal Riwayat Pemakaian Batch --}}
<div class="modal fade" id="modal-cari-bahan-batch" tabindex="-1" role="dialog" style="z-index:9999;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-search"></i> <span id="modal-cari-bahan-batch-title">Riwayat Pemakaian Bahan</span></h4>
            </div>
            <div class="modal-body">
                <div class="table-responsive" style="max-height:400px;overflow-y:auto;">
                    <table class="table table-bordered table-striped table-hover" style="width:100%;font-size:12px;">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>PO / Produk</th>
                                <th>Bahan</th>
                                <th>Qty</th>
                                <th>Batch</th>
                                <th>Status Booking</th>
                                <th>Dibooking Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="table-cari-bahan-batch-body">
                            <tr><td colspan="8" class="text-muted text-center">Pilih batch untuk melihat riwayat</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary" data-dismiss="modal"><i class="fa fa-arrow-right"></i> Lanjut</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.swal2-container {
    z-index: 99999 !important;
}
.qty-keluar-item {
    border: 2px solid #d73925 !important;
    background: #fff8f8 !important;
    font-weight: bold !important;
    font-style: italic !important;
}
tr.row-checked {
    background-color: #ffffff !important;
}
tr.row-done {
    background-color: #ffffff !important;
}
tr.row-done .qty-keluar-item {
    border-color: #28a745 !important;
    background: #f0fff0 !important;
}
.consumed-label {
    font-size: 10px;
    color: #28a745;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.consumed-pending {
    font-size: 10px;
    color: #d73925;
    font-weight: 600;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.weighed-label {
    font-size: 10px;
    color: #337ab7;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.selisih-neg {
    font-size: 10px;
    color: #d73925;
    font-weight: 600;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.selisih-pos {
    font-size: 10px;
    color: #28a745;
    font-weight: 600;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.selisih-zero {
    font-size: 10px;
    color: #888;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
}
.check-batch-item:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
.table-bordered>tbody>tr>td, .table-bordered>tbody>tr>th, .table-bordered>tfoot>tr>td, .table-bordered>tfoot>tr>th, .table-bordered>thead>tr>td, .table-bordered>thead>tr>th {
    border: 1px solid #d0cbcb;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    function formatQty(num) {
        if (isNaN(num)) return '-';
        if (num === 0) return '0';
        var r = Math.round(num * 100) / 100;
        var rounded = Math.abs(num - r) < 0.00001 ? r : Math.ceil(num * 100) / 100;
        if (rounded === Math.floor(rounded)) {
            return String(Math.floor(rounded)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
        var s = rounded.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
        var parts = s.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return parts.length > 1 ? parts.join(',') : parts[0];
    }

    // Batch-select yang sedang aktif (pembuka modal riwayat)
    var activeBatchSelect = null;

    // Real-time: sisa stok = stok tersedia - qty keluar yang ditimbang
    $(document).on('input', '.qty-keluar-item', function() {
        var $cell = $(this).closest('tr').find('[data-avail-gr]');
        if (!$cell.length || $cell.data('avail-gr') === undefined) return;
        var availGr = parseFloat($cell.data('avail-gr')) || 0;
        var qty = parseFloat($(this).val()) || 0;
        var remainGr = availGr - qty;
        $cell.find('.avail-gr').text(formatQty(remainGr));
        var factor = parseFloat($cell.data('orig-factor')) || 0;
        if (factor > 0) {
            var remainOrig = (parseFloat($cell.data('avail-orig')) || 0) - qty * factor;
            $cell.find('.avail-orig').text(formatQty(remainOrig));
        }
    });

    // Muat & render riwayat pemakaian bahan/batch terpilih ke dalam modal
    function loadBatchUsage(ingredientId, stockId, done) {
        $('#table-cari-bahan-batch-body').html('<tr><td colspan="8" class="text-muted text-center">Memuat data...</td></tr>');

        $.get('{{ route("warehouse.gudang-bb.api.search-ingredient-usage") }}', {
            ingredient_id: ingredientId,
            stock_id: stockId
        }, function(res) {
            var $body = $('#table-cari-bahan-batch-body');
            var activeRows = (res.data || []).filter(function(d) {
                return d.status_booking === 'Sudah Dibooking';
            });
            if (activeRows.length > 0) {
                var html = '';
                $.each(activeRows, function(i, d) {
                    var badge = '<span class="label label-warning">Sudah Dibooking</span>';
                    if (d.is_weighed) {
                        badge += ' <span class="label label-info">Sudah Ditimbang</span>';
                    }
                    var unbookBtn;
                    if (d.is_weighed || !d.reserve_id) {
                        unbookBtn = '<button type="button" class="btn btn-warning btn-xs" disabled title="Batch sudah ditimbang di penimbangan, tidak dapat di-unbooking"><i class="fa fa-undo"></i> Unbooking</button>';
                    } else {
                        unbookBtn = '<button type="button" class="btn btn-warning btn-xs btn-unbooking-batch" data-reserve-id="' + d.reserve_id + '" title="Batalkan booking, stok dikembalikan ke gudang"><i class="fa fa-undo"></i> Unbooking</button>';
                    }
                    html += '<tr>'
                        + '<td>' + d.tanggal + '</td>'
                        + '<td>' + d.po_produk + '</td>'
                        + '<td><strong>' + d.ingredient + '</strong></td>'
                        + '<td>' + d.qty_kebutuhan.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 3}) + '</td>'
                        + '<td>' + (d.batch_numbers || '-') + '</td>'
                        + '<td>' + badge + '</td>'
                        + '<td>' + d.dibooking_oleh + '</td>'
                        + '<td>' + unbookBtn + '</td>'
                        + '</tr>';
                });
                $body.html(html);
            } else {
                $body.html('<tr><td colspan="8" class="text-muted text-center">Tidak ada booking aktif untuk batch ini</td></tr>');
            }
            if (typeof done === 'function') done();
        }).fail(function() {
            $('#table-cari-bahan-batch-body').html('<tr><td colspan="8" class="text-danger text-center">Terjadi kesalahan saat memuat data</td></tr>');
            if (typeof done === 'function') done();
        });
    }

    // Update stok tersedia pada baris parent tanpa reload halaman
    function updateStockAvailability(data) {
        if (!data || !data.stock_id) return;
        var stockId = String(data.stock_id);
        var qtyAvail = parseFloat(data.qty_available) || 0;
        var qtyTotal = parseFloat(data.qty_total) || 0;
        var origQty = parseFloat(data.original_qty) || 0;
        var factor = qtyTotal > 0 ? origQty / qtyTotal : 0;
        var origAvail = factor > 0 ? Math.round(factor * qtyAvail * 1000) / 1000 : 0;

        // Perbarui atribut & label option batch di semua select
        $('.batch-select option[value="' + stockId + '"]').each(function() {
            var $opt = $(this);
            $opt.data('stock-avail', qtyAvail)
                .data('stock-orig', origAvail)
                .data('stock-factor', factor);
            $opt.text(($opt.text() || '').split(' (')[0] + ' (' + formatQty(qtyAvail) + ' gr)');
        });

        // Perbarui kolom Stok Tersedia Saat Ini pada baris yang memilih batch tsb
        $('.batch-select').each(function() {
            if (String($(this).val()) !== stockId) return;
            var reserveId = $(this).data('reserve-id');
            var $cell = $('#avail-cell-' + reserveId);
            if (!$cell.length) return;
            $cell.data('avail-gr', qtyAvail).data('avail-orig', origAvail).data('orig-factor', factor);
            $cell.find('.avail-gr').text(formatQty(qtyAvail));
            $cell.find('.avail-orig').text(formatQty(origAvail));
            $cell.closest('tr').find('.qty-keluar-item').trigger('input');
        });
    }

    // Ganti batch: update info stok tersedia di kolom Stok Tersedia Saat Ini
    $(document).on('change', '.batch-select', function() {
        activeBatchSelect = $(this);
        var reserveId = $(this).data('reserve-id');
        var $cell = $('#avail-cell-' + reserveId);
        if (!$cell.length) return;
        var $opt = $(this).find(':selected');
        var availGr = parseFloat($opt.data('stock-avail')) || 0;
        var availOrig = parseFloat($opt.data('stock-orig')) || 0;
        var factor = parseFloat($opt.data('stock-factor')) || 0;
        $cell.data('avail-gr', availGr).data('avail-orig', availOrig).data('orig-factor', factor);
        $cell.find('.avail-gr').text(formatQty(availGr));
        $cell.find('.avail-orig').text(formatQty(availOrig));
        $cell.closest('tr').find('.qty-keluar-item').trigger('input');

        // Fetch riwayat pemakaian bahan/batch terpilih
        var ingredientId = $(this).data('ingredient-id');
        var stockId = $(this).val();
        var batchLabel = ($opt.text() || '').split(' (')[0];
        var ingredientName = $(this).closest('tr').find('strong').first().text().trim() || '-';

        $('#modal-cari-bahan-batch-title').text('Riwayat Pemakaian — ' + ingredientName + ' | ' + batchLabel);

        loadBatchUsage(ingredientId, stockId, function() {
            $('#modal-cari-bahan-batch').modal('show');
        });
    });

    // Unbooking: batalkan reserve yang masih aktif (stok kembali ke gudang)
    $(document).on('click', '.btn-unbooking-batch', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var reserveId = $btn.data('reserve-id');

        // Ambil referensi batch-select yang membuka modal & batch yang dipilih
        var $batchSelect = activeBatchSelect && activeBatchSelect.length ? activeBatchSelect : $('.batch-select').first();
        var ingredientId = $batchSelect.data('ingredient-id');
        var currentStockId = $batchSelect.val();
        var batchLabel = ($batchSelect.find(':selected').text() || '').split(' (')[0];
        var ingredientName = $btn.closest('tr').find('strong').first().text().trim() || '-';

        // Tutup modal sementara agar SweetAlert tampil di depan
        var $modal = $('#modal-cari-bahan-batch');
        $modal.modal('hide');

        Swal.fire({
            icon: 'warning',
            title: 'Batalkan Booking?',
            html: 'Booking ini akan dibatalkan dan stok <strong>dikembalikan</strong> ke gudang.<br><br><span class="text-danger"><i class="fa fa-exclamation-triangle"></i> Tindakan ini tidak dapat dibatalkan.</span>',
            showCancelButton: true,
            confirmButtonText: '<i class="fa fa-undo"></i> Ya, Batalkan Booking',
            cancelButtonText: 'Tidak',
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function(result) {
            if (!result.isConfirmed) {
                $modal.modal('show');
                return;
            }

            // Loading tetap berjalan sampai seluruh proses selesai (batal + refresh data)
            Swal.fire({
                title: 'Memproses...',
                html: 'Booking sedang dibatalkan, mohon tunggu.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: '{{ route("warehouse.gudang-bb.api.cancel-booking") }}',
                type: 'POST',
                data: { _token: '{{ csrf_token() }}', reserve_id: reserveId },
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                success: function(res) {
                    if (res.success) {
                        // Refresh stok tersedia pada baris parent tanpa reload halaman
                        updateStockAvailability(res.data);
                        // Muat ulang riwayat, lalu selesai → tampilkan kembali modal
                        $('#modal-cari-bahan-batch-title').text('Riwayat Pemakaian — ' + ingredientName + ' | ' + batchLabel);
                        loadBatchUsage(ingredientId, currentStockId, function() {
                            Swal.close();
                            $modal.modal('show');
                        });
                    } else {
                        Swal.close();
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: res.message, confirmButtonColor: '#d33' }).then(function() {
                            $modal.modal('show');
                        });
                    }
                },
                error: function(xhr) {
                    Swal.close();
                    var msg = 'Terjadi kesalahan.';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonColor: '#d33' }).then(function() {
                        $modal.modal('show');
                    });
                }
            });
        });
    });

    // Mark already-consumed rows as done on load
    var consumedIds = @json($consumedReserveIds);
    if (consumedIds.length > 0) {
        // Also mark rows with merged reserve_ids as consumed if any of their ids are consumed
        $('.check-batch-item').each(function() {
            var $cb = $(this);
            var rid = $cb.data('reserve-id');
            var rids = $cb.data('reserve-ids');
            var isConsumed = false;
            if (rid && consumedIds.indexOf(rid) !== -1) {
                isConsumed = true;
            } else if (rids && Array.isArray(rids)) {
                for (var j = 0; j < rids.length; j++) {
                    if (consumedIds.indexOf(rids[j]) !== -1) { isConsumed = true; break; }
                }
            }
            if (isConsumed) {
                var $tr = $cb.closest('tr');
                $tr.addClass('row-done').removeClass('row-checked');
                $cb.prop('checked', false);
            }
        });
    }

    // Apply row-checked on load for remaining checked
    $('.check-batch-item:checked').each(function() {
        $(this).closest('tr').addClass('row-checked');
    });

    // Check-all (only for non-done rows)
    $(document).on('change', '#check-all-batch', function() {
        var checked = $(this).is(':checked');
        $('.check-batch-item').not(':disabled').each(function() {
            $(this).prop('checked', checked);
            $(this).closest('tr').toggleClass('row-checked', checked);
        });
    });

    // Per-row checkbox
    $(document).on('change', '.check-batch-item', function() {
        $(this).closest('tr').toggleClass('row-checked', $(this).is(':checked'));
        var total = $('.check-batch-item').length;
        var checked = $('.check-batch-item:checked').length;
        $('#check-all-batch').prop('indeterminate', checked > 0 && checked < total);
        $('#check-all-batch').prop('checked', checked === total);
    });

    // Cancel all releases
    $(document).on('click', '.btn-cancel-release', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var url = $btn.data('url');

        Swal.fire({
            icon: 'warning',
            title: 'Batalkan Semua Penurunan?',
            html: 'Semua stok yang sudah diturunkan akan <strong>dikembalikan</strong> ke gudang.<br><br><span class="text-danger"><i class="fa fa-exclamation-triangle"></i> Tindakan ini tidak dapat dibatalkan.</span>',
            showCancelButton: true,
            confirmButtonText: '<i class="fa fa-undo"></i> Ya, Batalkan',
            cancelButtonText: 'Tidak',
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function(result) {
            if (!result.isConfirmed) return;

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            $.ajax({
                url: url,
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            html: res.message,
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#00a65a'
                        }).then(function() {
                            window.location.href = res.redirect || window.location.href;
                        });
                    } else {
                        $btn.prop('disabled', false).html('<i class="fa fa-undo"></i> Batalkan Semua Penurunan');
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: res.message, confirmButtonColor: '#d33' });
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html('<i class="fa fa-undo"></i> Batalkan Semua Penurunan');
                    var msg = 'Terjadi kesalahan.';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonColor: '#d33' });
                }
            });
        });
    });

    // Submit mass release
    $(document).on('click', '.btn-mass-release', function(e) {
        e.preventDefault();
        var $btn = $(this);

        // Collect checked items - handle merged reserves (multiple reserve_ids per row)
        var selected = [];
        $('.check-batch-item:checked').each(function() {
            var $row = $(this).closest('tr');
            var reserveId = $(this).data('reserve-id');
            var reserveIds = $(this).data('reserve-ids');
            var qty = parseFloat($row.find('.qty-keluar-item').val()) || 0;
            var $select = $row.find('.batch-select');
            var stockId = $select.length ? String($select.val() || '') : '';

            if (reserveIds && Array.isArray(reserveIds) && reserveIds.length > 1 && !reserveId) {
                // Merged batch: expand into individual entries, each gets proportional qty
                var perReserveQty = qty / reserveIds.length;
                $.each(reserveIds, function(_, rid) {
                    if (rid && perReserveQty > 0) {
                        selected.push({ reserve_id: rid, qty: perReserveQty, stock_id: stockId });
                    }
                });
            } else if (reserveId && qty > 0) {
                selected.push({ reserve_id: reserveId, qty: qty, stock_id: stockId });
            }
        });

        if (selected.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Tidak ada item dipilih', text: 'Pilih minimal 1 item dengan qty > 0.', confirmButtonColor: '#3085d6' });
            return;
        }

        // Build payload
        var payload = {
            _token: '{{ csrf_token() }}',
            mode: 'reserve',
            notes: $('#release_notes').val(),
            transaction_date: $('#release_date').val(),
            reference_no: $('#release_ref').val().trim() || ('MASS/' + Date.now()),
        };
        $.each(selected, function(i, item) {
            payload['reserves[' + i + '][reserve_id]'] = item.reserve_id;
            payload['reserves[' + i + '][qty]']        = item.qty;
            if (item.stock_id) {
                payload['reserves[' + i + '][stock_id]'] = item.stock_id;
            }
        });

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        $.ajax({
            url: '{{ route("warehouse.gudang-bb.keluar") }}',
            type: 'POST',
            data: payload,
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(res) {
                if (res.success) {
                    $btn.prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Pengeluaran');

                    // Mark processed rows as done and update labels
                    $.each(selected, function(i, item) {
                        var $checkbox = $('.check-batch-item[data-reserve-id="' + item.reserve_id + '"]');
                        if ($checkbox.length) {
                            var $tr = $checkbox.closest('tr');
                            $tr.addClass('row-done').removeClass('row-checked');
                            $checkbox.prop('checked', false);

                            // Update input value & consumed label
                            var $qtyInput = $tr.find('.qty-keluar-item');
                            var newVal = parseFloat($qtyInput.val()) || 0;
                            $qtyInput.val(newVal);

                            var $label = $('#consumed-label-' + item.reserve_id);
                            if ($label.length) {
                                $label.removeClass('consumed-pending').addClass('consumed-label');
                                $label.text('Diturunkan: ' + formatQty(newVal) + ' gr');
                            } else {
                                $tr.find('td:last').append('<span class="consumed-label" id="consumed-label-' + item.reserve_id + '">Diturunkan: ' + formatQty(newVal) + ' gr</span>');
                            }
                        }
                    });

                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 1500, showConfirmButton: false })
                        .then(function() { window.location.reload(); });
                } else {
                    $btn.prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Pengeluaran');
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: res.message || 'Terjadi kesalahan.', confirmButtonColor: '#d33' });
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Pengeluaran');
                var msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    else if (xhr.responseJSON.errors) {
                        msg = $.map(xhr.responseJSON.errors, function(v) { return v[0]; }).join('<br>');
                    }
                }
                Swal.fire({ icon: 'error', title: 'Gagal!', text: msg, confirmButtonColor: '#d33' });
            }
        });
    });
});
</script>
@endpush