@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view companies')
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
                    @can('create companies')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createCompanyModal">
                        <i class="fa fa-plus"></i> <span>Tambah Data</span>
                    </button>
                    @endcan
                    @can('create companies')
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

                <table id="companies-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Perusahaan</th>
                            <th>Kode</th>
                            <th>Alamat</th>
                            <th>NPWP</th>
                            <th>Telepon</th>
                            <th>Email</th>
                            <th>Bank</th>
                            @canany(['edit companies', 'delete companies'])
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

@can('create companies')
<div class="modal fade" id="createCompanyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Tambah Perusahaan</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-company-form" action="{{ route('companies.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <ul class="nav nav-tabs" id="createCompanyTabs">
                        <li class="active"><a href="#create-info-tab" data-toggle="tab"><i class="fa fa-building"></i> Info Perusahaan</a></li>
                        <li><a href="#create-bank-tab" data-toggle="tab"><i class="fa fa-bank"></i> Rekening Bank</a></li>
                    </ul>
                    <div class="tab-content" style="padding-top:15px;">
                        <div class="tab-pane active" id="create-info-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Nama Perusahaan <span class="text-danger">*</span></label>
                                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama perusahaan" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kode Perusahaan <span class="text-danger">*</span></label>
                                        <input type="text" name="code" class="form-control" placeholder="Contoh: MKY" maxlength="10" required>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Alamat <span class="text-danger">*</span></label>
                                <textarea name="address" class="form-control" rows="3" placeholder="Masukkan alamat lengkap" required></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>NPWP</label>
                                        <input type="text" name="npwp" class="form-control" placeholder="Masukkan nomor NPWP" maxlength="20">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Telepon</label>
                                        <input type="text" name="phone" class="form-control" placeholder="Masukkan nomor telepon" maxlength="20">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Official</label>
                                        <input type="email" name="email" class="form-control" placeholder="Masukkan email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Warna Perusahaan</label>
                                        <input type="color" name="color" class="form-control" value="#3c8dbc" style="height:38px; padding:2px 4px;">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Surat Jalan</label>
                                        <input type="email" name="email_delivery_note" class="form-control" placeholder="Masukkan email untuk delivery note">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Purchase Order</label>
                                        <input type="email" name="email_purchase_order" class="form-control" placeholder="Masukkan email untuk purchase order">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Logo Perusahaan</label>
                                        <input type="file" name="logo" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 2MB</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kop Surat Potrait - Header</label>
                                        <input type="file" name="letterhead_portrait_header" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 2MB</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kop Surat Potrait - Footer</label>
                                        <input type="file" name="letterhead_portrait_footer" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 2MB</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane" id="create-bank-tab">
                            <p class="text-muted"><small><i class="fa fa-info-circle"></i> Rekening bank dapat ditambahkan setelah perusahaan disimpan.</small></p>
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

@can('edit companies')
<div class="modal fade" id="editCompanyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Perusahaan</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            {{-- Nav tabs di LUAR form agar tidak bentrok --}}
            <div class="modal-body" style="padding-bottom:0;">
                <ul class="nav nav-tabs" id="editCompanyTabs">
                    <li class="active"><a href="#edit-info-tab" data-toggle="tab"><i class="fa fa-building"></i> Info Perusahaan</a></li>
                    <li><a href="#edit-bank-tab" data-toggle="tab" id="edit-bank-tab-link"><i class="fa fa-bank"></i> Rekening Bank</a></li>
                </ul>
            </div>
            <div class="tab-content">
                {{-- TAB INFO: di dalam form --}}
                <div class="tab-pane active" id="edit-info-tab">
                    <form id="edit-company-form" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-body" style="padding-top:15px;">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Nama Perusahaan <span class="text-danger">*</span></label>
                                        <input type="text" name="nama" id="edit_nama" class="form-control" placeholder="Masukkan nama perusahaan" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kode Perusahaan <span class="text-danger">*</span></label>
                                        <input type="text" name="code" id="edit_code" class="form-control" placeholder="Contoh: MKY" maxlength="10" required>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Alamat <span class="text-danger">*</span></label>
                                <textarea name="address" id="edit_address" class="form-control" rows="3" placeholder="Masukkan alamat lengkap" required></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>NPWP</label>
                                        <input type="text" name="npwp" id="edit_npwp" class="form-control" placeholder="Masukkan nomor NPWP" maxlength="20">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Telepon</label>
                                        <input type="text" name="phone" id="edit_phone" class="form-control" placeholder="Masukkan nomor telepon" maxlength="20">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Official</label>
                                        <input type="email" name="email" id="edit_email" class="form-control" placeholder="Masukkan email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Warna Perusahaan</label>
                                        <input type="color" name="color" id="edit_color" class="form-control" value="#3c8dbc" style="height:38px; padding:2px 4px;">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Surat Jalan</label>
                                        <input type="email" name="email_delivery_note" id="edit_email_delivery_note" class="form-control" placeholder="Masukkan email untuk delivery note">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email Purchase Order</label>
                                        <input type="email" name="email_purchase_order" id="edit_email_purchase_order" class="form-control" placeholder="Masukkan email untuk purchase order">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Logo Perusahaan</label>
                                        <div id="current-logo" class="mb-2" style="display: none;">
                                            <img id="logo-preview" src="" alt="Logo" class="img-thumbnail" style="max-height: 100px;">
                                            <p class="text-muted">Logo saat ini</p>
                                        </div>
                                        <input type="file" name="logo" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 2MB. Kosongkan jika tidak ingin mengubah logo.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kop Surat Potrait - Header</label>
                                        <div id="current-letterhead-header" class="mb-2" style="display: none;">
                                            <img id="letterhead-header-preview" src="" alt="Letterhead Header" class="img-thumbnail" style="max-height: 100px;">
                                            <p class="text-muted">Header saat ini</p>
                                        </div>
                                        <input type="file" name="letterhead_portrait_header" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 2MB. Kosongkan jika tidak ingin mengubah.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kop Surat Potrait - Footer</label>
                                        <div id="current-letterhead-footer" class="mb-2" style="display: none;">
                                            <img id="letterhead-footer-preview" src="" alt="Letterhead Footer" class="img-thumbnail" style="max-height: 100px;">
                                            <p class="text-muted">Footer saat ini</p>
                                        </div>
                                        <input type="file" name="letterhead_portrait_footer" class="form-control" accept="image/*">
                                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 2MB. Kosongkan jika tidak ingin mengubah.</small>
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

                {{-- TAB BANK: di LUAR form, tidak akan trigger submit --}}
                <div class="tab-pane" id="edit-bank-tab">
                    <div class="modal-body" style="padding-top:15px;">
                        <div class="row" style="margin-bottom:10px;">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-success btn-sm" id="btn-add-bank-account">
                                    <i class="fa fa-plus"></i> Tambah Rekening
                                </button>
                            </div>
                        </div>
                        <div id="bank-accounts-list">
                            <div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                        </div>
                        <div id="bank-account-form-wrapper" style="display:none; margin-top:15px;">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <span id="bank-form-title">Tambah Rekening</span>
                                    <button type="button" class="close" id="btn-cancel-bank"><span>&times;</span></button>
                                </div>
                                <div class="panel-body">
                                    <input type="hidden" id="bank_account_id">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank <span class="text-danger">*</span></label>
                                                <select id="ba_bank_id" class="form-control select2-bank" required>
                                                    <option value="">-- Pilih Bank --</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>No. Rekening <span class="text-danger">*</span></label>
                                                <input type="text" id="ba_account_number" class="form-control" placeholder="Nomor rekening">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Nama Pemilik Rekening <span class="text-danger">*</span></label>
                                                <input type="text" id="ba_account_name" class="form-control" placeholder="Nama sesuai rekening">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Cabang</label>
                                                <input type="text" id="ba_branch" class="form-control" placeholder="Cabang bank">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Catatan</label>
                                                <input type="text" id="ba_notes" class="form-control" placeholder="Catatan tambahan">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group" style="margin-top:25px;">
                                                <label>
                                                    <input type="checkbox" id="ba_is_primary"> Jadikan Rekening Utama
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-save-bank-account">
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

@can('create companies')
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Import Data Perusahaan</h4>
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
<script>$(document).ready(function() {
    @can('view companies')
    const table = $('#companies-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('companies.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'nama', name: 'nama' },
            { data: 'code', name: 'code' },
            { data: 'address', name: 'address' },
            { data: 'npwp', name: 'npwp' },
            { data: 'phone', name: 'phone' },
            { data: 'email', name: 'email' },
            { data: 'bank_preview', name: 'bank_preview', orderable: false, searchable: false }
            @canany(['edit companies', 'delete companies'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ]
    });
    @endcan

    @can('create companies')
    $('#create-company-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#create-submit-btn').prop('disabled', true);
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: function(response) {
                $('#createCompanyModal').modal('hide');
                $('#create-company-form')[0].reset();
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

    @can('edit companies')
    $(document).on('click', '.edit-company', function() {
        const companyId = $(this).data('id');
        const btn = $(this);
        
        $.ajax({
            url: "{{ url('portal/companies') }}/" + companyId,
            method: 'GET',
            beforeSend: function() {
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
            },
            success: function(response) {
                const data = response.data;
                $('#edit_nama').val(data.nama);
                $('#edit_code').val(data.code);
                $('#edit_address').val(data.address);
                $('#edit_npwp').val(data.npwp);
                $('#edit_phone').val(data.phone);
                $('#edit_email').val(data.email);
                $('#edit_email_delivery_note').val(data.email_delivery_note);
                $('#edit_email_purchase_order').val(data.email_purchase_order);
                $('#edit_color').val(data.color || '#3c8dbc');
                
                if (data.logo_path) {
                    $('#logo-preview').attr('src', "{{ asset('storage') }}/" + data.logo_path);
                    $('#current-logo').show();
                } else {
                    $('#current-logo').hide();
                }

                if (data.letterhead_portrait_header) {
                    $('#letterhead-header-preview').attr('src', "{{ asset('storage') }}/" + data.letterhead_portrait_header);
                    $('#current-letterhead-header').show();
                } else {
                    $('#current-letterhead-header').hide();
                }

                if (data.letterhead_portrait_footer) {
                    $('#letterhead-footer-preview').attr('src', "{{ asset('storage') }}/" + data.letterhead_portrait_footer);
                    $('#current-letterhead-footer').show();
                } else {
                    $('#current-letterhead-footer').hide();
                }
                
                $('#edit-company-form').attr('action', "{{ url('portal/companies') }}/" + data.id);
                currentCompanyId = data.id;
                bankAccountsLoaded = false;
                $('#bank-account-form-wrapper').hide();
                $('#bank-accounts-list').html('<div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>');
                $('#editCompanyTabs a[href="#edit-info-tab"]').tab('show');
                $('#editCompanyModal').modal('show');
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memuat data', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fa fa-edit"></i>');
            }
        });
});

    // ===================== BANK ACCOUNT LOGIC =====================
    let currentCompanyId = null;
    let bankAccountsLoaded = false;
    let bankListLoaded = false;

    function loadBankList(callback) {
        if (bankListLoaded) { callback(); return; }
        $.get("{{ route('banks.list') }}", function(res) {
            if (res.success) {
                bankListLoaded = true;
                const opts = res.data.map(b => `<option value="${b.id}">${b.bank_code ? b.bank_code + ' - ' : ''}${b.bank_name}</option>`).join('');
                $('#ba_bank_id').append(opts);
            }
            // Init select2 after options loaded
            $('#ba_bank_id').select2({
                placeholder: '-- Pilih Bank --',
                allowClear: true,
                dropdownParent: $('#edit-bank-tab'),
                width: '100%'
            });
            callback();
        });
    }

    function loadBankAccounts(companyId) {
        $.get("{{ route('bank-accounts.index') }}", { type: 'company', id: companyId }, function(res) {
            const list = $('#bank-accounts-list');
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
                        <button class="btn btn-xs btn-warning btn-edit-bank"
                            data-id="${acc.id}" data-bank_id="${acc.bank_id}"
                            data-account_number="${acc.account_number}" data-account_name="${acc.account_name}"
                            data-branch="${acc.branch || ''}" data-notes="${acc.notes || ''}"
                            data-is_primary="${acc.is_primary ? 1 : 0}">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button class="btn btn-xs btn-danger btn-delete-bank" data-id="${acc.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            list.html(html);
        });
    }

    $('#edit-bank-tab-link').on('click', function() {
        if (!bankAccountsLoaded && currentCompanyId) {
            loadBankList(function() {
                loadBankAccounts(currentCompanyId);
                bankAccountsLoaded = true;
            });
        }
    });

    $('#btn-add-bank-account').on('click', function() {
        $('#bank_account_id').val('');
        $('#ba_account_number, #ba_account_name, #ba_branch, #ba_notes').val('');
        $('#ba_is_primary').prop('checked', false);
        $('#bank-form-title').text('Tambah Rekening');
        loadBankList(function() {
            $('#ba_bank_id').val('').trigger('change');
            $('#bank-account-form-wrapper').show();
        });
    });

    $(document).on('click', '.btn-edit-bank', function() {
        const d = $(this).data();
        $('#bank_account_id').val(d.id);
        $('#ba_account_number').val(d.account_number);
        $('#ba_account_name').val(d.account_name);
        $('#ba_branch').val(d.branch);
        $('#ba_notes').val(d.notes);
        $('#ba_is_primary').prop('checked', d.is_primary == 1);
        $('#bank-form-title').text('Edit Rekening');
        loadBankList(function() {
            $('#ba_bank_id').val(d.bank_id).trigger('change');
            $('#bank-account-form-wrapper').show();
        });
    });

    $('#btn-cancel-bank').on('click', function() { $('#bank-account-form-wrapper').hide(); });

    $('#btn-save-bank-account').on('click', function() {
        const accountId = $('#bank_account_id').val();
        const payload = {
            bank_id: $('#ba_bank_id').val(),            account_number: $('#ba_account_number').val(),
            account_name: $('#ba_account_name').val(),
            branch: $('#ba_branch').val(),
            notes: $('#ba_notes').val(),
            is_primary: $('#ba_is_primary').is(':checked') ? 1 : 0,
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
            payload.type = 'company';
            payload.id = currentCompanyId;
        }
        $.ajax({
            url, method, data: payload,
            success: function(res) {
                if (res.success) {
                    $('#bank-account-form-wrapper').hide();
                    loadBankAccounts(currentCompanyId);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
            }
        });
    });

    $(document).on('click', '.btn-delete-bank', function() {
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
                        loadBankAccounts(currentCompanyId);
                        Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1500, showConfirmButton: false });
                    }
                });
            }
        });
    });
    // ===================== END BANK ACCOUNT LOGIC =====================
    $('#edit-company-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#edit-submit-btn').prop('disabled', true);
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: new FormData(this),
            contentType: false,
            processData: false,
            success: function(response) {
                $('#editCompanyModal').modal('hide');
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

    @can('delete companies')
    $(document).on('click', '.delete-company', function(e) {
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

    @can('create companies')
    function loadImportInstructions() {
        $.get("{{ route('companies.import.instructions') }}")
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
        window.location.href = "{{ route('companies.template.download') }}";
    });

    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: "{{ route('companies.import') }}",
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