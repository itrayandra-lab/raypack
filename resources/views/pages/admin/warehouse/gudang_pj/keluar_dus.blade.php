@extends('layouts.admin.app')
@section('title', 'Pengeluaran Manual' . ($hasBoxes ? ' (Dus)' : ' (Tanpa Dus)'))
@section('content')
<div class="row">
    <div class="col-md-12">

        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="panel-title" style="margin:0">Pengeluaran Manual {{ $hasBoxes ? '(Dus)' : '(Tanpa Dus)' }}</h3>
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

                @if($hasBoxes)
                {{-- Pilih Dus (select2 multiple) --}}
                <div class="form-group">
                    <label for="dus_input">Pilih No Dus</label>
                    <select id="dus_input" class="form-control" multiple="multiple" style="width:100%;">
                        <option value="all">all (semua dus)</option>
                        @foreach($availableDus as $dus)
                            <option value="{{ $dus['box_number'] }}">
                                Dus {{ $dus['box_number'] }} (sisa {{ fmt_qty($dus['remaining_units']) }} pcs)
                            </option>
                        @endforeach
                    </select>
                    <div style="margin-top:8px;">
                        <button type="button" class="btn btn-info btn-sm" id="btn-tampilkan-dus">
                            <i class="fa fa-search"></i> Tampilkan Dus
                        </button>
                        <a href="javascript:void(0)" id="btn-tampilkan-semua-dus" style="margin-left:8px;">Tampilkan semua dus</a>
                    </div>
                    <span style="font-size:11px;color:#888;">Pilih <b>all</b> untuk semua dus, atau pilih satu/beberapa no dus.</span>
                </div>

                {{-- Daftar Dus --}}
                <div id="dus-result-area">
                    {{-- Loading state --}}
                    <div id="dus-loading" class="text-center text-muted" style="padding:28px 10px;display:none;">
                        <i class="fa fa-spinner fa-spin" style="font-size:30px;display:block;margin-bottom:10px;"></i>
                        <span style="font-size:13px;">Memeriksa ketersediaan dus...</span>
                    </div>

                    {{-- Initial (belum ada input) --}}
                    <div id="dus-result-empty" class="text-center" style="padding:28px 10px;color:#999;">
                        <i class="fa fa-search" style="font-size:34px;display:block;margin-bottom:10px;opacity:.45;"></i>
                        <div style="font-size:13px;">Masukkan no dus lalu klik <b>Tampilkan Dus</b>, atau klik <b>Tampilkan semua dus</b>.</div>
                    </div>

                    {{-- Tidak ada dus cocok / tersedia --}}
                    <div id="dus-result-noresult" class="alert alert-warning text-center" style="display:none;">
                        <i class="fa fa-inbox" style="font-size:30px;display:block;margin-bottom:8px;"></i>
                        <strong>Tidak ada dus yang cocok / tersedia untuk input tersebut.</strong>
                        <div id="dus-result-noresult-sub" class="text-muted" style="font-size:12px;margin-top:6px;"></div>
                    </div>

                    {{-- Format input tidak dikenal --}}
                    <div id="dus-result-invalid" class="alert alert-danger text-center" style="display:none;">
                        <i class="fa fa-exclamation-triangle" style="font-size:30px;display:block;margin-bottom:8px;"></i>
                        <strong id="dus-result-invalid-msg">Format input tidak dikenal.</strong>
                        <div class="text-muted" style="font-size:12px;margin-top:6px;">
                            Gunakan format: <b>all</b> (semua), <b>1-5</b> (range), <b>1,3,5</b> (spesifik), atau kombinasi <b>1-3,5,7-9</b>.
                        </div>
                    </div>

                    <div id="dus-result-table" style="display:none;">
                        <div style="margin-bottom:8px;">
                            <label style="font-weight:normal;margin:0;cursor:pointer;">
                                <input type="checkbox" id="isi-semua-sisa" style="margin-right:4px;">
                                Isi Semua Sisa
                            </label>
                        </div>
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:80px;">No Dus</th>
                                    <th>ID Dus</th>
                                    <th style="width:150px;">Qty Tersedia (pcs)</th>
                                    <th style="width:180px;">Qty Keluar</th>
                                    <th style="width:220px;">Keterangan (jika diproses)</th>
                                </tr>
                            </thead>
                            <tbody id="dus-result-tbody"></tbody>
                        </table>
                        <div class="text-right" style="margin-bottom:10px;">
                            <strong>Total Qty Keluar: <span id="dus-total-qty">0</span> pcs</strong>
                        </div>
                    </div>
                </div>
                @else
                {{-- Stok tanpa dus: pengeluaran berbasis qty --}}
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i>
                    Stok ini <b>tidak memiliki dus</b> (input manual). Pengeluaran dilakukan berdasarkan qty.
                </div>
                <div class="form-group">
                    <label for="keluar_tanpa_dus_qty">Qty Keluar <span class="text-danger">*</span></label>
                    <input type="number" id="keluar_tanpa_dus_qty" class="form-control"
                           min="0.001" step="0.001" max="{{ (float) $stock->qty_available }}"
                           placeholder="Contoh: 10">
                    <span style="font-size:11px;color:#888;">Maks: {{ fmt_qty($stock->qty_available) }} pcs</span>
                </div>
                @endif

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
                    @if($hasBoxes)
                    <button type="button" class="btn btn-danger" id="btn-proses-keluar-dus">
                        <i class="fa fa-sign-out"></i> Proses Pengeluaran
                    </button>
                    @else
                    <button type="button" class="btn btn-danger" id="btn-proses-keluar-tanpa-dus">
                        <i class="fa fa-sign-out"></i> Proses Pengeluaran
                    </button>
                    @endif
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

    function hideDusStates() {
        $('#dus-loading, #dus-result-empty, #dus-result-noresult, #dus-result-invalid, #dus-result-table').hide();
    }

    function showInitialState() {
        hideDusStates();
        $('#dus-result-tbody').empty();
        $('#dus-total-qty').text('0');
        $('#dus-result-empty').show();
    }

    function showLoadingState() {
        hideDusStates();
        $('#dus-result-tbody').empty();
        $('#dus-total-qty').text('0');
        $('#dus-loading').show();
    }

    function showNoResultState(subHtml) {
        hideDusStates();
        $('#dus-result-tbody').empty();
        $('#dus-total-qty').text('0');
        $('#dus-result-noresult-sub').html(subHtml || '');
        $('#dus-result-noresult').show();
    }

    function showInvalidState(msg) {
        hideDusStates();
        $('#dus-result-invalid-msg').text(msg);
        $('#dus-result-invalid').show();
    }

    function fmtNum(v) {
        return Number(v || 0).toLocaleString('id-ID');
    }

    // Validasi format: all, 1-5, 1,3,5, atau kombinasi 1-3,5,7-9
    function validateDusInput(input) {
        var s = input.trim().toLowerCase();
        if (s === 'all') return { ok: true };
        var parts = s.split(',');
        for (var i = 0; i < parts.length; i++) {
            var part = parts[i].trim();
            if (!part) {
                return { ok: false, reason: 'Ada bagian kosong pada input (periksa koma berlebih).' };
            }
            var m = part.match(/^(\d+)\s*-\s*(\d+)$/);
            if (m) {
                if (parseInt(m[1]) > parseInt(m[2])) {
                    return { ok: false, reason: 'Range terbalik: "' + part + '". Tulis dari angka kecil ke besar, contoh 1-5.' };
                }
                continue;
            }
            if (!/^\d+$/.test(part)) {
                return { ok: false, reason: '"' + part + '" bukan angka. Gunakan all, 1-5, 1,3,5, atau 1-3,5,7-9.' };
            }
        }
        return { ok: true };
    }

    // [1,2,3,5,7,8] -> "1-3, 5, 7-8"
    function compressRanges(nums) {
        nums = nums.slice().sort(function (a, b) { return a - b; });
        var out = [], start = null, prev = null;
        for (var i = 0; i < nums.length; i++) {
            var n = nums[i];
            if (start === null) { start = prev = n; continue; }
            if (n === prev + 1) { prev = n; continue; }
            out.push(start === prev ? String(start) : start + '-' + prev);
            start = prev = n;
        }
        if (start !== null) out.push(start === prev ? String(start) : start + '-' + prev);
        return out.join(', ');
    }

    function renderDusTable(boxes) {
        var $tbody = $('#dus-result-tbody');
        $tbody.empty();
        $('#isi-semua-sisa').prop('checked', true);

        boxes.sort(function (a, b) { return (a.box_number || 0) - (b.box_number || 0); });
        $.each(boxes, function (i, box) {
            var tr = '<tr>';
            tr += '<td>' + box.box_number + '</td>';
            tr += '<td><code>' + box.box_code + '</code></td>';
            tr += '<td>' + fmtNum(box.remaining_units) + '</td>';
            tr += '<td>';
            tr += '<input type="number" class="form-control input-sm dus-qty-input" data-box-id="' + box.id + '" data-max="' + box.remaining_units + '" value="' + box.remaining_units + '" min="0" max="' + box.remaining_units + '" step="0.001">';
            tr += '</td>';
            tr += '<td><span class="dus-repack-info label"></span></td>';
            tr += '</tr>';
            $tbody.append(tr);
        });

        hideDusStates();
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
                $info.removeClass('label-success label-warning').addClass('label-default').text('Tidak dikeluarkan');
            } else if (v < max - 0.005) {
                $info.removeClass('label-default label-success').addClass('label-warning').text('Keluar sebagian → sisa ' + fmtNum(max - v) + ' pcs dibuat dus baru (repacking)');
            } else {
                $info.removeClass('label-default label-warning').addClass('label-success').text('Keluar penuh → dus akan habis');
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

    function loadDus(input) {
        var $btn = $('#btn-tampilkan-dus');
        var v = validateDusInput(input);
        if (!v.ok) {
            showInvalidState(v.reason);
            return;
        }

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memeriksa...');
        showLoadingState();

        $.ajax({
            url: '{{ route("warehouse.gudang-pj.boxes-dus", "__STOCK__") }}'.replace('__STOCK__', stockId),
            type: 'GET',
            data: { dus: input },
            success: function (res) {
                var boxes = (res && res.boxes) ? res.boxes : [];
                if (boxes.length === 0) {
                    var notFound = res.not_found || [];
                    var avail = res.available_box_numbers || [];
                    var lines = [];
                    if (notFound.length) {
                        lines.push('No dus tidak ditemukan atau sudah habis: <b>' + notFound.join(', ') + '</b>.');
                    }
                    if (avail.length) {
                        lines.push('Dus yang masih tersedia saat ini: <b>' + compressRanges(avail) + '</b> (' + avail.length + ' dus).');
                    } else {
                        lines.push('Semua dus pada batch ini sudah dikeluarkan.');
                    }
                    showNoResultState(lines.join('<br>'));
                } else {
                    renderDusTable(boxes);
                }
            },
            error: function (xhr) {
                showInitialState();
                var msg = 'Gagal memuat data dus';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                else if (xhr.responseJSON && xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                alert(msg);
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fa fa-search"></i> Tampilkan Dus');
            }
        });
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

    var prevDusVals = [];

    $('#dus_input').select2({
        placeholder: '-- Pilih all / no dus --',
        allowClear: true,
        width: '100%'
    });

    $('#dus_input').on('change', function () {
        var vals = $(this).val() || [];

        if (vals.indexOf('all') !== -1 && prevDusVals.indexOf('all') === -1) {
            vals = ['all'];
        } else if (vals.indexOf('all') !== -1 && vals.length > 1) {
            vals = vals.filter(function (v) { return v !== 'all'; });
        }

        if (vals.length !== ($(this).val() || []).length) {
            $(this).val(vals).trigger('change.select2');
        }
        prevDusVals = vals;
    });

    $('#btn-tampilkan-dus').on('click', function () {
        var vals = $('#dus_input').val() || [];
        if (vals.length === 0) {
            showInitialState();
            return;
        }
        loadDus(vals.indexOf('all') !== -1 ? 'all' : vals.join(','));
    });

    $('#btn-tampilkan-semua-dus').on('click', function () {
        $('#dus_input').val(['all']).trigger('change.select2');
        prevDusVals = ['all'];
        loadDus('all');
    });

    $('#isi-semua-sisa').on('change', function () {
        var checked = $(this).prop('checked');
        $('.dus-qty-input').each(function () {
            $(this).val(checked ? $(this).data('max') : 0);
        });
        refreshRepackInfo();
        updateDusTotal();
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

    $('#btn-proses-keluar-tanpa-dus').on('click', function () {
        var btn = $(this);
        var qty = parseFloat($('#keluar_tanpa_dus_qty').val());
        var max = parseFloat($('#keluar_tanpa_dus_qty').attr('max'));

        if (isNaN(qty) || qty <= 0) {
            alert('Qty keluar harus lebih dari 0.');
            return;
        }
        if (!isNaN(max) && qty > max) {
            alert('Qty keluar melebihi stok tersedia (' + fmtNum(max) + ' pcs).');
            return;
        }

        var suratJalanId = $('#dus_sj').val() || null;
        var referenceNo = $('#dus_reference').val().trim();

        if (suratJalanId) {
            var sisa = parseFloat($('#dus_sj option:selected').data('qty-sisa'));
            if (!isNaN(sisa) && qty > sisa) {
                alert('Qty keluar melebihi sisa Surat Jalan terpilih (' + fmtNum(sisa) + ' pcs).');
                return;
            }
            referenceNo = '';
        }

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');

        $.ajax({
            url: '{{ route("warehouse.gudang-pj.keluar-tanpa-dus") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                stock_id: stockId,
                surat_jalan_id: suratJalanId,
                reference_no: referenceNo,
                qty: qty
            },
            success: function (res) {
                if (res.success) {
                    window.location.href = res.redirect || '{{ route("warehouse.gudang-pj.show", $stock) }}';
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
