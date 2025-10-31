@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
    .autocomplete-suggestions {
        position: absolute;
        background: #fff;
        border: 1px solid #ddd;
        z-index: 9999;
        width: 100%;
        max-height: 150px;
        overflow-y: auto;
        display: none;
    }
    .autocomplete-suggestions div {
        padding: 6px 10px;
        cursor: pointer;
    }
    .autocomplete-suggestions div:hover {
        background: #f0f0f0;
    }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">Management {{ $page }}</h3>
            </div>
            <div class="panel-body">
                @can('create packagings')
                    <div class="panel-action">
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createPackagingModal">
                            <i class="fa fa-plus"></i> <span>Add New</span>
                        </button>
                        @can('import packagings')
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importPackagingModal">
                                <i class="fa fa-upload"></i> <span>Import Excel</span>
                            </button>
                        @endcan
                    </div>
                @else
                    <p class="text-muted">You do not have permission to add packagings.</p>
                @endcan

                @can('view packagings')
                    <table id="packaging-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                @else
                    <p class="text-danger">You do not have permission to view packagings.</p>
                @endcan
            </div>
        </div>
    </div>
</div>

{{-- Create Modal --}}
<div class="modal fade" id="createPackagingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Add Packaging</h4></div>
            <form id="create-packaging-form" action="{{ route('packagings.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group" style="position:relative;">
                        <label>Name</label>
                        <input type="text" name="name" id="create_name" class="form-control"
                               placeholder="Enter packaging name" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="name-status" class="form-text text-muted"></small>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" class="form-control" required>
                            <option value="">-- Select Type --</option>
                            <option value="primary">Primary</option>
                            <option value="secondary">Secondary</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="create-submit-btn">
                        <i class="fa fa-save"></i> Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div class="modal fade" id="editPackagingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Edit Packaging</h4></div>
            <form id="edit-packaging-form" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="form-group" style="position:relative;">
                        <label>Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control"
                               placeholder="Enter packaging name" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="edit-name-status" class="form-text text-muted"></small>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="type" id="edit_type" class="form-control" required>
                            <option value="">-- Select Type --</option>
                            <option value="primary">Primary</option>
                            <option value="secondary">Secondary</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="edit-submit-btn">
                        <i class="fa fa-save"></i> Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Import Modal --}}
<div class="modal fade" id="importPackagingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Import Packagings from Excel</h4></div>
            <form id="import-packaging-form" action="{{ route('packagings.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Excel File</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                        <p class="help-block">
                            <strong>Notes:</strong><br>
                            - .xlsx / .xls file<br>
                            - Column A: <strong>Name</strong> (required, unique, will be uppercased)<br>
                            - Column B: <strong>Type</strong> (required, must be 'primary' or 'secondary')<br>
                            - First row is header and will be ignored.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="import-submit-btn">
                        <i class="fa fa-upload"></i> Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = $('#packaging-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('packagings.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'type', name: 'type' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    // ----- AUTOCOMPLETE (duplicate name check) -----
    function setupAutocomplete(inputId, url, statusId) {
        const input = document.getElementById(inputId);
        const status = document.getElementById(statusId);
        if (!input || !status) return;

        const box = document.createElement('div');
        box.className = 'autocomplete-suggestions';
        input.parentNode.style.position = 'relative';
        input.parentNode.appendChild(box);

        let focus = -1;

        input.addEventListener('input', async () => {
            const q = input.value.trim().toUpperCase();
            box.innerHTML = ''; box.style.display = 'none'; focus = -1; status.textContent = '';

            if (q.length < 2) return;

            try {
                const res = await fetch(`${url}?term=${encodeURIComponent(q)}`);
                const data = await res.json();

                if (Array.isArray(data) && data.length) {
                    status.textContent = 'This name already exists!';
                    status.className = 'form-text text-danger';
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.textContent = (item.value || item.name).toUpperCase();
                        div.onclick = () => {
                            input.value = div.textContent;
                            box.innerHTML = ''; box.style.display = 'none';
                            status.textContent = 'This name already exists!';
                            status.className = 'form-text text-danger';
                        };
                        box.appendChild(div);
                    });
                    box.style.display = 'block';
                } else {
                    status.textContent = 'Name is available';
                    status.className = 'form-text text-success';
                }
            } catch (e) {
                console.error(e);
                status.textContent = 'Error checking name';
                status.className = 'form-text text-danger';
            }
        });

        input.addEventListener('keydown', e => {
            const items = box.querySelectorAll('div');
            if (e.key === 'ArrowDown') { focus++; addActive(items); }
            else if (e.key === 'ArrowUp') { focus--; addActive(items); }
            else if (e.key === 'Enter') { e.preventDefault(); if (focus > -1) items[focus].click(); }
        });

        document.addEventListener('click', e => { if (e.target !== input) { box.innerHTML = ''; box.style.display = 'none'; } });

        function addActive(items) {
            if (!items.length) return;
            items.forEach(i => i.style.background = '#fff');
            if (focus >= items.length) focus = 0;
            if (focus < 0) focus = items.length - 1;
            items[focus].style.background = '#f0f0f0';
        }
    }

    setupAutocomplete('create_name', '{{ route('packagings.autocomplete') }}', 'name-status');
    setupAutocomplete('edit_name', '{{ route('packagings.autocomplete') }}', 'edit-name-status');

    // ----- CREATE -----
    $('#create-packaging-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#create-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#createPackagingModal').modal('hide');
                this.reset();
                table.ajax.reload();
                Swal.fire({icon:'success', title:'Success', text:res.message, timer:2000});
            },
            error: xhr => Swal.fire({icon:'error', title:'Error', text: xhr.responseJSON?.message || 'Something went wrong!'}),
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });

    // ----- OPEN EDIT MODAL -----
    $(document).on('click', '.edit-packaging', function () {
        const id = $(this).data('id');
        $('#edit-packaging-form').attr('action', `{{ url('portal/packagings') }}/${id}`);
        $('#edit_name').val($(this).data('name'));
        $('#edit_type').val($(this).data('type'));
        $('#edit-name-status').text('This name already exists!').addClass('text-danger');
        $('#editPackagingModal').modal('show');
    });

    // ----- UPDATE -----
    $('#edit-packaging-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#edit-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#editPackagingModal').modal('hide');
                table.ajax.reload();
                Swal.fire({icon:'success', title:'Success', text:res.message, timer:2000});
            },
            error: xhr => Swal.fire({icon:'error', title:'Error', text: xhr.responseJSON?.message || 'Something went wrong!'}),
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });

    // ----- DELETE -----
    $(document).on('click', '.delete-packaging', function (e) {
        e.preventDefault();
        const form = $(this).closest('form');
        const btn = $(this).addClass('btn-loading').prop('disabled', true);

        Swal.fire({
            title: 'Are you sure?',
            text: 'This action will soft delete the packaging!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete!',
            cancelButtonText: 'Cancel'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: res => { table.ajax.reload(); Swal.fire({icon:'success', title:'Success', text:res.message, timer:2000}); },
                    error: xhr => Swal.fire({icon:'error', title:'Error', text: xhr.responseJSON?.message || 'Something went wrong!'}),
                    complete: () => btn.removeClass('btn-loading').prop('disabled', false)
                });
            } else {
                btn.removeClass('btn-loading').prop('disabled', false);
            }
        });
    });

    // ----- RESTORE -----
    $(document).on('click', '.restore-packaging', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const btn = $(this).addClass('btn-loading').prop('disabled', true);

        Swal.fire({
            title: 'Are you sure?',
            text: 'This will restore the packaging!',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, restore!',
            cancelButtonText: 'Cancel'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('portal/packagings') }}/${id}/restore`,
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    success: res => { table.ajax.reload(); Swal.fire({icon:'success', title:'Success', text:res.message, timer:2000}); },
                    error: xhr => Swal.fire({icon:'error', title:'Error', text: xhr.responseJSON?.message || 'Something went wrong!'}),
                    complete: () => btn.removeClass('btn-loading').prop('disabled', false)
                });
            } else {
                btn.removeClass('btn-loading').prop('disabled', false);
            }
        });
    });

    // ----- IMPORT -----
    $('#import-packaging-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: res => {
                $('#importPackagingModal').modal('hide');
                table.ajax.reload();
                Swal.fire({icon:'success', title:'Success', text:res.message, timer:2000});
                this.reset();
            },
            error: xhr => Swal.fire({icon:'error', title:'Error', text: xhr.responseJSON?.message || 'Import failed!'}),
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });
});
</script>
@endpush