@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view product categories')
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
        <!-- Info Alert -->
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> Informasi Kategori Produk</h4>
            <p><strong>Kategori Produk</strong> adalah sistem hierarkis untuk mengklasifikasikan produk kosmetik berdasarkan jenis dan fungsinya. 
            Sistem ini membantu dalam:</p>
            <ul class="mb-0">
                <li><strong>Organisasi Produk</strong> - Mengelompokkan produk berdasarkan kategori utama (Skincare, Haircare, dll)</li>
                <li><strong>Sub-Kategori Spesifik</strong> - Pembagian lebih detail (Serum, Face Wash, Moisturizer, dll)</li>
                <li><strong>Standar BPOM</strong> - Referensi kategori sesuai dengan regulasi BPOM</li>
                <li><strong>Kode Produk</strong> - Sistem koding untuk identifikasi cepat (SC-SRM = Skincare-Serum)</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create product categories')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createCategoryModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    @can('create product categories')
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

                <table id="categories-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Parent Kategori</th>
                            <th>Kode</th>
                            <th>Kategori BPOM</th>
                            <th>Deskripsi</th>
                            @if(auth()->user()->can('edit product categories') || auth()->user()->can('delete product categories'))
                            <th>Action</th>
                            @endif
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@can('create product categories')
<div class="modal fade" id="createCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Kategori Produk</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-category-form" action="{{ route('product-categories.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Kategori <span class="text-danger">*</span></label>
                                <input type="text" name="category_name" class="form-control" placeholder="Masukkan nama kategori" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Parent Kategori</label>
                                <select name="parent_id" class="form-control">
                                    <option value="">Kategori Utama</option>
                                    @foreach($mainCategories as $category)
                                        <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Kosongkan jika ini adalah kategori utama</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Kategori <span class="text-danger">*</span></label>
                                <input type="text" name="code_cat" class="form-control" placeholder="Contoh: SC, SC-SRM" required>
                                <small class="text-muted">Contoh: SC (Skincare), SC-SRM (Skincare-Serum)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kategori BPOM</label>
                                <input type="text" name="bpom_category" class="form-control" placeholder="Referensi kategori BPOM">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Penjelasan teknis kategori"></textarea>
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
@endcan

@can('edit product categories')
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Kategori Produk</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-category-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Kategori <span class="text-danger">*</span></label>
                                <input type="text" name="category_name" id="edit_category_name" class="form-control" placeholder="Masukkan nama kategori" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Parent Kategori</label>
                                <select name="parent_id" id="edit_parent_id" class="form-control">
                                    <option value="">Kategori Utama</option>
                                    @foreach($mainCategories as $category)
                                        <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Kosongkan jika ini adalah kategori utama</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Kategori <span class="text-danger">*</span></label>
                                <input type="text" name="code_cat" id="edit_code_cat" class="form-control" placeholder="Contoh: SC, SC-SRM" required>
                                <small class="text-muted">Contoh: SC (Skincare), SC-SRM (Skincare-Serum)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kategori BPOM</label>
                                <input type="text" name="bpom_category" id="edit_bpom_category" class="form-control" placeholder="Referensi kategori BPOM">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3" placeholder="Penjelasan teknis kategori"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                        <i class="fa fa-save"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('create product categories')
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Import Data Kategori Produk</h4>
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
                        <small class="text-muted">Format yang didukung: .xlsx, .xls (Maksimal 5MB)</small>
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
@endcannot
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    @if(auth()->user()->can('view product categories'))
    const table = $('#categories-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('product-categories.index') }}",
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
            { data: 'category_name', name: 'category_name' },
            { data: 'parent_id', name: 'parent_id' },
            { data: 'code_cat', name: 'code_cat' },
            { data: 'bpom_category', name: 'bpom_category' },
            { data: 'description', name: 'description' }
            @if(auth()->user()->can('edit product categories') || auth()->user()->can('delete product categories'))
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endif
        ],
        order: [[2, 'asc'], [1, 'asc']]
    });
    @endif

    @if(auth()->user()->can('create product categories'))
    $('#create-category-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createCategoryModal').modal('hide');
                $('#create-category-form')[0].reset();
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
    @endif

    @if(auth()->user()->can('edit product categories'))
    $('#edit-category-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editCategoryModal').modal('hide');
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

    $(document).on('click', '.edit-category', function() {
        const id = $(this).data('id');
        const category_name = $(this).data('category_name');
        const parent_id = $(this).data('parent_id');
        const code_cat = $(this).data('code_cat');
        const bpom_category = $(this).data('bpom_category');
        const description = $(this).data('description');

        $('#edit_category_name').val(category_name);
        $('#edit_parent_id').val(parent_id);
        $('#edit_code_cat').val(code_cat);
        $('#edit_bpom_category').val(bpom_category);
        $('#edit_description').val(description);
        $('#edit-category-form').attr('action', "{{ route('product-categories.index') }}/" + id);
        $('#editCategoryModal').modal('show');
    });
    @endif

    @if(auth()->user()->can('delete product categories'))
    $(document).on('click', '.delete-category', function(e) {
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
    @endif

    @if(auth()->user()->can('create product categories'))
    function loadImportInstructions() {
        $.get('{{ route('product-categories.import.instructions') }}')
            .done(function(response) {
                const instructionsList = $('#import-instructions');
                instructionsList.empty();
                response.instructions.forEach(function(instruction) {
                    instructionsList.append('<li>' + instruction + '</li>');
                });
            });
    }

    $('#importModal').on('show.bs.modal', function() {
        loadImportInstructions();
    });

    $('#download-template-btn, #download-template-modal-btn').on('click', function() {
        window.location.href = '{{ route('product-categories.template.download') }}';
    });

    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route('product-categories.import') }}',
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#importModal').modal('hide');
                $('#import-form')[0].reset();
                table.ajax.reload();
                
                let message = response.message;
                if (response.data && response.data.errors && response.data.errors.length > 0) {
                    message += '<br><br><strong>Detail Error:</strong><ul>';
                    response.data.errors.forEach(function(error) {
                        message += '<li>Baris ' + error.row + ': ' + error.errors.join(', ') + '</li>';
                    });
                    message += '</ul>';
                }
                
                Swal.fire({
                    icon: response.data && response.data.error_count > 0 ? 'warning' : 'success',
                    title: 'Import Selesai',
                    html: message,
                    confirmButtonText: 'OK'
                });
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error Import',
                    text: xhr.responseJSON?.message || 'Terjadi kesalahan saat import'
                });
            },
            complete: function() {
                btn.prop('disabled', false).html(originalText);
            }
        });
    });
    @endif
});
</script>
@endpush