@extends('layouts.admin.app')
@section('title', 'Pengeluaran Manual (Dus)')
@section('content')
<div class="row">
    <div class="col-md-12">

        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Pengeluaran Manual (Dus)</h3>
                <div class="panel-options" style="margin:0">
                    <a href="{{ route('warehouse.gudang-pj.show', $stock) }}" class="btn btn-sm btn-default">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="panel-body">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                {{-- Info Stok --}}
                <div class="row" style="margin-bottom:20px;">
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="40%">Batch Number</th>
                                <td>{{ $stock->batch_number }}</td>
                            </tr>
                            <tr>
                                <th>Nama Produk</th>
                                <td>{{ $stock->produk_label ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Kategori Item</th>
                                <td>{{ $stock->produk_category ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-condensed">
                            <tr>
                                <th width="40%">Lokasi Gudang</th>
                                <td>{{ optional($stock->warehouse)->wh_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Qty Tersedia</th>
                                <td>{{ fmt_qty($stock->qty_available) }}</td>
                            </tr>
                            <tr>
                                <th>Status QC</th>
                                <td>
                                    @php
                                        $badgeMap = ['Release'=>'success','Check QC'=>'warning','Tolak'=>'danger','Karantina'=>'info'];
                                        $badge = $badgeMap[$stock->qc_status_display] ?? 'default';
                                    @endphp
                                    <span class="label label-{{ $badge }}">{{ $stock->qc_status_display }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr>

                {{-- Input No Dus --}}
                <div class="form-group">
                    <label for="dus_input">No Dus <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text" id="dus_input" class="form-control"
                               placeholder="Contoh: all, 1-5, 1,3,5, atau 1-3,5,7-9">
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-info" id="btn-tampilkan-dus">
                                <i class="fa fa-search"></i> Tampilkan Dus
                            </button>
                        </span>
                    </div>
                    <span style="font-size:11px;color:#888;">Gunakan format: <b>all</b> (semua), <b>1-5</b> (range), <b>1,3,5</b> (spesifik), atau kombinasi <b>1-3,5,7-9</b></span>
                </div>

                {{-- Daftar Dus --}}
                <div id="dus-result-area">
                    <div id="dus-result-empty" class="text-muted" style="font-size:13px;padding:8px 0;">
                        Masukkan no dus untuk menampilkan daftar dus yang tersedia.
                    </div>
                    <div class="alert alert-info" id="dus-repack-hint" style="margin-bottom:10px;display:none;">
                        <i class="fa fa-info-circle"></i>
                        Qty keluar boleh <b>sebagian</b> dari isi dus. Jika qty keluar lebih kecil dari sisa dus,
                        sistem otomatis membuat <b>Dus Baru (repacking)</b> sebesar qty yang keluar,
                        sedangkan sisa qty tetap tersimpan di dus lama.
                    </div>
                    <div id="dus-result-table" style="display:none;">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:80px;">No Dus</th>
                                    <th>ID Dus</th>
                                    <th style="width:150px;">Qty Tersedia (pcs)</th>
                                    <th style="width:180px;">Qty Keluar</th>
                                    <th style="width:220px;">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="dus-result-tbody"></tbody>
                        </table>
                        <div class="text-right" style="margin-bottom:10px;">
                            <strong>Total Qty Keluar: <span id="dus-total-qty">0</span> pcs</strong>
                        </div>
                    </div>
                </div>

                {{-- Surat Jalan & Referensi --}}
                <div class="form-group">
                    <label for="dus_sj">No. Surat Jalan (opsional)</label>
                    <select id="dus_sj" class="form-control">
                        <option value="">-- Tanpa Surat Jalan --</option>
                        @foreach($suratJalans as $sj)
                            <option value="{{ $sj['id'] }}"
                                    data-qty-sisa="{{ $sj['qty_sisa'] }}"
                                    data-qty="{{ $sj['qty'] }}">
                                {{ $sj['sj_no'] }} — {{ $sj['customer'] }}
                                (sisa {{ fmt_qty($sj['qty_sisa']) }} pcs)
                            </option>
                        @endforeach
                    </select>
                    <span style="font-size:11px;color:#888;" id="dus_sj_hint"></span>
                </div>

                <div class="form-group">
                    <label for="dus_reference">Nomor Referensi (opsional)</label>
                    <input type="text" id="dus_reference" class="form-control"
                           placeholder="Contoh: DO-001 / SPK-001">
                    <span style="font-size:11px;color:#888;">Jika memilih Surat Jalan, referensi otomatis memakai No. SJ.</span>
                </div>

                <div class="form-group">
                    <button type="button" class="btn btn-danger" id="btn-proses-keluar-dus">
                        <i class="fa fa-sign-out"></i> Proses Pengeluaran
                    </button>
                    <a href="{{ route('warehouse.gudang-pj.show', $stock) }}" class="btn btn-default">Batal</a>
                </div>

            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    var stockId = {{ $stock->id }};
    var dusBoxes = [];

    function resetDusResult() {
        $('#dus-result-empty').show();
        $('#dus-result-empty').text('Masukkan no dus untuk menampilkan daftar dus yang tersedia.');
        $('#dus-repack-hint').hide();
        $('#dus-result-table').hide();
        $('#dus-result-tbody').empty();
        $('#dus-total-qty').text('0');
    }

    function fmtNum(v) {
        return Number(v || 0).toLocaleString('id-ID');
    }

    function parseDusInput(input) {
        if (!input) return [];
        input = input.trim().toLowerCase();
        if (!input) return [];
        var selectedNos = new Set();
        if (input === 'all') {
            dusBoxes.forEach(function (b) { selectedNos.add(b.no_dus); });
            return dusBoxes.filter(function (b) { return selectedNos.has(b.no_dus); });
        }
        var parts = input.split(',');
        for (var p = 0; p < parts.length; p++) {
            var part = parts[p].trim();
            var rangeMatch = part.match(/^(\d+)\s*-\s*(\d+)$/);
            if (rangeMatch) {
                var start = parseInt(rangeMatch[1]);
                var end = parseInt(rangeMatch[2]);
                for (var n = start; n <= end; n++) {
                    selectedNos.add(n);
                }
            } else {
                var num = parseInt(part);
                if (!isNaN(num)) {
                    selectedNos.add(num);
                }
            }
        }
        return dusBoxes.filter(function (b) { return selectedNos.has(b.no_dus); });
    }

    function renderDusTable(boxes) {
        var $tbody = $('#dus-result-tbody');
        $tbody.empty();

        if (boxes.length === 0) {
            $('#dus-result-empty').show();
            $('#dus-result-table').hide();
            $('#dus-result-empty').text('Tidak ada dus yang cocok / tersedia untuk input tersebut.');
            return;
        }

        boxes.sort(function (a, b) { return (a.no_dus || 0) - (b.no_dus || 0); });
        $.each(boxes, function (i, box) {
            var tr = '<tr>';
            tr += '<td>' + box.no_dus + '</td>';
            tr += '<td><code>' + box.id_dus + '</code></td>';
            tr += '<td>' + fmtNum(box.qty_sisa) + '</td>';
            tr += '<td>';
            tr += '<input type="number" class="form-control input-sm dus-qty-input" data-box-id="' + box.id + '" data-max="' + box.qty_sisa + '" value="' + box.qty_sisa + '" min="0" max="' + box.qty_sisa + '" step="0.001">';
            tr += '</td>';
            tr += '<td><span class="dus-repack-info label"></span></td>';
            tr += '</tr>';
            $tbody.append(tr);
        });

        $('#dus-result-empty').hide();
        $('#dus-repack-hint').show();
        $('#dus-result-table').show();
        refreshRepackInfo();
        updateDusTotal();
    }

    function refreshRepackInfo() {
        $('.dus-qty-input').each(function () {
            var $this = $(this);
            var max = parseFloat($this.data('max'));
            var v = parseFloat($this.val());
            var $info = $this.closest('tr').find('.dus-repack-info');
            if (isNaN(v) || v <= 0) {
                $info.removeClass('label-success label-warning').addClass('label-default').text('Tidak keluar');
            } else if (v < max - 0.005) {
                $info.removeClass('label-default label-success').addClass('label-warning').text('Dus baru (repacking), sisa ' + fmtNum(max - v) + ' di dus lama');
            } else {
                $info.removeClass('label-default label-warning').addClass('label-success').text('Dus habis');
            }
        });
    }

    function updateDusTotal() {
        var total = 0;
        $('.dus-qty-input').each(function () {
            var v = parseFloat($(this).val());
            if (!isNaN(v) && v > 0) total += v;
        });
        $('#dus-total-qty').text(fmtNum(total));
    }

    $('#dus_sj').on('change', function () {
        var $sel = $('#dus_sj option:selected');
        var sisa = parseFloat($sel.data('qty-sisa'));
        if (isNaN(sisa)) {
            $('#dus_sj_hint').text('');
            $('#dus_reference').prop('disabled', false);
            return;
        }
        $('#dus_sj_hint').text('Sisa qty untuk produk ini di SJ tersebut: ' + fmtNum(sisa) + ' pcs.');
        $('#dus_reference').prop('disabled', true).val('');
    });

    $('#btn-tampilkan-dus').on('click', function () {
        var input = $('#dus_input').val();
        if (!input.trim()) {
            resetDusResult();
            return;
        }
        $.ajax({
            url: '{{ route("warehouse.gudang-pj.boxes-dus", "__STOCK__") }}'.replace('__STOCK__', stockId),
            type: 'GET',
            data: { dus: input },
            success: function (res) {
                dusBoxes = res.boxes || [];
                renderDusTable(parseDusInput(input));
            },
            error: function (xhr) {
                dusBoxes = [];
                resetDusResult();
                var msg = 'Gagal memuat data dus';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                else if (xhr.responseJSON && xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                alert(msg);
            }
        });
    });

    $(document).on('input', '.dus-qty-input', function () {
        var $this = $(this);
        var max = parseFloat($this.data('max'));
        var v = parseFloat($this.val());
        if (!isNaN(v) && v > max) {
            $this.val(max);
        }
        refreshRepackInfo();
        updateDusTotal();
    });

    $('#btn-proses-keluar-dus').on('click', function () {
        var suratJalanId = $('#dus_sj').val() || null;
        var referenceNo = $('#dus_reference').val().trim();
        if (suratJalanId) referenceNo = '';

        var items = [];
        $('.dus-qty-input').each(function () {
            var $this = $(this);
            var v = parseFloat($this.val());
            if (!isNaN(v) && v > 0) {
                items.push({ box_id: $this.data('box-id'), qty: v });
            }
        });

        if (items.length === 0) {
            alert('Masukkan minimal satu dus dengan qty > 0.');
            return;
        }

        if (suratJalanId) {
            var sisa = parseFloat($('#dus_sj option:selected').data('qty-sisa'));
            var totalQty = 0;
            items.forEach(function (it) { totalQty += it.qty; });
            if (totalQty > sisa) {
                alert('Total qty keluar (' + fmtNum(totalQty) + ' pcs) melebihi sisa Surat Jalan terpilih (' + fmtNum(sisa) + ' pcs).');
                return;
            }
        }

        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        $.ajax({
            url: '{{ route("warehouse.gudang-pj.keluar-dus") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                stock_id: stockId,
                surat_jalan_id: suratJalanId,
                reference_no: referenceNo,
                items: items
            },
            success: function (res) {
                if (res.success) {
                    window.location.href = '{{ route("warehouse.gudang-pj.show", $stock) }}';
                } else {
                    alert(res.message || 'Gagal');
                    btn.prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Pengeluaran');
                }
            },
            error: function (xhr) {
                var msg = 'Gagal memproses pengeluaran';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                }
                alert(msg);
                btn.prop('disabled', false).html('<i class="fa fa-sign-out"></i> Proses Pengeluaran');
            }
        });
    });
});
</script>
@endpush
