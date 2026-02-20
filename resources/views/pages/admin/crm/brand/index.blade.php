@extends('layouts.admin.app')
@section('title', $page)
@section('content')

@cannot('view brands')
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
        <!-- Info Alert -->
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4><i class="fa fa-info-circle"></i> {{ __('page.brand_page_header') }}</h4>
            <p>{{ __('page.brand_page_description') }}</p>
            <ul class="mb-0">
                <li><strong>{{ __('page.brand_label_brand_name') }}</strong> - {{ __('page.brand_info_name') }}</li>
                <li><strong>{{ __('page.brand_label_brand_code') }}</strong> - {{ __('page.brand_info_code') }}</li>
                <li><strong>{{ __('page.brand_label_haki') }}</strong> - {{ __('page.brand_info_haki') }}</li>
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
                    
                    @can('create brands')
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#createBrandModal">
                        <i class="fa fa-plus"></i> <span>{{ __('page.btn_add') }}</span>
                    </button>
                    @endcan
                    @can('create brands')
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

                <table id="brands-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>{{ __('page.th_no') }}</th>
                            <th>{{ __('page.brand_th_customer') }}</th>
                            <th>{{ __('page.brand_th_brand_name') }}</th>
                            <th>{{ __('page.brand_th_brand_code') }}</th>
                            <th>{{ __('page.brand_th_haki') }}</th>
                            @canany(['edit brands', 'delete brands'])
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

@can('create brands')
<div class="modal fade" id="createBrandModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="createBrandModalLabel">{{ __('page.brand_title_add') }}</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="create-brand-form" action="{{ route('brands.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>{{ __('page.brand_label_customer') }} <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-control" required>
                            <option value="">{{ __('page.brand_placeholder_customer') }}</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.brand_label_brand_name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="brand_name" class="form-control" placeholder="{{ __('page.brand_placeholder_brand_name') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('page.brand_label_brand_code') }} <span class="text-danger">*</span></label>
                                <input type="text" name="brand_code" class="form-control" placeholder="{{ __('page.brand_placeholder_brand_code') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>{{ __('page.brand_label_haki') }}</label>
                        <input type="text" name="haki_number" class="form-control" placeholder="{{ __('page.brand_placeholder_haki') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('page.btn_cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="create-submit-btn">
                        <i class="fa fa-save"></i> {{ __('page.btn_save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('edit brands')
<div class="modal fade" id="editBrandModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="editBrandModalLabel">{{ __('page.brand_title_edit') }}</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit-brand-form" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="edit_customer_id" class="form-control" required>
                            <option value="">Pilih Customer</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Brand <span class="text-danger">*</span></label>
                                <input type="text" name="brand_name" id="edit_brand_name" class="form-control" placeholder="Masukkan nama brand" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Brand <span class="text-danger">*</span></label>
                                <input type="text" name="brand_code" id="edit_brand_code" class="form-control" placeholder="Masukkan kode brand" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Nomor HAKI</label>
                        <input type="text" name="haki_number" id="edit_haki_number" class="form-control" placeholder="Masukkan nomor HAKI (opsional)">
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
    </div>
</div>
@endcan

@can('create brands')
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Import Data Brand</h4>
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
<style>
    .form-control, .select2-container--default .select2-selection--single, .select2-container--default .select2-selection--multiple {
        border-radius: 8px !important;
    }

    .modal-content {
        border-radius: 12px !important;
    }
    
    .btn-group .dropdown-toggle {
        border-radius: 4px;
    }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    @can('view brands')
    const table = $('#brands-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('brands.index') }}",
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
            { data: 'customer_id', name: 'customer_id' },
            { data: 'brand_name', name: 'brand_name' },
            { data: 'brand_code', name: 'brand_code' },
            { data: 'haki_number', name: 'haki_number' }
            @canany(['edit brands', 'delete brands'])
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

    @can('create brands')
    $('#create-brand-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createBrandModal').modal('hide');
                $('#create-brand-form')[0].reset();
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
    @endcan

    @can('edit brands')
    $('#edit-brand-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: this.action,
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#editBrandModal').modal('hide');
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

    $(document).on('click', '.edit-brand', function() {
        const id = $(this).data('id');
        const customer_id = $(this).data('customer_id');
        const brand_name = $(this).data('brand_name');
        const brand_code = $(this).data('brand_code');
        const haki_number = $(this).data('haki_number');

        $('#edit_customer_id').val(customer_id);
        $('#edit_brand_name').val(brand_name);
        $('#edit_brand_code').val(brand_code);
        $('#edit_haki_number').val(haki_number);
        $('#edit-brand-form').attr('action', "{{ route('brands.index') }}/" + id);
        $('#editBrandModal').modal('show');
    });
    @endcan

    @can('delete brands')
    $(document).on('click', '.delete-brand-btn', function(e) {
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

    @can('create brands')
    function loadImportInstructions() {
        $.get('{{ route('brands.import.instructions') }}')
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
        window.location.href = '{{ route('brands.template.download') }}';
    });

    $('#import-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#import-submit-btn').prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '{{ route('brands.import') }}',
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
    function toProperCase(str) {
        return str.replace(/\w\S*/g, function(txt) {
            return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
        });
    }

    $('input[name="brand_name"], #edit_brand_name').on('input', function() {
        $(this).val(toProperCase($(this).val()));
    });

    $('input[name="brand_code"], #edit_brand_code').on('input', function() {
        $(this).val($(this).val().toUpperCase());
    });
});
</script>
@endpush