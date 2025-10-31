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
                    @can('manage permissions')
                        <div class="panel-action">
                            <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createPermissionModal" id="create-permission-btn">
                                <i class="fa fa-plus"></i> <span>Tambah Permission</span>
                            </button>
                        </div>
                    @else
                        <div class="panel-action">
                            <p class="text-muted">Anda tidak memiliki izin untuk menambah permission.</p>
                        </div>
                    @endcan

                    @can('manage permissions')
                        <table id="permissions-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Tabel</th>
                                    <th>Dibuat Pada</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    @else
                        <p class="text-danger">Anda tidak memiliki izin untuk melihat daftar permission.</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <!-- Create Permission Modal -->
    <div class="modal fade" id="createPermissionModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Tambah Permission</h4>
                </div>
                <form id="create-permission-form" action="{{ route('permissions.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama Permission</label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama permission" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Tabel/Prefix</label>
                            <input type="text" name="tabel" class="form-control" placeholder="Masukkan nama tabel (opsional)">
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

    <!-- Edit Permission Modal -->
    <div class="modal fade" id="editPermissionModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Edit Permission</h4>
                </div>
                <form id="edit-permission-form" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama Permission</label>
                            <input type="text" name="name" id="edit_name" class="form-control" placeholder="Masukkan nama permission" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Tabel/Prefix</label>
                            <input type="text" name="tabel" id="edit_tabel" class="form-control" placeholder="Masukkan nama tabel (opsional)">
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
@endsection
@push('scripts')
    <script>
        $(document).ready(function() {
            const table = $('#permissions-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('permissions.index') }}',
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' },
                    { data: 'tabel', name: 'tabel' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $('#create-permission-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#create-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#createPermissionModal').modal('hide');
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

            $(document).on('click', '.edit-permission', function() {
                var permissionId = $(this).data('id');
                var name = $(this).data('name');
                var tabel = $(this).data('tabel');

                $('#edit-permission-form').attr('action', '/portal/permissions/' + permissionId);
                $('#edit_name').val(name);
                $('#edit_tabel').val(tabel);
                $('#editPermissionModal').modal('show');
            });

            $('#edit-permission-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#edit-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'PUT',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#editPermissionModal').modal('hide');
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

            $(document).on('click', '.delete-permission', function(e) {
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
        });
    </script>
@endpush