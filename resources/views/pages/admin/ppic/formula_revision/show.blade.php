@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">

        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">

                <a href="{{ route('ppic.formula-revision.index') }}" class="btn btn-default btn-sm" style="margin-bottom:10px;">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>

                {{-- Header Info --}}
                <div class="row" style="margin-bottom:16px;">
                    <div class="col-md-8">
                        <table class="table table-bordered" style="margin-bottom:0;">
                            <tr>
                                <th style="width:25%;">Status</th>
                                <td>
                                    <span class="label label-{{ $revision->status_color }}" style="font-size:14px;padding:6px 12px;">
                                        <i class="fa fa-{{ $revision->status === 'pending' ? 'clock-o' : ($revision->status === 'in_progress' ? 'refresh' : ($revision->status === 'selesai' ? 'check' : 'times')) }}"></i>
                                        {{ $revision->status_label }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Tanggal Pengajuan</th>
                                <td>{{ $revision->created_at->translatedFormat('j F Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Pengaju</th>
                                <td><i class="fa fa-user"></i> {{ $revision->requester->name ?? '-' }}</td>
                            </tr>
                            @if ($revision->processor)
                            <tr>
                                <th>Diproses Oleh</th>
                                <td><i class="fa fa-user"></i> {{ $revision->processor->name ?? '-' }}
                                    @if ($revision->processed_at)
                                        <small class="text-muted">({{ $revision->processed_at->translatedFormat('j F Y H:i') }})</small>
                                    @endif
                                </td>
                            </tr>
                            @endif
                            <tr>
                                <th>PO</th>
                                <td>
                                    <a href="{{ route('ppic.material-check.show', $revision->check_id) }}" target="_blank">
                                        {{ $revision->check->purchaseOrder->po_number ?? '-' }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <th>Formulasi Awal</th>
                                <td>
                                    @if ($revision->formula)
                                        <a href="{{ route('formulas.show', $revision->formula_id) }}" target="_blank">
                                            {{ $revision->formula->formula_no }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Produk</th>
                                <td>
                                    @php
                                        $poItem = $revision->check->poItem;
                                        $brand = $poItem && $poItem->product && $poItem->product->brand ? $poItem->product->brand->brand_name : null;
                                        $product = $poItem && $poItem->product ? $poItem->product->name : '-';
                                    @endphp
                                    {{ $brand ? $brand . ' ' . $product : $product }}
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <div class="panel panel-default" style="margin-bottom:0;border-left:4px solid {{ $revision->status === 'pending' ? '#f39c12' : ($revision->status === 'in_progress' ? '#3498db' : ($revision->status === 'selesai' ? '#27ae60' : '#e74c3c')) }};">
                            <div class="panel-heading" style="background:#fff;">
                                <h3 class="panel-title" style="font-size:13px;color:#333;"><i class="fa fa-info-circle"></i> Ringkasan</h3>
                            </div>
                            <div class="panel-body text-center">
                                <div style="font-size:28px;font-weight:700;color:{{ $revision->status === 'pending' ? '#f39c12' : ($revision->status === 'in_progress' ? '#3498db' : ($revision->status === 'selesai' ? '#27ae60' : '#e74c3c')) }};">
                                    {{ $revision->items->count() }}
                                </div>
                                <div style="font-size:12px;color:#888;">Total Perubahan</div>
                                <hr style="margin:8px 0;">
                                <div style="font-size:11px;">
                                    @php
                                        $replaceCount = $revision->items->where('type', 'replace')->count();
                                        $addCount = $revision->items->where('type', 'add')->count();
                                    @endphp
                                    <span class="label label-warning">{{ $replaceCount }} Ganti</span>
                                    <span class="label label-info">{{ $addCount }} Tambah</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Alasan --}}
                <div class="panel panel-default" style="margin-bottom:16px;">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-comment"></i> Alasan Revisi</h3>
                    </div>
                    <div class="panel-body">
                        <p style="font-size:13px;margin:0;">{{ $revision->alasan }}</p>
                    </div>
                </div>

                {{-- Catatan R&D --}}
                @if ($revision->rnd_note)
                <div class="panel panel-default" style="margin-bottom:16px;border-left:4px solid {{ $revision->status === 'ditolak' ? '#e74c3c' : '#3498db' }};">
                    <div class="panel-heading" style="background:#fff;color:{{ $revision->status === 'ditolak' ? '#e74c3c' : '#3498db' }};">
                        <h3 class="panel-title">
                            <i class="fa fa-commenting"></i>
                            {{ $revision->status === 'ditolak' ? 'Alasan Penolakan' : 'Catatan R&D' }}
                        </h3>
                    </div>
                    <div class="panel-body">
                        <p style="font-size:13px;margin:0;">{{ $revision->rnd_note }}</p>
                    </div>
                </div>
                @endif

                {{-- Formula Baru --}}
                @if ($revision->newFormula)
                <div class="panel panel-success" style="margin-bottom:16px;">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-check"></i> Formula Baru (Hasil Trial)</h3>
                    </div>
                    <div class="panel-body">
                        <a href="{{ route('formulas.show', $revision->new_formula_id) }}" target="_blank" class="btn btn-success btn-sm">
                            <i class="fa fa-external-link"></i> {{ $revision->newFormula->formula_no }} — {{ $revision->newFormula->product_name ?? '' }}
                        </a>
                    </div>
                </div>
                @endif

                {{-- Daftar Perubahan --}}
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-list"></i> Daftar Perubahan Bahan Baku</h3>
                    </div>
                    <div class="panel-body" style="padding:0;">
                        <table class="table table-bordered" style="margin:0;">
                            <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th>Tipe</th>
                                    <th>Bahan Lama</th>
                                    <th>Bahan Baru</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($revision->items as $i => $item)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>
                                        <span class="label label-{{ $item->type_color }}">{{ $item->type_label }}</span>
                                    </td>
                                    <td>
                                        @if ($item->type === 'replace')
                                            <strong>{{ $item->oldIngredient->name ?? '-' }}</strong>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td><strong>{{ $item->newIngredient->name ?? '-' }}</strong></td>
                                    <td>
                                        @if ($item->alasan_item)
                                            <small class="text-muted">{{ $item->alasan_item }}</small>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Tidak ada perubahan</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Action Buttons (R&D) --}}
                @canany(['ppic.formula-revision.process', 'ppic.formula-revision.complete', 'ppic.formula-revision.reject'])
                <div style="margin-top:16px;padding-top:16px;border-top:1px solid #eee;">
                    <h4 style="margin-top:0;">Aksi</h4>
                    @if ($revision->status === 'pending')
                        <button type="button" class="btn btn-info btn-sm btn-proses" data-id="{{ $revision->id }}">
                            <i class="fa fa-flask"></i> Buat Trial Baru
                        </button>
                        <button type="button" class="btn btn-danger btn-sm btn-tolak-detail" data-id="{{ $revision->id }}">
                            <i class="fa fa-times"></i> Tolak
                        </button>
                    @elseif ($revision->status === 'in_progress')
                        <a href="{{ route('formulas.show', $revision->formula_id) }}" target="_blank" class="btn btn-warning btn-sm">
                            <i class="fa fa-external-link"></i> Buka Formulasi
                        </a>
                        <button type="button" class="btn btn-success btn-sm btn-selesai-detail" data-id="{{ $revision->id }}">
                            <i class="fa fa-check"></i> Selesai
                        </button>
                    @endif
                </div>
                @endcanany

            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single { height:34px; border:1px solid #ccc; border-radius:4px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px; }
    .select2-dropdown { z-index: 9999; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    // Buat Trial Baru via Swal
    $(document).on('click', '.btn-proses', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Buat Trial Baru?',
            text: 'Revisi ini akan diproses dan Anda akan diarahkan ke halaman formulasi untuk membuat trial baru.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#337ab7',
            confirmButtonText: '<i class="fa fa-flask"></i> Ya, Buat Trial',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("ppic.formula-revision.process", ":id") }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function (res) {
                        if (res.redirect) { window.location.href = res.redirect; }
                        else { Swal.fire('Berhasil', 'Revisi sedang diproses.', 'success').then(function () { location.reload(); }); }
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal memproses revisi.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    // Tolak via Swal
    $(document).on('click', '.btn-tolak-detail', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Tolak Pengajuan Revisi',
            html: '<textarea id="alasan-tolak" class="form-control" rows="3" placeholder="Jelaskan alasan penolakan..."></textarea>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: '<i class="fa fa-times"></i> Tolak',
            cancelButtonText: 'Batal',
            preConfirm: function () {
                const note = Swal.getPopup().querySelector('#alasan-tolak').value;
                if (!note || note.trim() === '') { Swal.showValidationMessage('Alasan penolakan wajib diisi'); return false; }
                if (note.length < 5) { Swal.showValidationMessage('Alasan minimal 5 karakter'); return false; }
                return note;
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("ppic.formula-revision.reject", ":id") }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', rnd_note: result.value },
                    success: function () {
                        Swal.fire('Ditolak', 'Pengajuan revisi ditolak.', 'success').then(function () {
                            location.reload();
                        });
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal menolak revisi.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    // Selesai via Swal
    $(document).on('click', '.btn-selesai-detail', function () {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Selesaikan Revisi Formulasi',
            html: '<div class="alert alert-info" style="font-size:12px;">Masukkan nomor formulasi baru (hasil trial) yang sudah di-release.</div>' +
                  '<div class="form-group"><label>Nomor Formula Baru <span class="text-danger">*</span></label>' +
                  '<input id="formula-no-input" class="form-control" placeholder="Cth: LCA/0286/002/290626" autofocus></div>' +
                  '<div class="form-group"><label>Catatan R&D</label><textarea id="catatan-selesai" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea></div>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#27ae60',
            confirmButtonText: '<i class="fa fa-check"></i> Cari & Konfirmasi',
            cancelButtonText: 'Batal',
            preConfirm: function () {
                const formulaNo = $('#formula-no-input').val().trim();
                if (!formulaNo) { Swal.showValidationMessage('Masukkan nomor formula baru'); return false; }
                return formulaNo;
            }
        }).then(function (result) {
            if (result.isConfirmed && result.value) {
                $.ajax({
                    url: '{{ route("ppic.formula-revision.complete", ":id") }}'.replace(':id', id),
                    type: 'POST',
                    data: { _token: '{{ csrf_token() }}', formula_no: result.value, rnd_note: $('#catatan-selesai').val() },
                    success: function () {
                        Swal.fire('Berhasil', 'Revisi formulasi selesai.', 'success').then(function () {
                            location.reload();
                        });
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal menyelesaikan revisi.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush