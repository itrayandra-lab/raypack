@extends('layouts.admin.app')
@section('title', $page)
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Manajemen {{ $page }}</h3>
                </div>
                <div class="panel-body">
                    @can('create supplier')
                        <div class="panel-action">
                            <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createSupplierModal" id="create-supplier-btn">
                                <i class="fa fa-plus"></i> <span>Tambah Data</span>
                            </button>
                            @can('import supplier')
                                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importSupplierModal" id="import-supplier-btn">
                                    <i class="fa fa-upload"></i> <span>Impor Excel</span>
                                </button>
                            @endcan
                        </div>
                    @else
                        <div class="panel-action">
                            <p class="text-muted">Anda tidak memiliki izin untuk menambah data supplier.</p>
                        </div>
                    @endcan

                    @can('view supplier')
                        <table id="suppliers-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tipe Supplier</th>
                                    <th>Nama</th>
                                    <th>Tipe</th>
                                    <th>Telepon</th>
                                    <th>Email</th>
                                    <th>Alamat</th>
                                    <th>Kode</th>
                                    <th>Dibuat Pada</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    @else
                        <p class="text-danger">Anda tidak memiliki izin untuk melihat data supplier.</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <!-- Create Supplier Modal -->
    <div class="modal fade" id="createSupplierModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Tambah Supplier</h4>
                </div>
                <form id="create-supplier-form" action="{{ route('supplier.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Tipe Supplier</label>
                            <select name="supplier_type" class="form-control" required>
                                <option value="raw_material">Bahan Baku</option>
                                <option value="packaging">Kemasan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama supplier" required>
                        </div>
                        <div class="form-group">
                            <label>Tipe</label>
                            <select name="type" class="form-control" required>
                                <option value="internal">Internal</option>
                                <option value="external">Eksternal</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" name="phone" class="form-control" placeholder="Masukkan nomor telepon">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="Masukkan email">
                        </div>
                        <div class="form-group">
                            <label>Alamat</label>
                            <textarea name="address" class="form-control" placeholder="Masukkan alamat"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Kode</label>
                            <input type="text" name="code" class="form-control" placeholder="Masukkan kode supplier" required>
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

    <!-- Edit Supplier Modal -->
    <div class="modal fade" id="editSupplierModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Edit Supplier</h4>
                </div>
                <form id="edit-supplier-form" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Tipe Supplier</label>
                            <select name="supplier_type" id="edit_supplier_type" class="form-control" required>
                                <option value="raw_material">Bahan Baku</option>
                                <option value="packaging">Kemasan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="name" id="edit_name" class="form-control" placeholder="Masukkan nama supplier" required>
                        </div>
                        <div class="form-group">
                            <label>Tipe</label>
                            <select name="type" id="edit_type" class="form-control" required>
                                <option value="internal">Internal</option>
                                <option value="external">Eksternal</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control" placeholder="Masukkan nomor telepon">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control" placeholder="Masukkan email">
                        </div>
                        <div class="form-group">
                            <label>Alamat</label>
                            <textarea name="address" id="edit_address" class="form-control" placeholder="Masukkan alamat"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Kode</label>
                            <input type="text" name="code" id="edit_code" class="form-control" placeholder="Masukkan kode supplier" required>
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

    <!-- Import Supplier Modal -->
    <div class="modal fade" id="importSupplierModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Impor Supplier dari Excel</h4>
                </div>
                <form id="import-supplier-form" action="{{ route('supplier.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Pilih File Excel</label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                            <p class="help-block">
                                <strong>Keterangan:</strong><br>
                                - File harus dalam format .xlsx atau .xls.<br>
                                - Kolom A: <strong>Tipe Supplier</strong> (raw_material atau packaging).<br>
                                - Kolom B: <strong>Nama</strong> (wajib).<br>
                                - Kolom C: <strong>Tipe</strong> (internal atau external).<br>
                                - Kolom D: <strong>Telepon</strong> (opsional).<br>
                                - Kolom E: <strong>Email</strong> (opsional).<br>
                                - Kolom F: <strong>Alamat</strong> (opsional).<br>
                                - Kolom G: <strong>Kode</strong> (wajib, harus unik).<br>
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
            const table = $('#suppliers-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('supplier.index') }}',
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'supplier_type', name: 'supplier_type' },
                    { data: 'name', name: 'name' },
                    { data: 'type', name: 'type' },
                    { data: 'phone', name: 'phone' },
                    { data: 'email', name: 'email' },
                    { data: 'address', name: 'address' },
                    { data: 'code', name: 'code' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $('#create-supplier-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#create-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#createSupplierModal').modal('hide');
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

            $(document).on('click', '.edit-supplier', function() {
                var supplierId = $(this).data('id');
                var supplier_type = $(this).data('supplier_type');
                var name = $(this).data('name');
                var type = $(this).data('type');
                var phone = $(this).data('phone');
                var email = $(this).data('email');
                var address = $(this).data('address');
                var code = $(this).data('code');

                $('#edit-supplier-form').attr('action', '/portal/supplier/' + supplierId);
                $('#edit_supplier_type').val(supplier_type);
                $('#edit_name').val(name);
                $('#edit_type').val(type);
                $('#edit_phone').val(phone);
                $('#edit_email').val(email);
                $('#edit_address').val(address);
                $('#edit_code').val(code);
                $('#editSupplierModal').modal('show');
            });

            $('#edit-supplier-form').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#edit-submit-btn');
                $btn.addClass('btn-loading').prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'PUT',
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

            $(document).on('click', '.delete-supplier', function(e) {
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

            $('#import-supplier-form').on('submit', function(e) {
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
                        $('#importSupplierModal').modal('hide');
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000
                        });
                        $('#import-supplier-form')[0].reset();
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