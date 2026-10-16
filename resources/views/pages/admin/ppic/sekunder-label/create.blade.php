@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h4 class="panel-title" style="margin:0;"><i class="fa fa-plus"></i> Buat Label — Input No Batch</h4>
                <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-sm btn-white"><i class="fa fa-arrow-left"></i> Kembali ke List</a>
            </div>
            <div class="panel-body">
                <form method="GET" action="{{ route('ppic.sekunder-label.create') }}" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <div class="form-group" style="flex:1;min-width:260px;">
                        <input type="text" name="batch_no" id="batch_no" class="form-control" style="width:100%;" placeholder="Ketik / scan no batch, mis. 1026 004" value="{{ $batchNo }}" list="batch-list" autocomplete="off">
                        <datalist id="batch-list"></datalist>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Tampilkan</button>
                </form>
                <p style="margin:8px 0 0;font-size:12px;color:#888;">Data produk & label terisi otomatis dari no batch. Contoh: batch <strong>1026 004</strong> qty 200, per dus 100 → generate 2 label dus.</p>
                @if($batchNo !== '' && !$item)
                <div class="alert alert-danger" style="margin-top:12px;margin-bottom:0;"><i class="fa fa-times"></i> Batch '{{ $batchNo }}' tidak ditemukan di data produksi.</div>
                @endif
            </div>
        </div>

        @if($item)
        @php
            $prod = $item->production;
            $brandProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
            $nextNo = $boxes->count() > 0 ? ((int) $boxes->max('no_dus') + 1) : 1;
            $idDusPrefix = preg_replace('/[^A-Za-z0-9]/', '', $item->batch_no ?? '');
            $nettoVal = $prod?->netto;
            $nettoFmt = ($nettoVal === null || $nettoVal === '') ? '-' : (((float) $nettoVal == (int) (float) $nettoVal) ? number_format((float) $nettoVal, 0, ',', '.') : rtrim(rtrim(number_format((float) $nettoVal, 3, ',', '.'), '0'), ','));
        @endphp
        <div class="panel panel-info">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Data Label Terisi Otomatis</h4></div>
            <div class="panel-body">
                <table class="table table-bordered" style="margin-bottom:0;">
                    <tr>
                        <th style="width:20%;">Produk</th>
                        <td style="width:30%;"><strong>{{ $brandProduk }}</strong></td>
                        <th style="width:20%;">No. Batch</th>
                        <td style="width:30%;"><strong>{{ $item->batch_no }}</strong></td>
                    </tr>
                    <tr>
                        <th>Netto / Expired</th>
                        <td>{{ $nettoFmt }}{{ $prod?->uom?->symbol ?? '' }} / {{ $item->expired_date ? date('my', strtotime($item->expired_date)) : '-' }}</td>
                        <th>Status Sekunder</th>
                        <td>{{ $sekunder?->status ?? 'belum mulai' }} &nbsp;|&nbsp; Qty Dikerjakan: <strong>{{ number_format($sekunder?->qty_dikerjakan ?? 0, 0, ',', '.') }}</strong> pcs</td>
                    </tr>
                    <tr>
                        <th>Label Sudah Ada</th>
                        <td>{{ $stats['labeled_dus'] }} dus ({{ number_format($stats['labeled_qty'], 0, ',', '.') }} pcs) — label baru melanjutkan no dus {{ $nextNo }}</td>
                        <th>Sisa</th>
                        <td>Sisa label: <strong>{{ number_format($stats['remaining_label'], 0, ',', '.') }}</strong> pcs</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="panel panel-warning">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-tags"></i> Generate Label Dus</h4></div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Total Qty Dilabel (pcs)</label>
                            <input type="number" id="qty_label" class="form-control" value="{{ (int) $stats['remaining_label'] }}" min="0">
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
                        <button type="button" class="btn btn-success" id="btnSimpan" style="display:none;"><i class="fa fa-save"></i> Simpan Label</button>
                    </div>
                </div>
                <div id="generatedWrap" style="margin-top:10px;">
                    <div class="text-center text-muted" style="padding:15px;">Belum ada label di-generate.</div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var itemId = {{ $item?->id ?? 'null' }};
    var nextNo = {{ isset($nextNo) ? (int) $nextNo : 1 }};
    var idDusPrefix = '{{ isset($idDusPrefix) ? $idDusPrefix : '' }}';
    var generated = [];

    var batchUrl = '{{ route('ppic.sekunder-label.batches') }}';
    $('#batch_no').on('input', function () {
        var q = $(this).val();
        if (!q || q.length < 2) return;
        $.get(batchUrl, { q: q }, function (res) {
            var dl = $('#batch-list');
            dl.empty();
            $.each(res || [], function (i, b) { dl.append($('<option>').val(b)); });
        });
    });

    function hitungDus() {
        var qty = parseFloat($('#qty_label').val()) || 0;
        var perDus = parseInt($('#qty_per_dus').val()) || 1;
        var hasil = Math.floor(qty / perDus);
        if (qty - hasil * perDus > 0) hasil++;
        $('#dus_dihasilkan').val(hasil);
        return { qty: qty, perDus: perDus, jumlah: hasil, sisa: qty - Math.floor(qty / perDus) * perDus };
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
        if (info.jumlah < 1) { Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Dus yang dihasilkan minimal 1.' }); return; }
        generated = [];
        for (var i = 0; i < info.jumlah; i++) {
            var no = nextNo + i;
            var qty = (i === info.jumlah - 1 && info.sisa > 0) ? info.sisa : info.perDus;
            generated.push({ no_dus: no, id_dus: makeIdDus(no), qty_dus: qty, keterangan: '' });
        }
        renderGenerated();
    });

    function renderGenerated() {
        var w = $('#generatedWrap');
        if (!generated.length) { w.html('<div class="text-center text-muted" style="padding:15px;">Belum ada label di-generate.</div>'); $('#btnSimpan').hide(); return; }
        var html = '<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>#</th><th>ID Dus</th><th>No. Dus</th><th>Qty</th><th></th></tr></thead><tbody>';
        $.each(generated, function (i, g) {
            html += '<tr><td>' + (i + 1) + '</td><td><strong>' + g.id_dus + '</strong></td><td>' + g.no_dus + '</td>'
                + '<td><input type="number" class="form-control input-sm g-qty" data-i="' + i + '" value="' + g.qty_dus + '" min="1"></td>'
                + '<td><button class="btn btn-danger btn-xs g-del" data-i="' + i + '"><i class="fa fa-trash"></i></button></td></tr>';
        });
        w.html(html + '</tbody></table></div>');
        $('#btnSimpan').show();
    }

    $(document).on('input', '.g-qty', function () {
        var i = parseInt($(this).data('i'));
        if (generated[i]) generated[i].qty_dus = parseFloat($(this).val()) || 0;
    });
    $(document).on('click', '.g-del', function () { generated.splice(parseInt($(this).data('i')), 1); renderGenerated(); });

    $('#btnSimpan').on('click', function () {
        if (!generated.length || !itemId) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $.ajax({
            url: '{{ route('ppic.sekunder-label.save') }}',
            method: 'POST',
            data: { _token: '{{ csrf_token() }}', item_id: itemId, qty_label: $('#qty_label').val(), qty_per_dus: $('#qty_per_dus').val(), labels: JSON.stringify(generated) },
            success: function (res) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, showConfirmButton: false, timer: 1500 });
                setTimeout(function () { window.location = '{{ route('ppic.sekunder-label.index') }}'; }, 1500);
            },
            error: function (xhr) { Swal.fire({ icon: 'error', title: 'Gagal', html: (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan label.' }); },
            complete: function () { btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Label'); }
        });
    });
});
</script>
@endpush
