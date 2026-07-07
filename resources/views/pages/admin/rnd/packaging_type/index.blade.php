@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> Informasi Master Kemasan</h4>
            <p><strong>Master Kemasan</strong> adalah data standar jenis kemasan yang digunakan untuk request sampel produk. Kemasan dibagi menjadi:</p>
            <ul class="mb-0">
                <li><strong>Primary</strong> - Kemasan yang langsung bersentuhan dengan produk (bottle, tube, jar)</li>
                <li><strong>Secondary</strong> - Kemasan pelindung atau pembungkus (box, pouch, label)</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createPackagingModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                </div>

                <table id="packaging-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Package Name / Nama Kemasan</th>
                            <th>Material / Bahan</th>
                            <th>Capacity / Kapasitas</th>
                            <th>Type / Tipe</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="createPackagingModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h4 class="modal-title"><i class="fa fa-plus-circle"></i> Tambah Master Kemasan</h4>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-packaging-form" action="{{ route('packaging-types.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h5 class="card-title mb-0"><i class="fa fa-info-circle"></i> Informasi Dasar</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Package Name / Nama Kemasan <span class="text-danger">*</span></label>
                                        <input type="text" name="package_name" class="form-control" placeholder="Contoh: Bottle Amber, Ivory Box Glossy" required>
                                        <small class="text-muted">Masukkan nama kemasan yang jelas dan deskriptif</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Material / Bahan <span class="text-danger">*</span></label>
                                        <select name="material_id" class="form-control select2" required>
                                            <option value="">Pilih Material</option>
                                            @foreach($materials as $material)
                                                <option value="{{ $material->id }}">{{ $material->name }}</option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">
                                            <a href="#" id="manage-materials" class="text-primary">
                                                <i class="fa fa-cog"></i> Tidak ada data? Kelola Material
                                            </a>
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <label>Type / Tipe Kemasan <span class="text-danger">*</span></label>
                                        <select name="type" class="form-control select2" required>
                                            <option value="">Pilih Tipe</option>
                                            <option value="Primary Master">Primary Master (Kemasan Utama)</option>
                                            <option value="Secondary Master">Secondary Master (Kemasan Pelindung)</option>
                                        </select>
                                        <small class="text-muted">Primary Master: langsung bersentuhan dengan produk | Secondary Master: kemasan pelindung</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h5 class="card-title mb-0"><i class="fa fa-balance-scale"></i> Informasi Kapasitas</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Capacity Value / Nilai Kapasitas</label>
                                        <input type="number" name="capacity_value" class="form-control" step="0.01" min="0" placeholder="Contoh: 20, 50, 100">
                                        <small class="text-muted">Masukkan nilai numerik kapasitas (opsional)</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>UOM / Satuan</label>
                                        <select name="uom_id" class="form-control select2">
                                            <option value="">Pilih Satuan</option>
                                            @foreach($uoms as $uom)
                                                <option value="{{ $uom->id }}">{{ $uom->name }} ({{ $uom->symbol }})</option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">
                                            <a href="#" id="manage-uoms" class="text-primary">
                                                <i class="fa fa-cog"></i> Tidak ada data? Kelola UOM
                                            </a>
                                        </small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Legacy Capacity / Kapasitas Lama</label>
                                        <input type="text" name="capacity" class="form-control" placeholder="Contoh: 20ml, 50g (opsional)">
                                        <small class="text-muted">Untuk data lama yang belum terpisah (opsional)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editPackagingModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h4 class="modal-title"><i class="fa fa-edit"></i> Edit Master Kemasan</h4>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-packaging-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h5 class="card-title mb-0"><i class="fa fa-info-circle"></i> Informasi Dasar</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Package Name / Nama Kemasan <span class="text-danger">*</span></label>
                                        <input type="text" name="package_name" id="edit_package_name" class="form-control" required>
                                        <small class="text-muted">Masukkan nama kemasan yang jelas dan deskriptif</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Material / Bahan <span class="text-danger">*</span></label>
                                        <select name="material_id" id="edit_material_id" class="form-control select2" required>
                                            <option value="">Pilih Material</option>
                                            @foreach($materials as $material)
                                                <option value="{{ $material->id }}">{{ $material->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Type / Tipe Kemasan <span class="text-danger">*</span></label>
                                        <select name="type" id="edit_type" class="form-control select2" required>
                                            <option value="">Pilih Tipe</option>
                                            <option value="Primary Master">Primary Master (Kemasan Utama)</option>
                                            <option value="Secondary Master">Secondary Master (Kemasan Pelindung)</option>
                                        </select>
                                        <small class="text-muted">Primary Master: langsung bersentuhan dengan produk | Secondary Master: kemasan pelindung</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h5 class="card-title mb-0"><i class="fa fa-balance-scale"></i> Informasi Kapasitas</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Capacity Value / Nilai Kapasitas</label>
                                        <input type="number" name="capacity_value" id="edit_capacity_value" class="form-control" step="0.01" min="0" placeholder="Contoh: 20, 50, 100">
                                        <small class="text-muted">Masukkan nilai numerik kapasitas (opsional)</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>UOM / Satuan</label>
                                        <select name="uom_id" id="edit_uom_id" class="form-control select2">
                                            <option value="">Pilih Satuan</option>
                                            @foreach($uoms as $uom)
                                                <option value="{{ $uom->id }}">{{ $uom->name }} ({{ $uom->symbol }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Legacy Capacity / Kapasitas Lama</label>
                                        <input type="text" name="capacity" id="edit_capacity" class="form-control" placeholder="Contoh: 20ml, 50g (opsional)">
                                        <small class="text-muted">Untuk data lama yang belum terpisah (opsional)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fa fa-save"></i> Update Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Material Management Modal -->
<div class="modal fade" id="materialModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Kelola Material / Bahan</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> 
                    <strong>Petunjuk:</strong> Klik tombol <span class="badge badge-success">Pilih</span> untuk memilih material dan langsung menggunakannya di form kemasan.
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <button class="btn btn-success btn-sm" id="add-material-btn">
                            <i class="fa fa-plus"></i> Tambah Material
                        </button>
                    </div>
                </div>
                <table id="material-table" class="table table-striped table-bordered" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Material</th>
                            <th>Deskripsi</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Material Modal -->
<div class="modal fade" id="materialFormModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="materialFormTitle">Tambah Material</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="material-form">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Material <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="material_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="material_description" class="form-control" rows="3"></textarea>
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

<!-- UOM Management Modal -->
<div class="modal fade" id="uomModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Kelola Satuan (UOM)</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> 
                    <strong>Petunjuk:</strong> Klik tombol <span class="badge badge-success">Pilih</span> untuk memilih satuan dan langsung menggunakannya di form kemasan.
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <button class="btn btn-success btn-sm" id="add-uom-btn">
                            <i class="fa fa-plus"></i> Tambah Satuan
                        </button>
                    </div>
                </div>
                <table id="uom-table" class="table table-striped table-bordered" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Satuan</th>
                            <th>Simbol</th>
                            <th>Deskripsi</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit UOM Modal -->
<div class="modal fade" id="uomFormModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="uomFormTitle">Tambah Satuan</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="uom-form">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Satuan <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="uom_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Simbol</label>
                        <input type="text" name="symbol" id="uom_symbol" class="form-control" placeholder="Contoh: ml, g, kg">
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" id="uom_description" class="form-control" rows="3"></textarea>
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
    // Setup CSRF token for all AJAX requests
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    $('.select2').select2({
        width: '100%'
    });

    const table = $('#packaging-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('packaging-types.index') }}",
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
            { data: 'package_name', name: 'package_name' },
            { data: 'material_name', name: 'material_name' },
            { data: 'capacity_display', name: 'capacity_display' },
            { data: 'type_badge', name: 'type_badge', orderable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    $('#create-packaging-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createPackagingModal').modal('hide');
                $('#create-packaging-form')[0].reset();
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
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });

    $('#edit-packaging-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editPackagingModal').modal('hide');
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

    $(document).on('click', '.edit-packaging', function() {
        const id = $(this).data('id');
        const package_name = $(this).data('package_name');
        const material_id = $(this).data('material_id');
        const capacity = $(this).data('capacity');
        const capacity_value = $(this).data('capacity_value');
        const uom_id = $(this).data('uom_id');
        const type = $(this).data('type');

        $('#edit_package_name').val(package_name);
        $('#edit_material_id').val(material_id).trigger('change');
        $('#edit_capacity').val(capacity);
        $('#edit_capacity_value').val(capacity_value);
        $('#edit_uom_id').val(uom_id).trigger('change');
        $('#edit_type').val(type).trigger('change');
        $('#edit-packaging-form').attr('action', "{{ route('packaging-types.index') }}/" + id);
        $('#editPackagingModal').modal('show');
    });

    $(document).on('click', '.delete-packaging', function(e) {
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

    // Material Management
    $('#manage-materials').on('click', function(e) {
        e.preventDefault();
        $('#materialModal').modal('show');
        loadMaterialTable();
    });

    function loadMaterialTable() {
        if ($.fn.DataTable.isDataTable('#material-table')) {
            $('#material-table').DataTable().destroy();
        }
        
        $('#material-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('materials.index') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'description', name: 'description' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });
    }

    $('#add-material-btn').on('click', function() {
        $('#materialFormTitle').text('Tambah Material');
        $('#material-form')[0].reset();
        $('#material-form').attr('action', "{{ route('materials.store') }}");
        $('#material-form').attr('method', 'POST');
        $('#materialFormModal').modal('show');
    });

    $('#material-form').on('submit', function(e) {
        e.preventDefault();
        
        const isEdit = $(this).attr('method') === 'PUT';
        
        $.ajax({
            url: this.action,
            method: isEdit ? 'PUT' : 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#materialFormModal').modal('hide');
                $('#material-table').DataTable().ajax.reload();
                refreshMaterialDropdown();
                
                // If it's a new material (not edit), ask if user wants to select it
                if (!isEdit && response.data) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Material Berhasil Ditambahkan',
                        text: 'Apakah Anda ingin menggunakan material "' + response.data.name + '" untuk kemasan ini?',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Gunakan',
                        cancelButtonText: 'Tidak',
                        confirmButtonColor: '#28a745'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Auto-select the newly created material
                            setTimeout(function() {
                                $('select[name="material_id"]').val(response.data.id).trigger('change');
                                $('#materialModal').modal('hide');
                            }, 500);
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 2000
                    });
                }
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
                }
            }
        });
    });

    $(document).on('click', '.select-material', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        
        // Set the selected material in both create and edit forms
        $('select[name="material_id"]').val(id).trigger('change');
        
        // Close the material modal
        $('#materialModal').modal('hide');
        
        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'Material Dipilih',
            text: 'Material "' + name + '" telah dipilih',
            timer: 1500,
            showConfirmButton: false
        });
    });

    $(document).on('click', '.edit-material', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const description = $(this).data('description');

        $('#materialFormTitle').text('Edit Material');
        $('#material_name').val(name);
        $('#material_description').val(description);
        $('#material-form').attr('action', "{{ route('materials.index') }}/" + id);
        $('#material-form').attr('method', 'PUT');
        $('#materialFormModal').modal('show');
    });

    $(document).on('click', '.delete-material', function() {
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
                    url: "{{ route('materials.index') }}/" + id,
                    method: 'DELETE',
                    success: function(response) {
                        $('#material-table').DataTable().ajax.reload();
                        refreshMaterialDropdown();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000
                        });
                    }
                });
            }
        });
    });

    function refreshMaterialDropdown() {
        $.get("{{ route('materials.list') }}", function(materials) {
            const materialSelects = $('select[name="material_id"]');
            materialSelects.empty().append('<option value="">Pilih Material</option>');
            
            materials.forEach(function(material) {
                materialSelects.append('<option value="' + material.id + '">' + material.name + '</option>');
            });
        });
    }

    // UOM Management
    $('#manage-uoms').on('click', function(e) {
        e.preventDefault();
        $('#uomModal').modal('show');
        loadUomTable();
    });

    function loadUomTable() {
        if ($.fn.DataTable.isDataTable('#uom-table')) {
            $('#uom-table').DataTable().destroy();
        }
        
        $('#uom-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('uoms.index') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'name', name: 'name' },
                { data: 'symbol', name: 'symbol' },
                { data: 'description', name: 'description' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });
    }

    $(document).on('click', '.select-uom', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const symbol = $(this).data('symbol');
        
        // Set the selected UOM in both create and edit forms
        $('select[name="uom_id"]').val(id).trigger('change');
        
        // Close the UOM modal
        $('#uomModal').modal('hide');
        
        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'UOM Dipilih',
            text: 'Satuan "' + name + ' (' + symbol + ')" telah dipilih',
            timer: 1500,
            showConfirmButton: false
        });
    });

    $('#add-uom-btn').on('click', function() {
        $('#uomFormTitle').text('Tambah Satuan');
        $('#uom-form')[0].reset();
        $('#uom-form').attr('action', "{{ route('uoms.store') }}");
        $('#uom-form').attr('method', 'POST');
        $('#uomFormModal').modal('show');
    });

    $('#uom-form').on('submit', function(e) {
        e.preventDefault();
        
        const isEdit = $(this).attr('method') === 'PUT';
        
        $.ajax({
            url: this.action,
            method: isEdit ? 'PUT' : 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#uomFormModal').modal('hide');
                $('#uom-table').DataTable().ajax.reload();
                refreshUomDropdown();
                
                // If it's a new UOM (not edit), ask if user wants to select it
                if (!isEdit && response.data) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Satuan Berhasil Ditambahkan',
                        text: 'Apakah Anda ingin menggunakan satuan "' + response.data.name + '" untuk kemasan ini?',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Gunakan',
                        cancelButtonText: 'Tidak',
                        confirmButtonColor: '#28a745'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Auto-select the newly created UOM
                            setTimeout(function() {
                                $('select[name="uom_id"]').val(response.data.id).trigger('change');
                                $('#uomModal').modal('hide');
                            }, 500);
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 2000
                    });
                }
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
                }
            }
        });
    });

    $(document).on('click', '.edit-uom', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const symbol = $(this).data('symbol');
        const description = $(this).data('description');

        $('#uomFormTitle').text('Edit Satuan');
        $('#uom_name').val(name);
        $('#uom_symbol').val(symbol);
        $('#uom_description').val(description);
        $('#uom-form').attr('action', "{{ route('uoms.index') }}/" + id);
        $('#uom-form').attr('method', 'PUT');
        $('#uomFormModal').modal('show');
    });

    $(document).on('click', '.delete-uom', function() {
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
                    url: "{{ route('uoms.index') }}/" + id,
                    method: 'DELETE',
                    success: function(response) {
                        $('#uom-table').DataTable().ajax.reload();
                        refreshUomDropdown();
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 2000
                        });
                    }
                });
            }
        });
    });

    function refreshUomDropdown() {
        $.get("{{ route('uoms.list') }}", function(uoms) {
            const uomSelects = $('select[name="uom_id"]');
            uomSelects.empty().append('<option value="">Pilih Satuan</option>');
            
            uoms.forEach(function(uom) {
                uomSelects.append('<option value="' + uom.id + '">' + uom.name + ' (' + uom.symbol + ')</option>');
            });
        });
    }
});
</script>
@endpush