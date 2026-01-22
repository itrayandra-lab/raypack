@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view suppliers')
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
            <h4><i class="fa fa-info-circle"></i> Informasi Supplier</h4>
            <p><strong>Supplier</strong> adalah pemasok bahan baku untuk produksi kosmetik. Data supplier mencakup informasi kontak, alamat, dan status kerjasama untuk memastikan supply chain yang lancar.</p>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create suppliers')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createSupplierModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    
                    @can('create suppliers')
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-download"></i> Import Data <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('suppliers.download-template') }}"><i class="fa fa-file-excel-o text-success"></i> Download Template</a></li>
                            <li><a href="#" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload text-primary"></i> Import Data</a></li>
                        </ul>
                    </div>
                    @endcan
                </div>

                <table id="suppliers-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>Kode</th>
                            <th>Tipe Supplier</th>
                            <th>Alamat</th>
                            <th>Telepon</th>
                            <th>Contact Person</th>
                            <th>Status</th>
                            @canany(['edit suppliers', 'delete suppliers'])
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

@can('create suppliers')
<div class="modal fade" id="createSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Supplier</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-supplier-form" action="{{ route('suppliers.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Prefix / Awalan</label>
                                <select name="prefix" class="form-control select2">
                                    <option value="">Pilih Prefix</option>
                                    @foreach(company_prefixes() as $prefix)
                                        <option value="{{ $prefix }}">{{ $prefix }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Supplier <span class="text-danger">*</span></label>
                                <input type="text" name="supplier_name" class="form-control" placeholder="Masukkan nama supplier" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Supplier <span class="text-danger">*</span></label>
                                <input type="text" name="supplier_code" class="form-control" placeholder="Contoh: SUP-001" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_type" class="form-control select2" required>
                                    <option value="">Pilih Tipe Supplier</option>
                                    <option value="Kemasan">Kemasan</option>
                                    <option value="Bahan baku">Bahan baku</option>
                                    <option value="Kemasan & Bahan baku">Kemasan & Bahan baku</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control" rows="3" placeholder="Alamat lengkap supplier" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="phone" class="form-control" placeholder="Nomor telepon">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Email supplier">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Contact Person</label>
                                <input type="text" name="contact_person" class="form-control" placeholder="Nama contact person">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control select2" required>
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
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

@can('edit suppliers')
<div class="modal fade" id="editSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Supplier</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-supplier-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Prefix / Awalan</label>
                                <select name="prefix" id="edit_prefix" class="form-control select2">
                                    <option value="">Pilih Prefix</option>
                                    @foreach(company_prefixes() as $prefix)
                                        <option value="{{ $prefix }}">{{ $prefix }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Supplier <span class="text-danger">*</span></label>
                                <input type="text" name="supplier_name" id="edit_supplier_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Supplier <span class="text-danger">*</span></label>
                                <input type="text" name="supplier_code" id="edit_supplier_code" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_type" id="edit_supplier_type" class="form-control select2" required>
                                    <option value="">Pilih Tipe Supplier</option>
                                    <option value="Kemasan">Kemasan</option>
                                    <option value="Bahan baku">Bahan baku</option>
                                    <option value="Kemasan & Bahan baku">Kemasan & Bahan baku</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat <span class="text-danger">*</span></label>
                        <textarea name="address" id="edit_address" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="phone" id="edit_phone" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" id="edit_email" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Contact Person</label>
                                <input type="text" name="contact_person" id="edit_contact_person" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_status" class="form-control select2" required>
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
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

@can('create suppliers')
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="importModalLabel">
                    <i class="fa fa-upload"></i> Import Data Supplier
                </h4>
            </div>
            <form id="importForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h5><i class="fa fa-info-circle"></i> Petunjuk Import:</h5>
                        <ul class="mb-0">
                            <li>Download template Excel terlebih dahulu</li>
                            <li>Isi data sesuai format yang disediakan</li>
                            <li>Kode supplier harus unik dan tidak boleh duplikat</li>
                            <li>Gunakan dropdown untuk tipe supplier dan status</li>
                            <li>Format email harus valid jika diisi</li>
                            <li>File maksimal 10MB dengan format .xlsx atau .xls</li>
                        </ul>
                    </div>
                    
                    <div class="form-group">
                        <label for="import_file">Pilih File Excel <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="import_file" name="import_file" accept=".xlsx,.xls" required>
                        <small class="text-muted">Format: .xlsx, .xls (Maksimal 10MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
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
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    height: 34px !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 32px !important;
    padding-left: 12px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}

.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #66afe9 !important;
    outline: 0 !important;
    box-shadow: inset 0 1px 1px rgba(0,0,0,.075), 0 0 8px rgba(102, 175, 233, .6) !important;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    @can('view suppliers')
    const table = $('#suppliers-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('suppliers.index') }}",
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
            { data: 'full_name', name: 'full_name' },
            { data: 'supplier_code', name: 'supplier_code' },
            { data: 'supplier_type', name: 'supplier_type' },
            { data: 'address', name: 'address' },
            { data: 'phone', name: 'phone' },
            { data: 'contact_person', name: 'contact_person' },
            { data: 'status', name: 'status' }
            @canany(['edit suppliers', 'delete suppliers'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('create suppliers')
    $('#create-supplier-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createSupplierModal').modal('hide');
                $('#create-supplier-form')[0].reset();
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

    @can('edit suppliers')
    $('#edit-supplier-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editSupplierModal').modal('hide');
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

    $(document).on('click', '.edit-supplier', function() {
        const id = $(this).data('id');
        const prefix = $(this).data('prefix');
        const supplier_name = $(this).data('supplier_name');
        const supplier_code = $(this).data('supplier_code');
        const supplier_type = $(this).data('supplier_type');
        const address = $(this).data('address');
        const phone = $(this).data('phone');
        const email = $(this).data('email');
        const contact_person = $(this).data('contact_person');
        const status = $(this).data('status');

        $('#edit_prefix').val(prefix).trigger('change');
        $('#edit_supplier_name').val(supplier_name);
        $('#edit_supplier_code').val(supplier_code);
        $('#edit_supplier_type').val(supplier_type).trigger('change');
        $('#edit_address').val(address);
        $('#edit_phone').val(phone);
        $('#edit_email').val(email);
        $('#edit_contact_person').val(contact_person);
        $('#edit_status').val(status).trigger('change');
        $('#edit-supplier-form').attr('action', "{{ route('suppliers.index') }}/" + id);
        $('#editSupplierModal').modal('show');
    });
    @endcan

    @can('delete suppliers')
    $(document).on('click', '.delete-supplier', function(e) {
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

    @can('create suppliers')
    $('#importForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengimpor...');
        
        $.ajax({
            url: "{{ route('suppliers.import') }}",
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                $('#importModal').modal('hide');
                $('#importForm')[0].reset();
                table.ajax.reload();
                
                let message = response.message;
                if (response.success_count > 0) {
                    message += `<br><strong>Berhasil:</strong> ${response.success_count} data`;
                }
                if (response.error_count > 0) {
                    message += `<br><strong>Gagal:</strong> ${response.error_count} data`;
                }
                
                Swal.fire({
                    icon: response.success ? 'success' : 'warning',
                    title: response.success ? 'Import Berhasil!' : 'Import Selesai dengan Peringatan',
                    html: message,
                    timer: response.success ? 3000 : null,
                    showConfirmButton: !response.success
                });
            },
            error: function(xhr) {
                let errorMessage = 'Gagal mengimpor data';
                
                if (xhr.responseJSON) {
                    errorMessage = xhr.responseJSON.message;
                    
                    if (xhr.responseJSON.errors && xhr.responseJSON.errors.length > 0) {
                        let errorDetails = '<br><br><strong>Detail Error:</strong><ul>';
                        xhr.responseJSON.errors.slice(0, 5).forEach(function(error) {
                            errorDetails += `<li>Baris ${error.row}: ${error.errors.join(', ')}</li>`;
                        });
                        if (xhr.responseJSON.errors.length > 5) {
                            errorDetails += `<li>... dan ${xhr.responseJSON.errors.length - 5} error lainnya</li>`;
                        }
                        errorDetails += '</ul>';
                        errorMessage += errorDetails;
                    }
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Import Gagal',
                    html: errorMessage,
                    width: '600px'
                });
            },
            complete: function() {
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });

    $('#importModal').on('hidden.bs.modal', function() {
        $('#importForm')[0].reset();
        $('#importForm').find('.is-invalid').removeClass('is-invalid');
        $('#importForm').find('.invalid-feedback').remove();
    });
    @endcan
});
</script>
@endpush