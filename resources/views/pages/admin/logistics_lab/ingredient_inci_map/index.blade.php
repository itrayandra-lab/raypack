@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view ingredient inci map')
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
            <h4><i class="fa fa-info-circle"></i> Informasi INCINAME</h4>
            <p><strong>Database INCINAME</strong> - Sistem ini menggabungkan breakdown komposisi, supplier, dan fungsi bahan:</p>
            <ul class="mb-0">
                <li><strong>Breakdown Komposisi</strong> - Persentase kandungan INCI dalam bahan baku</li>
                <li><strong>Mapping Supplier</strong> - Hubungan antara bahan master dengan supplier spesifik</li>
                <li><strong>INCI Name</strong> - Nama standar internasional kosmetik (input langsung)</li>
                <li><strong>Fungsi Spesifik</strong> - Fungsi INCI dalam formulasi produk</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create ingredient inci map')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createMapModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    
                    @can('create ingredient inci map')
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-download"></i> Import Data <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('ingredient-inci-map.download-template') }}"><i class="fa fa-file-excel-o text-success"></i> Download Template</a></li>
                            <li><a href="#" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload text-primary"></i> Import Data</a></li>
                        </ul>
                    </div>
                    @endcan
                </div>

                <table id="maps-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Bahan Master</th>
                            <th>Supplier</th>
                            <th>INCI Name</th>
                            <th>% Breakdown</th>
                            <th>Fungsi</th>
                            @canany(['edit ingredient inci map', 'delete ingredient inci map'])
                            <th>Action</th>
                            @else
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

@can('create ingredient inci map')
<!-- Create Modal -->
<div class="modal fade" id="createMapModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah INCINAME</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-map-form">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Bahan Master <span class="text-danger">*</span></label>
                                <select name="ingredient_master_id" class="form-control select2" required>
                                    <option value="">Pilih Bahan Master</option>
                                    @foreach(\App\Models\IngredientMaster::all() as $master)
                                        <option value="{{ $master->id }}">{{ $master->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-control select2" required>
                                    <option value="">Pilih Supplier</option>
                                    @foreach(\App\Models\Supplier::all() as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>INCI Name <span class="text-danger">*</span></label>
                                <input type="text" name="inci_name" class="form-control" placeholder="Nama INCI standar internasional" required>
                                <small class="text-muted">Contoh: Aqua, Glycerin, Niacinamide</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Percentage Breakdown (%) <span class="text-danger">*</span></label>
                                <input type="number" name="percentage_breakdown" class="form-control" placeholder="0.00" min="0" max="100" step="0.01" required>
                                <small class="text-muted">Persentase kandungan INCI dalam bahan</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Fungsi Bahan <span class="text-danger">*</span></label>
                        <select name="function_id" class="form-control select2" required>
                            <option value="">Pilih Fungsi</option>
                            @foreach(\App\Models\IngredientFunction::all() as $function)
                                <option value="{{ $function->id }}">{{ $function->function_name }}</option>
                            @endforeach
                        </select>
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

@can('edit ingredient inci map')
<!-- Edit Modal -->
<div class="modal fade" id="editMapModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit INCINAME</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-map-form">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Bahan Master <span class="text-danger">*</span></label>
                                <select name="ingredient_master_id" id="edit_ingredient_master_id" class="form-control select2" required>
                                    <option value="">Pilih Bahan Master</option>
                                    @foreach(\App\Models\IngredientMaster::all() as $master)
                                        <option value="{{ $master->id }}">{{ $master->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="edit_supplier_id" class="form-control select2" required>
                                    <option value="">Pilih Supplier</option>
                                    @foreach(\App\Models\Supplier::all() as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>INCI Name <span class="text-danger">*</span></label>
                                <input type="text" name="inci_name" id="edit_inci_name" class="form-control" placeholder="Nama INCI standar internasional" required>
                                <small class="text-muted">Contoh: Aqua, Glycerin, Niacinamide</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Percentage Breakdown (%) <span class="text-danger">*</span></label>
                                <input type="number" name="percentage_breakdown" id="edit_percentage_breakdown" class="form-control" placeholder="0.00" min="0" max="100" step="0.01" required>
                                <small class="text-muted">Persentase kandungan INCI dalam bahan</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Fungsi Bahan <span class="text-danger">*</span></label>
                        <select name="function_id" id="edit_function_id" class="form-control select2" required>
                            <option value="">Pilih Fungsi</option>
                            @foreach(\App\Models\IngredientFunction::all() as $function)
                                <option value="{{ $function->id }}">{{ $function->function_name }}</option>
                            @endforeach
                        </select>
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

<!-- View Modal -->
<div class="modal fade" id="viewMapModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Detail INCINAME</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="view-map-content">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@can('create ingredient inci map')
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="importModalLabel">
                    <i class="fa fa-upload"></i> Import Data INCI Name Mapping
                </h4>
            </div>
            <form id="importForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h5><i class="fa fa-info-circle"></i> Petunjuk Import:</h5>
                        <ul class="mb-0">
                            <li>Download template Excel terlebih dahulu</li>
                            <li>Isi data sesuai format yang disediakan</li>
                            <li>Nama bahan, supplier, dan fungsi harus sudah ada dalam sistem</li>
                            <li>Kombinasi bahan + supplier + INCI name harus unik</li>
                            <li>Persentase breakdown dalam format desimal (contoh: 98.50)</li>
                            <li>Gunakan dropdown untuk memudahkan input</li>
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
    min-height: 34px !important;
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

    @can('view ingredient inci map')
    const table = $('#maps-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('ingredient-inci-map.index') }}",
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
            { data: 'ingredient_name', name: 'ingredient_name' },
            { data: 'supplier_name', name: 'supplier_name' },
            { data: 'inci_name', name: 'inci_name' },
            { data: 'percentage_display', name: 'percentage_breakdown' },
            { data: 'function_name', name: 'function_name' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
    @endcan

    @can('create ingredient inci map')
    $('#create-map-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: "{{ route('ingredient-inci-map.store') }}",
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createMapModal').modal('hide');
                $('#create-map-form')[0].reset();
                $('.select2').val(null).trigger('change');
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
                        text: 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });
    @endcan

    $(document).on('click', '.view-map', function() {
        const id = $(this).data('id');
        
        $.ajax({
            url: "{{ route('ingredient-inci-map.index') }}/" + id,
            method: 'GET',
            success: function(data) {
                // Format percentage without .00 for whole numbers
                const percentage = parseFloat(data.percentage_breakdown);
                const formattedPercentage = (percentage === Math.floor(percentage)) ? percentage.toFixed(0) : percentage.toFixed(2);
                
                let content = `
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr><td><strong>Bahan Master:</strong></td><td>${data.ingredient_master ? data.ingredient_master.name : '-'}</td></tr>
                                <tr><td><strong>Supplier:</strong></td><td>${data.supplier ? data.supplier.supplier_name : '-'}</td></tr>
                                <tr><td><strong>INCI Name:</strong></td><td>${data.inci_name}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr><td><strong>Percentage:</strong></td><td><span class="badge badge-info">${formattedPercentage}%</span></td></tr>
                                <tr><td><strong>Fungsi:</strong></td><td>${data.ingredient_function ? data.ingredient_function.function_name : '-'}</td></tr>
                                <tr><td><strong>Dibuat:</strong></td><td>${new Date(data.created_at).toLocaleDateString('id-ID')}</td></tr>
                            </table>
                        </div>
                    </div>
                `;
                
                $('#view-map-content').html(content);
                $('#viewMapModal').modal('show');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat detail data'
                });
            }
        });
    });

    @can('edit ingredient inci map')
    $(document).on('click', '.edit-map', function() {
        const id = $(this).data('id');
        
        $.ajax({
            url: "{{ route('ingredient-inci-map.index') }}/" + id,
            method: 'GET',
            success: function(data) {
                // Format percentage without .00 for whole numbers
                const percentage = parseFloat(data.percentage_breakdown);
                const formattedPercentage = (percentage === Math.floor(percentage)) ? percentage.toFixed(0) : percentage.toFixed(2);
                
                $('#edit_ingredient_master_id').val(data.ingredient_master_id).trigger('change');
                $('#edit_supplier_id').val(data.supplier_id).trigger('change');
                $('#edit_inci_name').val(data.inci_name);
                $('#edit_percentage_breakdown').val(formattedPercentage);
                $('#edit_function_id').val(data.function_id).trigger('change');
                
                $('#edit-map-form').attr('action', "{{ route('ingredient-inci-map.index') }}/" + id);
                $('#editMapModal').modal('show');
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat data untuk edit'
                });
            }
        });
    });

    $('#edit-map-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editMapModal').modal('hide');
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
                        text: 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });
    @endcan

    @can('delete ingredient inci map')
    $(document).on('click', '.delete-map', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        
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
                    url: "{{ route('ingredient-inci-map.index') }}/" + id,
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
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

    // Reset forms when modals are hidden
    @can('create ingredient inci map')
    $('#createMapModal').on('hidden.bs.modal', function() {
        $('#create-map-form')[0].reset();
        $('.select2').val(null).trigger('change');
    });
    @endcan

    @can('edit ingredient inci map')
    $('#editMapModal').on('hidden.bs.modal', function() {
        $('#edit-map-form')[0].reset();
        $('.select2').val(null).trigger('change');
    });
    @endcan

    @can('create ingredient inci map')
    $('#importForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengimpor...');
        
        $.ajax({
            url: "{{ route('ingredient-inci-map.import') }}",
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