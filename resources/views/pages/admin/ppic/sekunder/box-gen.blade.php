@extends('layouts.admin.app')
@section('title', $page)
@section('content')
@php
    $prod = $item->production;
    $existingBoxes = $sekunder->boxes->sortBy('box_number');
    $nextNo = $existingBoxes->count() > 0 ? $existingBoxes->last()->box_number + 1 : 1;
    $labeledQty = $existingBoxes->sum('total_units');
    $labeledDus = $existingBoxes->count();
    $remainingQty = max(0, ($sekunder->qty_dikerjakan ?? 0) - $labeledQty);
    $qtyDikerjakan = (float) ($sekunder->qty_dikerjakan ?? 0);
@endphp

@if($qtyDikerjakan < 1)
<div class="alert alert-warning">
    <i class="fa fa-exclamation-triangle"></i>
    <strong>Perhatian:</strong> <b>Qty Dikerjakan (pcs)</b> masih 0. Isi dulu jumlah pcs yang sudah dikerjakan & dipacking di halaman Proses Sekunder (tombol Simpan), lalu kembali ke sini. Sisa Qty untuk Label dihitung dari Qty Dikerjakan dikurangi qty label yang sudah tersimpan.
</div>
@elseif($remainingQty < 1 && $labeledDus > 0)
<div class="alert alert-info">
    <i class="fa fa-info-circle"></i>
    Semua Qty Dikerjakan sudah dilabel ({{ $labeledDus }} dus / {{ number_format($labeledQty, 0, ',', '.') }} pcs). Jika masih ada dus yang belum dilabel, isi <b>Sisa Qty untuk Label</b> secara manual atau tambah <b>Qty Dikerjakan</b> di halaman Proses.
</div>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-info">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Informasi Sekunder</h4></div>
            <div class="panel-body">
                <table class="table table-bordered" style="margin-bottom:15px;width:100%;">
                    <tr>
                        <th style="width:25%;">Produk</th>
                        <td style="width:25%;">{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }} {{ $fmt($nettoLabel) }}{{ $uomSymbol }}</td>
                        <th style="width:25%;">Total Qty Dikerjakan</th>
                        <td style="width:25%;font-weight:700;">{{ number_format($sekunder->qty_dikerjakan ?? 0, 0, ',', '.') }} pcs</td>
                    </tr>
                    <tr>
                        <th>No. Batch</th>
                        <td><strong>{{ $item->batch_no ?? '-' }}</strong></td>
                        <th>Dus Sudah Dilabel</th>
                        <td style="font-weight:700;">{{ $labeledDus }} dus</td>
                    </tr>
                </table>
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Sisa Qty untuk Label</label>
                            <input type="number" id="qty_label" class="form-control" value="{{ $remainingQty }}" min="0" max="{{ $remainingQty }}">
                            <span style="font-size:11px;color:#888;">Maksimal {{ number_format($remainingQty, 0, ',', '.') }} pcs (Total Qty Dikerjakan {{ number_format($qtyDikerjakan, 0, ',', '.') }} - sudah dilabel {{ number_format($labeledQty, 0, ',', '.') }})</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Qty/Dus</label>
                            <input type="number" id="qty_per_dus" class="form-control" value="{{ $sekunder->qty_per_dus ?? 1 }}" min="1">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Dus Dihasilkan</label>
                            <input type="text" id="dus_dihasilkan" class="form-control" value="0" readonly style="font-weight:700;font-size:16px;color:#337ab7;">
                        </div>
                    </div>
                    <div class="col-md-3 text-right" style="padding-top:25px;">
                        <button type="button" class="btn btn-primary" id="btnGenerate"><i class="fa fa-magic"></i> Generate Label</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Label Dus</h4></div>
            <div class="panel-body">
                <div id="generatedLabels">
                    <div class="text-center text-muted" style="padding:30px 0;">
                        <i class="fa fa-cubes" style="font-size:48px;display:block;margin-bottom:10px;color:#ddd;"></i>
                        Belum ada label yang di-generate. Silakan isi form di atas dan klik "Generate Label".
                    </div>
                </div>
                <div id="btnSimpanWrapper" style="display:none;margin-top:15px;text-align:right;">
                    <button type="button" class="btn btn-success" id="btnSimpanLabel"><i class="fa fa-save"></i> Simpan Label</button>
                </div>
                @if($existingBoxes->count())
                <hr>
                <div style="margin-bottom:15px;">
                    <strong>Label tersimpan sebelumnya:</strong>
                </div>
                <div class="table-responsive" style="margin-bottom:15px;">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:30px;">#</th>
                                <th>ID Dus</th>
                                <th>No. Dus</th>
                                <th>Qty/Dus</th>
                                <th>Keterangan</th>
                                <th>Status QC</th>
                                <th>Status Gudang</th>
                                <th style="width:100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($existingBoxes as $i => $box)
                            <tr class="box-row" data-box-id="{{ $box->id }}" data-qty="{{ (float) $box->total_units }}" data-remarks="{{ $box->remarks ?? '' }}">
                                <td>{{ $i + 1 }}</td>
                                <td><strong>{{ $box->box_code }}</strong></td>
                                <td>{{ $box->box_number }}</td>
                                <td>
                                    <span class="view-mode">{{ $fmt($box->total_units) }}</span>
                                    <input type="number" class="form-control input-sm edit-mode edit-qty" value="{{ (float) $box->total_units }}" min="1" step="0.01" style="display:none;">
                                </td>
                                <td>
                                    <span class="view-mode">{{ $box->remarks ?? '-' }}</span>
                                    <input type="text" class="form-control input-sm edit-mode edit-remarks" value="{{ $box->remarks ?? '' }}" placeholder="Opsional" style="display:none;">
                                </td>
                                <td>
                                    @if($box->qc_status === 'check_qc')
                                        <span class="label label-warning">Check QC</span>
                                    @elseif($box->qc_status === 'qc_pass')
                                        <span class="label label-success">QC Pass</span>
                                    @else
                                        <span class="label label-danger">QC Fail</span>
                                    @endif
                                </td>
                                <td>
                                    @if($box->warehouse_status === 'draft')
                                        <span class="label label-default">Draft</span>
                                    @else
                                        <span class="label label-info">Dikirim</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="btn btn-primary btn-xs btn-edit-box" title="Edit"><i class="fa fa-pencil"></i></button>
                                    <button type="button" class="btn btn-success btn-xs btn-save-box" title="Simpan" style="display:none;"><i class="fa fa-save"></i></button>
                                    <button type="button" class="btn btn-default btn-xs btn-cancel-box" title="Batal" style="display:none;"><i class="fa fa-times"></i></button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function () {
    var nextNo = {{ $nextNo }};
    var idDusPrefix = '{{ $idDusPrefix }}';
    var maxLabelQty = {{ $remainingQty }};
    var generatedLabels = [];

    function hitungDus() {
        var qty = parseFloat($('#qty_label').val()) || 0;
        var perDus = parseFloat($('#qty_per_dus').val()) || 1;
        var hasil = Math.floor(qty / perDus);
        var sisa = qty - (hasil * perDus);
        if (sisa > 0) hasil++;
        $('#dus_dihasilkan').val(hasil);
        return { jumlah: hasil, sisa: sisa, perDus: perDus, qty: qty };
    }

    $('#qty_label, #qty_per_dus').on('input', hitungDus);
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
        if (info.jumlah < 1) {
            Swal.fire({ icon: 'warning', title: 'Perhatian!', text: 'Dus yang dihasilkan minimal 1.' });
            return;
        }
        if (info.qty > maxLabelQty) {
            Swal.fire({ icon: 'warning', title: 'Perhatian!', text: 'Sisa Qty untuk Label tidak boleh melebihi sisa Total Qty Dikerjakan (' + maxLabelQty.toLocaleString('id-ID') + ' pcs).' });
            return;
        }
        generatedLabels = [];
        for (var i = 0; i < info.jumlah; i++) {
            var no = nextNo + i;
            var qty = info.perDus;
            if (i === info.jumlah - 1 && info.sisa > 0) {
                qty = info.sisa;
            } else if (info.qty > 0 && i === info.jumlah - 1 && info.sisa === 0) {
                qty = info.perDus;
            }
            generatedLabels.push({
                box_number: no,
                box_code: makeIdDus(no),
                total_units: qty,
                packaging_type: 'direct',
                units_per_inner_box: null,
                inner_box_quantity: null,
                remarks: ''
            });
        }
        renderGenerated();
    });

    function renderGenerated() {
        var container = $('#generatedLabels');
        if (generatedLabels.length === 0) {
            container.html('<div class="text-center text-muted" style="padding:30px 0;"><i class="fa fa-cubes" style="font-size:48px;display:block;margin-bottom:10px;color:#ddd;"></i>Belum ada label yang di-generate. Silakan isi form di atas dan klik "Generate Label".</div>');
            $('#btnSimpanWrapper').hide();
            return;
        }
        var html = '<div class="table-responsive"><table class="table table-bordered table-striped"><thead><tr><th style="width:30px;">#</th><th>ID Dus</th><th>No. Dus</th><th>Qty/Dus</th><th>Keterangan</th><th style="width:80px;">Aksi</th></tr></thead><tbody>';
        $.each(generatedLabels, function (i, lbl) {
            html += '<tr>';
            html += '<td>' + (i + 1) + '</td>';
            html += '<td><strong>' + lbl.box_code + '</strong></td>';
            html += '<td>' + lbl.box_number + '</td>';
            html += '<td><input type="number" class="form-control input-sm lbl-qty" data-index="' + i + '" value="' + lbl.total_units + '" min="1"></td>';
            html += '<td><input type="text" class="form-control input-sm lbl-remarks" data-index="' + i + '" value="' + (lbl.remarks || '') + '" placeholder="Opsional"></td>';
            html += '<td><button type="button" class="btn btn-danger btn-xs btn-remove-label" data-index="' + i + '"><i class="fa fa-trash"></i></button></td>';
            html += '</tr>';
        });
        html += '</tbody></table></div>';
        container.html(html);
        $('#btnSimpanWrapper').show();
    }

    $(document).on('input', '.lbl-remarks', function () {
        var idx = parseInt($(this).data('index'));
        if (generatedLabels[idx]) {
            generatedLabels[idx].remarks = $(this).val();
        }
    });

    $(document).on('input', '.lbl-qty', function () {
        var idx = parseInt($(this).data('index'));
        if (generatedLabels[idx]) {
            generatedLabels[idx].total_units = parseFloat($(this).val()) || 0;
        }
    });

    $(document).on('click', '.btn-remove-label', function () {
        var idx = parseInt($(this).data('index'));
        generatedLabels.splice(idx, 1);
        renderGenerated();
    });

    $('#btnSimpanLabel').on('click', function () {
        if (generatedLabels.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Perhatian!', text: 'Tidak ada label untuk disimpan.' });
            return;
        }
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: '{{ route("ppic.sekunder.box.save", $item->id) }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                labels: JSON.stringify(generatedLabels)
            },
            dataType: 'json',
            success: function (res) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Label berhasil disimpan.', showConfirmButton: false, timer: 1500 });
                setTimeout(function () { location.reload(); }, 1500);
            },
            error: function (xhr) {
                var msg = 'Gagal menyimpan label.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                else if (xhr.responseJSON && xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg, confirmButtonText: 'OK' });
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Label');
            }
        });
    });

    // — Edit existing labels — //
    $(document).on('click', '.btn-edit-box', function () {
        var tr = $(this).closest('tr');
        tr.find('.view-mode').hide();
        tr.find('.edit-mode').show();
        tr.find('.btn-edit-box').hide();
        tr.find('.btn-save-box, .btn-cancel-box').show();
    });

    $(document).on('click', '.btn-cancel-box', function () {
        var tr = $(this).closest('tr');
        tr.find('.edit-qty').val(tr.data('qty'));
        tr.find('.edit-remarks').val(tr.data('remarks'));
        tr.find('.view-mode').show();
        tr.find('.edit-mode').hide();
        tr.find('.btn-edit-box').show();
        tr.find('.btn-save-box, .btn-cancel-box').hide();
    });

    $(document).on('click', '.btn-save-box', function () {
        var btn = $(this);
        var tr = btn.closest('tr');
        var boxId = tr.data('box-id');
        var totalUnits = parseFloat(tr.find('.edit-qty').val()) || 0;
        var remarks = tr.find('.edit-remarks').val();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
        $.ajax({
            url: '{{ route("ppic.sekunder.box.update-qty", [$item->id, "__BOX__"]) }}'.replace('__BOX__', boxId),
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                total_units: totalUnits,
                remarks: remarks
            },
            dataType: 'json',
            success: function (res) {
                tr.data('qty', totalUnits);
                tr.data('remarks', remarks);
                tr.find('.view-mode').first().text(Number(totalUnits).toLocaleString('id-ID'));
                tr.find('.view-mode').last().text(remarks || '-');
                tr.find('.view-mode').show();
                tr.find('.edit-mode').hide();
                tr.find('.btn-edit-box').show();
                tr.find('.btn-save-box, .btn-cancel-box').hide();
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Label dus berhasil diupdate.', showConfirmButton: false, timer: 1500 });
            },
            error: function (xhr) {
                var msg = 'Gagal mengupdate label dus.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                else if (xhr.responseJSON && xhr.responseJSON.errors) msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg, confirmButtonText: 'OK' });
            },
            complete: function () {
                btn.prop('disabled', false).html('<i class="fa fa-save"></i>');
            }
        });
    });
});
</script>
@endpush
@endsection
