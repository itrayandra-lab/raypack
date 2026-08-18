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
                    @can('edit stability headers')
                    <a href="{{ route('stability-headers.edit', $header->id) }}" class="btn btn-warning btn-sm">
                        <i class="fa fa-edit"></i> Edit Stability Test
                    </a>
                    @endcan
                    <a href="{{ route('stability-headers.index') }}" class="btn btn-default btn-sm">
                        <i class="fa fa-arrow-left"></i> Kembali ke Daftar
                    </a>
                </div>

                <div class="table-responsive">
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

                <div class="well well-sm" style="margin-bottom:15px;">
                    <h4 class="panel-title" style="margin-bottom:8px;">
                        <i class="fa fa-calendar-check-o"></i> Progress Mingguan
                        <small class="text-muted">(urutan dari Minggu 1)</small>
                    </h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-condensed" style="margin:0;">
                            <thead>
                                <tr>
                                    <th width="6%">Minggu</th>
                                    <th width="10%">Titik Stabtest</th>
                                    <th width="10%">Tanggal</th>
                                    <th>Warna</th>
                                    <th>Bau/Bocor (Kemasan)</th>
                                    <th>Bentuk</th>
                                    <th>Suhu</th>
                                    <th>PH/Fungsi (Kemasan)</th>
                                    <th>Viscositas</th>
                                    <th>Hasil yang Terlihat</th>
                                    <th>Homogenitas</th>
                                    <th>Status Catatan</th>
                                    <th>Catatan</th>
                                    <th width="8%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($header->details as $d)
                                <tr>
                                    <td><span class="badge badge-primary">Minggu {{ $d->minggu }}</span></td>
                                    <td>{{ $d->tipe_point ?: '-' }}</td>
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
                                    <td colspan="14" class="text-center">Belum ada data observasi.</td>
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
                @method('PUT')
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
                                    @foreach(['1 minggu','2 minggu','1 bulan','2 bulan','3 bulan','6 bulan','9 bulan','12 bulan','18 bulan','24 bulan','36 bulan'] as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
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
                                <label for="edit_remarks_status">Status Catatan</label>
                                <input type="text" id="edit_remarks_status" name="remarks_status" class="form-control" placeholder="Contoh: OK">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="edit_remarks">Catatan</label>
                                <textarea id="edit_remarks" name="remarks" class="form-control" rows="2" placeholder="Catatan observasi..."></textarea>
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
@endsection

@push('styles')
<style>
    .table-borderless td, .table-borderless th {
        border: none !important;
        padding: 5px 8px !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    const csrfToken = '{{ csrf_token() }}';

    // Edit detail → fetch data dari server, lalu isi modal static
    $(document).on('click', '.btn-edit-detail', function() {
        const id = $(this).data('id');

        $.get("{{ route('stability-details.show', ':id') }}".replace(':id', id))
            .done(function(d) {
                $('#editDetailMinggu').text(d.minggu);
                $('#edit_actual_date').val(d.actual_date || '');
                $('#edit_tipe_point').val(d.tipe_point || '');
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

                $('#editDetailForm').attr('action', "{{ route('stability-details.update', ':id') }}".replace(':id', d.id));

                $('#editDetailModal').modal('show');
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal mengambil data observasi', 'error');
            });
    });

    // Simpan perubahan via AJAX
    $('#editDetailForm').on('submit', function(e) {
        e.preventDefault();

        const $btn = $('#btnUpdateDetail');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize() + '&_method=PUT',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#editDetailModal').modal('hide');
                    Swal.fire({
                        title: 'Berhasil',
                        text: response.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                    }).then(function() {
                        window.location.reload();
                    });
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
        const id = $(this).data('id');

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
                    url: "{{ route('stability-details.destroy', ':id') }}".replace(':id', id),
                    method: 'DELETE',
                    data: { _token: csrfToken },
                    success: function(response) {
                        Swal.fire({
                            title: 'Terhapus!',
                            text: response.message,
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false,
                        }).then(function() {
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus observasi', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush
