@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<style>
    .autocomplete-suggestions { position: absolute; background:#fff; border:1px solid #ddd; z-index:9999; width:100%; max-height:150px; overflow-y:auto; display:none; }
    .autocomplete-suggestions div { padding:6px 10px; cursor:pointer; }
    .autocomplete-suggestions div:hover { background:#f0f0f0; }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">PIC Management</h3>
            </div>
            <div class="panel-body">
                @can('create pic')
                    <div class="panel-action">
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createPicModal">
                            <i class="fa fa-plus"></i> <span>Add New</span>
                        </button>
                        @can('import pic')
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importPicModal">
                                <i class="fa fa-upload"></i> <span>Import Excel</span>
                            </button>
                        @endcan
                    </div>
                @else
                    <p class="text-muted">You do not have permission to add PICs.</p>
                @endcan

                @can('view pic')
                    <table id="pic-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                @else
                    <p class="text-danger">You do not have permission to view PICs.</p>
                @endcan
            </div>
        </div>
    </div>
</div>

{{-- Create Modal --}}
<div class="modal fade" id="createPicModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Add PIC</h4></div>
            <form id="create-pic-form" action="{{ route('pic.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Greeting</label>
                        <select name="greeting" class="form-control" required>
                            <option value="">-- Select Greeting --</option>
                            @foreach (greeting_prefixes() as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" style="position:relative;">
                        <label>Name</label>
                        <input type="text" name="name" id="create_name" class="form-control"
                               placeholder="Enter PIC name" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="name-status" class="form-text text-muted"></small>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="create_email" class="form-control"
                               placeholder="Enter PIC email" oninput="this.value = this.value.toUpperCase()">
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
<div class="modal fade" id="editPicModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Edit PIC</h4></div>
            <form id="edit-pic-form" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Greeting</label>
                        <select name="greeting" id="edit_greeting" class="form-control" required>
                            <option value="">-- Select Greeting --</option>
                            @foreach (greeting_prefixes() as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" style="position:relative;">
                        <label>Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control"
                               placeholder="Enter PIC name" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="edit-name-status" class="form-text text-muted"></small>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control"
                               placeholder="Enter PIC email" oninput="this.value = this.value.toUpperCase()">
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
<div class="modal fade" id="importPicModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Import PIC from Excel</h4></div>
            <form id="import-pic-form" action="{{ route('pic.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Excel File</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                        <p class="help-block">
                            <strong>Notes:</strong><br>
                            - .xlsx / .xls file<br>
                            - Column A: <strong>Greeting</strong><br>
                            - Column B: <strong>Name</strong> (required, unique, will be uppercased)<br>
                            - Column C: <strong>Email</strong> (optional)<br>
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
    const table = $('#pic-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('pic.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'email', name: 'email' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    function setupAutocomplete(inputId, url, statusId) {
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

        input.parentNode.style.position = 'relative';
        input.parentNode.appendChild(box);

        let focus = -1;
        let abortCtrl;

        const hide = () => {
            box.innerHTML = '';
            box.style.display = 'none';
            focus = -1;
        };

        input.addEventListener('input', async () => {
            if (abortCtrl) abortCtrl.abort();
            abortCtrl = new AbortController();

            const q = input.value.trim().toUpperCase();
            hide();
            status.textContent = '';

            if (q.length < 2) return;

            try {
                const res = await fetch(`${url}?term=${encodeURIComponent(q)}`, {
                    signal: abortCtrl.signal
                });
                const data = await res.json();

                if (Array.isArray(data) && data.length) {
                    const isExactMatch = data.some(item => (item.value || item.name).toUpperCase() === q);

                    status.textContent = isExactMatch
                        ? 'This name already exists!'
                        : 'This name has a similar match!';
                    status.className = isExactMatch ? 'form-text text-danger' : 'form-text text-warning';

                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.textContent = (item.value || item.name).toUpperCase();
                        div.style.padding = '6px 10px';
                        div.style.cursor = 'pointer';

                        div.onclick = () => {
                            input.value = div.textContent;
                            hide();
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
                if (e.name !== 'AbortError') {
                    console.error(e);
                    status.textContent = 'Error checking name';
                    status.className = 'form-text text-danger';
                }
            }
        });

        input.addEventListener('keydown', e => {
            const items = box.querySelectorAll('div');
            if (e.key === 'ArrowDown') { e.preventDefault(); focus++; addActive(items); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); focus--; addActive(items); }
            else if (e.key === 'Enter') { e.preventDefault(); if (focus > -1) items[focus]?.click(); }
        });

        document.addEventListener('click', e => {
            if (e.target !== input) hide();
        });

        function addActive(items) {
            if (!items.length) return;
            items.forEach(i => i.style.background = '#fff');
            if (focus >= items.length) focus = 0;
            if (focus < 0) focus = items.length - 1;
            if (items[focus]) items[focus].style.background = '#f0f0f0';
        }
    }

    setupAutocomplete('create_name', '{{ route('pic.autocomplete') }}', 'name-status');
    setupAutocomplete('edit_name', '{{ route('pic.autocomplete') }}', 'edit-name-status');

    $('#create-pic-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#create-submit-btn').addClass('btn-loading').prop('disabled', true);

        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#createPicModal').modal('hide');
                this.reset();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 2000 });
            },
            error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Something went wrong!' }),
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });

    $(document).on('click', '.edit-pic', function () {
        const id = $(this).data('id');
        $('#edit-pic-form').attr('action', `/portal/pic/${id}`);
        $('#edit_greeting').val($(this).data('greeting'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_email').val($(this).data('email'));
        $('#edit-name-status').empty();
        $('#editPicModal').modal('show');
    });

    $('#edit-pic-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#edit-submit-btn').addClass('btn-loading').prop('disabled', true);

        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize() + '&_method=PUT',
            success: res => {
                $('#editPicModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 2000 });
            },
            error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Something went wrong!' }),
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });

    $(document).on('click', '.delete-pic', function (e) {
        e.preventDefault();
        const form = $(this).closest('form');
        const btn = $(this).addClass('btn-loading').prop('disabled', true);

        Swal.fire({
            title: 'Are you sure?',
            text: 'This action cannot be undone!',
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
                    data: form.serialize() + '&_method=DELETE',
                    success: res => {
                        table.ajax.reload();
                        Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 2000 });
                    },
                    error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Something went wrong!' }),
                    complete: () => btn.removeClass('btn-loading').prop('disabled', false)
                });
            } else {
                btn.removeClass('btn-loading').prop('disabled', false);
            }
        });
    });

    $('#import-pic-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').addClass('btn-loading').prop('disabled', true);

        $.ajax({
            url: this.action,
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: res => {
                $('#importPicModal').modal('hide');
                this.reset();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 2000 });
            },
            error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Import failed!' }),
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });
});
</script>
@endpush