@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                @can('create companies')
                    <div class="panel-action">
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createCompanyModal">
                            <i class="fa fa-plus"></i> <span>Tambah Data</span>
                        </button>
                        @can('import companies')
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importCompanyModal">
                                <i class="fa fa-upload"></i> <span>Import Excel</span>
                            </button>
                        @endcan
                    </div>
                @else
                    <p class="text-muted">You do not have permission to add companies.</p>
                @endcan

                @can('view companies')
                    <table id="companies-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Name</th>
                                <th>Company Code</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                @else
                    <p class="text-danger">You do not have permission to view companies.</p>
                @endcan
            </div>
        </div>
    </div>
</div>

{{-- Create Modal --}}
<div class="modal fade" id="createCompanyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Add Company</h4></div>
            <form id="create-companies-form" action="{{ route('companies.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group" style="position:relative;">
                        <label>Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="create_name" class="form-control"
                               placeholder="Enter companies name" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="name-status" class="form-text"></small>
                    </div>
                    <div class="form-group" style="position:relative;">
                        <label>Company Code <span class="text-danger">*</span></label>
                        <input type="text" name="company_code" id="create_company_code" class="form-control"
                               placeholder="e.g. ABC001" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="code-status" class="form-text"></small>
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
<div class="modal fade" id="editCompanyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Edit Company</h4></div>
            <form id="edit-companies-form" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="form-group" style="position:relative;">
                        <label>Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control"
                               placeholder="Enter companies name" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="edit-name-status" class="form-text"></small>
                    </div>
                    <div class="form-group" style="position:relative;">
                        <label>Company Code <span class="text-danger">*</span></label>
                        <input type="text" name="company_code" id="edit_company_code" class="form-control"
                               placeholder="e.g. ABC001" required autocomplete="off"
                               oninput="this.value = this.value.toUpperCase()">
                        <small id="edit-code-status" class="form-text"></small>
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
<div class="modal fade" id="importCompanyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Import Companies from Excel</h4></div>
            <form id="import-companies-form" action="{{ route('companies.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Excel File</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                        <p class="help-block">
                            <strong>Notes:</strong><br>
                            - .xlsx / .xls file<br>
                            - <strong>Column A: Name</strong> (required, will be uppercased)<br>
                            - <strong>Column B: Company Code</strong> (required, unique)<br>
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

@push('styles')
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
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .autocomplete-suggestions div {
        padding: 8px 12px;
        cursor: pointer;
        font-size: 0.9em;
    }
    .autocomplete-suggestions div:hover,
    .autocomplete-suggestions div.active {
        background: #f0f0f0;
    }
    .text-available { color: #28a745; }
    .text-taken { color: #dc3545; }
</style>
@endpush


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = $('#companies-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('companies.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'company_code', name: 'company_code' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    function setupAutocomplete(inputId, statusId, field) {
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

        const checkDuplicate = async () => {
            if (abortCtrl) {
                abortCtrl.abort();
            }
            abortCtrl = new AbortController();

            const q = input.value.trim().toUpperCase();
            hide();
            status.textContent = '';
            status.className = 'form-text';

            if (q.length < 2) return;

            try {
                const res = await fetch(`{{ route('companies.autocomplete') }}?term=${encodeURIComponent(q)}`, {
                    signal: abortCtrl.signal
                });
                const data = await res.json();

                const fieldLabel = field === 'name' ? 'Name' : 'Code';
                const idPrefix = inputId.startsWith('create_') ? 'create' : 'edit';

                if (data.length > 0) {
                    const isExactMatch = data.some(item =>
                        item.value.toUpperCase() === q ||
                        item.company_code.toUpperCase() === q
                    );

                    if (isExactMatch) {
                        status.textContent = `${fieldLabel} already exists!`;
                        status.className = 'form-text text-taken';
                    } else {
                        status.textContent = `${fieldLabel} has a similar match!`;
                        status.className = 'form-text text-warning';
                    }

                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.innerHTML = `<strong>${item.value}</strong> <small>(${item.company_code})</small>`;
                        div.style.padding = '6px 10px';
                        div.style.cursor = 'pointer';
                        div.onclick = () => {
                            document.getElementById(`${idPrefix}_name`).value = item.value;
                            document.getElementById(`${idPrefix}_company_code`).value = item.company_code;
                            hide();

                            const nameStatus = document.getElementById(`${idPrefix}_name-status`);
                            const codeStatus = document.getElementById(`${idPrefix}_code-status`);
                            if (nameStatus) {
                                nameStatus.textContent = 'Name already exists!';
                                nameStatus.className = 'form-text text-taken';
                            }
                            if (codeStatus) {
                                codeStatus.textContent = 'Code already exists!';
                                codeStatus.className = 'form-text text-taken';
                            }
                        };
                        box.appendChild(div);
                    });
                    box.style.display = 'block';
                } else {
                    status.textContent = `${fieldLabel} is available`;
                    status.className = 'form-text text-available';
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    status.textContent = 'Error checking';
                    status.className = 'form-text text-danger';
                }
            }
        };

        input.addEventListener('input', checkDuplicate);
        input.addEventListener('focus', checkDuplicate);
        input.addEventListener('keydown', e => {
            const items = box.querySelectorAll('div');
            if (e.key === 'ArrowDown') { e.preventDefault(); focus++; addActive(items); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); focus--; addActive(items); }
            else if (e.key === 'Enter') { e.preventDefault(); if (focus > -1) items[focus]?.click(); }
        });

        document.addEventListener('click', e => {
            if (e.target !== input && !box.contains(e.target)) {
                hide();
            }
        });

        function addActive(items) {
            if (!items.length) return;
            items.forEach(i => {
                i.classList.remove('active');
                i.style.background = '#fff';
            });
            if (focus >= items.length) focus = 0;
            if (focus < 0) focus = items.length - 1;
            if (items[focus]) {
                items[focus].classList.add('active');
                items[focus].style.background = '#f0f0f0';
            }
        }
    }

    setupAutocomplete('create_name', 'name-status', 'name');
    setupAutocomplete('create_company_code', 'code-status', 'code');
    setupAutocomplete('edit_name', 'edit-name-status', 'name');
    setupAutocomplete('edit_company_code', 'edit-code-status', 'code');

    $('#create-companies-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#create-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#createCompanyModal').modal('hide');
                this.reset();
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 2000 });
            },
            error: xhr => {
                const msg = xhr.responseJSON?.errors
                    ? Object.values(xhr.responseJSON.errors).flat().join('<br>')
                    : xhr.responseJSON?.message || 'Something went wrong!';
                Swal.fire({ icon: 'error', title: 'Error', html: msg });
            },
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });

    $(document).on('click', '.edit-companies', function () {
        const id = $(this).data('id');
        $('#edit-companies-form').attr('action', `{{ url('portal/companies') }}/${id}`);
        $('#edit_name').val($(this).data('name'));
        $('#edit_company_code').val($(this).data('company_code'));
        $('#edit-name-status').textContent = '';
        $('#edit-code-status').textContent = '';
        $('#editCompanyModal').modal('show');
    });

    $('#edit-companies-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#edit-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#editCompanyModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 2000 });
            },
            error: xhr => {
                const msg = xhr.responseJSON?.errors
                    ? Object.values(xhr.responseJSON.errors).flat().join('<br>')
                    : xhr.responseJSON?.message || 'Something went wrong!';
                Swal.fire({ icon: 'error', title: 'Error', html: msg });
            },
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });

    $(document).on('click', '.delete-companies', function (e) {
        e.preventDefault();
        const form = $(this).closest('form');
        const btn = $(this).addClass('btn-loading').prop('disabled', true);
        Swal.fire({
            title: 'Are you sure?',
            text: 'This action cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete!',
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    data: form.serialize(),
                    success: res => {
                        table.ajax.reload();
                        Swal.fire({ icon: 'success', title: 'Deleted!', text: res.message, timer: 2000 });
                    },
                    error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Failed to delete!' }),
                    complete: () => btn.removeClass('btn-loading').prop('disabled', false)
                });
            } else {
                btn.removeClass('btn-loading').prop('disabled', false);
            }
        });
    });

    $('#import-companies-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: res => {
                $('#importCompanyModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 3000 });
                this.reset();
            },
            error: xhr => Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Import failed!' }),
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });
});
</script>
@endpush    