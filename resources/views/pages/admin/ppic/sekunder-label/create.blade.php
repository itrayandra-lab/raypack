@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <h3 class="panel-title" style="margin:0;"><i class="fa fa-plus"></i> Buat Label — Input No Batch</h3>
                <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-sm btn-white" style="flex-shrink:0;"><i class="fa fa-arrow-left"></i> Kembali ke List</a>
            </div>
            <div class="panel-body">

                <!-- Sub-panel: Input No Batch -->
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">Input No Batch</h4>
                    </div>
                    <div class="panel-body">
                        <form id="batchForm" method="GET" action="{{ route('ppic.sekunder-label.create') }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;">
                            <div class="form-group" style="flex:1;min-width:260px;">
                                <select name="batch_no" id="batch_no" class="form-control" style="width:100%;">
                                    @if($batchNo !== '')
                                    <option value="{{ $batchNo }}" selected>{{ $batchNo }}</option>
                                    @endif
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary" id="btnTampilkan"><i class="fa fa-search"></i> Tampilkan</button>
                        </form>
                        <p style="margin:8px 0 0;font-size:12px;color:#888;">Data produk & label terisi otomatis dari no batch. Contoh: batch <strong>1026 004</strong> qty 200, per dus 100 → generate 2 label dus.</p>
                    </div>
                </div>

                <!-- Result area (empty state / loading / panels loaded via AJAX) -->
                <div id="resultWrap"></div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.select2-results__option .batch-subtext { font-size: 11px; color: #777; }
.select2-results__option--highlighted .batch-subtext { color: #fff; }
.panel { margin-bottom:14px; }
/* Empty state awal (tanpa skeleton bar) */
.empty-card { text-align:center; padding:70px 20px; color:#888; }
.empty-card i { font-size:72px; color:#d0d5da; margin-bottom:18px; display:block; }
.empty-card p { margin:0 0 8px;color:#777; font-size:15px; }
/* Loading saat Tampilkan */
.loading-state { text-align:center; padding:70px 20px; color:#666; }
.loading-state i { font-size:48px; color:#adb5bd; margin-bottom:14px; display:block; }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var lookupUrl = '{{ route('ppic.sekunder-label.lookup') }}';
    var saveUrl = '{{ route('ppic.sekunder-label.save') }}';
    var createUrl = '{{ route('ppic.sekunder-label.create') }}';
    var indexUrl = '{{ route('ppic.sekunder-label.index') }}';
    var csrfToken = '{{ csrf_token() }}';

    var itemId = null;
    var nextNo = 1;
    var idDusPrefix = '';
    var generated = [];

    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function fmtInt(v) { v = parseFloat(v) || 0; return Math.round(v).toLocaleString('id-ID'); }
    function fmtExpired(d) { if (!d) return '-'; var dt = new Date(d); if (isNaN(dt)) return '-'; return ('0' + (dt.getMonth() + 1)).slice(-2) + String(dt.getFullYear()).slice(-2); }

    function emptyStateHtml() {
        return '<div class="empty-card">' +
            '<i class="fa fa-boxes"></i>' +
            '<h4 style="margin:12px 0 0;color:#666;">Belum ada batch dipilih</h4>' +
            '<p>Pilih atau scan no batch dari dropdown di atas untuk memulai membuat label sekunder.</p>' +
            '<small style="color:#999;">Contoh: batch 1026 004 qty 200, per dus 100 → generate 2 label dus.</small>' +
            '</div>';
    }

    function loadingHtml() {
        return '<div class="loading-state">' +
            '<i class="fa fa-spinner fa-spin"></i>' +
            '<p>Memuat data batch...</p>' +
            '</div>';
    }

    function renderNotFound(batch, msg) {
        itemId = null;
        $('#resultWrap').html('<div class="alert alert-danger" style="margin-bottom:0;"><i class="fa fa-times"></i> ' + esc(msg || ("Batch '" + batch + "' tidak ditemukan di data produksi.")) + '</div>');
    }

    function renderPanels(res) {
        var it = res.item || {};
        var st = res.stats || {};
        var boxes = res.boxes || [];

        itemId = it.id;
        nextNo = 1;
        if (boxes.length) {
            var maxNo = 0;
            $.each(boxes, function (i, b) { var n = parseInt(b.box_number) || 0; if (n > maxNo) maxNo = n; });
            nextNo = maxNo + 1;
        }
        idDusPrefix = String(it.batch_no || '').replace(/[^A-Za-z0-9]/g, '');

        var netto = '';
        if (it.netto_formatted !== null && it.netto_formatted !== undefined && String(it.netto_formatted) !== '') {
            netto = it.netto_formatted + (it.uom || '');
        } else {
            netto = '-';
        }

        var html =
            '<div class="panel panel-info">' +
                '<div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Data Label Terisi Otomatis</h4></div>' +
                '<div class="panel-body">' +
                    '<table class="table table-bordered" style="margin-bottom:0;">' +
                        '<tr>' +
                            '<th style="width:20%;">Produk</th><td style="width:30%;"><strong>' + esc(it.brand_product || it.produk || '-') + '</strong></td>' +
                            '<th style="width:20%;">No. Batch</th><td style="width:30%;"><strong>' + esc(it.batch_no || '-') + '</strong></td>' +
                        '</tr>' +
                        '<tr>' +
                            '<th>Netto / Expired</th><td>' + esc(netto) + ' / ' + esc(fmtExpired(it.expired_date)) + '</td>' +
                            '<th>Status Sekunder</th><td>' + esc(it.sekunder_status || 'belum mulai') + ' &nbsp;|&nbsp; Qty Dikerjakan: <strong>' + fmtInt(it.qty_dikerjakan) + '</strong> pcs</td>' +
                        '</tr>' +
                        '<tr>' +
                            '<th>Label Sudah Ada</th><td>' + fmtInt(st.labeled_dus) + ' dus (' + fmtInt(st.labeled_qty) + ' pcs) — label baru melanjutkan no dus <strong>' + nextNo + '</strong></td>' +
                            '<th>Sisa</th><td>Sisa label: <strong>' + fmtInt(st.remaining_label) + '</strong> pcs</td>' +
                        '</tr>' +
                    '</table>' +
                '</div>' +
            '</div>' +
            '<div class="panel panel-warning">' +
                '<div class="panel-heading"><h4 class="panel-title"><i class="fa fa-tags"></i> Generate Label Dus</h4></div>' +
                '<div class="panel-body">' +
                    '<div class="row">' +
                        '<div class="col-md-3"><div class="form-group"><label>Packaging</label><select id="packaging_type" class="form-control"><option value="direct">Direct (tanpa inner box)</option><option value="inner_box">Inner Box</option></select></div></div>' +
                        '<div class="col-md-3 inner-packaging-field" style="display:none;"><div class="form-group"><label>Jumlah Inner Box</label><input type="number" id="inner_box_quantity" class="form-control" min="1" step="1" placeholder="mis. 20"></div></div>' +
                        '<div class="col-md-3 inner-packaging-field" style="display:none;"><div class="form-group"><label>Units / Inner Box</label><input type="number" id="units_per_inner_box" class="form-control" min="1" step="1" placeholder="mis. 10"></div></div>' +
                        '<div class="col-md-3"><div class="form-group"><label>Total / Dus</label><input type="text" id="packaging_total_display" class="form-control" readonly value="Direct"></div></div>' +
                    '</div>' +
                    '<div class="row">' +
                        '<div class="col-md-3"><div class="form-group"><label>Total Qty Dilabel (pcs)</label><input type="number" id="qty_label" class="form-control" value="' + Math.floor(Number(st.remaining_label) || 0) + '" min="0"></div></div>' +
                        '<div class="col-md-3"><div class="form-group"><label>Qty / Dus (pcs)</label><input type="number" id="qty_per_dus" class="form-control" value="' + (parseInt(it.qty_per_dus) || 100) + '" min="1"></div></div>' +
                        '<div class="col-md-3"><div class="form-group"><label>Dus Dihasilkan</label><input type="text" id="dus_dihasilkan" class="form-control" readonly value="0" style="font-weight:700;"></div></div>' +
                        '<div class="col-md-3" style="padding-top:25px;"><button type="button" class="btn btn-primary" id="btnGenerate"><i class="fa fa-magic"></i> Generate</button> <button type="button" class="btn btn-success" id="btnSimpan" style="display:none;"><i class="fa fa-save"></i> Simpan Label</button></div>' +
                    '</div>' +
                    '<div class="help-block" style="margin-top:-4px;">Inner box: total per dus dihitung otomatis dari units per inner box × jumlah inner box. Jika qty label tidak kelipatan total per dus, dus terakhir berisi inner box parsial.</div>' +
                    '<div id="generatedWrap" style="margin-top:10px;"><div class="text-center text-muted" style="padding:15px;">Belum ada label di-generate.</div></div>' +
                '</div>' +
            '</div>';

        $('#resultWrap').html(html);
        generated = [];
        syncPackagingDisplay();
        hitungDus();
    }

    function isInnerBox() { return $('#packaging_type').val() === 'inner_box'; }

    function innerTotal() {
        var units = parseInt($('#units_per_inner_box').val()) || 0;
        var qty = parseInt($('#inner_box_quantity').val()) || 0;
        return units > 0 && qty > 0 ? units * qty : 0;
    }

    function effectivePerDus() {
        return isInnerBox() ? innerTotal() : (parseInt($('#qty_per_dus').val()) || 0);
    }

    function syncPackagingDisplay() {
        var inner = isInnerBox();
        $('.inner-packaging-field').toggle(inner);
        $('#qty_per_dus').prop('readonly', inner);
        if (inner) {
            var total = innerTotal();
            $('#packaging_total_display').val(total > 0 ? fmtInt(total) + ' pcs' : 'Isi units & jumlah inner');
            if (total > 0) $('#qty_per_dus').val(total);
        } else {
            $('#packaging_total_display').val('Direct');
        }
    }

    function hitungDus() {
        var qty = parseFloat($('#qty_label').val()) || 0;
        var perDus = effectivePerDus() || 1;
        var hasil = Math.floor(qty / perDus);
        if (qty - hasil * perDus > 0) hasil++;
        $('#dus_dihasilkan').val(hasil);
        return { qty: qty, perDus: perDus, jumlah: hasil, sisa: qty - Math.floor(qty / perDus) * perDus };
    }

    function makeIdDus(no) {
        var d = new Date();
        var dd = ('0' + d.getDate()).slice(-2);
        var mm = ('0' + (d.getMonth() + 1)).slice(-2);
        var yy = String(d.getFullYear()).slice(-2);
        return idDusPrefix + '-' + dd + mm + yy + '-' + ('000' + no).slice(-3);
    }

    function renderGenerated() {
        var w = $('#generatedWrap');
        if (!generated.length) { w.html('<div class="text-center text-muted" style="padding:15px;">Belum ada label di-generate.</div>'); $('#btnSimpan').hide(); return; }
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
            html += '<tr><td>' + (i + 1) + '</td><td><strong>' + esc(g.box_code) + '</strong></td><td>' + esc(g.box_number) + '</td>'
                + '<td>' + esc(packagingText) + '</td>'
                + '<td>' + qtyHtml + '</td>'
                + '<td><button class="btn btn-danger btn-xs g-del" data-i="' + i + '"><i class="fa fa-trash"></i></button></td></tr>';
        });
        w.html(html + '</tbody></table></div>');
        $('#btnSimpan').show();
    }

    function loadBatch(batch, updateUrl) {
        $('#resultWrap').html(loadingHtml());
        $('#btnTampilkan').prop('disabled', true);
        $.get(lookupUrl, { batch_no: batch })
            .done(function (res) {
                if (res && res.success) {
                    renderPanels(res);
                    if (updateUrl !== false && window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', createUrl + '?batch_no=' + encodeURIComponent(batch));
                    }
                } else {
                    renderNotFound(batch, res && res.message);
                }
            })
            .fail(function (xhr) {
                renderNotFound(batch, xhr.responseJSON && xhr.responseJSON.message);
            })
            .always(function () {
                $('#btnTampilkan').prop('disabled', false);
            });
    }

    $('#batchForm').on('submit', function (e) {
        e.preventDefault();
        var batch = ($('#batch_no').val() || '').trim();
        if (!batch) {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Pilih / ketik no batch dulu.' });
            return;
        }
        loadBatch(batch, true);
    });

    $('#batch_no').select2({
        placeholder: 'Ketik / scan no batch, mis. 1026 004',
        allowClear: true,
        minimumInputLength: 0,
        ajax: {
            url: '{{ route('ppic.produksi.api.batch-options') }}',
            dataType: 'json',
            delay: 300,
            data: function (params) {
                return { q: params.term || '', page: params.page || 1 };
            },
            processResults: function (data) {
                return { results: data.results, pagination: data.pagination };
            },
            cache: true
        },
        templateResult: function (d) {
            if (!d.text) return d.text;
            var parts = d.text.split(' — ');
            var batch = parts[0] || '';
            var name = parts.slice(1).join(' — ') || '';
            return '<div>' + batch + (name ? '<div class="batch-subtext">' + name + '</div>' : '') + '</div>';
        },
        escapeMarkup: function (markup) { return markup; },
        width: '100%'
    });

    $(document).on('input', '#qty_label, #qty_per_dus', hitungDus);

    $(document).on('change', '#packaging_type', function () {
        if (isInnerBox()) {
            $('#qty_per_dus').data('direct-value', parseFloat($('#qty_per_dus').val()) || 100);
        } else {
            var directValue = parseFloat($('#qty_per_dus').data('direct-value')) || 100;
            $('#qty_per_dus').val(directValue);
        }
        syncPackagingDisplay();
        generated = [];
        renderGenerated();
        hitungDus();
    });

    $(document).on('input', '#units_per_inner_box, #inner_box_quantity', function () {
        syncPackagingDisplay();
        generated = [];
        renderGenerated();
        hitungDus();
    });

    $(document).on('click', '#btnGenerate', function () {
        if (!itemId) return;
        var info = hitungDus();
        if (info.jumlah < 1) { Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Dus yang dihasilkan minimal 1.' }); return; }

        var inner = isInnerBox();
        var totalPerDus = effectivePerDus();
        var unitsPerInner = parseInt($('#units_per_inner_box').val()) || 0;
        if (inner && innerTotal() < 1) {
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

    $(document).on('input', '.g-qty', function () {
        var i = parseInt($(this).data('i'));
        if (generated[i]) generated[i].total_units = parseFloat($(this).val()) || 0;
    });

    $(document).on('click', '.g-del', function () { generated.splice(parseInt($(this).data('i')), 1); renderGenerated(); });

    $(document).on('click', '#btnSimpan', function () {
        if (!generated.length || !itemId) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: saveUrl,
            method: 'POST',
            data: { _token: csrfToken, item_id: itemId, qty_label: $('#qty_label').val(), qty_per_dus: $('#qty_per_dus').val(), labels: JSON.stringify(generated) },
            success: function (res) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 });
                setTimeout(function () { window.location = indexUrl; }, 1500);
            },
            error: function (xhr) { Swal.fire({ icon: 'error', title: 'Gagal', html: (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan label.' }); },
            complete: function () { btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Label'); }
        });
    });

    var initialBatch = '{{ $batchNo }}';
    if (initialBatch) { loadBatch(initialBatch, false); } else { $('#resultWrap').html(emptyStateHtml()); }
});
</script>
@endpush
