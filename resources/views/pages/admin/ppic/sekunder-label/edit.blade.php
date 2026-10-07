@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading" style="display:flex;justify-content:space-between;align-items:center;">
                <h4 class="panel-title" style="margin:0;"><i class="fa fa-edit"></i> Edit Label — Batch {{ $item->batch_no }}</h4>
                <div>
                    <a href="{{ route('ppic.sekunder-label.show', $item->id) }}" class="btn btn-sm btn-white"><i class="fa fa-eye"></i> Detail</a>
                    <a href="{{ route('ppic.sekunder-label.index') }}" class="btn btn-sm btn-white"><i class="fa fa-arrow-left"></i> List</a>
                </div>
            </div>
            <div class="panel-body">
                @php
                    $prod = $item->production;
                    $namaProduk = trim(($prod?->product?->brand?->brand_name ?? '') . ' ' . ($prod?->product?->name ?? '-'));
                @endphp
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
                        <td>Sisa label: <strong>{{ number_format($stats['remaining_label'], 0, ',', '.') }}</strong> pcs | Sisa kirim: <strong>{{ number_format($stats['sisa_kirim'], 0, ',', '.') }}</strong> pcs</td>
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
                    <button type="submit" class="btn btn-sm btn-success"><i class="fa fa-save"></i> Simpan Perubahan</button>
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
                                    <th style="width:160px;">Qty / Dus</th>
                                    <th>Status Gudang</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($boxes as $b)
                                <tr>
                                    <td><strong>{{ $b->id_dus }}</strong></td>
                                    <td>{{ $b->no_dus }}</td>
                                    <td>
                                        @if($b->status_gudang === 'draft')
                                        <input type="hidden" name="boxes[{{ $b->id }}][id]" value="{{ $b->id }}">
                                        <input type="number" name="boxes[{{ $b->id }}][qty_dus]" class="form-control input-sm" value="{{ (float) $b->qty_dus }}" min="1" step="0.01">
                                        @else
                                        {{ number_format((float) $b->qty_dus, 0, ',', '.') }} pcs
                                        @endif
                                    </td>
                                    <td>
                                        @if($b->status_gudang === 'draft')<span class="label label-default">Draft (bisa diubah)</span>
                                        @else<span class="label label-primary">{{ $b->status_gudang }} (dikunci)</span>@endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p style="margin:8px 0 0;font-size:12px;color:#888;">Dus yang sudah dikirim ke gudang dikunci dan tidak bisa diubah qty-nya. Penambahan qty lewat panel "Tambah Qty" di atas akan melanjutkan nomor dus (tidak mengulang dari 1).</p>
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
        if (info.jumlah < 1) { Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Qty tambahan minimal 1 dus.' }); return; }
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
        if (!generated.length) { w.html('<div class="text-center text-muted" style="padding:15px;">Belum ada label tambahan di-generate.</div>'); $('#btnSimpan').hide(); return; }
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
});
</script>
@endpush
