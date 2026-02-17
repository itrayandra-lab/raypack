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
                            <a href="{{ route('permissions.export') }}" class="btn btn-primary btn-sm">
                                <i class="fa fa-file-excel-o"></i> <span>Export Excel</span>
                            </a>
                            <div class="btn-group">
                                <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown">
                                    <i class="fa fa-download"></i> Import Data <span class="caret"></span>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a href="javascript:void(0)" id="download-template-btn"><i class="fa fa-file-excel-o"></i> Download Template</a></li>
                                    <li><a href="javascript:void(0)" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload"></i> Import Excel</a></li>
                                </ul>
                            </div>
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

    <!-- Import Modal -->
    <div class="modal fade" id="importModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Import Data Permissions</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form id="import-form" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <h5><i class="fa fa-info-circle"></i> Petunjuk Import:</h5>
                            <ul id="import-instructions" class="mb-0">
                            </ul>
                        </div>
                        
                        <div class="form-group">
                            <label>Pilih File Excel <span class="text-danger">*</span></label>
                            <input type="file" name="import_file" id="import_file" class="form-control" accept=".xlsx,.xls" required>
                            <small class="text-muted">Format yang didukung: .xlsx, .xls (Maksimal 10MB)</small>
                        </div>
                        
                        <div class="form-group">
                            <button type="button" class="btn btn-warning btn-sm" id="download-template-modal-btn">
                                <i class="fa fa-download"></i> Download Template Excel
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="import-submit-btn">
                            <i class="fa fa-upload"></i> Import Data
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

            function loadImportInstructions() {
                $.get('{{ route('permissions.import.instructions') }}')
                    .done(function(response) {
                        const instructionsList = $('#import-instructions');
                        instructionsList.empty();
                        response.instructions.forEach(function(instruction) {
                            instructionsList.append('<li>' + instruction + '</li>');
                        });
                    })
                    .fail(function() {
                        const instructionsList = $('#import-instructions');
                        instructionsList.empty();
                        const defaultInstructions = [
                            'Download template Excel terlebih dahulu',
                            'Template sudah berisi semua permissions dari referensi sistem',
                            'Anda dapat menambah, edit, atau hapus permissions sesuai kebutuhan',
                            'Pastikan format file adalah .xlsx atau .xls',
                            'Maksimal ukuran file 10MB'
                        ];
                        defaultInstructions.forEach(function(instruction) {
                            instructionsList.append('<li>' + instruction + '</li>');
                        });
                    });
            }

            $('#importModal').on('show.bs.modal', function() {
                loadImportInstructions();
            });

            $('#download-template-btn, #download-template-modal-btn').on('click', function() {
                window.location.href = '{{ route('permissions.download-template') }}';
            });

            $('#import-form').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#import-submit-btn').prop('disabled', true);
                const originalText = btn.html();
                btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
                
                const formData = new FormData(this);
                
                $.ajax({
                    url: '{{ route('permissions.import') }}',
                    method: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        $('#importModal').modal('hide');
                        $('#import-form')[0].reset();
                        table.ajax.reload();
                        
                        let message = response.message;
                        let summaryHtml = '';
                        
                        if (response.summary) {
                            summaryHtml = '<br><br><strong>Ringkasan:</strong><ul>';
                            if (response.summary.success > 0) {
                                summaryHtml += '<li class="text-success">Berhasil dibuat: ' + response.summary.success + '</li>';
                            }
                            if (response.summary.updated > 0) {
                                summaryHtml += '<li class="text-info">Berhasil diperbarui: ' + response.summary.updated + '</li>';
                            }
                            if (response.summary.skipped > 0) {
                                summaryHtml += '<li class="text-warning">Dilewati (sudah ada): ' + response.summary.skipped + '</li>';
                            }
                            if (response.summary.errors > 0) {
                                summaryHtml += '<li class="text-danger">Gagal diproses: ' + response.summary.errors + '</li>';
                            }
                            summaryHtml += '</ul>';
                        }
                        
                        if (response.errors && response.errors.length > 0) {
                            summaryHtml += '<br><strong>Detail Error:</strong><ul>';
                            response.errors.forEach(function(error) {
                                summaryHtml += '<li class="text-danger">Baris ' + error.row + ': ' + error.errors.join(', ') + '</li>';
                            });
                            summaryHtml += '</ul>';
                        }
                        
                        const iconType = response.summary && response.summary.errors > 0 && 
                                       (response.summary.success === 0 && response.summary.updated === 0) ? 'error' : 
                                       response.summary && response.summary.errors > 0 ? 'warning' : 'success';
                        
                        Swal.fire({
                            icon: iconType,
                            title: 'Import Selesai',
                            html: message + summaryHtml,
                            confirmButtonText: 'OK',
                            width: '600px'
                        });
                    },
                    error: function(xhr) {
                        let errorMessage = 'Terjadi kesalahan saat import data';
                        
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                            
                            if (xhr.responseJSON.errors && xhr.responseJSON.errors.length > 0) {
                                errorMessage += '<br><br><strong>Detail Error:</strong><ul>';
                                xhr.responseJSON.errors.forEach(function(error) {
                                    errorMessage += '<li>Baris ' + error.row + ': ' + error.errors.join(', ') + '</li>';
                                });
                                errorMessage += '</ul>';
                            }
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Error Import',
                            html: errorMessage,
                            width: '600px'
                        });
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(originalText);
                    }
                });
            });
        });
    </script>
@endpush