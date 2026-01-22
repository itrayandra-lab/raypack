@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view warehouses')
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
            <h4><i class="fa fa-info-circle"></i> Informasi Gudang</h4>
            <p><strong>Gudang</strong> adalah lokasi penyimpanan fisik di pabrik untuk berbagai jenis material dan produk. Setiap gudang memiliki tipe dan fungsi spesifik:</p>
            <ul class="mb-0">
                <li><strong>Raw Material</strong> - Penyimpanan bahan baku</li>
                <li><strong>Finished Goods</strong> - Penyimpanan produk jadi</li>
                <li><strong>Packaging</strong> - Penyimpanan kemasan</li>
                <li><strong>Work In Process</strong> - Area produksi sementara</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create warehouses')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createWarehouseModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                </div>

                <table id="warehouses-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Gudang</th>
                            <th>Kode</th>
                            <th>Tipe</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            @canany(['edit warehouses', 'delete warehouses'])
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

@can('create warehouses')
<div class="modal fade" id="createWarehouseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Gudang</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-warehouse-form" action="{{ route('warehouses.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Gudang <span class="text-danger">*</span></label>
                                <input type="text" name="wh_name" class="form-control" placeholder="Masukkan nama gudang" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Gudang <span class="text-danger">*</span></label>
                                <input type="text" name="code_wh" class="form-control" placeholder="Contoh: GBB, GBJ" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Gudang <span class="text-danger">*</span></label>
                                <select name="type" class="form-control" required>
                                    <option value="">Pilih Tipe</option>
                                    <option value="Raw Material">Raw Material</option>
                                    <option value="Finished Goods">Finished Goods</option>
                                    <option value="Packaging">Packaging</option>
                                    <option value="Work In Process">Work In Process</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Lokasi <span class="text-danger">*</span></label>
                        <input type="text" name="location" class="form-control" placeholder="Contoh: Lt. 1 Sayap Barat" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Deskripsi gudang"></textarea>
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

@can('edit warehouses')
<div class="modal fade" id="editWarehouseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Gudang</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-warehouse-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Gudang <span class="text-danger">*</span></label>
                                <input type="text" name="wh_name" id="edit_wh_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Gudang <span class="text-danger">*</span></label>
                                <input type="text" name="code_wh" id="edit_code_wh" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Gudang <span class="text-danger">*</span></label>
                                <select name="type" id="edit_type" class="form-control" required>
                                    <option value="">Pilih Tipe</option>
                                    <option value="Raw Material">Raw Material</option>
                                    <option value="Finished Goods">Finished Goods</option>
                                    <option value="Packaging">Packaging</option>
                                    <option value="Work In Process">Work In Process</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_status" class="form-control" required>
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Lokasi <span class="text-danger">*</span></label>
                        <input type="text" name="location" id="edit_location" class="form-control" required>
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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    @can('view warehouses')
    const table = $('#warehouses-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('warehouses.index') }}",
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
            { data: 'wh_name', name: 'wh_name' },
            { data: 'code_wh', name: 'code_wh' },
            { data: 'type', name: 'type' },
            { data: 'location', name: 'location' },
            { data: 'status', name: 'status' }
            @canany(['edit warehouses', 'delete warehouses'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('create warehouses')
    $('#create-warehouse-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createWarehouseModal').modal('hide');
                $('#create-warehouse-form')[0].reset();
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

    @can('edit warehouses')
    $('#edit-warehouse-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editWarehouseModal').modal('hide');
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

    $(document).on('click', '.edit-warehouse', function() {
        const id = $(this).data('id');
        const wh_name = $(this).data('wh_name');
        const code_wh = $(this).data('code_wh');
        const type = $(this).data('type');
        const location = $(this).data('location');
        const description = $(this).data('description');
        const status = $(this).data('status');

        $('#edit_wh_name').val(wh_name);
        $('#edit_code_wh').val(code_wh);
        $('#edit_type').val(type);
        $('#edit_location').val(location);
        $('#edit_description').val(description);
        $('#edit_status').val(status);
        $('#edit-warehouse-form').attr('action', "{{ route('warehouses.index') }}/" + id);
        $('#editWarehouseModal').modal('show');
    });
    @endcan

    @can('delete warehouses')
    $(document).on('click', '.delete-warehouse', function(e) {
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
});
</script>
@endpush