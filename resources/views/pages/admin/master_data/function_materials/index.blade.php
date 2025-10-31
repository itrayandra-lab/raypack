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
                    @can('create funcmaterial')
                        <div class="panel-action">
                            <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createFunctionMaterialModal" id="create-function-material-btn">
                                <i class="fa fa-plus"></i> <span>Tambah Data</span>
                            </button>
                            @can('import funcmaterial')
                                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importFunctionMaterialModal" id="import-function-material-btn">
                                    <i class="fa fa-upload"></i> <span>Impor Excel</span>
                                </button>
                            @endcan
                        </div>
                    @else
                        <div class="panel-action">
                            <p class="text-muted">Anda tidak memiliki izin untuk menambah data fungsi BB.</p>
                        </div>
                    @endcan

                    @can('view funcmaterial')
                        <table id="function-materials-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Dibuat Pada</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    @else
                        <p class="text-danger">Anda tidak memiliki izin untuk melihat data fungsi BB.</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <!-- Create Function Material Modal -->
    <div class="modal fade" id="createFunctionMaterialModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Tambah Fungsi BB</h4>
                </div>
                
                <form id="create-function-material-form" action="{{ route('funcmaterial.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama fungsi BB" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="create-submit-btn">
                            <i class="fa fa-save"></i> <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Function Material Modal -->
    <div class="modal fade" id="editFunctionMaterialModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Edit Fungsi BB</h4>
                </div>
                <form id="edit-function-material-form" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="name" id="edit_name" class="form-control" placeholder="Masukkan nama fungsi BB" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                            <i class="fa fa-save"></i> <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Function Material Modal -->
    <div class="modal fade" id="importFunctionMaterialModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Impor Fungsi BB dari Excel</h4>
                </div>
                <form id="import-function-material-form" action="{{ route('funcmaterial.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Pilih File Excel</label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                            <p class="help-block">
                                <strong>Keterangan:</strong><br>
                                - File harus dalam format .xlsx atau .xls.<br>
                                - Kolom pertama (Kolom A) harus berisi <strong>Nama Fungsi BB</strong>.<br>
                                - Baris pertama dianggap sebagai header dan akan diabaikan.<br>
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
            const table = $('#function-materials-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('funcmaterial.index') }}',
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $('#create-function-material-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#create-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#createFunctionMaterialModal').modal('hide');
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

            $(document).on('click', '.edit-function-material', function() {
                var functionMaterialId = $(this).data('id');
                var name = $(this).data('name');

                $('#edit-function-material-form').attr('action', '/portal/funcmaterial/' + functionMaterialId);
                $('#edit_name').val(name);
                $('#editFunctionMaterialModal').modal('show');
            });

            $('#edit-function-material-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#edit-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'PUT',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#editFunctionMaterialModal').modal('hide');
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

            $(document).on('click', '.delete-function-material', function(e) {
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

            $('#import-function-material-form').on('submit', function(e) {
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
                        $('#importFunctionMaterialModal').modal('hide');
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000
                        });
                        $('#import-function-material-form')[0].reset();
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