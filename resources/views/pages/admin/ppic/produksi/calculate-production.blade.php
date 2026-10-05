@extends('layouts.admin.app')
@section('title', $page)
@section('content')
    <div class="row">
        <div class="col-md-12">

            {{-- Panel Input --}}
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title"><i class="fa fa-calculator"></i> Kalkulator Produksi</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. Formulasi <span class="text-danger">*</span></label>
                                <select class="form-control" id="formula_id">
                                    <option value="">-- Pilih Formulasi --</option>
                                    @foreach ($formulas as $f)
                                        @php($produkName = $productNameByFormula[$f->id] ?? $f->product_name)
                                        <option value="{{ $f->id }}"
                                            data-netto="{{ (float) $f->netto }}"
                                            data-unit="{{ $f->unit }}"
                                            data-produk="{{ $produkName }}"
                                            data-produk-rnd="{{ $f->product_name }}"
                                            data-total-percentage="{{ (float) $f->total_percentage }}">
                                            {{ $f->formula_no }} — {{ $produkName }} ({{ $f->customer ? $f->customer->full_name : '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Qty Produksi <span class="text-danger">*</span></label>
                                <input type="number" step="any" min="0.001" class="form-control" id="qty_produksi"
                                    placeholder="Contoh: 2000">
                            </div>
                            <div class="form-group">
                                <label>Jenis Overhead</label>
                                <select class="form-control" id="overhead_type">
                                    <option value="None" selected>None</option>
                                    <option value="Persentase">Persentase</option>
                                    <option value="Nominal">Nominal</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Nilai Overhead</label>
                                <div class="input-group">
                                    <input type="number" step="any" min="0" class="form-control" id="overhead_value"
                                        placeholder="0">
                                    <span class="input-group-addon" id="overhead-unit-label">-</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Netto Produk (gr) <span class="text-danger">*</span></label>
                                <input type="number" step="any" min="0.001" class="form-control" id="netto"
                                    placeholder="Terisi otomatis dari formulasi">
                            </div>
                            <div class="form-group">
                                <label>No. Batch</label>
                                <input type="text" class="form-control" id="no_batch" placeholder="Contoh: 0726 001">
                                <span class="help-block text-muted"><small>Nomor batch hanya sebagai catatan perhitungan, tidak disimpan.</small></span>
                            </div>
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea class="form-control" id="keterangan" rows="2" placeholder="Catatan perhitungan produksi"></textarea>
                            </div>
                            <div class="form-group" id="formula-info" style="display:none;">
                                <div class="alert alert-info" style="margin-bottom:0;">
                                    <strong id="fi-produk"></strong><br>
                                    <small>Nama RND: <strong id="fi-produk-rnd"></strong></small>
                                    <br>
                                    <small>
                                        Netto: <strong id="fi-netto"></strong> gr |
                                        Total Persentase: <strong id="fi-total-percentage"></strong> %
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Panel Hasil --}}
            <div class="panel panel-default" id="preview-panel" style="display:none;">
                <div class="panel-heading">
                    <h3 class="panel-title" style="display:inline-block;vertical-align:middle;"><i class="fa fa-table"></i> Kebutuhan Bahan Baku</h3>
                    {{-- <button type="button" class="btn btn-primary btn-sm pull-right" id="btn-print-catatan">
                        <i class="fa fa-print"></i> Cetak Catatan Pengolahan Batch
                    </button>
                    <button type="button" class="btn btn-success btn-sm pull-right" style="margin-right:5px;" id="btn-print-catatan-sample">
                        <i class="fa fa-print"></i> Cetak Catatan Sample Produksi
                    </button> --}}
                    <div class="clearfix"></div>
                </div>
                <div class="panel-body">
                    <div class="alert alert-success" style="margin-bottom:15px;">
                        <table style="width:100%;margin-bottom:0;">
                            <tr>
                                <td width="25%"><strong>Qty Produksi</strong></td>
                                <td width="25%" id="prev-qty">-</td>
                                <td width="25%"><strong>Overhead</strong></td>
                                <td id="prev-overhead">-</td>
                            </tr>
                            <tr>
                                <td><strong>Netto</strong></td>
                                <td id="prev-netto">-</td>
                                <td><strong>Total Produksi</strong></td>
                                <td><strong id="prev-total">-</strong> gr</td>
                            </tr>
                        </table>
                    </div>
                    <table class="table table-bordered" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th width="30%">Nama Bahan</th>
                                <th width="15%">Supplier</th>
                                <th width="10%">%</th>
                                <th width="15%">Kebutuhan</th>
                                <th width="12%">Stok Gudang</th>
                                <th width="13%">Status</th>
                            </tr>
                        </thead>
                        <tbody id="preview-tbody">
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    Pilih formulasi lalu masukkan Qty Produksi untuk melihat perhitungan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection

@push('scripts')
    <script>
        var NETTO = 0;

        function formatNum(val) {
            val = parseFloat(val) || 0;

            // Cek apakah nilai sudah pas 2 desimal (tidak ada digit ke-3 dst)
            var rounded = Math.round(val * 100) / 100;
            if (Math.abs(val - rounded) < 0.00001) {
                // Sudah pas 2 desimal, gunakan nilai rounded
                val = rounded;
            } else {
                // Ada digit ke-3 atau lebih, bulatkan ke atas (ceil)
                val = Math.ceil(val * 100) / 100;
            }

            // Jika nilai bulat (tidak ada desimal), tampilkan tanpa desimal
            if (val % 1 === 0) {
                return val.toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });
            }

            // Format dengan 2 desimal
            var str = val.toFixed(2).replace('.', ',');

            // Hapus trailing zeros
            str = str.replace(/,?0+$/, '');
            if (str.endsWith(',')) {
                str = str.slice(0, -1);
            }

            // Tambahkan thousand separator
            var parts = str.split(',');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return parts.join(',');
        }

        function buildRows(details) {
            var html = '';
            if (!details || details.length === 0) {
                return '<tr><td colspan="7" class="text-center text-muted">Tidak ada detail bahan.</td></tr>';
            }
            $.each(details, function(i, d) {
                var nama = d.nama_bahan;
                if (d.is_sample) {
                    nama += ' <span class="badge badge-sample" style="background:#8e44ad;color:#fff;font-size:9px;vertical-align:middle;margin-left:4px;">SAMPLE</span>';
                }
                var stokHtml = d.is_unlimited
                    ? '<span class="text-primary"><i class="fa fa-infinity"></i> Unlimited</span>'
                    : (d.stok_gudang > 0
                        ? '<span class="text-success">' + formatNum(d.stok_gudang) + ' gr</span>'
                        : '<span class="text-muted">' + formatNum(d.stok_gudang) + ' gr</span>');
                if (!d.is_unlimited && d.batches && d.batches.length > 0) {
                    stokHtml += '<br><small class="text-muted" style="font-size:10px;">' +
                        d.batches.map(function(b) {
                            return b.batch_number + ' — ' + formatNum(b.qty_available) + ' gr';
                        }).join('<br>') + '</small>';
                }
                var statusHtml = d.status_ketersediaan === 'CUKUP'
                    ? '<span class="label label-success">CUKUP</span>'
                    : '<span class="label label-danger">KURANG</span>';
                html += '<tr>' +
                    '<td>' + (i + 1) + '</td>' +
                    '<td>' + nama + '</td>' +
                    '<td>' + d.supplier + '</td>' +
                    '<td>' + formatNum(d.percentage) + '%</td>' +
                    '<td>' + formatNum(d.qty_kebutuhan) + ' gr</td>' +
                    '<td>' + stokHtml + '</td>' +
                    '<td>' + statusHtml + '</td>' +
                    '</tr>';
            });
            return html;
        }

        function updatePreview() {
            var qty = parseFloat($('#qty_produksi').val()) || 0;
            var overheadType = $('#overhead_type').val();
            var overheadVal = parseFloat($('#overhead_value').val()) || 0;
            var netto = parseFloat($('#netto').val()) || 0;
            var base = qty * netto;
            var total = base;
            var overheadDesc = 'None';

            if (overheadType === 'Persentase') {
                total = base * (1 + overheadVal / 100);
                overheadDesc = overheadVal + '%';
            } else if (overheadType === 'Nominal') {
                total = base + overheadVal;
                overheadDesc = formatNum(overheadVal) + ' gr';
            }

            $('#prev-qty').text(formatNum(qty) + ' unit');
            $('#prev-netto').text(formatNum(netto) + ' gr');
            $('#prev-overhead').text(overheadDesc);
            $('#prev-total').text(formatNum(total));
        }

        function updateOverheadUnit() {
            var type = $('#overhead_type').val();
            if (type === 'Persentase') {
                $('#overhead-unit-label').text('%');
                $('#overhead_value').attr('max', 100);
            } else if (type === 'Nominal') {
                $('#overhead-unit-label').text('gr');
                $('#overhead_value').removeAttr('max');
            } else {
                $('#overhead-unit-label').text('-');
                $('#overhead_value').removeAttr('max');
            }
            updatePreview();
        }

        var previewTimer = null;

        function calculatePreview() {
            var formulaId = $('#formula_id').val();
            var qty = parseFloat($('#qty_produksi').val()) || 0;
            if (!formulaId) {
                $('#preview-panel').hide();
                return;
            }
            if (qty <= 0) {
                $('#preview-tbody').html(
                    '<tr><td colspan="7" class="text-center text-muted">Masukkan Qty Produksi.</td></tr>');
                return;
            }

            $('#preview-tbody').html(
                '<tr><td colspan="7" class="text-center"><i class="fa fa-spinner fa-pulse text-muted"></i> Menghitung...</td></tr>'
                );

            $.get('{{ route('ppic.produksi.calculate-production-preview') }}', {
                formula_id: formulaId,
                qty_produksi: qty,
                netto: parseFloat($('#netto').val()) || 0,
                overhead_type: $('#overhead_type').val(),
                overhead_value: parseFloat($('#overhead_value').val()) || 0,
            }, function(res) {
                if (!res.success) return;
                $('#preview-panel').show();
                $('#prev-total').text(formatNum(res.total_produksi));
                $('#preview-tbody').html(buildRows(res.details));
            }).fail(function(xhr) {
                var msg = 'Terjadi kesalahan saat menghitung.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                $('#preview-tbody').html('<tr><td colspan="7" class="text-center text-danger">' + msg +
                    '</td></tr>');
            });
        }

        function debouncedPreview() {
            updatePreview();
            clearTimeout(previewTimer);
            previewTimer = setTimeout(calculatePreview, 600);
        }

        $(document).ready(function() {
            $('#formula_id').select2({ placeholder: '-- Pilih Formulasi --', allowClear: true, width: '100%' });
            updateOverheadUnit();

            $('#formula_id').on('change', function() {
                var opt = $(this).find('option:selected');
                if (opt.val()) {
                    NETTO = parseFloat(opt.data('netto')) || 0;
                    $('#netto').val(NETTO);
                    $('#fi-produk').text('Nama Produk: ' + (opt.data('produk') || '-'));
                    $('#fi-produk-rnd').text(opt.data('produk-rnd') || '-');
                    $('#fi-netto').text(formatNum(NETTO));
                    $('#fi-total-percentage').text(formatNum(opt.data('total-percentage')));
                    $('#formula-info').show();
                } else {
                    NETTO = 0;
                    $('#netto').val('');
                    $('#formula-info').hide();
                }
                updatePreview();
                debouncedPreview();
            });

            $('#qty_produksi, #overhead_value, #netto').on('input', debouncedPreview);
            $('#overhead_type').on('change', function() {
                updateOverheadUnit();
                debouncedPreview();
            });

            $('#btn-print-catatan').on('click', function() {
                var $btn = $(this);
                var formulaId = $('#formula_id').val();
                var qty = parseFloat($('#qty_produksi').val()) || 0;
                var netto = parseFloat($('#netto').val()) || 0;
                if (!formulaId || qty <= 0 || netto <= 0) {
                    alert('Pilih formulasi dan isi Qty Produksi + Netto terlebih dahulu.');
                    return;
                }
                var btnHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

                var url = '{{ route('ppic.produksi.print-catatan-pengolahan-batch-calculator') }}' +
                    '?formula_id=' + formulaId +
                    '&qty_produksi=' + qty +
                    '&netto=' + netto +
                    '&overhead_type=' + encodeURIComponent($('#overhead_type').val()) +
                    '&overhead_value=' + (parseFloat($('#overhead_value').val()) || 0) +
                    '&no_batch=' + encodeURIComponent($('#no_batch').val());

                var historyUrl = '{{ route('ppic.produksi.calculate-production-history') }}';

                $.ajax({
                    url: historyUrl,
                    method: 'POST',
                    dataType: 'json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: {
                        formula_id: formulaId,
                        qty_produksi: qty,
                        netto: netto,
                        overhead_type: $('#overhead_type').val(),
                        overhead_value: parseFloat($('#overhead_value').val()) || 0,
                        no_batch: $('#no_batch').val(),
                        keterangan: $('#keterangan').val()
                    }
                }).done(function(res) {
                    if (res && res.success) {
                        window.open(url, '_blank');
                    } else {
                        alert('Gagal menyimpan history.');
                    }
                }).fail(function(xhr) {
                    var msg = 'Gagal menyimpan history.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    alert(msg);
                }).always(function() {
                    $btn.prop('disabled', false).html(btnHtml);
                });
            });

            $('#btn-print-catatan-sample').on('click', function() {
                var $btn = $(this);
                var formulaId = $('#formula_id').val();
                var qty = parseFloat($('#qty_produksi').val()) || 0;
                var netto = parseFloat($('#netto').val()) || 0;
                if (!formulaId || qty <= 0 || netto <= 0) {
                    alert('Pilih formulasi dan isi Qty Produksi + Netto terlebih dahulu.');
                    return;
                }
                var btnHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

                var url = '{{ route('ppic.produksi.print-catatan-pengolahan-sample-calculator') }}' +
                    '?formula_id=' + formulaId +
                    '&qty_produksi=' + qty +
                    '&netto=' + netto +
                    '&overhead_type=' + encodeURIComponent($('#overhead_type').val()) +
                    '&overhead_value=' + (parseFloat($('#overhead_value').val()) || 0) +
                    '&no_batch=' + encodeURIComponent($('#no_batch').val()) +
                    '&keterangan=' + encodeURIComponent($('#keterangan').val());

                var historyUrl = '{{ route('ppic.produksi.calculate-production-history') }}';

                $.ajax({
                    url: historyUrl,
                    method: 'POST',
                    dataType: 'json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: {
                        formula_id: formulaId,
                        qty_produksi: qty,
                        netto: netto,
                        overhead_type: $('#overhead_type').val(),
                        overhead_value: parseFloat($('#overhead_value').val()) || 0,
                        no_batch: $('#no_batch').val(),
                        keterangan: $('#keterangan').val()
                    }
                }).done(function(res) {
                    if (res && res.success) {
                        window.open(url, '_blank');
                    } else {
                        alert('Gagal menyimpan history.');
                    }
                }).fail(function(xhr) {
                    var msg = 'Gagal menyimpan history.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    alert(msg);
                }).always(function() {
                    $btn.prop('disabled', false).html(btnHtml);
                });
            });
        });
    </script>
@endpush
