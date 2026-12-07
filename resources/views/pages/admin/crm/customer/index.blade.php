@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view customers')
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
            <h4><i class="fa fa-info-circle"></i> {{ __('page.page_header') }}</h4>
            <p>{{ __('page.page_description') }}</p>
            <ul class="mb-0">
                <li><strong>{{ __('page.name') }}</strong> - {{ __('page.info_name') }}</li>
                <li><strong>{{ __('page.code') }}</strong> - {{ __('page.info_code') }}</li>
                <li><strong>{{ __('page.address') }}</strong> - {{ __('page.info_address') }}</li>
                <li><strong>{{ __('page.sales_pic') }}</strong> - {{ __('page.info_sales_pic') }}</li>
            </ul>
        </div>
        
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title">{{ $page }}</h3>
            </div>
            <div class="panel-body">
                <div class="panel-action">
                    @can('create customers')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#customerModal">
                        <i class="fa fa-plus"></i> <span>{{ __('page.btn_add') }}</span>
                    </button>
                    @endcan
                    @can('create customers')
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown">
                            <i class="fa fa-download"></i> {{ __('page.btn_import') }} <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="javascript:void(0)" id="download-template-btn"><i class="fa fa-file-excel-o"></i> {{ __('page.btn_download_template') }}</a></li>
                            <li><a href="javascript:void(0)" data-toggle="modal" data-target="#importModal"><i class="fa fa-upload"></i> {{ __('page.btn_import_excel') }}</a></li>
                        </ul>
                    </div>
                    @endcan
                </div>

                <table id="datatable" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>{{ __('page.th_no') }}</th>
                            <th>{{ __('page.th_customer_name') }}</th>
                            <th>{{ __('page.th_code') }}</th>
                            <th>No. Telepon</th>
                            <th>{{ __('page.th_address') }}</th>
                            <th>{{ __('page.th_sales_pic') }}</th>
                            <th>Bank</th>
                            @canany(['edit customers', 'delete customers'])
                            <th>{{ __('page.th_action') }}</th>
                            @endcanany
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endcannot

@can('create customers')
<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="customerModalLabel">{{ __('page.title_add') }}</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="customerForm" action="{{ route('customers.store') }}" method="POST">
                @csrf
                <input type="hidden" id="customer_id" name="customer_id">
                <input type="hidden" id="method" name="_method" value="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ __('page.greeting') }}</label>
                                <select class="form-control" id="greeting" name="greeting">
                                    <option value="">{{ __('page.choose') }}</option>
                                    @foreach($greetings as $greet)
                                        <option value="{{ $greet }}">{{ $greet }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="form-group">
                                <label>{{ __('page.name') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_customer" name="nama_customer" placeholder="{{ __('page.placeholder_name') }}" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.code') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="code_cust" name="code_cust" placeholder="{{ __('page.placeholder_code') }}" required readonly>
                                <small id="code_cust_hint" class="text-muted">Ketik nama customer untuk membuat kode otomatis.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. Telepon</label>
                                <input type="text" class="form-control" id="phone" name="phone" placeholder="Contoh: 021-1234567 atau 08123456789">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>{{ __('page.sales_pic') }} <span class="text-danger">*</span></label>
                        <select class="form-control select2-sales" id="sales_pic_id" name="sales_pic_id" required>
                            <option value="">{{ __('page.choose_sales') }}</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">
                                    {{ $user->name }}
                                    @if($user->employee && $user->employee->company)
                                        - {{ $user->employee->company->name }}
                                    @endif
                                    @if($user->employee && $user->employee->division)
                                        ({{ $user->employee->division->division_name }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>{{ __('page.address') }} <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="address" name="address" rows="3" placeholder="{{ __('page.placeholder_address') }}" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('page.btn_cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <i class="fa fa-save"></i> {{ __('page.btn_save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('edit customers')
<div class="modal fade" id="editCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">{{ __('page.title_edit') }}</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            {{-- Nav tabs di LUAR form --}}
            <div class="modal-body" style="padding-bottom:0;">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#edit-cust-info-tab" data-toggle="tab"><i class="fa fa-user"></i> Info Customer</a></li>
                    <li><a href="#edit-cust-bank-tab" data-toggle="tab" id="edit-cust-bank-tab-link"><i class="fa fa-bank"></i> Rekening Bank</a></li>
                    <li><a href="#edit-cust-address-tab" data-toggle="tab" id="edit-cust-address-tab-link"><i class="fa fa-truck"></i> Alamat Pengiriman</a></li>
                </ul>
            </div>
            <div class="tab-content">
                {{-- TAB INFO: di dalam form --}}
                <div class="tab-pane active" id="edit-cust-info-tab">
                    <form id="editCustomerForm" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body" style="padding-top:15px;">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>{{ __('page.greeting') }}</label>
                                        <select class="form-control" id="edit_greeting" name="greeting">
                                            <option value="">{{ __('page.choose') }}</option>
                                            @foreach($greetings as $greet)
                                                <option value="{{ $greet }}">{{ $greet }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="form-group">
                                        <label>{{ __('page.name') }} <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="edit_nama_customer" name="nama_customer" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('page.code') }} <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="edit_code_cust" name="code_cust" required>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default" id="btn-regen-code">Generate ulang</button>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>No. Telepon</label>
                                        <input type="text" class="form-control" id="edit_phone" name="phone">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>{{ __('page.sales_pic') }} <span class="text-danger">*</span></label>
                                <select class="form-control select2-sales" id="edit_sales_pic_id" name="sales_pic_id" required>
                                    <option value="">{{ __('page.choose_sales') }}</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">
                                            {{ $user->name }}
                                            @if($user->employee && $user->employee->company)
                                                - {{ $user->employee->company->name }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>{{ __('page.address') }} <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="edit_address" name="address" rows="3" required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('page.btn_cancel') }}</button>
                            <button type="submit" class="btn btn-primary" id="edit-cust-submit-btn">
                                <i class="fa fa-save"></i> {{ __('page.btn_save') }}
                            </button>
                        </div>
                    </form>
                </div>

                {{-- TAB BANK: di LUAR form --}}
                <div class="tab-pane" id="edit-cust-bank-tab">
                    <div class="modal-body" style="padding-top:15px;">
                        <div class="row" style="margin-bottom:10px;">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-success btn-sm" id="btn-add-cust-bank">
                                    <i class="fa fa-plus"></i> Tambah Rekening
                                </button>
                            </div>
                        </div>
                        <div id="cust-bank-accounts-list">
                            <div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                        </div>
                        <div id="cust-bank-form-wrapper" style="display:none; margin-top:15px;">
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <span id="cust-bank-form-title">Tambah Rekening</span>
                                    <button type="button" class="close" id="btn-cancel-cust-bank"><span>&times;</span></button>
                                </div>
                                <div class="panel-body">
                                    <input type="hidden" id="cust_bank_account_id">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank <span class="text-danger">*</span></label>
                                                <select id="cust_ba_bank_id" class="form-control" required>
                                                    <option value="">-- Pilih Bank --</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>No. Rekening <span class="text-danger">*</span></label>
                                                <input type="text" id="cust_ba_account_number" class="form-control" placeholder="Nomor rekening">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Nama Pemilik <span class="text-danger">*</span></label>
                                                <input type="text" id="cust_ba_account_name" class="form-control" placeholder="Nama sesuai rekening">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Cabang</label>
                                                <input type="text" id="cust_ba_branch" class="form-control" placeholder="Cabang bank">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Catatan</label>
                                                <input type="text" id="cust_ba_notes" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group" style="margin-top:25px;">
                                                <label><input type="checkbox" id="cust_ba_is_primary"> Rekening Utama</label>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-save-cust-bank">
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

                {{-- TAB ALAMAT PENGIRIMAN --}}
                <div class="tab-pane" id="edit-cust-address-tab">
                <div class="modal-body" style="padding-top:15px;">
                    <div class="row" style="margin-bottom:10px;">
                        <div class="col-md-12">
                            <button type="button" class="btn btn-success btn-sm" id="btn-add-cust-address">
                                <i class="fa fa-plus"></i> Tambah Alamat
                            </button>
                        </div>
                    </div>
                    <div id="cust-address-list">
                        <div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                    </div>
                    <div id="cust-address-form-wrapper" style="display:none; margin-top:15px;">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <span id="cust-address-form-title">Tambah Alamat</span>
                                <button type="button" class="close" id="btn-cancel-cust-address"><span>&times;</span></button>
                            </div>
                            <div class="panel-body">
                                <input type="hidden" id="cust_address_id">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Nama Alamat <span class="text-danger">*</span></label>
                                            <input type="text" id="cust_addr_name" class="form-control" placeholder="Contoh: Alamat Kantor, Gudang, Rumah">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>No. Telepon</label>
                                            <input type="text" id="cust_addr_phone_number" class="form-control" placeholder="No. telepon penerima">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>Nama Penerima</label>
                                            <input type="text" id="cust_addr_receiver_name" class="form-control" placeholder="Nama penerima / contact person (otomatis terisi di surat jalan)">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Alamat <span class="text-danger">*</span></label>
                                    <textarea id="cust_addr_address" class="form-control" rows="3" placeholder="Alamat lengkap pengiriman"></textarea>
                                </div>
                                <div class="form-group">
                                    <label><input type="checkbox" id="cust_addr_is_primary"> Alamat Utama</label>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm" id="btn-save-cust-address">
                                    <i class="fa fa-save"></i> Simpan Alamat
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

@can('create customers')
<div class="modal fade" id="importModal" tabindex="-1">    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Import Data Customer</h4>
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

    $('#editCustomerModal').on('shown.bs.modal', function() {
        $('#edit_sales_pic_id').select2({
            placeholder: 'Cari PIC Sales...',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#editCustomerModal')
        });
    });

    $('#customerModal').on('shown.bs.modal', function() {
        $('#sales_pic_id').select2({
            placeholder: 'Cari PIC Sales...',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#customerModal')
        });
    });
    // Auto format for Customer Code (Uppercase)
    $('#code_cust').on('input', function() {
        this.value = this.value.toUpperCase();
    });

    // Auto format for Customer Name (Proper Case)
    $('#nama_customer').on('input', function() {
        let words = this.value.toLowerCase().split(' ');
        for (let i = 0; i < words.length; i++) {
            words[i] = words[i].charAt(0).toUpperCase() + words[i].slice(1);
        }
        this.value = words.join(' ');
    });

    @can('view customers')
    const table = $('#datatable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('customers.index') }}",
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
            { data: 'code_cust', name: 'code_cust' },
            { data: 'phone', name: 'phone' },
            { data: 'address', name: 'address' },
            { data: 'sales_pic_name', name: 'sales_pic_name' },
            { data: 'bank_preview', name: 'bank_preview', orderable: false, searchable: false }
            @canany(['edit customers', 'delete customers'])
            ,{ data: 'action', name: 'action', orderable: false, searchable: false }
            @endcanany
        ],
        language: {
            search: "{{ __('page.dt_search') }}",
            lengthMenu: "{{ __('page.dt_show') }} _MENU_ {{ __('page.dt_entries') }}",
            info: "{{ __('page.dt_showing') }} _START_-_END_ {{ __('page.dt_of') }} _TOTAL_ {{ __('page.dt_entries_total') }}",
            infoEmpty: "{{ __('page.dt_showing') }} 0-0 {{ __('page.dt_of') }} 0 {{ __('page.dt_entries_total') }}",
            infoFiltered: "(filtered from _MAX_ total entries)",
            zeroRecords: "{{ __('page.dt_no_data') }}",
            emptyTable: "{{ __('page.dt_no_data') }}",
            paginate: {
                previous: "{{ __('page.dt_previous') }}",
                next: "{{ __('page.dt_next') }}"
            },
            processing: "{{ __('page.dt_processing') }}",
            loadingRecords: "{{ __('page.dt_loading') }}"
        }
    });
    @endcan

    @can('create customers')
    $('#customerForm').on('submit', function(e) {
        e.preventDefault();
        
        var url = "{{ route('customers.store') }}";
        var method = 'POST';
        
        if ($('#customer_id').val()) {
            url = "{{ route('customers.index') }}/" + $('#customer_id').val();
            method = 'PUT';
        }
        
        $.ajax({
            url: url,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#customerModal').modal('hide');
                $('#customerForm')[0].reset();
                $('#customer_id').val('');
                $('#method').val('POST');
                $('#customerModalLabel').text("{{ __('page.title_add') }}");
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
                        text: 'Terjadi kesalahan sistem'
                    });
                }
            }
        });
    });

    $('#customerModal').on('hidden.bs.modal', function() {
        $('#customerForm')[0].reset();
        $('#customer_id').val('');
        $('#method').val('POST');
        $('#customerModalLabel').text("{{ __('page.title_add') }}");
    });
    @endcan

    @can('edit customers')
    $(document).on('click', '.edit-customer', function() {
        const d = $(this).data();
        $('#edit_greeting').val(d.greeting);
        $('#edit_nama_customer').val(d.nama_customer);
        $('#edit_code_cust').val(d.code_cust).data('original', d.code_cust);
        $('#edit_address').val(d.address);
        $('#edit_phone').val(d.phone);
        $('#edit_sales_pic_id').val(d.sales_pic_id);
        $('#editCustomerForm').attr('action', "{{ url('portal/customers') }}/" + d.id);
        // Reset bank tab
        currentCustId = d.id;
        custBankLoaded = false;
        $('#cust-bank-form-wrapper').hide();
        $('#cust-bank-accounts-list').html('<div class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>');
        $('#editCustomerModal a[href="#edit-cust-info-tab"]').tab('show');
        $('#editCustomerModal').modal('show');
    });

    // Kode customer: preview saat tambah (readonly, terisi otomatis) dan tombol generate ulang saat edit.
    function fetchCustomerCode(name, customerId, done) {
        $.get("{{ route('customers.code-preview') }}", { name: name, customer_id: customerId || '' })
            .done(function (res) { done(res); })
            .fail(function () { done({ code: null, message: 'Gagal memuat kode. Coba lagi.' }); });
    }

    let codePreviewTimer = null;
    $(document).on('input', '#nama_customer', function() {
        clearTimeout(codePreviewTimer);
        const name = $(this).val().trim();
        if (name.length < 2) {
            $('#code_cust').val('').prop('readonly', true);
            $('#code_cust_hint').text('Ketik nama customer minimal 2 karakter.');
            return;
        }
        codePreviewTimer = setTimeout(function() {
            fetchCustomerCode(name, null, function(res) {
                if ($('#nama_customer').val().trim() !== name) return; // nama sudah berubah, abaikan hasil lama
                if (res.code) {
                    $('#code_cust').val(res.code).prop('readonly', true);
                    $('#code_cust_hint').text('Kode otomatis. Belum dicadangkan sampai data disimpan.');
                } else {
                    $('#code_cust').val('').prop('readonly', false).focus();
                    $('#code_cust_hint').text(res.message);
                }
            });
        }, 300);
    });

    $('#edit_code_cust').on('input', function() {
        this.value = this.value.toUpperCase();
    });

    $(document).on('click', '#btn-regen-code', function() {
        const btn = $(this);
        const original = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        fetchCustomerCode($('#edit_nama_customer').val().trim(), currentCustId, function(res) {
            btn.prop('disabled', false).html(original);
            if (res.code) {
                $('#edit_code_cust').val(res.code);
            } else {
                Swal.fire('Gagal!', res.message, 'error');
            }
        });
    });

    $('#editCustomerForm').on('submit', function(e) {
        e.preventDefault();
        const form = this;
        const codeChanged = $('#edit_code_cust').val().trim() !== String($('#edit_code_cust').data('original') ?? '');
        if (codeChanged) {
            Swal.fire({
                title: 'Ubah kode customer?',
                text: 'Kode ini bisa dipakai di dokumen atau data lain. Lanjutkan perubahan kode?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, ubah',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) submitEditCustomer(form);
            });
            return;
        }
        submitEditCustomer(form);
    });

    function submitEditCustomer(form) {
        const btn = $('#edit-cust-submit-btn').prop('disabled', true);
        $.ajax({
            url: form.action,
            method: 'POST',
            data: $(form).serialize(),
            success: function(response) {
                $('#editCustomerModal').modal('hide');
                table.ajax.reload();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, timer: 2000 });
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                const msg = errors ? Object.values(errors).map(e => e[0]).join('<br>') : (xhr.responseJSON?.message || 'Terjadi kesalahan');
                Swal.fire({ icon: 'error', title: 'Error', html: msg });
            },
            complete: function() { btn.prop('disabled', false); }
        });
    }

    // ===================== CUSTOMER BANK ACCOUNT LOGIC =====================
    let currentCustId = null;
    let custBankLoaded = false;
    let custBankListLoaded = false;

    function loadCustBankList(callback) {
        if (custBankListLoaded) { callback(); return; }
        $.get("{{ route('banks.list') }}", function(res) {
            if (res.success) {
                custBankListLoaded = true;
                const opts = res.data.map(b => `<option value="${b.id}">${b.bank_code ? b.bank_code + ' - ' : ''}${b.bank_name}</option>`).join('');
                $('#cust_ba_bank_id').append(opts);
            }
            $('#cust_ba_bank_id').select2({
                placeholder: '-- Pilih Bank --',
                allowClear: true,
                dropdownParent: $('#edit-cust-bank-tab'),
                width: '100%'
            });
            callback();
        });
    }

    function loadCustBankAccounts(custId) {
        $.get("{{ route('bank-accounts.index') }}", { type: 'customer', id: custId }, function(res) {
            const list = $('#cust-bank-accounts-list');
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
                        <button class="btn btn-xs btn-warning btn-edit-cust-bank"
                            data-id="${acc.id}" data-bank_id="${acc.bank_id}"
                            data-account_number="${acc.account_number}" data-account_name="${acc.account_name}"
                            data-branch="${acc.branch || ''}" data-notes="${acc.notes || ''}"
                            data-is_primary="${acc.is_primary ? 1 : 0}">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button class="btn btn-xs btn-danger btn-delete-cust-bank" data-id="${acc.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            list.html(html);
        });
    }

    $('#edit-cust-bank-tab-link').on('click', function() {
        if (!custBankLoaded && currentCustId) {
            loadCustBankList(function() {
                loadCustBankAccounts(currentCustId);
                custBankLoaded = true;
            });
        }
    });

    $('#btn-add-cust-bank').on('click', function() {
        $('#cust_bank_account_id').val('');
        $('#cust_ba_account_number, #cust_ba_account_name, #cust_ba_branch, #cust_ba_notes').val('');
        $('#cust_ba_is_primary').prop('checked', false);
        $('#cust-bank-form-title').text('Tambah Rekening');
        loadCustBankList(function() {
            $('#cust_ba_bank_id').val('').trigger('change');
            $('#cust-bank-form-wrapper').show();
        });
    });

    $(document).on('click', '.btn-edit-cust-bank', function() {
        const d = $(this).data();
        $('#cust_bank_account_id').val(d.id);
        $('#cust_ba_account_number').val(d.account_number);
        $('#cust_ba_account_name').val(d.account_name);
        $('#cust_ba_branch').val(d.branch);
        $('#cust_ba_notes').val(d.notes);
        $('#cust_ba_is_primary').prop('checked', d.is_primary == 1);
        $('#cust-bank-form-title').text('Edit Rekening');
        loadCustBankList(function() {
            $('#cust_ba_bank_id').val(d.bank_id).trigger('change');
            $('#cust-bank-form-wrapper').show();
        });
    });

    $('#btn-cancel-cust-bank').on('click', function() { $('#cust-bank-form-wrapper').hide(); });

    $('#btn-save-cust-bank').on('click', function() {
        const accountId = $('#cust_bank_account_id').val();
        const payload = {
            bank_id: $('#cust_ba_bank_id').val(),
            account_number: $('#cust_ba_account_number').val(),
            account_name: $('#cust_ba_account_name').val(),
            branch: $('#cust_ba_branch').val(),
            notes: $('#cust_ba_notes').val(),
            is_primary: $('#cust_ba_is_primary').is(':checked') ? 1 : 0,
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
            payload.type = 'customer';
            payload.id = currentCustId;
        }
        $.ajax({
            url, method, data: payload,
            success: function(res) {
                if (res.success) {
                    $('#cust-bank-form-wrapper').hide();
                    loadCustBankAccounts(currentCustId);
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
            }
        });
    });

    $(document).on('click', '.btn-delete-cust-bank', function() {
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
                        loadCustBankAccounts(currentCustId);
                        table.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1500, showConfirmButton: false });
                    }
                });
            }
        });
    });
    // ===================== END CUSTOMER BANK ACCOUNT LOGIC =====================

    // ===================== CUSTOMER ADDRESS LOGIC =====================
    let custAddressLoaded = false;

    function loadCustAddresses(custId) {
        $.get("{{ route('customer-addresses.index') }}", { customer_id: custId }, function(res) {
            const list = $('#cust-address-list');
            if (!res.success || res.data.length === 0) {
                list.html('<p class="text-muted text-center">Belum ada alamat pengiriman.</p>');
                return;
            }
            let html = '<table class="table table-bordered table-sm"><thead><tr><th>Nama Alamat</th><th>No. Telepon</th><th>Nama Penerima</th><th>Alamat</th><th>Utama</th><th>Aksi</th></tr></thead><tbody>';
            res.data.forEach(function(addr) {
                const primary = addr.is_primary ? '<span class="badge badge-success">Utama</span>' : '';
                html += `<tr>
                    <td>${addr.name}</td>
                    <td>${addr.phone_number || '-'}</td>
                    <td>${addr.receiver_name || '-'}</td>
                    <td>${addr.address}</td>
                    <td>${primary}</td>
                    <td>
                        <button class="btn btn-xs btn-warning btn-edit-cust-address"
                            data-id="${addr.id}" data-name="${addr.name}"
                            data-phone_number="${addr.phone_number || ''}" data-receiver_name="${addr.receiver_name || ''}"
                            data-address="${addr.address}"
                            data-is_primary="${addr.is_primary ? 1 : 0}">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button class="btn btn-xs btn-danger btn-delete-cust-address" data-id="${addr.id}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            list.html(html);
        });
    }

    $('#edit-cust-address-tab-link').on('click', function() {
        if (!custAddressLoaded && currentCustId) {
            loadCustAddresses(currentCustId);
            custAddressLoaded = true;
        }
    });

    $('#btn-add-cust-address').on('click', function() {
        $('#cust_address_id').val('');
        $('#cust_addr_name, #cust_addr_phone_number, #cust_addr_receiver_name, #cust_addr_address').val('');
        $('#cust_addr_is_primary').prop('checked', false);
        $('#cust-address-form-title').text('Tambah Alamat');
        $('#cust-address-form-wrapper').show();
    });

    $(document).on('click', '.btn-edit-cust-address', function() {
        const d = $(this).data();
        $('#cust_address_id').val(d.id);
        $('#cust_addr_name').val(d.name);
        $('#cust_addr_phone_number').val(d.phone_number);
        $('#cust_addr_receiver_name').val(d.receiver_name);
        $('#cust_addr_address').val(d.address);
        $('#cust_addr_is_primary').prop('checked', d.is_primary == 1);
        $('#cust-address-form-title').text('Edit Alamat');
        $('#cust-address-form-wrapper').show();
    });

    $('#btn-cancel-cust-address').on('click', function() { $('#cust-address-form-wrapper').hide(); });

    $('#btn-save-cust-address').on('click', function() {
        const addressId = $('#cust_address_id').val();
        const payload = {
            name: $('#cust_addr_name').val(),
            phone_number: $('#cust_addr_phone_number').val(),
            receiver_name: $('#cust_addr_receiver_name').val(),
            address: $('#cust_addr_address').val(),
            is_primary: $('#cust_addr_is_primary').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        if (!payload.name || !payload.address) {
            Swal.fire('Perhatian', 'Nama Alamat dan Alamat wajib diisi.', 'warning');
            return;
        }
        let url, method;
        if (addressId) {
            url = "{{ url('portal/customer-addresses') }}/" + addressId;
            method = 'PUT';
        } else {
            url = "{{ route('customer-addresses.store') }}";
            method = 'POST';
            payload.customer_id = currentCustId;
        }
        $.ajax({
            url, method, data: payload,
            success: function(res) {
                if (res.success) {
                    $('#cust-address-form-wrapper').hide();
                    loadCustAddresses(currentCustId);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                }
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan', 'error');
            }
        });
    });

    $(document).on('click', '.btn-delete-cust-address', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus alamat ini?', icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#d33',
            confirmButtonText: 'Hapus', cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('portal/customer-addresses') }}/" + id,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function() {
                        loadCustAddresses(currentCustId);
                        Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1500, showConfirmButton: false });
                    }
                });
            }
        });
    });
    // ===================== END CUSTOMER ADDRESS LOGIC =====================
    @endcan

    @can('delete customers')
    $(document).on('click', '.delete-customer', function(e) {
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
                        var msg = xhr.responseJSON?.message || 'Gagal menghapus data';
                        Swal.fire({
                            icon: 'error',
                            title: 'Tidak Dapat Dihapus',
                            text: msg
                        });
                    }
                });
            }
        });
    });
    @endcan

    @can('create customers')
    function loadImportInstructions() {
        $.get('{{ route('customers.import.instructions') }}')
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
        window.location.href = '{{ route('customers.template.download') }}';
    });

    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route('customers.import') }}',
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