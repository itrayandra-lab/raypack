@extends('layouts.admin.app')
@section('title', $page)
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }} Management</h3>
            </div>
            <div class="panel-body">
                @can('create employee')
                    <div class="panel-action">
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createEmployeeModal">
                            <i class="fa fa-plus"></i> <span>Add New</span>
                        </button>
                        @can('import employee')
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#importEmployeeModal">
                                <i class="fa fa-upload"></i> <span>Import Excel</span>
                            </button>
                        @endcan
                    </div>
                @else
                    <p class="text-muted">You do not have permission to add employee.</p>
                @endcan

                @can('view employee')
                    <table id="employee-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Divisi</th>
                                <th>Company</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                @else
                    <p class="text-danger">You do not have permission to view employee.</p>
                @endcan
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="createEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Add Employee</h4></div>
            <form id="create-employee-form" action="{{ route('employee.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Employee ID <span class="text-danger">*</span></label>
                                <input type="text" name="employee_id" id="create_employee_id" class="form-control"
                                       placeholder="e.g. EMP001" required autocomplete="off"
                                       oninput="this.value = this.value.toUpperCase()">
                                <small id="employee-id-status" class="form-text"></small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="create_name" class="form-control"
                                       placeholder="Enter full name" required autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Divisi</label>
                                <input type="text" name="divisi" id="create_divisi" class="form-control"
                                       placeholder="e.g. IT, HRD" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Company</label>
                                <input type="text" name="company_code" id="create_company_code" class="form-control"
                                       placeholder="Type company name or code" autocomplete="off">
                                <small id="company-status" class="form-text"></small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone" id="create_phone" class="form-control"
                                       placeholder="e.g. 081234567890" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" id="create_email" class="form-control"
                                       placeholder="e.g. employee@company.com" autocomplete="off">
                            </div>
                        </div>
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

<div class="modal fade" id="editEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Edit Employee</h4></div>
            <form id="edit-employee-form" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Employee ID <span class="text-danger">*</span></label>
                                <input type="text" name="employee_id" id="edit_employee_id" class="form-control"
                                       placeholder="e.g. EMP001" required autocomplete="off"
                                       oninput="this.value = this.value.toUpperCase()">
                                <small id="edit-employee-id-status" class="form-text"></small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_name" class="form-control"
                                       placeholder="Enter full name" required autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Divisi</label>
                                <input type="text" name="divisi" id="edit_divisi" class="form-control"
                                       placeholder="e.g. IT, HRD" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" style="position:relative;">
                                <label>Company</label>
                                <input type="text" name="company_code" id="edit_company_code" class="form-control"
                                       placeholder="Type company name or code" autocomplete="off">
                                <small id="edit-company-status" class="form-text"></small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone" id="edit_phone" class="form-control"
                                       placeholder="e.g. 081234567890" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" id="edit_email" class="form-control"
                                       placeholder="e.g. employee@company.com" autocomplete="off">
                            </div>
                        </div>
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

<div class="modal fade" id="importEmployeeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h4 class="modal-title">Import Employees from Excel</h4></div>
            <form id="import-employee-form" action="{{ route('employee.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Excel File</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
                        <p class="help-block">
                            <strong>Format Excel:</strong><br>
                            - <strong>Column A:</strong> Employee ID (wajib, unik)<br>
                            - <strong>Column B:</strong> Name (wajib)<br>
                            - <strong>Column C:</strong> Divisi (opsional)<br>
                            - <strong>Column D:</strong> Company Code (opsional)<br>
                            - <strong>Column E:</strong> Phone (opsional)<br>
                            - <strong>Column F:</strong> Email (opsional, format email valid)<br>
                            - Baris pertama (header) akan diabaikan.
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
        border-top: none;
        z-index: 9999;
        width: 100%;
        max-height: 150px;
        overflow-y: auto;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .autocomplete-suggestions div {
        padding: 8px 12px;
        cursor: pointer;
        font-size: 0.9em;
    }
    .autocomplete-suggestions div:hover,
    .autocomplete-suggestions div.active {
        background: #f8f9fa;
    }
    .text-available { color: #28a745; }
    .text-taken { color: #dc3545; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = $('#employee-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('employee.index') }}',
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'employee_id', name: 'employee_id' },
            { data: 'name', name: 'name' },
            { data: 'divisi', name: 'divisi', defaultContent: '<em class="text-muted">—</em>' },
            { data: 'company_code', name: 'company_code' },
            { data: 'phone', name: 'phone', defaultContent: '<em class="text-muted">—</em>' },
            { data: 'email', name: 'email', defaultContent: '<em class="text-muted">—</em>' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    function setupCompanyAutocomplete(inputId, statusId) {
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

        const search = async () => {
            if (abortCtrl) {
                abortCtrl.abort();
            }
            abortCtrl = new AbortController();

            const q = input.value.trim();
            hide();
            status.textContent = '';
            status.className = 'form-text';

            if (q.length < 2) return;

            try {
                const res = await fetch(`{{ route('employee.autocomplete-company') }}?term=${encodeURIComponent(q)}`, {
                    signal: abortCtrl.signal
                });
                const data = await res.json();

                if (data.length > 0) {
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.innerHTML = `<strong>${item.label}</strong>`;
                        div.style.padding = '6px 10px';
                        div.style.cursor = 'pointer';
                        div.onclick = () => {
                            input.value = item.value;
                            hide();
                            status.textContent = 'Company selected';
                            status.className = 'form-text text-success';
                        };
                        box.appendChild(div);
                    });
                    box.style.display = 'block';
                } else {
                    status.textContent = 'Company not found';
                    status.className = 'form-text text-danger';
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    status.textContent = 'Error';
                    status.className = 'form-text text-danger';
                }
            }
        };

        input.addEventListener('input', search);
        input.addEventListener('focus', search);
        input.addEventListener('keydown', e => {
            const items = box.querySelectorAll('div');
            if (e.key === 'ArrowDown') { e.preventDefault(); focus++; addActive(items); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); focus--; addActive(items); }
            else if (e.key === 'Enter') { e.preventDefault(); if (focus > -1) items[focus]?.click(); }
        });

        document.addEventListener('click', e => {
            if (!input.contains(e.target) && !box.contains(e.target)) {
                hide();
            }
        });

        function addActive(items) {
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

    setupCompanyAutocomplete('create_company_code', 'company-status');
    setupCompanyAutocomplete('edit_company_code', 'edit-company-status');

    $('#create-employee-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#create-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#createEmployeeModal').modal('hide');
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

    $(document).on('click', '.edit-employee', function () {
        const id = $(this).data('id');
        $('#edit-employee-form').attr('action', `{{ url('portal/employee') }}/${id}`);
        $('#edit_employee_id').val($(this).data('employee_id'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_divisi').val($(this).data('divisi') || '');
        $('#edit_company_code').val($(this).data('company_code') || '');
        $('#edit_phone').val($(this).data('phone') || '');
        $('#edit_email').val($(this).data('email') || '');
        $('#edit-company-status').text('');
        $('#editEmployeeModal').modal('show');
    });

    $('#edit-employee-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#edit-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: res => {
                $('#editEmployeeModal').modal('hide');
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

    $(document).on('click', '.delete-employee', function (e) {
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
                    error: xhr => {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Failed to delete!' });
                    },
                    complete: () => btn.removeClass('btn-loading').prop('disabled', false)
                });
            } else {
                btn.removeClass('btn-loading').prop('disabled', false);
            }
        });
    });

    $('#import-employee-form').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').addClass('btn-loading').prop('disabled', true);
        $.ajax({
            url: this.action,
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: res => {
                $('#importEmployeeModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 3000 });
                this.reset();
            },
            error: xhr => {
                Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Import failed!' });
            },
            complete: () => btn.removeClass('btn-loading').prop('disabled', false)
        });
    });
});
</script>
@endpush