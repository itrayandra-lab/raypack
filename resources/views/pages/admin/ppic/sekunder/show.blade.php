@extends('layouts.admin.app')
@section('title', $page)
@section('back-url', route('ppic.sekunder.index'))
@section('content')
@php
    $prod = $item->production;
    $filling = $item->filling;
    $uomSymbol = $prod?->uom?->symbol ?? 'gr';
    $nettoLabel = $prod?->netto ?? 0;

    $statusLabels = [
        'draft'  => ['label' => 'Draft',   'class' => 'label-default'],
        'pending'=> ['label' => 'Ditunda', 'class' => 'label-info'],
        'proses' => ['label' => 'Diproses','class' => 'label-warning'],
        'selesai'=> ['label' => 'Selesai', 'class' => 'label-success'],
    ];
    $sl = $statusLabels[$sekunder->status] ?? $statusLabels['draft'];
    $canEdit = auth()->user()->can('ppic.produksi.update');

    $workSeconds = $totalPendingTime + $elapsedSeconds;
    $durasi = '';
    if ($workSeconds > 0) {
        $jam = intdiv($workSeconds, 3600);
        $menit = intdiv($workSeconds % 3600, 60);
        $durasi = ($jam > 0 ? $jam . ' jam ' : '') . $menit . ' menit';
    }

    $totalHandoverQty = $filling ? $filling->handovers->sum('qty') : 0;
    $totalDiterima = $filling ? $filling->handovers->where('status', 'diterima')->sum('qty') : 0;

    $jenisDusOptions = ['Master Dus Besar', 'Master Dus Kecil'];
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-info">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-info-circle"></i> Info Produk</h4></div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr><th style="width:160px;">No. Batch</th><td><strong>{{ $item->batch_no ?? '-' }}</strong></td></tr>
                    <tr><th>Produk</th><td>{{ $prod?->product?->brand?->brand_name ?? '' }} {{ $prod?->product?->name ?? '-' }}</td></tr>
                    <tr><th>Netto</th><td>{{ $fmt($nettoLabel) }} {{ $uomSymbol }}</td></tr>
                    <tr><th>No. Produksi</th><td>{{ $prod?->production_no ?? '-' }}</td></tr>
                    <tr><th>Status Filling</th><td>{{ $filling?->status ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="panel panel-info">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-clock-o"></i> Waktu Pengerjaan</h4></div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr><th style="width:160px;">Status Produksi</th><td><span class="label {{ $sl['class'] }}" style="font-size:12px;">{{ $sl['label'] }}</span></td></tr>
                    <tr><th>Tanggal Mulai</th><td>{{ $sekunder->tanggal_mulai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_mulai)) : '-' }}</td></tr>
                    <tr><th>Tanggal Selesai</th><td>{{ $sekunder->tanggal_selesai ? date('d/m/Y H:i', strtotime($sekunder->tanggal_selesai)) : '-' }}</td></tr>
                    <tr><th>Durasi</th><td>{{ $durasi ?: '-' }}</td></tr>
                    <tr><th>Operator Sistem</th><td>{{ $sekunder->creator?->name ?? '-' }}</td></tr>
                    <tr><th>Operator Produksi</th><td>{{ $sekunder->operator ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

@if($filling && $filling->handovers->count())
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-success">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-inbox"></i> Penerimaan Barang / Box dari Filling</h4></div>
            <div class="panel-body">
                <div class="row" style="margin-bottom:15px;">
                    <div class="col-sm-4">
                        <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                            <div style="font-size:24px;font-weight:bold;color:#337ab7;">{{ number_format($totalHandoverQty, 0, ',', '.') }}</div>
                            <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Total Diserahkan (pcs)</div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                            <div style="font-size:24px;font-weight:bold;color:#f0ad4e;">{{ number_format($totalHandoverQty - $totalDiterima, 0, ',', '.') }}</div>
                            <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Menunggu Diterima (pcs)</div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div style="padding:12px;border:1px solid #ddd;border-radius:4px;text-align:center;background:#f9f9f9;">
                            <div style="font-size:24px;font-weight:bold;color:#5cb85c;">{{ number_format($totalDiterima, 0, ',', '.') }}</div>
                            <div style="font-size:11px;color:#999;text-transform:uppercase;letter-spacing:0.5px;">Diterima (pcs)</div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ $filling->metode_transfer === 'box' ? 'Box' : 'Jam' }}</th>
                                <th>Qty (pcs)</th>
                                <th>Status</th>
                                <th>Dari</th>
                                @if($canEdit)
                                <th style="width:80px;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filling->handovers as $ho)
                            <tr>
                                <td><strong>{{ $filling->metode_transfer === 'box' ? ($ho->box_no ?? '-') : ($ho->jam_kirim ? date('H:i', strtotime($ho->jam_kirim)) : '-') }}</strong></td>
                                <td>{{ number_format($ho->qty, 0, ',', '.') }}</td>
                                <td>
                                    @if($ho->status === 'menunggu_sekunder')
                                        <span class="label label-warning">Menunggu</span>
                                    @else
                                        <span class="label label-success">Diterima</span>
                                    @endif
                                </td>
                                <td>{{ $ho->creator?->name ?? '-' }}</td>
                                @if($canEdit)
                                <td>
                                    <button type="button" class="btn btn-xs btn-terima-handover {{ $ho->status === 'diterima' ? 'btn-default' : 'btn-success' }}"
                                            data-handover-id="{{ $ho->id }}"
                                            data-status="{{ $ho->status }}"
                                            data-url="{{ route('ppic.filling.handover.terima', [$item->id, $ho->id]) }}">
                                        <i class="fa {{ $ho->status === 'diterima' ? 'fa-check' : 'fa-check-circle-o' }}"></i>
                                        {{ $ho->status === 'diterima' ? 'Diterima' : 'Terima' }}
                                    </button>
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr><td colspan="{{ $canEdit ? 5 : 4 }}" class="text-center text-muted">Belum ada data penyerahan</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-tasks"></i> Data Pengerjaan Sekunder</h4></div>
            <div class="panel-body">
                <form id="form-sekunder" method="POST" action="{{ route('ppic.sekunder.update', $item->id) }}">
                    @csrf
                    <input type="hidden" name="action_type" id="action_type" value="save">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Jenis Dus</label>
                                @if($canEdit && $sekunder->status !== 'pending')
                                <select name="jenis_dus" class="form-control">
                                    <option value="">- Pilih -</option>
                                    @foreach($jenisDusOptions as $opt)
                                    <option value="{{ $opt }}" {{ $sekunder->jenis_dus === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                                @else
                                <input type="text" class="form-control" value="{{ $sekunder->jenis_dus ?? '-' }}" readonly>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty/Dus</label>
                                <input type="number" name="qty_per_dus" class="form-control" value="{{ $sekunder->qty_per_dus }}" min="0" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Operator</label>
                                <input type="text" name="operator" class="form-control" value="{{ $sekunder->operator }}" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Qty Dikerjakan (pcs)</label>
                                <input type="number" name="qty_dikerjakan" class="form-control" value="{{ $sekunder->qty_dikerjakan }}" min="0" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Produk Packing (Dus)</label>
                                <input type="text" name="qty_produk_packing" class="form-control" value="{{ $sekunder->qty_produk_packing }}" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Sample PerTinggal</label>
                                <input type="text" name="sample_pertinggal" class="form-control" value="{{ $sekunder->sample_pertinggal }}" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="2" {{ $canEdit && $sekunder->status !== 'pending' ? '' : 'readonly' }}>{{ $sekunder->keterangan }}</textarea>
                            </div>
                        </div>
                    </div>
                </form>
                    <div style="margin-top:15px;">
                        @if($canEdit && $sekunder->status === 'draft')
                            <form method="POST" action="{{ route('ppic.sekunder.mulai', $item->id) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-primary"><i class="fa fa-play"></i> Mulai Proses</button>
                            </form>
                        @elseif($canEdit && $sekunder->status === 'proses')
                            <button type="submit" class="btn btn-primary" data-action="save"><i class="fa fa-save"></i> Simpan Data</button>
                            <button type="button" class="btn btn-warning" data-action="pending"><i class="fa fa-pause"></i> Tunda</button>
                            <button type="button" class="btn btn-success" data-action="selesai"><i class="fa fa-check"></i> Selesaikan</button>
                        @elseif($canEdit && $sekunder->status === 'pending')
                            <form method="POST" action="{{ route('ppic.sekunder.lanjut-proses', $item->id) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-success"><i class="fa fa-play"></i> Lanjutkan Proses</button>
                            </form>
                        @elseif($canEdit && $sekunder->status === 'selesai')
                            <button type="submit" class="btn btn-primary" data-action="save"><i class="fa fa-save"></i> Simpan Data</button>
                        @endif
                    </div>
            </div>
        </div>
    </div>
</div>

@if($sekunder && $sekunder->boxes->count())
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-cubes"></i> Label Dus</h4></div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:30px;">#</th>
                                <th>ID Dus</th>
                                <th>No. Batch</th>
                                <th>Produk</th>
                                <th>Qty/Dus</th>
                                <th>No. Dus</th>
                                <th>Status QC</th>
                                <th>Status Gudang</th>
                                <th>Dibuat Oleh</th>
                                @if($canEdit)
                                <th style="width:50px;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sekunder->boxes->sortBy('no_dus') as $i => $box)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td><strong>{{ $box->id_dus }}</strong></td>
                                <td>{{ $box->no_batch }}</td>
                                <td>{{ $box->nama_produk }}</td>
                                <td>
                                    @if($canEdit)
                                    <input type="number" class="form-control input-sm edit-qty-dus" data-box-id="{{ $box->id }}" data-url="{{ route('ppic.sekunder.box.update-qty', [$item->id, $box->id]) }}" value="{{ (float) $box->qty_dus }}" min="0" step="0.01">
                                    @else
                                    {{ $fmt($box->qty_dus) }}
                                    @endif
                                </td>
                                <td>{{ $box->no_dus }}</td>
                                <td>
                                    @if($box->status_qc === 'check_qc')
                                        <span class="label label-warning">Check QC</span>
                                    @elseif($box->status_qc === 'qc_pass')
                                        <span class="label label-success">QC Pass</span>
                                    @else
                                        <span class="label label-danger">QC Fail</span>
                                    @endif
                                </td>
                                <td>
                                    @if($box->status_gudang === 'draft')
                                        <span class="label label-default">Draft</span>
                                    @else
                                        <span class="label label-info">Dikirim</span>
                                    @endif
                                </td>
                                <td>{{ $box->creator?->name ?? '-' }}</td>
                                @if($canEdit)
                                <td>
                                    <button type="button" class="btn btn-danger btn-xs btn-delete-box" data-url="{{ route('ppic.sekunder.box.destroy', [$item->id, $box->id]) }}">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if($sekunder->activities && $sekunder->activities->count())
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading"><h4 class="panel-title"><i class="fa fa-history"></i> Riwayat Aktivitas</h4></div>
            <div class="panel-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th style="width:30px;">#</th>
                            <th>Aktivitas</th>
                            <th>Catatan</th>
                            <th>Waktu</th>
                            <th>Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sekunder->activities->sortBy('started_at') as $i => $act)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                @if($act->activity === 'START')
                                    <span class="label label-primary">Mulai</span>
                                @elseif($act->activity === 'PENDING')
                                    <span class="label label-warning">Ditunda</span>
                                @elseif($act->activity === 'RESUME')
                                    <span class="label label-info">Lanjut</span>
                                @elseif($act->activity === 'FINISH')
                                    <span class="label label-success">Selesai</span>
                                @else
                                    <span class="label label-default">{{ $act->activity }}</span>
                                @endif
                            </td>
                            <td>{{ $act->note ?? '-' }}</td>
                            <td>{{ $act->started_at ? date('d/m/Y H:i', strtotime($act->started_at)) : '-' }}</td>
                            <td>{{ $act->creator?->name ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
$(function () {
    let actionUrls = {
        save: '{{ route('ppic.sekunder.update', $item->id) }}',
        pending: '{{ route('ppic.sekunder.pending', $item->id) }}',
        selesai: '{{ route('ppic.sekunder.selesai', $item->id) }}',
    };

    $('[data-action]').on('click', function () {
        let action = $(this).data('action');
        let btn = $(this);
        let form = $('#form-sekunder');

        if (action === 'pending') {
            Swal.fire({
                title: 'Tunda Proses Sekunder?',
                input: 'text',
                inputPlaceholder: 'Alasan ditunda (opsional)',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tunda',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#f0ad4e',
                preConfirm: function (note) {
                    return new Promise(function (resolve) {
                        submitAction(action, btn, form, note);
                        resolve();
                    });
                },
                allowOutsideClick: false
            });
            return;
        }

        if (action === 'selesai' && !confirm('Selesaikan proses sekunder?')) return;

        submitAction(action, btn, form);
    });

    function submitAction(action, btn, form, note) {
        $('#action_type').val(action);
        let data = form.serialize();
        if (note !== undefined) {
            data += '&note=' + encodeURIComponent(note);
        }
        let originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + btn.text().trim());

        $.ajax({
            url: actionUrls[action],
            method: 'POST',
            data: data,
            success: function (res) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Berhasil.', showConfirmButton: false, timer: 1500 });
                btn.prop('disabled', false).html(originalHtml);
                if (action === 'selesai' || action === 'pending') {
                    setTimeout(function () { location.reload(); }, 1500);
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(originalHtml);
                let msg = 'Terjadi kesalahan.';
                if (xhr.responseJSON?.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                } else if (xhr.responseJSON?.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Gagal!', html: msg, confirmButtonText: 'OK' });
            }
        });
    }

    $('.btn-terima-handover').on('click', function () {
        let btn = $(this);
        let url = btn.data('url');
        let row = btn.closest('tr');
        let currentStatus = btn.data('status');
        let newStatus = currentStatus === 'diterima' ? 'menunggu_sekunder' : 'diterima';

        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        $.ajax({
            url: url,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: newStatus
            },
            success: function (res) {
                if (res.success) {
                    btn.data('status', newStatus);
                    if (newStatus === 'diterima') {
                        row.find('td').eq(2).html('<span class="label label-success">Diterima</span>');
                        btn.removeClass('btn-success').addClass('btn-default')
                            .html('<i class="fa fa-check"></i> Diterima');
                    } else {
                        row.find('td').eq(2).html('<span class="label label-warning">Menunggu</span>');
                        btn.removeClass('btn-default').addClass('btn-success')
                            .html('<i class="fa fa-check-circle-o"></i> Terima');
                    }
                    btn.prop('disabled', false);
                    updateSummary();
                }
            },
            error: function () {
                alert('Gagal mengubah status penerimaan.');
                btn.prop('disabled', false).html(currentStatus === 'diterima'
                    ? '<i class="fa fa-check"></i> Diterima'
                    : '<i class="fa fa-check-circle-o"></i> Terima');
            }
        });
    });

    function updateSummary() {
        let $summaryRow = $('.panel-success .panel-body > .row:first');
        let total = 0, diterima = 0;
        $('.table-responsive table tbody tr').each(function () {
            let qtyText = $(this).find('td').eq(1).text().replace(/\./g, '');
            let qty = parseInt(qtyText) || 0;
            total += qty;
            if ($(this).find('td').eq(2).find('.label-success').length) {
                diterima += qty;
            }
        });
        let menunggu = total - diterima;

        $summaryRow.find('> .col-sm-4').eq(0).find('div:first > div:first')
            .text(total.toLocaleString('id-ID'));
        $summaryRow.find('> .col-sm-4').eq(1).find('div:first > div:first')
            .text(menunggu.toLocaleString('id-ID'));
        $summaryRow.find('> .col-sm-4').eq(2).find('div:first > div:first')
            .text(diterima.toLocaleString('id-ID'));
    }

    $(document).on('change', '.edit-qty-dus', function () {
        let input = $(this);
        let url = input.data('url');
        let qtyDus = parseFloat(input.val()) || 0;
        $.ajax({
            url: url,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                qty_dus: qtyDus
            },
            dataType: 'json',
            success: function (res) {
                input.removeClass('has-error').addClass('has-success');
                setTimeout(function () { input.removeClass('has-success'); }, 2000);
            },
            error: function () {
                input.addClass('has-error');
                Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Gagal mengupdate qty dus.', confirmButtonText: 'OK' });
            }
        });
    });

    $(document).on('click', '.btn-delete-box', function () {
        let btn = $(this);
        let url = btn.data('url');
        Swal.fire({
            title: 'Hapus Label Dus?',
            text: 'Data label dus akan dihapus secara permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
                $.ajax({
                    url: url,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function (res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message || 'Label dus berhasil dihapus.', showConfirmButton: false, timer: 1500 });
                        setTimeout(function () { location.reload(); }, 1500);
                    },
                    error: function () {
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Gagal menghapus label dus.', confirmButtonText: 'OK' });
                        btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
                    }
                });
            }
        });
    });
});
</script>
@endpush
@endsection
