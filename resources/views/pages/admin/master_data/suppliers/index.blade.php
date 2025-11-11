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
                    <div class="panel-action mb-3">
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createSupplierModal">
                            <i class="fa fa-plus"></i> Tambah Data
                        </button>

                        @can('import supplier')
                            <button class="btn btn-primary btn-sm ml-2" data-toggle="modal" data-target="#importSupplierModal">
                                <i class="fa fa-upload"></i> Impor Excel
                            </button>
                        @endcan
                    </div>
                @else
                    <p class="text-muted">Anda tidak memiliki izin untuk menambah data supplier.</p>
                @endcan

                @can('view supplier')
                    <table id="suppliers-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama</th>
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

{{-- ==================== MODAL CREATE ==================== --}}
<div class="modal fade" id="createSupplierModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Supplier</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="create-supplier-form" action="{{ route('supplier.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    @include('pages.admin.master_data.suppliers._form', ['mode' => 'create'])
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

{{-- ==================== MODAL EDIT ==================== --}}
<div class="modal fade" id="editSupplierModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Supplier</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="edit-supplier-form" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    @include('pages.admin.master_data.suppliers._form', ['mode' => 'edit'])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ==================== MODAL SHOW ==================== --}}
<div class="modal fade" id="showSupplierModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Detail Supplier</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tr><th width="30%">Kode</th><td><span id="show_code">-</span></td></tr>
                    <tr><th>Nama</th><td><span id="show_name">-</span></td></tr>
                    <tr><th>Tipe Supplier</th><td><span id="show_supplier_type">-</span></td></tr>
                    <tr><th>Telepon</th><td><span id="show_phone">-</span></td></tr>
                    <tr><th>Email</th><td><span id="show_email">-</span></td></tr>
                    <tr><th>Alamat</th><td><span id="show_address">-</span></td></tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ==================== MODAL IMPORT ==================== --}}
<div class="modal fade" id="importSupplierModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Impor Supplier dari Excel</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="import-supplier-form" action="{{ route('supplier.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="file">Pilih File Excel</label>
                        <input type="file" name="file" id="file" class="form-control" accept=".xlsx,.xls" required>
                        <small class="text-muted">Maksimal 2MB, format .xlsx atau .xls</small>
                    </div>

                    <div class="mt-3 p-3 border rounded bg-light">
                        <p class="mb-2"><strong>Urutan Kolom di Excel (wajib sesuai):</strong></p>
                        <ol class="mb-0 pl-4">
                            <li><strong>Kolom A:</strong> <code>No Urut</code> → Nomor baris (contoh: 1, 2, 3...) <em>(akan diabaikan)</em></li>
                            <li><strong>Kolom B:</strong> <code>Supplier Type</code> → <code>raw_material</code>, <code>packaging</code>, atau <code>both</code> <strong>(wajib)</strong></li>
                            <li><strong>Kolom C:</strong> <code>Prefix</code> → Contoh: PT, CV, UD, Bu, dll (opsional)</li>
                            <li><strong>Kolom D:</strong> <code>Nama</code> → Nama lengkap supplier <strong>(wajib)</strong></li>
                            <li><strong>Kolom E:</strong> <code>Type</code> → <code>internal</code> atau <code>external</code> (default: external)</li>
                            <li><strong>Kolom F:</strong> <code>Telepon</code> → Nomor telepon (opsional, tanda <code>+</code> dan <code>-</code> akan dihapus)</li>
                            <li><strong>Kolom G:</strong> <code>Email</code> → Alamat email (opsional, harus valid)</li>
                            <li><strong>Kolom H:</strong> <code>Alamat</code> → Alamat lengkap (opsional)</li>
                            <li><strong class="text-primary">Kolom I: <code>Code</code> → Kode unik supplier (contoh: S001) <strong>(wajib)</strong></strong></li>
                        </ol>
                    </div>

                    <div class="mt-3 text-center">
                        <a href="{{ asset('assets/import/import supplier.xlsx') }}" class="btn btn-outline-success btn-sm" download>
                            <i class="fa fa-download"></i> Download Template Excel
                        </a>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="import-submit-btn">
                        <i class="fa fa-upload"></i> Impor Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL HASIL IMPORT --}}
<div class="modal fade" id="importResultModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Hasil Import Supplier</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="import-result-content">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const table = $('#suppliers-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('supplier.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'code', name: 'code' },
            { data: 'name', name: 'name' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    function initAutocomplete(inputId, url, statusId) {
        const input = document.getElementById(inputId);
        const status = document.getElementById(statusId);
        if (!input || !status) return;

        const box = document.createElement('div');
        box.className = 'autocomplete-suggestions';
        Object.assign(box.style, {
            position: 'absolute',
            background: '#fff',
            border: '1px solid #ddd',
            zIndex: 1051,
            width: '100%',
            maxHeight: '150px',
            overflowY: 'auto',
            display: 'none'
        });
        input.parentNode.appendChild(box);
        let focus = -1;
        let abortCtrl;

        const hide = () => {
            box.innerHTML = '';
            box.style.display = 'none';
            focus = -1;
        };

        input.addEventListener('input', async () => {
            const q = input.value.trim().toUpperCase();

            if (abortCtrl) {
                abortCtrl.abort();
            }
            abortCtrl = new AbortController();

            hide();
            if (q.length < 2) {
                status.textContent = '';
                return;
            }

            try {
                const res = await fetch(`${url}?term=${encodeURIComponent(q)}`, {
                    signal: abortCtrl.signal
                });
                const data = await res.json();

                if (data.length) {
                    const isExactMatch = data.some(it => it.value.toUpperCase() === q);
                    if (isExactMatch) {
                        status.textContent = 'Nama ini sudah terdaftar!';
                        status.className = 'form-text text-danger';
                    } else {
                        status.textContent = 'Nama ini ada yang mirip!';
                        status.className = 'form-text text-danger';
                    }

                    data.forEach(it => {
                        const div = document.createElement('div');
                        div.textContent = it.value.toUpperCase();
                        div.style.padding = '6px 10px';
                        div.style.cursor = 'pointer';
                        div.onclick = () => {
                            input.value = div.textContent;
                            hide();
                            status.textContent = 'Nama ini sudah terdaftar!';
                            status.className = 'form-text text-danger';
                        };
                        box.appendChild(div);
                    });
                    box.style.display = 'block';
                } else {
                    status.textContent = 'Nama ini belum terdaftar';
                    status.className = 'form-text text-success';
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    status.textContent = 'Error';
                    status.className = 'form-text text-danger';
                }
            }
        });

        input.addEventListener('keydown', e => {
            const items = box.getElementsByTagName('div');
            if (e.key === 'ArrowDown') {
                focus = (focus + 1) % items.length;
                highlight(items);
            } else if (e.key === 'ArrowUp') {
                focus = (focus - 1 + items.length) % items.length;
                highlight(items);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (focus > -1) items[focus].click();
            }
        });

        const highlight = arr => Array.from(arr).forEach((el, i) => el.style.background = i === focus ? '#f0f0f0' : '#fff');
        document.addEventListener('click', e => {
            if (e.target !== input) hide();
        });
    }

    initAutocomplete('create_name', '{{ route('supplier.autocomplete') }}', 'name-status');
    initAutocomplete('edit_name', '{{ route('supplier.autocomplete') }}', 'edit-name-status');

    $('#create-supplier-form').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#create-submit-btn').prop('disabled', true).addClass('btn-loading');
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#createSupplierModal').modal('hide');
                table.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
                this.reset();
                $('#name-status').empty();
            },
            error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Gagal!' }),
            complete: () => $btn.prop('disabled', false).removeClass('btn-loading')
        });
    });

    $(document).on('click', '.edit-supplier', function () {
        const id = $(this).data('id');
        const url = `{{ route('supplier.update', ':id') }}`.replace(':id', id);

        $('#edit-supplier-form').attr('action', url);
        $('#edit_prefix').val($(this).data('prefix') || '');
        $('#edit_code').val($(this).data('code'));
        $('#edit_supplier_type').val($(this).data('supplier_type'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_phone').val($(this).data('phone') || '');
        $('#edit_email').val($(this).data('email') || '');
        $('#edit_address').val($(this).data('address') || '');
        $('#edit-name-status').empty();

        $('#editSupplierModal').modal('show');
    });

    $('#edit-supplier-form').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#edit-submit-btn').prop('disabled', true).addClass('btn-loading');
        $.ajax({
            url: this.action,
            method: 'PUT',
            data: $(this).serialize(),
            success: res => {
                $('#editSupplierModal').modal('hide');
                table.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000 });
            },
            error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Gagal!' }),
            complete: () => $btn.prop('disabled', false).removeClass('btn-loading')
        });
    });

    $(document).on('click', '.show-supplier', function () {
        const id = $(this).data('id');
        const url = `{{ route('supplier.show', ':id') }}`.replace(':id', id);

        $.get(url, data => {
            $('#show_code').text(data.code);
            $('#show_name').text((data.prefix ? data.prefix + ' ' : '') + data.name);
            $('#show_supplier_type').text(
                data.supplier_type === 'raw_material'
                    ? 'Bahan Baku'
                    : data.supplier_type === 'packaging'
                        ? 'Kemasan'
                        : 'Bahan Baku & Kemasan'
            );
            $('#show_phone').text(data.phone || '-');
            $('#show_email').text(data.email || '-');
            $('#show_address').text(data.address || '-');
            $('#showSupplierModal').modal('show');
        }).fail(() => Swal.fire('Error', 'Gagal memuat detail', 'error'));
    });

    $(document).on('click', '.delete-supplier', function (e) {
        e.preventDefault();
        const $form = $(this).closest('form');
        const $btn = $(this).prop('disabled', true).addClass('btn-loading');

        Swal.fire({
            title: 'Yakin?',
            text: 'Data tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(res => {
            if (res.isConfirmed) {
                $.ajax({
                    url: $form.attr('action'),
                    method: 'DELETE',
                    data: $form.serialize(),
                    success: r => {
                        table.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: r.message, timer: 2000 });
                    },
                    error: x => Swal.fire({ icon: 'error', title: 'Error', text: x.responseJSON?.message || 'Gagal' }),
                    complete: () => $btn.prop('disabled', false).removeClass('btn-loading')
                });
            } else {
                $btn.prop('disabled', false).removeClass('btn-loading');
            }
        });
    });

    $('#import-supplier-form').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#import-submit-btn').prop('disabled', true).addClass('btn-loading');
        const fd = new FormData(this);

        $.ajax({
            url: this.action,
            method: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            success: function (r) {
                $('#importSupplierModal').modal('hide');
                table.ajax.reload(null, false);

                let html = `<p class="mb-3"><strong>${r.message}</strong></p>`;

                if (r.updated && r.updated.length > 0) {
                    html += `<div class="alert alert-info p-3 mb-3">
                        <strong>Diperbarui (${r.updated.length}):</strong>
                        <ul class="mb-0 pl-3">`;
                    r.updated.forEach(item => {
                        html += `<li><strong>${item.name}</strong> (Baris ${item.row}) → ${item.reason}</li>`;
                    });
                    html += `</ul></div>`;
                }

                if (r.skipped && r.skipped.length > 0) {
                    html += `<div class="alert alert-warning p-3 mb-3">
                        <strong>Dilewati (${r.skipped.length}):</strong>
                        <ul class="mb-0 pl-3">`;
                    r.skipped.forEach(item => {
                        html += `<li><strong>${item.name}</strong> (Baris ${item.row}) → ${item.reason}</li>`;
                    });
                    html += `</ul></div>`;
                }

                if ((!r.updated || r.updated.length === 0) && (!r.skipped || r.skipped.length === 0)) {
                    html += `<div class="alert alert-success">Semua data berhasil diproses!</div>`;
                }

                $('#import-result-content').html(html);
                $('#importResultModal').modal('show');
            },
            error: function (x) {
                const msg = x.responseJSON?.message || 'Gagal mengimpor data.';
                const errors = x.responseJSON?.errors || [];

                let html = `<p class="text-danger"><strong>${msg}</strong></p>`;
                if (errors.length > 0) {
                    html += `<ul class="text-danger pl-3 mb-0">`;
                    errors.forEach(err => {
                        html += `<li>${err}</li>`;
                    });
                    html += `</ul>`;
                }

                $('#import-result-content').html(html);
                $('#importResultModal').modal('show');
            },
            complete: function () {
                $btn.prop('disabled', false).removeClass('btn-loading');
            }
        });
    });


    $(document).on('hidden.bs.modal', '.modal', function () {
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
    });
});
</script>
@endpush