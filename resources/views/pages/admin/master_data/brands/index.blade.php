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
                    @can('create brands')
                        <div class="panel-action">
                            <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createBrandModal" id="create-brands-btn">
                                <i class="fa fa-plus"></i> <span>Tambah Data</span>
                            </button>
                            @can('import brands')
                                <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importBrandModal" id="import-brands-btn">
                                    <i class="fa fa-upload"></i> <span>Impor Excel</span>
                                </button>
                            @endcan
                        </div>
                    @else
                        <div class="panel-action">
                            <p class="text-muted">Anda tidak memiliki izin untuk menambah data brands.</p>
                        </div>
                    @endcan

                    @can('view brands')
                        <table id="brands-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode</th>
                                    <th>Nama Brand</th>
                                    <th>Customer</th>
                                    <th>Dibuat Pada</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    @else
                        <p class="text-danger">Anda tidak memiliki izin untuk melihat data brands.</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <!-- Create Brand Modal -->
    <div class="modal fade" id="createBrandModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header"><h4 class="modal-title">Tambah Brand</h4></div>
                <form id="create-brands-form" action="{{ route('brands.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="Masukkan kode unik" required oninput="this.value = this.value.toUpperCase()" autocomplete="off">
                        </div>
                        <div class="form-group" style="position: relative;">
                            <label>Nama <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="create_name" class="form-control" placeholder="Masukkan nama brands" required oninput="this.value = this.value.toUpperCase()" autocomplete="off">
                            <small id="name-status" class="form-text text-muted"></small>
                        </div>
                        <div class="form-group">
                            <label>Customer</label>
                            <select name="customer_id" class="form-control select2-customer" style="width: 100%;"></select>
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

    <!-- Edit Brand Modal -->
    <div class="modal fade" id="editBrandModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header"><h4 class="modal-title">Edit Brand</h4></div>
                <form id="edit-brands-form" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="edit_code" class="form-control" required oninput="this.value = this.value.toUpperCase()">
                        </div>
                        <div class="form-group" style="position: relative;">
                            <label>Nama <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_name" class="form-control" required oninput="this.value = this.value.toUpperCase()" autocomplete="off">
                            <small id="edit-name-status" class="form-text text-muted"></small>
                        </div>
                        <div class="form-group">
                            <label>Customer</label>
                            <select name="customer_id" id="edit_customer_id" class="form-control select2-customer" style="width: 100%;"></select>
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

    <!-- Import Brand Modal -->
    <div class="modal fade" id="importBrandModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header"><h4 class="modal-title">Impor Brand dari Excel</h4></div>
                <form id="import-brands-form" action="{{ route('brands.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Pilih File Excel</label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                            <p class="help-block">
                                <strong>Keterangan:</strong><br>
                                - Kolom A: <strong>ID</strong> (opsional)<br>
                                - Kolom B: <strong>Nama</strong> (wajib)<br>
                                - Kolom C: <strong>Kode</strong> (wajib, unik)<br>
                                - Kolom D: <strong>Customer ID</strong> (opsional, harus ada di tabel customers)<br>
                                - Baris pertama adalah header.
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

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .autocomplete-suggestions { position: absolute; background: #fff; border: 1px solid #ddd; z-index: 9999; width: 100%; max-height: 150px; overflow-y: auto; display: none; }
    .autocomplete-suggestions div { padding: 6px 10px; cursor: pointer; }
    .autocomplete-suggestions div:hover { background: #f0f0f0; }
    
    .select2-container { z-index: 9999 !important; }
    .select2-dropdown { z-index: 9999 !important; }
    .select2-close-mask { z-index: 9998 !important; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    
    $.fn.modal.Constructor.prototype._enforceFocus = function() {};
    
    const table = $('#brands-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('brands.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'code', name: 'code' },
            { data: 'name', name: 'name' },
            { data: 'customer_id', name: 'customer_id' },
            { data: 'created_at', name: 'created_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    function initSelect2(modalId, selectId, selectedId = null) {
        $(modalId).on('shown.bs.modal', function () {
            if ($(selectId).hasClass("select2-hidden-accessible")) {
                $(selectId).select2('destroy');
            }

            $(selectId).select2({
                placeholder: "Pilih Customer",
                allowClear: true,
                dropdownParent: $(modalId).find('.modal-content'),
                ajax: {
                    url: '{{ route('brands.customers') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term };
                    },
                    processResults: function (data) {
                        return { results: data };
                    }
                }
            });

            if (selectedId) {
                $.ajax({
                    url: '{{ route('brands.customers') }}',
                    data: { q: '' },
                    success: function(data) {
                        const option = data.find(c => c.id == selectedId);
                        if (option) {
                            const newOption = new Option(option.text, option.id, true, true);
                            $(selectId).append(newOption).trigger('change');
                        }
                    }
                });
            }
        });
    }

    initSelect2('#createBrandModal', '.select2-customer');
    initSelect2('#editBrandModal', '#edit_customer_id');

    function setupAutocomplete(inputId, url, statusId) {
        const input = document.getElementById(inputId);
        const status = document.getElementById(statusId);
        if (!input || !status) return;

        const suggestionBox = document.createElement('div');
        suggestionBox.classList.add('autocomplete-suggestions');
        input.parentNode.style.position = 'relative';
        input.parentNode.appendChild(suggestionBox);

        let currentFocus = -1;

        input.addEventListener('input', async function() {
            const query = this.value.trim().toUpperCase();
            suggestionBox.innerHTML = '';
            suggestionBox.style.display = 'none';
            currentFocus = -1;
            status.textContent = '';

            if (query.length < 2) return;

            try {
                const response = await fetch(`${url}?term=${encodeURIComponent(query)}`);
                const data = await response.json();

                if (Array.isArray(data) && data.length > 0) {
                    status.textContent = 'Nama ini sudah terdaftar!';
                    status.className = 'form-text text-danger';
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.textContent = String(item.value || item.name || '').toUpperCase();
                        div.addEventListener('click', () => {
                            input.value = div.textContent;
                            suggestionBox.innerHTML = '';
                            suggestionBox.style.display = 'none';
                            status.textContent = 'Nama ini sudah terdaftar!';
                            status.className = 'form-text text-danger';
                        });
                        suggestionBox.appendChild(div);
                    });
                    suggestionBox.style.display = 'block';
                } else {
                    status.textContent = 'Nama ini belum terdaftar';
                    status.className = 'form-text text-success';
                }
            } catch (error) {
                console.error('Autocomplete error:', error);
                status.textContent = 'Terjadi kesalahan';
                status.className = 'form-text text-danger';
            }
        });

        input.addEventListener('keydown', function(e) {
            const items = suggestionBox.querySelectorAll('div');
            if (e.key === 'ArrowDown') { currentFocus++; addActive(items); }
            else if (e.key === 'ArrowUp') { currentFocus--; addActive(items); }
            else if (e.key === 'Enter') { e.preventDefault(); if (currentFocus > -1) items[currentFocus].click(); }
        });

        document.addEventListener('click', function(e) {
            if (e.target !== input) {
                suggestionBox.innerHTML = '';
                suggestionBox.style.display = 'none';
            }
        });

        function addActive(items) {
            if (!items.length) return;
            items.forEach(i => i.style.background = '#fff');
            if (currentFocus >= items.length) currentFocus = 0;
            if (currentFocus < 0) currentFocus = items.length - 1;
            items[currentFocus].style.background = '#f0f0f0';
        }
    }

    setupAutocomplete('create_name', '{{ route('brands.autocomplete') }}', 'name-status');
    setupAutocomplete('edit_name', '{{ route('brands.autocomplete') }}', 'edit-name-status');

    function resetCreateForm() {
        $('#create-brands-form')[0].reset();
        $('.select2-customer').val(null).trigger('change');
        $('#name-status').text('').removeClass('text-danger text-success');
    }

    function resetEditForm() {
        $('#edit-brands-form')[0].reset();
        $('#edit_customer_id').val(null).trigger('change');
        $('#edit-name-status').text('').removeClass('text-danger text-success');
    }

    $('#create-brands-form').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#create-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#createBrandModal').modal('hide');
                resetCreateForm();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' });
            },
            complete: function() { $btn.removeClass('btn-loading').prop('disabled', false); }
        });
    });

    $(document).on('click', '.edit-brands', function() {
        const id = $(this).data('id');
        $('#edit-brands-form').attr('action', `/portal/brands/${id}`);
        $('#edit_name').val($(this).data('name'));
        $('#edit_code').val($(this).data('code'));
        $('#edit-name-status').text('Nama ini sudah terdaftar!').addClass('text-danger');

        const customerId = $(this).data('customer-id');
        $('#edit_customer_id').empty();

        $('#editBrandModal').modal('show');

        setTimeout(() => {
            initSelect2('#editBrandModal', '#edit_customer_id', customerId);
        }, 300);
    });

    $('#edit-brands-form').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#edit-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#editBrandModal').modal('hide');
                resetEditForm();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' });
            },
            complete: function() { $btn.removeClass('btn-loading').prop('disabled', false); }
        });
    });

    $(document).on('click', '.delete-brands', function(e) {
        e.preventDefault();
        const $form = $(this).closest('form');
        const $btn = $(this).addClass('btn-loading').prop('disabled', true);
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
                    method: 'POST',
                    data: $form.serialize(),
                    success: function(res) {
                        table.ajax.reload();
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' });
                    },
                    complete: function() { $btn.removeClass('btn-loading').prop('disabled', false); }
                });
            } else {
                $btn.removeClass('btn-loading').prop('disabled', false);
            }
        });
    });

    $('#import-brands-form').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#import-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: function(res) {
                $('#importBrandModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
                $('#import-brands-form')[0].reset();
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Terjadi kesalahan saat mengimpor!' });
            },
            complete: function() { $btn.removeClass('btn-loading').prop('disabled', false); }
        });
    });
});
</script>
@endpush