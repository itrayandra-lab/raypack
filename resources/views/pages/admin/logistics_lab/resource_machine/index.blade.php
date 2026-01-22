@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view resource machines')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-exclamation-triangle"></i> Akses Ditolak</h3>
            </div>
            <div class="panel-body">
                <div class="alert alert-warning">
                    <h4><i class="fa fa-lock"></i> Anda tidak memiliki izin untuk mengakses halaman ini</h4>
                    <p>Silakan hubungi administrator untuk mendapatkan akses ke modul <strong>{{ $page }}</strong>.</p>
                    <hr>
                    <p class="mb-0">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-home"></i> Kembali ke Dashboard
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> Informasi Mesin Produksi</h4>
            <p><strong>Mesin Produksi</strong> adalah aset mesin yang digunakan untuk proses produksi maklon kosmetik. Setiap mesin memiliki kapasitas dan fungsi spesifik:</p>
            <ul class="mb-0">
                <li><strong>Mixing</strong> - Pencampuran bahan</li>
                <li><strong>Filling</strong> - Pengisian produk ke kemasan</li>
                <li><strong>Packaging</strong> - Pengemasan produk</li>
                <li><strong>Homogenizing</strong> - Homogenisasi tekstur</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create resource machines')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createMachineModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    @can('create resource machines')
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown">
                            <i class="fa fa-download"></i> Import Data <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="javascript:void(0)" id="download-template-btn"><i class="fa fa-file-excel-o"></i> Download Template</a></li>
                            <li><a href="javascript:void(0)" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload"></i> Import Excel</a></li>
                        </ul>
                    </div>
                    @endcan
                </div>

                <table id="machines-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Mesin</th>
                            <th>Kode</th>
                            <th>Tipe Proses</th>
                            <th>Kapasitas (kg)</th>
                            <th>Status</th>
                            <th>Status Maintenance</th>
                            @canany(['edit resource machines', 'delete resource machines'])
                            <th>Action</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot

@can('create resource machines')
<div class="modal fade" id="createMachineModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Mesin Produksi</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-machine-form" action="{{ route('resource-machines.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Mesin <span class="text-danger">*</span></label>
                                <input type="text" name="machine_name" class="form-control" placeholder="Masukkan nama mesin" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Mesin <span class="text-danger">*</span></label>
                                <input type="text" name="code_mc" class="form-control" placeholder="Contoh: M-HS-01" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Proses <span class="text-danger">*</span></label>
                                <select name="process_type" class="form-control" required>
                                    <option value="">Pilih Tipe Proses</option>
                                    <option value="Mixing">Mixing</option>
                                    <option value="Filling">Filling</option>
                                    <option value="Packaging">Packaging</option>
                                    <option value="Heating">Heating</option>
                                    <option value="Cooling">Cooling</option>
                                    <option value="Homogenizing">Homogenizing</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kapasitas Maksimal (kg) <span class="text-danger">*</span></label>
                                <input type="number" name="max_cap_kg" class="form-control" placeholder="Contoh: 500" step="0.01" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="Active">Active</option>
                                    <option value="Maintenance">Maintenance</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Maintenance Terakhir</label>
                                <input type="date" name="last_maintenance" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Maintenance Berikutnya</label>
                                <input type="date" name="next_maintenance" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Deskripsi mesin"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('edit resource machines')
<div class="modal fade" id="editMachineModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Mesin Produksi</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-machine-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Mesin <span class="text-danger">*</span></label>
                                <input type="text" name="machine_name" id="edit_machine_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Mesin <span class="text-danger">*</span></label>
                                <input type="text" name="code_mc" id="edit_code_mc" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Proses <span class="text-danger">*</span></label>
                                <select name="process_type" id="edit_process_type" class="form-control" required>
                                    <option value="">Pilih Tipe Proses</option>
                                    <option value="Mixing">Mixing</option>
                                    <option value="Filling">Filling</option>
                                    <option value="Packaging">Packaging</option>
                                    <option value="Heating">Heating</option>
                                    <option value="Cooling">Cooling</option>
                                    <option value="Homogenizing">Homogenizing</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kapasitas Maksimal (kg) <span class="text-danger">*</span></label>
                                <input type="number" name="max_cap_kg" id="edit_max_cap_kg" class="form-control" step="0.01" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_status" class="form-control" required>
                                    <option value="Active">Active</option>
                                    <option value="Maintenance">Maintenance</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Maintenance Terakhir</label>
                                <input type="date" name="last_maintenance" id="edit_last_maintenance" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Maintenance Berikutnya</label>
                                <input type="date" name="next_maintenance" id="edit_next_maintenance" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('create resource machines')
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Import Data Mesin Produksi</h4>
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
@endcan
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    @can('view resource machines')
    const table = $('#machines-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('resource-machines.index') }}",
            error: function(xhr, error, code) {
                console.log('Ajax error:', xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data: ' + xhr.status + ' ' + xhr.statusText
                });
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'machine_name', name: 'machine_name' },
            { data: 'code_mc', name: 'code_mc' },
            { data: 'process_type', name: 'process_type' },
            { data: 'max_cap_kg', name: 'max_cap_kg' },
            { data: 'status', name: 'status' },
            { data: 'maintenance_status', name: 'maintenance_status' }
            @canany(['edit resource machines', 'delete resource machines'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('create resource machines')
    $('#create-machine-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createMachineModal').modal('hide');
                $('#create-machine-form')[0].reset();
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    let errorMsg = '';
                    $.each(xhr.responseJSON.errors, function(key, error) {
                        errorMsg += error[0] + '<br>';
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });
    @endcan

    @can('edit resource machines')
    $('#edit-machine-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editMachineModal').modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    let errorMsg = '';
                    $.each(xhr.responseJSON.errors, function(key, error) {
                        errorMsg += error[0] + '<br>';
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: errorMsg
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });

    $(document).on('click', '.edit-machine', function() {
        const id = $(this).data('id');
        const machine_name = $(this).data('machine_name');
        const code_mc = $(this).data('code_mc');
        const process_type = $(this).data('process_type');
        const max_cap_kg = $(this).data('max_cap_kg');
        const status = $(this).data('status');
        const description = $(this).data('description');
        const last_maintenance = $(this).data('last_maintenance');
        const next_maintenance = $(this).data('next_maintenance');

        $('#edit_machine_name').val(machine_name);
        $('#edit_code_mc').val(code_mc);
        $('#edit_process_type').val(process_type);
        $('#edit_max_cap_kg').val(max_cap_kg);
        $('#edit_status').val(status);
        $('#edit_description').val(description);
        $('#edit_last_maintenance').val(last_maintenance);
        $('#edit_next_maintenance').val(next_maintenance);
        $('#edit-machine-form').attr('action', "{{ route('resource-machines.index') }}/" + id);
        $('#editMachineModal').modal('show');
    });
    @endcan

    @can('delete resource machines')
    $(document).on('click', '.delete-machine', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Gagal menghapus data'
                        });
                    }
                });
            }
        });
    });
    @endcan

    @can('create resource machines')
    function loadImportInstructions() {
        $.get('{{ route('resource-machines.import.instructions') }}')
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
                    'Isi data sesuai format yang tersedia',
                    'Pilih Tipe Proses dan Status dari dropdown yang tersedia',
                    'Hapus data contoh sebelum mengisi data sebenarnya',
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
        window.location.href = '{{ route('resource-machines.download-template') }}';
    });

    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route('resource-machines.import') }}',
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#importModal').modal('hide');
                $('#import-form')[0].reset();
                table.ajax.reload();
                
                let message = response.message;
                if (response.errors && response.errors.length > 0) {
                    message += '<br><br><strong>Detail Error:</strong><ul>';
                    response.errors.forEach(function(error) {
                        message += '<li>Baris ' + error.row + ': ' + error.errors.join(', ') + '</li>';
                    });
                    message += '</ul>';
                }
                
                Swal.fire({
                    icon: response.error_count > 0 ? 'warning' : 'success',
                    title: 'Import Selesai',
                    html: message,
                    confirmButtonText: 'OK'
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
    @endcan
});
</script>
@endpush