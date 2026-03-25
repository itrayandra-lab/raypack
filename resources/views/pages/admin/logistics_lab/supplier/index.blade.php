@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view suppliers')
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
            <h4><i class="fa fa-info-circle"></i> Informasi Supplier</h4>
            <p><strong>Supplier</strong> adalah pemasok bahan baku untuk produksi kosmetik. Data supplier mencakup informasi kontak, alamat, dan status kerjasama untuk memastikan supply chain yang lancar.</p>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create suppliers')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createSupplierModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    
                    @can('create suppliers')
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa fa-download"></i> Import Data <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="{{ route('suppliers.download-template') }}"><i class="fa fa-file-excel-o text-success"></i> Download Template</a></li>
                            <li><a href="#" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload text-primary"></i> Import Data</a></li>
                        </ul>
                    </div>
                    @endcan
                </div>

                <table id="suppliers-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>Kode</th>
                            <th>Tipe Supplier</th>
                            <th>Alamat</th>
                            <th>Telepon</th>
                            <th>Contact Person</th>
                            <th>Status</th>
                            <th>Bank</th>
                            @canany(['edit suppliers', 'delete suppliers'])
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

@can('create suppliers')
<div class="modal fade" id="createSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Supplier</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-supplier-form" action="{{ route('suppliers.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Prefix / Awalan</label>
                                <select name="prefix" class="form-control select2">
                                    <option value="">Pilih Prefix</option>
                                    @foreach(company_prefixes() as $prefix)
                                        <option value="{{ $prefix }}">{{ $prefix }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Supplier <span class="text-danger">*</span></label>
                                <input type="text" name="supplier_name" class="form-control" placeholder="Masukkan nama supplier" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Supplier <span class="text-danger">*</span></label>
                                <input type="text" name="supplier_code" class="form-control" placeholder="Contoh: SUP-001" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipe Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_type_id" class="form-control select2" required>
                                    <option value="">Pilih Tipe Supplier</option>
                                    @foreach($supplier_types as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control" rows="3" placeholder="Alamat lengkap supplier" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Telepon</label>
                                <input type="text" name="phone" class="form-control" placeholder="Nomor telepon">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Email supplier">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Contact Person</label>
                                <input type="text" name="contact_person" class="form-control" placeholder="Nama contact person">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control select2" required>
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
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

@can('edit suppliers')
<div class="modal fade" id="editSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Supplier</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            {{-- Nav tabs di LUAR form --}}
            <div class="modal-body" style="padding-bottom:0;">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#edit-sup-info-tab" data-toggle="tab"><i class="fa fa-truck"></i> Info Supplier</a></li>
                    <li><a href="#edit-sup-bank-tab" data-toggle="tab" id="edit-sup-bank-tab-link"><i class="fa fa-bank"></i> Rekening Bank</a></li>
                </ul>
            </div>
            <div class="tab-content">
                {{-- TAB INFO: di dalam form --}}
                <div class="tab-pane active" id="edit-sup-info-tab">
                    <form id="edit-supplier-form" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body" style="padding-top:15px;">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Prefix / Awalan</label>
                                        <select name="prefix" id="edit_prefix" class="form-control select2">
                                            <option value="">Pilih Prefix</option>
                                            @foreach(company_prefixes() as $prefix)
                                                <option value="{{ $prefix }}">{{ $prefix }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Nama Supplier <span class="text-danger">*</span></label>
                                        <input type="text" name="supplier_name" id="edit_supplier_name" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kode Supplier <span class="text-danger">*</span></label>
                                        <input type="text" name="supplier_code" id="edit_supplier_code" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tipe Supplier <span class="text-danger">*</span></label>
                                        <select name="supplier_type_id" id="edit_supplier_type_id" class="form-control select2" required>
                                            <option value="">Pilih Tipe Supplier</option>
                                            @foreach($supplier_types as $type)
                                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Alamat <span class="text-danger">*</span></label>
                                <textarea name="address" id="edit_address" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Telepon</label>
                                        <input type="text" name="phone" id="edit_phone" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email</label>
                                        <input type="email" name="email" id="edit_email" class="form-control">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Contact Person</label>
                                        <input type="text" name="contact_person" id="edit_contact_person" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Status <span class="text-danger">*</span></label>
                                        <select name="status" id="edit_status" class="form-control select2" required>
                                            <option value="Active">Active</option>
                                            <option value="Inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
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

                {{-- TAB BANK: di LUAR form --}}
                <div class="tab-pane" id="edit-sup-bank-tab">
                    <div class="modal-body" style="padding-top:15px;">
                        <div class="row" style="margin-bottom:10px;">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-success btn-sm" id="btn-add-sup-bank">
                                    <i class="fa fa-plus"></i> Tambah Rekening
                                </button>
                            </div>
                        </div>
                        <div id="sup-bank-accounts-list">
                            <div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                        </div>
                        <div id="sup-bank-form-wrapper" style="display:none; margin-top:15px;">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <span id="sup-bank-form-title">Tambah Rekening</span>
                                    <button type="button" class="close" id="btn-cancel-sup-bank"><span>&times;</span></button>
                                </div>
                                <div class="panel-body">
                                    <input type="hidden" id="sup_bank_account_id">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank <span class="text-danger">*</span></label>
                                                <select id="sup_ba_bank_id" class="form-control" required>
                                                    <option value="">-- Pilih Bank --</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>No. Rekening <span class="text-danger">*</span></label>
                                                <input type="text" id="sup_ba_account_number" class="form-control" placeholder="Nomor rekening">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Nama Pemilik <span class="text-danger">*</span></label>
                                                <input type="text" id="sup_ba_account_name" class="form-control" placeholder="Nama sesuai rekening">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Cabang</label>
                                                <input type="text" id="sup_ba_branch" class="form-control" placeholder="Cabang bank">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Catatan</label>
                                                <input type="text" id="sup_ba_notes" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group" style="margin-top:25px;">
                                                <label><input type="checkbox" id="sup_ba_is_primary"> Rekening Utama</label>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-save-sup-bank">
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

@can('create suppliers')
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="importModalLabel">
                    <i class="fa fa-upload"></i> Import Data Supplier
                </h4>
            </div>
            <form id="importForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h5><i class="fa fa-info-circle"></i> Petunjuk Import:</h5>
                        <ul class="mb-0">
                            <li>Download template Excel terlebih dahulu</li>
                            <li>Isi data sesuai format yang disediakan</li>
                            <li>Kode supplier harus unik dan tidak boleh duplikat</li>
                            <li>Gunakan dropdown untuk tipe supplier dan status</li>
                            <li>Format email harus valid jika diisi</li>
                            <li>File maksimal 10MB dengan format .xlsx atau .xls</li>
                        </ul>
                    </div>
                    
                    <div class="form-group">
                        <label for="import_file">Pilih File Excel <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="import_file" name="import_file" accept=".xlsx,.xls" required>
                        <small class="text-muted">Format: .xlsx, .xls (Maksimal 10MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-upload"></i> Import Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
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
    $('.select2').select2({
        width: '100%'
    });

    @can('view suppliers')
    const table = $('#suppliers-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('suppliers.index') }}",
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
            { data: 'full_name', name: 'full_name' },
            { data: 'supplier_code', name: 'supplier_code' },
            { data: 'supplier_type', name: 'supplier_type' },
            { data: 'address', name: 'address' },
            { data: 'phone', name: 'phone' },
            { data: 'contact_person', name: 'contact_person' },
            { data: 'status', name: 'status' },
            { data: 'bank_preview', name: 'bank_preview', orderable: false, searchable: false }
            @canany(['edit suppliers', 'delete suppliers'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('create suppliers')
    $('#create-supplier-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createSupplierModal').modal('hide');
                $('#create-supplier-form')[0].reset();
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

    @can('edit suppliers')
    $('#edit-supplier-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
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

    $(document).on('click', '.edit-supplier', function() {
        const d = $(this).data();
        $('#edit_prefix').val(d.prefix).trigger('change');
        $('#edit_supplier_name').val(d.supplier_name);
        $('#edit_supplier_code').val(d.supplier_code);
        $('#edit_supplier_type_id').val(d.supplier_type_id).trigger('change');
        $('#edit_address').val(d.address);
        $('#edit_phone').val(d.phone);
        $('#edit_email').val(d.email);
        $('#edit_contact_person').val(d.contact_person);
        $('#edit_status').val(d.status).trigger('change');
        $('#edit-supplier-form').attr('action', "{{ route('suppliers.index') }}/" + d.id);
        // Reset bank tab
        currentSupId = d.id;
        supBankLoaded = false;
        $('#sup-bank-form-wrapper').hide();
        $('#sup-bank-accounts-list').html('<div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>');
        $('#editSupplierModal a[href="#edit-sup-info-tab"]').tab('show');
        $('#editSupplierModal').modal('show');
    });

    // ===================== SUPPLIER BANK ACCOUNT LOGIC =====================
    let currentSupId = null;
    let supBankLoaded = false;
    let supBankListLoaded = false;

    function loadSupBankList(callback) {
        if (supBankListLoaded) { callback(); return; }
        $.get("{{ route('banks.list') }}", function(res) {
            if (res.success) {
                supBankListLoaded = true;
                const opts = res.data.map(b => `<option value="${b.id}">${b.bank_code ? b.bank_code + ' - ' : ''}${b.bank_name}</option>`).join('');
                $('#sup_ba_bank_id').append(opts);
            }
            $('#sup_ba_bank_id').select2({
                placeholder: '-- Pilih Bank --',
                allowClear: true,
                dropdownParent: $('#edit-sup-bank-tab'),
                width: '100%'
            });
            callback();
        });
    }

    function loadSupBankAccounts(supId) {
        $.get("{{ route('bank-accounts.index') }}", { type: 'supplier', id: supId }, function(res) {
            const list = $('#sup-bank-accounts-list');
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
                        <button class="btn btn-xs btn-warning btn-edit-sup-bank"
                            data-id="${acc.id}" data-bank_id="${acc.bank_id}"
                            data-account_number="${acc.account_number}" data-account_name="${acc.account_name}"
                            data-branch="${acc.branch || ''}" data-notes="${acc.notes || ''}"
                            data-is_primary="${acc.is_primary ? 1 : 0}">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button class="btn btn-xs btn-danger btn-delete-sup-bank" data-id="${acc.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            list.html(html);
        });
    }

    $('#edit-sup-bank-tab-link').on('click', function() {
        if (!supBankLoaded && currentSupId) {
            loadSupBankList(function() {
                loadSupBankAccounts(currentSupId);
                supBankLoaded = true;
            });
        }
    });

    $('#btn-add-sup-bank').on('click', function() {
        $('#sup_bank_account_id').val('');
        $('#sup_ba_account_number, #sup_ba_account_name, #sup_ba_branch, #sup_ba_notes').val('');
        $('#sup_ba_is_primary').prop('checked', false);
        $('#sup-bank-form-title').text('Tambah Rekening');
        loadSupBankList(function() {
            $('#sup_ba_bank_id').val('').trigger('change');
            $('#sup-bank-form-wrapper').show();
        });
    });

    $(document).on('click', '.btn-edit-sup-bank', function() {
        const d = $(this).data();
        $('#sup_bank_account_id').val(d.id);
        $('#sup_ba_account_number').val(d.account_number);
        $('#sup_ba_account_name').val(d.account_name);
        $('#sup_ba_branch').val(d.branch);
        $('#sup_ba_notes').val(d.notes);
        $('#sup_ba_is_primary').prop('checked', d.is_primary == 1);
        $('#sup-bank-form-title').text('Edit Rekening');
        loadSupBankList(function() {
            $('#sup_ba_bank_id').val(d.bank_id).trigger('change');
            $('#sup-bank-form-wrapper').show();
        });
    });

    $('#btn-cancel-sup-bank').on('click', function() { $('#sup-bank-form-wrapper').hide(); });

    $('#btn-save-sup-bank').on('click', function() {
        const accountId = $('#sup_bank_account_id').val();
        const payload = {
            bank_id: $('#sup_ba_bank_id').val(),
            account_number: $('#sup_ba_account_number').val(),
            account_name: $('#sup_ba_account_name').val(),
            branch: $('#sup_ba_branch').val(),
            notes: $('#sup_ba_notes').val(),
            is_primary: $('#sup_ba_is_primary').is(':checked') ? 1 : 0,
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
            payload.type = 'supplier';
            payload.id = currentSupId;
        }
        $.ajax({
            url, method, data: payload,
            success: function(res) {
                if (res.success) {
                    $('#sup-bank-form-wrapper').hide();
                    loadSupBankAccounts(currentSupId);
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
            }
        });
    });

    $(document).on('click', '.btn-delete-sup-bank', function() {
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
                        loadSupBankAccounts(currentSupId);
                        table.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1500, showConfirmButton: false });
                    }
                });
            }
        });
    });
    // ===================== END SUPPLIER BANK ACCOUNT LOGIC =====================
    @endcan

    @can('delete suppliers')
    $(document).on('click', '.delete-supplier', function(e) {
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

    @can('create suppliers')
    $('#importForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengimpor...');
        
        $.ajax({
            url: "{{ route('suppliers.import') }}",
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                $('#importModal').modal('hide');
                $('#importForm')[0].reset();
                table.ajax.reload();
                
                let message = response.message;
                if (response.success_count > 0) {
                    message += `<br><strong>Berhasil:</strong> ${response.success_count} data`;
                }
                if (response.error_count > 0) {
                    message += `<br><strong>Gagal:</strong> ${response.error_count} data`;
                }
                
                Swal.fire({
                    icon: response.success ? 'success' : 'warning',
                    title: response.success ? 'Import Berhasil!' : 'Import Selesai dengan Peringatan',
                    html: message,
                    timer: response.success ? 3000 : null,
                    showConfirmButton: !response.success
                });
            },
            error: function(xhr) {
                let errorMessage = 'Gagal mengimpor data';
                
                if (xhr.responseJSON) {
                    errorMessage = xhr.responseJSON.message;
                    
                    if (xhr.responseJSON.errors && xhr.responseJSON.errors.length > 0) {
                        let errorDetails = '<br><br><strong>Detail Error:</strong><ul>';
                        xhr.responseJSON.errors.slice(0, 5).forEach(function(error) {
                            errorDetails += `<li>Baris ${error.row}: ${error.errors.join(', ')}</li>`;
                        });
                        if (xhr.responseJSON.errors.length > 5) {
                            errorDetails += `<li>... dan ${xhr.responseJSON.errors.length - 5} error lainnya</li>`;
                        }
                        errorDetails += '</ul>';
                        errorMessage += errorDetails;
                    }
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Import Gagal',
                    html: errorMessage,
                    width: '600px'
                });
            },
            complete: function() {
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });

    $('#importModal').on('hidden.bs.modal', function() {
        $('#importForm')[0].reset();
        $('#importForm').find('.is-invalid').removeClass('is-invalid');
        $('#importForm').find('.invalid-feedback').remove();
    });
    @endcan
});
</script>
@endpush