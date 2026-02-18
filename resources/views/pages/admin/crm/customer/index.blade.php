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
                    @if(auth()->user()->hasRole(['Super Admin', 'IT Raycorp']))
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('page.filter_company') }}</label>
                                <select class="form-control" id="company-filter">
                                    <option value="">{{ __('page.filter_all_companies') }}</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}">{{ $company->name }} ({{ $company->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    @endif
                    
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
                                <input type="text" class="form-control" id="code_cust" name="code_cust" placeholder="{{ __('page.placeholder_code') }}" required>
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
                        <select class="form-control" id="sales_pic_id" name="sales_pic_id" required>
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

@can('create customers')
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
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

@push('scripts')
<script>
$(document).ready(function() {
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
            data: function(d) {
                d.company_id = $('#company-filter').val();
            },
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
            { data: 'sales_pic_name', name: 'sales_pic_name' }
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

    $('#company-filter').on('change', function() {
        table.ajax.reload();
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
        const id = $(this).data('id');
        const nama_customer = $(this).data('nama_customer');
        const code_cust = $(this).data('code_cust');
        const address = $(this).data('address');
        const phone = $(this).data('phone');
        const sales_pic_id = $(this).data('sales_pic_id');
        const greeting = $(this).data('greeting');
        
        $('#customer_id').val(id);
        $('#nama_customer').val(nama_customer);
        $('#code_cust').val(code_cust);
        $('#address').val(address);
        $('#phone').val(phone);
        $('#sales_pic_id').val(sales_pic_id);
        $('#greeting').val(greeting);
        $('#method').val('PUT');
        $('#customerModalLabel').text("{{ __('page.title_edit') }}");
        
        $('#customerModal').modal('show');
    });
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
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menghapus data'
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