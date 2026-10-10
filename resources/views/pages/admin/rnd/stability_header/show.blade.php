@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Detail Stability Test (1 panel) -->
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-thermometer-half"></i> {{ $page }}
                </h3>
            </div>
            <div class="panel-body">
                <div class="panel-action mb-4">
                    <div style="display:flex;gap:6px;">
                        <a href="{{ route('stability-headers.index') }}" class="btn btn-default btn-sm">
                            <i class="fa fa-arrow-left"></i> Kembali ke Daftar
                        </a>
                    </div>
                </div>

                <div class="table-responsive">
                    @php
                        $badges = [
                            'Stabil' => 'badge-success',
                            'Stabil dg Catatan' => 'badge-info',
                            'Tidak Stabil' => 'badge-danger',
                            'Proses' => 'badge-warning',
                            'Masih Doc Aja' => 'badge-secondary',
                            'Tidak Lanjut' => 'badge-dark',
                        ];
                    @endphp
                    <table class="table table-striped table-bordered">
                        <tbody>
                            <tr>
                                <th width="15%">No. Formulasi</th>
                                <td width="35%">{{ $header->formula ? $header->formula->formula_no : '-' }}</td>
                                <th width="15%">Nama Produk / Customer</th>
                                <td width="35%">
                                    {{ $header->formula ? $header->formula->product_name : '-' }}<br>
                                    <small class="text-muted"><i class="fa fa-user"></i> {{ $header->formula && $header->formula->customer ? $header->formula->customer->full_name : '-' }}</small>
                                </td>
                            </tr>
                            <tr>
                                <th>No. Request</th>
                                <td>{{ $header->request ? $header->request->no_request : '-' }}</td>
                                <th>Status Formulasi</th>
                                <td>{{ $header->formula ? $header->formula->status_label : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Data No</th>
                                <td>{{ $header->data_no ?: '-' }}</td>
                                <th>Tanggal Develop</th>
                                <td>{{ $header->dev_date ? $header->dev_date->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Hari</th>
                                <td>{{ $header->day ?: '-' }}</td>
                                <th>Status Keseluruhan</th>
                                <td>
                                    <span class="badge {{ $badges[$header->overall_status] ?? 'badge-secondary' }}">{{ $header->overall_status }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Kesimpulan Akhir</th>
                                <td>{{ $header->final_conclusion ?: '-' }}</td>
                                <th>Catatan Kemasan</th>
                                <td>{{ $header->packaging_note ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Selesai</th>
                                <td>{{ $header->completion_date ? $header->completion_date->format('d/m/Y') : '-' }}</td>
                                <th>Dibuat Pada</th>
                                <td>{{ $header->created_at ? $header->created_at->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px; margin-top: 30px;">
                    <h4 class="panel-title" style="margin:0;">
                        <i class="fa fa-calendar-check-o"></i> Progress Mingguan
                        <small class="text-muted">(urutan dari Minggu 1)</small>
                    </h4>
                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#addDetailModal">
                        <i class="fa fa-plus"></i> Tambah Proses
                    </button>
                </div>
                <div class="well well-sm" style="margin-bottom:15px;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-condensed detail-table" style="margin:0;">
                            <thead>
                                <tr>
                                    <th>Titik Stabtest</th>
                                    <th>Tanggal</th>
                                    <th>Warna</th>
                                    <th>Bau/Bocor (Kemasan)</th>
                                    <th>Bentuk</th>
                                    <th>Suhu</th>
                                    <th>PH/Fungsi (Kemasan)</th>
                                    <th>Viscositas</th>
                                    <th>Hasil yang Terlihat</th>
                                    <th>Homogenitas</th>
                                    <th>Kesimpulan</th>
                                    <th>Keterangan</th>
                                    <th width="8%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($header->details as $d)
                                <tr data-id="{{ $d->id }}">
                                    <td><span class="badge badge-primary">{{ $d->tipe_point ?: '-' }}</span></td>
                                    <td>{{ $d->actual_date ? $d->actual_date->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $d->color ?: '-' }}</td>
                                    <td>{{ $d->odor ?: '-' }}</td>
                                    <td>{{ $d->texture ?: '-' }}</td>
                                    <td>{{ $d->suhu ?: '-' }}</td>
                                    <td>{{ $d->ph_result ?: '-' }}</td>
                                    <td>{{ $d->physical_test_result ?: '-' }}</td>
                                    <td>{{ $d->visual_observation_status ?: '-' }}</td>
                                    <td>{{ $d->homogeneity ?: '-' }}</td>
                                    <td>{{ $d->remarks_status ?: '-' }}</td>
                                    <td>{{ $d->remarks ?: '-' }}</td>
                                    <td>
                                        <div style="display:flex;gap:4px;">
                                            <button type="button" class="btn btn-warning btn-xs btn-edit-detail" title="Edit"
                                                data-id="{{ $d->id }}">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs btn-delete-detail" title="Hapus"
                                                data-id="{{ $d->id }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="13" class="text-center">Belum ada data observasi.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    </div>
                   
                </div>
        </div>
    </div>
</div>

<!-- Modal Edit Observasi (static) -->
<div class="modal fade" id="editDetailModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-pencil"></i> Edit Observasi Minggu <span id="editDetailMinggu"></span></h4>
            </div>
            <form id="editDetailForm" method="POST">
                @csrf
                <input type="hidden" name="tipe_point" id="edit_tipe_point_hidden">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_actual_date">Tanggal Observasi</label>
                                <input type="date" id="edit_actual_date" name="actual_date" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_tipe_point">Titik Stabtest</label>
                                <select id="edit_tipe_point" name="tipe_point" class="form-control">
                                    <option value="">-- Pilih Titik Stabtest --</option>
                                    @foreach(['1 minggu','2 minggu','4 minggu','6 minggu','8 minggu','3 bulan','6 bulan','9 bulan','12 bulan','18 bulan','24 bulan','36 bulan'] as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4" style="display:none;">
                            <div class="form-group">
                                <label>Minggu (otomatis)</label>
                                <input type="text" class="form-control" id="edit_minggu" disabled>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_color">Warna</label>
                                <input type="text" id="edit_color" name="color" class="form-control" placeholder="Contoh: Putih susu">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_odor">Bau/Bocor (Kemasan)</label>
                                <input type="text" id="edit_odor" name="odor" class="form-control" placeholder="Contoh: Khas">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_texture">Bentuk</label>
                                <input type="text" id="edit_texture" name="texture" class="form-control" placeholder="Contoh: Lembut">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_suhu">Suhu</label>
                                <select id="edit_suhu" name="suhu" class="form-control">
                                    <option value="">-- Pilih Suhu --</option>
                                    @foreach(['Suhu Ruangan','Climatic Chamber','Suhu Matahari','Suhu Kulkas'] as $suhu)
                                    <option value="{{ $suhu }}">{{ $suhu }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_ph_result">PH/Fungsi (Kemasan)</label>
                                <input type="text" id="edit_ph_result" name="ph_result" class="form-control" placeholder="Contoh: 5.81">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_physical_test_result">Viscositas</label>
                                <input type="text" id="edit_physical_test_result" name="physical_test_result" class="form-control" placeholder="Contoh: Memenuhi syarat">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_visual_observation_status">Hasil yang Terlihat</label>
                                <select id="edit_visual_observation_status" name="visual_observation_status" class="form-control">
                                    <option value="">-- Pilih Hasil --</option>
                                    @foreach(['Tidak Stabil','Stabil'] as $hasil)
                                    <option value="{{ $hasil }}">{{ $hasil }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_homogeneity">Homogenitas</label>
                                <input type="text" id="edit_homogeneity" name="homogeneity" class="form-control" placeholder="Contoh: Homogen">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_remarks_status">Kesimpulan</label>
                                <textarea id="edit_remarks_status" name="remarks_status" class="form-control" rows="3" placeholder="Contoh: Hasil stabilitas yaitu tidak stabil dengan 3 suhu pengujian, dikarenakan adanya perubahan warna di minggu ke-6. Maka dari itu, perlu dilakukan reformulasi."></textarea>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="edit_remarks">Keterangan</label>
                                <textarea id="edit_remarks" name="remarks" class="form-control" rows="3" placeholder="Keterangan observasi..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnUpdateDetail" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Proses (static) -->
<div class="modal fade" id="addDetailModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-plus"></i> Tambah Proses Observasi</h4>
            </div>
            <form id="addDetailForm" method="POST">
                @csrf
                <input type="hidden" name="stability_id" value="{{ $header->id }}">
                <div class="modal-body">
                    <div class="well well-sm" style="margin-bottom:15px;">
                        <small class="text-muted"><i class="fa fa-info-circle"></i> Tanggal observasi dihitung otomatis berdasarkan tanggal data terakhir (<strong>{{ $lastDetailDate ? \Carbon\Carbon::parse($lastDetailDate)->format('d/m/Y') : '-' }}</strong>) + jumlah hari dari titik stabtest yang dipilih.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="add_tipe_point">Titik Stabtest <span class="text-danger">*</span></label>
                                <select id="add_tipe_point" name="tipe_point" class="form-control" required>
                                    <option value="">-- Pilih Titik Stabtest --</option>
                                    @foreach(['1 minggu','2 minggu','4 minggu','6 minggu','8 minggu','3 bulan','6 bulan','9 bulan','12 bulan','18 bulan','24 bulan','36 bulan'] as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="add_actual_date">Tanggal Observasi</label>
                                <input type="date" id="add_actual_date" name="actual_date" class="form-control">
                                <small class="text-muted">Otomatis terisi berdasarkan Titik Stabtest, bisa diubah manual</small>
                            </div>
                        </div>
                        <div class="col-md-4" style="display:none;">
                            <div class="form-group">
                                <label>Minggu (otomatis)</label>
                                <input type="text" class="form-control" id="add_minggu" disabled placeholder="Menghitung otomatis...">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_color">Warna</label>
                                <input type="text" id="add_color" name="color" class="form-control" placeholder="Contoh: Putih susu">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_odor">Bau/Bocor (Kemasan)</label>
                                <input type="text" id="add_odor" name="odor" class="form-control" placeholder="Contoh: Khas">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_texture">Bentuk</label>
                                <input type="text" id="add_texture" name="texture" class="form-control" placeholder="Contoh: Lembut">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_suhu">Suhu</label>
                                <select id="add_suhu" name="suhu" class="form-control">
                                    <option value="">-- Pilih Suhu --</option>
                                    @foreach(['Suhu Ruangan','Climatic Chamber','Suhu Matahari','Suhu Kulkas'] as $suhu)
                                    <option value="{{ $suhu }}">{{ $suhu }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_ph_result">PH/Fungsi (Kemasan)</label>
                                <input type="text" id="add_ph_result" name="ph_result" class="form-control" placeholder="Contoh: 5.81">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_physical_test_result">Viscositas</label>
                                <input type="text" id="add_physical_test_result" name="physical_test_result" class="form-control" placeholder="Contoh: Memenuhi syarat">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_visual_observation_status">Hasil yang Terlihat</label>
                                <select id="add_visual_observation_status" name="visual_observation_status" class="form-control">
                                    <option value="">-- Pilih Hasil --</option>
                                    @foreach(['Tidak Stabil','Stabil'] as $hasil)
                                    <option value="{{ $hasil }}">{{ $hasil }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="add_homogeneity">Homogenitas</label>
                                <input type="text" id="add_homogeneity" name="homogeneity" class="form-control" placeholder="Contoh: Homogen">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="add_remarks_status">Kesimpulan</label>
                                <textarea id="add_remarks_status" name="remarks_status" class="form-control" rows="3" placeholder="Contoh: Hasil stabilitas yaitu tidak stabil dengan 3 suhu pengujian, dikarenakan adanya perubahan warna di minggu ke-6. Maka dari itu, perlu dilakukan reformulasi."></textarea>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="add_remarks">Keterangan</label>
                                <textarea id="add_remarks" name="remarks" class="form-control" rows="3" placeholder="Keterangan observasi..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnAddDetail" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan
                    </button>
</div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
    .detail-table th {
        white-space: nowrap;
        font-size: 12px;
        vertical-align: middle !important;
        text-align: center;
        background: #3c8dbc;
        color: #fff;
    }
    .detail-table td {
        font-size: 12px;
        vertical-align: middle !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    const csrfToken = '{{ csrf_token() }}';
    
    // Route URLs - generated server-side
    const routes = {
        stabilityDetailsIndex: '{{ route("stability-details.store") }}',
        stabilityDetailsShow: (id) => '{{ route("stability-details.show", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
        stabilityDetailsUpdate: (id) => '{{ route("stability-details.update-ajax", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
        stabilityDetailsDestroy: (id) => '{{ route("stability-details.destroy-ajax", ["stabilityDetail" => ":id"]) }}'.replace(':id', id),
    };

    // Edit detail → fetch data dari server, lalu isi modal static
    $(document).on('click', '.btn-edit-detail', function() {
        const $btn = $(this);
        const id = $btn.data('id');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        const showUrl = routes.stabilityDetailsShow(id);
        const updateUrl = routes.stabilityDetailsUpdate(id);

        $.get(showUrl)
            .always(function() {
                $btn.prop('disabled', false).html(originalHtml);
            })
            .done(function(d) {
                console.log('API Response:', d);
                $('#editDetailMinggu').text(d.minggu);
                $('#edit_actual_date').val(d.actual_date || '');
                $('#edit_tipe_point').val(d.tipe_point || '');
                $('#edit_tipe_point_hidden').val(d.tipe_point || '');
                console.log('Setting tipe_point to:', d.tipe_point);
                console.log('After set, select value:', $('#edit_tipe_point').val());
                console.log('After set, hidden value:', $('#edit_tipe_point_hidden').val());
                $('#edit_minggu').val('Minggu ' + d.minggu);
                $('#edit_color').val(d.color || '');
                $('#edit_odor').val(d.odor || '');
                $('#edit_texture').val(d.texture || '');
                $('#edit_suhu').val(d.suhu || '');
                $('#edit_ph_result').val(d.ph_result || '');
                $('#edit_physical_test_result').val(d.physical_test_result || '');
                $('#edit_visual_observation_status').val(d.visual_observation_status || '');
                $('#edit_homogeneity').val(d.homogeneity || '');
                $('#edit_remarks_status').val(d.remarks_status || '');
                $('#edit_remarks').val(d.remarks || '');

                // Set form action directly
                $('#editDetailForm').attr('action', updateUrl);
                console.log('Set form action to:', updateUrl);

                $('#editDetailModal').modal('show');
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal mengambil data observasi', 'error');
            });
    });

    // Simpan perubahan via AJAX
    $('#editDetailForm').on('submit', function(e) {
        e.preventDefault();

        const actionUrl = $(this).attr('action');
        const $btn = $('#btnUpdateDetail');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        // Build form data manually to ensure all fields are included
        const tipePointVal = $('#edit_tipe_point').val() || $('#edit_tipe_point_hidden').val();
        console.log('tipe_point from select:', $('#edit_tipe_point').val());
        console.log('tipe_point from hidden:', $('#edit_tipe_point_hidden').val());
        console.log('Using tipe_point:', tipePointVal);

        const formData = {
            _token: $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}',
            actual_date: $('#edit_actual_date').val(),
            tipe_point: tipePointVal,
            color: $('#edit_color').val(),
            odor: $('#edit_odor').val(),
            texture: $('#edit_texture').val(),
            suhu: $('#edit_suhu').val(),
            ph_result: $('#edit_ph_result').val(),
            physical_test_result: $('#edit_physical_test_result').val(),
            visual_observation_status: $('#edit_visual_observation_status').val(),
            homogeneity: $('#edit_homogeneity').val(),
            remarks_status: $('#edit_remarks_status').val(),
            remarks: $('#edit_remarks').val(),
        };

        console.log('Sending data:', formData);

        $.ajax({
            url: actionUrl,
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#editDetailModal').modal('hide');

                    // Update row with returned data
                    if (response.data) {
                        upsertDetailRow(response.data);
                    }

                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                    });

                    $btn.prop('disabled', false).html(originalHtml);
                } else {
                    Swal.fire('Error', response.message, 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan, silakan coba lagi';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    message = errors.join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire('Gagal', message, 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });

    // Hapus detail via AJAX
    $(document).on('click', '.btn-delete-detail', function() {
        const $btn = $(this);
        const id = $btn.data('id');
        const $row = $btn.closest('tr');

        Swal.fire({
            title: 'Hapus Observasi?',
            text: 'Data observasi ini akan dihapus dan tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routes.stabilityDetailsDestroy(id),
                    method: 'POST',
                    data: { _token: csrfToken },
                    success: function(response) {
                        $row.remove();

                        // Kalau tidak ada row lagi, tampilkan pesan kosong
                        const $tbody = $('.detail-table tbody');
                        if ($tbody.find('tr').length === 0) {
                            $tbody.append('<tr><td colspan="13" class="text-center">Belum ada data observasi.</td></tr>');
                        }

                        Swal.fire({
                            title: 'Terhapus!',
                            text: response.message,
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false,
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus observasi', 'error');
                    }
                });
            }
        });
    });

    const lastDetailDate = '{{ $lastDetailDate }}';
    const devDate = '{{ $header->dev_date ? $header->dev_date->format("Y-m-d") : "" }}';
    const tipePointDays = {
        '1 minggu': 0, '2 minggu': 7, '4 minggu': 21, '6 minggu': 35, '8 minggu': 49,
        '3 bulan': 77, '6 bulan': 161, '9 bulan': 245, '12 bulan': 329, '18 bulan': 497, '24 bulan': 665, '36 bulan': 993
    };

    function addDays(dateStr, days) {
        var d = new Date(dateStr);
        d.setDate(d.getDate() + days);
        return d.toISOString().split('T')[0];
    }
    function diffInDays(a, b) {
        return Math.floor((new Date(a) - new Date(b)) / 86400000);
    }

    // Auto hitung tanggal observasi berdasarkan tanggal terakhir + tipe_point (form Tambah)
    $('#add_tipe_point').on('change', function() {
        var tipeVal = $(this).val();
        $('#add_actual_date').val('');
        if (!tipeVal || !lastDetailDate) return;

        var days = tipePointDays[tipeVal] || 0;
        var nextDate = addDays(lastDetailDate, days);
        $('#add_actual_date').val(nextDate);
    });

    // Auto hitung tanggal observasi saat tipe_point berubah di form Edit
    $('#edit_tipe_point').on('change', function() {
        var tipeVal = $(this).val();
        if (!tipeVal || !lastDetailDate) return;

        var days = tipePointDays[tipeVal] || 0;
        var nextDate = addDays(lastDetailDate, days);
        $('#edit_actual_date').val(nextDate);
    });

    // Reset form saat modal ditutup
    $('#addDetailModal').on('hidden.bs.modal', function () {
        $('#addDetailForm')[0].reset();
        $('#add_minggu').val('');
    });

// Simpan data baru via AJAX
    $('#addDetailForm').on('submit', function(e) {
        e.preventDefault();

        const $btn = $('#btnAddDetail');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: routes.stabilityDetailsIndex,
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#addDetailModal').modal('hide');
                    $('#addDetailForm')[0].reset();
                    $('#add_minggu').val('');

                    upsertDetailRow(response.data);

                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                    });

                    $btn.prop('disabled', false).html(originalHtml);
                } else {
                    Swal.fire('Error', response.message, 'error');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr) {
                let message = 'Terjadi kesalahan, silakan coba lagi';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    message = errors.join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire('Gagal', message, 'error');
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });

    // Helper: format date Y-m-d -> d/m/Y
    function formatDate(dateStr) {
        if (!dateStr || dateStr === '-') return '-';
        const parts = dateStr.split('-');
        if (parts.length === 3) {
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }
        return dateStr;
    }

    // Helper: render row HTML dari data detail
    function renderDetailRow(d) {
        const badgeClass = {
            '1 minggu': 'badge-primary', '2 minggu': 'badge-primary', '4 minggu': 'badge-primary',
            '6 minggu': 'badge-primary', '8 minggu': 'badge-primary',
            '3 bulan': 'badge-info', '6 bulan': 'badge-info', '9 bulan': 'badge-info',
            '12 bulan': 'badge-warning', '18 bulan': 'badge-warning',
            '24 bulan': 'badge-danger', '36 bulan': 'badge-danger'
        }[d.tipe_point] || 'badge-primary';

        const obsStatus = d.visual_observation_status || '-';
        const obsBadge = obsStatus === 'Stabil' ? 'badge-success' : (obsStatus === 'Tidak Stabil' ? 'badge-danger' : 'badge-secondary');

        return `
            <tr data-id="${d.id}">
                <td><span class="badge ${badgeClass}">${d.tipe_point || '-'}</span></td>
                <td>${formatDate(d.actual_date)}</td>
                <td>${d.color || '-'}</td>
                <td>${d.odor || '-'}</td>
                <td>${d.texture || '-'}</td>
                <td>${d.suhu || '-'}</td>
                <td>${d.ph_result || '-'}</td>
                <td>${d.physical_test_result || '-'}</td>
                <td><span class="badge ${obsBadge}">${obsStatus}</span></td>
                <td>${d.homogeneity || '-'}</td>
                <td>${d.remarks_status || '-'}</td>
                <td>${d.remarks || '-'}</td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <button type="button" class="btn btn-warning btn-xs btn-edit-detail" title="Edit"
                            data-id="${d.id}">
                            <i class="fa fa-pencil"></i>
                        </button>
                        <button type="button" class="btn btn-danger btn-xs btn-delete-detail" title="Hapus"
                            data-id="${d.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    // Update tabel: hapus row "Belum ada data observasi" kalau ada, lalu tambah/update row
    function upsertDetailRow(d) {
        const $tbody = $('.detail-table tbody');
        const $emptyRow = $tbody.find('td[colspan="13"]').closest('tr');
        if ($emptyRow.length) $emptyRow.remove();

        const $existing = $tbody.find(`tr[data-id="${d.id}"]`);
        const rowHtml = renderDetailRow(d);

        if ($existing.length) {
            $existing.replaceWith(rowHtml);
        } else {
            $tbody.append(rowHtml);
        }
    }
});
</script>
@endpush
