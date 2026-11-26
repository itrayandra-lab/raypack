@extends('layouts.admin.app')
@section('title', 'Proses QC Produk Jadi')

@push('styles')
<style>
.inspection-table thead th { background: #bfbfbf; vertical-align: middle; }
.inspection-table td { vertical-align: middle; }
.info-box { background:#f9f9f9; border:1px solid #ddd; border-radius:4px; padding:12px; margin-bottom:15px; }
.info-box .info-item { margin-bottom:6px; }
.info-box .info-item strong { display:inline-block; width:120px; color:#555; }
</style>
@endpush

@section('content')
<div class="row"><div class="col-md-12">
<div class="panel panel-primary">
    <div class="panel-heading"><h3 class="panel-title">Proses QC Produk Jadi - {{ $item->batch_no }}</h3></div>
    <div class="panel-body">
        <div class="info-box">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-item"><strong>No. Batch:</strong> {{ $item->batch_no }}</div>
                    <div class="info-item"><strong>Nama Produk:</strong> {{ $item->nama_produk }}</div>
                    <div class="info-item"><strong>Netto:</strong> {{ $item->netto_text }}</div>
                    <div class="info-item"><strong>No. Produksi:</strong> {{ $item->production_no ?? "-" }}</div>
                </div>
                <div class="col-md-6">
                    <div class="info-item"><strong>Qty Produksi:</strong> {{ $item->qty_text }}</div>
                    <div class="info-item"><strong>Tgl Produksi:</strong> {{ $item->production_fmt }}</div>
                    <div class="info-item"><strong>Expired:</strong> {{ $item->expired_fmt }}</div>
                    @php
                        $stLabel = ['diterima' => 'Release', 'ditolak' => 'Tolak', 'pending' => 'Karantina'][$inspection->status] ?? 'Check QC';
                        $stCls = ['Check QC' => 'warning', 'Karantina' => 'info', 'Release' => 'success', 'Tolak' => 'danger'][$stLabel];
                    @endphp
                    <div class="info-item"><strong>Status QC:</strong> <span class="label label-{{ $stCls }}">{{ $stLabel }}</span></div>
                </div>
            </div>
        </div>

        <form id="form-qc">
            @csrf
            <div class="row">
                <div class="col-md-3"><div class="form-group"><label>No. QC</label>
                    <input type="text" name="qc_no" class="form-control" value="{{ $qcNo }}" maxlength="50"></div></div>
                <div class="col-md-3"><div class="form-group"><label>Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="{{ old('tanggal', ($inspection->tanggal_c ?? now())->format('Y-m-d')) }}"></div></div>
                <div class="col-md-3"><div class="form-group"><label>Qty Sampling</label>
                    <div class="input-group">
                        <input type="number" name="qty_sampling" class="form-control" step="1" min="0" onwheel="this.blur()"
                               placeholder="Kosongkan jika tidak ada" value="{{ old('qty_sampling', $inspection->quantity_sample !== null ? (float) $inspection->quantity_sample + 0 : '') }}">
                        <span class="input-group-addon">pcs</span>
                    </div></div></div>
                <div class="col-md-3"><div class="form-group"><label>Status QC / Hasil Pemeriksaan <span class="text-danger">*</span></label>
                    @php $cur = ['diterima' => 'Release', 'ditolak' => 'Tolak', 'pending' => 'Karantina'][$inspection->status] ?? ''; @endphp
                    <select name="status" id="status" class="form-control" required>
                        <option value="">-- Pilih Status --</option>
                        <option value="Release" {{ $cur === 'Release' ? 'selected' : '' }}>Release (Lulus)</option>
                        <option value="Tolak" {{ $cur === 'Tolak' ? 'selected' : '' }}>Tolak</option>
                        <option value="Karantina" {{ $cur === 'Karantina' ? 'selected' : '' }}>Karantina (Pending)</option>
                    </select></div></div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered inspection-table">
                    <thead><tr><th style="width:50px" class="text-center">No.</th><th style="width:22%">Tes</th><th>Spesifikasi</th><th>Hasil</th><th style="width:160px">Status</th></tr></thead>
                    <tbody>
                    @foreach($testRows as $i => $row)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>{{ $row['tes'] }}</td>
                            <td><input type="text" name="tests[{{ $i }}][spesifikasi]" class="form-control" value="{{ $row['spesifikasi'] }}" maxlength="255"></td>
                            <td><input type="text" name="tests[{{ $i }}][hasil]" class="form-control" value="{{ $row['hasil'] }}" maxlength="255"></td>
                            <td>
                                <select name="tests[{{ $i }}][status]" class="form-control">
                                    <option value="">-</option>
                                    <option value="sesuai" {{ $row['status'] === 'sesuai' ? 'selected' : '' }}>Sesuai</option>
                                    <option value="tidak_sesuai" {{ $row['status'] === 'tidak_sesuai' ? 'selected' : '' }}>Tidak Sesuai</option>
                                </select>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-group"><label>Kesimpulan</label>
                <textarea name="kesimpulan" class="form-control" rows="3" placeholder="Kesimpulan pemeriksaan...">{{ old('kesimpulan', $inspection->kesimpulan) }}</textarea></div>

            <hr>
            <div class="text-right">
                <a href="{{ route('warehouse.qc.produk-jadi') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                <button type="submit" class="btn btn-primary" id="btn-submit"><i class="fa fa-check"></i> Simpan Hasil QC</button>
            </div>
        </form>
    </div>
</div>
</div></div>
@endsection

@push('scripts')
@if(!empty($specMissing))
<script>
$(function () {
    Swal.fire({ icon: 'info', title: 'Spesifikasi belum dibuat', text: '{{ $specMissing }} untuk data ini belum dibuat di menu Spesifikasi QC. Spesifikasi bisa diisi manual.', confirmButtonText: 'Mengerti' });
});
</script>
@endif
<script>
$('#form-qc').on('submit', function (e) {
    e.preventDefault();
    const $btn = $('#btn-submit').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
    $.ajax({
        url: "{{ route('warehouse.qc.pj.update', [$item->id, $item->po_item_id]) }}", type: 'POST', data: new FormData(this),
        processData: false, contentType: false,
        success: function (r) {
            Swal.fire({icon: 'success', title: 'Berhasil', text: r.message, showConfirmButton: false, timer: 1500})
                .then(() => { window.location.href = "{{ route('warehouse.qc.produk-jadi') }}"; });
        },
        error: function (xhr) {
            $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Simpan Hasil QC');
            let msg = 'Terjadi kesalahan';
            if (xhr.responseJSON) msg = xhr.responseJSON.message || Object.values(xhr.responseJSON.errors || {}).flat().join('<br>') || msg;
            Swal.fire({icon: 'error', title: 'Gagal', html: msg});
        }
    });
});
</script>
@endpush
