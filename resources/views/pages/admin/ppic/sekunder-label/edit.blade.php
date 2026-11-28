@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h4 class="panel-title" style="margin:0;"><i class="fa fa-edit"></i> Edit Label — Batch {{ $item->batch_no }}</h4>
            </div>
            <div class="panel-body">
                @php
                    $prod = $item->production;
                    $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
                @endphp
                <div class="d-flex justify-content-between" style="margin-bottom:12px;">
                    <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> List</a>
                    <a href="{{ route('ppic.sekunder-label.show', $item->id) }}" class="btn btn-sm btn-primary"><i class="fa fa-eye"></i> Detail</a>
                </div>
                <table class="table table-bordered" style="margin-bottom:0;">
                    <tr>
                        <th style="width:20%;">Produk</th>
                        <td style="width:30%;"><strong>{{ $namaProduk }}</strong></td>
                        <th style="width:20%;">Qty Dikerjakan</th>
                        <td style="width:30%;"><strong>{{ number_format($sekunder?->qty_dikerjakan ?? 0, 0, ',', '.') }}</strong> pcs</td>
                    </tr>
                    <tr>
                        <th>Label Sudah Ada</th>
                        <td>{{ $stats['labeled_dus'] }} dus ({{ number_format($stats['labeled_qty'], 0, ',', '.') }} pcs) — label baru melanjutkan no dus {{ $nextNo }}</td>
                        <th>Sisa</th>
                        <td>
                            Sisa label: <strong>{{ number_format($stats['remaining_label'], 0, ',', '.') }}</strong> pcs |
                            Sisa kirim label baru: <strong>{{ number_format($stats['sisa_kirim'], 0, ',', '.') }}</strong> pcs
                            @if($stats['returned_dus'] > 0)
                            | <span class="label label-warning">Return {{ $stats['returned_dus'] }} dus ({{ number_format($stats['returned_qty'], 0, ',', '.') }} pcs) bisa dikirim ulang</span>
                            @endif
                            | <span class="label label-default">Direct {{ $stats['packaging_direct_dus'] }} dus</span>
                            @if(($stats['packaging_inner_dus'] ?? 0) > 0)
                            <span class="label label-info">Inner Box {{ $stats['packaging_inner_dus'] }} dus ({{ number_format($stats['packaging_inner_qty'], 0, ',', '.') }} pcs)</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Tambah qty: melanjutkan label sebelumnya --}}
        <div class="panel panel-warning">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-plus"></i> Tambah Qty (melanjutkan no dus {{ $nextNo }})</h4></div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Packaging</label>
                            <select id="new_packaging_type" class="form-control">
                                <option value="direct">Direct (tanpa inner box)</option>
                                <option value="inner_box">Inner Box</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3 inner-packaging-field" style="display:none;">
                        <div class="form-group">
                            <label>Jumlah Inner Box</label>
                            <input type="number" id="new_inner_box_quantity" class="form-control" min="1" step="1" placeholder="mis. 20">
                        </div>
                    </div>
                    <div class="col-md-3 inner-packaging-field" style="display:none;">
                        <div class="form-group">
                            <label>Units / Inner Box</label>
                            <input type="number" id="new_units_per_inner_box" class="form-control" min="1" step="1" placeholder="mis. 10">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Total / Dus</label>
                            <input type="text" id="new_packaging_total_display" class="form-control" readonly value="Direct">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Qty Tambahan (pcs)</label>
                            <input type="number" id="qty_label" class="form-control" value="0" min="0">
                            <span style="font-size:11px;color:#888;">Contoh: sudah 200 pcs (2 dus @100), nambah 300 → isi 300, per dus 100 → jadi dus 3, 4, 5.</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Qty / Dus (pcs)</label>
                            <input type="number" id="qty_per_dus" class="form-control" value="{{ $sekunder?->qty_per_dus ?: 100 }}" min="1">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Dus Dihasilkan</label>
                            <input type="text" id="dus_dihasilkan" class="form-control" readonly value="0" style="font-weight:700;">
                        </div>
                    </div>
                    <div class="col-md-3" style="padding-top:25px;">
                        <button type="button" class="btn btn-primary" id="btnGenerate"><i class="fa fa-magic"></i> Generate</button>
                        <button type="button" class="btn btn-success" id="btnSimpan" style="display:none;"><i class="fa fa-save"></i> Simpan</button>
                    </div>
                </div>
                <div class="help-block" style="margin-top:-4px;">Inner box: total per dus dihitung otomatis dari units per inner box × jumlah inner box. Jika qty tambahan tidak kelipatan total per dus, dus terakhir berisi inner box parsial.</div>
                <div id="generatedWrap" style="margin-top:10px;">
                    <div class="text-center text-muted" style="padding:15px;">Belum ada label tambahan di-generate.</div>
                </div>
            </div>
        </div>

        {{-- Edit qty dus yang masih draft --}}
        <form method="POST" action="{{ route('ppic.sekunder-label.update', $item->id) }}">
            @csrf
            @method('PUT')
            <div class="panel panel-default">
                <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                    <h4 class="panel-title" style="margin:0;"><i class="fa fa-cubes"></i> Edit Qty Label Sebelumnya</h4>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button type="button" class="btn btn-sm btn-warning" id="btnGabungEdit"><i class="fa fa-compress"></i> Gabung Dus</button>
                        <button type="submit" class="btn btn-sm btn-success"><i class="fa fa-save"></i> Simpan Perubahan</button>
                    </div>
                </div>
                <div class="panel-body">
                    @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    <div class="row" style="margin-bottom:12px;">
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom:0;">
                                <label>Qty Dikerjakan (pcs) — naikkan jika nambah qty</label>
                                <input type="number" name="qty_dikerjakan" class="form-control" value="{{ $sekunder?->qty_dikerjakan ?? 0 }}" min="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom:0;">
                                <label>Qty / Dus default (pcs)</label>
                                <input type="number" name="qty_per_dus" class="form-control" value="{{ $sekunder?->qty_per_dus ?? 100 }}" min="1">
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th>ID Dus</th>
                                    <th>No. Dus</th>
                                    <th style="min-width:190px;">Packaging</th>
                                    <th style="width:180px;">Qty / Dus</th>
                                    <th>Status Gudang</th>
                                    <th style="width:40px;">Pilih</th>
                                    <th style="width:50px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($boxes as $b)
                                @php
                                    $editable = in_array($b->warehouse_status, ['draft', 'dikembalikan'], true);
                                    $isInner = ($b->packaging_type ?? 'direct') === 'inner_box';
                                @endphp
                                <tr data-box-id="{{ $b->id }}">
                                    <td><strong>{{ $b->box_code }}</strong></td>
                                    <td>{{ $b->box_number }}</td>
                                    <td>
                                        @if($editable)
                                        <input type="hidden" name="boxes[{{ $b->id }}][id]" value="{{ $b->id }}">
                                        <select name="boxes[{{ $b->id }}][packaging_type]" class="form-control input-sm packaging-type" style="min-width:120px;">
                                            <option value="direct" {{ $isInner ? '' : 'selected' }}>Direct</option>
                                            <option value="inner_box" {{ $isInner ? 'selected' : '' }}>Inner Box</option>
                                        </select>
                                        <div class="inner-fields" style="{{ $isInner ? '' : 'display:none;' }}margin-top:4px;">
                                            <input type="number" name="boxes[{{ $b->id }}][inner_box_quantity]" class="form-control input-sm inner-qty" value="{{ $b->inner_box_quantity }}" min="1" step="1" placeholder="Jumlah inner" style="width:49%;display:inline-block;">
                                            <input type="number" name="boxes[{{ $b->id }}][units_per_inner_box]" class="form-control input-sm units-inner" value="{{ $b->units_per_inner_box }}" min="1" step="1" placeholder="Units / inner" style="width:49%;display:inline-block;">
                                        </div>
                                        <div class="inner-summary text-muted" style="font-size:11px;margin-top:3px;">
                                            @if($isInner)
                                            {{ $b->packaging_summary }}
                                            @endif
                                        </div>
                                        @else
                                        @if($isInner)
                                        <span class="label label-info">Inner Box</span>
                                        <div class="text-muted" style="font-size:11px;">{{ $b->packaging_summary }}</div>
                                        @else
                                        <span class="label label-default">Direct</span>
                                        @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if($editable)
                                        <input type="number" name="boxes[{{ $b->id }}][total_units]" class="form-control input-sm box-total" value="{{ (float) $b->total_units }}" min="1" step="0.01" {{ $isInner ? 'readonly' : '' }}>
                                        @else
                                        {{ number_format((float) $b->total_units, 0, ',', '.') }} pcs
                                        @endif
                                    </td>
                                    <td>
                                        @if($b->warehouse_status === 'draft')
                                            <span class="label label-default">Draft (bisa diubah)</span>
                                        @elseif($b->warehouse_status === 'dikembalikan')
                                            <span class="label label-warning">Return (bisa diubah)</span>
                                        @else
                                            <span class="label label-primary">{{ $b->warehouse_status_label }} (dikunci)</span>
                                        @endif
                                        @if($b->needs_reprint)
                                        <div><span class="label label-danger" style="margin-top:4px;">Wajib print ulang</span></div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if((float) $b->outgoing_quantity <= 0 && in_array($b->warehouse_status, ['draft', 'dikembalikan', 'dikirim', 'diterima'], true))
                                        <input type="checkbox" class="merge-check" value="{{ $b->id }}" title="Pilih untuk digabung">
                                        @else
                                        <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($editable && (float) $b->outgoing_quantity <= 0 && !$b->stock_id)
                                        <button type="button" class="btn btn-danger btn-xs btn-hapus-dus" data-url="{{ route('ppic.sekunder-label.destroy-box', $b->id) }}" title="Hapus dus"><i class="fa fa-trash"></i></button>
                                        @else
                                        <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p style="margin:8px 0 0;font-size:12px;color:#888;">Dus Draft dan Return bisa diubah qty-nya. Jika qty dus Return dinaikkan, Qty Dikerjakan otomatis ikut naik dan dus wajib dicetak ulang sebelum dikirim. Dus yang sudah dikirim/diterima/dikeluarkan dikunci. Penambahan qty lewat panel "Tambah Qty" di atas akan melanjutkan nomor dus (tidak mengulang dari 1). Untuk menggabung, centang minimal 2 dus pada kolom Pilih lalu klik <strong>Gabung Dus</strong>: hasil masuk ke nomor dus terkecil, total tidak boleh melebihi Qty / Dus, dus lain dihapus, dan label hasil gabungan wajib print ulang. Draft dan Return boleh dicampur; Dikirim hanya sesama Dikirim, Diterima hanya sesama Diterima dari stok GPJ yang sama.</p>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var itemId = {{ $item->id }};
    var nextNo = {{ (int) $nextNo }};
    var idDusPrefix = '{{ preg_replace('/[^A-Za-z0-9]/', '', $item->batch_no ?? '') }}';
    var generated = [];

    function fmtInt(n) { return (Number(n) || 0).toLocaleString('id-ID'); }

    function newIsInnerBox() { return $('#new_packaging_type').val() === 'inner_box'; }

    function newInnerTotal() {
        var units = parseInt($('#new_units_per_inner_box').val()) || 0;
        var qty = parseInt($('#new_inner_box_quantity').val()) || 0;
        return units > 0 && qty > 0 ? units * qty : 0;
    }

    function newEffectivePerDus() {
        return newIsInnerBox() ? newInnerTotal() : (parseInt($('#qty_per_dus').val()) || 0);
    }

    function syncNewPackagingDisplay() {
        var inner = newIsInnerBox();
        $('#new_packaging_type').closest('.row').find('.inner-packaging-field').toggle(inner);
        $('#qty_per_dus').prop('readonly', inner);
        if (inner) {
            var total = newInnerTotal();
            $('#new_packaging_total_display').val(total > 0 ? fmtInt(total) + ' pcs' : 'Isi units & jumlah inner');
            if (total > 0) $('#qty_per_dus').val(total);
        } else {
            $('#new_packaging_total_display').val('Direct');
        }
    }

    function hitungDus() {
        var qty = parseFloat($('#qty_label').val()) || 0;
        var perDus = newEffectivePerDus();
        var hasil = perDus > 0 ? Math.floor(qty / perDus) : 0;
        if (perDus > 0 && qty - hasil * perDus > 0) hasil++;
        $('#dus_dihasilkan').val(hasil);
        return { qty: qty, perDus: perDus, jumlah: hasil, sisa: perDus > 0 ? qty - Math.floor(qty / perDus) * perDus : qty };
    }

    $('#qty_label, #qty_per_dus').on('input', hitungDus);
    $('#new_packaging_type').on('change', function () {
        if (newIsInnerBox()) {
            $('#qty_per_dus').data('direct-value', parseFloat($('#qty_per_dus').val()) || 100);
        } else {
            var directValue = parseFloat($('#qty_per_dus').data('direct-value')) || 100;
            $('#qty_per_dus').val(directValue);
        }
        syncNewPackagingDisplay();
        generated = [];
        renderGenerated();
        hitungDus();
    });
    $('#new_units_per_inner_box, #new_inner_box_quantity').on('input', function () {
        syncNewPackagingDisplay();
        generated = [];
        renderGenerated();
        hitungDus();
    });

    function innerSummaryText(units, innerQty, total) {
        var capacity = units * innerQty;
        if (total > 0 && total < capacity - 0.0001) {
            return fmtInt(units) + ' pcs/inner × ' + fmtInt(innerQty) + ' inner = ' +
                fmtInt(total) + '/' + fmtInt(capacity) + ' pcs (partial)';
        }

        return fmtInt(units) + ' pcs/inner × ' + fmtInt(innerQty) + ' inner = ' + fmtInt(total) + ' pcs';
    }

    function syncRowPackaging(row) {
        var inner = row.find('.packaging-type').val() === 'inner_box';
        var qtyInput = row.find('.box-total');
        var unitsInput = row.find('.units-inner');
        var innerQtyInput = row.find('.inner-qty');

        row.find('.inner-fields').toggle(inner);
        if (inner) {
            // Simpan qty direct hanya saat transisi direct -> inner, bukan
            // setiap kali input inner berubah.
            var wasDirect = !qtyInput.prop('readonly');
            if (wasDirect) {
                qtyInput.data('direct-total', qtyInput.val());
            }
            qtyInput.prop('readonly', true);

            var units = parseInt(unitsInput.val()) || 0;
            var innerQty = parseInt(innerQtyInput.val()) || 0;
            if (units > 0 && innerQty > 0) {
                // Pertahankan qty parsial saat halaman pertama dimuat. Saat
                // komposisi diubah user, hitung ulang kapasitas penuh.
                if (!wasDirect && qtyInput.data('initial-total') === undefined) {
                    qtyInput.data('initial-total', qtyInput.val());
                    unitsInput.data('initial-units', units);
                    innerQtyInput.data('initial-inner-qty', innerQty);
                }

                var capacity = units * innerQty;
                var initialUnits = parseInt(unitsInput.data('initial-units')) || 0;
                var initialInnerQty = parseInt(innerQtyInput.data('initial-inner-qty')) || 0;
                var initialTotal = parseFloat(qtyInput.data('initial-total')) || 0;
                var preservePartial = units === initialUnits
                    && innerQty === initialInnerQty
                    && initialTotal > 0
                    && initialTotal < capacity - 0.0001;
                var total = preservePartial ? initialTotal : capacity;

                qtyInput.val(total);
                row.find('.inner-summary').text(innerSummaryText(units, innerQty, total));
            } else {
                qtyInput.val('');
                row.find('.inner-summary').text('Isi units & jumlah inner');
            }
        } else {
            qtyInput.prop('readonly', false);
            var directTotal = qtyInput.data('direct-total');
            if (directTotal !== undefined && directTotal !== '') qtyInput.val(directTotal);
            row.find('.inner-summary').text('');
        }
    }

    $('.packaging-type').each(function () { syncRowPackaging($(this).closest('tr')); });
    $(document).on('change', '.packaging-type', function () { syncRowPackaging($(this).closest('tr')); });
    $(document).on('input', '.units-inner, .inner-qty', function () { syncRowPackaging($(this).closest('tr')); });

    syncNewPackagingDisplay();
    hitungDus();

    function makeIdDus(no) {
        var d = new Date();
        var dd = ('0' + d.getDate()).slice(-2);
        var mm = ('0' + (d.getMonth() + 1)).slice(-2);
        var yy = String(d.getFullYear()).slice(-2);
        return idDusPrefix + '-' + dd + mm + yy + '-' + ('000' + no).slice(-3);
    }

    $('#btnGenerate').on('click', function () {
        var info = hitungDus();
        if (info.jumlah < 1) { Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Qty tambahan minimal 1 dus.' }); return; }

        var inner = newIsInnerBox();
        var totalPerDus = newEffectivePerDus();
        var unitsPerInner = parseInt($('#new_units_per_inner_box').val()) || 0;
        if (inner && newInnerTotal() < 1) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Isi units per inner box dan jumlah inner box lebih dari 0.' });
            return;
        }

        generated = [];
        for (var i = 0; i < info.jumlah; i++) {
            var no = nextNo + i;
            var qty = (i === info.jumlah - 1 && info.sisa > 0) ? info.sisa : totalPerDus;
            if (!inner && i === info.jumlah - 1 && info.sisa === 0) qty = info.perDus;
            generated.push({
                box_number: no,
                box_code: makeIdDus(no),
                total_units: qty,
                packaging_type: inner ? 'inner_box' : 'direct',
                units_per_inner_box: inner ? unitsPerInner : null,
                inner_box_quantity: inner ? Math.max(1, Math.ceil(qty / unitsPerInner)) : null,
                remarks: ''
            });
        }
        renderGenerated();
    });

    function renderGenerated() {
        var w = $('#generatedWrap');
        if (!generated.length) { w.html('<div class="text-center text-muted" style="padding:15px;">Belum ada label tambahan di-generate.</div>'); $('#btnSimpan').hide(); return; }
        var html = '<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>#</th><th>ID Dus</th><th>No. Dus</th><th>Packaging</th><th>Qty</th><th></th></tr></thead><tbody>';
        $.each(generated, function (i, g) {
            var inner = g.packaging_type === 'inner_box';
            var capacity = inner
                ? (parseInt(g.units_per_inner_box) || 0) * (parseInt(g.inner_box_quantity) || 0)
                : 0;
            var partial = inner && capacity > 0 && g.total_units < capacity - 0.0001;
            var packagingText = inner
                ? 'Inner Box (' + fmtInt(g.units_per_inner_box) + ' × ' + fmtInt(g.inner_box_quantity) +
                    (partial ? ' · partial ' + fmtInt(g.total_units) + '/' + fmtInt(capacity) + ' pcs' : '') + ')'
                : 'Direct';
            var qtyHtml = inner
                ? '<strong>' + fmtInt(g.total_units) + ' pcs</strong>'
                : '<input type="number" class="form-control input-sm g-qty" data-i="' + i + '" value="' + g.total_units + '" min="1">';
            html += '<tr><td>' + (i + 1) + '</td><td><strong>' + g.box_code + '</strong></td><td>' + g.box_number + '</td>'
                + '<td>' + packagingText + '</td>'
                + '<td>' + qtyHtml + '</td>'
                + '<td><button class="btn btn-danger btn-xs g-del" data-i="' + i + '"><i class="fa fa-trash"></i></button></td></tr>';
        });
        w.html(html + '</tbody></table></div>');
        $('#btnSimpan').show();
    }

    $(document).on('input', '.g-qty', function () {
        var i = parseInt($(this).data('i'));
        if (generated[i]) generated[i].total_units = parseFloat($(this).val()) || 0;
    });
    $(document).on('click', '.g-del', function () { generated.splice(parseInt($(this).data('i')), 1); renderGenerated(); });

    $('#btnSimpan').on('click', function () {
        if (!generated.length) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: '{{ route('ppic.sekunder-label.save') }}',
            method: 'POST',
            data: { _token: '{{ csrf_token() }}', item_id: itemId, qty_label: $('#qty_label').val(), qty_per_dus: $('#qty_per_dus').val(), labels: JSON.stringify(generated) },
            success: function (res) { Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 }); setTimeout(function () { location.reload(); }, 1500); },
            error: function (xhr) { Swal.fire({ icon: 'error', title: 'Gagal', html: (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan label.' }); },
            complete: function () { btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan'); }
        });
    });

    $(document).on('click', '.btn-hapus-dus', function () {
        var btn = $(this);
        var row = btn.closest('tr');
        var original = btn.html();

        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
            $.ajax({
                url: btn.data('url'),
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                success: function (res) {
                    row.remove();
                    if (res.qty_dikerjakan !== null && res.qty_dikerjakan !== undefined) {
                        $('input[name="qty_dikerjakan"]').val(res.qty_dikerjakan);
                    }
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 2500 });
                },
                error: function (xhr) {
                    btn.prop('disabled', false).html(original);
                    Swal.fire('Gagal!', (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menghapus dus.', 'error');
                }
            });
        });
    });

    $('#btnGabungEdit').on('click', function () {
        var ids = $('.merge-check:checked').map(function () { return $(this).val(); }).get();
        if (ids.length < 2) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Centang minimal 2 dus untuk digabung.' });
            return;
        }

        Swal.fire({
            title: 'Gabung ' + ids.length + ' dus?',
            html: 'Dus hasil gabungan memakai nomor dus terkecil. Dus lainnya dihapus dan label hasil gabungan wajib print ulang.<br><br><span style="font-size:12px;color:#b94a48;">Gabung memakai qty yang sudah tersimpan. Simpan dulu perubahan qty jika ada.</span>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, gabung',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: '{{ route('ppic.sekunder-label.merge-dus') }}',
                method: 'POST',
                data: { _token: '{{ csrf_token() }}', box_ids: ids },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1800 });
                    setTimeout(function () { location.reload(); }, 1800);
                },
                error: function (xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menggabung dus.'
                    });
                }
            });
        });
    });
});
</script>
@endpush
