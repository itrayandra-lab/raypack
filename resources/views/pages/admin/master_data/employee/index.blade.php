@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view employees')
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
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create employees')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createEmployeeModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    @can('create employees')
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

                <table id="employees-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIK</th>
                            <th>Nama</th>
                            <th>Divisi</th>
                            <th>Perusahaan</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Tanggal Masuk</th>
                            <th>Status</th>
                            <th>Bank</th>
                            @canany(['edit employees', 'delete employees'])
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

@can('create employees')
<div class="modal fade" id="createEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Karyawan</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-employee-form" action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Sapaan</label>
                                <select name="salutation" class="form-control">
                                    <option value="">Pilih Sapaan</option>
                                    <option value="Bpk.">Bpk.</option>
                                    <option value="Ibu">Ibu</option>
                                    <option value="Kak">Kak</option>
                                    <option value="Mas">Mas</option>
                                    <option value="Mbak">Mbak</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>NIK <span class="text-danger">*</span></label>
                                <input type="text" name="employee_id" class="form-control" placeholder="Masukkan NIK" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Divisi <span class="text-danger">*</span></label>
                                <select name="division_id" class="form-control" required>
                                    <option value="">Pilih Divisi</option>
                                    @foreach($divisions as $division)
                                        <option value="{{ $division->id }}">{{ $division->division_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Perusahaan <span class="text-danger">*</span></label>
                                <select name="company_id" class="form-control" required>
                                    <option value="">Pilih Perusahaan</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}">{{ $company->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Masukkan email">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="phone" class="form-control" placeholder="Masukkan nomor telepon">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Bergabung</label>
                                <input type="date" name="join_date" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="Active">Active</option>
                                    <option value="Resigned">Resigned</option>
                                    <option value="Terminated">Terminated</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanda Tangan</label>
                                <input type="file" name="signature" class="form-control" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG. Maksimal 10MB</small>
                            </div>
                        </div>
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

@can('edit employees')
<div class="modal fade" id="editEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Karyawan</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            {{-- Nav tabs di LUAR form --}}
            <div class="modal-body" style="padding-bottom:0;">
                <ul class="nav nav-tabs" id="editEmployeeTabs">
                    <li class="active"><a href="#edit-emp-info-tab" data-toggle="tab"><i class="fa fa-user"></i> Info Karyawan</a></li>
                    <li><a href="#edit-emp-bank-tab" data-toggle="tab" id="edit-emp-bank-tab-link"><i class="fa fa-bank"></i> Rekening Bank</a></li>
                </ul>
            </div>
            <div class="tab-content">
                {{-- TAB INFO: di dalam form --}}
                <div class="tab-pane active" id="edit-emp-info-tab">
                    <form id="edit-employee-form" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-body" style="padding-top:15px;">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Sapaan</label>
                                        <select name="salutation" id="edit_salutation" class="form-control">
                                            <option value="">Pilih Sapaan</option>
                                            <option value="Bpk.">Bpk.</option>
                                            <option value="Ibu">Ibu</option>
                                            <option value="Kak">Kak</option>
                                            <option value="Mas">Mas</option>
                                            <option value="Mbak">Mbak</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>NIK <span class="text-danger">*</span></label>
                                        <input type="text" name="employee_id" id="edit_employee_id" class="form-control" placeholder="Masukkan NIK" required>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_name" class="form-control" placeholder="Masukkan nama lengkap" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Divisi <span class="text-danger">*</span></label>
                                        <select name="division_id" id="edit_division_id" class="form-control" required>
                                            <option value="">Pilih Divisi</option>
                                            @foreach($divisions as $division)
                                                <option value="{{ $division->id }}">{{ $division->division_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Perusahaan <span class="text-danger">*</span></label>
                                        <select name="company_id" id="edit_company_id" class="form-control" required>
                                            <option value="">Pilih Perusahaan</option>
                                            @foreach($companies as $company)
                                                <option value="{{ $company->id }}">{{ $company->nama }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email</label>
                                        <input type="email" name="email" id="edit_email" class="form-control" placeholder="Masukkan email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Telepon</label>
                                        <input type="text" name="phone" id="edit_phone" class="form-control" placeholder="Masukkan nomor telepon">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tanggal Bergabung</label>
                                        <input type="date" name="join_date" id="edit_join_date" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Status <span class="text-danger">*</span></label>
                                        <select name="status" id="edit_status" class="form-control" required>
                                            <option value="Active">Active</option>
                                            <option value="Resigned">Resigned</option>
                                            <option value="Terminated">Terminated</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tanda Tangan</label>
                                        <div id="edit_signature_preview" style="margin-bottom: 10px;"></div>
                                        <input type="file" name="signature" id="edit_signature" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG. Maksimal 10MB</small>
                                    </div>
                                </div>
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

                {{-- TAB BANK: di LUAR form --}}
                <div class="tab-pane" id="edit-emp-bank-tab">
                    <div class="modal-body" style="padding-top:15px;">
                        <div class="row" style="margin-bottom:10px;">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-success btn-sm" id="btn-add-emp-bank">
                                    <i class="fa fa-plus"></i> Tambah Rekening
                                </button>
                            </div>
                        </div>
                        <div id="emp-bank-accounts-list">
                            <div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                        </div>
                        <div id="emp-bank-form-wrapper" style="display:none; margin-top:15px;">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <span id="emp-bank-form-title">Tambah Rekening</span>
                                    <button type="button" class="close" id="btn-cancel-emp-bank"><span>&times;</span></button>
                                </div>
                                <div class="panel-body">
                                    <input type="hidden" id="emp_bank_account_id">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank <span class="text-danger">*</span></label>
                                                <select id="emp_ba_bank_id" class="form-control select2-emp-bank" required>
                                                    <option value="">-- Pilih Bank --</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>No. Rekening <span class="text-danger">*</span></label>
                                                <input type="text" id="emp_ba_account_number" class="form-control" placeholder="Nomor rekening">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Nama Pemilik <span class="text-danger">*</span></label>
                                                <input type="text" id="emp_ba_account_name" class="form-control" placeholder="Nama sesuai rekening">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Cabang</label>
                                                <input type="text" id="emp_ba_branch" class="form-control" placeholder="Cabang bank">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Catatan</label>
                                                <input type="text" id="emp_ba_notes" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group" style="margin-top:25px;">
                                                <label><input type="checkbox" id="emp_ba_is_primary"> Rekening Utama</label>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-save-emp-bank">
                                        <i class="fa fa-save"></i> Simpan Rekening
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endcan

@can('create employees')
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Import Data Karyawan</h4>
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
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    @can('view employees')
    const table = $('#employees-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('employees.index') }}",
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
            { data: 'employee_id', name: 'employee_id' },
            { data: 'name', name: 'name' },
            { data: 'division_id', name: 'division_id' },
            { data: 'company_id', name: 'company_id' },
            { data: 'email', name: 'email' },
            { data: 'phone', name: 'phone' },
            { data: 'join_date', name: 'join_date' },
            { data: 'status', name: 'status' },
            { data: 'bank_preview', name: 'bank_preview', orderable: false, searchable: false }
            @canany(['edit employees', 'delete employees'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('create employees')
    $('#create-employee-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#create-submit-btn').prop('disabled', true);
        
        const formData = new FormData(this);
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#createEmployeeModal').modal('hide');
                $('#create-employee-form')[0].reset();
                $('#create_signature_preview').remove();
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                if (errors) {
                    let errorMsg = '';
                    Object.values(errors).forEach(error => {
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
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                    });
                }
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });

    // Preview signature on file select for create modal
    $('#create-employee-form input[name="signature"]').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const existing = $('#create_signature_preview');
                if (existing.length) {
                    existing.attr('src', e.target.result);
                } else {
                    $('#create-employee-form input[name="signature"]').closest('.form-group').prepend(
                        '<img id="create_signature_preview" src="' + e.target.result + '" alt="Preview" style="max-height: 60px; margin-bottom: 8px;">'
                    );
                }
            }
            reader.readAsDataURL(file);
        }
    });
    @endcan

    @can('edit employees')
    $(document).on('click', '.edit-employee', function() {
        const data = $(this).data();
        $('#edit_salutation').val(data.salutation);
        $('#edit_employee_id').val(data.employee_id);
        $('#edit_name').val(data.name);
        $('#edit_division_id').val(data.division_id);
        $('#edit_company_id').val(data.company_id);
        $('#edit_phone').val(data.phone);
        $('#edit_email').val(data.email);
        $('#edit_join_date').val(data.join_date);
        $('#edit_status').val(data.status);
        
        // Signature preview
        const previewContainer = $('#edit_signature_preview');
        if (data.signature) {
            previewContainer.html('<img src="' + data.signature + '" alt="Tanda Tangan" style="max-height: 60px; margin-bottom: 5px;"><br><small class="text-muted"><i class="fa fa-check"></i> Tanda tangan sudah ada</small>');
        } else {
            previewContainer.html('<small class="text-muted"><i class="fa fa-info-circle"></i> Belum ada tanda tangan</small>');
        }
        
        $('#edit-employee-form').attr('action', '{{ url('portal/employees') }}/' + data.id);
        // Reset bank tab
        currentEmpId = data.id;
        empBankLoaded = false;
        $('#emp-bank-form-wrapper').hide();
        $('#emp-bank-accounts-list').html('<div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>');
        $('#editEmployeeTabs a[href="#edit-emp-info-tab"]').tab('show');
        $('#editEmployeeModal').modal('show');
    });

    // ===================== EMPLOYEE BANK ACCOUNT LOGIC =====================
    let currentEmpId = null;
    let empBankLoaded = false;
    let empBankListLoaded = false;

    function loadEmpBankList(callback) {
        if (empBankListLoaded) { callback(); return; }
        $.get("{{ route('banks.list') }}", function(res) {
            if (res.success) {
                empBankListLoaded = true;
                const opts = res.data.map(b => `<option value="${b.id}">${b.bank_code ? b.bank_code + ' - ' : ''}${b.bank_name}</option>`).join('');
                $('#emp_ba_bank_id').append(opts);
            }
            $('#emp_ba_bank_id').select2({
                placeholder: '-- Pilih Bank --',
                allowClear: true,
                dropdownParent: $('#edit-emp-bank-tab'),
                width: '100%'
            });
            callback();
        });
    }

    function loadEmpBankAccounts(empId) {
        $.get("{{ route('bank-accounts.index') }}", { type: 'employee', id: empId }, function(res) {
            const list = $('#emp-bank-accounts-list');
            if (!res.success || res.data.length === 0) {
                list.html('<p class="text-muted text-center">Belum ada rekening bank.</p>');
                return;
            }
            let html = '<table class="table table-bordered table-sm"><thead><tr><th>Bank</th><th>No. Rekening</th><th>Nama</th><th>Cabang</th><th>Utama</th><th>Aksi</th></tr></thead><tbody>';
            res.data.forEach(function(acc) {
                const bankName = acc.bank ? (acc.bank.bank_code ? acc.bank.bank_code + ' - ' : '') + acc.bank.bank_name : '-';
                const primary = acc.is_primary ? '<span class="badge badge-success">Utama</span>' : '';
                html += `<tr>
                    <td>${bankName}</td>
                    <td>${acc.account_number}</td>
                    <td>${acc.account_name}</td>
                    <td>${acc.branch || '-'}</td>
                    <td>${primary}</td>
                    <td>
                        <button class="btn btn-xs btn-warning btn-edit-emp-bank"
                            data-id="${acc.id}" data-bank_id="${acc.bank_id}"
                            data-account_number="${acc.account_number}" data-account_name="${acc.account_name}"
                            data-branch="${acc.branch || ''}" data-notes="${acc.notes || ''}"
                            data-is_primary="${acc.is_primary ? 1 : 0}">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button class="btn btn-xs btn-danger btn-delete-emp-bank" data-id="${acc.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            list.html(html);
        });
    }

    $('#edit-emp-bank-tab-link').on('click', function() {
        if (!empBankLoaded && currentEmpId) {
            loadEmpBankList(function() {
                loadEmpBankAccounts(currentEmpId);
                empBankLoaded = true;
            });
        }
    });

    $('#btn-add-emp-bank').on('click', function() {
        $('#emp_bank_account_id').val('');
        $('#emp_ba_account_number, #emp_ba_account_name, #emp_ba_branch, #emp_ba_notes').val('');
        $('#emp_ba_is_primary').prop('checked', false);
        $('#emp-bank-form-title').text('Tambah Rekening');
        loadEmpBankList(function() {
            $('#emp_ba_bank_id').val('').trigger('change');
            $('#emp-bank-form-wrapper').show();
        });
    });

    $(document).on('click', '.btn-edit-emp-bank', function() {
        const d = $(this).data();
        $('#emp_bank_account_id').val(d.id);
        $('#emp_ba_account_number').val(d.account_number);
        $('#emp_ba_account_name').val(d.account_name);
        $('#emp_ba_branch').val(d.branch);
        $('#emp_ba_notes').val(d.notes);
        $('#emp_ba_is_primary').prop('checked', d.is_primary == 1);
        $('#emp-bank-form-title').text('Edit Rekening');
        loadEmpBankList(function() {
            $('#emp_ba_bank_id').val(d.bank_id).trigger('change');
            $('#emp-bank-form-wrapper').show();
        });
    });

    $('#btn-cancel-emp-bank').on('click', function() { $('#emp-bank-form-wrapper').hide(); });

    $('#btn-save-emp-bank').on('click', function() {
        const accountId = $('#emp_bank_account_id').val();
        const payload = {
            bank_id: $('#emp_ba_bank_id').val(),
            account_number: $('#emp_ba_account_number').val(),
            account_name: $('#emp_ba_account_name').val(),
            branch: $('#emp_ba_branch').val(),
            notes: $('#emp_ba_notes').val(),
            is_primary: $('#emp_ba_is_primary').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        if (!payload.bank_id || !payload.account_number || !payload.account_name) {
            Swal.fire('Perhatian', 'Bank, No. Rekening, dan Nama wajib diisi.', 'warning');
            return;
        }
        let url, method;
        if (accountId) {
            url = "{{ url('portal/bank-accounts') }}/" + accountId;
            method = 'PUT';
        } else {
            url = "{{ route('bank-accounts.store') }}";
            method = 'POST';
            payload.type = 'employee';
            payload.id = currentEmpId;
        }
        $.ajax({
            url, method, data: payload,
            success: function(res) {
                if (res.success) {
                    $('#emp-bank-form-wrapper').hide();
                    loadEmpBankAccounts(currentEmpId);
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
            }
        });
    });

    $(document).on('click', '.btn-delete-emp-bank', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus rekening ini?', icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#d33',
            confirmButtonText: 'Hapus', cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/bank-accounts') }}/" + id,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function() {
                        loadEmpBankAccounts(currentEmpId);
                        table.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1500, showConfirmButton: false });
                    }
                });
            }
        });
    });
    // ===================== END EMPLOYEE BANK ACCOUNT LOGIC =====================

    // Preview signature on file select for edit modal
    $('#edit_signature').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#edit_signature_preview').html('<img src="' + e.target.result + '" alt="Preview" style="max-height: 60px; margin-bottom: 5px;"><br><small class="text-muted"><i class="fa fa-upload"></i> Tanda tangan baru akan diupload</small>');
            }
            reader.readAsDataURL(file);
        }
    });

    $('#edit-employee-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#edit-submit-btn').prop('disabled', true);
        
        const formData = new FormData(this);
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#editEmployeeModal').modal('hide');
                table.ajax.reload();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    timer: 2000
                });
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                if (errors) {
                    let errorMsg = '';
                    Object.values(errors).forEach(error => {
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
                        text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                    });
                }
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
    @endcan

    @can('delete employees')
    $(document).on('click', '.delete-employee', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        
        Swal.fire({
            title: 'Yakin ingin menghapus?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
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

    @can('create employees')
    function loadImportInstructions() {
        $.get('{{ route('employees.import.instructions') }}')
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
        window.location.href = '{{ route('employees.template.download') }}';
    });

    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route('employees.import') }}',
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
    @endcan
});
</script>
@endpush