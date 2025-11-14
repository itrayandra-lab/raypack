@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Manajemen {{ $page }}</h3>
                </div>
                <div class="panel-body">
                    @can('create material')
                        <div class="panel-action">
                            <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createRawMaterialModal" id="create-raw-material-btn">
                                <i class="fa fa-plus"></i> <span>Tambah Data</span>
                            </button>
                            @can('import material')
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importRawMaterialModal" id="import-raw-material-btn">
                                <i class="fa fa-upload"></i> <span>Impor Excel</span>
                            </button>
                        @endcan
                        </div>
                    @else
                        <div class="panel-action">
                            <p class="text-muted">Anda tidak memiliki izin untuk menambah data bahan baku.</p>
                        </div>
                    @endcan

                    @can('view material')
                        <table id="raw-materials-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Kode</th>
                                    <th>Percentage</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    @else
                        <p class="text-danger">Anda tidak memiliki izin untuk melihat data bahan baku.</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <!-- Create Modal -->
    <div class="modal fade" id="createRawMaterialModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Tambah Bahan Baku</h4>
                </div>
                <form id="create-raw-material-form" action="{{ route('material.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama bahan baku" required>
                        </div>
                        <div class="form-group">
                            <label>Persentase Kemurnian (%) <span class="text-danger">*</span></label>
                            <input type="number" name="percentage" min="1" max="100" value="100" class="form-control" required>
                            <small class="text-muted">100 = bahan murni, < 100 = campuran</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="create-submit-btn">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editRawMaterialModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Edit Bahan Baku</h4>
                </div>
                <form id="edit-raw-material-form" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Persentase Kemurnian (%)</label>
                            <input type="number" name="percentage" id="edit_percentage" min="1" max="100" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Kode</label>
                            <input type="text" id="edit_code" class="form-control" disabled>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Import Raw Material Modal -->
    <div class="modal fade" id="importRawMaterialModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Impor Bahan Baku dari Excel</h4>
                </div>
                <form id="import-raw-material-form" action="{{ route('material.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Pilih File Excel</label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                            <p class="help-block">
                                <strong>Keterangan:</strong><br>
                                - Kolom A → Nama Bahan Baku (wajib)<br>
                                - Kolom B → Persentase Kemurnian (opsional, isi 1-100, default 100)<br>
                                - Kode akan dibuat otomatis (B001, B002, dst)
                            </p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="import-submit-btn">
                            <i class="fa fa-upload"></i> <span>Impor</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        $(document).ready(function() {
            const table = $('#raw-materials-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('material.index') }}',
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' },
                    { data: 'code', name: 'code' },
                    { data: 'percentage', name: 'percentage' },
                    { data: 'keterangan', name: 'keterangan' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $('#create-raw-material-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#create-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#createRawMaterialModal').modal('hide');
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan!'
                        });
                    },
                    complete: function() {
                        $btn.removeClass('btn-loading').prop('disabled', false);
                    }
                });
            });

            $(document).on('click', '.edit-raw-material', function() {
                var id         = $(this).data('id');
                var name       = $(this).data('name');
                var code       = $(this).data('code');
                var percentage = $(this).data('percentage');

                $('#edit-raw-material-form').attr('action', '/portal/material/' + id);
                $('#edit_name').val(name);
                $('#edit_code').val(code);
                $('#edit_percentage').val(percentage);
                $('#editRawMaterialModal').modal('show');
            });

            $('#edit-raw-material-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#edit-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'PUT',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#editRawMaterialModal').modal('hide');
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan!'
                        });
                    },
                    complete: function() {
                        $btn.removeClass('btn-loading').prop('disabled', false);
                    }
                });
            });

            $(document).on('click', '.delete-raw-material', function(e) {
                e.preventDefault();
                const $form = $(this).closest('form');
                const $btn = $(this);
                $btn.addClass('btn-loading').prop('disabled', true);

                Swal.fire({
                    title: "Apakah Anda yakin?",
                    text: "Data yang dihapus tidak dapat dikembalikan!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    cancelButtonColor: "#3085d6",
                    confirmButtonText: "Ya, hapus!",
                    cancelButtonText: "Batal"
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: $form.attr('action'),
                            method: 'DELETE',
                            data: $form.serialize(),
                            success: function(response) {
                                table.ajax.reload();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: response.message,
                                    timer: 2000
                                });
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: xhr.responseJSON?.message || 'Terjadi kesalahan!'
                                });
                            },
                            complete: function() {
                                $btn.removeClass('btn-loading').prop('disabled', false);
                            }
                        });
                    } else {
                        $btn.removeClass('btn-loading').prop('disabled', false);
                    }
                });
            });

            
            $('#import-raw-material-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#import-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);
    
                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: new FormData(this),
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        $('#importRawMaterialModal').modal('hide');
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000
                        });
                        $('#import-raw-material-form')[0].reset();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan saat mengimpor!'
                        });
                    },
                    complete: function() {
                        $btn.removeClass('btn-loading').prop('disabled', false);
                    }
                });
            });
        });

    </script>
@endpush