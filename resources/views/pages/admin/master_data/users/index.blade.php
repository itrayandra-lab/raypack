@extends('layouts.admin.app')
@section('title', $page)
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Manajemen {{ $page }}</h3>
                </div>
                <div class="panel-body">
                    @can('create users')
                        <div class="panel-action">
                            <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createUserModal" id="create-user-btn">
                                <i class="fa fa-plus"></i> <span>Tambah Data</span>
                            </button>
                        </div>
                    @else
                        <div class="panel-action">
                            <p class="text-muted">Anda tidak memiliki izin untuk menambah data user.</p>
                        </div>
                    @endcan

                    @can('view users')
                        <table id="users-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Role</th>
                                    <th>Employee</th>
                                    <th>Dibuat Pada</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    @else
                        <p class="text-danger">Anda tidak memiliki izin untuk melihat data user.</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Tambah User</h4>
                </div>
                
                <form id="create-user-form" action="{{ route('users.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        </div>
                        <div class="form-group">
                            <label>Konfirmasi Password</label>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="Konfirmasi password" required>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="is_active" class="form-control" required>
                                <option value="" disabled selected>Pilih status</option>
                                <option value="1">Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" class="form-control" required>
                                <option value="" disabled selected>Pilih role</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                                @endforeach
                            </select>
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

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Edit User</h4>
                </div>
                <form id="edit-user-form" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="name" id="edit_name" class="form-control" placeholder="Masukkan nama" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control" placeholder="Masukkan email" required>
                        </div>
                        <div class="form-group">
                            <label>Password (Kosongkan jika tidak ingin mengubah)</label>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password baru">
                        </div>
                        <div class="form-group">
                            <label>Konfirmasi Password</label>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="Konfirmasi password baru">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="is_active" id="edit_is_active" class="form-control" required>
                                <option value="" disabled selected>Pilih status</option>
                                <option value="1">Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" id="edit_role" class="form-control" required>
                                <option value="" disabled selected>Pilih role</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                                @endforeach
                            </select>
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

    <div class="modal fade" id="connectEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Hubungkan Employee</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form id="connect-employee-form">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="connect_user_id">
                        <div class="form-group">
                            <label>Pilih Employee</label>
                            <select id="employee_select" class="form-control" style="width:100%" required>
                                <option value="">Cari employee...</option>
                            </select>
                        </div>
                        <div id="current-employee" class="mt-2"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Hubungkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $.fn.modal.Constructor.prototype.enforceFocus = function() {};

        $(document).on('select2:opening', '.select2-container--open', function (e) {
            $(e.target).parents('.modal').css('z-index', 1040);
            $('.select2-container--open').parent().css('z-index', 1050);
        });

        $(document).ready(function() {
            const table = $('#users-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('users.index') }}',
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' },
                    { data: 'email', name: 'email' },
                    { data: 'is_active', name: 'is_active' },
                    { data: 'role', name: 'role' },
                    { data: 'employee', name: 'employee' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $('#connectEmployeeModal').on('shown.bs.modal', function () {
                if (!$.fn.select2) return;

                if ($('#employee_select').data('select2')) {
                    $('#employee_select').select2('destroy');
                }

                $('#employee_select').select2({
                    placeholder: "Cari berdasarkan nama atau employee ID",
                    minimumInputLength: 2,
                    allowClear: true,
                    dropdownParent: $('#connectEmployeeModal'),
                    ajax: {
                        url: '{{ route("employee.index") }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return { search: params.term };
                        },
                        processResults: function(data) {
                            return {
                                results: data.data.map(emp => ({
                                    id: emp.id,
                                    text: `${emp.name} (${emp.employee_id})` + (emp.divisi ? ` - ${emp.divisi}` : '')
                                }))
                            };
                        }
                    }
                });
            });

            $('#connectEmployeeModal').on('hidden.bs.modal', function () {
                if ($('#employee_select').data('select2')) {
                    $('#employee_select').select2('destroy');
                }
                $('#employee_select').html('<option value="">Cari employee...</option>');
            });

            $(document).on('click', '.connect-employee', function() {
                const userId = $(this).data('id');
                const currentEmpId = $(this).data('employee-id');

                $('#connect_user_id').val(userId);
                $('#current-employee').html('');
                $('#employee_select').val(null).trigger('change');

                if (currentEmpId) {
                    $.get('{{ url("portal/employees") }}/' + currentEmpId + '/edit', function(emp) {
                        $('#current-employee').html(
                            `<small class="text-info"><i class="fa fa-info-circle"></i> Saat ini terhubung: <strong>${emp.name} (${emp.employee_id})</strong></small>`
                        );
                    });
                }

                $('#connectEmployeeModal').modal('show');
            });

            $('#connect-employee-form').on('submit', function(e) {
                e.preventDefault();
                const userId = $('#connect_user_id').val();
                const employeeId = $('#employee_select').val();

                $.ajax({
                    url: `{{ url('portal/users') }}/${userId}/connect-employee`,
                    method: 'POST',
                    data: { employee_id: employeeId, _token: '{{ csrf_token() }}' },
                    success: function(res) {
                        $('#connectEmployeeModal').modal('hide');
                        table.ajax.reload();
                        Swal.fire('Berhasil!', res.message, 'success');
                    },
                    error: function(xhr) {
                        Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
                    }
                });
            });

            $(document).on('click', '.disconnect-employee', function(e) {
                e.preventDefault();
                const userId = $(this).data('id');

                Swal.fire({
                    title: 'Hapus Koneksi?',
                    text: 'Employee akan dilepaskan dari user ini.',
                    icon: 'warning',
                    showCancelButton: true,
                }).then(result => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('portal/users') }}/${userId}/disconnect-employee`,
                            method: 'DELETE',
                            data: { _token: '{{ csrf_token() }}' },
                            success: res => {
                                table.ajax.reload();
                                Swal.fire('Berhasil!', res.message, 'success');
                            }
                        });
                    }
                });
            });

            $('#create-user-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#create-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#createUserModal').modal('hide');
                        $('#create-user-form')[0].reset();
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

            $(document).on('click', '.edit-user', function() {
                var userId = $(this).data('id');
                var name = $(this).data('name');
                var email = $(this).data('email');
                var is_active = $(this).data('is_active');
                var role = $(this).data('role');

                $('#edit-user-form').attr('action', '/portal/users/' + userId);
                $('#edit_name').val(name);
                $('#edit_email').val(email);
                $('#edit_is_active').val(is_active ? '1' : '0');
                $('#edit_role').val(role);
                $('#editUserModal').modal('show');
            });

            $('#edit-user-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#edit-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'PUT',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#editUserModal').modal('hide');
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

            $(document).on('click', '.delete-user', function(e) {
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